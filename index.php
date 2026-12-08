<?php
date_default_timezone_set('Asia/Jakarta');

// Koneksi & pembuatan otomatis database SQLite
$db = new PDO('sqlite:' . __DIR__ . '/guestbook.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec("PRAGMA journal_mode = MEMORY;"); // Mencegah error kunci file di /sdcard Android

// Buat tabel pesan jika belum tersedia
$db->exec("CREATE TABLE IF NOT EXISTS pesan_tamu (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nama TEXT NOT NULL,
    asal TEXT,
    pesan TEXT NOT NULL,
    waktu TEXT NOT NULL
)");

// Simpan pesan baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim'])) {
    $nama  = trim($_POST['nama'] ?? '');
    $asal  = trim($_POST['asal'] ?? '');
    $pesan = trim($_POST['pesan'] ?? '');

    if ($nama !== '' && $pesan !== '') {
        $stmt = $db->prepare("INSERT INTO pesan_tamu (nama, asal, pesan, waktu) VALUES (:nama, :asal, :pesan, :waktu)");
        $stmt->execute([
            ':nama'  => $nama,
            ':asal'  => $asal !== '' ? $asal : 'Umum',
            ':pesan' => $pesan,
            ':waktu' => date('d M Y, H:i') . ' WIB'
        ]);
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// Hapus pesan berdasarkan ID
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    $stmt = $db->prepare("DELETE FROM pesan_tamu WHERE id = :id");
    $stmt->execute([':id' => $id]);
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// Ambil seluruh daftar pesan dari yang terbaru
$daftarPesan = $db->query("SELECT * FROM pesan_tamu ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buku Tamu Digital</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: system-ui, -apple-system, sans-serif; }
        body { background: #f1f5f9; color: #1e293b; padding: 16px; }
        .container { max-width: 600px; margin: 0 auto; }
        .card { background: #ffffff; border-radius: 12px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); margin-bottom: 20px; }
        h1 { font-size: 1.4rem; margin-bottom: 4px; color: #0f172a; }
        .subtitle { font-size: 0.9rem; color: #64748b; margin-bottom: 16px; }
        .form-group { margin-bottom: 12px; }
        label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 4px; color: #334155; }
        input, textarea { width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem; }
        input:focus, textarea:focus { outline: none; border-color: #2563eb; }
        button { width: 100%; padding: 12px; background: #2563eb; color: #fff; border: none; border-radius: 8px; font-size: 1rem; font-weight: 600; cursor: pointer; }
        button:hover { background: #1d4ed8; }
        .list-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
        .badge { background: #dbeafe; color: #1e40af; padding: 4px 10px; border-radius: 999px; font-size: 0.8rem; font-weight: 600; }
        .msg-item { background: #fff; border-radius: 10px; padding: 16px; margin-bottom: 12px; border-left: 4px solid #2563eb; box-shadow: 0 1px 4px rgba(0,0,0,0.04); }
        .msg-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 6px; }
        .msg-name { font-weight: 700; color: #0f172a; }
        .msg-asal { font-size: 0.8rem; color: #2563eb; font-weight: 500; }
        .msg-body { font-size: 0.95rem; line-height: 1.5; color: #334155; margin: 8px 0; }
        .msg-footer { display: flex; justify-content: space-between; align-items: center; font-size: 0.78rem; color: #94a3b8; }
        .btn-del { color: #ef4444; text-decoration: none; font-weight: 600; }
        .empty { text-align: center; color: #64748b; padding: 24px; background: #fff; border-radius: 10px; }
    </style>
</head>
<body>
<div class="container">
    <div class="card">
        <h1>Buku Tamu Digital</h1>
        <p class="subtitle">Silakan isi nama dan pesan Anda di bawah ini.</p>
        <form method="POST">
            <div class="form-group">
                <label for="nama">Nama Lengkap *</label>
                <input type="text" id="nama" name="nama" placeholder="Contoh: Budi Santoso" required>
            </div>
            <div class="form-group">
                <label for="asal">Asal / Instansi</label>
                <input type="text" id="asal" name="asal" placeholder="Contoh: Surabaya / Tamu Undangan">
            </div>
            <div class="form-group">
                <label for="pesan">Pesan / Kesan *</label>
                <textarea id="pesan" name="pesan" rows="3" placeholder="Tulis pesan Anda..." required></textarea>
            </div>
            <button type="submit" name="kirim">Kirim Pesan</button>
        </form>
    </div>

    <div class="list-header">
        <h2>Daftar Pesan Masuk</h2>
        <span class="badge"><?= count($daftarPesan) ?> Pesan</span>
    </div>

    <?php if (empty($daftarPesan)): ?>
        <div class="empty">Belum ada pesan yang tersimpan di database.</div>
    <?php else: ?>
        <?php foreach ($daftarPesan as $row): ?>
            <div class="msg-item">
                <div class="msg-top">
                    <div>
                        <div class="msg-name"><?= htmlspecialchars($row['nama'], ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="msg-asal"><?= htmlspecialchars($row['asal'], ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                </div>
                <div class="msg-body"><?= nl2br(htmlspecialchars($row['pesan'], ENT_QUOTES, 'UTF-8')) ?></div>
                <div class="msg-footer">
                    <span><?= htmlspecialchars($row['waktu'], ENT_QUOTES, 'UTF-8') ?></span>
                    <a class="btn-del" href="?hapus=<?= (int)$row['id'] ?>" onclick="return confirm('Hapus pesan ini?')">Hapus</a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
</body>
</html>