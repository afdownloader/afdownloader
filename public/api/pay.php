<?php
declare(strict_types=1);
require __DIR__ . '/lib.php'; sec_headers();
header('Content-Type: application/json; charset=utf-8');
$origin = env('SITE_ORIGIN');
header("Access-Control-Allow-Origin: $origin"); header('Access-Control-Allow-Headers: Content-Type'); header('Vary: Origin');
function out(int $c, array $d): never { http_response_code($c); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') out(204, []);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(405, ['error' => 'method']);
if (($_SERVER['HTTP_ORIGIN'] ?? '') !== $origin) out(403, ['error' => 'origin']);
if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) out(415, ['error' => 'type']);

$in = json_decode(file_get_contents('php://input', false, null, 0, 4096), true);
if (!is_array($in) || !is_array($in['items'] ?? null) || !$in['items'] || count($in['items']) > 6) out(400, ['error' => 'items']);
$items = [];
foreach ($in['items'] as $it) {
  $id = $it['id'] ?? null; $q = $it['qty'] ?? null;
  if (!is_string($id) || !isset(catalog()[$id]) || isset($items[$id]) || !is_int($q) || $q < 1 || $q > 9) out(400, ['error' => 'item']);
  $items[$id] = $q;
}
$phone = (string)($in['phone'] ?? '');
if ($phone !== '' && !preg_match('/^09\d{9}$/', $phone)) out(400, ['error' => 'phone']);

$email = trim((string)($in['email'] ?? ''));
if ($email !== '' && (strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL))) out(400, ['error' => 'email']);

$resnum = make_resnum($items);
$rial = parse_resnum($resnum)['rial'];
$r = sep_post(SEP_TOKEN, ['action' => 'token', 'TerminalId' => env('TERMINAL_ID'), 'Amount' => $rial,
  'ResNum' => $resnum, 'RedirectUrl' => env('CALLBACK_URL'), 'CellNumber' => $phone]);
if (($r['status'] ?? 0) !== 1 || empty($r['token'])) { error_log('SEP token: ' . json_encode($r)); out(502, ['error' => 'gateway']); }
if ($email !== '') setcookie('afd_rc', seal(['r' => $resnum, 'e' => $email]),
  ['expires' => time() + 7200, 'path' => '/api/', 'secure' => true, 'httponly' => true, 'samesite' => 'None']);
out(200, ['token' => $r['token'], 'action' => SEP_PAGE]);
