<?php
// ALAT PEMERIKSA - hapus file ini setelah selesai dipakai.
ob_start();
header('Content-Type: text/html; charset=utf-8');
echo '<h2>Pemeriksaan SIA Pesantren</h2><pre>';
echo 'Versi PHP : ' . PHP_VERSION . "\n";
echo 'PDO MySQL : ' . (extension_loaded('pdo_mysql') ? 'aktif' : 'TIDAK AKTIF') . "\n\n";
echo "<b>Sintaks file PHP</b>\n";
$files = array_merge(glob(__DIR__ . '/*.php'), glob(__DIR__ . '/inc/*.php'));
foreach ($files as $f) {
    try {
        token_get_all(file_get_contents($f), TOKEN_PARSE);
        echo 'OK     ' . basename($f) . "\n";
    } catch (ParseError $e) {
        echo 'ERROR  ' . basename($f) . ' baris ' . $e->getLine() . ': ' . htmlspecialchars($e->getMessage()) . "\n";
    }
}
echo "\n<b>Database</b>\n";
require_once __DIR__ . '/config.php';
foreach (['users', 'asrama', 'santri', 'jenis_pembayaran', 'pembayaran', 'kriteria_saw'] as $t) {
    try {
        $n = q("SELECT COUNT(*) FROM `$t`")->fetchColumn();
        echo "OK     tabel $t ($n baris)\n";
    } catch (Throwable $e) {
        echo "ERROR  tabel $t: " . htmlspecialchars($e->getMessage()) . "\n";
    }
}
echo '</pre>';
