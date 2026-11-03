<?php
$isAdmin     = $announcement['source'] === 'Institution Admin';
$isPresident = $announcement['source'] === 'President';
$roleClass   = $isAdmin ? ' is-admin' : ($isPresident ? ' is-president' : '');
$isLong      = mb_strlen($announcement['body']) > 180;
?>
<li
    class="announcement-list-item"
    data-announcement-item
    data-source="<?= e($announcement['source']) ?>"
>
    <article class="announcement-item">
        <span class="board-avatar announcement-avatar<?= $roleClass ?>">
            <?= e($announcement['authorInitials']) ?>
        </span>

        <div class="announcement-content">
            <div class="announcement-meta">
                <span class="announcement-author"><?= e($announcement['author']) ?></span>
                <span class="announcement-source<?= $roleClass ?>"><?= e($announcement['source']) ?></span>
                
                <?php if (!empty($announcement['boardName'])): ?>
                    <span aria-hidden="true">·</span>
                    <span class="announcement-board"><?= e($announcement['boardName']) ?></span>
                <?php endif; ?>
                
                <span aria-hidden="true">·</span>
                <time><?= e($announcement['date']) ?></time>

                <?php if (!empty($announcement['unread'])): ?>
                    <span class="announcement-new">New</span>
                <?php endif; ?>
            </div>

            <h2><?= e($announcement['title']) ?></h2>

            <p
                class="announcement-body<?= $isLong ? ' is-collapsed' : '' ?>"
                data-announcement-body
            ><?= e($announcement['body']) ?></p>

            <?php if ($isLong): ?>
                <button
                    type="button"
                    class="announcement-read-more"
                    data-read-more
                    aria-expanded="false"
                >Read more</button>
            <?php endif; ?>
        </div>
    </article>
</li>