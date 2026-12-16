<?php
declare(strict_types=1);
// بدون دیتابیس: سفارش داخل ResNum امضاشده (HMAC) نگهداری می‌شود؛ کاتالوگ در یک فایل JSON بیرون از webroot.
$f = getenv('AFD_ENV_FILE') ?: dirname(__DIR__, 3) . '/afd.env';
if (is_file($f)) foreach (parse_ini_file($f) ?: [] as $k => $v) putenv("$k=$v");
function env(string $k): string {
  $v = getenv($k);
  if ($v === false || $v === '') { error_log("AFD missing env $k"); http_response_code(500); exit('config'); }
  return $v;
}
const SEP_TOKEN   = 'https://sep.shaparak.ir/onlinepg/onlinepg';
const SEP_VERIFY  = 'https://sep.shaparak.ir/verifyTxnRandomSessionkey/ipg/VerifyTransaction';
const SEP_REVERSE = 'https://sep.shaparak.ir/verifyTxnRandomSessionkey/ipg/ReverseTransaction';
const SEP_PAGE    = 'https://sep.shaparak.ir/OnlinePG/OnlinePG';

function default_catalog(): array {   // تا وقتی پنل مدیریت فایل نساخته، این مقادیر معتبرند (قیمت: تومان)
  return [
    'p1'=>['n'=>'مدیریت دانلود AFD Pro','c'=>'نرم‌افزار','p'=>490000,'s'=>'42 MB','d'=>'دانلود منیجر سریع با مدیریت صف و ادامه دانلود.','a'=>true],
    'p2'=>['n'=>'قالب وردپرس فروشگاه فایل','c'=>'قالب','p'=>690000,'s'=>'18 MB','d'=>'قالب ریسپانسیو فارسی مخصوص فروش فایل دانلودی.','a'=>true],
    'p3'=>['n'=>'افزونه درگاه بانکی AFD','c'=>'افزونه','p'=>390000,'s'=>'3 MB','d'=>'اتصال امن به درگاه‌های ملت، سامان، سپه و پاسارگاد.','a'=>true],
    'p4'=>['n'=>'افزونه رزرو نوبت پزشک','c'=>'افزونه','p'=>350000,'s'=>'2 MB','d'=>'رزرو آنلاین نوبت دکتر متخصص با HTML و JS.','a'=>true],
    'p5'=>['n'=>'آموزش امنیت وب','c'=>'آموزش','p'=>290000,'s'=>'1.2 GB','d'=>'دوره ویدیویی امنیت سایت و جلوگیری از نفوذ.','a'=>true],
    'p6'=>['n'=>'پک آیکون و رابط کاربری','c'=>'گرافیک','p'=>190000,'s'=>'260 MB','d'=>'بیش از ۸۰۰ آیکون و کامپوننت شیشه‌ای.','a'=>true],
  ];
}
function catalog(bool $all = false): array {
  static $c = null;
  if ($c === null) {
    $c = default_catalog();
    $dir = getenv('DATA_DIR');
    if ($dir && is_file(rtrim($dir, '/') . '/products.json')) {
      $j = json_decode((string)file_get_contents(rtrim($dir, '/') . '/products.json'), true);
      if (is_array($j)) {
        $c = [];
        foreach ($j as $id => $p)
          if (is_string($id) && preg_match('/^p[1-9]$/', $id) && is_array($p) && is_string($p['n'] ?? null) && is_int($p['p'] ?? null))
            $c[$id] = ['n'=>$p['n'],'c'=>(string)($p['c'] ?? ''),'p'=>$p['p'],'s'=>(string)($p['s'] ?? ''),'d'=>(string)($p['d'] ?? ''),'a'=>!empty($p['a'])];
      }
    }
  }
  return $all ? $c : array_filter($c, fn($p) => $p['a']);
}
function save_catalog(array $c): void {
  $f = rtrim(env('DATA_DIR'), '/') . '/products.json'; $t = $f . '.' . bin2hex(random_bytes(4)) . '.tmp';
  file_put_contents($t, json_encode($c, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
  rename($t, $f);
}
function sig(string $d): string { return substr(hash_hmac('sha256', $d, env('SECRET')), 0, 12); }
function make_resnum(array $items): string {
  $body = 'AFD' . str_pad(base_convert((string)time(), 10, 36), 6, '0', STR_PAD_LEFT);
  foreach ($items as $id => $q) $body .= $id[1] . $q;
  return $body . sig($body);
}
function parse_resnum(string $r): ?array {
  if (!preg_match('/^AFD([0-9a-z]{6})((?:[1-9][1-9]){1,6})([0-9a-f]{12})$/', $r, $m)) return null;
  if (!hash_equals(sig(substr($r, 0, -12)), $m[3])) return null;
  $t = (int)base_convert($m[1], 36, 10);
  if ($t > time() + 60 || time() - $t > 7200) return null;
  $cat = catalog(true); $items = []; $tot = 0;
  foreach (str_split($m[2], 2) as $p) {
    $id = 'p' . $p[0]; if (!isset($cat[$id]) || isset($items[$id])) return null;
    $items[$id] = (int)$p[1]; $tot += $cat[$id]['p'] * (int)$p[1];
  }
  return ['items' => $items, 'rial' => $tot * 10];
}
function b64u(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function seal(array $d): string { $p = b64u(json_encode($d)); return $p . '.' . b64u(hash_hmac('sha256', $p, env('SECRET'), true)); }
function unseal(string $t): ?array {
  $a = explode('.', $t); if (count($a) !== 2) return null;
  if (!hash_equals(b64u(hash_hmac('sha256', $a[0], env('SECRET'), true)), $a[1])) return null;
  $d = json_decode(base64_decode(strtr($a[0], '-_', '+/')), true); return is_array($d) ? $d : null;
}
function dl_token(string $id, int $exp): string { return seal(['i' => $id, 'e' => $exp]); }
function sep_post(string $url, array $body): array {
  $ch = curl_init($url);
  curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($body),
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS]);
  $r = curl_exec($ch); curl_close($ch);
  $j = is_string($r) ? json_decode($r, true) : null;
  return is_array($j) ? $j : [];
}
function send_receipt(string $to, string $ref, array $lines, array $links): void {
  if (!filter_var($to, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $to)) return;
  $body = "با تشکر از خرید شما از AFD\nکد پیگیری بانک: $ref\n\n" . implode("\n", $lines)
        . "\n\nلینک‌های دانلود (۲۴ ساعت معتبر):\n" . implode("\n", $links) . "\n\nتیم afdownloader";
  $h = 'From: ' . env('MAIL_FROM') . "\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit";
  if (!mail($to, mb_encode_mimeheader('رسید خرید از AFD', 'UTF-8'), $body, $h)) error_log('AFD receipt mail failed');
}
function sec_headers(): void {
  header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: no-referrer');
  header('X-Frame-Options: DENY'); header('Cache-Control: no-store');
  header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}
