<main class="simple">
  <h1><?= e($heading) ?></h1>
  <?php if (!empty($sections)): ?>
  <?php foreach ($sections as [$title, $text]): ?>
  <h2><?= e($title) ?></h2>
  <?= paragraphs($text) ?>
  <?php endforeach; ?>
  <?php else: ?>
  <p><?= e($body) ?></p>
  <?php endif; ?>
</main>
