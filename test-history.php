<?php
declare(strict_types=1);

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

if (empty($_SESSION['admin_logged_in'])) {
    header('Location: admin');
    exit;
}

require_once __DIR__ . '/lib/data.php';
require_once __DIR__ . '/lib/ui.php';
require_once __DIR__ . '/lib/test-submissions.php';
require_once __DIR__ . '/lib/test-forms.php';

$eventSlug = isset($_GET['event_slug']) && is_string($_GET['event_slug']) ? trim($_GET['event_slug']) : '';
$whatsapp = isset($_GET['whatsapp']) && is_string($_GET['whatsapp']) ? trim($_GET['whatsapp']) : '';
$testKey = isset($_GET['test']) && is_string($_GET['test']) ? trim($_GET['test']) : '';

$event = $eventSlug !== '' ? get_event($eventSlug) : null;
$presensiConfig = presensi_config(is_array($event['presensi'] ?? null) ? $event['presensi'] : []);
$testLabel = (string) ($presensiConfig['items'][$testKey]['label'] ?? strtoupper($testKey));
$eventTitle = (string) ($event['title'] ?? $eventSlug);

$submissions = $eventSlug !== '' && $whatsapp !== '' && $testKey !== ''
    ? list_test_submissions_for($eventSlug, $whatsapp, $testKey)
    : [];

http_response_code($submissions ? 200 : 404);
$name = (string) ($submissions[0]['name'] ?? '-');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Riwayat <?= e($testLabel) ?> — <?= e($name) ?></title>
  <meta name="robots" content="noindex, nofollow">
  <link rel="stylesheet" href="assets/event.css">
</head>
<body class="answer-sheet">
  <div class="answer-sheet__page">
    <header class="answer-sheet__head">
      <div class="answer-sheet__brand">
        <img src="assets/stit-icon.png" alt="">
        <div>
          <strong>STIT AL WAFI BOGOR</strong>
          <span>Riwayat <?= e($testLabel) ?></span>
        </div>
      </div>
      <div class="answer-sheet__toolbar">
        <a class="btn btn--outline" href="admin">Kembali ke Admin</a>
      </div>
    </header>

    <dl class="answer-sheet__meta">
      <div><dt>Nama</dt><dd><?= e($name) ?></dd></div>
      <div><dt>No WA</dt><dd><?= e($whatsapp) ?></dd></div>
      <div><dt>Event</dt><dd><?= e($eventTitle) ?></dd></div>
      <div><dt>Jenis</dt><dd><?= e($testLabel) ?></dd></div>
    </dl>

    <?php if (!$submissions): ?>
      <div class="answer-sheet__item">
        <div class="answer-sheet__answer answer-sheet__answer--empty"><em>Tidak ada jawaban yang tersimpan.</em></div>
      </div>
    <?php else: ?>
      <p class="answer-sheet__note">Ada <?= count($submissions) ?> kiriman. Jawaban terbaru ada di urutan pertama.</p>
      <div class="answer-sheet__list">
        <?php foreach ($submissions as $index => $submission):
          $answerCount = count(json_decode((string) $submission['answers'], true) ?: []);
        ?>
          <div class="answer-sheet__item">
            <p class="answer-sheet__question">
              <span class="answer-sheet__number"><?= $index + 1 ?></span>
              <span><?= e((string) $submission['created_at']) ?><?= $index === 0 ? ' (terbaru)' : '' ?></span>
            </p>
            <div class="answer-sheet__answer">
              <span><?= $answerCount ?> jawaban tersimpan</span>
              <a class="btn btn--outline" href="test-result?id=<?= e(rawurlencode((string) $submission['id'])) ?>">Lihat Jawaban</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</body>
</html>
