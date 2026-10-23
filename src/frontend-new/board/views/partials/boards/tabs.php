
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

        $tabUrl = '/official/boards/' . rawurlencode($board['id'])
            . '?tab=' . rawurlencode($tabId);
        $selected = $tab === $tabId;
        ?>
        <a
            class="board-tab<?= $selected ? ' is-selected' : '' ?>"
            href="<?= boardEscape($tabUrl) ?>"
            id="<?= boardEscape($board['id']) ?>-tab-<?= boardEscape($tabId) ?>"
            role="tab"
            aria-selected="<?= $selected ? 'true' : 'false' ?>"
            aria-controls="<?= boardEscape($board['id']) ?>-panel-<?= boardEscape($tabId) ?>"
            <?= $selected ? 'aria-current="page"' : '' ?>
        >
            <?= boardEscape($label) ?>
            <?php if ($count > 0): ?>
                <span class="board-tab-count"><?= $count ?></span>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
</nav>
