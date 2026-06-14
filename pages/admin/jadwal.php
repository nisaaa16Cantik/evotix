<?php
require_once '../../includes/config.php';
if (!isAdmin()) redirect(SITE_URL . '/pages/login.php');
$pageTitle = 'Kelola Jadwal';
$msg = ''; $err = '';

// DELETE
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM schedules WHERE id=$id");
    $msg = 'Jadwal berhasil dihapus.';
}

// TAMBAH / EDIT
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $eid      = (int)($_POST['edit_id'] ?? 0);
    $film_id  = (int)($_POST['film_id'] ?? 0);
    $studio   = clean($_POST['studio'] ?? '');
    $tanggal  = clean($_POST['tanggal'] ?? '');
    $jam      = clean($_POST['jam'] ?? '');
    $harga    = (int)($_POST['harga'] ?? 0);

    if (!$film_id || !$studio || !$tanggal || !$jam || !$harga) {
        $err = 'Semua field wajib diisi.';
    } elseif ($eid) {
        $s = $conn->prepare("UPDATE schedules SET film_id=?,studio=?,tanggal=?,jam=?,harga=? WHERE id=?");
        $s->bind_param("isssdi",$film_id,$studio,$tanggal,$jam,$harga,$eid);
        $s->execute();

        // Generate kursi jika belum ada
        $cek = $conn->query("SELECT COUNT(*) as n FROM seats WHERE schedule_id=$eid")->fetch_assoc()['n'];
        if ($cek == 0) generateKursi($conn, $eid);
        $msg = 'Jadwal berhasil diperbarui.';
    } else {
        $s = $conn->prepare("INSERT INTO schedules (film_id,studio,tanggal,jam,harga) VALUES (?,?,?,?,?)");
        $s->bind_param("isssd",$film_id,$studio,$tanggal,$jam,$harga);
        $s->execute();
        $new_id = $conn->insert_id;
        generateKursi($conn, $new_id);
        $msg = 'Jadwal berhasil ditambahkan! Kursi otomatis dibuat (30 kursi).';
    }
}

function generateKursi($conn, $schedule_id) {
    $baris = ['A','B','C','D','E'];
    foreach ($baris as $b) {
        for ($k=1; $k<=6; $k++) {
            $nomor = $b.$k;
            $ins = $conn->prepare("INSERT INTO seats (schedule_id, nomor_kursi, status) VALUES (?,?,'available')");
            $ins->bind_param("is",$schedule_id,$nomor);
            $ins->execute();
        }
    }
}

$films   = $conn->query("SELECT id,judul FROM films WHERE status='tayang' ORDER BY judul")->fetch_all(MYSQLI_ASSOC);
$jadwals = $conn->query("SELECT sc.*, f.judul, (SELECT COUNT(*) FROM seats WHERE schedule_id=sc.id AND status='booked') as terjual, (SELECT COUNT(*) FROM seats WHERE schedule_id=sc.id) as total_kursi FROM schedules sc JOIN films f ON sc.film_id=f.id ORDER BY sc.tanggal DESC, sc.jam")->fetch_all(MYSQLI_ASSOC);

$edit = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $s = $conn->prepare("SELECT * FROM schedules WHERE id=?"); $s->bind_param("i",$eid); $s->execute();
    $edit = $s->get_result()->fetch_assoc();
}
?>
<?php include '../../includes/header.php'; ?>
<div class="admin-wrap">
    <div class="admin-header">
        <a href="dashboard.php" style="color:var(--fire-orange);font-size:14px;">← Dashboard</a>
        <h1 style="margin-top:8px;">KELOLA <span style="color:var(--fire-orange)">JADWAL</span></h1>
    </div>
    <?php if($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
    <?php if($err): ?><div class="alert alert-error"><?= $err ?></div><?php endif; ?>

    <div style="background:var(--fire-mid);border:1px solid var(--border);border-radius:var(--radius-lg);padding:28px;margin-bottom:28px;">
        <h2 style="font-family:var(--font-display);font-size:22px;letter-spacing:1px;margin-bottom:20px;"><?= $edit ? '✏️ Edit Jadwal' : '➕ Tambah Jadwal' ?></h2>
        <form method="POST">
            <?php if($edit): ?><input type="hidden" name="edit_id" value="<?= $edit['id'] ?>"><?php endif; ?>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div class="form-group">
                    <label>Film</label>
                    <select name="film_id" required>
                        <option value="">-- Pilih Film --</option>
                        <?php foreach($films as $f): ?>
                        <option value="<?= $f['id'] ?>" <?= ($edit['film_id']??'')==$f['id']?'selected':'' ?>><?= htmlspecialchars($f['judul']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Studio</label>
                    <select name="studio" required>
                        <?php foreach(['Studio 1','Studio 2','Studio 3','Studio IMAX'] as $s): ?>
                        <option value="<?= $s ?>" <?= ($edit['studio']??'')===$s?'selected':'' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Tanggal</label>
                    <input type="date" name="tanggal" value="<?= $edit['tanggal'] ?? date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label>Jam Tayang</label>
                    <input type="time" name="jam" value="<?= substr($edit['jam']??'10:00:00',0,5) ?>" required>
                </div>
                <div class="form-group">
                    <label>Harga Tiket (Rp)</label>
                    <input type="number" name="harga" value="<?= $edit['harga'] ?? 50000 ?>" min="10000" step="5000" required>
                </div>
            </div>
            <div style="display:flex;gap:12px;margin-top:8px;">
                <button type="submit" class="btn-submit" style="max-width:220px;padding:12px;"><?= $edit ? 'SIMPAN PERUBAHAN' : 'TAMBAH JADWAL' ?></button>
                <?php if($edit): ?><a href="jadwal.php" style="padding:12px 20px;border:1px solid var(--border);border-radius:8px;font-size:14px;display:flex;align-items:center;">Batal</a><?php endif; ?>
            </div>
        </form>
    </div>

    <div style="overflow-x:auto;background:var(--fire-mid);border:1px solid var(--border);border-radius:var(--radius);">
        <table class="data-table">
            <thead><tr><th>Film</th><th>Studio</th><th>Tanggal</th><th>Jam</th><th>Harga</th><th>Kursi</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach($jadwals as $j): ?>
            <tr>
                <td style="font-weight:600;"><?= htmlspecialchars($j['judul']) ?></td>
                <td><?= htmlspecialchars($j['studio']) ?></td>
                <td><?= date('d M Y',strtotime($j['tanggal'])) ?></td>
                <td style="font-family:var(--font-mono);"><?= substr($j['jam'],0,5) ?></td>
                <td style="color:var(--fire-orange);font-weight:600;"><?= rupiah($j['harga']) ?></td>
                <td>
                    <span style="font-size:13px;">
                        <span style="color:#6ee7a0;"><?= $j['terjual'] ?></span>/<?= $j['total_kursi'] ?> terjual
                    </span>
                </td>
                <td style="display:flex;gap:6px;">
                    <a href="?edit=<?= $j['id'] ?>" class="action-btn btn-edit">✏️ Edit</a>
                    <button class="action-btn btn-delete" onclick="confirmDelete('jadwal.php?delete=<?= $j['id'] ?>','<?= date("d/m",strtotime($j["tanggal"])) ?> <?= substr($j["jam"],0,5) ?>')">🗑 Hapus</button>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include '../../includes/footer.php'; ?>
