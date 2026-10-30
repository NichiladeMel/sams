
<?php
$tabs = [
    'announcements' => 'Announcements',
    'sessions' => 'Sessions',
    'members' => 'Members',
];
?>
<nav class="board-tabs" role="tablist" aria-label="Board sections">
    <?php foreach ($tabs as $tabId => $label): ?>
        <?php
        $count = match ($tabId) {
            'announcements' => $unreadAnnouncements,
            'members' => count($board['members']),
            default => 0,
        };

        $tabUrl = '/board/boards/' . rawurlencode($board['id'])
            . '?tab=' . rawurlencode($tabId);
        $selected = $tab === $tabId;
        ?>
        <a
            class="board-tab<?= $selected ? ' is-selected' : '' ?>"
            href="<?= e($tabUrl) ?>"
            id="<?= e($board['id']) ?>-tab-<?= e($tabId) ?>"
            role="tab"
            aria-selected="<?= $selected ? 'true' : 'false' ?>"
            aria-controls="<?= e($board['id']) ?>-panel-<?= e($tabId) ?>"
            <?= $selected ? 'aria-current="page"' : '' ?>
        >
            <?= e($label) ?>
            <?php if ($count > 0): ?>
                <span class="board-tab-count"><?= $count ?></span>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
</nav>
