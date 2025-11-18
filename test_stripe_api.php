<?php
/**
 * Test script for Stripe Integration APIs
 * Run this script: php test_stripe_api.php
 * 
 * Make sure your Laravel server is running: php artisan serve
 */

$baseUrl = 'http://localhost:8000/api';

function makeRequest($url, $data = null, $method = 'GET') {
    $ch = curl_init();
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Accept: application/json'
    ]);
    
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        return [
            'status_code' => 0,
            'body' => ['error' => $error],
            'success' => false
        ];
    }
    
    return [
        'status_code' => $httpCode,
        'body' => json_decode($response, true),
        'success' => $httpCode >= 200 && $httpCode < 300
    ];
}

function printTestResult($testName, $result) {
    echo "\n" . str_repeat("=", 50) . "\n";
    echo "🧪 $testName\n";
    echo str_repeat("=", 50) . "\n";
    echo "Status Code: " . $result['status_code'] . "\n";
    echo "Success: " . ($result['success'] ? "✅ YES" : "❌ NO") . "\n";
    echo "Response: " . json_encode($result['body'], JSON_PRETTY_PRINT) . "\n";
}

echo "🚀 Testing Stripe Integration APIs\n";
echo "==================================\n";
echo "Make sure your Laravel server is running on http://localhost:8000\n";
echo "And that you have configured your Stripe test keys in .env\n\n";

// Test 1: Get Available Products
echo "Test 1: Get Available Stripe Products\n";
$result = makeRequest("$baseUrl/stripe/products");
printTestResult("Get Stripe Products", $result);

// Test 2: Create Checkout Session (Basic Plan)
echo "\nTest 2: Create Checkout Session for Basic Plan\n";
$result = makeRequest("$baseUrl/stripe/create-checkout", [
    'product_type' => 'basic',
    'customer_email' => 'test@example.com',
    'customer_name' => 'Test User',
    'success_url' => 'http://localhost:3000/success',
    'cancel_url' => 'http://localhost:3000/cancel'
], 'POST');
printTestResult("Create Basic Checkout Session", $result);

// Store session ID for later tests
$sessionId = null;
if ($result['success'] && isset($result['body']['session_id'])) {
    $sessionId = $result['body']['session_id'];
    echo "💾 Saved Session ID: $sessionId\n";
}

// Test 3: Create Checkout Session (Pro Plan)
echo "\nTest 3: Create Checkout Session for Pro Plan\n";
$result = makeRequest("$baseUrl/stripe/create-checkout", [
    'product_type' => 'pro',
    'customer_email' => 'test.pro@example.com',
    'customer_name' => 'Pro Test User',
    'success_url' => 'http://localhost:3000/success',
    'cancel_url' => 'http://localhost:3000/cancel'
], 'POST');
printTestResult("Create Pro Checkout Session", $result);

// Test 4: Create Checkout Session (Enterprise Plan)
echo "\nTest 4: Create Checkout Session for Enterprise Plan\n";
$result = makeRequest("$baseUrl/stripe/create-checkout", [
    'product_type' => 'enterprise',
    'customer_email' => 'test.enterprise@example.com',
    'customer_name' => 'Enterprise Test User',
    'success_url' => 'http://localhost:3000/success',
    'cancel_url' => 'http://localhost:3000/cancel'
], 'POST');
printTestResult("Create Enterprise Checkout Session", $result);

// Test 5: Test Invalid Product Type
echo "\nTest 5: Test Invalid Product Type\n";
$result = makeRequest("$baseUrl/stripe/create-checkout", [
    'product_type' => 'invalid',
    'customer_email' => 'test@example.com',
    'customer_name' => 'Test User',
    'success_url' => 'http://localhost:3000/success',
    'cancel_url' => 'http://localhost:3000/cancel'
], 'POST');
printTestResult("Invalid Product Type", $result);

// Test 6: Test Missing Required Fields
echo "\nTest 6: Test Missing Required Fields\n";
$result = makeRequest("$baseUrl/stripe/create-checkout", [
    'product_type' => 'basic',
    // Missing customer_email and other required fields
], 'POST');
printTestResult("Missing Required Fields", $result);

// Test 7: License Integration Test
echo "\nTest 7: Test License Validation (Integration)\n";
$result = makeRequest("$baseUrl/license/validate", [
    'license_key' => 'PPT-TEST-ABC123DEF456-7A',
    'mac_address' => '00:11:22:33:44:55'
], 'POST');
printTestResult("License Validation", $result);

// Test 8: License Activation Test
echo "\nTest 8: Test License Activation (Integration)\n";
$result = makeRequest("$baseUrl/license/activate", [
    'license_key' => 'PPT-TEST-ABC123DEF456-7A',
    'mac_address' => '00:11:22:33:44:55',
    'device_name' => 'Test Device'
], 'POST');
printTestResult("License Activation", $result);

echo "\n" . str_repeat("=", 70) . "\n";
echo "🎉 All Stripe Integration Tests Completed!\n";
echo str_repeat("=", 70) . "\n\n";

echo "📋 Next Steps:\n";
echo "1. If checkout sessions are created successfully, you can test payments:\n";
echo "   - Open the checkout_url from the response in your browser\n";
echo "   - Use test card: 4242424242424242\n";
echo "   - Complete the payment to trigger webhooks\n\n";

echo "2. To test webhooks locally:\n";
echo "   - Install Stripe CLI: https://stripe.com/docs/stripe-cli\n";
echo "   - Run: stripe listen --forward-to localhost:8000/api/stripe/webhook\n";
echo "   - This will forward webhook events to your local server\n\n";

echo "3. Check Laravel logs for any errors:\n";
echo "   - storage/logs/laravel.log\n\n";

echo "4. Monitor your Stripe Dashboard:\n";
echo "   - https://dashboard.stripe.com (Test mode)\n";
echo "   - Check Events tab for webhook deliveries\n\n";

if ($sessionId) {
    echo "5. Test the checkout session you created:\n";
    echo "   - Session ID: $sessionId\n";
    echo "   - Open the checkout URL from the response above\n\n";
}

echo "🔧 Troubleshooting:\n";
echo "- If you get connection errors, make sure Laravel is running: php artisan serve\n";
echo "- If Stripe errors occur, check your .env file has correct Stripe keys\n";
echo "- For webhook issues, ensure webhook URL is accessible and secret is correct\n";
?>
