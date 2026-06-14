<?php
require_once '../../includes/config.php';
if (!isAdmin()) redirect(SITE_URL . '/pages/login.php');
$pageTitle = 'Kelola Pesanan';

// Update status
if (isset($_GET['status']) && isset($_GET['id'])) {
    $id  = (int)$_GET['id'];
    $sts = clean($_GET['status']);
    if (in_array($sts,['pending','paid','cancelled'])) {
        $conn->prepare("UPDATE bookings SET status=? WHERE id=?")->bind_param("si",$sts,$id)->execute();
        // Kalau cancel, release kursi
        if ($sts === 'cancelled') {
            $conn->query("UPDATE seats s JOIN booking_details bd ON s.id=bd.seat_id SET s.status='available' WHERE bd.booking_id=$id");
        }
    }
    redirect(SITE_URL . '/pages/admin/pesanan.php?msg=updated');
}

$msg = isset($_GET['msg']) ? 'Status berhasil diperbarui.' : '';

// Filter
$filter_status = clean($_GET['filter'] ?? '');
$sql = "SELECT b.*, u.nama, u.email, f.judul, s.tanggal, s.jam, s.studio FROM bookings b JOIN users u ON b.user_id=u.id JOIN schedules s ON b.schedule_id=s.id JOIN films f ON s.film_id=f.id";
if ($filter_status) $sql .= " WHERE b.status='" . $conn->real_escape_string($filter_status) . "'";
$sql .= " ORDER BY b.created_at DESC";
$pesanans = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

$total_paid    = $conn->query("SELECT COUNT(*) as n FROM bookings WHERE status='paid'")->fetch_assoc()['n'];
$total_pending = $conn->query("SELECT COUNT(*) as n FROM bookings WHERE status='pending'")->fetch_assoc()['n'];
$total_cancel  = $conn->query("SELECT COUNT(*) as n FROM bookings WHERE status='cancelled'")->fetch_assoc()['n'];
$revenue       = $conn->query("SELECT COALESCE(SUM(total_harga),0) as n FROM bookings WHERE status='paid'")->fetch_assoc()['n'];
?>
<?php include '../../includes/header.php'; ?>
<div class="admin-wrap">
    <div class="admin-header">
        <a href="dashboard.php" style="color:var(--fire-orange);font-size:14px;">← Dashboard</a>
        <h1 style="margin-top:8px;">KELOLA <span style="color:var(--fire-orange)">PESANAN</span></h1>
    </div>
    <?php if($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>

    <!-- Stats -->
    <div class="stat-cards" style="margin-bottom:24px;">
        <div class="stat-card"><div class="stat-label">🎟 Lunas</div><div class="stat-value" style="color:#6ee7a0;"><?= $total_paid ?></div></div>
        <div class="stat-card"><div class="stat-label">⏳ Pending</div><div class="stat-value" style="color:var(--fire-yellow);"><?= $total_pending ?></div></div>
        <div class="stat-card"><div class="stat-label">✕ Dibatalkan</div><div class="stat-value" style="color:#ff8a8a;"><?= $total_cancel ?></div></div>
        <div class="stat-card"><div class="stat-label">💰 Total Pendapatan</div><div class="stat-value" style="font-size:22px;"><?= rupiah($revenue) ?></div></div>
    </div>

    <!-- Filter -->
    <div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap;">
        <?php foreach([''=> 'Semua','paid'=>'Lunas','pending'=>'Pending','cancelled'=>'Dibatalkan'] as $val=>$label): ?>
        <a href="?filter=<?= $val ?>"
           style="padding:7px 16px;border-radius:100px;font-size:13px;font-weight:700;border:1.5px solid <?= $filter_status===$val?'var(--fire-orange)':'var(--border)' ?>;background:<?= $filter_status===$val?'rgba(254,127,66,0.15)':'transparent' ?>;color:<?= $filter_status===$val?'var(--fire-orange)':'var(--text-muted)' ?>;">
            <?= $label ?>
        </a>
        <?php endforeach; ?>
    </div>

    <div style="overflow-x:auto;background:var(--fire-mid);border:1px solid var(--border);border-radius:var(--radius);">
        <table class="data-table">
            <thead><tr><th>Kode</th><th>Pelanggan</th><th>Film</th><th>Jadwal</th><th>Total</th><th>Status</th><th>Update Status</th></tr></thead>
            <tbody>
            <?php if(empty($pesanans)): ?>
            <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:40px;">Belum ada pesanan</td></tr>
            <?php else: ?>
            <?php foreach($pesanans as $p): ?>
            <tr>
                <td style="font-family:var(--font-mono);font-size:12px;color:var(--fire-yellow);"><?= $p['kode_booking'] ?></td>
                <td>
                    <div style="font-weight:600;font-size:13px;"><?= htmlspecialchars($p['nama']) ?></div>
                    <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($p['email']) ?></div>
                </td>
                <td style="font-size:13px;"><?= htmlspecialchars($p['judul']) ?></td>
                <td style="font-size:12px;color:var(--text-muted);"><?= date('d/m',strtotime($p['tanggal'])) ?> <?= substr($p['jam'],0,5) ?><br><?= htmlspecialchars($p['studio']) ?></td>
                <td style="color:var(--fire-orange);font-weight:600;"><?= rupiah($p['total_harga']) ?></td>
                <td><span class="status status-<?= $p['status'] ?>"><?= strtoupper($p['status']) ?></span></td>
                <td>
                    <div style="display:flex;gap:4px;flex-wrap:wrap;">
                        <?php if($p['status']!=='paid'): ?>
                        <a href="?id=<?= $p['id'] ?>&status=paid" class="action-btn" style="background:rgba(34,197,94,0.15);color:#6ee7a0;border:1px solid rgba(34,197,94,0.3);">✓ Lunas</a>
                        <?php endif; ?>
                        <?php if($p['status']!=='pending'): ?>
                        <a href="?id=<?= $p['id'] ?>&status=pending" class="action-btn btn-edit">⏳ Pending</a>
                        <?php endif; ?>
                        <?php if($p['status']!=='cancelled'): ?>
                        <a href="?id=<?= $p['id'] ?>&status=cancelled" class="action-btn btn-delete" onclick="return confirm('Batalkan pesanan ini?')">✕ Batalkan</a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include '../../includes/footer.php'; ?>
