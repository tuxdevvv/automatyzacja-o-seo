<?php
// One-shot hosting check: deletes itself before printing, so it can never stay public.
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
$deleted = @unlink(__FILE__);
$yes = fn($v) => $v ? 'TAK' : 'NIE';
$disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));

echo $deleted ? "Plik skasowany: TAK\n" : "Plik skasowany: NIE - USUN GO RECZNIE!\n";
echo 'PHP: ' . PHP_VERSION . ' (' . PHP_SAPI . ")\n";
echo 'PHP 8.3 lub nowsze: ' . $yes(PHP_VERSION_ID >= 80300) . "\n\nRozszerzenia:\n";
foreach (['ctype', 'curl', 'dom', 'fileinfo', 'filter', 'gd', 'iconv', 'intl', 'mbstring', 'openssl',
    'pdo_mysql', 'session', 'sodium', 'tokenizer', 'xml', 'zip'] as $e) {
    echo "  $e: " . $yes(extension_loaded($e)) . "\n";
}
echo "\nArgon2id: " . $yes(in_array('argon2id', password_algos(), true)) . "\n";
echo "\nFunkcje:\n";
foreach (['proc_open', 'exec', 'symlink', 'mail'] as $f) {
    echo "  $f: " . $yes(function_exists($f) && !in_array($f, $disabled, true)) . "\n";
}
echo "\nLimity:\n";
foreach (['memory_limit', 'max_execution_time', 'upload_max_filesize', 'post_max_size'] as $k) {
    echo "  $k: " . ini_get($k) . "\n";
}
echo '  open_basedir: ' . (ini_get('open_basedir') ? 'ustawione' : 'brak') . "\n";
echo "\nZapis poza folderem publicznym: " . $yes(@is_writable(dirname(__DIR__))) . "\n";
