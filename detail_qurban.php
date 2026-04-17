<?php
header('Content-Type: text/html; charset=utf-8');

function rupiah(int $n): string {
    return 'Rp' . number_format($n, 0, ',', '.');
}

$qurban_programs = require __DIR__ . '/includes/qurban_programs.php';

$programId = isset($_GET['program']) ? trim((string)$_GET['program']) : '';
if (!isset($qurban_programs[$programId])) {
    $keys = array_keys($qurban_programs);
    $programId = $keys[0];
}
$program = $qurban_programs[$programId];

$step = (isset($_GET['step']) && $_GET['step'] === 'biodata') ? 'biodata' : 'detail';
$qty = isset($_GET['qty']) ? (int)$_GET['qty'] : 1;
if ($qty < 1) {
    $qty = 1;
}
if ($qty > 20) {
    $qty = 20;
}
$pekurbanNames = [];
for ($i = 1; $i <= $qty; $i++) {
    $v = isset($_GET['nama_hewan_' . $i]) ? trim((string)$_GET['nama_hewan_' . $i]) : '';
    $pekurbanNames[$i] = mb_substr($v, 0, 80);
}
$total = $qty * (int)$program['price_int'];

$tripay_return_ok = isset($_GET['tripay_return']) && $_GET['tripay_return'] === '1';
$repop = [
    'full_name' => '',
    'phone' => '',
    'doa' => '',
    'tripay_method' => '',
];

$biodata_query_params = ['program' => $programId, 'step' => 'biodata', 'qty' => $qty];
for ($i = 1; $i <= $qty; $i++) {
    $biodata_query_params['nama_hewan_' . $i] = $pekurbanNames[$i] ?? '';
}
$biodata_query = http_build_query($biodata_query_params);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Qurban - KolaborAksi</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Poppins', Arial, sans-serif;
            background: #f3f6f8;
            color: #1a1a1a;
            font-size: 15px;
            line-height: 1.55;
            letter-spacing: 0.01em;
            -webkit-font-smoothing: antialiased;
            text-rendering: optimizeLegibility;
            padding-bottom: 20px;
        }
        .wrap { max-width: 430px; margin: 0 auto; min-height: 100vh; background: #f3f6f8; }
        .app-header { position: sticky; top: 0; z-index: 20; background: #fff; border-bottom: 1px solid #e7ecef; padding: 10px 12px; display: flex; align-items: center; gap: 10px; }
        .back-btn { width: 36px; height: 36px; border-radius: 10px; border: none; background: #f2f5f7; color: #333; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; font-size: 18px; font-weight: 700; }
        .logo { height: 38px; width: auto; display: block; margin: 0 auto; }
        .card { margin: 12px; background: #fff; border-radius: 12px; border: 1px solid #e2e8ed; overflow: hidden; box-shadow: 0 3px 14px rgba(0,0,0,.05); }
        .hero img { width: 100%; display: block; object-fit: cover; max-height: 240px; background: #111; }
        .hero-body { padding: 14px; }
        .title { color: #0b5f56; font-size: 21px; font-weight: 800; line-height: 1.3; margin-bottom: 8px; letter-spacing: 0; }
        .price { color: #0f7a6e; font-size: 19px; font-weight: 700; margin-bottom: 4px; line-height: 1.35; }
        .subprice { color: #334155; font-size: 14px; margin-bottom: 12px; line-height: 1.55; }
        .progress-wrap { margin-bottom: 10px; }
        .progress-head { display: flex; justify-content: space-between; font-size: 13px; color: #334155; margin-bottom: 7px; }
        .bar { height: 10px; border-radius: 999px; background: #e5ecf2; overflow: hidden; }
        .bar > span { display: block; height: 100%; background: #0b6b61; width: <?php echo (int)$program['progress']; ?>%; }
        .stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; margin-bottom: 12px; }
        .stat { background: #f7fafc; border: 1px solid #e3ebf2; border-radius: 10px; padding: 8px 7px; }
        .stat strong { display: block; color: #0b5f56; font-size: 13px; margin-bottom: 3px; }
        .stat span { color: #334155; font-size: 11px; line-height: 1.45; }
        .section-card { margin: 12px; background: #fff; border-radius: 12px; border: 1px solid #e2e8ed; box-shadow: 0 3px 14px rgba(0,0,0,.05); padding: 14px; }
        .section-heading { margin: 0 0 12px; font-size: 17px; font-weight: 700; color: #0b6b61; letter-spacing: 0; }
        .qty-wrap { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
        .qty-btn { width: 44px; height: 44px; border-radius: 10px; border: 1px solid #0b6b61; background: #eef8f6; color: #0b6b61; font-size: 24px; line-height: 1; cursor: pointer; }
        .qty-value { width: 52px; height: 44px; border: 1px solid #d7e2ec; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 18px; font-weight: 700; color: #335; background: #fafcff; }
        .total-live { margin-left: auto; color: #0b6b61; font-size: 15px; font-weight: 700; letter-spacing: 0; }
        .person-item { border: 1px solid #e3ebf2; border-radius: 10px; background: #f9fbfd; padding: 10px; margin-bottom: 8px; }
        .person-item label, .field label { display: block; font-size: 12px; font-weight: 600; color: #1f2937; margin-bottom: 7px; }
        .person-item input, .field input, .field textarea, .field select { width: 100%; border: 1px solid #d8e3ed; border-radius: 10px; padding: 11px 12px; font-size: 14px; line-height: 1.45; font-family: inherit; background: #fff; }
        .field { margin-bottom: 13px; }
        .note { font-size: 11px; color: #475569; margin-top: 5px; line-height: 1.5; }
        .rekening-block { margin-top: 4px; }
        .copy-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 10px;
        }
        .copy-row:last-of-type { margin-bottom: 8px; }
        .copy-row-main { flex: 1; min-width: 0; font-size: 12px; color: #334155; line-height: 1.45; }
        .copy-muted { display: block; font-size: 11px; font-weight: 600; color: #475569; margin-bottom: 2px; }
        .copy-row-main .js-copy-source strong { color: #0b5f56; font-size: 13px; }
        .btn-copy-one {
            flex-shrink: 0;
            margin-top: 14px;
            padding: 6px 10px;
            font-size: 11px;
            font-weight: 700;
            border: 1px solid #0b6b61;
            background: #eef8f6;
            color: #0b5f56;
            border-radius: 8px;
            cursor: pointer;
            font-family: inherit;
        }
        .btn-copy-one:hover { background: #dff5f0; }
        .btn-copy-one:focus-visible { outline: 3px solid #0f5d8f; outline-offset: 2px; }
        .tf-rek-line {
            margin: 0 0 10px;
            font-size: 13px;
            color: #334155;
            line-height: 1.45;
        }
        .tf-rek-line:last-of-type { margin-bottom: 0; }
        .copy-row--norek .btn-copy-one { margin-top: 18px; }
        .order-summary {
            border: 1px solid #dfe8f1;
            border-radius: 12px;
            padding: 10px;
            background: #fcfdff;
            margin-bottom: 12px;
        }
        .order-summary h4 {
            margin: 0 0 9px;
            font-size: 14px;
            color: #1f2937;
        }
        .order-line {
            font-size: 12px;
            color: #334155;
            margin-bottom: 6px;
            line-height: 1.55;
        }
        .order-line:last-child { margin-bottom: 0; }
        .cta { width: 100%; border: none; border-radius: 10px; padding: 12px; font-size: 15px; font-weight: 700; background: #0b6b61; color: #fff; cursor: pointer; letter-spacing: 0; }
        .cart-box { border: 1px solid #dfe8f1; border-radius: 12px; padding: 10px; background: #fcfdff; }
        .cart-title { font-size: 14px; font-weight: 700; color: #334; margin: 0 0 8px; }
        .cart-line { font-size: 12px; color: #445; margin-bottom: 6px; line-height: 1.4; }
        .cart-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .cart-table td { font-size: 12px; padding: 7px 0; border-top: 1px solid #ebf1f6; vertical-align: top; }
        .cart-table td:last-child { text-align: right; font-weight: 700; color: #1f7db9; }
        .confirm-btn { width: 100%; margin-top: 12px; border: none; border-radius: 10px; padding: 12px; font-size: 14px; font-weight: 700; background: #0b6b61; color: #fff; cursor: pointer; }
        .qris-modal {
            position: fixed;
            inset: 0;
            background: rgba(12, 21, 31, 0.62);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 18px;
            z-index: 100;
        }
        .qris-modal.is-open { display: flex; }
        .qris-modal-card {
            width: 100%;
            max-width: 360px;
            background: #fff;
            border-radius: 14px;
            border: 1px solid #dce6ef;
            box-shadow: 0 10px 26px rgba(0,0,0,.17);
            padding: 14px;
        }
        .qris-modal-title {
            margin: 0 0 6px;
            color: #0b5f56;
            font-size: 16px;
            font-weight: 700;
        }
        .qris-modal-text {
            margin: 0 0 10px;
            color: #334155;
            font-size: 12px;
            line-height: 1.5;
        }
        .qris-modal-image {
            width: 100%;
            display: block;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            background: #fff;
            margin-bottom: 10px;
        }
        .qris-modal-close {
            width: 100%;
            border: none;
            border-radius: 10px;
            padding: 11px 12px;
            font-size: 14px;
            font-weight: 700;
            background: #0b6b61;
            color: #fff;
            cursor: pointer;
        }
        .tf-modal-ghost {
            width: 100%;
            margin-top: 8px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 10px 12px;
            font-size: 13px;
            font-weight: 600;
            background: #f8fafc;
            color: #334155;
            cursor: pointer;
        }
        .tf-modal-rek {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px;
            background: #f8fbff;
            margin-bottom: 12px;
        }
        .tf-modal-rek p { margin: 0 0 4px; font-size: 13px; color: #334155; line-height: 1.45; }
        .tf-modal-rek p:last-child { margin-bottom: 0; }
        .tf-modal-rek strong { color: #0b5f56; }
        .tf-modal-file { margin-bottom: 12px; }
        .tf-modal-file label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 6px;
        }
        .tf-modal-file input[type="file"] {
            width: 100%;
            font-size: 13px;
            color: #334155;
        }
        .tf-modal-file-err { margin-top: 8px; }
        .alert-konfirmasi {
            border-radius: 10px;
            padding: 10px 12px;
            margin-bottom: 12px;
            font-size: 13px;
            line-height: 1.45;
        }
        .alert-konfirmasi.ok {
            background: #ecfdf5;
            border: 1px solid #6ee7b7;
            color: #065f46;
        }
        .alert-konfirmasi.err {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }
        .biodata-validation-banner {
            display: none;
            border-radius: 10px;
            padding: 10px 12px;
            margin-bottom: 14px;
            font-size: 13px;
            line-height: 1.45;
            background: #fff7ed;
            border: 1px solid #fdba74;
            color: #9a3412;
        }
        .biodata-validation-banner.is-visible { display: block; }
        .biodata-validation-banner strong { display: block; margin-bottom: 6px; }
        .biodata-validation-banner ul { margin: 0; padding-left: 18px; }
        .biodata-validation-banner li { margin-bottom: 4px; }
        .field-error {
            display: none;
            font-size: 12px;
            color: #b91c1c;
            margin-top: 6px;
            font-weight: 600;
            line-height: 1.4;
        }
        .field-error.is-visible { display: block; }
        .field input.field-invalid,
        .field select.field-invalid,
        .field textarea.field-invalid {
            border-color: #dc2626;
            background: #fffafa;
        }
        @media (max-width: 380px) {
            .title { font-size: 19px; }
            .price { font-size: 17px; }
            .section-heading { font-size: 16px; }
            .qty-btn { width: 40px; height: 40px; font-size: 22px; }
            .qty-value { width: 46px; height: 40px; font-size: 16px; }
            .total-live { font-size: 14px; }
            .qris-modal-title { font-size: 15px; }
        }
        .list { margin: 12px; display: grid; gap: 10px; }
        .item { background: #fff; border: 1px solid #e2e8ed; border-radius: 12px; overflow: hidden; display: grid; grid-template-columns: 130px 1fr; gap: 10px; text-decoration: none; color: inherit; }
        .item.active { border-color: #0b6b61; box-shadow: 0 4px 14px rgba(11,107,97,.16); }
        .item img { width: 100%; height: 100%; max-height: 110px; object-fit: cover; background: #111; }
        .item-body { padding: 10px 10px 10px 0; }
        .item-title { font-size: 15px; font-weight: 700; color: #0b5f56; line-height: 1.25; margin-bottom: 6px; }
        .item-price { font-size: 13px; font-weight: 700; color: #0f7a6e; margin-bottom: 5px; }
        .item-meta { font-size: 11px; color: #667; }
    </style>
</head>
<body>
<div class="wrap">
    <header class="app-header">
        <a class="back-btn" href="index.php" aria-label="Kembali">&#8592;</a>
        <?php if (file_exists(__DIR__ . '/assets/logo.png')): ?>
            <img src="assets/logo.png" alt="KolaborAksi" class="logo" width="200" height="38">
        <?php else: ?>
            <strong style="font-size:15px">KolaborAksi</strong>
        <?php endif; ?>
    </header>

    <?php if ($step === 'detail'): ?>
        <section class="card hero">
            <?php if (file_exists(__DIR__ . '/' . $program['image'])): ?>
                <img src="<?php echo htmlspecialchars($program['image']); ?>" alt="<?php echo htmlspecialchars($program['title']); ?>">
            <?php endif; ?>
            <div class="hero-body">
                <div class="title"><?php echo htmlspecialchars($program['title']); ?></div>
                <div class="price"><?php echo htmlspecialchars($program['price']); ?></div>
                <div class="subprice"><?php echo htmlspecialchars($program['secondary']); ?></div>
                <div class="progress-wrap">
                    <div class="progress-head">
                        <span>Progress <?php echo (int)$program['progress']; ?>%</span>
                        <span>Update realtime</span>
                    </div>
                    <div class="bar"><span></span></div>
                </div>
                <div class="stats">
                    <div class="stat"><strong><?php echo htmlspecialchars($program['collected']); ?></strong><span>Donasi Terkumpul</span></div>
                    <div class="stat"><strong><?php echo htmlspecialchars($program['disbursed']); ?></strong><span>Donasi Tersalurkan</span></div>
                    <div class="stat"><strong><?php echo htmlspecialchars($program['donors']); ?></strong><span>Donatur</span></div>
                    <div class="stat"><strong><?php echo htmlspecialchars($program['target']); ?></strong><span>Total Kebutuhan</span></div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($step === 'detail'): ?>
        <section class="section-card">
            <h2 class="section-heading">Isi Nama Pekurban</h2>
            <form method="get" action="detail_qurban.php" id="formPekurban">
                <input type="hidden" name="program" value="<?php echo htmlspecialchars($programId); ?>">
                <input type="hidden" name="step" value="biodata">
                <input type="hidden" name="qty" id="qtyInput" value="1">
                <div class="qty-wrap">
                    <button type="button" class="qty-btn" id="btnMinus">-</button>
                    <div class="qty-value" id="qtyValue">1</div>
                    <button type="button" class="qty-btn" id="btnPlus">+</button>
                    <div class="total-live" id="totalLive">Total: <?php echo rupiah((int)$program['price_int']); ?></div>
                </div>
                <div id="personForms"></div>
                <button type="submit" class="cta">Qurban Sekarang</button>
            </form>
        </section>
    <?php else: ?>
        <section class="section-card">
            <form id="formBiodata" method="post" action="bayar_tripay.php" novalidate>
                <input type="hidden" name="program" value="<?php echo htmlspecialchars($programId); ?>">
                <input type="hidden" name="qty" value="<?php echo (int)$qty; ?>">
                <?php for ($hi = 1; $hi <= $qty; $hi++): ?>
                    <input type="hidden" name="nama_hewan_<?php echo $hi; ?>" value="<?php echo htmlspecialchars($pekurbanNames[$hi] ?? ''); ?>">
                <?php endfor; ?>

                <h2 class="section-heading">Biodata Diri</h2>
                <?php if ($tripay_return_ok): ?>
                    <div class="alert-konfirmasi ok" role="status">Anda kembali dari halaman pembayaran Tripay. Jika sudah membayar, notifikasi WhatsApp akan terkirim otomatis setelah pembayaran terverifikasi.</div>
                <?php endif; ?>
                <div id="biodataValidationBanner" class="biodata-validation-banner" role="alert" aria-live="polite">
                    <strong>Data belum sesuai</strong>
                    <ul id="biodataValidationList"></ul>
                </div>
                <div class="field">
                    <label for="full_name">Nama Lengkap</label>
                    <input type="text" id="full_name" name="full_name" placeholder="Nama lengkap" maxlength="120" autocomplete="name"
                        value="<?php echo htmlspecialchars($repop['full_name']); ?>">
                    <p class="field-error" id="err_full_name"></p>
                </div>
                <div class="field">
                    <label for="phone">No. HP, cth : 812345678910</label>
                    <input type="tel" id="phone" name="phone" placeholder="812345678910" maxlength="15" inputmode="numeric" autocomplete="tel"
                        value="<?php echo htmlspecialchars($repop['phone']); ?>">
                    <div class="note">No. HP. tanpa angka nol di depan, contoh: 812345678910</div>
                    <div class="note">Kami menjamin keamanan &amp; kerahasiaan data Anda.</div>
                    <p class="field-error" id="err_phone"></p>
                </div>
                <div class="field">
                    <label for="doa">Doa dan Harapan</label>
                    <textarea id="doa" name="doa" maxlength="90" placeholder="Tidak lebih dari 90 karakter"><?php echo htmlspecialchars($repop['doa']); ?></textarea>
                    <div class="note">Tidak lebih dari 90 karakter</div>
                    <p class="field-error" id="err_doa"></p>
                </div>
                <div class="field">
                    <label for="tripay_method">Metode pembayaran (Tripay)</label>
                    <select id="tripay_method" name="tripay_method">
                        <option value=""<?php echo $repop['tripay_method'] === '' ? ' selected' : ''; ?>>Pilih channel pembayaran</option>
                        <option value="QRIS2"<?php echo $repop['tripay_method'] === 'QRIS2' ? ' selected' : ''; ?>>QRIS</option>
                        <option value="BSIVA"<?php echo $repop['tripay_method'] === 'BSIVA' ? ' selected' : ''; ?>>BSI Virtual Account</option>
                        <option value="BNIVA"<?php echo $repop['tripay_method'] === 'BNIVA' ? ' selected' : ''; ?>>BNI Virtual Account</option>
                        <option value="BRIVA"<?php echo $repop['tripay_method'] === 'BRIVA' ? ' selected' : ''; ?>>BRI Virtual Account</option>
                        <option value="BCAVA"<?php echo $repop['tripay_method'] === 'BCAVA' ? ' selected' : ''; ?>>BCA Virtual Account</option>
                        <option value="MANDIRIVA"<?php echo $repop['tripay_method'] === 'MANDIRIVA' ? ' selected' : ''; ?>>Mandiri Virtual Account</option>
                        <option value="PERMATAVA"<?php echo $repop['tripay_method'] === 'PERMATAVA' ? ' selected' : ''; ?>>Permata Virtual Account</option>
                        <option value="CIMBVA"<?php echo $repop['tripay_method'] === 'CIMBVA' ? ' selected' : ''; ?>>CIMB Niaga VA</option>
                    </select>
                    <div class="note">Pembayaran diproses lewat <strong>Tripay</strong>. Setelah klik Kirim Konfirmasi, Anda akan diarahkan ke instruksi / halaman bayar Tripay.</div>
                    <p class="field-error" id="err_tripay_method"></p>
                </div>
                <div class="order-summary">
                    <h4>Detail Pesanan</h4>
                    <div class="order-line"><?php echo htmlspecialchars($program['title']); ?> - <?php echo htmlspecialchars($program['price']); ?></div>
                    <div class="order-line">Jumlah hewan: <?php echo $qty; ?> paket</div>
                    <?php for ($i = 1; $i <= $qty; $i++): ?>
                        <div class="order-line">Hewan <?php echo $i; ?>: <?php echo htmlspecialchars($pekurbanNames[$i] !== '' ? $pekurbanNames[$i] : '-'); ?></div>
                    <?php endfor; ?>
                    <div class="order-line"><strong>Total: <?php echo rupiah($total); ?></strong></div>
                </div>
                <button type="button" class="confirm-btn" id="btnKirimKonfirmasi">Kirim Konfirmasi</button>
            </form>
        </section>
    <?php endif; ?>

</div>

<?php if ($step === 'detail'): ?>
<script>
(function () {
    var priceInt = <?php echo (int)$program['price_int']; ?>;
    var qty = 1;
    var qtyInput = document.getElementById('qtyInput');
    var qtyValue = document.getElementById('qtyValue');
    var totalLive = document.getElementById('totalLive');
    var personForms = document.getElementById('personForms');

    function rupiah(n) {
        return 'Rp' + (n || 0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function buildForms() {
        var html = '';
        for (var i = 1; i <= qty; i++) {
            html += '<div class="person-item">';
            html += '<label for="nama_hewan_' + i + '">Hewan ' + i + ' - Untuk siapa saja</label>';
            html += '<input type="text" id="nama_hewan_' + i + '" name="nama_hewan_' + i + '" required maxlength="80" placeholder="Maks. 3 kata : Putra bin Fulan / Putra Fulan Sekeluarga">';
            html += '</div>';
        }
        personForms.innerHTML = html;
        qtyInput.value = String(qty);
        qtyValue.textContent = String(qty);
        totalLive.textContent = 'Total: ' + rupiah(qty * priceInt);
    }

    document.getElementById('btnMinus').addEventListener('click', function () {
        if (qty <= 1) return;
        qty--;
        buildForms();
    });
    document.getElementById('btnPlus').addEventListener('click', function () {
        if (qty >= 20) return;
        qty++;
        buildForms();
    });

    document.getElementById('formPekurban').addEventListener('submit', function (e) {
        var valid = true;
        var firstInvalid = null;
        personForms.querySelectorAll('input[name^="nama_hewan_"]').forEach(function (inp) {
            if (inp.value.trim() === '') {
                valid = false;
                if (!firstInvalid) firstInvalid = inp;
            }
        });
        if (!valid) {
            e.preventDefault();
            alert('Nama pekurban wajib diisi untuk setiap hewan sebelum lanjut.');
            if (firstInvalid) firstInvalid.focus();
        }
    });

    buildForms();
})();
</script>
<?php else: ?>
<script>
(function () {
    var btnKirim = document.getElementById('btnKirimKonfirmasi');
    var tripayMethod = document.getElementById('tripay_method');
    var formBiodata = document.getElementById('formBiodata');
    var fullNameEl = document.getElementById('full_name');
    var phoneEl = document.getElementById('phone');
    var doaEl = document.getElementById('doa');
    var validationBanner = document.getElementById('biodataValidationBanner');
    var validationList = document.getElementById('biodataValidationList');

    function clearFieldInvalid(el) {
        if (!el) return;
        el.classList.remove('field-invalid');
    }

    function clearKonfirmasiErrors() {
        if (validationBanner) {
            validationBanner.classList.remove('is-visible');
            if (validationList) validationList.innerHTML = '';
        }
        ['full_name', 'phone', 'doa', 'tripay_method'].forEach(function (fid) {
            var inp = document.getElementById(fid);
            var err = document.getElementById('err_' + fid);
            clearFieldInvalid(inp);
            if (err) {
                err.textContent = '';
                err.classList.remove('is-visible');
            }
        });
    }

    function validateKonfirmasiForm() {
        var errors = [];
        var name = fullNameEl ? fullNameEl.value.trim() : '';
        if (!name) {
            errors.push({ field: 'full_name', msg: 'Nama lengkap wajib diisi.' });
        } else if (name.length < 2) {
            errors.push({ field: 'full_name', msg: 'Nama lengkap minimal 2 karakter.' });
        }

        var phone = phoneEl ? phoneEl.value.trim() : '';
        if (!phone) {
            errors.push({ field: 'phone', msg: 'Nomor HP wajib diisi.' });
        } else if (!/^[0-9]+$/.test(phone)) {
            errors.push({ field: 'phone', msg: 'Nomor HP hanya boleh berisi angka.' });
        } else if (phone.length < 8 || phone.length > 15) {
            errors.push({ field: 'phone', msg: 'Nomor HP harus 8–15 digit.' });
        } else if (phone.charAt(0) === '0') {
            errors.push({ field: 'phone', msg: 'Jangan mulai dengan angka 0. Contoh: 812345678910' });
        }

        if (doaEl && doaEl.value.length > 90) {
            errors.push({ field: 'doa', msg: 'Doa dan harapan maksimal 90 karakter.' });
        }

        if (!tripayMethod || !tripayMethod.value) {
            errors.push({ field: 'tripay_method', msg: 'Pilih channel pembayaran Tripay.' });
        }

        return errors;
    }

    function showKonfirmasiErrors(errors) {
        clearKonfirmasiErrors();
        if (!errors.length) return;
        if (validationBanner && validationList) {
            validationList.innerHTML = '';
            errors.forEach(function (item) {
                var li = document.createElement('li');
                li.textContent = item.msg;
                validationList.appendChild(li);
            });
            validationBanner.classList.add('is-visible');
        }
        errors.forEach(function (item) {
            var inp = document.getElementById(item.field);
            var err = document.getElementById('err_' + item.field);
            if (inp) inp.classList.add('field-invalid');
            if (err) {
                err.textContent = item.msg;
                err.classList.add('is-visible');
            }
        });
        if (validationBanner) {
            validationBanner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
        var first = document.getElementById(errors[0].field);
        if (first && typeof first.focus === 'function') {
            try { first.focus(); } catch (e) {}
        }
    }

    function syncErrorsAfterEdit() {
        if (!validationBanner || !validationBanner.classList.contains('is-visible')) {
            return;
        }
        var pending = validateKonfirmasiForm();
        if (pending.length === 0) {
            clearKonfirmasiErrors();
            return;
        }
        if (validationList) {
            validationList.innerHTML = '';
            pending.forEach(function (item) {
                var li = document.createElement('li');
                li.textContent = item.msg;
                validationList.appendChild(li);
            });
        }
        var fids = ['full_name', 'phone', 'doa', 'tripay_method'];
        fids.forEach(function (fid) {
            var inp = document.getElementById(fid);
            var err = document.getElementById('err_' + fid);
            var hit = null;
            for (var i = 0; i < pending.length; i++) {
                if (pending[i].field === fid) {
                    hit = pending[i];
                    break;
                }
            }
            if (hit) {
                if (inp) inp.classList.add('field-invalid');
                if (err) {
                    err.textContent = hit.msg;
                    err.classList.add('is-visible');
                }
            } else {
                clearFieldInvalid(inp);
                if (err) {
                    err.textContent = '';
                    err.classList.remove('is-visible');
                }
            }
        });
    }

    function attachClearOnInput(el, fieldId) {
        if (!el) return;
        function onEdit() {
            syncErrorsAfterEdit();
        }
        el.addEventListener('input', onEdit);
        el.addEventListener('change', onEdit);
    }

    attachClearOnInput(fullNameEl, 'full_name');
    attachClearOnInput(phoneEl, 'phone');
    attachClearOnInput(doaEl, 'doa');
    if (tripayMethod) {
        tripayMethod.addEventListener('change', syncErrorsAfterEdit);
    }

    btnKirim.addEventListener('click', function () {
        var errors = validateKonfirmasiForm();
        if (errors.length) {
            showKonfirmasiErrors(errors);
            return;
        }
        clearKonfirmasiErrors();
        formBiodata.submit();
    });
})();
</script>
<?php endif; ?>
</body>
</html>
