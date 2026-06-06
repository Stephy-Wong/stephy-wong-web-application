<?php
// Function to call mock API and POST
function postAPI($origin, $destination) { 
    $url = "https://sg-mock-api.lalamove.com/route"; 

    $payload = json_encode([ 
    "origin" => $origin, 
    "destination" => $destination 
    ]); 
    
    $ch = curl_init($url);
    curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [ "Content-Type: application/json" ],
    CURLOPT_POSTFIELDS => $payload,
    CURLOPT_TIMEOUT => 20 
    ]);
    
    $result = curl_exec($ch);
    
    if ($result === false) {
    $err = curl_error($ch);
    curl_close($ch); 
    throw new Exception("cURL error: " . $err); 
    } 
    
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $data = json_decode($result, true);

    if (!isset($data['token'])) {
        throw new Exception(
            "No token returned by API. Response: " . $result
        );
    }

    return $data; // expected: { "token": "..." } 
}

// Function to GET waypoints using a token
function getAPI(string $token): array {
    $url = "https://sg-mock-api.lalamove.com/route/" . urlencode($token);

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 25,
    ]);

    $result = curl_exec($ch);

    if ($result === false) {
        $err = curl_error($ch);
        curl_close($ch);
        throw new Exception("cURL error: " . $err);
    }

    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode >= 400) {
        throw new Exception("API error (HTTP $httpCode): " . $result);
    }

    $data = json_decode($result, true);

    // echo "<h3>Raw GET Response</h3>";
    // echo "<pre>";
    // print_r($data);
    // echo "</pre>";

    if (!$data) {
        throw new Exception("Invalid JSON response.");
    }

    // Route still being processed
    if (($data['status'] ?? '') === 'in progress') {
        throw new Exception(
            "Route still processing."
        );
    }

    // Backend failed
    if (($data['status'] ?? '') === 'failure') {
        throw new Exception(
            $data['error'] ?? 'Route generation failed.'
        );
    }

    // Success
    if (($data['status'] ?? '') !== 'success') {
        throw new Exception(
            "Unexpected status: " . ($data['status'] ?? 'unknown')
        );
    }

    $path = $data['path'] ?? [];

    $normalized = [];

    foreach ($path as $i => $point) {

        if (!is_array($point) || count($point) < 2) {
            continue;
        }

        $normalized[] = [
            'seq'   => $i + 1,
            'lat'   => (float)$point[0], // latitude
            'lng'   => (float)$point[1], // longitude
            'label' => (string)($i + 1)
        ];
    }

    return [
    'waypoints' => $normalized,
    'total_distance' => $data['total_distance'] ?? 0,
    'total_time' => $data['total_time'] ?? 0
    ];
}

// Function to poll GET API until route is ready or failed
function getAPIWithPolling(string $token, callable $getAPI, int $maxRetries = 10): array
{
    for ($i = 0; $i < $maxRetries; $i++) {

        $result = $getAPI($token);

        if (($result['status'] ?? '') === 'success') {
            return $result;
        }

        if (($result['status'] ?? '') === 'failure') {
            throw new Exception($result['error'] ?? 'Route failed');
        }

        if (($result['status'] ?? '') === 'in progress') {
            continue;
        }

        throw new Exception("Unknown status returned");
    }

    throw new Exception("Timeout");
}
?>