<div class="school-cover">
    <img src="/assets/images/public/school-cover.png" alt="">
    <div>
        <h1><?= e($school['name']) ?></h1>
        <p><?= e($school['address']) ?></p>
        <span class="school-status">Applications open</span>
    </div>
    <a class="school-button" href="/login" aria-label="Apply to School — sign in first">Apply to School</a>
</div>

<div class="school-grid">
    <section class="school-card" aria-labelledby="school-admissions">
        <h2 id="school-admissions">Admissions at a glance</h2>
        <dl class="school-facts">
            <div><dt>Application deadline</dt><dd><time datetime="2026-11-20">20 Nov 2026</time></dd></div>
            <div><dt>Admission round</dt><dd>Grade 1 · 2027</dd></div>
            <div><dt>Applications open</dt><dd><time datetime="2026-11-01">1 Nov 2026</time></dd></div>
            <div><dt>Total seats</dt><dd>120</dd></div>
            <div><dt>Application categories</dt><dd>Proximity, siblings, past pupils</dd></div>
        </dl>
    </section>
    <section class="school-card" aria-labelledby="school-contact">
        <h2 id="school-contact">School contact</h2>
        <dl class="school-contact">
            <div><dt>Address</dt><dd><?= e($school['address']) ?></dd></div>
            <div><dt>Email</dt><dd><?= e($school['email']) ?></dd></div>
            <div><dt>Phone</dt><dd><?= e($school['phone']) ?></dd></div>
        </dl>
    </section>
    <section class="school-card school-wide" aria-labelledby="school-notices">
        <h2 id="school-notices">School notices</h2>
        <article class="school-entry"><h3>Application deadline extended</h3><p>Grade 1 applications now close on 20 November 2026.</p><time datetime="2026-11-06">6 Nov 2026</time></article>
        <article class="school-entry"><h3>Visiting the admissions office</h3><p>Families can visit on weekdays between 9:00 am and noon.</p><time datetime="2026-11-03">3 Nov 2026</time></article>
    </section>
    <section class="school-card school-wide" aria-labelledby="school-lists">
        <h2 id="school-lists">Published lists</h2>
        <p><a href="/login">Sign in</a> to see the result for your application.</p>
        <?php foreach ([
            ['Shortlist', '2025-12-01', '1 Dec 2025'],
            ['Waiting list', '2025-12-15', '15 Dec 2025'],
            ['Selected list', '2025-12-15', '15 Dec 2025'],
        ] as [$title, $date, $label]): ?>
            <article class="school-entry">
                <h3><?= e($title) ?></h3>
                <p>Grade 1 · 2026 admission round</p>
                <p>Published <time datetime="<?= e($date) ?>"><?= e($label) ?></time></p>
            </article>
        <?php endforeach; ?>
    </section>
</div>