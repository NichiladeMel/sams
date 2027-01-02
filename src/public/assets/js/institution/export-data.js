/**
 * Institution-admin Export Data page (formerly "MIS Integration"): generate
 * or delete an API key, and view/edit/deactivate the webhook.
 *
 * The first paint (API keys, webhook config, delivery log) is rendered
 * server-side by partials/institution/export-overview.php - this file reads
 * the same data back out of the #exportData JSON island, then takes over
 * for the interactive parts. All mock data for now; nothing here calls the
 * backend. The real endpoints (/api/mis-consumer/list, /api/mis-consumer/create,
 * /api/webhook-config/view and friends - see src/api/controllers/misConsumerController.php
 * and webhookConfigController.php) and their JS (iaInitMis() in
 * institution-admin.js) still exist and are untouched - that function
 * targets the old page's element ids, none of which exist here anymore, so
 * its render helpers already no-op via their own guard clauses. See
 * InstitutionController::mis() for the reconciliation note.
 */

const exportData = JSON.parse(document.getElementById('exportData').textContent);

function exportEl(tag, text, className) {
    const node = document.createElement(tag);
    if (text) node.textContent = text;
    if (className) node.className = className;
    return node;
}

function exportOpenOverlay(node) {
    node.classList.add('show');
}

function exportCloseOverlay(node) {
    node.classList.remove('show');
}

/* ===== API keys ===== */

function renderKeys() {
    const tbody = document.getElementById('keyRows');
    tbody.innerHTML = '';
    exportData.apiKeys.forEach((key, index) => {
        const row = exportEl('tr');
        const actionsCell = exportEl('td');
        const deleteBtn = exportEl('button', 'Delete', 'btn-danger btn-sm');
        deleteBtn.type = 'button';
        deleteBtn.addEventListener('click', () => {
            keyPendingDelete = index;
            exportOpenOverlay(deleteKeyModal);
        });
        actionsCell.append(deleteBtn);
        row.append(
            exportEl('td', key.name + ' — ' + key.masked),
            exportEl('td', key.created),
            exportEl('td', key.lastUsed),
            actionsCell
        );
        tbody.append(row);
    });
}

document.getElementById('generateKeyBtn').addEventListener('click', () => {
    exportData.apiKeys.push({
        name: 'New Key',
        masked: 'sams_live_••••••' + Math.random().toString(16).slice(2, 6),
        created: 'Today',
        lastUsed: 'Never used',
    });
    renderKeys();
});

const deleteKeyModal = document.getElementById('deleteKeyModalOverlay');
let keyPendingDelete = null;

document.getElementById('closeDeleteKeyModal').addEventListener('click', () => exportCloseOverlay(deleteKeyModal));
document.getElementById('cancelDeleteKey').addEventListener('click', () => exportCloseOverlay(deleteKeyModal));
document.getElementById('confirmDeleteKey').addEventListener('click', () => {
    if (keyPendingDelete !== null) exportData.apiKeys.splice(keyPendingDelete, 1);
    exportCloseOverlay(deleteKeyModal);
    renderKeys();
});
deleteKeyModal.addEventListener('click', (event) => {
    if (event.target === deleteKeyModal) exportCloseOverlay(deleteKeyModal);
});

// Wire up the Delete buttons PHP already rendered for the first paint (renderKeys() only runs after that, on generate/delete).
document.querySelectorAll('[data-delete-key]').forEach((btn) => {
    btn.addEventListener('click', () => {
        keyPendingDelete = Number(btn.dataset.deleteKey);
        exportOpenOverlay(deleteKeyModal);
    });
});

/* ===== Webhook ===== */

function renderWebhook() {
    document.getElementById('webhookUrlView').textContent = exportData.webhook.configured ? exportData.webhook.url : 'Not configured';
    document.getElementById('webhookStatusView').textContent = exportData.webhook.status;
}

document.getElementById('editWebhookBtn').addEventListener('click', () => {
    document.getElementById('webhookView').style.display = 'none';
    document.getElementById('webhookForm').style.display = 'block';
    document.getElementById('webhookUrlInput').value = exportData.webhook.url;
});

document.getElementById('cancelWebhookBtn').addEventListener('click', () => {
    document.getElementById('webhookForm').style.display = 'none';
    document.getElementById('webhookView').style.display = 'block';
});

document.getElementById('webhookForm').addEventListener('submit', (event) => {
    event.preventDefault();
    exportData.webhook.url = document.getElementById('webhookUrlInput').value.trim();
    exportData.webhook.configured = true;
    exportData.webhook.status = 'Active';
    renderWebhook();
    document.getElementById('webhookForm').style.display = 'none';
    document.getElementById('webhookView').style.display = 'block';
});

document.getElementById('deactivateWebhookBtn').addEventListener('click', () => {
    exportData.webhook.status = 'Inactive';
    renderWebhook();
});

/* ===== Escape handling ===== */

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && deleteKeyModal.classList.contains('show')) exportCloseOverlay(deleteKeyModal);
});
