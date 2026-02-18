<?php
// pixel.php - server-side forwarder to Meta CAPI
header('Content-Type: application/json');

$raw = file_get_contents('php://input');
if (!$raw) {
    http_response_code(400);
    echo json_encode(['status' => 'no_body']);
    exit;
}

$data = json_decode($raw, true);
if (!is_array($data) || empty($data['event_name'])) {
    http_response_code(400);
    echo json_encode(['status' => 'invalid_payload']);
    exit;
}

$eventName  = $data['event_name'];
$eventId    = $data['event_id'] ?? null;  // ✅ NEW
$payload    = isset($data['payload']) && is_array($data['payload']) ? $data['payload'] : [];
$clientUser = isset($data['user_data']) && is_array($data['user_data']) ? $data['user_data'] : [];

// Pixel + token
$pixelId     = '1895687071046486';
$accessToken = 'EAAJfNKYIae0BQiMqYQXOuwOAUD6ceR30bdh6zQ2bv7vjUS8agE1gJEQdqbP8nlXsicm7GP6cQnCNNUvYz9Ogh3mXSYe8UvHmQDyoZC1vZBKPJcbN65psJR75qkTzXdSYZAJd3zdZBd95if9WgbiFIehBmjzK9ejZAoXmQvswsKfU0ZB3JmJN688cQZCcm97YEdyxgZDZD'; // move to env in production

if (empty($accessToken)) {
    http_response_code(500);
    echo json_encode(['status' => 'missing_access_token']);
    exit;
}

// Helper to hash fields (email, phone, external_id)
function hashField($value) {
    $value = trim(strtolower($value));
    return $value !== '' ? hash('sha256', $value) : null;
}

// ✅ If frontend didn't send event_id, create a best-effort one
if (empty($eventId)) {
    $orderId = $payload['order_id'] ?? $payload['orderId'] ?? null;
    if ($eventName === 'Purchase' && !empty($orderId)) {
        $eventId = "purchase_" . $orderId;
    } else {
        $eventId = bin2hex(random_bytes(8));
    }
}

// Build user_data
$userData = [
    'client_ip_address' => $_SERVER['REMOTE_ADDR']     ?? null,
    'client_user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
];

// fbp / fbc from cookies or JS
if (!empty($_COOKIE['_fbp'])) {
    $userData['fbp'] = $_COOKIE['_fbp'];
} elseif (!empty($clientUser['fbp'])) {
    $userData['fbp'] = $clientUser['fbp'];
}

if (!empty($_COOKIE['_fbc'])) {
    $userData['fbc'] = $_COOKIE['_fbc'];
} elseif (!empty($clientUser['fbc'])) {
    $userData['fbc'] = $clientUser['fbc'];
}

// Hashed identifiers
if (!empty($clientUser['email'])) {
    $userData['em'] = hashField($clientUser['email']);
}
if (!empty($clientUser['phone'])) {
    $userData['ph'] = hashField($clientUser['phone']);
}
if (!empty($clientUser['external_id'])) {
    $userData['external_id'] = hashField($clientUser['external_id']);
}

// Country (not hashed)
if (!empty($clientUser['country'])) {
    $userData['country'] = strtoupper(trim($clientUser['country']));
}

// Remove nulls
$userData = array_filter($userData, fn($v) => !is_null($v));

// Prefer explicit source_url from frontend; fallback to referer
$sourceUrl = $data['event_source_url'] ?? ($_SERVER['HTTP_REFERER'] ?? '');

// Final event structure
$event = [
    'data' => [
        [
            'event_name'       => $eventName,
            'event_time'       => time(),
            'event_id'         => $eventId, // ✅ NEW: DEDUPE KEY
            'event_source_url' => $sourceUrl,
            'action_source'    => 'website',
            'user_data'        => $userData,
            'custom_data'      => $payload
        ]
    ]
];

// Optional: test event code while debugging
$testEventCode = '';
$url = "https://graph.facebook.com/v18.0/{$pixelId}/events?access_token={$accessToken}";
if ($testEventCode !== '') {
    $url .= "&test_event_code=" . urlencode($testEventCode) . "&debug=1";
}

// Send to Meta
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($event));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

if ($response === false) {
    $error = curl_error($ch);
    curl_close($ch);
    http_response_code(500);
    echo json_encode(['status' => 'curl_error', 'error' => $error]);
    exit;
}

curl_close($ch);
http_response_code($httpCode);
echo $response;

