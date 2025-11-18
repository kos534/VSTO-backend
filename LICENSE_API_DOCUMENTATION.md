# License Authentication API Documentation

## Overview
This Laravel API provides comprehensive license authentication and management functionality for software applications. It includes license validation, activation, feature checking, and administrative functions.

## Base URL
```
http://localhost:8000/api
```

## API Endpoints

### 1. Validate License
**POST** `/api/license/validate`

Validates a license key and returns license information if valid.

#### Request Body:
```json
{
    "license_key": "DEMO-1234-ABCD-EFGH",
    "product_name": "MySoftware Pro",
    "domain": "localhost",
    "machine_id": "MACHINE-001"
}
```

#### Response (Success):
```json
{
    "success": true,
    "message": "License is valid",
    "license": {
        "license_key": "DEMO-1234-ABCD-EFGH",
        "customer_name": "Demo Customer",
        "license_type": "trial",
        "expires_at": "2025-10-13",
        "features": ["basic_features", "trial_features"],
        "max_activations": 1,
        "current_activations": 0
    }
}
```

### 2. Activate License
**POST** `/api/license/activate`

Activates a license and increments the activation count.

#### Request Body:
```json
{
    "license_key": "DEMO-1234-ABCD-EFGH",
    "product_name": "MySoftware Pro",
    "machine_id": "MACHINE-001",
    "domain": "localhost"
}
```

#### Response (Success):
```json
{
    "success": true,
    "message": "License activated successfully",
    "license": {
        "license_key": "DEMO-1234-ABCD-EFGH",
        "customer_name": "Demo Customer",
        "license_type": "trial",
        "expires_at": "2025-10-13",
        "features": ["basic_features", "trial_features"],
        "current_activations": 1,
        "max_activations": 1
    }
}
```

### 3. Deactivate License
**POST** `/api/license/deactivate`

Deactivates a license and decrements the activation count.

#### Request Body:
```json
{
    "license_key": "DEMO-1234-ABCD-EFGH",
    "product_name": "MySoftware Pro",
    "machine_id": "MACHINE-001"
}
```

### 4. Check License Features
**POST** `/api/license/check-features`

Checks if specific features are available for a license.

#### Request Body:
```json
{
    "license_key": "DEMO-1234-ABCD-EFGH",
    "product_name": "MySoftware Pro",
    "features": ["basic_features", "premium_features", "advanced_analytics"]
}
```

#### Response:
```json
{
    "success": true,
    "features": {
        "basic_features": true,
        "premium_features": false,
        "advanced_analytics": false
    },
    "license_type": "trial"
}
```

### 5. Get License Information
**GET** `/api/license/{license_key}`

Retrieves detailed information about a specific license.

#### Response:
```json
{
    "success": true,
    "license": {
        "license_key": "DEMO-1234-ABCD-EFGH",
        "product_name": "MySoftware Pro",
        "customer_name": "Demo Customer",
        "customer_email": "demo@example.com",
        "license_type": "trial",
        "status": "active",
        "expires_at": "2025-10-13",
        "features": ["basic_features", "trial_features"],
        "max_activations": 1,
        "current_activations": 0,
        "last_validated_at": "2025-09-13 14:30:00",
        "is_valid": true
    }
}
```

## Admin Endpoints (Require Authentication)

### 6. Create License
**POST** `/api/license/create`

Creates a new license (Admin only).

#### Request Body:
```json
{
    "product_name": "MySoftware Pro",
    "customer_email": "new@customer.com",
    "customer_name": "New Customer",
    "license_type": "standard",
    "expires_at": "2026-09-13",
    "max_activations": 3,
    "allowed_domains": ["customer.com", "*.customer.com"],
    "features": ["basic_features", "standard_features"],
    "notes": "Standard license for new customer"
}
```

### 7. Update License Status
**PUT** `/api/license/{id}/status`

Updates the status of a license (Admin only).

#### Request Body:
```json
{
    "status": "suspended"
}
```

### 8. List Licenses
**GET** `/api/licenses`

Lists all licenses with optional filtering (Admin only).

#### Query Parameters:
- `status`: Filter by license status
- `license_type`: Filter by license type
- `product_name`: Filter by product name
- `search`: Search by customer email, name, or license key
- `per_page`: Number of results per page (default: 15)

## Sample Test Licenses

The system comes with these sample licenses for testing:

1. **Demo Trial License**
   - Key: `DEMO-1234-ABCD-EFGH`
   - Product: `MySoftware Pro`
   - Type: `trial`
   - Expires: 30 days from now
   - Features: `basic_features`, `trial_features`

2. **Premium License**
   - Key: `PROD-5678-WXYZ-1234`
   - Product: `MySoftware Pro`
   - Type: `premium`
   - Expires: 1 year from now
   - Features: `basic_features`, `premium_features`, `advanced_analytics`

3. **Enterprise License**
   - Key: `ENTER-9999-AAAA-BBBB`
   - Product: `MySoftware Enterprise`
   - Type: `enterprise`
   - No expiration
   - Features: `all_features`, `enterprise_support`, `custom_integrations`

4. **Expired License**
   - Key: `EXPIRED-0000-XXXX-YYYY`
   - Product: `MySoftware Pro`
   - Type: `standard`
   - Expired 30 days ago
   - Features: `basic_features`

## Error Responses

All endpoints return consistent error responses:

```json
{
    "success": false,
    "message": "Error description",
    "errors": {
        "field": ["Validation error message"]
    }
}
```

## HTTP Status Codes

- `200` - Success
- `201` - Created
- `403` - Forbidden (Invalid/Expired License)
- `404` - Not Found
- `422` - Validation Error
- `500` - Server Error

## Testing the API

You can test the API using tools like:
- Postman
- curl
- Thunder Client (VS Code extension)
- Any REST client

### Example curl commands:

```bash
# Validate a license
curl -X POST http://localhost:8000/api/license/validate \
  -H "Content-Type: application/json" \
  -d '{
    "license_key": "DEMO-1234-ABCD-EFGH",
    "product_name": "MySoftware Pro",
    "domain": "localhost"
  }'

# Activate a license
curl -X POST http://localhost:8000/api/license/activate \
  -H "Content-Type: application/json" \
  -d '{
    "license_key": "DEMO-1234-ABCD-EFGH",
    "product_name": "MySoftware Pro",
    "machine_id": "MACHINE-001"
  }'

# Get license info
curl http://localhost:8000/api/license/DEMO-1234-ABCD-EFGH
```

## License Types

- `trial` - Limited time trial licenses
- `standard` - Basic commercial licenses
- `premium` - Advanced feature licenses
- `enterprise` - Full-featured enterprise licenses

## License Status

- `active` - License is active and valid
- `expired` - License has expired
- `suspended` - License is temporarily suspended
- `revoked` - License has been permanently revoked
