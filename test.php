<?php
declare(strict_types=1);

require_once __DIR__ . '/lib/data.php';
require_once __DIR__ . '/lib/ui.php';
require_once __DIR__ . '/lib/seo.php';
require_once __DIR__ . '/lib/test-forms.php';

$slug = isset($_GET['slug']) && is_string($_GET['slug']) ? $_GET['slug'] : '';
$detail = get_event($slug);
if (!$detail) {
    header('Location: ./');
    exit;
}
$event = array_merge($event, $detail);

$testKey = isset($_GET['test']) && is_string($_GET['test']) ? $_GET['test'] : 'pre_test';
$presensiConfig = presensi_config(is_array($detail['presensi'] ?? null) ? $detail['presensi'] : []);
$menuItem = $presensiConfig['items'][$testKey] ?? null;
if (!$menuItem || empty($menuItem['enabled'])) {
    header('Location: presensi?slug=' . rawurlencode($slug));
    exit;
}
$testOverride = is_array($detail['tests'][$testKey] ?? null) ? $detail['tests'][$testKey] : [];
$test = test_form_config($testKey, $testOverride);
if (!$test) {
    header('Location: presensi?slug=' . rawurlencode($slug));
    exit;
}
$testLabel = (string) ($presensiConfig['items'][$testKey]['label'] ?? strtoupper($testKey));
$presensiUrl = 'presensi?slug=' . rawurlencode((string) $event['slug']);
$eventUrl = 'event?slug=' . rawurlencode((string) $event['slug']);
$theme = theme_style($event);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($testLabel) ?> — <?= e($event['title']) ?> | <?= e($event['organizer_short']) ?></title>
  <meta name="description" content="<?= e($test['description']) ?>">
  <?php
  seo_meta([
      'title' => $testLabel . ' — ' . $event['title'],
      'description' => $test['description'],
      'path' => 'test?slug=' . rawurlencode($slug) . '&test=' . rawurlencode($testKey),
      'image' => (string) ($event['flyer_image'] ?? 'assets/flyer.jpeg'),
      'type' => 'article',
  ]);
  seo_json_ld(seo_site_schema());
  ?>
  <link rel="stylesheet" href="assets/event.css?v=<?= @filemtime(__DIR__ . '/assets/event.css') ?: time() ?>">
  <script src="assets/app.js?v=<?= @filemtime(__DIR__ . '/assets/app.js') ?: time() ?>" defer></script>
</head>
<body>
<div class="event-page test-page" style="<?= $theme ?>">

  <header class="site-header" id="site-header">
    <div class="container site-header__inner">
      <a class="brand" href="./" aria-label="STIT Al Wafi Bogor">
        <span class="brand__mark brand__mark--icon" aria-hidden="true"><img src="assets/stit-icon.png" alt=""></span>
        <span class="brand__text">
          <strong class="brand__name">STIT AL WAFI</strong>
          <span class="brand__event">BOGOR</span>
        </span>
      </a>
      <a class="site-header__back" href="<?= e($presensiUrl) ?>"><?= icon('back') ?> Kembali ke Presensi</a>
    </div>
  </header>

  <main>
    <section class="test-hero">
      <div class="test-hero__glow" aria-hidden="true"></div>
      <div class="container test-hero__inner">
        <p class="test-hero__eyebrow"><span class="pulse-dot" aria-hidden="true"></span><?= e($testLabel) ?></p>
        <h1 class="test-hero__title"><?= e($test['title']) ?></h1>
        <p class="test-hero__desc"><?= e($test['description']) ?></p>
        <div class="test-hero__meta">
          <span><?= icon('calendar') ?> <?= e($event['date']) ?></span>
          <span><?= icon('clock') ?> <?= e($event['time']) ?></span>
          <span><?= icon('users') ?> <?= e($event['short_title'] ?? $event['title']) ?></span>
        </div>
      </div>
    </section>

    <section class="section test-section">
      <div class="container test-layout">
        <aside class="test-aside">
          <p class="section-heading__eyebrow">Petunjuk</p>
          <h2 class="section-heading__title">Sebelum Mengerjakan</h2>
          <ul class="test-aside__list">
            <li><?= icon('clipboard-check') ?><span>Isi <strong>Absen</strong> terlebih dahulu di halaman Presensi.</span></li>
            <li><?= icon('whatsapp') ?><span>Gunakan <strong>No WA</strong> yang sama dengan saat absen.</span></li>
            <li><?= icon('check') ?><span>Semua soal wajib dijawab sebelum dikirim.</span></li>
            <li><?= icon('clock') ?><span>Jawaban hanya bisa dilihat oleh panitia/admin.</span></li>
          </ul>
          <a class="btn btn--outline" href="<?= e($presensiUrl) ?>"><?= icon('back') ?> Halaman Presensi</a>
        </aside>

        <div class="test-card">
          <form class="test-form" id="test-form">
            <input type="hidden" name="event_slug" value="<?= e($event['slug']) ?>">
            <input type="hidden" name="test_key" value="<?= e($testKey) ?>">

            <fieldset class="test-identity">
              <legend>Data Peserta</legend>
              <div class="form-grid">
                <?php foreach (($test['identity'] ?? []) as $field): ?>
                  <div class="form-field">
                    <label for="test-<?= e($field['key']) ?>"><?= e($field['label']) ?> <span>*</span></label>
                    <input id="test-<?= e($field['key']) ?>"
                           name="<?= e($field['key']) ?>"
                           type="<?= $field['key'] === 'whatsapp' ? 'tel' : 'text' ?>"
                           placeholder="<?= e($field['placeholder'] ?? '') ?>"
                           maxlength="<?= (int) ($field['max'] ?? 200) ?>"
                           required>
                  </div>
                <?php endforeach; ?>
              </div>
              <p class="form-hint">Data ini dipakai panitia untuk mencocokkan jawaban dengan daftar kehadiran Anda.</p>
            </fieldset>

            <?php
            $number = 0;
            $currentSection = '';
            foreach ($test['questions'] as $question):
                $number++;
                $type = (string) ($question['type'] ?? 'radio');
                $required = $question['required'] ?? true;
                $section = (string) ($question['section'] ?? '');
                if ($section !== '' && $section !== $currentSection):
                    $currentSection = $section;
            ?>
              <h3 class="test-group-title"><?= e($section) ?></h3>
            <?php endif; ?>
              <fieldset class="test-question">
                <legend>
                  <span class="test-question__number"><?= str_pad((string) $number, 2, '0', STR_PAD_LEFT) ?></span>
                  <span>
                    <?php if (!empty($question['aspect'])): ?><span class="test-question__aspect"><?= e((string) $question['aspect']) ?></span><?php endif; ?>
                    <?= e((string) $question['text']) ?>
                    <?php if (!$required): ?><em class="test-question__optional">(opsional)</em><?php endif; ?>
                  </span>
                </legend>

                <?php if ($type === 'textarea'): ?>
                  <textarea class="test-input" name="<?= e((string) $question['id']) ?>" aria-label="<?= e((string) $question['text']) ?>" rows="4" maxlength="<?= (int) ($question['max'] ?? 1000) ?>" <?= $required ? 'required' : '' ?>></textarea>
                <?php elseif ($type === 'text'): ?>
                  <input class="test-input" type="text" name="<?= e((string) $question['id']) ?>" aria-label="<?= e((string) $question['text']) ?>" placeholder="<?= e((string) ($question['placeholder'] ?? '')) ?>" maxlength="<?= (int) ($question['max'] ?? 200) ?>" <?= $required ? 'required' : '' ?>>
                <?php elseif ($type === 'checkbox'): ?>
                  <div class="test-options">
                    <?php foreach (($question['options'] ?? []) as $optionKey => $optionText): ?>
                      <label class="test-option">
                        <input type="checkbox" name="<?= e((string) $question['id']) ?>[]" value="<?= e((string) $optionKey) ?>">
                        <span class="test-option__key"><?= icon('check') ?></span>
                        <span class="test-option__text"><?= e((string) $optionText) ?></span>
                      </label>
                    <?php endforeach; ?>
                  </div>
                <?php else: ?>
                  <div class="test-options<?= ($question['layout'] ?? '') === 'scale' ? ' test-options--scale' : '' ?>">
                    <?php foreach (($question['options'] ?? []) as $optionKey => $optionText): ?>
                      <label class="test-option">
                        <input type="radio" name="<?= e((string) $question['id']) ?>" value="<?= e((string) $optionKey) ?>" <?= $required ? 'required' : '' ?>>
                        <span class="test-option__key"><?= e((string) $optionKey) ?></span>
                        <span class="test-option__text"><?= e((string) $optionText) ?></span>
                      </label>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </fieldset>
            <?php endforeach; ?>

            <p class="form-error" id="test-error" role="alert" hidden></p>
            <button class="btn btn--gold btn--block" type="submit" id="test-submit">Kirim Jawaban</button>
          </form>

          <div class="form-success" id="test-success" role="status" hidden>
            <div class="form-success__icon"><?= icon('check') ?></div>
            <h3>Jawaban Terkirim!</h3>
            <p id="test-success-message">Jawaban Anda sudah tersimpan dan dapat dilihat panitia.</p>
            <a class="btn btn--outline" href="<?= e($presensiUrl) ?>">Kembali ke Presensi</a>
          </div>
        </div>
      </div>
    </section>
  </main>

  <footer class="site-footer">
    <div class="container site-footer__inner">
      <div class="site-footer__brand">
        <span class="brand__mark brand__mark--icon" aria-hidden="true"><img src="assets/stit-icon.png" alt=""></span>
        <div><strong>STIT AL WAFI</strong><p>BOGOR</p></div>
      </div>
      <p class="site-footer__copy"><?= e(site_credit()) ?></p>
      <div class="site-footer__links">
        <a href="<?= e($eventUrl) ?>"><?= icon('calendar') ?> Detail Event</a>
        <a href="<?= e($presensiUrl) ?>"><?= icon('clipboard-check') ?> Presensi</a>
      </div>
    </div>
  </footer>
</div>
</body>
</html>
