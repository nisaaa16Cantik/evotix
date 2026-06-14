<?php
require_once '../../includes/config.php';
if (!isAdmin()) redirect(SITE_URL . '/pages/login.php');
$pageTitle = 'Dashboard Admin';

$stat_films   = $conn->query("SELECT COUNT(*) as n FROM films")->fetch_assoc()['n'];
$stat_users   = $conn->query("SELECT COUNT(*) as n FROM users WHERE role='user'")->fetch_assoc()['n'];
$stat_booking = $conn->query("SELECT COUNT(*) as n FROM bookings WHERE status='paid'")->fetch_assoc()['n'];
$stat_revenue = $conn->query("SELECT COALESCE(SUM(total_harga),0) as n FROM bookings WHERE status='paid'")->fetch_assoc()['n'];
$stat_pending = $conn->query("SELECT COUNT(*) as n FROM bookings WHERE status='pending'")->fetch_assoc()['n'];

$pesanan = $conn->query("SELECT b.*, u.nama, f.judul FROM bookings b JOIN users u ON b.user_id=u.id JOIN schedules s ON b.schedule_id=s.id JOIN films f ON s.film_id=f.id ORDER BY b.created_at DESC LIMIT 8")->fetch_all(MYSQLI_ASSOC);
?>
<?php include '../../includes/header.php'; ?>

<div class="admin-wrap">
    <div class="admin-header">
        <h1>DASHBOARD <span style="color:var(--fire-orange)">ADMIN</span></h1>
        <p style="color:var(--text-muted);">Selamat datang, <?= htmlspecialchars($_SESSION['user_nama']) ?> 👋</p>
    </div>

    <div class="stat-cards">
        <div class="stat-card"><div class="stat-label">🎬 Total Film</div><div class="stat-value"><?= $stat_films ?></div></div>
        <div class="stat-card"><div class="stat-label">👤 Total Pengguna</div><div class="stat-value"><?= $stat_users ?></div></div>
        <div class="stat-card"><div class="stat-label">🎟 Tiket Terjual</div><div class="stat-value"><?= $stat_booking ?></div></div>
        <div class="stat-card"><div class="stat-label">⏳ Menunggu Bayar</div><div class="stat-value" style="color:var(--fire-yellow);"><?= $stat_pending ?></div></div>
        <div class="stat-card" style="grid-column:span 2 / auto;"><div class="stat-label">💰 Total Pendapatan</div><div class="stat-value" style="font-size:28px;"><?= rupiah($stat_revenue) ?></div></div>
    </div>

    <!-- Menu Admin -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:32px;">
        <a href="films.php" style="display:flex;align-items:center;gap:12px;background:var(--fire-mid);border:1px solid var(--border);border-radius:var(--radius);padding:16px;text-decoration:none;transition:all 0.2s;" onmouseover="this.style.borderColor='var(--fire-orange)'" onmouseout="this.style.borderColor='var(--border)'">
            <span style="font-size:28px;">🎬</span>
            <div><div style="font-family:var(--font-display);font-size:16px;letter-spacing:1px;">Kelola Film</div><div style="font-size:12px;color:var(--text-muted);">Tambah, edit, hapus</div></div>
        </a>
        <a href="jadwal.php" style="display:flex;align-items:center;gap:12px;background:var(--fire-mid);border:1px solid var(--border);border-radius:var(--radius);padding:16px;text-decoration:none;transition:all 0.2s;" onmouseover="this.style.borderColor='var(--fire-orange)'" onmouseout="this.style.borderColor='var(--border)'">
            <span style="font-size:28px;">📅</span>
            <div><div style="font-family:var(--font-display);font-size:16px;letter-spacing:1px;">Kelola Jadwal</div><div style="font-size:12px;color:var(--text-muted);">Atur studio & waktu</div></div>
        </a>
        <a href="kursi_admin.php" style="display:flex;align-items:center;gap:12px;background:var(--fire-mid);border:1px solid var(--border);border-radius:var(--radius);padding:16px;text-decoration:none;transition:all 0.2s;" onmouseover="this.style.borderColor='var(--fire-orange)'" onmouseout="this.style.borderColor='var(--border)'">
            <span style="font-size:28px;">🪑</span>
            <div><div style="font-family:var(--font-display);font-size:16px;letter-spacing:1px;">Kelola Kursi</div><div style="font-size:12px;color:var(--text-muted);">Layout per studio</div></div>
        </a>
        <a href="pesanan.php" style="display:flex;align-items:center;gap:12px;background:var(--fire-mid);border:1px solid var(--border);border-radius:var(--radius);padding:16px;text-decoration:none;transition:all 0.2s;" onmouseover="this.style.borderColor='var(--fire-orange)'" onmouseout="this.style.borderColor='var(--border)'">
            <span style="font-size:28px;">📋</span>
            <div><div style="font-family:var(--font-display);font-size:16px;letter-spacing:1px;">Kelola Pesanan</div><div style="font-size:12px;color:var(--text-muted);">Update status transaksi</div></div>
        </a>
    </div>

    <h2 style="font-family:var(--font-display);font-size:24px;letter-spacing:1px;margin-bottom:16px;">Pesanan Terbaru</h2>
    <div style="overflow-x:auto;background:var(--fire-mid);border:1px solid var(--border);border-radius:var(--radius);">
        <table class="data-table">
            <thead><tr><th>Kode</th><th>Pelanggan</th><th>Film</th><th>Total</th><th>Status</th><th>Waktu</th></tr></thead>
            <tbody>
            <?php if(empty($pesanan)): ?>
            <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:40px;">Belum ada pesanan</td></tr>
            <?php else: ?>
            <?php foreach($pesanan as $p): ?>
            <tr>
                <td style="font-family:var(--font-mono);color:var(--fire-yellow);font-size:12px;"><?= $p['kode_booking'] ?></td>
                <td><?= htmlspecialchars($p['nama']) ?></td>
                <td><?= htmlspecialchars($p['judul']) ?></td>
                <td style="color:var(--fire-orange);font-weight:600;"><?= rupiah($p['total_harga']) ?></td>
                <td><span class="status status-<?= $p['status'] ?>"><?= strtoupper($p['status']) ?></span></td>
                <td style="color:var(--text-muted);font-size:12px;"><?= date('d/m H:i',strtotime($p['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include '../../includes/footer.php'; ?>
