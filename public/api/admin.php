<?php
declare(strict_types=1);
require __DIR__ . '/lib.php'; sec_headers();
header('X-Robots-Tag: noindex, nofollow');
header('Content-Type: text/html; charset=utf-8');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

$ips = getenv('ADMIN_IPS');   // اختیاری ولی توصیه‌شده: IPهای مجاز، با ویرگول
if ($ips && !in_array($_SERVER['REMOTE_ADDR'] ?? '', array_map('trim', explode(',', $ips)), true)) { http_response_code(404); exit; }

ini_set('session.use_strict_mode', '1'); ini_set('session.use_only_cookies', '1');
session_name('__Host-afdadm');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']);
session_start();

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function rl_file(): string { return rtrim(env('DATA_DIR'), '/') . '/rl-' . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '') . '.json'; }
function attempts(): array {
  $f = rl_file(); $a = is_file($f) ? json_decode((string)file_get_contents($f), true) : [];
  return array_values(array_filter(is_array($a) ? $a : [], fn($t) => is_int($t) && $t > time() - 900));
}

$authed = !empty($_SESSION['ok']) && ($_SESSION['t'] ?? 0) > time() - 1800;   // ۳۰ دقیقه بی‌فعالیتی
if ($authed) $_SESSION['t'] = time(); else unset($_SESSION['ok']);
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
$msg = (string)($_SESSION['flash'] ?? ''); unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) { http_response_code(403); exit('csrf'); }
  $act = (string)($_POST['act'] ?? '');
  if ($act === 'login') {
    if (count(attempts()) >= 5) $msg = 'تلاش بیش از حد؛ ۱۵ دقیقه بعد دوباره امتحان کنید.';
    elseif (password_verify((string)($_POST['pw'] ?? ''), env('ADMIN_HASH'))) {
      session_regenerate_id(true); $_SESSION['ok'] = true; $_SESSION['t'] = time(); $_SESSION['csrf'] = bin2hex(random_bytes(32));
      header('Location: admin.php'); exit;
    } else { $a = attempts(); $a[] = time(); file_put_contents(rl_file(), json_encode($a), LOCK_EX); usleep(400000); $msg = 'رمز نادرست است.'; }
  } elseif ($authed && $act === 'logout') { session_destroy(); header('Location: admin.php'); exit; }
  elseif ($authed && $act === 'save') {
    $new = []; $err = '';
    foreach ((is_array($_POST['p'] ?? null) ? $_POST['p'] : []) as $id => $r) {
      if (!is_string($id) || !preg_match('/^p[1-9]$/', $id) || !is_array($r)) continue;
      foreach ($r as $v) if (!is_scalar($v)) continue 2;
      $n = trim((string)($r['n'] ?? '')); if ($n === '') continue;                 // نام خالی = حذف
      $p = filter_var($r['p'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1000, 'max_range' => 500000000]]);
      if ($p === false) { $err = "قیمت $id نامعتبر است (حداقل ۱۰۰۰ تومان)."; break; }
      $new[$id] = ['n' => mb_substr($n, 0, 80), 'c' => mb_substr(trim((string)($r['c'] ?? '')), 0, 20), 'p' => $p,
                   's' => mb_substr(trim((string)($r['s'] ?? '')), 0, 20), 'd' => mb_substr(trim((string)($r['d'] ?? '')), 0, 200), 'a' => !empty($r['a'])];
    }
    if ($err === '' && !$new) $err = 'حداقل یک محصول لازم است.';
    if ($err === '') { ksort($new); save_catalog($new); $_SESSION['flash'] = 'ذخیره شد ✓'; header('Location: admin.php'); exit; }
    $msg = $err;
  }
}
$csrf = h($_SESSION['csrf']);
echo '<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>مدیریت AFD</title>'
   . '<style>body{font-family:Tahoma,sans-serif;background:#080b14;color:#f4f6ff;margin:0;padding:20px}.b{max-width:1000px;margin:auto;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.2);border-radius:20px;padding:20px}'
   . 'input{font:inherit;color:#fff;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.25);border-radius:10px;padding:7px;width:100%;box-sizing:border-box}'
   . 'button{font:inherit;cursor:pointer;border:0;border-radius:12px;padding:9px 18px;color:#fff;background:linear-gradient(135deg,#5b8cff,#b36bff)}'
   . '.r{display:grid;grid-template-columns:40px 2fr 1fr 1fr .8fr 3fr 50px;gap:6px;margin-bottom:8px;align-items:center}.m{color:#facc15}@media(max-width:760px){.r{grid-template-columns:1fr 1fr}}</style><body><div class="b">';
if (!$authed) {
  echo '<h2>ورود مدیر</h2>' . ($msg ? '<p class="m">' . h($msg) . '</p>' : '')
     . '<form method="post" autocomplete="off"><input type="hidden" name="csrf" value="' . $csrf . '"><input type="hidden" name="act" value="login">'
     . '<p><input type="password" name="pw" placeholder="رمز عبور" required autofocus></p><button>ورود</button></form>';
} else {
  $cat = catalog(true);
  echo '<div style="display:flex;justify-content:space-between"><h2>مدیریت محصولات</h2><form method="post"><input type="hidden" name="csrf" value="' . $csrf . '"><input type="hidden" name="act" value="logout"><button>خروج</button></form></div>'
     . ($msg ? '<p class="m">' . h($msg) . '</p>' : '')
     . '<p style="opacity:.75">نام خالی = حذف محصول. حداکثر ۹ محصول (p1..p9). فایل هر محصول را با SFTP در DOWNLOAD_DIR به نام pN.zip بگذارید. قیمت به تومان.</p>'
     . '<form method="post"><input type="hidden" name="csrf" value="' . $csrf . '"><input type="hidden" name="act" value="save">'
     . '<div class="r"><b>شناسه</b><b>نام</b><b>دسته</b><b>قیمت</b><b>حجم</b><b>توضیح</b><b>فعال</b></div>';
  for ($i = 1; $i <= 9; $i++) {
    $id = "p$i"; $p = $cat[$id] ?? ['n' => '', 'c' => '', 'p' => '', 's' => '', 'd' => '', 'a' => true];
    echo '<div class="r"><span>' . $id . '</span>'
       . '<input name="p[' . $id . '][n]" maxlength="80" value="' . h($p['n']) . '">'
       . '<input name="p[' . $id . '][c]" maxlength="20" value="' . h($p['c']) . '">'
       . '<input name="p[' . $id . '][p]" inputmode="numeric" value="' . h((string)$p['p']) . '">'
       . '<input name="p[' . $id . '][s]" maxlength="20" value="' . h($p['s']) . '">'
       . '<input name="p[' . $id . '][d]" maxlength="200" value="' . h($p['d']) . '">'
       . '<input type="checkbox" name="p[' . $id . '][a]" value="1"' . ($p['a'] ? ' checked' : '') . '></div>';
  }
  echo '<button>ذخیره تغییرات</button></form>';
}
echo '</div>';
