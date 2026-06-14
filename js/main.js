// js/main.js — EVOTIX.ID

function toggleMenu() {
    document.getElementById('mobileMenu').classList.toggle('open');
}

// =============================================
// SEAT PICKER — MAKSIMAL 1 KURSI
// =============================================
let selectedSeats = [];
const HARGA_PER_KURSI = parseInt(document.getElementById('hargaKursi')?.value || 0);

function toggleSeat(el, seatId, nomor) {
    if (el.classList.contains('booked') || el.classList.contains('locked')) return;

    const idx = selectedSeats.findIndex(s => s.id === seatId);
    if (idx > -1) {
        selectedSeats.splice(idx, 1);
        el.classList.remove('selected');
        el.classList.add('available');
    } else {
        if (selectedSeats.length >= 1) {
            // Deselect kursi lama dulu
            const old = selectedSeats[0];
            const oldEl = document.querySelector('.seat.selected');
            if (oldEl) { oldEl.classList.remove('selected'); oldEl.classList.add('available'); }
            selectedSeats = [];
        }
        selectedSeats.push({ id: seatId, nomor });
        el.classList.remove('available');
        el.classList.add('selected');
    }
    updateSummary();
}

function updateSummary() {
    const nomorEl   = document.getElementById('selectedNomor');
    const totalEl   = document.getElementById('selectedTotal');
    const countEl   = document.getElementById('selectedCount');
    const submitBtn = document.getElementById('btnBooking');
    const hiddenInput = document.getElementById('seatIds');

    if (nomorEl)   nomorEl.textContent   = selectedSeats.length > 0 ? selectedSeats.map(s => s.nomor).join(', ') : '-';
    if (countEl)   countEl.textContent   = selectedSeats.length;
    if (totalEl) {
        const total = selectedSeats.length * HARGA_PER_KURSI;
        totalEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
    }
    if (submitBtn)    submitBtn.disabled    = selectedSeats.length === 0;
    if (hiddenInput)  hiddenInput.value     = selectedSeats.map(s => s.id).join(',');
}

// =============================================
// TOAST NOTIFICATION
// =============================================
function showToast(msg, type = 'info') {
    const existing = document.querySelector('.toast');
    if (existing) existing.remove();
    const toast = document.createElement('div');
    toast.className = 'toast';
    toast.textContent = msg;
    toast.style.cssText = `
        position:fixed;bottom:24px;right:24px;z-index:9999;
        padding:14px 20px;border-radius:10px;font-size:14px;font-weight:600;
        box-shadow:0 8px 30px rgba(0,0,0,0.4);animation:fadeInUp 0.3s ease;
        background:${type==='warning'?'#B32C1A':'#3d1f1f'};
        border:1px solid ${type==='warning'?'#FE7F42':'rgba(254,127,66,0.3)'};
        color:#f5e8d8;
    `;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}

function confirmDelete(url, item) {
    if (confirm(`Hapus "${item}"?\n\nData yang dihapus tidak bisa dikembalikan.`)) {
        window.location.href = url;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(a => setTimeout(() => a.style.opacity = '0', 4000));
});
