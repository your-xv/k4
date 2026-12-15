
<?php

require 'inc.php';

/* ========================================
   PENCARIAN PESANAN
======================================== */

$kode = strtoupper(trim($_GET['kode'] ?? ''));

$o = null;

if ($kode !== '') {

    $st = db()->prepare("
        SELECT *
        FROM pesanan
        WHERE kode = ?
    ");

    $st->execute([$kode]);

    $o = $st->fetch();
}

/* ========================================
   HEADER
======================================== */

head('Cek Pesanan', 'cek');

?>

<h2>Cek status pesanan</h2>

<div class="card" style="max-width:460px">

    <?php if ($o && isset($_GET['baru'])): ?>

        <p>
            <b>Pesanan berhasil dibuat.</b>

            Simpan kode
            <b class="pr"><?= e($o['kode']) ?></b>
            untuk cek status.

            Selesaikan pembayaran
            <?= e($o['bayar']) ?>
            sebesar
            <b><?= rp($o['total']) ?></b>.

            Admin akan mengonfirmasi pembayaran.
        </p>

    <?php endif; ?>

    <!-- FORM PENCARIAN -->

    <form method="get" class="row">

        <input
            type="text"
            name="kode"
            value="<?= e($kode) ?>"
            placeholder="TRX-ABC123"
            style="flex:1"
        >

        <button type="submit" class="p">
            Cari
        </button>

    </form>

    <div style="margin-top:12px">

        <?php if ($o): ?>

            <!-- DETAIL PESANAN -->

            <b><?= e($o['mobil']) ?></b>

            <?= badge($o['status']) ?>

            <div class="mu">
                <?= e($o['nama']) ?>
                · mulai <?= e($o['tgl']) ?>
                · <?= (int) $o['hari'] ?> hari
            </div>

            <div>
                Total:
                <b><?= rp($o['total']) ?></b>
                (<?= e($o['bayar']) ?>)
            </div>

        <?php elseif ($kode !== ''): ?>

            <span class="bad">
                Kode tidak ditemukan.
            </span>

        <?php endif; ?>

    </div>

</div>

<?php

foot();
