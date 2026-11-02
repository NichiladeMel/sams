
<?php
$members = $board['members'];

usort($members, static function (array $a, array $b): int {
    if ($a['role'] === $b['role']) {
        return 0;
    }

    return $a['role'] === 'President' ? -1 : 1;
});
?>
<div class="board-data-card">
    <div class="board-toolbar">
        <label class="board-filter-control">
            <span>Role</span>
            <select id="member-role-filter" aria-label="Filter members by role">
                <option value="All">All</option>
                <option value="President">President</option>
                <option value="Member">Member</option>
            </select>
        </label>

        <label class="board-search-control">
            <span class="visually-hidden">Search members</span>
            <input
                type="search"
                id="member-search"
                placeholder="Search members"
                autocomplete="off"
            >
        </label>
    </div>

    <div class="board-table-wrap">
        <table class="board-table">
            <thead>
                <tr>
                    <th scope="col">Member</th>
                    <th scope="col">Role</th>
                </tr>
            </thead>
            <tbody id="members-table-body">
                <?php foreach ($members as $member): ?>
                    <?php $isPresident = $member['role'] === 'President'; ?>
                    <tr
                        data-member-row
                        data-name="<?= boardEscape(strtolower($member['name'])) ?>"
                        data-role="<?= boardEscape($member['role']) ?>"
                    >
                        <td>
                            <div class="board-member-cell">
                                <span class="board-avatar<?= $isPresident ? ' is-president' : '' ?>">
                                    <?= boardEscape($member['initials']) ?>
                                </span>
                                <span class="board-member-name">
                                    <?= boardEscape($member['name']) ?>
                                </span>
                            </div>
                        </td>
                        <td>
                            <span class="board-role-badge<?= $isPresident ? ' is-president' : '' ?>">
                                <?= boardEscape($member['role']) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <p class="board-empty-message" id="members-empty" hidden>
            No members match your search.
        </p>
    </div>
</div>
