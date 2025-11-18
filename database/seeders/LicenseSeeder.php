<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\License;
use Carbon\Carbon;

class LicenseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create sample licenses for testing
        $licenses = [
            [
                'license_key' => 'PPT-DEMO-1234-ABCD-EFGH',
                'stripe_subscription_id' => 'sub_demo_1234567890',
                'customer_email' => 'demo@example.com',
                'customer_name' => 'Demo Customer',
                'product_type' => 'basic',
                'status' => 'active',
                'max_devices' => 1,
                'features' => json_encode(['basic_tools', 'color_palette', 'file_operations']),
                'expires_at' => Carbon::now()->addDays(30),
            ],
            [
                'license_key' => 'PPT-PRO-5678-WXYZ-1234',
                'stripe_subscription_id' => 'sub_pro_1234567890',
                'customer_email' => 'customer@company.com',
                'customer_name' => 'Premium Customer',
                'product_type' => 'pro',
                'status' => 'active',
                'max_devices' => 3,
                'features' => json_encode(['all_tools', 'advanced_features', 'priority_support', 'custom_templates']),
                'expires_at' => Carbon::now()->addYear(),
            ],
            [
                'license_key' => 'PPT-ENT-9999-AAAA-BBBB',
                'stripe_subscription_id' => 'sub_ent_1234567890',
                'customer_email' => 'enterprise@bigcorp.com',
                'customer_name' => 'Enterprise Corp',
                'product_type' => 'enterprise',
                'status' => 'active',
                'max_devices' => 10,
                'features' => json_encode(['all_tools', 'enterprise_features', 'dedicated_support', 'custom_development']),
                'expires_at' => null, // No expiration for enterprise
            ],
            [
                'license_key' => 'PPT-EXP-0000-XXXX-YYYY',
                'stripe_subscription_id' => 'sub_exp_1234567890',
                'customer_email' => 'expired@test.com',
                'customer_name' => 'Expired Customer',
                'product_type' => 'basic',
                'status' => 'active',
                'max_devices' => 1,
                'features' => json_encode(['basic_tools', 'color_palette']),
                'expires_at' => Carbon::now()->subDays(30), // Expired
            ],
            [
                'license_key' => 'PPT-CANC-1111-CCCC-DDDD',
                'stripe_subscription_id' => 'sub_canc_1234567890',
                'customer_email' => 'cancelled@test.com',
                'customer_name' => 'Cancelled Customer',
                'product_type' => 'pro',
                'status' => 'cancelled',
                'max_devices' => 3,
                'features' => json_encode(['all_tools', 'advanced_features']),
                'expires_at' => Carbon::now()->addDays(10),
            ],
        ];

        foreach ($licenses as $licenseData) {
            License::create($licenseData);
        }
    }
}
