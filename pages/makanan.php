<?php
require_once '../includes/config.php';
if (!isLogin()) redirect(SITE_URL . '/pages/login.php');
$booking_id = (int)($_GET['booking_id'] ?? 0);
$pageTitle = 'Pesan Makanan';
$menus = $conn->query("SELECT * FROM menu_makanan WHERE tersedia=1 ORDER BY FIELD(kategori,'combo','snack','makanan','minuman'), harga DESC")->fetch_all(MYSQLI_ASSOC);
$per_kat = [];
foreach ($menus as $m) $per_kat[$m['kategori']][] = $m;
$kat_label = ['combo'=>'🔥 Paket Combo','snack'=>'🍿 Snack','makanan'=>'🍔 Makanan','minuman'=>'🥤 Minuman'];
$kat_order = ['combo','snack','makanan','minuman'];
?>
<?php include '../includes/header.php'; ?>
<style>
.mk-wrap{max-width:900px;margin:0 auto;padding:32px 24px;}
.mk-card{background:var(--fire-mid);border:2px solid var(--border);border-radius:12px;padding:18px;margin-bottom:12px;cursor:pointer;}
.mk-card:hover{border-color:var(--fire-orange);}
.mk-card.on{border-color:var(--fire-orange);background:rgba(254,127,66,0.1);}
.mk-top{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;}
.mk-cek{width:28px;height:28px;border-radius:50%;border:2px solid var(--border);display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:700;flex-shrink:0;}
.mk-card.on .mk-cek{background:var(--fire-orange);border-color:var(--fire-orange);color:white;}
.mk-qty{display:none;margin-top:12px;padding-top:12px;border-top:1px solid var(--border);align-items:center;gap:10px;}
.mk-card.on .mk-qty{display:flex;}
.mk-qbtn{width:32px;height:32px;border-radius:6px;border:2px solid var(--fire-orange);background:rgba(254,127,66,0.1);color:var(--fire-orange);font-size:20px;cursor:pointer;display:flex;align-items:center;justify-content:center;font-weight:700;}
.mk-footer{position:sticky;bottom:0;background:rgba(26,12,13,0.97);border-top:2px solid var(--fire-orange);padding:16px 24px;margin:0 -24px;}
.mk-footer-inner{max-width:900px;margin:0 auto;display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;}
.mk-modal{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.8);z-index:9999;align-items:center;justify-content:center;padding:20px;}
.mk-modal.buka{display:flex;}
.mk-modal-box{background:var(--fire-mid);border:1px solid var(--border);border-radius:16px;width:100%;max-width:460px;max-height:90vh;overflow-y:auto;}
.mk-modal-hd{background:linear-gradient(135deg,#B32C1A,#FE7F42);padding:18px 24px;display:flex;justify-content:space-between;align-items:center;}
.mk-modal-hd h2{font-family:var(--font-display);font-size:22px;letter-spacing:2px;color:white;}
.mk-metode-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:16px;}
.mk-mbtn{border:2px solid var(--border);border-radius:8px;padding:12px 8px;text-align:center;cursor:pointer;background:transparent;color:var(--text-muted);font-size:13px;font-weight:700;transition:all 0.2s;}
.mk-mbtn.on{border-color:var(--fire-orange);color:var(--fire-orange);background:rgba(254,127,66,0.1);}
.mk-panel{display:none;}
.mk-panel.on{display:block;}
.qris-box{background:white;border-radius:12px;padding:20px;text-align:center;}
.mk-rek{display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid rgba(254,127,66,0.1);}
.mk-rek:last-child{border:none;}
.mk-cpbtn{background:rgba(254,127,66,0.15);border:1px solid rgba(254,127,66,0.3);color:var(--fire-orange);border-radius:6px;padding:4px 10px;font-size:11px;font-weight:700;cursor:pointer;}
</style>

<div class="mk-wrap">
    <div style="margin-bottom:24px;">
        <a href="javascript:history.back()" style="color:var(--fire-orange);font-size:14px;">← Kembali</a>
        <h1 style="font-family:var(--font-display);font-size:40px;letter-spacing:3px;margin-top:8px;">PESAN <span style="color:var(--fire-orange)">MAKANAN</span></h1>
        <p style="color:var(--text-muted);font-size:14px;">Klik menu untuk pilih → atur jumlah → klik Checkout</p>
    </div>

    <div class="form-group" style="margin-bottom:24px;">
        <label>Catatan (opsional)</label>
        <textarea id="catatan" rows="2" placeholder="Contoh: tanpa es, ekstra saos..."></textarea>
    </div>

    <?php foreach($kat_order as $kat): ?>
    <?php if(empty($per_kat[$kat])) continue; ?>
    <h2 style="font-family:var(--font-display);font-size:24px;letter-spacing:2px;margin:24px 0 12px;"><?= $kat_label[$kat] ?></h2>
    <?php foreach($per_kat[$kat] as $m): ?>
    <div class="mk-card" id="mc<?= $m['id'] ?>">
        <div class="mk-top" onclick="pMenu(<?= $m['id'] ?>, <?= (int)$m['harga'] ?>)">
            <div style="flex:1;">
                <div style="font-weight:700;font-size:15px;margin-bottom:4px;color:var(--text-primary);"><?= htmlspecialchars($m['nama']) ?></div>
                <div style="font-size:12px;color:var(--text-muted);line-height:1.5;margin-bottom:8px;"><?= htmlspecialchars($m['deskripsi']) ?></div>
                <div style="font-family:var(--font-display);font-size:18px;color:var(--fire-orange);">Rp <?= number_format($m['harga'],0,',','.') ?></div>
            </div>
            <div class="mk-cek" id="cek<?= $m['id'] ?>"></div>
        </div>
        <div class="mk-qty" id="qty<?= $m['id'] ?>">
            <span style="font-size:12px;color:var(--text-muted);">Qty:</span>
            <button class="mk-qbtn" onclick="event.stopPropagation();ubah(<?= $m['id'] ?>,<?= (int)$m['harga'] ?>,-1)">−</button>
            <span id="qn<?= $m['id'] ?>" style="font-family:var(--font-display);font-size:22px;min-width:28px;text-align:center;">1</span>
            <button class="mk-qbtn" onclick="event.stopPropagation();ubah(<?= $m['id'] ?>,<?= (int)$m['harga'] ?>,1)">+</button>
            <span id="qs<?= $m['id'] ?>" style="margin-left:auto;font-weight:700;color:var(--fire-yellow);font-size:13px;">Rp <?= number_format($m['harga'],0,',','.') ?></span>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endforeach; ?>

    <div style="height:80px;"></div>
    <div class="mk-footer">
        <div class="mk-footer-inner">
            <div>
                <div style="font-size:12px;color:var(--text-muted);">Total Pesanan</div>
                <div style="font-family:var(--font-display);font-size:32px;color:var(--fire-orange);" id="grandTotal">Rp 0</div>
            </div>
            <button onclick="bukaModal()" id="btnCO" class="btn-booking" style="margin:0;width:auto;padding:14px 32px;" disabled>Checkout →</button>
        </div>
    </div>
</div>

<!-- MODAL -->
<div class="mk-modal" id="mkModal">
    <div class="mk-modal-box">
        <div class="mk-modal-hd">
            <h2>CHECKOUT</h2>
            <button onclick="tutupModal()" style="background:none;border:none;color:white;font-size:24px;cursor:pointer;">✕</button>
        </div>
        <div style="padding:20px 24px;">
            <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:10px;">📋 Ringkasan</div>
            <div id="mkSummary"></div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:12px;padding:12px 16px;background:rgba(254,127,66,0.08);border-radius:8px;border:1px solid rgba(254,127,66,0.2);margin-bottom:20px;">
                <span style="color:var(--text-muted);font-size:13px;">Total Bayar</span>
                <span style="font-family:var(--font-display);font-size:26px;color:var(--fire-orange);" id="mkTotal">Rp 0</span>
            </div>

            <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:10px;">💳 Metode Pembayaran</div>
            <div class="mk-metode-grid">
                <button class="mk-mbtn on" id="mb-qris" onclick="gMetode('qris')"><div style="font-size:22px;">📱</div>QRIS</button>
                <button class="mk-mbtn" id="mb-transfer" onclick="gMetode('transfer')"><div style="font-size:22px;">🏦</div>Transfer Bank</button>
                <button class="mk-mbtn" id="mb-ewallet" onclick="gMetode('ewallet')"><div style="font-size:22px;">💚</div>E-Wallet</button>
                <button class="mk-mbtn" id="mb-tunai" onclick="gMetode('tunai')"><div style="font-size:22px;">💵</div>Bayar di Kasir</button>
            </div>

            <div class="mk-panel on" id="mp-qris">
                <div class="qris-box">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;padding-bottom:10px;border-bottom:2px solid #f0f0f0;">
                        <span style="font-weight:900;font-size:22px;color:#e31e24;">QRIS</span>
                        <span style="font-size:11px;color:#888;font-weight:700;letter-spacing:1px;">NASIONAL</span>
                    </div>
                    <img src="<?= SITE_URL ?>/images/qris.png" alt="QRIS" style="max-width:190px;width:100%;border-radius:6px;display:block;margin:0 auto;" onerror="this.style.display='none'">
                    <div style="margin-top:10px;">
                        <div style="font-size:14px;font-weight:900;color:#333;">KHOIRUNISA NUR AULINA</div>
                        <div style="font-size:12px;color:#888;">NMID: ID1025437183698</div>
                        <div style="font-size:16px;font-weight:900;color:#e31e24;margin-top:6px;" id="mkQrisAmt">Rp 0</div>
                        <div style="font-size:11px;color:#aaa;margin-top:4px;">GoPay · OVO · Dana · ShopeePay · m-Banking</div>
                    </div>
                </div>
            </div>

            <div class="mk-panel" id="mp-transfer">
                <div style="background:rgba(42,22,23,0.6);border:1px solid var(--border);border-radius:8px;padding:14px;">
                    <?php foreach([['BCA','1234-5678-9012'],['BNI','0987-6543-210'],['Mandiri','1550-0088-7766'],['BRI','0125-0100-0123']] as $bk): ?>
                    <div class="mk-rek">
                        <div>
                            <div style="font-weight:700;color:var(--text-primary);"><?= $bk[0] ?></div>
                            <div style="font-family:var(--font-mono);font-size:16px;color:var(--fire-orange);letter-spacing:2px;"><?= $bk[1] ?></div>
                            <div style="font-size:12px;color:var(--text-muted);">a.n. EVOTIX ID</div>
                        </div>
                        <button class="mk-cpbtn" onclick="cpBtn('<?= $bk[1] ?>',this)">Salin</button>
                    </div>
                    <?php endforeach; ?>
                    <div style="margin-top:10px;font-size:12px;color:var(--fire-yellow);">⚠️ Transfer tepat sesuai total</div>
                </div>
            </div>

            <div class="mk-panel" id="mp-ewallet">
                <div style="background:rgba(42,22,23,0.6);border:1px solid var(--border);border-radius:8px;padding:14px;">
                    <div class="mk-rek">
                        <div>
                            <div style="font-weight:700;color:var(--text-primary);">GoPay / OVO / Dana</div>
                            <div style="font-family:var(--font-mono);font-size:16px;color:var(--fire-orange);letter-spacing:2px;">0812-3456-7890</div>
                        </div>
                        <button class="mk-cpbtn" onclick="cpBtn('08123456789',this)">Salin</button>
                    </div>
                    <div class="mk-rek">
                        <div>
                            <div style="font-weight:700;color:var(--text-primary);">ShopeePay</div>
                            <div style="font-family:var(--font-mono);font-size:16px;color:var(--fire-orange);letter-spacing:2px;">0812-3456-7890</div>
                        </div>
                        <button class="mk-cpbtn" onclick="cpBtn('08123456789',this)">Salin</button>
                    </div>
                </div>
            </div>

            <div class="mk-panel" id="mp-tunai">
                <div style="text-align:center;padding:20px;background:rgba(42,22,23,0.6);border:1px solid var(--border);border-radius:8px;">
                    <div style="font-size:36px;margin-bottom:8px;">🏪</div>
                    <div style="font-weight:700;color:var(--text-primary);margin-bottom:6px;">Bayar di Kasir Bioskop</div>
                    <div style="font-size:13px;color:var(--text-muted);line-height:1.7;">Tunjukkan struk pesanan ke kasir.<br>Tersedia di Grand City & Galaxy Mall Surabaya.</div>
                </div>
            </div>

            <form method="POST" action="proses_makanan.php" id="mkForm" style="margin-top:16px;">
                <input type="hidden" name="booking_id" value="<?= $booking_id ?>">
                <input type="hidden" name="metode" id="mkMetode" value="qris">
                <input type="hidden" name="items_json" id="mkItems">
                <input type="hidden" name="catatan" id="mkCatatan">
                <button type="submit" class="btn-booking" style="margin:0;">✓ KONFIRMASI PEMBAYARAN</button>
            </form>
        </div>
    </div>
</div>

<script>
var sel={};
function pMenu(id,harga){
    var card=document.getElementById('mc'+id);
    var cek=document.getElementById('cek'+id);
    if(sel[id]){delete sel[id];card.classList.remove('on');cek.innerHTML='';}
    else{sel[id]={qty:1,harga:harga};card.classList.add('on');cek.innerHTML='✓';}
    render();
}
function ubah(id,harga,d){
    if(!sel[id])return;
    var q=sel[id].qty+d;
    if(q<1)q=1;if(q>10)q=10;
    sel[id].qty=q;
    document.getElementById('qn'+id).textContent=q;
    document.getElementById('qs'+id).textContent='Rp '+(harga*q).toLocaleString('id-ID');
    render();
}
function render(){
    var total=0;
    for(var id in sel)total+=sel[id].harga*sel[id].qty;
    document.getElementById('grandTotal').textContent='Rp '+total.toLocaleString('id-ID');
    document.getElementById('btnCO').disabled=Object.keys(sel).length===0;
}
var namaMenu={};
<?php foreach($menus as $m): ?>namaMenu[<?= $m['id'] ?>]='<?= addslashes($m['nama']) ?>';<?php endforeach; ?>
function bukaModal(){
    if(Object.keys(sel).length===0)return;
    var html='',total=0;
    for(var id in sel){var sub=sel[id].harga*sel[id].qty;total+=sub;html+='<div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px dashed rgba(254,127,66,0.1);font-size:13px;"><span style="color:var(--text-primary);">'+namaMenu[id]+' ×'+sel[id].qty+'</span><span style="color:var(--fire-orange);font-weight:700;">Rp '+sub.toLocaleString('id-ID')+'</span></div>';}
    document.getElementById('mkSummary').innerHTML=html;
    document.getElementById('mkTotal').textContent='Rp '+total.toLocaleString('id-ID');
    document.getElementById('mkQrisAmt').textContent='Rp '+total.toLocaleString('id-ID');
    document.getElementById('mkItems').value=JSON.stringify(sel);
    document.getElementById('mkCatatan').value=document.getElementById('catatan').value;
    document.getElementById('mkModal').classList.add('buka');
    document.body.style.overflow='hidden';
}
function tutupModal(){document.getElementById('mkModal').classList.remove('buka');document.body.style.overflow='';}
function gMetode(m){
    ['qris','transfer','ewallet','tunai'].forEach(function(x){document.getElementById('mb-'+x).classList.remove('on');document.getElementById('mp-'+x).classList.remove('on');});
    document.getElementById('mb-'+m).classList.add('on');
    document.getElementById('mp-'+m).classList.add('on');
    document.getElementById('mkMetode').value=m;
}
function cpBtn(teks,btn){
    navigator.clipboard.writeText(teks).then(function(){var ori=btn.textContent;btn.textContent='✓ Disalin';setTimeout(function(){btn.textContent=ori;},2000);});
}
document.getElementById('mkModal').addEventListener('click',function(e){if(e.target===this)tutupModal();});
</script>
<?php include '../includes/footer.php'; ?>
