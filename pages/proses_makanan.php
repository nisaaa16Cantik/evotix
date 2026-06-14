<?php
require_once '../includes/config.php';
if (!isLogin()) redirect(SITE_URL . '/pages/login.php');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(SITE_URL . '/pages/makanan.php');

$booking_id  = (int)($_POST['booking_id'] ?? 0);
$metode      = clean($_POST['metode'] ?? 'qris');
$catatan     = clean($_POST['catatan'] ?? '');
$items_json  = $_POST['items_json'] ?? '{}';

// Parse items
$items = json_decode($items_json, true);
if (empty($items)) redirect(SITE_URL . '/pages/makanan.php');

// Hitung total & simpan order
$total_makanan = 0;
$order_ids = [];
$nama_items = [];

$conn->begin_transaction();
try {
    foreach ($items as $menu_id => $qty) {
        $menu_id = (int)$menu_id;
        $qty     = min(max(1,(int)$qty), 10);

        $ms = $conn->prepare("SELECT nama, harga FROM menu_makanan WHERE id=? AND tersedia=1");
        $ms->bind_param("i", $menu_id); $ms->execute();
        $menu = $ms->get_result()->fetch_assoc();
        if (!$menu) continue;

        $subtotal = $menu['harga'] * $qty;
        $total_makanan += $subtotal;
        $nama_items[] = $menu['nama'] . ' ×' . $qty;

        $ins = $conn->prepare("INSERT INTO order_makanan (booking_id, menu_id, jumlah, subtotal, catatan, status, metode_bayar, created_at) VALUES (?, ?, ?, ?, ?, 'pending', ?, NOW())");
        
        // Cek apakah kolom status & metode_bayar ada, kalau tidak pakai query lama
        if ($ins === false) {
            $ins = $conn->prepare("INSERT INTO order_makanan (booking_id, menu_id, jumlah, subtotal, catatan) VALUES (?, ?, ?, ?, ?)");
            $ins->bind_param("iiids", $booking_id, $menu_id, $qty, $subtotal, $catatan);
        } else {
            $ins->bind_param("iiidss", $booking_id, $menu_id, $qty, $subtotal, $catatan, $metode);
        }
        $ins->execute();
        $order_ids[] = $conn->insert_id;
    }
    $conn->commit();
} catch (Exception $e) {
    $conn->rollback();
    redirect(SITE_URL . '/pages/makanan.php?error=1');
}

// Kode pesanan unik
$kode_order = 'FD-' . strtoupper(substr(uniqid(), -5)) . '-' . rand(10,99);

// Simpan ke session untuk ditampilkan
$_SESSION['order_makanan'] = [
    'kode'    => $kode_order,
    'items'   => $nama_items,
    'total'   => $total_makanan,
    'metode'  => $metode,
    'catatan' => $catatan,
];

$metode_label = ['qris'=>'QRIS','transfer'=>'Transfer Bank','ewallet'=>'E-Wallet','tunai'=>'Bayar di Kasir'];
$pageTitle = 'Pesanan Makanan Berhasil!';
?>
<?php include '../includes/header.php'; ?>

<style>
@media print {
    .navbar,.mobile-menu,.footer,.no-print{display:none!important;}
    body{background:white!important;}
}
.struk {
    max-width:420px; margin:0 auto;
    background:white; border-radius:16px;
    overflow:hidden; color:#333;
    box-shadow:0 0 40px rgba(179,44,26,0.25);
}
.struk-hd {
    background:linear-gradient(135deg,#B32C1A,#FE7F42);
    padding:24px; text-align:center; color:white;
}
.struk-hd h2 { font-size:24px; font-weight:900; letter-spacing:3px; }
.struk-kode { font-family:monospace; font-size:16px; letter-spacing:3px; color:#FFFB97; margin-top:6px; }
.struk-div { height:2px; background:repeating-linear-gradient(90deg,#B32C1A 0,#B32C1A 8px,transparent 8px,transparent 16px); }
.struk-body { padding:20px 24px; }
.struk-row { display:flex; justify-content:space-between; padding:8px 0; border-bottom:1px dashed #eee; font-size:14px; }
.struk-row:last-child { border:none; }
.struk-total { background:#fff5f5; border:2px solid #B32C1A; border-radius:8px; padding:12px 16px; margin:12px 0; display:flex; justify-content:space-between; align-items:center; }
.struk-footer { text-align:center; padding:14px; font-size:11px; color:#aaa; border-top:1px solid #eee; line-height:1.8; }
</style>

<div style="text-align:center;padding:36px 24px 16px;">
    <div style="font-size:60px;margin-bottom:10px;">🍿</div>
    <h1 style="font-family:var(--font-display);font-size:40px;letter-spacing:3px;color:var(--fire-yellow);">PESANAN DITERIMA!</h1>
    <p style="color:var(--text-muted);margin-top:8px;font-size:14px;">Via <strong style="color:var(--fire-orange)"><?= $metode_label[$metode] ?? $metode ?></strong> · Makanan disiapkan sebelum film dimulai</p>

    <!-- Badge metode -->
    <?php if($metode === 'tunai'): ?>
    <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(255,251,151,0.1);border:1px solid rgba(255,251,151,0.3);color:var(--fire-yellow);padding:8px 20px;border-radius:100px;font-size:13px;margin-top:10px;">
        💵 Bayar ke kasir saat tiba di bioskop
    </div>
    <?php else: ?>
    <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(34,197,94,0.1);border:1px solid rgba(34,197,94,0.3);color:#6ee7a0;padding:8px 20px;border-radius:100px;font-size:13px;margin-top:10px;">
        ✓ Pesanan otomatis masuk ke dapur bioskop
    </div>
    <?php endif; ?>
</div>

<!-- Struk -->
<div style="padding:0 24px 20px;">
    <div class="struk">
        <div class="struk-hd">
            <div style="font-size:11px;letter-spacing:2px;margin-bottom:6px;opacity:0.8;">STRUK PESANAN MAKANAN</div>
            <h2>🍿 ORDER FOOD</h2>
            <div class="struk-kode"><?= $kode_order ?></div>
        </div>
        <div class="struk-div"></div>
        <div class="struk-body">
            <?php foreach($nama_items as $item): ?>
            <div class="struk-row">
                <span><?= htmlspecialchars($item) ?></span>
            </div>
            <?php endforeach; ?>
            <?php if($catatan): ?>
            <div class="struk-row"><span style="color:#888;">Catatan</span><span style="text-align:right;max-width:60%;"><?= htmlspecialchars($catatan) ?></span></div>
            <?php endif; ?>
            <div class="struk-row"><span style="color:#888;">Metode Bayar</span><span style="font-weight:700;"><?= $metode_label[$metode] ?? $metode ?></span></div>
            <div class="struk-total">
                <span style="color:#888;font-size:13px;">Total</span>
                <span style="font-size:22px;font-weight:900;color:#B32C1A;">Rp <?= number_format($total_makanan,0,',','.') ?></span>
            </div>
        </div>
        <div class="struk-footer">
            Makanan akan diantarkan ke kursi kamu.<br>
            Simpan struk ini sebagai bukti pesanan.<br>
            <strong>EVOTIX.ID</strong> — Bioskop Online Surabaya
        </div>
    </div>
</div>

<!-- Tombol aksi -->
<div class="no-print" style="max-width:420px;margin:0 auto;padding:0 24px 48px;display:flex;flex-direction:column;gap:10px;">
    <button onclick="window.print()" style="width:100%;padding:13px;background:linear-gradient(135deg,#1a6b4a,#1D9E75);color:white;border:none;border-radius:var(--radius);font-family:var(--font-display);font-size:18px;letter-spacing:2px;cursor:pointer;">
        🖨️ CETAK STRUK
    </button>
    <a href="<?= SITE_URL ?>" style="display:block;text-align:center;padding:13px;background:linear-gradient(135deg,var(--fire-red),var(--fire-orange));color:white;border-radius:var(--radius);font-size:14px;font-weight:700;">
        🎬 Kembali ke Beranda
    </a>
</div>

<?php
// Hapus session setelah ditampilkan
unset($_SESSION['order_makanan']);
?>

<?php include '../includes/footer.php'; ?>
