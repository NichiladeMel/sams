<div class="content">
  <div class="page-head">
    <h1>Help &amp; support</h1>
    <p>Find your way around the platform admin workspace.</p>
  </div>
  <section class="panel pa-help-panel">
    <h2 class="panel-title">Platform admin pages</h2>
    <?php foreach ($topics as [$path, $label, $description]): ?>
      <p><a href="/platform/<?= e($path) ?>"><?= e($label) ?></a> <?= e($description) ?></p>
    <?php endforeach; ?>
  </section>
</div>
