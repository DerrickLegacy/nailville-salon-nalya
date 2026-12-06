<?php
/**
 * Test script to debug EmployerContribution endpoint
 * Run this from browser: http://127.0.0.1:8002/TEST_EMPLOYER_CONTRIBUTION.php
 */

// Test the AJAX endpoint directly
$url = 'http://127.0.0.1:8002/reports/employer-performance?range=Today&report_type=Income';

echo "<h2>Testing EmployerContribution Endpoint</h2>";
echo "<p>URL: <code>$url</code></p>";
echo "<hr>";

// Make the request
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "<h3>HTTP Status: $httpCode</h3>";
echo "<h3>Response:</h3>";
echo "<pre>";
print_r(json_decode($response, true));
echo "</pre>";

echo "<hr>";
echo "<h3>Raw Response:</h3>";
echo "<pre>";
echo htmlspecialchars($response);
echo "</pre>";
