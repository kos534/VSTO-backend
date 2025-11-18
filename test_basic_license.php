<?php
/**
 * Basic License Test Script (No Stripe Required)
 * Run this script: php test_basic_license.php
 * 
 * This tests the license system without needing Stripe products or webhooks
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
    echo "\n" . str_repeat("=", 60) . "\n";
    echo "🧪 $testName\n";
    echo str_repeat("=", 60) . "\n";
    echo "Status Code: " . $result['status_code'] . "\n";
    echo "Success: " . ($result['success'] ? "✅ YES" : "❌ NO") . "\n";
    if ($result['body']) {
        echo "Response: " . json_encode($result['body'], JSON_PRETTY_PRINT) . "\n";
    }
}

echo "🚀 Testing Basic License System (No Stripe Required)\n";
echo "===================================================\n";
echo "Make sure your Laravel server is running: php artisan serve\n\n";

// Test 1: Basic Server Connection
echo "Test 1: Check if Laravel server is running\n";
$result = makeRequest("$baseUrl/license/validate", [
    'license_key' => 'TEST',
    'mac_address' => '00:11:22:33:44:55'
], 'POST');
printTestResult("Server Connection Test", $result);

// Test 2: Test with Built-in Test License Keys
echo "\nTest 2: Test Built-in License Keys\n";
$testLicenses = [
    'PPT-TEST-ABC123DEF456-7A',
    'PPT-TEST-XYZ789GHI012-3B',
    'PPT-TEST-QWE456RTY789-9C'
];

foreach ($testLicenses as $licenseKey) {
    $result = makeRequest("$baseUrl/license/validate", [
        'license_key' => $licenseKey,
        'mac_address' => '00:11:22:33:44:55'
    ], 'POST');
    printTestResult("Validate License: $licenseKey", $result);
}

// Test 3: Test License Activation
echo "\nTest 3: Test License Activation\n";
$result = makeRequest("$baseUrl/license/activate", [
    'license_key' => 'PPT-TEST-ABC123DEF456-7A',
    'mac_address' => '00:11:22:33:44:55',
    'device_name' => 'Test Device'
], 'POST');
printTestResult("License Activation Test", $result);

// Test 4: Test Invalid License
echo "\nTest 4: Test Invalid License\n";
$result = makeRequest("$baseUrl/license/validate", [
    'license_key' => 'INVALID-LICENSE-KEY',
    'mac_address' => '00:11:22:33:44:55'
], 'POST');
printTestResult("Invalid License Test", $result);

// Test 5: Test License Features Check
echo "\nTest 5: Test License Features Check\n";
$result = makeRequest("$baseUrl/license/check-features", [
    'license_key' => 'PPT-TEST-ABC123DEF456-7A',
    'features' => ['basic_tools', 'color_palette', 'advanced_features']
], 'POST');
printTestResult("License Features Check", $result);

echo "\n" . str_repeat("=", 70) . "\n";
echo "🎉 Basic License System Tests Completed!\n";
echo str_repeat("=", 70) . "\n\n";

echo "📋 Test Results Summary:\n";
echo "- If you see ✅ for most tests, your basic license system is working!\n";
echo "- If you see ❌ for server connection, make sure Laravel is running\n";
echo "- The built-in test licenses should work without any Stripe setup\n\n";

echo "🔧 Next Steps:\n";
echo "1. If basic tests pass, you can proceed to set up Stripe products\n";
echo "2. If tests fail, check your Laravel configuration and database\n";
echo "3. Check Laravel logs: Add-in-Backend/storage/logs/laravel.log\n\n";

echo "🛠️ Troubleshooting:\n";
echo "- Server not running: Run 'php artisan serve' in Add-in-Backend folder\n";
echo "- Database errors: Run 'php artisan migrate' to set up database\n";
echo "- Permission errors: Check file permissions on storage folder\n";
?>
