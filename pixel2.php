<?php
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  echo json_encode(['ok'=>true,'msg'=>'pixel.php is alive. Send POST JSON to use it.']);
  exit;
}


$raw = file_get_contents('php://input');
if (!$raw) { http_response_code(400); echo json_encode(['ok'=>false,'err'=>'no_body']); exit; }

$data = json_decode($raw, true);
if (!is_array($data) || empty($data['event_name'])) {
  http_response_code(400);
  echo json_encode(['ok'=>false,'err'=>'invalid_payload']);
  exit;
}

$PIXEL_ID = '1331612731086222';
$ACCESS_TOKEN = getenv('META_CAPI_TOKEN') ?: '';
if (!$ACCESS_TOKEN) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'err'=>'missing_META_CAPI_TOKEN']);
  exit;
}

$eventName = $data['event_name'];
$eventId   = $data['event_id'] ?? null;
$payload   = (isset($data['payload']) && is_array($data['payload'])) ? $data['payload'] : [];

$ip = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
if (strpos($ip, ',') !== false) $ip = trim(explode(',', $ip)[0]);
$ua  = $_SERVER['HTTP_USER_AGENT'] ?? '';
$fbp = $_COOKIE['_fbp'] ?? null;
$fbc = $_COOKIE['_fbc'] ?? null;

$user_data = [
  'client_ip_address' => $ip,
  'client_user_agent' => $ua,
];
if ($fbp) $user_data['fbp'] = $fbp;
if ($fbc) $user_data['fbc'] = $fbc;

function norm_email($e){
  $e = strtolower(trim((string)$e));
  return ($e !== '' && filter_var($e, FILTER_VALIDATE_EMAIL)) ? $e : '';
}
function norm_bd_phone($p){
  $p = preg_replace('/\D+/', '', (string)$p);
  // accept 11-digit BD local (01XXXXXXXXX) or +8801XXXXXXXXX formats
  if (strlen($p) === 11 && str_starts_with($p, '01')) return '880' . substr($p, 1);
  if (str_starts_with($p, '8801') && strlen($p) === 13) return $p;
  return '';
}
function sha256($v){
  return hash('sha256', $v);
}

$user_in = (isset($data['user']) && is_array($data['user'])) ? $data['user'] : [];
$em = norm_email($user_in['email'] ?? '');
$ph = norm_bd_phone($user_in['phone'] ?? '');

if ($em) $user_data['em'] = [sha256($em)];
if ($ph) $user_data['ph'] = [sha256($ph)];

$event = [
  'event_name' => $eventName,
  'event_time' => time(),
  'action_source' => 'website',
  'user_data' => $user_data,
  'custom_data' => $payload,
];
if ($eventId) $event['event_id'] = $eventId;

$ch = curl_init("https://graph.facebook.com/v20.0/{$PIXEL_ID}/events?access_token=" . urlencode($ACCESS_TOKEN));
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_POST => true,
  CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
  CURLOPT_POSTFIELDS => json_encode(['data' => [$event]]),
  CURLOPT_TIMEOUT => 6,
]);
$res = curl_exec($ch);
$err = curl_error($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($err) { http_response_code(500); echo json_encode(['ok'=>false,'err'=>$err]); exit; }

echo json_encode(['ok'=>($code>=200 && $code<300), 'code'=>$code, 'meta'=>json_decode($res,true)]);



