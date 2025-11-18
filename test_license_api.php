<?php
/**
 * Simple PHP script to test License Authentication APIs
 * Run this script: php test_license_api.php
 */

$baseUrl = 'http://127.0.0.1:8000/api';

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
    curl_close($ch);
    
    return [
        'status_code' => $httpCode,
        'body' => json_decode($response, true)
    ];
}

echo "🧪 Testing License Authentication APIs\n";
echo "=====================================\n\n";

// Test 1: Validate Demo License
echo "Test 1: Validate Demo License\n";
echo "-----------------------------\n";
$result = makeRequest("$baseUrl/license/validate", [
    'license_key' => 'DEMO-1234-ABCD-EFGH',
    'product_name' => 'MySoftware Pro',
    'domain' => 'localhost'
], 'POST');

echo "Status: " . $result['status_code'] . "\n";
echo "Response: " . json_encode($result['body'], JSON_PRETTY_PRINT) . "\n\n";

// Test 2: Activate License
echo "Test 2: Activate License\n";
echo "------------------------\n";
$result = makeRequest("$baseUrl/license/activate", [
    'license_key' => 'DEMO-1234-ABCD-EFGH',
    'product_name' => 'MySoftware Pro',
    'machine_id' => 'TEST-MACHINE-001'
], 'POST');

echo "Status: " . $result['status_code'] . "\n";
echo "Response: " . json_encode($result['body'], JSON_PRETTY_PRINT) . "\n\n";

// Test 3: Check Features
echo "Test 3: Check License Features\n";
echo "------------------------------\n";
$result = makeRequest("$baseUrl/license/check-features", [
    'license_key' => 'DEMO-1234-ABCD-EFGH',
    'product_name' => 'MySoftware Pro',
    'features' => ['basic_features', 'premium_features', 'advanced_analytics']
], 'POST');

echo "Status: " . $result['status_code'] . "\n";
echo "Response: " . json_encode($result['body'], JSON_PRETTY_PRINT) . "\n\n";

// Test 4: Get License Info
echo "Test 4: Get License Information\n";
echo "-------------------------------\n";
$result = makeRequest("$baseUrl/license/DEMO-1234-ABCD-EFGH");

echo "Status: " . $result['status_code'] . "\n";
echo "Response: " . json_encode($result['body'], JSON_PRETTY_PRINT) . "\n\n";

// Test 5: Test Invalid License
echo "Test 5: Test Invalid License\n";
echo "----------------------------\n";
$result = makeRequest("$baseUrl/license/validate", [
    'license_key' => 'INVALID-KEY-1234',
    'product_name' => 'MySoftware Pro'
], 'POST');

echo "Status: " . $result['status_code'] . "\n";
echo "Response: " . json_encode($result['body'], JSON_PRETTY_PRINT) . "\n\n";

// Test 6: Test Expired License
echo "Test 6: Test Expired License\n";
echo "----------------------------\n";
$result = makeRequest("$baseUrl/license/validate", [
    'license_key' => 'EXPIRED-0000-XXXX-YYYY',
    'product_name' => 'MySoftware Pro'
], 'POST');

echo "Status: " . $result['status_code'] . "\n";
echo "Response: " . json_encode($result['body'], JSON_PRETTY_PRINT) . "\n\n";

// Test 7: Test Premium License
echo "Test 7: Test Premium License\n";
echo "----------------------------\n";
$result = makeRequest("$baseUrl/license/validate", [
    'license_key' => 'PROD-5678-WXYZ-1234',
    'product_name' => 'MySoftware Pro'
], 'POST');

echo "Status: " . $result['status_code'] . "\n";
echo "Response: " . json_encode($result['body'], JSON_PRETTY_PRINT) . "\n\n";

echo "✅ All tests completed!\n";
echo "\n💡 Tips:\n";
echo "- Make sure your Laravel server is running on http://127.0.0.1:8000\n";
echo "- Check the responses for success/error messages\n";
echo "- Try modifying the license keys or product names to test different scenarios\n";
?>
