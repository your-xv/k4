
<?php

session_start();

const STATUS = [
    'Menunggu Pembayaran',
    'Dibayar',
    'Berjalan',
    'Selesai',
    'Dibatalkan'
];

/* ========================================
   KONEKSI DAN DATABASE
======================================== */

function db()
{
    static $pdo = null;

    if ($pdo) {
        return $pdo;
    }

    try {
        $pdo = new PDO(
            'mysql:host=localhost;charset=utf8mb4',
            'root',
            '',
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]
        );
    } catch (PDOException $x) {
        die('Koneksi database gagal. Pastikan MySQL di XAMPP sudah dijalankan.');
    }

    // Membuat database
    $pdo->exec("
        CREATE DATABASE IF NOT EXISTS rental_mobil
        CHARACTER SET utf8mb4
    ");

    $pdo->exec("USE rental_mobil");

    // Tabel mobil
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS mobil (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama VARCHAR(100) NOT NULL,
            tipe VARCHAR(40) NOT NULL,
            kursi INT NOT NULL,
            transmisi VARCHAR(20) NOT NULL,
            harga INT NOT NULL,
            aktif TINYINT(1) NOT NULL DEFAULT 1
        )
    ");

    // Tabel pesanan
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS pesanan (
            id INT AUTO_INCREMENT PRIMARY KEY,
            kode VARCHAR(20) NOT NULL UNIQUE,
            mobil_id INT NOT NULL,
            mobil VARCHAR(100) NOT NULL,
            nama VARCHAR(100) NOT NULL,
            hp VARCHAR(30) NOT NULL,
            tgl DATE NOT NULL,
            hari INT NOT NULL,
            total INT NOT NULL,
            bayar VARCHAR(30) NOT NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'Menunggu Pembayaran',
            dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // Tabel admin
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS admin (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL
        )
    ");

    // Data mobil awal
    if (!$pdo->query("SELECT COUNT(*) FROM mobil")->fetchColumn()) {

        $ins = $pdo->prepare("
            INSERT INTO mobil
            (nama, tipe, kursi, transmisi, harga)
            VALUES (?, ?, ?, ?, ?)
        ");

        $mobil = [
        ['Toyota Avanza', 'MPV', 7, 'Manual', 350000],
        ['Daihatsu Xenia', 'MPV', 7, 'Manual', 330000],
        ['Honda Brio', 'City Car', 5, 'Matic', 280000],
        ['Mitsubishi Xpander', 'MPV', 7, 'Matic', 450000],
        ['Toyota Innova Reborn', 'MPV', 7, 'Matic', 600000],
        ['Toyota Fortuner', 'SUV', 7, 'Matic', 1100000],
        ['Toyota Alphard', 'MPV', 7, 'Matic', 1500000],
        ['Toyota Land Cruiser VXR', 'SUV', 7, 'Matic', 2629000000]
    ];

        foreach ($mobil as $r) {
            $ins->execute($r);
        }
    }

    // Membuat akun admin awal
    if (!$pdo->query("SELECT COUNT(*) FROM admin")->fetchColumn()) {

        $stmt = $pdo->prepare("
            INSERT INTO admin (username, password)
            VALUES (?, ?)
        ");

        $stmt->execute([
            'admin',
            password_hash('admin123', PASSWORD_DEFAULT)
        ]);
    }

    return $pdo;
}

/* ========================================
   FUNGSI BANTUAN
======================================== */

// Mengamankan output HTML
function e($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

// Format rupiah
function rp($n)
{
    return 'Rp' . number_format((int) $n, 0, ',', '.');
}

// Membuat token CSRF
function csrf()
{
    $_SESSION['t'] ??= bin2hex(random_bytes(16));

    return '<input type="hidden" name="t" value="' . $_SESSION['t'] . '">';
}

// Memeriksa token CSRF
function cek_csrf()
{
    if (!hash_equals($_SESSION['t'] ?? '', $_POST['t'] ?? '')) {
        die('Sesi tidak valid. Muat ulang halaman.');
    }
}

// Menampilkan badge status
function badge($s)
{
    $k = in_array($s, ['Selesai', 'Dibayar'])
        ? 'ok'
        : ($s === 'Dibatalkan' ? 'bad' : 'warn');

    return '<span class="badge ' . $k . '">' . e($s) . '</span>';
}

/* ========================================
   FUNGSI PENCARIAN
======================================== */

// Mencocokkan huruf awal kata atau isi nama mobil
function cocok($nama, $s)
{
    $s = mb_strtolower(trim($s));

    if ($s === '') {
        return true;
    }

    $n = mb_strtolower($nama);

    foreach (preg_split('/\s+/', $n) as $w) {
        if (str_starts_with($w, $s)) {
            return true;
        }
    }

    return mb_strlen($s) > 1 && str_contains($n, $s);
}

/* ========================================
   HEADER
======================================== */

function head($judul, $aktif)
{
    $menu = [
        'home' => ['index.php', 'Katalog'],
        'cek' => ['cek.php', 'Cek Pesanan'],
        'kontak' => ['kontak.php', 'Contact Us'],
        'admin' => ['admin.php', 'Admin']
    ];

    ?>

    <!DOCTYPE html>
    <html lang="id">

    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title><?= e($judul) ?> – Sewa Mobil K4</title>

        <link rel="stylesheet" href="style.css">

        <link rel="preconnect" href="https://fonts.googleapis.com">

        <link
            href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600&family=Lato:wght@400;700&display=swap"
            rel="stylesheet"
        >
    </head>

    <body>

        <header>
            <div class="nav">

                <div class="logo">
                    SEWA MOBIL <span>K4</span>
                </div>

                <?php foreach ($menu as $k => $m): ?>

                    <a
                        class="lnk<?= $k === $aktif ? ' on' : '' ?>"
                        href="<?= $m[0] ?>"
                    >
                        <?= $m[1] ?>
                    </a>

                <?php endforeach; ?>

            </div>
        </header>

        <main>

    <?php
}

/* ========================================
   FOOTER
======================================== */

function foot()
{
    echo "
        </main>
        <script src=\"script.js\"></script>
        </body>
        </html>
    ";
}
