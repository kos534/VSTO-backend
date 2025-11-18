<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\LicenseService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class LicenseController extends Controller
{
    protected $licenseService;

    public function __construct(LicenseService $licenseService)
    {
        $this->licenseService = $licenseService;
    }

    public function validateLicense(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'license_key' => 'required|string',
                'mac_address' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 400);
            }

            $result = $this->licenseService->validateLicense(
                $request->license_key,
                $request->mac_address
            );

            return response()->json([
                'success' => $result['valid'],
                'message' => $result['valid'] ? 'License is valid' : $result['error'],
                'license' => $result['license'] ? [
                    'license_key' => $result['license']->license_key,
                    'product_type' => $result['license']->product_type,
                    'status' => $result['license']->status,
                    'max_devices' => $result['license']->max_devices,
                    'features' => $result['license']->features,
                    'expires_at' => $result['license']->expires_at,
                ] : null
            ]);

        } catch (\Exception $e) {
            Log::error('License validation failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'License validation failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function activateLicense(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'license_key' => 'required|string',
                'mac_address' => 'required|string',
                'device_name' => 'nullable|string|max:255',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 400);
            }

            $result = $this->licenseService->activateLicense(
                $request->license_key,
                $request->mac_address,
                $request->device_name
            );

            return response()->json([
                'success' => $result['valid'],
                'message' => $result['valid'] ? 'License activated successfully' : $result['error'],
                'license' => $result['license'] ? [
                    'license_key' => $result['license']->license_key,
                    'product_type' => $result['license']->product_type,
                    'status' => $result['license']->status,
                    'max_devices' => $result['license']->max_devices,
                    'features' => $result['features'] ?? $result['license']->features,
                    'expires_at' => $result['license']->expires_at,
                ] : null
            ]);

        } catch (\Exception $e) {
            Log::error('License activation failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'License activation failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function deactivateLicense(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'license_key' => 'required|string',
                'mac_address' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 400);
            }

            $result = $this->licenseService->deactivateLicense(
                $request->license_key,
                $request->mac_address
            );

            return response()->json([
                'success' => $result['success'],
                'message' => $result['success'] ? 'License deactivated successfully' : $result['error']
            ]);

        } catch (\Exception $e) {
            Log::error('License deactivation failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'License deactivation failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getLicenseInfo(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'license_key' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 400);
            }

            $info = $this->licenseService->getLicenseInfo($request->license_key);

            if (!$info) {
                return response()->json([
                    'success' => false,
                    'message' => 'License not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'license' => [
                    'license_key' => $info['license']->license_key,
                    'customer_email' => $info['license']->customer_email,
                    'customer_name' => $info['license']->customer_name,
                    'product_type' => $info['license']->product_type,
                    'status' => $info['license']->status,
                    'max_devices' => $info['license']->max_devices,
                    'features' => $info['features'],
                    'expires_at' => $info['license']->expires_at,
                    'created_at' => $info['license']->created_at,
                ],
                'usage' => $info['usage']->map(function($usage) {
                    return [
                        'mac_address' => $usage->mac_address,
                        'device_name' => $usage->device_name,
                        'activated_at' => $usage->activated_at,
                        'last_used_at' => $usage->last_used_at,
                    ];
                })
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to get license info: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to get license information',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function checkFeatures(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'license_key' => 'required|string',
                'features' => 'required|array',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 400);
            }

            $license = \App\Models\License::where('license_key', $request->license_key)->first();

            if (!$license) {
                return response()->json([
                    'success' => false,
                    'message' => 'License not found'
                ], 404);
            }

            if (!$license->isActive()) {
                return response()->json([
                    'success' => false,
                    'message' => 'License is not active'
                ], 400);
            }

            $requestedFeatures = $request->features;
            $availableFeatures = $license->features ?? [];
            $hasFeatures = [];

            foreach ($requestedFeatures as $feature) {
                $hasFeatures[$feature] = in_array($feature, $availableFeatures);
            }

            return response()->json([
                'success' => true,
                'features' => $hasFeatures,
                'license' => [
                    'license_key' => $license->license_key,
                    'product_type' => $license->product_type,
                    'status' => $license->status,
                    'max_devices' => $license->max_devices,
                    'features' => $availableFeatures,
                    'expires_at' => $license->expires_at,
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to check license features: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to check license features',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function createLicense(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'customer_email' => 'required|email',
                'customer_name' => 'required|string|max:255',
                'product_type' => 'required|string|in:basic,pro,enterprise',
                'stripe_subscription_id' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 400);
            }

            $license = $this->licenseService->createLicense(
                $request->stripe_subscription_id,
                $request->customer_email,
                $request->customer_name,
                $request->product_type
            );

            return response()->json([
                'success' => true,
                'message' => 'License created successfully',
                'license' => [
                    'license_key' => $license->license_key,
                    'customer_email' => $license->customer_email,
                    'customer_name' => $license->customer_name,
                    'product_type' => $license->product_type,
                    'status' => $license->status,
                    'max_devices' => $license->max_devices,
                    'features' => $license->features,
                    'expires_at' => $license->expires_at,
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to create license: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to create license',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function updateLicenseStatus(Request $request, $id): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'status' => 'required|string|in:active,inactive,expired,cancelled',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 400);
            }

            $license = \App\Models\License::findOrFail($id);
            $license->update(['status' => $request->status]);

            return response()->json([
                'success' => true,
                'message' => 'License status updated successfully',
                'license' => [
                    'id' => $license->id,
                    'license_key' => $license->license_key,
                    'status' => $license->status,
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to update license status: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update license status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $query = \App\Models\License::query();

            // Filter by status if provided
            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            // Filter by product type if provided
            if ($request->has('product_type')) {
                $query->where('product_type', $request->product_type);
            }

            // Search by customer email or license key
            if ($request->has('search')) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('customer_email', 'like', "%{$search}%")
                      ->orWhere('license_key', 'like', "%{$search}%");
                });
            }

            $licenses = $query->orderBy('created_at', 'desc')->paginate(20);

            return response()->json([
                'success' => true,
                'licenses' => $licenses->items(),
                'pagination' => [
                    'current_page' => $licenses->currentPage(),
                    'last_page' => $licenses->lastPage(),
                    'per_page' => $licenses->perPage(),
                    'total' => $licenses->total(),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to list licenses: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to list licenses',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}