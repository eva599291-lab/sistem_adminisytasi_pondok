<?php
require 'config.php';
auth();
$back = 'pembayaran.php?' . ($_POST['back'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!post_ok()) {
        flash('Sesi formulir tidak valid atau sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.');
        go($back);
    }
    $a = $_POST['aksi'] ?? '';
    try {
        if ($a === 'bayar') {
            $j = q('SELECT * FROM jenis_pembayaran WHERE id=?', [(int)($_POST['jenis'] ?? 0)])->fetch();
            $jml = (int)($_POST['jumlah'] ?? 0);
            $per = $_POST['periode'] ?? '';
            $sid0 = (int)($_POST['sid'] ?? 0);
            if (!$j || $sid0 < 1 || $jml < 1 || !preg_match('#^(\d{4}-\d{2}|\d{4}/\d{4})$#', $per)) {
                flash('Data pembayaran tidak lengkap atau nominal tidak valid.');
                go($back);
            }
            $paid = (int)q('SELECT COALESCE(SUM(jumlah),0) FROM pembayaran WHERE santri_id=? AND jenis_id=? AND periode=?', [$sid0, $j['id'], $per])->fetchColumn();
            if ($paid + $jml > $j['nominal']) {
                flash('Nominal melebihi sisa tagihan (' . rp($j['nominal'] - $paid) . ').');
                go($back);
            }
            q('INSERT INTO pembayaran(santri_id,jenis_id,periode,jumlah,tanggal) VALUES(?,?,?,?,CURDATE())', [$sid0, $j['id'], $per, $jml]);
            $id = last_id();
            q('UPDATE pembayaran SET no_struk=? WHERE id=?', ['KW-' . date('Y') . '-' . str_pad($id, 5, '0', STR_PAD_LEFT), $id]);
            go('struk.php?id=' . $id);   // struk langsung tampil setelah pembayaran
        } elseif ($a === 'hapus') {
            q('DELETE FROM pembayaran WHERE id=?', [(int)($_POST['id'] ?? 0)]);
            flash('Pembayaran dihapus.');
        }
    } catch (PDOException $ex) {
        flash('Gagal menyimpan ke database: ' . $ex->getMessage());
    }
    go($back);
}
$fa = (int)($_GET['a'] ?? 0);
$fs = trim($_GET['s'] ?? '');
$sid = (int)($_GET['sid'] ?? 0);
$th = (int)($_GET['th'] ?? date('Y'));
$ta = $_GET['ta'] ?? tahun_ajaran_now();
if (!preg_match('#^\d{4}/\d{4}$#', $ta)) $ta = tahun_ajaran_now();
$QS = $_SERVER['QUERY_STRING'] ?? '';

function cell($sid, $j, $per, $P, $QS)
{
    $rows = $P[$j['id']][$per] ?? [];
    $paid = array_sum(array_column($rows, 'jumlah'));
    $sisa = max(0, $j['nominal'] - $paid);
    $st = $sisa ? ($paid ? ['Sebagian', 'g'] : ['Belum', 'p']) : ['Lunas', ''];
    $hid = cf() . '<input type="hidden" name="back" value="' . e($QS) . '"><input type="hidden" name="aksi" value="bayar"><input type="hidden" name="sid" value="' . $sid . '"><input type="hidden" name="jenis" value="' . $j['id'] . '"><input type="hidden" name="periode" value="' . e($per) . '">';
    $h = '<div class="cl"><div class="row"><b>' . e($j['nama']) . '</b><span class="tag ' . $st[1] . '">' . $st[0] . '</span></div>
    <div class="bar"><i style="width:' . min(100, $paid / max(1, $j['nominal']) * 100) . '%"></i></div><div class="mu">' . rp($paid) . ' / ' . rp($j['nominal']) . '</div>';
    foreach ($rows as $r)
        $h .= '<div class="row sm"><span>• ' . date('d/m', strtotime($r['tanggal'])) . ' · ' . rp($r['jumlah']) . '</span><span><a href="struk.php?id=' . $r['id'] . '" target="_blank">🖨 Struk</a>
        <form method="post" class="inl" onsubmit="return confirm(\'Hapus pembayaran ini?\')">' . cf() . '<input type="hidden" name="back" value="' . e($QS) . '"><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="' . $r['id'] . '"><button class="x">×</button></form></span></div>';
    if ($sisa)
        $h .= '<div class="row sm dg"><span>Sisa</span><b>' . rp($sisa) . '</b></div><div class="row" style="justify-content:flex-start">
        <form method="post" class="inl">' . $hid . '<input type="hidden" name="jumlah" value="' . $sisa . '"><button class="btn sm">Bayar Lunas</button></form>
        <form method="post" class="row" style="justify-content:flex-start;margin-top:6px">' . $hid . '<input type="number" name="jumlah" min="1" max="' . $sisa . '" placeholder="Nominal cicilan" required style="width:130px"><button class="btn sm">Cicil</button></form></div>';
    return $h . '</div>';
}

$judul = 'Pembayaran';
include 'inc/header.php';
$AS = q('SELECT id,nama FROM asrama ORDER BY id')->fetchAll();
$w = '1=1';
$pr = [];
if ($fa) {
    $w .= ' AND s.asrama_id=?';
    $pr[] = $fa;
}
if ($fs !== '') {
    $w .= ' AND s.nama LIKE ?';
    $pr[] = '%' . $fs . '%';
}
$list = q("SELECT s.id,s.nama,s.asrama_id,a.nama an FROM santri s JOIN asrama a ON a.id=s.asrama_id WHERE $w ORDER BY s.asrama_id,s.nama LIMIT 300", $pr)->fetchAll();
$grp = [];
foreach ($list as $s) $grp[$s['an']][] = $s;
?>
<form method="get" class="card">
    <h2>Pilih Santri</h2>
    <div class="row"><select name="a">
            <option value="0">Semua asrama</option>
            <?php foreach ($AS as $a): ?><option value="<?= $a['id'] ?>" <?= $a['id'] == $fa ? 'selected' : '' ?>><?= e($a['nama']) ?></option><?php endforeach; ?>
        </select>
        <input name="s" value="<?= e($fs) ?>" placeholder="Cari nama santri"><button class="btn sm">Cari</button>
    </div>
    <div class="pl"><?php foreach ($grp as $an => $ss): ?><div class="ph"><b><?= e($an) ?></b> <span class="mu"><?= count($ss) ?> santri</span></div>
            <div class="pg">
                <?php foreach ($ss as $s): ?><a class="pi <?= $s['id'] == $sid ? 'on' : '' ?>" href="?sid=<?= $s['id'] ?>&a=<?= $fa ?>&s=<?= urlencode($fs) ?>"><?= e($s['nama']) ?></a><?php endforeach; ?></div><?php endforeach; ?>
        <?php if (!$grp): ?><p class="mu">Santri tidak ditemukan.</p><?php endif; ?>
    </div>
</form>
<?php
$S = $sid ? q('SELECT s.*,a.nama an FROM santri s JOIN asrama a ON a.id=s.asrama_id WHERE s.id=?', [$sid])->fetch() : null;
if (!$S) {
    echo '<div class="card mu">Pilih santri untuk melihat dan mencatat pembayarannya.</div>';
    include 'inc/footer.php';
    exit;
}
$P = [];
foreach (q('SELECT * FROM pembayaran WHERE santri_id=? ORDER BY id', [$sid]) as $r) $P[$r['jenis_id']][$r['periode']][] = $r;
$bul = q("SELECT * FROM jenis_pembayaran WHERE periode='bulanan' ORDER BY urutan")->fetchAll();
$tah = q("SELECT * FROM jenis_pembayaran WHERE periode='tahunan' ORDER BY urutan")->fetchAll();
$base = '?sid=' . $sid . '&a=' . $fa . '&s=' . urlencode($fs);
?>
<div class="card">
    <h2><?= e($S['nama']) ?></h2><span class="mu">Asrama <?= e($S['an']) ?></span>
</div>
<?php
$tagih = array_sum(array_column($bul, 'nominal'));
$lunas = $kurang = $terbayar = 0;
$MS = [];
for ($m = 1; $m <= 12; $m++) {
    $per = sprintf('%d-%02d', $th, $m);
    $full = $any = $sk = 0;
    foreach ($bul as $j) {
        $pd = array_sum(array_column($P[$j['id']][$per] ?? [], 'jumlah'));
        $terbayar += $pd;
        if ($pd >= $j['nominal']) $full++;
        if ($pd > 0) $any++;
        $sk += max(0, $j['nominal'] - $pd);
    }
    $ok = count($bul) && $full == count($bul);
    if ($ok) $lunas++;
    if ($any && !$ok) $kurang += $sk;
    $MS[$m] = [$ok ? 'Lunas' : ($any ? 'Sebagian' : 'Belum'), $ok ? '' : ($any ? 'g' : 'p'), ($any && !$ok) ? $sk : 0];
}
?>
<div class="card">
    <div class="row">
        <h2>Pembayaran Bulanan <?= $th ?></h2><span><a class="chip" href="<?= $base ?>&th=<?= $th - 1 ?>&ta=<?= e($ta) ?>">‹</a> <a class="chip" href="<?= $base ?>&th=<?= $th + 1 ?>&ta=<?= e($ta) ?>">›</a></span>
    </div>
    <p class="mu">Tekan <b>Bayar Lunas</b> untuk membayar sisa tagihan, atau isi nominal lalu tekan <b>Cicil</b> bila santri membayar sebagian. Tagihan rutin per bulan <?= rp($tagih) ?> · Terbayar tahun ini <?= rp($terbayar) ?> · <?= $lunas ?> bulan lunas<?= $kurang ? ' · Kekurangan cicilan ' . rp($kurang) : '' ?></p>
    <div class="grid">
        <?php for ($m = 1; $m <= 12; $m++): $per = sprintf('%d-%02d', $th, $m); ?><div class="mc">
                <div class="row"><b><?= bln($m) ?></b><span class="tag <?= $MS[$m][1] ?>"><?= $MS[$m][0] ?></span></div>
                <?php foreach ($bul as $j) echo cell($sid, $j, $per, $P, $QS); ?>
                <?php if ($MS[$m][2]): ?><div class="row sm dg"><span>Kurang</span><b><?= rp($MS[$m][2]) ?></b></div><?php endif; ?>
            </div><?php endfor; ?></div>
</div>
<?php $y = (int)substr($ta, 0, 4); ?>
<div class="card">
    <div class="row">
        <h2>Pembayaran Tahunan</h2><span><?php for ($i = $y - 1; $i <= $y + 1; $i++): $t = $i . '/' . ($i + 1); ?><a class="chip <?= $t == $ta ? 'on' : '' ?>" href="<?= $base ?>&th=<?= $th ?>&ta=<?= $t ?>">TP <?= $t ?></a> <?php endfor; ?></span>
    </div>
    <div class="grid"><?php foreach ($tah as $j) echo '<div class="mc">' . cell($sid, $j, $ta, $P, $QS) . '</div>'; ?></div>
</div>
<?php include 'inc/footer.php'; ?>