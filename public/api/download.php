<?php
declare(strict_types=1);
require __DIR__ . '/lib.php'; sec_headers();
$t = (string)($_GET['t'] ?? '');
$parts = explode('.', $t);
if (count($parts) !== 2) { http_response_code(403); exit('forbidden'); }
$ok = hash_equals(b64u(hash_hmac('sha256', $parts[0], env('SECRET'), true)), $parts[1]);
$p = $ok ? json_decode(base64_decode(strtr($parts[0], '-_', '+/')), true) : null;
if (!is_array($p) || ($p['e'] ?? 0) < time() || !preg_match('/^p[1-9]$/', (string)($p['i'] ?? '')) || !isset(catalog(true)[$p['i']])) { http_response_code(403); exit('forbidden'); }
$file = rtrim(env('DOWNLOAD_DIR'), '/') . '/' . $p['i'] . '.zip';
if (!is_file($file)) { http_response_code(404); exit('not found'); }
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="afd-' . $p['i'] . '.zip"');
header('Content-Length: ' . filesize($file));
readfile($file);
