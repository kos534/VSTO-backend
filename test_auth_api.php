<?php

/**
 * Test script for authentication API endpoints
 * Run this with: php test_auth_api.php
 */

$baseUrl = 'http://localhost:8000/api/auth';

// Test data
$testUser = [
    'name' => 'Test User',
    'email' => 'test@example.com',
    'password' => 'password123',
    'password_confirmation' => 'password123',
    'mac_address' => '00:11:22:33:44:55',
    'ip_address' => '192.168.1.100'
];

function makeRequest($url, $data = null, $method = 'GET') {
    $ch = curl_init();
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Accept: application/json'
    ]);
    
    if ($method === 'POST' && $data) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return [
        'code' => $httpCode,
        'body' => $response
    ];
}

echo "Testing Laravel Authentication API\n";
echo "==================================\n\n";

// Test 1: Register a new user
echo "1. Testing user registration...\n";
$registerResponse = makeRequest($baseUrl . '/register', $testUser, 'POST');
echo "Status Code: " . $registerResponse['code'] . "\n";
echo "Response: " . $registerResponse['body'] . "\n\n";

$registerData = json_decode($registerResponse['body'], true);
$token = $registerData['token'] ?? null;

if ($token) {
    echo "✅ Registration successful! Token: " . substr($token, 0, 20) . "...\n\n";
    
    // Test 2: Login with existing user
    echo "2. Testing user login...\n";
    $loginData = [
        'email' => $testUser['email'],
        'password' => $testUser['password'],
        'mac_address' => $testUser['mac_address'],
        'ip_address' => $testUser['ip_address']
    ];
    
    $loginResponse = makeRequest($baseUrl . '/login', $loginData, 'POST');
    echo "Status Code: " . $loginResponse['code'] . "\n";
    echo "Response: " . $loginResponse['body'] . "\n\n";
    
    $loginData = json_decode($loginResponse['body'], true);
    $loginToken = $loginData['token'] ?? null;
    
    if ($loginToken) {
        echo "✅ Login successful! Token: " . substr($loginToken, 0, 20) . "...\n\n";
        
        // Test 3: Verify token
        echo "3. Testing token verification...\n";
        $verifyResponse = makeRequest($baseUrl . '/verify', null, 'GET');
        echo "Status Code: " . $verifyResponse['code'] . "\n";
        echo "Response: " . $verifyResponse['body'] . "\n\n";
        
        if ($verifyResponse['code'] === 200) {
            echo "✅ Token verification successful!\n\n";
        } else {
            echo "❌ Token verification failed!\n\n";
        }
        
        // Test 4: Logout
        echo "4. Testing user logout...\n";
        $logoutResponse = makeRequest($baseUrl . '/logout', [], 'POST');
        echo "Status Code: " . $logoutResponse['code'] . "\n";
        echo "Response: " . $logoutResponse['body'] . "\n\n";
        
        if ($logoutResponse['code'] === 200) {
            echo "✅ Logout successful!\n\n";
        } else {
            echo "❌ Logout failed!\n\n";
        }
    } else {
        echo "❌ Login failed!\n\n";
    }
} else {
    echo "❌ Registration failed!\n\n";
}

echo "Test completed!\n";
