# Stripe License Integration Documentation

## Overview

This document describes the Stripe integration for license authentication in the PowerPoint Add-in project. The system allows customers to purchase licenses through Stripe and automatically generates license keys for the PowerPoint Add-in.

## Architecture

```
Customer → Stripe Checkout → Webhook → Laravel Backend → License Generated → PowerPoint Add-in
```

## Setup Instructions

### 1. Stripe Configuration

Add these environment variables to your `.env` file:

```env
# Stripe Configuration
STRIPE_PUBLISHABLE_KEY=pk_test_...
STRIPE_SECRET_KEY=sk_test_...
STRIPE_WEBHOOK_SECRET=whsec_...

# Stripe Product Price IDs (get these from Stripe Dashboard)
STRIPE_BASIC_PRICE_ID=price_...
STRIPE_PRO_PRICE_ID=price_...
STRIPE_ENTERPRISE_PRICE_ID=price_...
```

### 2. Install Stripe PHP SDK

```bash
composer require stripe/stripe-php
```

### 3. Run Migrations

```bash
php artisan migrate
```

### 4. Configure Stripe Webhooks

In your Stripe Dashboard, add a webhook endpoint:
- **URL**: `https://yourdomain.com/api/stripe/webhook`
- **Events**: 
  - `checkout.session.completed`
  - `invoice.payment_succeeded`
  - `customer.subscription.updated`
  - `customer.subscription.deleted`

## API Endpoints

### Stripe Endpoints

#### Create Checkout Session
```
POST /api/stripe/create-checkout
```

**Request Body:**
```json
{
    "product_type": "basic|pro|enterprise",
    "customer_email": "customer@example.com",
    "customer_name": "John Doe",
    "success_url": "https://yourdomain.com/success",
    "cancel_url": "https://yourdomain.com/cancel"
}
```

**Response:**
```json
{
    "success": true,
    "checkout_url": "https://checkout.stripe.com/...",
    "session_id": "cs_...",
    "message": "Checkout session created successfully"
}
```

#### Get Available Products
```
GET /api/stripe/products
```

**Response:**
```json
{
    "success": true,
    "products": {
        "basic": {
            "name": "PowerPoint Add-in Basic",
            "price_id": "price_...",
            "features": ["basic_tools", "color_palette"],
            "max_devices": 1
        },
        "pro": {
            "name": "PowerPoint Add-in Pro",
            "price_id": "price_...",
            "features": ["all_tools", "advanced_features"],
            "max_devices": 3
        }
    }
}
```

### License Endpoints

#### Validate License
```
POST /api/license/validate
```

**Request Body:**
```json
{
    "license_key": "PPT-ABC123DEF456",
    "mac_address": "00:1B:44:11:3A:B7"
}
```

**Response:**
```json
{
    "success": true,
    "message": "License is valid",
    "license": {
        "license_key": "PPT-ABC123DEF456",
        "product_type": "pro",
        "status": "active",
        "max_devices": 3,
        "features": ["all_tools", "advanced_features"],
        "expires_at": "2025-01-20T00:00:00Z"
    }
}
```

#### Activate License
```
POST /api/license/activate
```

**Request Body:**
```json
{
    "license_key": "PPT-ABC123DEF456",
    "mac_address": "00:1B:44:11:3A:B7",
    "device_name": "John's Laptop"
}
```

**Response:**
```json
{
    "success": true,
    "message": "License activated successfully",
    "license": {
        "license_key": "PPT-ABC123DEF456",
        "product_type": "pro",
        "status": "active",
        "max_devices": 3,
        "features": ["all_tools", "advanced_features"],
        "expires_at": "2025-01-20T00:00:00Z"
    }
}
```

## Database Schema

### Licenses Table
```sql
CREATE TABLE licenses (
    id BIGINT PRIMARY KEY,
    license_key VARCHAR(255) UNIQUE,
    stripe_subscription_id VARCHAR(255),
    customer_email VARCHAR(255),
    customer_name VARCHAR(255),
    product_type VARCHAR(50),
    status ENUM('active', 'inactive', 'expired', 'cancelled'),
    max_devices INT DEFAULT 1,
    features JSON,
    expires_at TIMESTAMP NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

### License Usage Table
```sql
CREATE TABLE license_usage (
    id BIGINT PRIMARY KEY,
    license_id BIGINT,
    mac_address VARCHAR(255),
    device_name VARCHAR(255),
    activated_at TIMESTAMP,
    last_used_at TIMESTAMP,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    UNIQUE(license_id, mac_address)
);
```

## License Flow

### 1. Purchase Flow
1. Customer visits your website
2. Selects a product plan (Basic/Pro/Enterprise)
3. Calls `/api/stripe/create-checkout` with product details
4. Redirected to Stripe Checkout
5. Completes payment
6. Stripe webhook triggers license creation
7. License key sent to customer email

### 2. Activation Flow
1. Customer opens PowerPoint Add-in
2. Enters license key
3. Add-in calls `/api/license/activate` with MAC address
4. Backend validates and activates license
5. Add-in enables features based on license

### 3. Validation Flow
1. Add-in periodically calls `/api/license/validate`
2. Backend checks license status and device binding
3. Add-in continues or disables features based on response

## Security Features

### License Key Generation
- **Format**: `PPT-{16 random characters}`
- **Uniqueness**: Database enforced
- **Entropy**: High randomness

### Device Binding
- **MAC Address**: Primary device identifier
- **Device Limits**: Configurable per product type
- **Grace Period**: 7 days for expired licenses

### API Security
- **Rate Limiting**: Prevents abuse
- **Input Validation**: All inputs validated
- **Error Handling**: Secure error messages
- **Logging**: Comprehensive audit trail

## Testing

### Test License Keys
For testing, you can create licenses manually:

```php
// In tinker or a test script
$license = \App\Models\License::create([
    'license_key' => 'PPT-TEST123456789',
    'customer_email' => 'test@example.com',
    'customer_name' => 'Test User',
    'product_type' => 'basic',
    'status' => 'active',
    'max_devices' => 1,
    'features' => ['basic_tools', 'color_palette'],
    'expires_at' => now()->addYear(),
]);
```

### Test Stripe Integration
1. Use Stripe test mode
2. Use test card numbers: `4242424242424242`
3. Monitor webhook events in Stripe Dashboard
4. Check Laravel logs for webhook processing

## Error Handling

### Common Errors
- **Invalid License Key**: License not found in database
- **License Expired**: Expiration date has passed
- **Device Limit Reached**: Too many devices registered
- **Invalid MAC Address**: Malformed MAC address format
- **Stripe Errors**: Payment processing failures

### Error Response Format
```json
{
    "success": false,
    "message": "Error description",
    "error": "Detailed error message",
    "errors": {
        "field_name": ["Validation error message"]
    }
}
```

## Monitoring

### Logs to Monitor
- **License Creation**: When new licenses are generated
- **License Activation**: When licenses are activated on devices
- **Stripe Webhooks**: Payment and subscription events
- **API Errors**: Failed requests and validation errors

### Key Metrics
- **License Activation Rate**: Percentage of purchased licenses activated
- **Device Usage**: Number of active devices per license
- **Revenue**: Monthly recurring revenue from subscriptions
- **Churn Rate**: Percentage of cancelled subscriptions

## Troubleshooting

### Common Issues

#### Webhook Not Working
- Check webhook URL is accessible
- Verify webhook secret in environment
- Check Laravel logs for webhook errors
- Test webhook endpoint manually

#### License Not Activating
- Verify license key format
- Check MAC address format
- Ensure license is active and not expired
- Check device limit constraints

#### Stripe Checkout Issues
- Verify Stripe keys are correct
- Check product price IDs exist
- Ensure webhook is configured
- Test with Stripe test mode

## Support

For issues with this integration:
1. Check Laravel logs: `storage/logs/laravel.log`
2. Check Stripe Dashboard for webhook events
3. Verify database records in `licenses` and `license_usage` tables
4. Test API endpoints with Postman or similar tool
