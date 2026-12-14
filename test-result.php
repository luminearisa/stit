<?php
declare(strict_types=1);

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

// Hanya admin yang boleh membuka lembar jawaban.
if (empty($_SESSION['admin_logged_in'])) {
    header('Location: admin');
    exit;
}

require_once __DIR__ . '/lib/data.php';
require_once __DIR__ . '/lib/ui.php';
require_once __DIR__ . '/lib/test-submissions.php';
require_once __DIR__ . '/lib/test-forms.php';

$id = isset($_GET['id']) && is_string($_GET['id']) ? $_GET['id'] : '';
$submission = $id !== '' ? find_test_submission($id) : null;

http_response_code($submission ? 200 : 404);
if (!$submission) {
    echo 'Data jawaban tidak ditemukan.';
    exit;
}

$answers = is_array($submission['answers_decoded'] ?? null) ? $submission['answers_decoded'] : [];
$testKey = (string) $submission['test_key'];
$event = get_event((string) $submission['event_slug']);
$testOverride = is_array($event['tests'][$testKey] ?? null) ? $event['tests'][$testKey] : [];
$config = test_form_config($testKey, $testOverride);
$questions = $config['questions'] ?? [];
$testLabel = strtoupper(str_replace('_', ' ', $testKey));
$eventTitle = (string) ($event['title'] ?? $submission['event_slug']);
$submittedAt = (string) $submission['created_at'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Jawaban <?= e($testLabel) ?> — <?= e((string) $submission['name']) ?></title>
  <meta name="robots" content="noindex, nofollow">
  <link rel="stylesheet" href="assets/event.css?v=<?= @filemtime(__DIR__ . '/assets/event.css') ?: time() ?>">
</head>
<body class="answer-sheet">
  <div class="answer-sheet__page">
    <header class="answer-sheet__head">
      <div class="answer-sheet__brand">
        <img src="assets/stit-icon.png" alt="">
        <div>
          <strong>STIT AL WAFI BOGOR</strong>
          <span>Lembar Jawaban <?= e($testLabel) ?></span>
        </div>
      </div>
      <div class="answer-sheet__toolbar">
        <a class="btn btn--outline" href="admin">Kembali ke Admin</a>
        <button class="btn btn--gold" type="button" onclick="window.print()">Cetak / Simpan PDF</button>
      </div>
    </header>

    <dl class="answer-sheet__meta">
      <div><dt>Nama</dt><dd><?= e((string) $submission['name']) ?></dd></div>
      <div><dt>No WA</dt><dd><?= e((string) $submission['whatsapp']) ?></dd></div>
      <div><dt>Event</dt><dd><?= e($eventTitle) ?></dd></div>
      <div><dt>Waktu Kirim</dt><dd><?= e($submittedAt) ?></dd></div>
    </dl>

    <p class="answer-sheet__note">Gunakan tombol <strong>Cetak / Simpan PDF</strong> lalu pilih <em>Save as PDF</em> untuk mengunduh lembar ini sebagai PDF.</p>

    <?php if ($questions): ?>
      <div class="answer-sheet__list">
        <?php
        $number = 0;
        $currentSection = '';
        foreach ($questions as $question):
            $number++;
            $section = (string) ($question['section'] ?? '');
            $raw = $answers[$question['id']] ?? '';
            $isEmpty = $raw === '' || $raw === [] || $raw === null;
            $answerLabel = '';
            $answerText = '';
            if (is_array($raw)) {
                $answerLabel = 'Dipilih: ' . implode(', ', array_map('strval', $raw));
                $answerText = implode('; ', array_map(
                    static fn($key): string => (string) ($question['options'][$key] ?? $key),
                    $raw
                ));
            } elseif (!$isEmpty && isset($question['options'][$raw])) {
                $answerLabel = 'Jawaban: ' . $raw;
                $answerText = (string) $question['options'][$raw];
            } elseif (!$isEmpty) {
                $answerText = (string) $raw;
            }
        ?>
          <?php if ($section !== '' && $section !== $currentSection): $currentSection = $section; ?>
            <h3 class="answer-sheet__section"><?= e($section) ?></h3>
          <?php endif; ?>
          <div class="answer-sheet__item">
            <p class="answer-sheet__question">
              <span class="answer-sheet__number"><?= str_pad((string) $number, 2, '0', STR_PAD_LEFT) ?></span>
              <span>
                <?php if (!empty($question['aspect'])): ?><span class="answer-sheet__aspect"><?= e((string) $question['aspect']) ?></span><?php endif; ?>
                <?= e((string) $question['text']) ?>
              </span>
            </p>
            <div class="answer-sheet__answer<?= $isEmpty ? ' answer-sheet__answer--empty' : '' ?>">
              <?php if ($isEmpty): ?>
                <em>Tidak dijawab</em>
              <?php else: ?>
                <?php if ($answerLabel !== ''): ?><strong><?= e($answerLabel) ?></strong><?php endif; ?>
                <span><?= e($answerText) ?></span>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="answer-sheet__list">
        <?php foreach ($answers as $key => $value): ?>
          <div class="answer-sheet__item">
            <p class="answer-sheet__question"><span class="answer-sheet__number"><?= e((string) $key) ?></span></p>
            <div class="answer-sheet__answer"><strong><?= e((string) $value) ?></strong></div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <footer class="answer-sheet__foot">
      <span><?= e(site_credit()) ?></span>
      <span>Dicetak dari panel presensi STIT Al Wafi Bogor</span>
    </footer>
  </div>
</body>
</html>
