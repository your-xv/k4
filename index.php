
<?php
require 'inc.php';

$q = trim($_GET['q'] ?? '');
$tipe = $_GET['tipe'] ?? '';

$semua = db()->query("SELECT * FROM mobil ORDER BY id")->fetchAll();

$tipeList = array_values(array_unique(array_column($semua, 'tipe')));

// Filter kategori menggunakan PHP
$list = array_filter($semua, function ($c) use ($tipe, $q) {
    return ($tipe === '' || $c['tipe'] === $tipe)
        && cocok($c['nama'], $q);
});

head('Katalog', 'home');
?>

<div class="hero">
    <h1>Berkendara dengan <em>tenang</em> dan kenyamanan</h1>
    <p>Armada terawat, proses sewa mudah, dan layanan yang menjaga perjalanan Anda tetap istimewa.</p>
</div>

<h2>Daftar Kendaraan</h2>

<form class="srch" method="get" autocomplete="off">

    <span class="si">
        <svg width="18" height="18" viewBox="0 0 24 24"
            fill="none" stroke="currentColor" stroke-width="2"
            stroke-linecap="round">
            <circle cx="11" cy="11" r="7"/>
            <path d="M20 20l-3.5-3.5"/>
        </svg>
    </span>

    <input
        id="cari-in"
        name="q"
        value="<?= e($q) ?>"
        placeholder="Cari mobil, misalnya Avanza"
        autocomplete="off"
    >

    <?php if ($tipe !== ''): ?>
        <input type="hidden" name="tipe" value="<?= e($tipe) ?>">
    <?php endif; ?>

    <button type="submit" class="p">Cari</button>

</form>

<div class="mu" id="jumlah-mobil" style="margin-bottom:12px">
    Ditemukan <?= count($list) ?> kendaraan.
</div>

<div class="row" style="margin-bottom:14px">

    <a class="lnk s<?= $tipe === '' ? ' on' : '' ?>"
       href="?q=<?= urlencode($q) ?>">
        Semua
    </a>

    <?php foreach ($tipeList as $t): ?>
        <a
            class="lnk s<?= $tipe === $t ? ' on' : '' ?>"
            href="?tipe=<?= urlencode($t) ?>&q=<?= urlencode($q) ?>"
        >
            <?= e($t) ?>
        </a>
    <?php endforeach; ?>

</div>


<div class="grid" id="daftar-kendaraan">

    <?php foreach ($list as $c): ?>

    <?php
    $gambarMobil = [
        'Toyota Avanza' => 'avanza.jpg',
        'Daihatsu Xenia' => 'Xenia.webp',
        'Honda Brio' => 'brio.jpg',
        'Mitsubishi Xpander' => 'xpander.jpg',
        'Toyota Innova Reborn' => 'innova.jpg',
        'Toyota Fortuner' => 'fortuner.jpg',
        'Toyota Alphard' => 'alphard.jpg'
    ];

    $namaGambar = $gambarMobil[$c['nama']] ?? 'mobil.jpeg';
    ?>

    <div class="card kendaraan"
         data-nama="<?= e(strtolower($c['nama'])) ?>">

        <div class="img">
            <img src="GAMBAR/<?= e($namaGambar) ?>"
                 alt="<?= e($c['nama']) ?>">
        </div>

        <b><?= e($c['nama']) ?></b>

        <div class="mu">
            <?= e($c['tipe']) ?>
            · <?= (int)$c['kursi'] ?> kursi
            · <?= e($c['transmisi']) ?>
        </div>

        <p class="pr">
            <?= rp($c['harga']) ?>
            <span class="mu">/ hari</span>
        </p>

        <?php if ($c['aktif']): ?>
            <a class="lnk w" href="sewa.php?id=<?= (int)$c['id'] ?>">
                Sewa sekarang
            </a>
        <?php else: ?>
            <span class="lnk w mu">Tidak tersedia</span>
        <?php endif; ?>

        </div>

    <?php endforeach; ?>

    <div class="card mu" id="tidak-ada" style="display:none">
        Mobil tidak ditemukan.
    </div>

</div>

<script>
const inputCari = document.getElementById('cari-in');
const kendaraan = document.querySelectorAll('.kendaraan');
const tidakAda = document.getElementById('tidak-ada');
const jumlahMobil = document.getElementById('jumlah-mobil');

function cariMobil() {

    const kata = inputCari.value.toLowerCase().trim();
    let jumlah = 0;

    kendaraan.forEach(function(mobil) {

        const nama = mobil.dataset.nama;

        if (nama.includes(kata)) {
            mobil.style.display = '';
            jumlah++;
        } else {
            mobil.style.display = 'none';
        }

    });

    tidakAda.style.display = jumlah === 0 ? '' : 'none';

    jumlahMobil.textContent = 'Ditemukan ' + jumlah + ' kendaraan.';

}

inputCari.addEventListener('input', cariMobil);

// Jalankan pencarian saat halaman pertama kali dibuka
cariMobil();
</script>

<?php foot(); ?>
