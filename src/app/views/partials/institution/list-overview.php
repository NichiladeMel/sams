<?php
/*
  Same approach as the other migrated pages' partials: PHP renders the first
  paint (Generated Lists table + List by Category) from the controller's mock
  arrays, and a JSON island carries the same data to list-generation.js for
  the view-list/view-category popups and the "Generate List" form - none of
  which have a real backend yet. See
  InstitutionController::listGeneration() for how this reconciles with the
  already-working draft/ranking endpoints the old page used.
*/
?>

<section class="panel" aria-labelledby="generatedTitle">
    <div class="panel-header">
        <h2 class="panel-title" id="generatedTitle">Generated Lists</h2>
    </div>
    <table class="data-table">
        <thead><tr><th scope="col">List Name</th><th scope="col">Generated Date</th><th scope="col">Evaluation Round</th></tr></thead>
        <tbody>
            <?php if (!$generatedLists): ?>
                <tr><td colspan="3" class="list-empty-note">No lists have been generated for this round yet.</td></tr>
            <?php else: ?>
                <?php foreach ($generatedLists as $index => $list): ?>
                    <tr class="list-clickable-row" data-list-index="<?= e((string) $index) ?>">
                        <td><button type="button" class="list-entry-link" data-list-btn="<?= e((string) $index) ?>"><?= e($list['name']) ?></button></td>
                        <td><?= e($list['generatedDate']) ?></td>
                        <td><?= e($list['round']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</section>

<section class="panel" aria-labelledby="categoriesTitle">
    <div class="panel-header">
        <h2 class="panel-title" id="categoriesTitle">List by Category</h2>
    </div>
    <div>
        <?php foreach ($listCategories as $index => $category): ?>
            <article class="list-category-entry list-clickable-row" data-category-index="<?= e((string) $index) ?>">
                <button type="button" class="list-entry-link" data-category-btn="<?= e((string) $index) ?>"><?= e($category['name']) ?></button>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<script type="application/json" id="listGenerationData">
<?= json_encode([
    'generatedLists' => $generatedLists,
    'listCategories' => $listCategories,
    'applicantPool' => $listApplicantPool,
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>
</script>

<div class="list-modal-overlay" id="listViewModalOverlay">
    <div class="list-modal doc-modal" role="dialog" aria-modal="true" aria-labelledby="listViewTitle">
        <div class="list-modal-head">
            <h2 id="listViewTitle">List</h2>
            <button type="button" class="list-modal-close" id="closeListView" aria-label="Close">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"></path></svg>
            </button>
        </div>
        <div class="list-modal-body">
            <table class="data-table">
                <thead id="listViewHead"></thead>
                <tbody id="listViewRows"></tbody>
            </table>
        </div>
    </div>
</div>

<div class="list-modal-overlay" id="categoryViewModalOverlay">
    <div class="list-modal doc-modal" role="dialog" aria-modal="true" aria-labelledby="categoryViewTitle">
        <div class="list-modal-head">
            <h2 id="categoryViewTitle">Category</h2>
            <button type="button" class="list-modal-close" id="closeCategoryView" aria-label="Close">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"></path></svg>
            </button>
        </div>
        <div class="list-modal-body">
            <table class="data-table">
                <thead><tr><th scope="col">Applicant</th><th scope="col">Score</th></tr></thead>
                <tbody id="categoryViewRows"></tbody>
            </table>
        </div>
    </div>
</div>

<div class="list-modal-overlay" id="generateModalOverlay">
    <div class="list-modal" role="dialog" aria-modal="true" aria-labelledby="generateModalTitle">
        <form id="generateForm">
            <div class="list-modal-head">
                <h2 id="generateModalTitle">Generate List</h2>
                <button type="button" class="list-modal-close" id="closeGenerateModal" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"></path></svg>
                </button>
            </div>
            <div class="list-modal-body">
                <div class="form-group">
                    <label for="generateName">List name</label>
                    <input type="text" id="generateName" required placeholder="e.g. Second Waiting List">
                </div>
                <div class="form-group">
                    <label for="generateRound">Evaluation round</label>
                    <input type="text" id="generateRound" required placeholder="e.g. Grade 1 · 2027 admission round">
                </div>
                <p class="readonly-note" style="margin: -4px 0 12px;">Choose what shows when this list is opened. You can set this differently for every list.</p>
                <label class="list-checkbox-row">
                    <input type="checkbox" id="generateShowScore">
                    <span>Show each applicant's score</span>
                </label>
                <label class="list-checkbox-row">
                    <input type="checkbox" id="generateShowCategory">
                    <span>Show which category each applicant got in under</span>
                </label>
            </div>
            <div class="list-modal-foot">
                <button type="button" class="btn-secondary" id="cancelGenerate">Cancel</button>
                <button type="submit" class="btn-primary">Generate</button>
            </div>
        </form>
    </div>
</div>
