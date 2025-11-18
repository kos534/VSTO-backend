<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class LicenseUsage extends Model
{
    use HasFactory;

    protected $fillable = [
        'license_id',
        'mac_address',
        'device_name',
        'activated_at',
        'last_used_at',
    ];

    protected $casts = [
        'activated_at' => 'datetime',
        'last_used_at' => 'datetime',
    ];

    /**
     * Get the license that owns this usage
     */
    public function license()
    {
        return $this->belongsTo(License::class);
    }

    /**
     * Update last used timestamp
     */
    public function updateLastUsed()
    {
        $this->update(['last_used_at' => Carbon::now()]);
    }

    /**
     * Check if usage is recent (within last 30 days)
     */
    public function isRecent()
    {
        return $this->last_used_at && $this->last_used_at->isAfter(Carbon::now()->subDays(30));
    }

    /**
     * Scope for recent usage
     */
    public function scopeRecent($query)
    {
        return $query->where('last_used_at', '>', Carbon::now()->subDays(30));
    }

    /**
     * Scope for usage by MAC address
     */
    public function scopeByMacAddress($query, $macAddress)
    {
        return $query->where('mac_address', $macAddress);
    }
}
