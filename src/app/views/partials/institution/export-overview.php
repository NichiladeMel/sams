<?php
/*
  Same approach as the other migrated pages' partials: PHP renders the first
  paint (API keys, webhook config, delivery log) from the controller's mock
  arrays, and a JSON island carries the same data to export-data.js for the
  generate/delete-key and webhook-edit interactions - none of which have a
  real backend wired to this page yet. See
  InstitutionController::mis() for how this reconciles with the real
  mis-consumer/webhook-config endpoints the old page used.
*/
?>

<div class="export-with-side-pane">
    <section class="panel" aria-labelledby="keysTitle">
        <div class="panel-header">
            <h2 class="panel-title" id="keysTitle">API Keys</h2>
            <button type="button" class="btn-primary" id="generateKeyBtn">Generate New Key</button>
        </div>
        <table class="data-table">
            <thead><tr><th scope="col">Key</th><th scope="col">Created</th><th scope="col">Last Used</th><th scope="col"></th></tr></thead>
            <tbody id="keyRows">
                <?php foreach ($apiKeys as $index => $key): ?>
                    <tr>
                        <td><?= e($key['name']) ?> &mdash; <?= e($key['masked']) ?></td>
                        <td><?= e($key['created']) ?></td>
                        <td><?= e($key['lastUsed']) ?></td>
                        <td><button type="button" class="btn-danger btn-sm" data-delete-key="<?= e((string) $index) ?>">Delete</button></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section class="panel" aria-labelledby="webhookTitle">
        <div class="panel-header"><h2 class="panel-title" id="webhookTitle">Webhook Configuration</h2></div>
        <div id="webhookView">
            <div class="export-form-grid">
                <div><span class="export-stat-label">Webhook URL</span><p class="export-stat-value" id="webhookUrlView"><?= $webhook['configured'] ? e($webhook['url']) : 'Not configured' ?></p></div>
                <div><span class="export-stat-label">Status</span><p class="export-stat-value" id="webhookStatusView"><?= e($webhook['status']) ?></p></div>
            </div>
            <div class="export-form-actions">
                <button type="button" class="btn-primary" id="editWebhookBtn">Edit URL</button>
                <button type="button" class="btn-danger" id="deactivateWebhookBtn">Deactivate</button>
            </div>
        </div>
        <form id="webhookForm" style="display: none;">
            <div class="form-group">
                <label for="webhookUrlInput">Webhook URL</label>
                <input type="url" id="webhookUrlInput" placeholder="https://mis.example.edu.lk/webhooks/sams" required>
            </div>
            <div class="export-form-actions">
                <button type="submit" class="btn-primary">Save</button>
                <button type="button" class="btn-secondary" id="cancelWebhookBtn">Cancel</button>
            </div>
        </form>
    </section>

    <section class="panel" aria-labelledby="logTitle">
        <div class="panel-header"><h2 class="panel-title" id="logTitle">Delivery Log</h2></div>
        <table class="data-table">
            <thead><tr><th scope="col">Attempted</th><th scope="col">Result</th><th scope="col">Response</th></tr></thead>
            <tbody>
                <?php foreach ($deliveryLog as $entry): ?>
                    <tr>
                        <td><?= e($entry['attempted']) ?></td>
                        <td><span class="export-badge <?= $entry['result'] === 'Success' ? 'export-badge--success' : 'export-badge--danger' ?>"><?= e($entry['result']) ?></span></td>
                        <td><?= e($entry['response']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>

<aside class="export-info-pane" aria-label="Export setup guide">
    <h2>Setting Up Export</h2>
    <p class="export-info-pane-intro">How the API key and webhook work, and how to connect your MIS system.</p>

    <section class="export-info-section">
        <h3>API Key</h3>
        <p>Lets your school's MIS system authenticate itself to SAMS so it can pull enrolled-student data securely. Treat it like a password. Anyone with the key can request your export data.</p>
    </section>

    <section class="export-info-section">
        <h3>Webhook URL</h3>
        <p>An address on your school's own server. Whenever a new student is enrolled, SAMS automatically sends their data to this URL, instead of someone having to export it manually.</p>
    </section>

    <section class="export-info-section">
        <h3>Quick setup</h3>
        <ol class="export-info-steps">
            <li>Generate an API key above.</li>
            <li>Copy it into your MIS system's configuration.</li>
            <li>Set the webhook URL to an endpoint on your MIS server that can receive student data.</li>
            <li>Enroll a test student and confirm it appears in the delivery log below as a success.</li>
        </ol>
    </section>
</aside>

<script type="application/json" id="exportData">
<?= json_encode([
    'apiKeys' => $apiKeys,
    'webhook' => $webhook,
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>
</script>

<div class="export-modal-overlay" id="deleteKeyModalOverlay">
    <div class="export-modal" role="dialog" aria-modal="true" aria-labelledby="deleteKeyTitle">
        <div class="export-modal-head">
            <h2 id="deleteKeyTitle">Delete API Key Permanently</h2>
            <button type="button" class="export-modal-close" id="closeDeleteKeyModal" aria-label="Close">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"></path></svg>
            </button>
        </div>
        <div class="export-modal-body">
            <p>This cannot be undone. Confirm you want to delete this key.</p>
        </div>
        <div class="export-modal-foot">
            <button type="button" class="btn-secondary" id="cancelDeleteKey">Cancel</button>
            <button type="button" class="btn-danger" id="confirmDeleteKey">Delete Forever</button>
        </div>
    </div>
</div>
