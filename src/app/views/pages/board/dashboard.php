<main class="dashboard-content">
    <div class="dashboard-primary">
        <section class="welcome-section" aria-labelledby="welcome-heading">
            <h1 id="welcome-heading">
                <span id="greeting">Good morning</span>,
                <?= e($officialUser['greetingName']) ?>
            </h1>
        </section>

        <div class="pipeline-wrap">
            <?php require __DIR__ . '/../../partials/board/pipeline-progress.php'; ?>
        </div>
    </div>

    <div class="dashboard-secondary">
        <?php require __DIR__ . '/../../partials/board/session-panel.php'; ?>
    </div>
</main>