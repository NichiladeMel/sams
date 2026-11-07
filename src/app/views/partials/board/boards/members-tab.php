<div class="board-data-card">
    <div class="board-table-wrap">
        <table class="board-table board-members-table">
            <thead>
                <tr>
                    <th scope="col">Member</th>
                    <th scope="col">Role</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($members as $member): ?>
                    <tr>
                        <td>
                            <div class="board-member-cell">
                                <span class="board-avatar"><?= e($member['initials']) ?></span>
                                <span class="board-member-name"><?= e($member['name']) ?></span>
                            </div>
                        </td>
                        <td><?= e($member['role']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>