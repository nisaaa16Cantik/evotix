<?php
require_once '../includes/config.php';
$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect(SITE_URL);

$stmt = $conn->prepare("SELECT * FROM films WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$film = $stmt->get_result()->fetch_assoc();
if (!$film) redirect(SITE_URL);

$jstmt = $conn->prepare("SELECT * FROM schedules WHERE film_id = ? AND tanggal >= CURDATE() ORDER BY tanggal, jam");
$jstmt->bind_param("i", $id);
$jstmt->execute();
$jadwals = $jstmt->get_result()->fetch_all(MYSQLI_ASSOC);

$pageTitle = $film['judul'];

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
<?php include '../includes/header.php'; ?>

<div class="detail-hero" style="display: flex; gap: 45px; align-items: flex-start; flex-wrap: wrap; margin-top: 20px;">
    <div>
        <div class="detail-poster" style="padding:0; overflow:hidden; display:flex; align-items:center; justify-content:center; min-height:450px; width:320px; background:var(--fire-mid); border-radius:var(--radius); box-shadow: 0 8px 24px rgba(0,0,0,0.3);">
            <?php if (!empty($film['poster'])): ?>
                <img src="../images/posters/<?= htmlspecialchars($film['poster']) ?>"
                     alt="<?= htmlspecialchars($film['judul']) ?>"
                     style="width:100%; height:100%; object-fit:cover; display:block;">
            <?php else: ?>
                <div style="font-size:72px; display:flex; align-items:center; justify-content:center; width:100%;">
                    <?= getPosterEmoji($film['genre']) ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="detail-info" style="flex: 1; min-width: 300px;">
        <h1 style="margin-top: 0; margin-bottom: 16px; font-size: 42px; font-family: var(--font-display); letter-spacing: 1px;"><?= htmlspecialchars($film['judul']) ?></h1>

        <div class="detail-tags" style="margin-bottom: 24px;">
            <?php foreach (explode(',', $film['genre']) as $g): ?>
                <span class="tag tag-genre"><?= trim($g) ?></span>
            <?php endforeach; ?>
            <span class="tag tag-rating"><?= htmlspecialchars($film['rating']) ?></span>
            <span class="tag tag-duration">⏱ <?= $film['durasi'] ?> menit</span>
        </div>

        <p class="detail-synopsis" style="line-height: 1.8; color: var(--text-muted); margin-bottom: 32px; font-size: 16px;"><?= nl2br(htmlspecialchars($film['sinopsis'])) ?></p>

        <?php if ($film['status'] !== 'tayang'): ?>
            <div class="alert alert-warning">🕐 Film ini belum tayang. Pantau terus jadwalnya!</div>
        <?php elseif (empty($jadwals)): ?>
            <div class="alert alert-warning">Jadwal tayang belum tersedia untuk film ini.</div>
        <?php else: ?>
        <div class="jadwal-section">
            <h2 style="font-size: 20px; margin-bottom: 16px;">Pilih Jadwal</h2>
            <div class="jadwal-grid">
                <?php foreach ($jadwals as $j): ?>
                <a href="kursi.php?schedule_id=<?= $j['id'] ?>" class="jadwal-btn">
                    <span class="jadwal-jam"><?= substr($j['jam'], 0, 5) ?></span>
                    <span class="jadwal-studio"><?= htmlspecialchars($j['studio']) ?></span>
                    <span class="jadwal-harga"><?= rupiah($j['harga']) ?></span>
                </a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (!isLogin()): ?>
        <div class="alert alert-warning" style="margin-top:20px;">
            ⚠️ <a href="login.php" style="color:inherit;font-weight:700;">Masuk</a> terlebih dahulu untuk memesan tiket.
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>