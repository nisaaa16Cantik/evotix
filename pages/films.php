<?php
require_once '../includes/config.php';
$pageTitle = 'Semua Film';

$genre_filter = clean($_GET['genre'] ?? '');
$status_filter = clean($_GET['status'] ?? 'tayang');

$sql = "SELECT * FROM films WHERE 1=1";
if ($status_filter) $sql .= " AND status='" . $conn->real_escape_string($status_filter) . "'";
if ($genre_filter) $sql .= " AND genre LIKE '%" . $conn->real_escape_string($genre_filter) . "%'";
$sql .= " ORDER BY id DESC";
$films = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

function getPosterEmoji($genre) {
    if (str_contains($genre,'Horror'))   return '👻';
    if (str_contains($genre,'Action'))   return '⚔️';
    if (str_contains($genre,'Romance'))  return '💫';
    if (str_contains($genre,'Animasi'))  return '🦊';
    if (str_contains($genre,'Comedy'))   return '😂';
    if (str_contains($genre,'Thriller')) return '🔍';
    if (str_contains($genre,'Sci-Fi'))   return '🚀';
    if (str_contains($genre,'Drama'))    return '🎭';
    if (str_contains($genre,'Adventure'))return '🗺️';
    if (str_contains($genre,'Fantasy'))  return '✨';
    return '🎬';
}
?>
<?php include '../includes/header.php'; ?>

<div class="section">
    <div class="section-header">
        <h2 class="section-title">Semua <span>Film</span></h2>
    </div>

    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:28px;">
        <?php foreach (['tayang'=>'Sedang Tayang','akan_datang'=>'Akan Datang','selesai'=>'Selesai'] as $val=>$label): ?>
        <a href="?status=<?= $val ?>"
           style="padding:8px 18px;border-radius:100px;font-size:13px;font-weight:700;border:1.5px solid <?= $status_filter===$val?'var(--fire-orange)':'var(--border)' ?>;background:<?= $status_filter===$val?'rgba(254,127,66,0.15)':'transparent' ?>;color:<?= $status_filter===$val?'var(--fire-orange)':'var(--text-muted)' ?>;">
            <?= $label ?>
        </a>
        <?php endforeach; ?>
    </div>

    <?php if (empty($films)): ?>
        <div class="empty-state"><div class="icon">🎬</div><h3>Tidak Ada Film</h3></div>
    <?php else: ?>
    <div class="films-grid">
        <?php foreach ($films as $film): ?>
        <div class="film-card" onclick="window.location='detail.php?id=<?= $film['id'] ?>'" style="position: relative; overflow: hidden; border-radius: var(--radius); height: 420px; cursor: pointer;">
            
            <?php if (!empty($film['poster'])): ?>
                <img src="../images/posters/<?= htmlspecialchars($film['poster']) ?>" alt="<?= htmlspecialchars($film['judul']) ?>" style="width: 100%; height: 100%; object-fit: cover; position: absolute; top: 0; left: 0; z-index: 1;">
            <?php else: ?>
                <div class="film-poster-placeholder" style="width: 100%; height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; position: absolute; top: 0; left: 0; z-index: 1; background: var(--fire-mid);">
                    <?= getPosterEmoji($film['genre']) ?>
                    <span><?= htmlspecialchars($film['judul']) ?></span>
                </div>
            <?php endif; ?>

            <span class="film-badge <?= $film['status']==='akan_datang'?'coming':'' ?>" style="position: absolute; top: 12px; left: 12px; z-index: 3;">
                <?= $film['status']==='tayang'?'TAYANG':($film['status']==='akan_datang'?'SEGERA':'SELESAI') ?>
            </span>

            <div style="position: absolute; bottom: 0; left: 0; width: 100%; background: linear-gradient(to top, rgba(0,0,0,0.95) 50%, rgba(0,0,0,0.6) 80%, transparent); padding: 16px; z-index: 2; box-sizing: border-box; display: flex; flex-direction: column; gap: 2px;">
                <div class="film-title" style="font-size: 18px; font-weight: 700; color: #fff; text-shadow: 1px 1px 3px rgba(0,0,0,0.8); text-transform: uppercase;"><?= htmlspecialchars($film['judul']) ?></div>
                <div class="film-genre" style="font-size: 13px; color: var(--fire-orange); font-weight: 600; margin-bottom: 6px;"><?= htmlspecialchars($film['genre']) ?></div>
                
                <div class="film-meta" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                    <span class="film-duration" style="font-size: 13px; color: #ccc;">⏱ <?= $film['durasi'] ?> menit</span>
                    <span class="film-rating" style="font-size: 12px; background: rgba(255,255,255,0.2); padding: 2px 6px; border-radius: 4px; font-weight: 700; color: #fff;"><?= $film['rating'] ?></span>
                </div>

                <?php if ($film['status']==='tayang'): ?>
                    <a href="detail.php?id=<?= $film['id'] ?>" class="btn-pesan" style="display: block; text-align: center; text-decoration: none; width: 100%; box-sizing: border-box; padding: 10px 0;">Pilih Jadwal →</a>
                <?php else: ?>
                    <span class="btn-pesan disabled" style="display: block; text-align: center; width: 100%; box-sizing: border-box; padding: 10px 0; background: #444; color: #aaa; cursor: not-allowed; border: none;">Segera Hadir</span>
                <?php endif; ?>
            </div>

        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>