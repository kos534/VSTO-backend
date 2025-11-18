<?php

namespace App\Services;

use App\Models\License;
use App\Models\LicenseUsage;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class LicenseService
{
    protected $stripeService;

    public function __construct(StripeService $stripeService)
    {
        $this->stripeService = $stripeService;
    }

    public function generateLicenseKey($productType = 'basic')
    {
        $prefix = config('stripe.license.key_prefix', 'PPT');
        $length = config('stripe.license.key_length', 16);
        
        do {
            $key = $prefix . '-' . strtoupper(Str::random($length));
        } while (License::where('license_key', $key)->exists());

        return $key;
    }

    public function createLicense($stripeSubscriptionId, $customerEmail, $customerName, $productType)
    {
        try {
            $productConfig = $this->stripeService->getProductConfig($productType);
            
            if (!$productConfig) {
                throw new \Exception("Invalid product type: {$productType}");
            }

            $license = License::create([
                'license_key' => $this->generateLicenseKey($productType),
                'stripe_subscription_id' => $stripeSubscriptionId,
                'customer_email' => $customerEmail,
                'customer_name' => $customerName,
                'product_type' => $productType,
                'status' => 'active',
                'max_devices' => $productConfig['max_devices'],
                'features' => json_encode($productConfig['features']),
                'expires_at' => Carbon::now()->addDays(config('stripe.license.expiration_days', 365)),
            ]);

            Log::info("License created: {$license->license_key} for {$customerEmail}");
            return $license;
        } catch (\Exception $e) {
            Log::error('Failed to create license: ' . $e->getMessage());
            throw $e;
        }
    }

    public function validateLicense($licenseKey, $macAddress = null)
    {
        try {
            $license = License::where('license_key', $licenseKey)->first();

            if (!$license) {
                return [
                    'valid' => false,
                    'error' => 'Invalid license key',
                    'license' => null
                ];
            }

            // Check if license is active
            if ($license->status !== 'active') {
                return [
                    'valid' => false,
                    'error' => 'License is not active',
                    'license' => $license
                ];
            }

            // Check if license is expired
            if ($license->expires_at && $license->expires_at->isPast()) {
                return [
                    'valid' => false,
                    'error' => 'License has expired',
                    'license' => $license
                ];
            }

            // If MAC address provided, check device binding
            if ($macAddress) {
                $deviceCount = LicenseUsage::where('license_id', $license->id)->count();
                
                if ($deviceCount >= $license->max_devices) {
                    // Check if this specific device is already registered
                    $existingUsage = LicenseUsage::where('license_id', $license->id)
                        ->where('mac_address', $macAddress)
                        ->first();

                    if (!$existingUsage) {
                        return [
                            'valid' => false,
                            'error' => 'Maximum number of devices reached',
                            'license' => $license
                        ];
                    }
                }
            }

            return [
                'valid' => true,
                'error' => null,
                'license' => $license
            ];
        } catch (\Exception $e) {
            Log::error('License validation failed: ' . $e->getMessage());
            return [
                'valid' => false,
                'error' => 'License validation failed',
                'license' => null
            ];
        }
    }

    public function activateLicense($licenseKey, $macAddress, $deviceName = null)
    {
        try {
            $validation = $this->validateLicense($licenseKey, $macAddress);
            
            if (!$validation['valid']) {
                return $validation;
            }

            $license = $validation['license'];

            // Check if device is already registered
            $existingUsage = LicenseUsage::where('license_id', $license->id)
                ->where('mac_address', $macAddress)
                ->first();

            if ($existingUsage) {
                $existingUsage->update([
                    'last_used_at' => Carbon::now(),
                    'device_name' => $deviceName,
                ]);
            } else {
                LicenseUsage::create([
                    'license_id' => $license->id,
                    'mac_address' => $macAddress,
                    'device_name' => $deviceName,
                    'activated_at' => Carbon::now(),
                    'last_used_at' => Carbon::now(),
                ]);
            }

            return [
                'valid' => true,
                'error' => null,
                'license' => $license,
                'features' => json_decode($license->features, true)
            ];
        } catch (\Exception $e) {
            Log::error('License activation failed: ' . $e->getMessage());
            return [
                'valid' => false,
                'error' => 'License activation failed',
                'license' => null
            ];
        }
    }

    public function deactivateLicense($licenseKey, $macAddress)
    {
        try {
            $license = License::where('license_key', $licenseKey)->first();
            
            if (!$license) {
                return [
                    'success' => false,
                    'error' => 'License not found'
                ];
            }

            $usage = LicenseUsage::where('license_id', $license->id)
                ->where('mac_address', $macAddress)
                ->first();

            if ($usage) {
                $usage->delete();
            }

            return [
                'success' => true,
                'error' => null
            ];
        } catch (\Exception $e) {
            Log::error('License deactivation failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'License deactivation failed'
            ];
        }
    }

    public function updateLicenseStatus($stripeSubscriptionId, $status)
    {
        try {
            $license = License::where('stripe_subscription_id', $stripeSubscriptionId)->first();
            
            if (!$license) {
                Log::warning("License not found for Stripe subscription: {$stripeSubscriptionId}");
                return false;
            }

            $license->update(['status' => $status]);
            Log::info("License status updated: {$license->license_key} -> {$status}");
            
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to update license status: ' . $e->getMessage());
            return false;
        }
    }

    public function getLicenseInfo($licenseKey)
    {
        try {
            $license = License::where('license_key', $licenseKey)->first();
            
            if (!$license) {
                return null;
            }

            $usage = LicenseUsage::where('license_id', $license->id)->get();

            return [
                'license' => $license,
                'usage' => $usage,
                'features' => json_decode($license->features, true)
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get license info: ' . $e->getMessage());
            return null;
        }
    }
}
