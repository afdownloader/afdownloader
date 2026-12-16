<?php
declare(strict_types=1);
require __DIR__ . '/lib.php'; sec_headers();
header('Content-Type: text/html; charset=utf-8');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'");
function page(string $t, string $m, bool $ok, string $extra = ''): never {
  echo '<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width">'
     . '<body style="font-family:Tahoma;display:grid;place-items:center;min-height:100vh;margin:0;background:#080b14;color:#fff">'
     . '<div style="padding:28px;border-radius:20px;background:rgba(255,255,255,.1);max-width:440px;text-align:center">'
     . '<h2 style="color:' . ($ok ? '#4ade80' : '#f87171') . '">' . htmlspecialchars($t) . '</h2><p>' . htmlspecialchars($m) . '</p>' . $extra . '</div>';
  exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') page('درخواست نامعتبر', 'این صفحه فقط از طرف بانک قابل دسترسی است.', false);

$state = (string)($_POST['State'] ?? ''); $ref = (string)($_POST['RefNum'] ?? ''); $res = (string)($_POST['ResNum'] ?? '');
$o = parse_resnum($res);
if (!$o) page('خطا', 'سفارش نامعتبر یا منقضی شده است.', false);
if ($state !== 'OK' || !preg_match('/^[A-Za-z0-9]{10,80}$/', $ref))
  page('پرداخت ناموفق', 'تراکنش انجام نشد. اگر مبلغی کسر شده باشد توسط بانک برگشت داده می‌شود.', false);

$term = (int)env('TERMINAL_ID');
$v = sep_post(SEP_VERIFY, ['RefNum' => $ref, 'TerminalNumber' => $term]);
$d = $v['TransactionDetail'] ?? [];
$ok = ($v['Success'] ?? false) === true
  && (int)($d['OrginalAmount'] ?? -1) === $o['rial']
  && (string)($d['RefNum'] ?? $ref) === $ref
  && (!isset($d['ResNum']) || (string)$d['ResNum'] === $res);
if (!$ok) {
  if (($v['Success'] ?? false) === true) sep_post(SEP_REVERSE, ['RefNum' => $ref, 'TerminalNumber' => $term]);
  error_log('SEP verify fail: ' . json_encode($v));
  page('تأیید ناموفق', 'پرداخت تأیید نشد و در صورت کسر وجه برگشت داده می‌شود.', false);
}
$exp = time() + 86400; $links = ''; $plain = []; $lines = []; $cat = catalog(true);
foreach ($o['items'] as $id => $q) {
  $u = env('SITE_ORIGIN') . '/api/download.php?t=' . rawurlencode(dl_token($id, $exp));
  $plain[] = $cat[$id]['n'] . ': ' . $u; $lines[] = $cat[$id]['n'] . ' × ' . $q;
  $links .= '<p><a style="color:#8fb0ff" href="' . htmlspecialchars($u) . '">دانلود: ' . htmlspecialchars($cat[$id]['n']) . '</a></p>';
}
$rc = unseal((string)($_COOKIE['afd_rc'] ?? ''));
if ($rc && ($rc['r'] ?? '') === $res && is_string($rc['e'] ?? null)) send_receipt($rc['e'], $ref, $lines, $plain);
setcookie('afd_rc', '', ['expires' => 1, 'path' => '/api/', 'secure' => true, 'httponly' => true, 'samesite' => 'None']);
page('پرداخت موفق ✓', 'کد پیگیری: ' . $ref . ' — لینک‌ها ۲۴ ساعت معتبرند' . ($rc ? ' و رسید به ایمیل شما ارسال شد.' : '؛ همین حالا دانلود کنید.'), true, $links);
