<?php
declare(strict_types=1);
require __DIR__ . '/lib.php'; sec_headers();
header('Content-Type: application/json; charset=utf-8');
$out = [];
foreach (catalog() as $id => $p) $out[] = ['id'=>$id,'n'=>$p['n'],'c'=>$p['c'],'p'=>$p['p'],'s'=>$p['s'],'d'=>$p['d']];
echo json_encode($out, JSON_UNESCAPED_UNICODE);
