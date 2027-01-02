<?php
/*
  Same approach as pipeline-progress.php / profile-overview.php: PHP renders
  the first paint (boards table + alphabetical member list) from the
  controller's mock arrays, and a JSON island carries the same data to
  board-member-management.js for the interactive parts (search, the member
  and board detail drawers, add/assign/remove) - none of which have a real
  backend yet. See InstitutionController::boardMemberManagement() for how
  this reconciles with the already-working /api/institution/board-members
  endpoints the old table used.
*/

$sortedMembers = $boardMembers;
usort($sortedMembers, static fn(array $a, array $b): int => strcmp($a['name'], $b['name']));

function roster_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $initials = array_map(static fn(string $part): string => mb_substr($part, 0, 1), array_slice($parts, 0, 2));
    return mb_strtoupper(implode('', $initials));
}
?>

<div class="roster-layout">
    <section class="panel" aria-label="Boards overview">
        <div class="panel-header">
            <h2 class="panel-title">Boards</h2>
        </div>
            <table class="data-table">
                <thead>
                    <tr><th scope="col">Board</th><th scope="col">Members</th><th scope="col">President</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($allBoards as $boardName): ?>
                        <?php
                        $assigned = array_values(array_filter($boardMembers, static function (array $member) use ($boardName): bool {
                            foreach ($member['boards'] as $assignment) {
                                if ($assignment['name'] === $boardName) {
                                    return true;
                                }
                            }
                            return false;
                        }));
                        $president = null;
                        foreach ($assigned as $member) {
                            foreach ($member['boards'] as $assignment) {
                                if ($assignment['name'] === $boardName && $assignment['role'] === 'President') {
                                    $president = $member;
                                    break 2;
                                }
                            }
                        }
                        ?>
                        <tr class="roster-clickable-row" data-board="<?= e($boardName) ?>">
                            <td><button type="button" class="roster-member-link" data-board-btn="<?= e($boardName) ?>"><?= e($boardName) ?></button></td>
                            <td><?= e((string) count($assigned)) ?></td>
                            <td><?= $president ? e($president['name']) : '&mdash;' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
    </section>
</div>

<aside class="roster-side-pane" aria-label="Board member list">
    <div class="roster-side-head">
        <input type="search" id="rosterSearch" class="roster-search" aria-label="Search members by name" placeholder="Search by name">
        <span id="rosterCount" class="roster-count" aria-live="polite"><?= e((string) count($sortedMembers)) ?> <?= count($sortedMembers) === 1 ? 'member' : 'members' ?></span>
    </div>
    <ul class="roster-list" id="rosterList">
        <?php foreach ($sortedMembers as $member): ?>
            <li class="roster-list-row" data-member="<?= e($member['name']) ?>">
                <button type="button" class="roster-member-link" data-member-btn="<?= e($member['name']) ?>">
                    <span class="roster-avatar roster-avatar--md"><?= e(roster_initials($member['name'])) ?></span>
                    <span><?= e($member['name']) ?></span>
                </button>
                <span class="roster-count">&rsaquo;</span>
            </li>
        <?php endforeach; ?>
    </ul>
    <div class="roster-side-foot">
        <button type="button" class="btn-primary" id="addMemberBtn" style="width: 100%;">+ Add Member</button>
    </div>
</aside>

<script type="application/json" id="rosterData">
<?= json_encode([
    'members' => $boardMembers,
    'boards' => $allBoards,
    'roles' => $boardRoles,
    'boardStages' => $boardStages,
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>
</script>

<div class="roster-modal-overlay" id="rosterModalBackdrop"></div>

<aside class="roster-drawer" id="memberDrawer" role="dialog" aria-modal="true" aria-labelledby="memberDrawerTitle">
    <div class="roster-drawer-head">
        <div>
            <h2 id="memberDrawerTitle">Member details</h2>
            <p class="roster-drawer-subtext">Board roster</p>
        </div>
        <button type="button" class="roster-drawer-close" id="closeMemberDrawer" aria-label="Close member details">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"></path></svg>
        </button>
    </div>

    <div class="roster-member-summary">
        <span id="memberDrawerAvatar"></span>
        <h2 id="memberDrawerName" style="font-size: 20px; margin: 0;"></h2>
    </div>

    <dl class="roster-facts-grid">
        <div><dt>Email</dt><dd id="memberDrawerEmail"></dd></div>
        <div><dt>Date added</dt><dd id="memberDrawerAdded"></dd></div>
        <div><dt>Last active</dt><dd id="memberDrawerActive"></dd></div>
    </dl>

    <section class="roster-drawer-section" aria-labelledby="assignmentsTitle">
        <h3 id="assignmentsTitle">Board assignments</h3>
        <div id="memberAssignments"></div>
        <div class="roster-drawer-actions">
            <button type="button" class="roster-action-btn roster-action-btn--primary" id="assignBoardBtn">+ Add to Board</button>
        </div>
    </section>

    <section class="roster-drawer-section" aria-labelledby="accessTitle">
        <h3 id="accessTitle">Roster access</h3>
        <p class="roster-drawer-subtext">Removing this profile also removes its board assignments.</p>
        <div class="roster-drawer-actions">
            <button type="button" class="roster-action-btn roster-action-btn--danger" id="removeMemberBtn">Remove profile</button>
        </div>
    </section>
</aside>

<aside class="roster-drawer" id="boardDrawer" role="dialog" aria-modal="true" aria-labelledby="boardDrawerTitle">
    <div class="roster-drawer-head">
        <div>
            <h2 id="boardDrawerTitle">Board details</h2>
            <p class="roster-drawer-subtext">Board Manager</p>
        </div>
        <button type="button" class="roster-drawer-close" id="closeBoardDrawer" aria-label="Close board details">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"></path></svg>
        </button>
    </div>

    <section class="roster-drawer-section" aria-labelledby="boardMembersTitle" style="margin-top: 0; padding-top: 0; border-top: 0;">
        <h3 id="boardMembersTitle">Members allocated</h3>
        <div id="boardDrawerMembers"></div>
    </section>

    <section class="roster-drawer-section" aria-labelledby="boardStagesTitle">
        <h3 id="boardStagesTitle">Evaluation levels</h3>
        <p class="roster-drawer-subtext">Admission pipeline stages this board evaluates applicants at.</p>
        <div id="boardDrawerStages" style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px;"></div>
    </section>
</aside>

<div class="roster-modal-overlay" id="editorModalOverlay">
    <div class="roster-modal" role="dialog" aria-modal="true" aria-labelledby="editorModalTitle">
        <form id="editorForm">
            <div class="roster-modal-head">
                <h2 id="editorModalTitle">Edit</h2>
            </div>
            <div class="roster-modal-body" id="editorModalFields"></div>
            <div class="roster-modal-foot">
                <button type="button" class="btn-secondary" id="cancelEditor">Cancel</button>
                <button type="submit" class="btn-primary" id="saveEditor">Save</button>
            </div>
        </form>
    </div>
</div>
