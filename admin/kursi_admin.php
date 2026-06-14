<?php
require_once '../../includes/config.php';
if (!isAdmin()) redirect(SITE_URL . '/pages/login.php');
$pageTitle = 'Kelola Kursi';

$schedule_id = (int)($_GET['schedule_id'] ?? 0);
$msg = '';

// Reset kursi (jadikan semua available)
if (isset($_GET['reset']) && $schedule_id) {
    $conn->query("UPDATE seats SET status='available', locked_until=NULL WHERE schedule_id=$schedule_id AND status!='booked'");
    $msg = 'Kursi yang terkunci berhasil direset.';
}

// Toggle status kursi manual
if (isset($_GET['toggle'])) {
    $sid = (int)$_GET['toggle'];
    $cur = $conn->query("SELECT status FROM seats WHERE id=$sid")->fetch_assoc()['status'];
    $new = $cur === 'available' ? 'booked' : 'available';
    $conn->query("UPDATE seats SET status='$new', locked_until=NULL WHERE id=$sid");
    redirect(SITE_URL . "/pages/admin/kursi_admin.php?schedule_id=$schedule_id");
}

// Ambil semua jadwal
$jadwals = $conn->query("SELECT sc.*, f.judul FROM schedules sc JOIN films f ON sc.film_id=f.id ORDER BY sc.tanggal DESC, sc.jam")->fetch_all(MYSQLI_ASSOC);

// Kursi jadwal terpilih
$seats = [];
$jadwal_info = null;
if ($schedule_id) {
    $conn->query("UPDATE seats SET status='available', locked_until=NULL WHERE schedule_id=$schedule_id AND status='locked' AND locked_until < NOW()");
    $seats = $conn->query("SELECT * FROM seats WHERE schedule_id=$schedule_id ORDER BY nomor_kursi")->fetch_all(MYSQLI_ASSOC);
    $jadwal_info = $conn->query("SELECT sc.*, f.judul FROM schedules sc JOIN films f ON sc.film_id=f.id WHERE sc.id=$schedule_id")->fetch_assoc();
}

$rows = [];
foreach ($seats as $s) $rows[substr($s['nomor_kursi'],0,1)][] = $s;
?>
<?php include '../../includes/header.php'; ?>
<div class="admin-wrap">
    <div class="admin-header">
        <a href="dashboard.php" style="color:var(--fire-orange);font-size:14px;">← Dashboard</a>
        <h1 style="margin-top:8px;">KELOLA <span style="color:var(--fire-orange)">KURSI</span></h1>
    </div>
    <?php if($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>

    <!-- Pilih Jadwal -->
    <div style="background:var(--fire-mid);border:1px solid var(--border);border-radius:var(--radius-lg);padding:20px;margin-bottom:24px;">
        <label style="font-size:13px;font-weight:700;color:var(--text-muted);display:block;margin-bottom:8px;text-transform:uppercase;letter-spacing:0.5px;">Pilih Jadwal</label>
        <select onchange="window.location='?schedule_id='+this.value" style="width:100%;padding:12px;background:var(--fire-dark);border:1.5px solid var(--border);border-radius:8px;color:var(--text-primary);font-size:14px;">
            <option value="">-- Pilih jadwal --</option>
            <?php foreach($jadwals as $j): ?>
            <option value="<?= $j['id'] ?>" <?= $schedule_id==$j['id']?'selected':'' ?>>
                <?= htmlspecialchars($j['judul']) ?> — <?= $j['studio'] ?> — <?= date('d M',strtotime($j['tanggal'])) ?> <?= substr($j['jam'],0,5) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>

    <?php if ($jadwal_info && !empty($seats)): ?>
    <!-- Info jadwal -->
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
        <div>
            <div style="font-family:var(--font-display);font-size:24px;letter-spacing:1px;"><?= htmlspecialchars($jadwal_info['judul']) ?></div>
            <div style="color:var(--text-muted);font-size:13px;margin-top:4px;"><?= $jadwal_info['studio'] ?> · <?= date('d M Y',strtotime($jadwal_info['tanggal'])) ?> · <?= substr($jadwal_info['jam'],0,5) ?></div>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <?php
            $av  = count(array_filter($seats, fn($s)=>$s['status']==='available'));
            $bk  = count(array_filter($seats, fn($s)=>$s['status']==='booked'));
            $lk  = count(array_filter($seats, fn($s)=>$s['status']==='locked'));
            ?>
            <span style="padding:6px 14px;background:rgba(122,75,71,0.3);border-radius:8px;font-size:13px;font-weight:600;">✅ <?= $av ?> Tersedia</span>
            <span style="padding:6px 14px;background:rgba(34,197,94,0.15);border-radius:8px;font-size:13px;font-weight:600;color:#6ee7a0;">🎟 <?= $bk ?> Terjual</span>
            <span style="padding:6px 14px;background:rgba(179,44,26,0.2);border-radius:8px;font-size:13px;font-weight:600;color:#ff8a8a;">🔒 <?= $lk ?> Terkunci</span>
            <?php if($lk > 0): ?>
            <a href="?schedule_id=<?= $schedule_id ?>&reset=1" class="action-btn btn-edit">🔓 Reset Kunci</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Denah kursi -->
    <div style="background:var(--fire-mid);border:1px solid var(--border);border-radius:var(--radius-lg);padding:28px;margin-bottom:16px;">
        <div class="screen-bar"><div class="screen">L A Y A R</div></div>
        <div class="seat-grid" style="margin-top:20px;">
            <?php foreach($rows as $baris => $baris_seats): ?>
            <div class="seat-row">
                <span class="seat-row-label"><?= $baris ?></span>
                <?php foreach($baris_seats as $s): ?>
                <?php
                $angka = substr($s['nomor_kursi'],1);
                $kelas = $s['status'];
                $warna = $kelas==='booked' ? '#6ee7a0' : ($kelas==='locked' ? '#ff8a8a' : '');
                ?>
                <a href="?schedule_id=<?= $schedule_id ?>&toggle=<?= $s['id'] ?>"
                   class="seat <?= $kelas ?>"
                   title="<?= $s['nomor_kursi'] ?> (<?= $kelas ?>) — Klik untuk toggle"
                   style="<?= $warna?'border-color:'.$warna.';color:'.$warna.';':'' ?>text-decoration:none;">
                    <?= $angka ?>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="seat-legend" style="margin-top:24px;">
            <div class="legend-item"><div class="legend-box leg-available"></div> Tersedia</div>
            <div class="legend-item"><div class="legend-box" style="background:rgba(34,197,94,0.2);border-color:#6ee7a0;"></div> Terjual</div>
            <div class="legend-item"><div class="legend-box" style="background:rgba(179,44,26,0.2);border-color:#ff8a8a;"></div> Terkunci</div>
        </div>
        <p style="text-align:center;color:var(--text-muted);font-size:12px;margin-top:12px;">Klik kursi untuk toggle antara Tersedia ↔ Terjual</p>
    </div>
    <?php elseif($schedule_id): ?>
        <div class="empty-state"><div class="icon">🪑</div><h3>Belum Ada Kursi</h3><p>Tambahkan jadwal dulu untuk generate kursi otomatis.</p></div>
    <?php else: ?>
        <div class="empty-state"><div class="icon">📅</div><h3>Pilih Jadwal</h3><p>Pilih jadwal di atas untuk melihat dan mengelola kursi.</p></div>
    <?php endif; ?>
</div>
<?php include '../../includes/footer.php'; ?>
