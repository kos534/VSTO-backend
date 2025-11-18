<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class License extends Model
{
    use HasFactory;

    protected $fillable = [
        'license_key',
        'stripe_subscription_id',
        'customer_email',
        'customer_name',
        'product_type',
        'status',
        'max_devices',
        'features',
        'expires_at',
    ];

    protected $casts = [
        'features' => 'array',
        'expires_at' => 'datetime',
    ];

    /**
     * Get the license usage records
     */
    public function usage()
    {
        return $this->hasMany(LicenseUsage::class);
    }

    /**
     * Check if license is active
     */
    public function isActive()
    {
        return $this->status === 'active' && 
               (!$this->expires_at || $this->expires_at->isFuture());
    }

    /**
     * Check if license is expired
     */
    public function isExpired()
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    /**
     * Check if license has a specific feature
     */
    public function hasFeature($feature)
    {
        return in_array($feature, $this->features ?? []);
    }

    /**
     * Get remaining device slots
     */
    public function getRemainingDevices()
    {
        $usedDevices = $this->usage()->count();
        return max(0, $this->max_devices - $usedDevices);
    }

    /**
     * Scope for active licenses
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active')
                    ->where(function($q) {
                        $q->whereNull('expires_at')
                          ->orWhere('expires_at', '>', Carbon::now());
                    });
    }

    /**
     * Scope for expired licenses
     */
    public function scopeExpired($query)
    {
        return $query->where('expires_at', '<=', Carbon::now());
    }

    /**
     * Scope for licenses by product type
     */
    public function scopeByProductType($query, $productType)
    {
        return $query->where('product_type', $productType);
    }
}