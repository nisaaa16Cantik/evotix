<?php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'Cari Film';

$genre_filter = clean($_GET['genre'] ?? '');
$judul_filter = clean($_GET['q'] ?? '');

$sql = "SELECT * FROM films WHERE status='tayang'";
if ($genre_filter) $sql .= " AND genre LIKE '%" . $conn->real_escape_string($genre_filter) . "%'";
if ($judul_filter) $sql .= " AND judul LIKE '%" . $conn->real_escape_string($judul_filter) . "%'";
$sql .= " ORDER BY judul";
$films = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

$genres = ['Action','Drama','Horror','Romance','Sci-Fi','Thriller','Comedy','Animasi','Adventure','Fantasy'];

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

<div class="section">
    <h1 style="font-family:var(--font-display);font-size:48px;letter-spacing:3px;margin-bottom:24px;">
        CARI <span style="color:var(--fire-orange)">FILM</span>
    </h1>

    <form method="GET" style="margin-bottom:24px;">
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <div style="flex:1;min-width:200px;position:relative;">
                <input type="text" name="q" value="<?= htmlspecialchars($judul_filter) ?>"
                    placeholder="Cari judul film..."
                    style="width:100%;padding:13px 16px 13px 44px;background:var(--fire-mid);border:1.5px solid var(--border);border-radius:var(--radius);color:var(--text-primary);font-family:var(--font-body);font-size:15px;">
                <span style="position:absolute;left:14px;top:50%;transform:translateY(-50%);font-size:18px;">🔍</span>
                <input type="hidden" name="genre" value="<?= htmlspecialchars($genre_filter) ?>">
            </div>
            <button type="submit" class="btn-pesan" style="padding:13px 28px;border:none;cursor:pointer;font-size:15px;">Cari</button>
            <?php if($genre_filter||$judul_filter): ?>
            <a href="cari.php" style="padding:13px 20px;border:1px solid var(--border);border-radius:var(--radius);font-size:14px;color:var(--text-muted);display:flex;align-items:center;">✕ Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:32px;">
        <a href="?q=<?= urlencode($judul_filter) ?>"
           style="padding:7px 16px;border-radius:100px;font-size:13px;font-weight:700;border:1.5px solid <?= !$genre_filter?'var(--fire-orange)':'var(--border)' ?>;background:<?= !$genre_filter?'rgba(254,127,66,0.15)':'transparent' ?>;color:<?= !$genre_filter?'var(--fire-orange)':'var(--text-muted)' ?>;">
            Semua Genre
        </a>
        <?php foreach($genres as $g): ?>
        <a href="?genre=<?= urlencode($g) ?>&q=<?= urlencode($judul_filter) ?>"
           style="padding:7px 16px;border-radius:100px;font-size:13px;font-weight:700;border:1.5px solid <?= $genre_filter===$g?'var(--fire-orange)':'var(--border)' ?>;background:<?= $genre_filter===$g?'rgba(254,127,66,0.15)':'transparent' ?>;color:<?= $genre_filter===$g?'var(--fire-orange)':'var(--text-muted)' ?>;">
            <?= $g ?>
        </a>
        <?php endforeach; ?>
    </div>

    <?php if(empty($films)): ?>
        <div class="empty-state">
            <div class="icon">🎬</div>
            <h3>Film Tidak Ditemukan</h3>
            <p>Coba kata kunci lain atau pilih genre berbeda.</p>
        </div>
    <?php else: ?>
    <p style="color:var(--text-muted);font-size:14px;margin-bottom:20px;">Ditemukan <strong style="color:var(--fire-orange)"><?= count($films) ?></strong> film</p>
    <div class="films-grid">
        <?php foreach($films as $film): ?>
        <div class="film-card" onclick="window.location='detail.php?id=<?= $film['id'] ?>'" style="position: relative; overflow: hidden; border-radius: var(--radius); height: 400px; cursor: pointer;">
            
            <?php if (!empty($film['poster'])): ?>
                <img src="../images/posters/<?= htmlspecialchars($film['poster']) ?>" alt="<?= htmlspecialchars($film['judul']) ?>" style="width: 100%; height: 100%; object-fit: cover; position: absolute; top: 0; left: 0; z-index: 1;">
            <?php else: ?>
                <div class="film-poster-placeholder" style="width: 100%; height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; position: absolute; top: 0; left: 0; z-index: 1; background: var(--fire-mid);">
                    <?= getPosterEmoji($film['genre']) ?>
                    <span><?= htmlspecialchars($film['judul']) ?></span>
                </div>
            <?php endif; ?>

            <span class="film-badge" style="position: absolute; top: 12px; left: 12px; z-index: 3;">TAYANG</span>

            <div style="position: absolute; bottom: 0; left: 0; width: 100%; background: linear-gradient(to top, rgba(0,0,0,0.95) 40%, rgba(0,0,0,0.6) 70%, transparent); padding: 16px; z-index: 2; box-sizing: border-box; display: flex; flex-direction: column; gap: 4px;">
                <div class="film-title" style="font-size: 18px; font-weight: 700; color: #fff; text-shadow: 1px 1px 3px rgba(0,0,0,0.8);"><?= htmlspecialchars($film['judul']) ?></div>
                <div class="film-genre" style="font-size: 13px; color: var(--fire-orange); font-weight: 600;"><?= htmlspecialchars($film['genre']) ?></div>
                
                <div class="film-meta" style="display: flex; justify-content: space-between; align-items: center; margin-top: 4px; margin-bottom: 8px;">
                    <span class="film-duration" style="font-size: 13px; color: #ccc;">⏱ <?= $film['durasi'] ?> menit</span>
                    <span class="film-rating" style="font-size: 12px; background: rgba(255,255,255,0.2); padding: 2px 6px; border-radius: 4px; font-weight: 700; color: #fff;"><?= $film['rating'] ?></span>
                </div>

                <a href="detail.php?id=<?= $film['id'] ?>" class="btn-pesan" style="display: block; text-align: center; text-decoration: none; width: 100%; box-sizing: border-box;">Pilih Jadwal →</a>
            </div>

        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>