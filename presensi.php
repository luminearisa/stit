<?php
declare(strict_types=1);

require_once __DIR__ . '/lib/data.php';
require_once __DIR__ . '/lib/ui.php';
require_once __DIR__ . '/lib/seo.php';
require_once __DIR__ . '/lib/attendance.php';
require_once __DIR__ . '/lib/test-forms.php';

// Presensi selalu terikat pada satu event.
$slug = isset($_GET['slug']) && is_string($_GET['slug']) ? $_GET['slug'] : '';
$detail = get_event($slug);
if (!$detail) {
    header('Location: /');
    exit;
}
$event = array_merge($event, $detail);

$presensiConfig = presensi_config(is_array($detail['presensi'] ?? null) ? $detail['presensi'] : []);
$theme = theme_style($event);
$eventUrl = 'event?slug=' . rawurlencode((string) $event['slug']);
$items = array_filter(
    $presensiConfig['items'],
    static fn($item) => !empty($item['enabled'])
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Presensi — <?= e($event['title']) ?> | <?= e($event['organizer_short']) ?></title>
  <meta name="description" content="<?= e($presensiConfig['description']) ?>">
  <?php
  seo_meta([
      'title' => 'Presensi — ' . $event['title'],
      'description' => $presensiConfig['description'],
      'path' => 'presensi?slug=' . rawurlencode($slug),
      'image' => (string) ($event['flyer_image'] ?? 'assets/flyer.jpeg'),
      'type' => 'article',
  ]);
  seo_json_ld(seo_site_schema());
  ?>
  <link rel="stylesheet" href="assets/event.css?v=<?= @filemtime(__DIR__ . '/assets/event.css') ?: time() ?>">
  <script src="assets/app.js?v=<?= @filemtime(__DIR__ . '/assets/app.js') ?: time() ?>" defer></script>
</head>
<body>
<div class="event-page presensi-page" style="<?= $theme ?>">

  <header class="site-header" id="site-header">
    <div class="container site-header__inner">
      <a class="brand" href="/" aria-label="STIT Al Wafi Bogor">
        <span class="brand__mark brand__mark--icon" aria-hidden="true"><img src="assets/stit-icon.png" alt=""></span>
        <span class="brand__text">
          <strong class="brand__name">STIT AL WAFI</strong>
          <span class="brand__event">BOGOR</span>
        </span>
      </a>
      <nav class="site-header__desktop" aria-label="Navigasi utama">
        <ul class="nav" role="list">
          <li><a class="nav__link" href="/">Semua Event</a></li>
          <li><a class="nav__link nav__link--active" href="<?= e('presensi?slug=' . rawurlencode((string) $event['slug'])) ?>">Presensi</a></li>
          <li><a class="nav__link" href="sertifikat?event=<?= e($event['slug']) ?>">E-Sertifikat</a></li>
        </ul>
      </nav>
      <a class="btn btn--gold nav__cta" href="<?= e($eventUrl) ?>">Detail Event</a>
      <button type="button" class="site-header__toggle" id="nav-toggle" aria-expanded="false" aria-controls="mobile-menu" aria-label="Buka menu navigasi">
        <?= icon('chevron') ?>
      </button>
    </div>
    <div class="mobile-menu" id="mobile-menu" hidden>
      <div class="container">
        <ul class="nav nav--mobile" role="list">
          <li><a class="nav__link" href="/">Semua Event</a></li>
          <li><a class="nav__link" href="<?= e('presensi?slug=' . rawurlencode((string) $event['slug'])) ?>">Presensi</a></li>
          <li><a class="nav__link" href="sertifikat?event=<?= e($event['slug']) ?>">E-Sertifikat</a></li>
          <li><a class="nav__link" href="<?= e($eventUrl) ?>">Detail Event</a></li>
        </ul>
      </div>
    </div>
  </header>

  <main>
    <section class="presensi-hero">
      <div class="presensi-hero__glow" aria-hidden="true"></div>
      <div class="container presensi-hero__inner">
        <div class="presensi-hero__content">
          <p class="presensi-hero__eyebrow"><span class="pulse-dot" aria-hidden="true"></span><?= e($presensiConfig['eyebrow']) ?></p>
          <h1 class="presensi-hero__title"><?= e($presensiConfig['title']) ?></h1>
          <p class="presensi-hero__desc"><?= e($presensiConfig['description']) ?></p>
          <div class="presensi-hero__event">
            <span class="presensi-hero__event-label">Event</span>
            <strong><?= e($event['title']) ?></strong>
            <span class="presensi-hero__event-meta"><?= icon('calendar') ?> <?= e($event['date']) ?> · <?= e($event['time']) ?></span>
          </div>
        </div>
        <div class="presensi-hero__aside" aria-hidden="true">
          <span class="presensi-hero__ring"></span>
          <span class="presensi-hero__icon"><?= icon('clipboard-check') ?></span>
        </div>
      </div>
    </section>

    <section class="section presensi-section" aria-labelledby="presensi-menu-title">
      <div class="container">
        <div class="section-heading">
          <p class="section-heading__eyebrow">Menu Presensi</p>
          <h2 class="section-heading__title" id="presensi-menu-title">Pilih Tahapan Kegiatan</h2>
          <p class="section-heading__desc">Setiap menu dapat dibuka sesuai jadwal yang ditentukan panitia.</p>
        </div>

        <?php if (!$items): ?>
          <div class="presensi-empty">
            <?= icon('clock') ?>
            <h3>Menu presensi belum dibuka</h3>
            <p>Panitia belum mengaktifkan menu untuk event ini. Silakan hubungi panitia atau kembali lagi nanti.</p>
            <a class="btn btn--gold" href="<?= e($eventUrl) ?>">Kembali ke Detail Event</a>
          </div>
        <?php else: ?>
          <div class="presensi-grid">
            <?php $number = 0; foreach ($items as $key => $item): $number++;
              $href = trim((string) ($item['href'] ?? ''));
              // Menu Absen memakai form bawaan; menu test bisa memakai form internal.
              $isAttendance = $key === 'absen';
              $testOverride = is_array($detail['tests'][$key] ?? null) ? $detail['tests'][$key] : [];
              $testConfig = in_array($key, test_form_keys(), true) ? test_form_config($key, $testOverride) : null;
              $internalHref = $testConfig
                  ? 'test?slug=' . rawurlencode((string) $event['slug']) . '&test=' . rawurlencode($key)
                  : '';
              $targetHref = $href !== '' ? $href : $internalHref;
              $isExternal = $targetHref !== '' && (bool) preg_match('#^(https?:)?//#i', $targetHref);
              $isReady = $isAttendance || $targetHref !== '';
            ?>
              <article class="presensi-card<?= $isReady ? ' presensi-card--ready' : ' presensi-card--locked' ?>">
                <span class="presensi-card__number"><?= str_pad((string) $number, 2, '0', STR_PAD_LEFT) ?></span>
                <span class="presensi-card__icon"><?= icon((string) ($item['icon'] ?? 'check')) ?></span>
                <?php if (!empty($item['badge'])): ?>
                  <span class="presensi-card__badge"><?= e((string) $item['badge']) ?></span>
                <?php endif; ?>
                <h3 class="presensi-card__title"><?= e((string) $item['label']) ?></h3>
                <p class="presensi-card__desc"><?= e((string) $item['description']) ?></p>
                <?php if ($isAttendance): ?>
                  <button class="presensi-card__cta" type="button" data-attendance-open>
                    Isi Absen <?= icon('arrow') ?>
                  </button>
                <?php elseif ($isReady): ?>
                  <a class="presensi-card__cta"
                     href="<?= e($targetHref) ?>"
                     <?= $isExternal ? 'target="_blank" rel="noopener noreferrer"' : '' ?>>
                    <?= $testConfig ? 'Mulai Test' : 'Buka Menu' ?> <?= icon('arrow') ?>
                  </a>
                <?php else: ?>
                  <span class="presensi-card__cta presensi-card__cta--muted"><?= icon('clock') ?> Belum dibuka</span>
                <?php endif; ?>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div class="presensi-note">
          <?= icon('sparkles') ?>
          <p>Menu presensi dapat berbeda untuk setiap event dan dapat diubah oleh panitia kapan saja. Jika ada kendala, hubungi panitia di <strong><?= e($contact['whatsapp']) ?></strong>.</p>
        </div>
      </div>
    </section>
  </main>

  <!-- ============ MODAL ABSEN ============ -->
  <div class="attendance-modal" id="attendance-modal" role="dialog" aria-modal="true" aria-labelledby="attendance-title" hidden>
    <div class="attendance-modal__backdrop" data-attendance-close></div>
    <div class="attendance-modal__card" role="document">
      <button class="attendance-modal__close" type="button" data-attendance-close aria-label="Tutup">&times;</button>
      <div class="attendance-modal__head">
        <span class="attendance-modal__icon"><?= icon('clipboard-check') ?></span>
        <div>
          <h3 id="attendance-title">Absen Kehadiran</h3>
          <p><?= e($event['title']) ?></p>
        </div>
      </div>

      <form class="attendance-form" id="attendance-form" novalidate>
        <input type="hidden" name="event_slug" value="<?= e($event['slug']) ?>">
        <div class="form-grid">
          <?php foreach (attendance_fields() as $field): ?>
            <div class="form-field<?= in_array($field['key'], ['institution'], true) ? ' form-field--full' : '' ?>">
              <label for="att-<?= e($field['key']) ?>"><?= e($field['label']) ?> <span>*</span></label>
              <input id="att-<?= e($field['key']) ?>"
                     name="<?= e($field['key']) ?>"
                     type="<?= e($field['type']) ?>"
                     placeholder="<?= e($field['placeholder']) ?>"
                     maxlength="<?= (int) $field['max'] ?>"
                     required>
            </div>
          <?php endforeach; ?>
        </div>

        <p class="form-error" id="attendance-error" role="alert" hidden></p>
        <button class="btn btn--gold btn--block" type="submit" id="attendance-submit">Kirim Absen</button>
      </form>

      <div class="form-success" id="attendance-success" role="status" hidden>
        <div class="form-success__icon"><?= icon('check') ?></div>
        <h3>Absen Terkirim!</h3>
        <p id="attendance-success-message">Kehadiran Anda sudah tercatat.</p>
        <button class="btn btn--outline" type="button" data-attendance-close>Tutup</button>
      </div>
    </div>
  </div>

  <footer class="site-footer">
    <div class="container site-footer__inner">
      <div class="site-footer__brand">
        <span class="brand__mark brand__mark--icon" aria-hidden="true"><img src="assets/stit-icon.png" alt=""></span>
        <div><strong>STIT AL WAFI</strong><p>BOGOR</p></div>
      </div>
      <p class="site-footer__copy"><?= e(site_credit()) ?></p>
      <div class="site-footer__links">
        <a href="<?= e($eventUrl) ?>"><?= icon('calendar') ?> Detail Event</a>
        <a href="sertifikat?event=<?= e($event['slug']) ?>"><?= icon('check') ?> E-Sertifikat</a>
      </div>
    </div>
  </footer>
</div>
</body>
</html>
