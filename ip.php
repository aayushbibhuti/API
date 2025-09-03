<?php

// Set the path to the IP list file
$ipListFile = 'ip.json';

// Get the IP address from the query parameter
if (isset($_GET['ip'])) {
    $ipAddress = $_GET['ip'];
} else {
    http_response_code(400);
    echo json_encode(['error' => 'IP address is required']);
    exit;
}

// Validate the IP address using a regular expression
$ipRegex = '/^(\d{1,3}\.){3}\d{1,3}$/';
if (!preg_match($ipRegex, $ipAddress)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid IP address format']);
    exit;
}

// Check if the IP is allowed based on rate limiting
$rateLimit = 5; // Number of requests per second
$lastRequestTime = @file_get_contents('last_request_time.txt');
if ($lastRequestTime) {
    $timeDiff = time() - intval($lastRequestTime);
    if ($timeDiff < 1 && file_exists('request_count.txt')) {
        $requestCount = intval(file_get_contents('request_count.txt'));
        if ($requestCount >= $rateLimit) {
            http_response_code(429); // Too Many Requests
            echo json_encode(['error' => 'Rate limit exceeded']);
            exit;
        }
    } else {
        file_put_contents('last_request_time.txt', time());
        file_put_contents('request_count.txt', 1);
    }
} else {
    file_put_contents('last_request_time.txt', time());
    file_put_contents('request_count.txt', 1);
}

// Load the list of IPs from the JSON file
$ipList = json_decode(file_get_contents($ipListFile), true);

// Check if the IP address is in the list
if (in_array($ipAddress, $ipList)) {
    echo json_encode(['result' => 'yes']);
} else {
    echo json_encode(['result' => 'no']);
}

?>