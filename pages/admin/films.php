<?php
require_once '../../includes/config.php';
if (!isAdmin()) redirect(SITE_URL . '/pages/login.php');
$pageTitle = 'Kelola Film';

$msg = ''; $error = '';

// Buat folder poster jika belum ada
$poster_dir = $_SERVER['DOCUMENT_ROOT'] . '/evotix/images/posters/';
if (!is_dir($poster_dir)) mkdir($poster_dir, 0755, true);

// Fungsi upload foto
function uploadPoster($file, $judul) {
    global $poster_dir;
    if (empty($file['name'])) return null;

    $allowed = ['image/jpeg','image/jpg','image/png','image/webp'];
    if (!in_array($file['type'], $allowed)) return 'error:Format harus JPG, PNG, atau WEBP';
    if ($file['size'] > 3 * 1024 * 1024) return 'error:Ukuran maksimal 3MB';

    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = strtolower(preg_replace('/[^a-z0-9]/i','_',$judul)) . '_' . time() . '.' . $ext;
    $target   = $poster_dir . $filename;

    if (move_uploaded_file($file['tmp_name'], $target)) return $filename;
    return 'error:Gagal upload file';
}

// DELETE
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    // Hapus file poster jika ada
    $old = $conn->query("SELECT poster FROM films WHERE id=$del_id")->fetch_assoc();
    if ($old && $old['poster'] && file_exists($poster_dir . $old['poster'])) {
        unlink($poster_dir . $old['poster']);
    }
    $conn->query("DELETE FROM films WHERE id=$del_id");
    $msg = 'Film berhasil dihapus.';
}

// TAMBAH / EDIT
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $edit_id  = (int)($_POST['edit_id'] ?? 0);
    $judul    = clean($_POST['judul'] ?? '');
    $genre    = clean($_POST['genre'] ?? '');
    $durasi   = (int)($_POST['durasi'] ?? 0);
    $rating   = clean($_POST['rating'] ?? '');
    $sinopsis = clean($_POST['sinopsis'] ?? '');
    $status   = clean($_POST['status'] ?? 'tayang');

    if (empty($judul) || empty($genre)) {
        $error = 'Judul dan genre wajib diisi.';
    } else {
        // Handle upload poster
        $poster_filename = null;
        if (!empty($_FILES['poster']['name'])) {
            $result = uploadPoster($_FILES['poster'], $judul);
            if (str_starts_with($result ?? '', 'error:')) {
                $error = str_replace('error:', '', $result);
            } else {
                $poster_filename = $result;
            }
        }

        if (!$error) {
            if ($edit_id) {
                // Ambil poster lama
                $old = $conn->query("SELECT poster FROM films WHERE id=$edit_id")->fetch_assoc();

                if ($poster_filename) {
                    // Hapus poster lama
                    if ($old['poster'] && file_exists($poster_dir . $old['poster'])) {
                        unlink($poster_dir . $old['poster']);
                    }
                    $stmt = $conn->prepare("UPDATE films SET judul=?,genre=?,durasi=?,rating=?,sinopsis=?,status=?,poster=? WHERE id=?");
                    $stmt->bind_param("ssissssi",$judul,$genre,$durasi,$rating,$sinopsis,$status,$poster_filename,$edit_id);
                } else {
                    $stmt = $conn->prepare("UPDATE films SET judul=?,genre=?,durasi=?,rating=?,sinopsis=?,status=? WHERE id=?");
                    $stmt->bind_param("ssisssi",$judul,$genre,$durasi,$rating,$sinopsis,$status,$edit_id);
                }
                $stmt->execute();
                $msg = 'Film berhasil diperbarui!';
            } else {
                $stmt = $conn->prepare("INSERT INTO films (judul,genre,durasi,rating,sinopsis,status,poster) VALUES (?,?,?,?,?,?,?)");
                $stmt->bind_param("ssissss",$judul,$genre,$durasi,$rating,$sinopsis,$status,$poster_filename);
                $stmt->execute();
                $msg = 'Film berhasil ditambahkan!';
            }
        }
    }
}

$films = $conn->query("SELECT * FROM films ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);

$edit_film = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM films WHERE id=?");
    $stmt->bind_param("i",$eid); $stmt->execute();
    $edit_film = $stmt->get_result()->fetch_assoc();
}

function getPosterEmoji($genre) {
    if (str_contains($genre,'Horror'))    return '👻';
    if (str_contains($genre,'Action'))    return '⚔️';
    if (str_contains($genre,'Romance'))   return '💫';
    if (str_contains($genre,'Animasi'))   return '🦊';
    if (str_contains($genre,'Comedy'))    return '😂';
    if (str_contains($genre,'Thriller'))  return '🔍';
    if (str_contains($genre,'Sci-Fi'))    return '🚀';
    if (str_contains($genre,'Drama'))     return '🎭';
    if (str_contains($genre,'Adventure')) return '🗺️';
    if (str_contains($genre,'Fantasy'))   return '✨';
    return '🎬';
}
?>
<?php include '../../includes/header.php'; ?>

<style>
.poster-preview {
    width: 100px; aspect-ratio: 2/3;
    border-radius: 8px; overflow: hidden;
    background: var(--fire-dark);
    border: 1px solid var(--border);
    display: flex; align-items: center; justify-content: center;
    font-size: 32px; flex-shrink: 0;
}
.poster-preview img { width:100%; height:100%; object-fit:cover; }
.upload-area {
    border: 2px dashed var(--border);
    border-radius: var(--radius);
    padding: 24px;
    text-align: center;
    cursor: pointer;
    transition: all 0.2s;
    position: relative;
}
.upload-area:hover { border-color: var(--fire-orange); background: rgba(254,127,66,0.05); }
.upload-area input[type=file] {
    position: absolute; inset: 0; opacity: 0; cursor: pointer; width:100%; height:100%;
}
.upload-area .icon { font-size: 32px; margin-bottom: 8px; }
.upload-area p { font-size: 13px; color: var(--text-muted); margin: 0; }
.upload-area strong { color: var(--fire-orange); }
#previewBox { display:none; }
#previewImg { width:100px; height:150px; object-fit:cover; border-radius:8px; border:1px solid var(--fire-orange); margin-top:12px; }
</style>

<div class="admin-wrap">
    <div class="admin-header">
        <a href="dashboard.php" style="color:var(--fire-orange);font-size:14px;">← Dashboard</a>
        <h1 style="margin-top:8px;">KELOLA <span style="color:var(--fire-orange)">FILM</span></h1>
    </div>

    <?php if($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
    <?php if($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>

    <!-- Form Tambah/Edit -->
    <div style="background:var(--fire-mid);border:1px solid var(--border);border-radius:var(--radius-lg);padding:28px;margin-bottom:32px;">
        <h2 style="font-family:var(--font-display);font-size:24px;letter-spacing:1px;margin-bottom:20px;">
            <?= $edit_film ? '✏️ Edit Film' : '➕ Tambah Film Baru' ?>
        </h2>

        <form method="POST" enctype="multipart/form-data">
            <?php if($edit_film): ?>
                <input type="hidden" name="edit_id" value="<?= $edit_film['id'] ?>">
            <?php endif; ?>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div class="form-group">
                    <label>Judul Film *</label>
                    <input type="text" name="judul" required value="<?= htmlspecialchars($edit_film['judul'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Genre</label>
                    <input type="text" name="genre" placeholder="Action, Drama" value="<?= htmlspecialchars($edit_film['genre'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Durasi (menit)</label>
                    <input type="number" name="durasi" value="<?= $edit_film['durasi'] ?? 90 ?>">
                </div>
                <div class="form-group">
                    <label>Rating</label>
                    <select name="rating">
                        <?php foreach(['SU','R13+','D17+','D21+'] as $r): ?>
                        <option value="<?= $r ?>" <?= ($edit_film['rating'] ?? '') === $r ? 'selected':'' ?>><?= $r ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Sinopsis</label>
                <textarea name="sinopsis" rows="3" style="resize:vertical;"><?= htmlspecialchars($edit_film['sinopsis'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <option value="tayang" <?= ($edit_film['status']??'') === 'tayang' ? 'selected':'' ?>>Sedang Tayang</option>
                    <option value="akan_datang" <?= ($edit_film['status']??'') === 'akan_datang' ? 'selected':'' ?>>Akan Datang</option>
                    <option value="selesai" <?= ($edit_film['status']??'') === 'selesai' ? 'selected':'' ?>>Selesai Tayang</option>
                </select>
            </div>

            <!-- Upload Poster -->
            <div class="form-group">
                <label>🖼️ Poster Film</label>

                <?php if($edit_film && $edit_film['poster']): ?>
                <div style="display:flex;align-items:center;gap:16px;margin-bottom:12px;padding:12px;background:rgba(254,127,66,0.06);border-radius:8px;border:1px solid var(--border);">
                    <div class="poster-preview">
                        <img src="<?= SITE_URL ?>/images/posters/<?= htmlspecialchars($edit_film['poster']) ?>" alt="Poster">
                    </div>
                    <div>
                        <div style="font-size:13px;color:var(--text-primary);font-weight:600;">Poster saat ini</div>
                        <div style="font-size:12px;color:var(--text-muted);margin-top:2px;"><?= htmlspecialchars($edit_film['poster']) ?></div>
                        <div style="font-size:12px;color:var(--fire-orange);margin-top:6px;">Upload baru untuk mengganti</div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="upload-area" onclick="document.getElementById('posterInput').click()">
                    <input type="file" name="poster" id="posterInput" accept="image/jpeg,image/png,image/webp" onchange="previewPoster(this)">
                    <div class="icon">📸</div>
                    <p><strong>Klik untuk pilih foto</strong> atau drag & drop di sini</p>
                    <p style="margin-top:4px;">JPG, PNG, WEBP · Maks 3MB · Rasio 2:3 (potrait)</p>
                </div>

                <div id="previewBox" style="display:none;margin-top:12px;display:none;align-items:center;gap:12px;">
                    <img id="previewImg" src="" alt="Preview">
                    <div>
                        <div style="font-size:13px;font-weight:600;color:var(--text-primary);">Preview Poster</div>
                        <div id="previewName" style="font-size:12px;color:var(--text-muted);margin-top:2px;"></div>
                        <button type="button" onclick="hapusPreview()" style="margin-top:6px;background:none;border:1px solid var(--fire-red);color:#ff8a8a;border-radius:6px;padding:3px 10px;font-size:12px;cursor:pointer;">✕ Hapus</button>
                    </div>
                </div>
            </div>

            <div style="display:flex;gap:12px;margin-top:8px;">
                <button type="submit" class="btn-submit" style="max-width:220px;padding:12px;">
                    <?= $edit_film ? 'SIMPAN PERUBAHAN' : 'TAMBAH FILM' ?>
                </button>
                <?php if($edit_film): ?>
                    <a href="films.php" style="padding:12px 20px;border:1px solid var(--border);border-radius:8px;font-size:14px;display:flex;align-items:center;">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Tabel Film -->
    <div style="overflow-x:auto;background:var(--fire-mid);border:1px solid var(--border);border-radius:var(--radius);">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Poster</th>
                    <th>Judul</th>
                    <th>Genre</th>
                    <th>Durasi</th>
                    <th>Rating</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if(empty($films)): ?>
                <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:40px;">Belum ada film</td></tr>
            <?php else: ?>
            <?php foreach($films as $f): ?>
            <tr>
                <td>
                    <div class="poster-preview" style="width:50px;">
                        <?php if($f['poster'] && file_exists($poster_dir . $f['poster'])): ?>
                            <img src="<?= SITE_URL ?>/images/posters/<?= htmlspecialchars($f['poster']) ?>" alt="poster">
                        <?php else: ?>
                            <?= getPosterEmoji($f['genre']) ?>
                        <?php endif; ?>
                    </div>
                </td>
                <td style="font-weight:600;"><?= htmlspecialchars($f['judul']) ?></td>
                <td style="color:var(--fire-orange);font-size:13px;"><?= htmlspecialchars($f['genre']) ?></td>
                <td style="color:var(--text-muted);"><?= $f['durasi'] ?> mnt</td>
                <td><span class="film-rating"><?= $f['rating'] ?></span></td>
                <td>
                    <?php if($f['status']==='tayang'): ?>
                        <span class="status status-tayang">TAYANG</span>
                    <?php elseif($f['status']==='akan_datang'): ?>
                        <span class="status status-akan">SEGERA</span>
                    <?php else: ?>
                        <span class="status status-cancelled">SELESAI</span>
                    <?php endif; ?>
                </td>
                <td style="display:flex;gap:6px;flex-wrap:wrap;">
                    <a href="?edit=<?= $f['id'] ?>" class="action-btn btn-edit">✏️ Edit</a>
                    <button class="action-btn btn-delete" onclick="confirmDelete('films.php?delete=<?= $f['id'] ?>','<?= addslashes($f['judul']) ?>')">🗑 Hapus</button>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function previewPoster(input) {
    if (!input.files || !input.files[0]) return;
    const file  = input.files[0];
    const box   = document.getElementById('previewBox');
    const img   = document.getElementById('previewImg');
    const name  = document.getElementById('previewName');
    const reader = new FileReader();
    reader.onload = e => {
        img.src = e.target.result;
        name.textContent = file.name + ' (' + (file.size/1024).toFixed(0) + ' KB)';
        box.style.display = 'flex';
    };
    reader.readAsDataURL(file);
}

function hapusPreview() {
    document.getElementById('posterInput').value = '';
    document.getElementById('previewBox').style.display = 'none';
    document.getElementById('previewImg').src = '';
}
</script>

<?php include '../../includes/footer.php'; ?>
