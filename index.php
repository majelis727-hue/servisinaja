<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/config.php';

$formValues = ['name' => '', 'phone' => '', 'model' => '', 'address' => ''];
$errorMessage = '';
$orderConfirmation = null;

function escapeHtml(string $value): string
{
  return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function postValue(string $key): string
{
  $value = $_POST[$key] ?? '';
  return is_string($value) ? trim($value) : '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  foreach (array_keys($formValues) as $key) {
    $formValues[$key] = postValue($key);
  }

  $postedToken = $_POST['csrf_token'] ?? '';
  $sessionToken = $_SESSION['csrf_token'] ?? '';

  if (!is_string($postedToken) || !is_string($sessionToken) || $sessionToken === '' || !hash_equals($sessionToken, $postedToken)) {
    $errorMessage = 'Sesi formulir sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.';
  } elseif (
    preg_match('/\A.{1,100}\z/u', $formValues['name']) !== 1 ||
    preg_match('/\A.{1,150}\z/u', $formValues['model']) !== 1 ||
    preg_match('/\A[0-9+(). -]{8,30}\z/u', $formValues['phone']) !== 1 ||
    preg_match('/\A.{1,1000}\z/u', $formValues['address']) !== 1 ||
    ($_POST['siantar_confirmation'] ?? '') !== '1'
  ) {
    $errorMessage = 'Periksa kembali semua kolom formulir sebelum melanjutkan.';
  } else {
    try {
      $pdo = getPdo();
      $statement = $pdo->prepare(
        'INSERT INTO consultations (customer_name, customer_phone, laptop_model, service_type, service_area, service_address, payment_method, service_price) VALUES (:name, :phone, :model, :service, :area, :address, :payment_method, :price)'
      );
      $statement->execute([
        'name' => $formValues['name'],
        'phone' => $formValues['phone'],
        'model' => $formValues['model'],
        'service' => 'Instalasi ulang OS',
        'area' => 'Siantar',
        'address' => $formValues['address'],
        'payment_method' => 'cash',
        'price' => 100000,
      ]);

      $_SESSION['order_confirmation'] = ['id' => (int) $pdo->lastInsertId()];
      header('Location: index.php?pesanan=berhasil', true, 303);
      exit;
    } catch (PDOException $exception) {
      error_log('ServisInAja database error: ' . $exception->getMessage());
      $errorMessage = 'Permintaan belum dapat disimpan. Periksa koneksi database atau coba lagi nanti.';
    }
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['pesanan'] ?? '') === 'berhasil') {
  $orderConfirmation = $_SESSION['order_confirmation'] ?? null;
  unset($_SESSION['order_confirmation']);
}

if (!isset($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f6f7f2">
  <meta name="description" content="Servis instalasi ulang laptop di Siantar seharga Rp100.000, sudah termasuk kunjungan teknisi. Pesan langsung dari website dan bayar tunai saat servis.">
  <title>ServisInAja — Instalasi ulang laptop, di rumah saja</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      color-scheme: light;
      --ink: #17231f;
      --muted: #64716b;
      --paper: #f6f7f2;
      --white: #fff;
      --line: #dfe4dc;
      --green: #176b52;
      --green-dark: #104c3b;
      --lime: #d8f16a;
      --coral: #e76d50;
      --font-body: "DM Sans", sans-serif;
      --font-display: "Manrope", sans-serif;
    }

    *, *::before, *::after { box-sizing: border-box; }
    html { scroll-behavior: smooth; }
    body {
      margin: 0;
      color: var(--ink);
      background: var(--paper);
      font: 16px/1.6 var(--font-body);
    }
    a { color: inherit; text-decoration: none; }
    button, input, select { font: inherit; }
    button, a { -webkit-tap-highlight-color: transparent; }
    .wrap { width: min(1160px, calc(100% - 48px)); margin-inline: auto; }

    .topline {
      background: var(--ink);
      color: #e9eee9;
      font-size: 12px;
      letter-spacing: .04em;
      text-align: center;
      padding: 8px 16px;
    }
    .topline strong { color: var(--lime); font-weight: 700; }
    header {
      position: sticky;
      top: 0;
      z-index: 10;
      background: rgb(246 247 242 / 94%);
      border-bottom: 1px solid rgb(23 35 31 / 8%);
      backdrop-filter: blur(14px);
    }
    .nav { min-height: 76px; display: flex; align-items: center; justify-content: space-between; gap: 24px; }
    .brand { display: inline-flex; align-items: center; gap: 10px; font: 800 19px/1 var(--font-display); letter-spacing: 0; }
    .brand-mark { width: 34px; height: 34px; display: grid; place-items: center; color: var(--ink); background: var(--lime); border-radius: 10px 10px 10px 3px; }
    .brand-mark svg { width: 19px; height: 19px; }
    .nav-links { display: flex; align-items: center; gap: 30px; color: #52615a; font-size: 14px; font-weight: 600; }
    .nav-links a:hover { color: var(--green); }
    .button {
      min-height: 46px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      padding: 0 19px;
      border: 0;
      border-radius: 6px;
      background: var(--green);
      color: white;
      font-weight: 700;
      cursor: pointer;
      transition: background .2s ease, transform .2s ease;
    }
    .button:hover { background: var(--green-dark); transform: translateY(-1px); }
    .button svg { width: 17px; height: 17px; }
    .button-small { min-height: 42px; padding-inline: 16px; font-size: 14px; }
    .menu-toggle { display: none; width: 42px; height: 42px; place-items: center; border: 1px solid var(--line); border-radius: 6px; background: transparent; color: var(--ink); }
    .menu-toggle svg { width: 20px; height: 20px; }

    .hero { padding: 74px 0 82px; overflow: hidden; }
    .hero-grid { display: grid; grid-template-columns: 1fr 1.02fr; align-items: center; gap: 64px; }
    .eyebrow { display: inline-flex; align-items: center; gap: 9px; color: var(--green); font-size: 12px; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; }
    .eyebrow::before { content: ""; width: 22px; height: 2px; background: var(--coral); }
    h1, h2, h3, p { margin-top: 0; }
    h1, h2, h3 { font-family: var(--font-display); letter-spacing: 0; }
    h1 { max-width: 580px; margin: 18px 0 20px; font-size: clamp(42px, 5vw, 66px); line-height: 1.06; font-weight: 800; }
    h1 span { color: var(--green); }
    .hero-copy { max-width: 500px; margin-bottom: 28px; color: var(--muted); font-size: 18px; line-height: 1.65; }
    .hero-actions { display: flex; align-items: center; flex-wrap: wrap; gap: 17px; }
    .text-link { display: inline-flex; align-items: center; gap: 8px; color: var(--ink); font-size: 14px; font-weight: 700; }
    .text-link svg { width: 16px; height: 16px; color: var(--green); transition: transform .2s; }
    .text-link:hover svg { transform: translateX(3px); }
    .hero-note { display: flex; align-items: center; gap: 10px; margin-top: 32px; color: var(--muted); font-size: 13px; }
    .note-dot { width: 8px; height: 8px; flex: 0 0 auto; border-radius: 50%; background: var(--coral); box-shadow: 0 0 0 4px #f7dfd7; }
    .hero-visual { position: relative; min-height: 460px; }
    .hero-photo { position: absolute; inset: 0 16px 20px 18px; width: calc(100% - 34px); height: calc(100% - 20px); object-fit: cover; border-radius: 5px 70px 5px 5px; }
    .photo-outline { position: absolute; z-index: -1; top: 22px; right: 0; width: 78%; height: 89%; border: 1px solid #aeb9af; border-radius: 5px 70px 5px 5px; }
    .image-label { position: absolute; bottom: 0; left: 0; width: min(310px, 84%); padding: 18px 20px; background: var(--lime); color: var(--ink); }
    .image-label strong { display: block; font: 800 15px var(--font-display); }
    .image-label span { color: #46513a; font-size: 12px; }
    .hero-stamp { position: absolute; top: 28px; left: 0; display: flex; align-items: center; gap: 9px; padding: 10px 13px; background: var(--white); box-shadow: 0 8px 28px #17231f1a; font-size: 12px; font-weight: 700; }
    .hero-stamp svg { width: 16px; height: 16px; color: var(--green); }

    .proof { padding: 22px 0; background: var(--green); color: white; }
    .proof-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 26px; }
    .proof-item { display: flex; align-items: center; justify-content: center; gap: 12px; font-size: 14px; font-weight: 600; }
    .proof-item svg { width: 21px; height: 21px; flex: 0 0 auto; color: var(--lime); }

    section.content-section { padding: 96px 0; }
    .section-head { max-width: 630px; margin-bottom: 42px; }
    .section-head h2 { margin: 13px 0 12px; font-size: clamp(32px, 4vw, 46px); line-height: 1.15; }
    .section-head p { margin-bottom: 0; color: var(--muted); }
    .service-grid { display: grid; grid-template-columns: repeat(3, 1fr); border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); }
    .service-item { min-height: 220px; padding: 28px 28px 30px 0; }
    .service-item + .service-item { padding-left: 28px; border-left: 1px solid var(--line); }
    .service-number { display: inline-block; margin-bottom: 28px; color: var(--coral); font: 800 13px var(--font-display); }
    .service-item h3 { margin: 0 0 9px; font-size: 20px; }
    .service-item p { max-width: 310px; margin-bottom: 0; color: var(--muted); font-size: 14px; }
    .service-price { display: block; margin-top: 15px; color: var(--green); font: 800 20px var(--font-display); }
    .service-price-note { display: block; margin-top: 2px; color: var(--muted); font-size: 12px; }
    .service-footnote { margin: 18px 0 0; color: var(--muted); font-size: 12px; }

    .process { background: #e9eee7; }
    .process .section-head { margin-bottom: 48px; }
    .steps { display: grid; grid-template-columns: repeat(4, 1fr); gap: 0; }
    .step { position: relative; padding-right: 28px; }
    .step:not(:last-child)::after { content: ""; position: absolute; top: 19px; left: 48px; right: 18px; height: 1px; background: #b8c5bb; }
    .step-index { position: relative; z-index: 1; width: 40px; height: 40px; display: grid; place-items: center; margin-bottom: 20px; border-radius: 50%; background: var(--green); color: white; font: 700 13px var(--font-display); }
    .step h3 { margin: 0 0 8px; font-size: 17px; }
    .step p { max-width: 220px; margin-bottom: 0; color: var(--muted); font-size: 13px; }

    .booking { color: white; background: var(--ink); }
    .booking-grid { display: grid; grid-template-columns: .9fr 1.1fr; gap: 80px; align-items: start; }
    .booking .eyebrow { color: var(--lime); }
    .booking h2 { margin: 15px 0; font-size: clamp(34px, 4vw, 48px); line-height: 1.12; }
    .booking-copy { max-width: 410px; color: #bdc8c0; }
    .booking-assurance { display: flex; gap: 12px; margin-top: 28px; color: #d7dfd8; font-size: 13px; }
    .booking-assurance svg { width: 19px; height: 19px; flex: 0 0 auto; color: var(--lime); }
    .booking-form { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; padding: 26px; background: #24332d; border: 1px solid #3b4a43; border-radius: 5px; }
    .field { display: grid; gap: 7px; }
    .field-wide { grid-column: 1 / -1; }
    .field label { color: #d7dfd8; font-size: 12px; font-weight: 700; }
    .field input, .field select, .field textarea { width: 100%; min-height: 46px; padding: 10px 12px; border: 1px solid #55645b; border-radius: 4px; outline: none; background: #1b2923; color: white; }
    .field textarea { resize: vertical; }
    .checkbox-field { display: flex; align-items: flex-start; gap: 9px; color: #d7dfd8; font-size: 12px; }
    .field input::placeholder, .field textarea::placeholder { color: #9eaaa2; }
    .field input:focus, .field select:focus, .field textarea:focus { border-color: var(--lime); box-shadow: 0 0 0 2px rgb(216 241 106 / 18%); }
    .field select { color-scheme: dark; }
    .booking-form .button { grid-column: 1 / -1; justify-self: start; margin-top: 2px; background: var(--lime); color: var(--ink); }
    .booking-form .button:hover { background: #e4f992; }
    .form-alert { grid-column: 1 / -1; margin: 0; padding: 11px 13px; border-left: 3px solid var(--coral); background: #3a302b; color: #ffe3d9; font-size: 13px; }
    .form-success { padding: 16px; border-left: 3px solid var(--lime); background: #1b2923; color: #e9eee9; }
    .form-note { grid-column: 1 / -1; margin: -6px 0 0; color: #aebbb2; font-size: 11px; }

    .faq-layout { display: grid; grid-template-columns: .8fr 1.2fr; gap: 80px; }
    .faq-layout .section-head { margin: 0; }
    .faq-list { border-top: 1px solid var(--line); }
    details { border-bottom: 1px solid var(--line); }
    summary { position: relative; padding: 19px 36px 19px 0; list-style: none; cursor: pointer; font: 700 15px/1.45 var(--font-display); }
    summary::-webkit-details-marker { display: none; }
    summary::after { content: "+"; position: absolute; top: 16px; right: 3px; color: var(--green); font: 500 23px var(--font-body); }
    details[open] summary::after { content: "−"; }
    details p { max-width: 650px; margin: -3px 28px 18px 0; color: var(--muted); font-size: 14px; }

    footer { padding: 26px 0; border-top: 1px solid var(--line); }
    .footer-row { display: flex; align-items: center; justify-content: space-between; gap: 20px; }
    .footer-brand { font: 800 16px var(--font-display); }
    .footer-copy { margin: 0; color: var(--muted); font-size: 12px; }
    .footer-link { color: var(--green); font-size: 13px; font-weight: 700; }
    .reveal { animation: rise-in .7s both; }
    .reveal-delay { animation-delay: .12s; }
    @keyframes rise-in { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: translateY(0); } }

    @media (max-width: 900px) {
      .hero-grid { gap: 34px; }
      .hero-visual { min-height: 390px; }
      .booking-grid, .faq-layout { gap: 42px; }
    }
    @media (max-width: 700px) {
      .wrap { width: min(100% - 36px, 560px); }
      .topline { font-size: 11px; }
      .nav { min-height: 66px; }
      .menu-toggle { display: grid; }
      .nav-links { position: absolute; top: 65px; left: 0; right: 0; display: none; align-items: stretch; gap: 0; padding: 8px 18px 18px; background: var(--paper); border-bottom: 1px solid var(--line); }
      .nav-links.open { display: flex; flex-direction: column; }
      .nav-links a:not(.button) { padding: 12px 0; }
      .nav-links .button { margin-top: 8px; }
      .hero { padding: 54px 0 52px; }
      .hero-grid { grid-template-columns: 1fr; gap: 38px; }
      h1 { max-width: 520px; font-size: clamp(41px, 11vw, 58px); }
      .hero-copy { font-size: 16px; }
      .hero-visual { min-height: min(390px, 88vw); }
      .hero-photo { inset: 0 10px 16px 12px; width: calc(100% - 22px); height: calc(100% - 16px); }
      .proof-row { grid-template-columns: 1fr; gap: 15px; }
      .proof-item { justify-content: flex-start; font-size: 13px; }
      section.content-section { padding: 68px 0; }
      .section-head { margin-bottom: 30px; }
      .service-grid { grid-template-columns: 1fr; }
      .service-item { min-height: unset; padding: 22px 0; }
      .service-item + .service-item { padding-left: 0; border-left: 0; border-top: 1px solid var(--line); }
      .service-number { margin-bottom: 15px; }
      .steps { grid-template-columns: 1fr 1fr; gap: 32px 18px; }
      .step:not(:last-child)::after { display: none; }
      .step { padding-right: 0; }
      .booking-grid, .faq-layout { grid-template-columns: 1fr; gap: 32px; }
      .booking-form { padding: 20px; }
      .footer-row { align-items: flex-start; flex-direction: column; gap: 8px; }
    }
    @media (max-width: 430px) {
      .hero-actions { align-items: flex-start; flex-direction: column; }
      .booking-form { grid-template-columns: 1fr; }
      .field-wide, .booking-form .button, .form-note { grid-column: 1; }
      .steps { grid-template-columns: 1fr; gap: 24px; }
      .step { display: grid; grid-template-columns: 40px 1fr; column-gap: 14px; align-items: start; }
      .step-index { grid-row: span 2; margin-bottom: 0; }
      .step h3 { padding-top: 1px; }
    }
    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after { scroll-behavior: auto !important; animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
    }
  </style>
</head>
<body>
  <div class="topline"><strong>AREA LAYANAN</strong> · Siantar</div>
  <header>
    <nav class="nav wrap" aria-label="Navigasi utama">
      <a class="brand" href="#home" aria-label="ServisInAja, beranda">
        <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6.5h16v10H4zM2.5 20h19M9 16.5l-1 3.5m7-3.5 1 3.5"/><path d="m9 11 2 2 4-4"/></svg></span>
        ServisInAja
      </a>
      <button class="menu-toggle" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="nav-links">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
      </button>
      <div class="nav-links" id="nav-links">
        <a href="#layanan">Layanan</a>
        <a href="#proses">Cara kerja</a>
        <a href="#faq">FAQ</a>
        <a class="button button-small" href="#booking">Pesan sekarang <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></a>
      </div>
    </nav>
  </header>

  <main>
    <section class="hero" id="home">
      <div class="hero-grid wrap">
        <div class="reveal">
          <span class="eyebrow">Instalasi ulang laptop</span>
          <h1>Laptop beres.<br><span>Kamu tetap di rumah.</span></h1>
          <p class="hero-copy">Instalasi ulang laptop di Siantar dengan harga jelas, termasuk biaya kunjungan teknisi ke alamatmu.</p>
          <div class="hero-actions">
            <a class="button" href="#booking">Jadwalkan servis <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></a>
            <a class="text-link" href="#layanan">Lihat layanan <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></a>
          </div>
          <div class="hero-note"><span class="note-dot"></span>Rp100.000 termasuk kunjungan teknisi di Siantar</div>
        </div>
        <div class="hero-visual reveal reveal-delay">
          <img class="hero-photo" src="https://images.unsplash.com/photo-1581092918056-0c4c3acd3789?auto=format&fit=crop&w=1200&q=85" alt="Teknisi sedang menangani perangkat komputer di meja kerja" fetchpriority="high">
          <div class="photo-outline" aria-hidden="true"></div>
          <div class="hero-stamp"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/></svg>Data pribadi tetap prioritas</div>
          <div class="image-label"><strong>Servis laptop tanpa repot antar</strong><span>Teknisi datang setelah jadwal terkonfirmasi</span></div>
        </div>
      </div>
    </section>

    <section class="proof" aria-label="Komitmen layanan">
      <div class="proof-row wrap">
        <div class="proof-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/></svg>Harga sudah termasuk kunjungan</div>
        <div class="proof-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 11.5 12 4l9 7.5"/><path d="M5.5 10v10h13V10M9 20v-6h6v6"/></svg>Layanan khusus Siantar</div>
        <div class="proof-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>Pembayaran tunai ke teknisi</div>
      </div>
    </section>

    <section class="content-section" id="layanan">
      <div class="wrap">
        <div class="section-head">
          <span class="eyebrow">Yang bisa dibantu</span>
          <h2>Instalasi ulang laptop di Siantar.</h2>
          <p>Satu harga untuk instalasi ulang OS dan kunjungan teknisi ke alamat pelanggan di Siantar.</p>
        </div>
        <div class="service-grid">
          <article class="service-item"><span class="service-number">01 / SISTEM</span><h3>Instalasi ulang OS</h3><p>Instalasi ulang Windows untuk laptop yang lemot, bermasalah, atau ingin disiapkan kembali.</p><strong class="service-price">Rp100.000</strong><span class="service-price-note">Termasuk ongkos kunjungan teknisi di Siantar. Pembayaran tunai saat servis.</span></article>
          <article class="service-item"><span class="service-number">02 / PERSIAPAN</span><h3>Driver & pembaruan</h3><p>Pemeriksaan driver dan pembaruan sistem yang sesuai dengan perangkat dan kebutuhan.</p></article>
          <article class="service-item"><span class="service-number">03 / DATA</span><h3>Konsultasi backup</h3><p>Diskusikan file penting sebelum instalasi. Kondisi media penyimpanan akan diperiksa lebih dulu.</p></article>
        </div>
        <p class="service-footnote">Harga berlaku untuk instalasi ulang OS di wilayah Siantar. Lisensi Windows, pemulihan data, dan layanan tambahan tidak termasuk.</p>
      </div>
    </section>

    <section class="content-section process" id="proses">
      <div class="wrap">
        <div class="section-head">
          <span class="eyebrow">Sederhana dan transparan</span>
          <h2>Pesan servis dengan mudah.</h2>
          <p>Isi kontak dan alamat Siantar, lalu bayar tunai kepada teknisi saat kunjungan.</p>
        </div>
        <div class="steps">
          <article class="step"><span class="step-index">01</span><h3>Isi pesanan</h3><p>Masukkan nama, nomor HP, model laptop, dan alamat lengkap.</p></article>
          <article class="step"><span class="step-index">02</span><h3>Pesanan tersimpan</h3><p>Detail pesanan tercatat di sistem ServisInAja.</p></article>
          <article class="step"><span class="step-index">03</span><h3>Teknisi berkunjung</h3><p>Layanan tersedia untuk alamat di wilayah Siantar.</p></article>
          <article class="step"><span class="step-index">04</span><h3>Bayar tunai</h3><p>Bayar Rp100.000 kepada teknisi saat servis.</p></article>
        </div>
      </div>
    </section>

    <section class="content-section booking" id="booking">
      <div class="booking-grid wrap">
        <div>
          <span class="eyebrow">Pesan servis</span>
          <h2>Jadwalkan kunjungan teknisi.</h2>
          <p class="booking-copy">Instalasi ulang OS <strong>Rp100.000</strong>, sudah termasuk kunjungan di Siantar. Pembayaran tunai kepada teknisi saat servis.</p>
          <div class="booking-assurance"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/></svg><span>Jangan kirim kata sandi atau data sensitif. Backup file penting sebelum proses instalasi.</span></div>
        </div>
        <?php if (is_array($orderConfirmation)): ?>
          <div class="booking-form">
            <p class="form-success" role="status">Pesanan #<?= (int) $orderConfirmation['id'] ?> berhasil disimpan. Setelah meninjau pesanan, teknisi menghubungi nomor WhatsApp untuk mengonfirmasi jadwal. Pembayaran Rp100.000 dilakukan secara tunai saat kunjungan di Siantar.</p>
            <a class="button" href="index.php#home">Kembali ke beranda</a>
          </div>
        <?php else: ?>
        <form class="booking-form" id="booking-form" method="post" action="index.php#booking">
          <?php if ($errorMessage !== ''): ?>
            <p class="form-alert" role="alert"><?= escapeHtml($errorMessage) ?></p>
          <?php endif; ?>
          <input type="hidden" name="csrf_token" value="<?= escapeHtml($csrfToken) ?>">
          <div class="field"><label for="customer-name">Nama</label><input id="customer-name" name="name" autocomplete="name" placeholder="Nama kamu" maxlength="100" value="<?= escapeHtml($formValues['name']) ?>" required></div>
          <div class="field"><label for="customer-phone">Nomor WhatsApp aktif</label><input id="customer-phone" name="phone" type="tel" autocomplete="tel" placeholder="Contoh: 0812 3456 7890" maxlength="30" value="<?= escapeHtml($formValues['phone']) ?>" required></div>
          <div class="field"><label for="laptop-model">Merek / model laptop</label><input id="laptop-model" name="model" placeholder="Contoh: Lenovo IdeaPad" maxlength="150" value="<?= escapeHtml($formValues['model']) ?>" required></div>
          <div class="field field-wide"><label for="service-address">Alamat lengkap di Siantar</label><textarea id="service-address" name="address" autocomplete="street-address" rows="3" maxlength="1000" placeholder="Nama jalan, nomor rumah, kelurahan, dan patokan" required><?= escapeHtml($formValues['address']) ?></textarea></div>
          <label class="checkbox-field field-wide"><input type="checkbox" name="siantar_confirmation" value="1" required> Saya memastikan alamat layanan berada di wilayah Siantar.</label>
          <button class="button" type="submit">Kirim pesanan <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></button>
          <p class="form-note">Teknisi menghubungi nomor WhatsApp untuk mengonfirmasi jadwal. Pembayaran tunai saat kunjungan.</p>
        </form>
        <?php endif; ?>
      </div>
    </section>

    <section class="content-section" id="faq">
      <div class="faq-layout wrap">
        <div class="section-head">
          <span class="eyebrow">Sebelum booking</span>
          <h2>Pertanyaan umum.</h2>
          <p>Hal penting yang sebaiknya diketahui sebelum instalasi ulang.</p>
        </div>
        <div class="faq-list">
          <details><summary>Apakah file di laptop akan terhapus?</summary><p>Instalasi ulang dapat menghapus data, tergantung metode dan kondisi perangkat. Backup file penting terlebih dahulu dan sampaikan kebutuhan backup saat konsultasi.</p></details>
          <details><summary>Berapa biaya instalasi ulang?</summary><p>Rp100.000, termasuk biaya kunjungan teknisi ke alamat di Siantar. Lisensi Windows dan pemulihan data tidak termasuk.</p></details>
          <details><summary>Apakah laptop saya bisa dipasang Windows berlisensi?</summary><p>Status lisensi bergantung pada perangkat dan lisensi yang kamu miliki. Teknisi akan membantu memeriksa opsi yang sesuai; lisensi tidak otomatis termasuk dalam layanan.</p></details>
          <details><summary>Di mana area layanannya?</summary><p>Saat ini ServisInAja melayani wilayah Siantar saja.</p></details>
          <details><summary>Bagaimana cara pembayarannya?</summary><p>Untuk sementara pembayaran dilakukan secara tunai kepada teknisi saat kunjungan.</p></details>
          <details><summary>Berapa lama prosesnya?</summary><p>Durasi tergantung kondisi laptop, koneksi internet, dan kebutuhan instalasi. Perkiraan waktu akan dibicarakan setelah kebutuhan perangkat diketahui.</p></details>
        </div>
      </div>
    </section>
  </main>

  <footer>
    <div class="footer-row wrap">
      <a class="footer-brand" href="#home">ServisInAja</a>
      <p class="footer-copy">© <span id="year"></span> ServisInAja. Layanan tersedia di Siantar.</p>
      <a class="footer-link" href="#booking">Pesan servis <span aria-hidden="true">↗</span></a>
    </div>
  </footer>

  <script>
    const menuToggle = document.querySelector('.menu-toggle');
    const navLinks = document.querySelector('.nav-links');
    document.querySelector('#year').textContent = new Date().getFullYear();

    menuToggle.addEventListener('click', () => {
      const isOpen = menuToggle.getAttribute('aria-expanded') === 'true';
      menuToggle.setAttribute('aria-expanded', String(!isOpen));
      menuToggle.setAttribute('aria-label', isOpen ? 'Buka menu' : 'Tutup menu');
      navLinks.classList.toggle('open', !isOpen);
    });

    navLinks.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', () => {
        menuToggle.setAttribute('aria-expanded', 'false');
        menuToggle.setAttribute('aria-label', 'Buka menu');
        navLinks.classList.remove('open');
      });
    });

  </script>
</body>
</html>