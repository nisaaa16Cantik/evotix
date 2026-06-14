<!-- includes/footer.php -->
<footer class="footer">
    <div class="footer-inner">
        <div class="footer-brand">
            <span class="logo-evo">EVO</span><span class="logo-tix">TIX</span><span class="logo-dot">.ID</span>
            <p>Platform tiket bioskop online terpercaya di Surabaya. Pesan tiket tanpa antre, di mana saja kapan saja.</p>
        </div>
        <div class="footer-links">
            <h4>Navigasi</h4>
            <a href="<?= SITE_URL ?>">Beranda</a>
            <a href="<?= SITE_URL ?>/pages/films.php">Semua Film</a>
            <a href="<?= SITE_URL ?>/pages/makanan.php">Pesan Makanan</a>
            <a href="<?= SITE_URL ?>/pages/wilayah.php">Lokasi Bioskop</a>
        </div>
        <div class="footer-links">
            <h4>Akun</h4>
            <a href="<?= SITE_URL ?>/pages/login.php">Masuk</a>
            <a href="<?= SITE_URL ?>/pages/register.php">Daftar Gratis</a>
            <?php if(isLogin()): ?>
            <a href="<?= SITE_URL ?>/pages/riwayat.php">Tiket Saya</a>
            <a href="<?= SITE_URL ?>/pages/logout.php">Keluar</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; 2025 EVOTIX.ID — Tugas Pemrograman Web | Dibuat dengan ❤️</p>
    </div>
</footer>

<script src="<?= SITE_URL ?>/js/main.js"></script>
</body>
</html>
