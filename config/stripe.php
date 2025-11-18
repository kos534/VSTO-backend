<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Stripe Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains the configuration for Stripe payment processing
    | and license management integration.
    |
    */

    'publishable_key' => env('STRIPE_PUBLISHABLE_KEY'),
    'secret_key' => env('STRIPE_SECRET_KEY'),
    'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    
    /*
    |--------------------------------------------------------------------------
    | Product Configuration
    |--------------------------------------------------------------------------
    |
    | Define your Stripe products and their corresponding features
    |
    */
    
    'products' => [
        'basic' => [
            'name' => 'PowerPoint Add-in Basic',
            'price_id' => env('STRIPE_BASIC_PRICE_ID'),
            'features' => ['basic_tools', 'color_palette', 'file_operations'],
            'max_devices' => 1,
        ],
        'pro' => [
            'name' => 'PowerPoint Add-in Pro',
            'price_id' => env('STRIPE_PRO_PRICE_ID'),
            'features' => ['all_tools', 'advanced_features', 'priority_support', 'custom_templates'],
            'max_devices' => 3,
        ],
        'enterprise' => [
            'name' => 'PowerPoint Add-in Enterprise',
            'price_id' => env('STRIPE_ENTERPRISE_PRICE_ID'),
            'features' => ['all_tools', 'enterprise_features', 'dedicated_support', 'custom_development'],
            'max_devices' => 10,
        ],
    ],
    
    /*
    |--------------------------------------------------------------------------
    | License Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for license generation and validation
    |
    */
    
    'license' => [
        'key_length' => 16,
        'key_prefix' => 'PPT',
        'expiration_days' => 365, // 1 year default
        'grace_period_days' => 7, // Grace period for expired licenses
    ],
];
