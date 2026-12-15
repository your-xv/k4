
<?php

require 'inc.php';

/* ========================================
   LOGOUT ADMIN
======================================== */

if (isset($_GET['keluar'])) {
    session_destroy();

    header('Location: admin.php');
    exit;
}

/* ========================================
   LOGIN ADMIN
======================================== */

$err = '';

if (($_POST['aksi'] ?? '') === 'login') {

    cek_csrf();

    $st = db()->prepare("
        SELECT *
        FROM admin
        WHERE username = ?
    ");

    $st->execute([$_POST['u'] ?? '']);

    $a = $st->fetch();

    if ($a && password_verify($_POST['p'] ?? '', $a['password'])) {

        session_regenerate_id(true);

        $_SESSION['admin'] = $a['id'];

        header('Location: admin.php');
        exit;

    } else {
        $err = 'Username atau password salah.';
    }
}

/* ========================================
   HALAMAN LOGIN
======================================== */

if (empty($_SESSION['admin'])) {

    head('Login Admin', 'admin');

    ?>

    <h2 class="c" style="margin-top:40px">
        Login Admin
    </h2>

    <div class="card" style="max-width:360px; margin:0 auto">

        <form method="post">

            <?= csrf() ?>

            <input
                type="hidden"
                name="aksi"
                value="login"
            >

            <label style="margin-top:0">
                Username
            </label>

            <input
                type="text"
                name="u"
                required
            >

            <label>
                Password
            </label>

            <input
                type="password"
                name="p"
                required
            >

            <div class="bad">
                <?= e($err) ?>
            </div>

            <p>
                <button type="submit" class="p">
                    Masuk
                </button>
            </p>

        </form>

    </div>

    <?php

    foot();
    exit;
}

/* ========================================
   TAB ADMIN
======================================== */

$tab = in_array($_GET['tab'] ?? '', ['mobil', 'trx'])
    ? $_GET['tab']
    : 'ringkas';

/* ========================================
   PROSES DATA ADMIN
======================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    cek_csrf();

    $aksi = $_POST['aksi'] ?? '';
    $db = db();
    $id = (int) ($_POST['id'] ?? 0);

    // Tambah dan edit mobil
    if ($aksi === 'simpan') {

        $v = [
            trim($_POST['nama'] ?? ''),
            trim($_POST['tipe'] ?? '') ?: 'Lainnya',
            max(1, (int) ($_POST['kursi'] ?? 1)),
            ($_POST['transmisi'] ?? '') === 'Matic'
                ? 'Matic'
                : 'Manual',
            (int) ($_POST['harga'] ?? 0)
        ];

        if ($v[0] !== '' && $v[4] > 0) {

            if ($id) {

                $v[] = $id;

                $db->prepare("
                    UPDATE mobil
                    SET nama=?, tipe=?, kursi=?, transmisi=?, harga=?
                    WHERE id=?
                ")->execute($v);

            } else {

                $db->prepare("
                    INSERT INTO mobil
                    (nama, tipe, kursi, transmisi, harga)
                    VALUES (?, ?, ?, ?, ?)
                ")->execute($v);

            }
        }
    }

    // Mengaktifkan atau menonaktifkan mobil
    if ($aksi === 'toggle') {

        $db->prepare("
            UPDATE mobil
            SET aktif = 1 - aktif
            WHERE id = ?
        ")->execute([$id]);
    }

    // Menghapus mobil
    if ($aksi === 'hapus') {

        $db->prepare("
            DELETE FROM mobil
            WHERE id = ?
        ")->execute([$id]);
    }

    // Mengubah status pesanan
    if (
        $aksi === 'status' &&
        in_array($_POST['status'] ?? '', STATUS, true)
    ) {

        $db->prepare("
            UPDATE pesanan
            SET status = ?
            WHERE id = ?
        ")->execute([
            $_POST['status'],
            $id
        ]);
    }

    header('Location: admin.php?tab=' . $tab);
    exit;
}

/* ========================================
   HEADER ADMIN
======================================== */

$db = db();

head('Admin', 'admin');

?>

<!-- MENU ADMIN -->

<div class="row" style="margin-bottom:12px">

    <?php
    $menuAdmin = [
        'ringkas' => 'Ringkasan',
        'mobil' => 'Kelola Mobil',
        'trx' => 'Transaksi'
    ];
    ?>

    <?php foreach ($menuAdmin as $k => $n): ?>

        <a
            class="lnk<?= $tab === $k ? ' on' : '' ?>"
            href="?tab=<?= $k ?>"
        >
            <?= $n ?>
        </a>

    <?php endforeach; ?>

    <a
        class="lnk"
        style="margin-left:auto"
        href="?keluar=1"
    >
        Keluar
    </a>

</div>

<?php

/* ========================================
   RINGKASAN ADMIN
======================================== */

if ($tab === 'ringkas'):

    $rev = $db->query("
        SELECT COALESCE(SUM(total), 0)
        FROM pesanan
        WHERE status IN ('Dibayar', 'Berjalan', 'Selesai')
    ")->fetchColumn();

    $jml = $db->query("
        SELECT COUNT(*)
        FROM pesanan
    ")->fetchColumn();

    $tunggu = $db->query("
        SELECT COUNT(*)
        FROM pesanan
        WHERE status = 'Menunggu Pembayaran'
    ")->fetchColumn();

    $ada = $db->query("
        SELECT COUNT(*)
        FROM mobil
        WHERE aktif = 1
    ")->fetchColumn();

    $tot = $db->query("
        SELECT COUNT(*)
        FROM mobil
    ")->fetchColumn();

?>

    <div class="stats">

        <div class="card">
            <span class="mu">Pendapatan</span>
            <b><?= rp($rev) ?></b>
        </div>

        <div class="card">
            <span class="mu">Total pesanan</span>
            <b><?= $jml ?></b>
        </div>

        <div class="card">
            <span class="mu">Menunggu bayar</span>
            <b><?= $tunggu ?></b>
        </div>

        <div class="card">
            <span class="mu">Mobil tersedia</span>
            <b><?= $ada ?>/<?= $tot ?></b>
        </div>

    </div>

<?php

/* ========================================
   KELOLA MOBIL
======================================== */

elseif ($tab === 'mobil'):

    $cars = $db->query("
        SELECT *
        FROM mobil
        ORDER BY id
    ")->fetchAll();

    $ed = [
        'id' => 0,
        'nama' => '',
        'tipe' => 'MPV',
        'kursi' => 5,
        'transmisi' => 'Manual',
        'harga' => 300000
    ];

    // Mengambil data mobil untuk diedit
    if (isset($_GET['edit'])) {

        $s = $db->prepare("
            SELECT *
            FROM mobil
            WHERE id = ?
        ");

        $s->execute([(int) $_GET['edit']]);

        $ed = $s->fetch() ?: $ed;
    }

?>

    <!-- TABEL MOBIL -->

    <div class="card tbl">

        <table>

            <tr>
                <th>Mobil</th>
                <th>Tipe</th>
                <th>Harga/hari</th>
                <th>Status</th>
                <th></th>
            </tr>

            <?php foreach ($cars as $c): ?>

                <tr>

                    <td>
                        <?= e($c['nama']) ?>
                    </td>

                    <td>
                        <?= e($c['tipe']) ?>
                    </td>

                    <td>
                        <?= rp($c['harga']) ?>
                    </td>

                    <td>
                        <?php if ($c['aktif']): ?>

                            <span class="ok">
                                Tersedia
                            </span>

                        <?php else: ?>

                            <span class="bad">
                                Nonaktif
                            </span>

                        <?php endif; ?>
                    </td>

                    <td class="row">

                        <!-- AKTIF / NONAKTIF -->

                        <form method="post" action="?tab=mobil">

                            <?= csrf() ?>

                            <input
                                type="hidden"
                                name="aksi"
                                value="toggle"
                            >

                            <input
                                type="hidden"
                                name="id"
                                value="<?= $c['id'] ?>"
                            >

                            <button type="submit" class="s">
                                <?= $c['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                            </button>

                        </form>

                        <!-- EDIT MOBIL -->

                        <a
                            class="lnk s"
                            href="?tab=mobil&edit=<?= $c['id'] ?>"
                        >
                            Edit
                        </a>

                        <!-- HAPUS MOBIL -->

                        <form
                            method="post"
                            action="?tab=mobil"
                            onsubmit="return bukaModalHapus(event, this)"
                        >

                            <?= csrf() ?>

                            <input
                                type="hidden"
                                name="aksi"
                                value="hapus"
                            >

                            <input
                                type="hidden"
                                name="id"
                                value="<?= $c['id'] ?>"
                            >

                            <button type="submit" class="s">
                                Hapus
                            </button>

                        </form>

                    </td>

                </tr>

            <?php endforeach; ?>

        </table>

    </div>

    <!-- FORM TAMBAH / EDIT MOBIL -->

    <h2 style="margin-top:20px">
        <?= $ed['id'] ? 'Edit' : 'Tambah' ?> mobil
    </h2>

    <div class="card" style="max-width:460px">

        <form method="post" 
        action="?tab=mobil"
        enctype="multipart/form-data">

            <?= csrf() ?>

            <input
                type="hidden"
                name="aksi"
                value="simpan"
            >

            <input
                type="hidden"
                name="id"
                value="<?= (int) $ed['id'] ?>"
            >

            <label style="margin-top:0">
                Nama
            </label>

            <input
                type="text"
                name="nama"
                value="<?= e($ed['nama']) ?>"
                required
            >

            <label>
                Tipe
            </label>

            <input
                type="text"
                name="tipe"
                value="<?= e($ed['tipe']) ?>"
            >

            <label>
                Jumlah kursi
            </label>

            <input
                type="number"
                name="kursi"
                min="1"
                value="<?= (int) $ed['kursi'] ?>"
            >

            <label>
                Transmisi
            </label>

            <select name="transmisi">

                <?php foreach (['Manual', 'Matic'] as $t): ?>

                    <option <?= $ed['transmisi'] === $t ? 'selected' : '' ?>>
                        <?= $t ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <label>
                Harga per hari (Rp)
            </label>

            <input
                type="number"
                name="harga"
                min="1"
                value="<?= (int) $ed['harga'] ?>"
                required
            >

            <label>
                Upload Gambar Mobil
            </label>

            <input
                type="file"
                name="gambar"
                accept=".jpg,.jpeg,.png,.webp"
            >

            <small>Maksimal 2 MB.</small>

            <p class="row">

                <button type="submit" class="p">
                    Simpan
                </button>

                <?php if ($ed['id']): ?>

                    <a class="lnk" href="?tab=mobil">
                        Batal
                    </a>

                <?php endif; ?>

            </p>

        </form>

    </div>

<?php

/* ========================================
   TRANSAKSI
======================================== */

else:

    $ord = $db->query("
        SELECT *
        FROM pesanan
        ORDER BY id DESC
    ")->fetchAll();

?>

    <?php if ($ord): ?>

        <div class="card tbl">

            <table>

                <tr>
                    <th>Kode</th>
                    <th>Pelanggan</th>
                    <th>Mobil</th>
                    <th>Sewa</th>
                    <th>Total</th>
                    <th>Status</th>
                </tr>

                <?php foreach ($ord as $o): ?>

                    <tr>

                        <td>
                            <?= e($o['kode']) ?>
                        </td>

                        <td>
                            <?= e($o['nama']) ?>

                            <div class="mu">
                                <?= e($o['hp']) ?>
                            </div>
                        </td>

                        <td>
                            <?= e($o['mobil']) ?>
                        </td>

                        <td>
                            <?= e($o['tgl']) ?>

                            <div class="mu">
                                <?= (int) $o['hari'] ?> hari
                                · <?= e($o['bayar']) ?>
                            </div>
                        </td>

                        <td>
                            <?= rp($o['total']) ?>
                        </td>

                        <td>

                            <form method="post" action="?tab=trx">

                                <?= csrf() ?>

                                <input
                                    type="hidden"
                                    name="aksi"
                                    value="status"
                                >

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= $o['id'] ?>"
                                >

                                <select
                                    name="status"
                                    onchange="this.form.submit()"
                                >

                                    <?php foreach (STATUS as $s): ?>

                                        <option <?= $s === $o['status'] ? 'selected' : '' ?>>
                                            <?= $s ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </table>

        </div>

    <?php else: ?>

        <div class="card mu">
            Belum ada transaksi. Coba buat pesanan dari halaman Katalog.
        </div>

    <?php endif; ?>

<?php endif; ?>

<!-- TEMPEL KODE MODAL DI SINI -->

<!-- MODAL KONFIRMASI HAPUS -->
<div id="modalHapus" class="modal-hapus">
    ...
</div>

<script>
    // JavaScript modal
</script>

<?php foot(); ?>

<?php

foot();
