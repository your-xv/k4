
<?php

require 'inc.php';

/* ========================================
   AMBIL DATA MOBIL
======================================== */

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$st = db()->prepare("
    SELECT *
    FROM mobil
    WHERE id = ? AND aktif = 1
");

$st->execute([$id]);

$m = $st->fetch();

// Jika mobil tidak ditemukan
if (!$m) {
    header('Location: index.php');
    exit;
}

/* ========================================
   PROSES PEMESANAN
======================================== */

$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    cek_csrf();

    $nama = trim($_POST['nama'] ?? '');
    $hp = trim($_POST['hp'] ?? '');
    $tgl = $_POST['tgl'] ?? '';
    $hari = (int) ($_POST['hari'] ?? 0);
    $bayar = $_POST['bayar'] ?? '';

    // Validasi tanggal
    $d = DateTime::createFromFormat('!Y-m-d', $tgl);

    $tanggalValid = $d &&
        $d->format('Y-m-d') === $tgl &&
        $tgl >= date('Y-m-d');

    // Validasi seluruh data
    if (
        $nama === '' ||
        strlen($hp) < 8 ||
        !$tanggalValid ||
        $hari < 1 ||
        $hari > 30 ||
        !in_array(
            $bayar,
            ['Transfer Bank', 'QRIS', 'Tunai saat ambil'],
            true
        )
    ) {

        $err = 'Lengkapi nama, nomor HP, tanggal (tidak boleh lampau), dan lama sewa 1–30 hari.';

    } else {

        // Membuat kode transaksi
        $kode = 'TRX-' . strtoupper(bin2hex(random_bytes(3)));

        // Menghitung total pembayaran
        $total = $m['harga'] * $hari;

        // Menyimpan pesanan ke database
        $st = db()->prepare("
            INSERT INTO pesanan
            (kode, mobil_id, mobil, nama, hp, tgl, hari, total, bayar)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $st->execute([
            $kode,
            $m['id'],
            $m['nama'],
            $nama,
            $hp,
            $tgl,
            $hari,
            $total,
            $bayar
        ]);

        // Mengarahkan ke halaman cek pesanan
        header('Location: cek.php?baru=1&kode=' . $kode);
        exit;
    }
}

/* ========================================
   TAMPILAN HALAMAN SEWA
======================================== */

head('Sewa ' . $m['nama'], 'home');

?>

<h2>
    Sewa <?= e($m['nama']) ?>
</h2>

<div class="card" style="max-width:460px">

    <div class="mu">
        <?= rp($m['harga']) ?> / hari
    </div>

    <form method="post">

        <?= csrf() ?>

        <input
            type="hidden"
            name="id"
            value="<?= (int) $m['id'] ?>"
        >

        <!-- NAMA LENGKAP -->

        <label>
            Nama lengkap
        </label>

        <input
            type="text"
            name="nama"
            value="<?= e($_POST['nama'] ?? '') ?>"
            required
        >

        <!-- NOMOR WHATSAPP -->

        <label>
            No. WhatsApp
        </label>

        <input
            type="tel"
            name="hp"
            inputmode="tel"
            value="<?= e($_POST['hp'] ?? '') ?>"
            required
        >

        <!-- TANGGAL MULAI -->

        <label>
            Tanggal mulai
        </label>

        <input
            type="date"
            name="tgl"
            min="<?= date('Y-m-d') ?>"
            value="<?= e($_POST['tgl'] ?? date('Y-m-d')) ?>"
            required
        >

        <!-- LAMA SEWA -->

        <label>
            Lama sewa (hari)
        </label>

        <input
            id="hari"
            type="number"
            name="hari"
            min="1"
            max="30"
            value="<?= (int) ($_POST['hari'] ?? 1) ?>"
            required
        >

        <!-- METODE PEMBAYARAN -->

        <label>
            Metode pembayaran
        </label>

        <select name="bayar">

            <?php
            $metode = [
                'Transfer Bank',
                'QRIS',
                'Tunai saat ambil'
            ];

            $pilihan = $_POST['bayar'] ?? 'Transfer Bank';
            ?>

            <?php foreach ($metode as $t): ?>

                <option
                    value="<?= e($t) ?>"
                    <?= $pilihan === $t ? 'selected' : '' ?>
                >
                    <?= e($t) ?>
                </option>

            <?php endforeach; ?>

        </select>

        <!-- TOTAL PEMBAYARAN -->

        <p>
            Total:
            <b class="pr" id="total">
                <?= rp($m['harga'] * max(1, (int) ($_POST['hari'] ?? 1))) ?>
            </b>
        </p>

        <!-- PESAN ERROR -->

        <div class="bad">
            <?= e($err) ?>
        </div>

        <!-- TOMBOL -->

        <div class="row">

            <button type="submit" class="p">
                Buat pesanan
            </button>

            <a class="lnk" href="index.php">
                Batal
            </a>

        </div>

    </form>

</div>

<!-- PERHITUNGAN TOTAL -->

<script>
var harga = <?= (int) $m['harga'] ?>;

document.getElementById('hari').addEventListener('input', function () {

    var hari = Math.max(1, parseInt(this.value) || 1);

    var total = harga * hari;

    document.getElementById('total').textContent =
        'Rp' + total.toLocaleString('id-ID');

});
</script>

<?php

foot();
