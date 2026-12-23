<main class="content">
    <div class="page-head">
        <h1><?= e($pageTitle ?? 'Dashboard') ?></h1>

        <p>
            Local intake overview for your institution's
            current admission round.
        </p>
    </div>

    <!-- Dashboard statistics -->
    <div class="ia-dash-grid">
        <div class="stat-card">
            <div class="stat-card-left">
                <span class="stat-label">
                    Current Application Process Stage
                </span>

                <span
                    class="stat-number"
                    id="iaCurrentStage"
                    style="font-size: 20px;"
                >
                    Loading…
                </span>

                <span class="stat-subtext" id="iaStageSubtext">
                    &nbsp;
                </span>
            </div>

            <div class="stat-icon-wrap blue">
                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <circle cx="12" cy="12" r="10"></circle>
                    <path d="M12 6v6l4 2"></path>
                </svg>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-card-left">
                <span class="stat-label">No. of Applicants</span>

              <span class="stat-number">
                <?= $applicationCount === null ? '—' : e(number_format($applicationCount)) ?>
                </span>   

                <span class="stat-subtext">
                    Applications for this institution
                </span>
            </div>

            <div class="stat-icon-wrap green">
                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
            </div>
        </div>
    </div>

    <!-- Sample pipeline -->
    <section class="panel" aria-labelledby="pipelineTitle">
        <div class="panel-header">
            <h2 class="panel-title" id="pipelineTitle">
                Admission Stage Pipeline
            </h2>
        </div>


        <div class="ia-pipeline-track" id="iaDashboardPipelineTrack" hidden>
            <?php foreach ($pipelineSteps as $index => [$label, $state]): ?>

                <?php if ($index > 0): ?>
                    <div
                        class="ia-pipeline-connector<?= $pipelineSteps[$index - 1][1] === 'done' ? ' done' : '' ?>"
                        aria-hidden="true"
                    ></div>
                <?php endif; ?>

                <div class="ia-pipeline-step <?= e($state) ?>">
                    <div class="ia-pipeline-dot">
                        <?= $state === 'done' ? '✓' : e($index + 1) ?>
                    </div>

                    <div class="ia-pipeline-label">
                        <?= e($label) ?>
                    </div>
                </div>

            <?php endforeach; ?>
        </div>
    </section>

    <!-- Sample recent activity -->
    <section class="panel" aria-labelledby="activityTitle">
        <div class="panel-header">
            <h2 class="panel-title" id="activityTitle">
                Recent Activity
            </h2>
        </div>


        <table class="data-table">
            <thead>
                <tr>
                    <th scope="col">Event</th>
                    <th scope="col">Detail</th>
                    <th scope="col" style="text-align: right;">When</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($recentActivities === null): ?>
                    <tr><td colspan="3">Recent activity is unavailable.</td></tr>
                <?php elseif ($recentActivities === []): ?>
                    <tr><td colspan="3">No activity for this admission round yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($recentActivities as [$event, $detail, $when]): ?>
                        <tr>
                            <td><b><?= e($event) ?></b></td>
                            <td><?= e($detail) ?></td>
                            <td style="text-align: right;"><?= e($when) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
</main>