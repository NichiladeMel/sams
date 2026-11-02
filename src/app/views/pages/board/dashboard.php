<main class="dashboard-content">
    <div class="dashboard-primary">
        <section class="welcome-section" aria-labelledby="welcome-heading">
            <h1 id="welcome-heading">
                <span id="greeting">Good morning</span>,
                <?= e($officialUser['greetingName']) ?>
            </h1>
            <p class="welcome-meta">
                <?= e($officialUser['role']) ?>
                <span aria-hidden="true">·</span>
                <?= e($officialUser['school']) ?>
                <span aria-hidden="true">·</span>
                <?= e($officialUser['cycle']) ?>
            </p>
        </section>

        <section class="school-notice" role="status">
            <span class="notice-tag"><?= e($schoolNotice['tag']) ?></span>
            <p><?= e($schoolNotice['text']) ?></p>
            <a class="notice-link" href="/board/notifications">View</a>
        </section>

        <div class="pipeline-wrap">
            <?php require __DIR__ . '/../../partials/board/pipeline-progress.php'; ?>
        </div>
    </div>

    <div class="dashboard-secondary">
        <?php require __DIR__ . '/../../partials/board/session-panel.php'; ?>
    </div>
</main>