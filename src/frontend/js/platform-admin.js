
const PA_CONTROLLER_URL = 'platform-admin-controller.php';

document.addEventListener('DOMContentLoaded', () => {
    paLoadTopbar();

    const page = document.body.dataset.paPage;

    switch (page) {
        case 'dashboard':
            paInitDashboard();
            break;
        case 'onboard-institution':
            paInitOnboardInstitution();
            break;
        case 'manage-institution':
            paInitManageInstitution();
            break;
        case 'global-rules':
            paInitGlobalRules();
            break;
        case 'deduplication':
            paInitDeduplication();
            break;
    }
});

// ============================================================
// SHARED HELPERS
// ============================================================

function paEscapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

async function paGet(action, params = {}) {
    const query = new URLSearchParams({ action, ...params });
    const response = await fetch(`${PA_CONTROLLER_URL}?${query.toString()}`, {
        credentials: 'include',
    });
    return response.json();
}

async function paPost(action, formData) {
    formData = formData || new FormData();
    formData.set('action', action);

    const response = await fetch(PA_CONTROLLER_URL, {
        method: 'POST',
        credentials: 'include',
        body: formData,
    });
    return response.json();
}

// Fills the sidebar footer + topbar user menu that every page shares.
async function paLoadTopbar() {
    try {
        const result = await paGet('whoami');
        if (!result.success) {
            return;
        }
        paRenderAdminIdentity(result.data);
    } catch (error) {
        console.error('Unable to load platform admin identity:', error);
    }
}

function paRenderAdminIdentity(admin) {
    document.querySelectorAll('.js-admin-name').forEach((el) => {
        el.textContent = admin.name;
    });
    document.querySelectorAll('.js-admin-role').forEach((el) => {
        el.textContent = admin.role_label;
    });
    document.querySelectorAll('.js-admin-avatar').forEach((el) => {
        el.textContent = admin.avatar_initials;
    });
}

function paShowAlert(container, type, message) {
    if (!container) return;
    container.innerHTML = '';
    const box = document.createElement('div');
    box.className = `form-alert ${type}`;
    box.textContent = message;
    container.appendChild(box);
    container.style.display = 'block';
}

function paClearAlert(container) {
    if (!container) return;
    container.innerHTML = '';
    container.style.display = 'none';
}

// ============================================================
// DASHBOARD
// ============================================================

function paInitDashboard() {
    const params = new URLSearchParams(window.location.search);
    const isAllView = params.get('view') === 'all';
    const query = params.get('q') || '';
    const page = params.get('page') || '1';

    paLoadDashboard(isAllView, query, page);

    const searchForm = document.getElementById('paSearchForm');
    if (searchForm) {
        searchForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const q = document.getElementById('paSearchInput').value.trim();
            const url = new URL(window.location.href);
            url.searchParams.set('view', 'all');
            if (q) {
                url.searchParams.set('q', q);
            } else {
                url.searchParams.delete('q');
            }
            url.searchParams.delete('page');
            window.location.href = url.toString();
        });
    }
}

async function paLoadDashboard(isAllView, query, page) {
    try {
        const result = await paGet('dashboard', {
            view: isAllView ? 'all' : '',
            q: query,
            page,
        });

        if (!result.success) {
            console.error(result.message);
            return;
        }

        const data = result.data;

        document.getElementById('paTotalApplicants').textContent =
            Number(data.total_applicants).toLocaleString();
        document.getElementById('paTotalInstitutions').textContent =
            Number(data.total_institutions).toLocaleString();

        const panelTitle = document.getElementById('paPanelTitle');
        if (panelTitle) {
            panelTitle.textContent = data.is_all_view ? 'All Institutions' : 'Institutions';
        }

        const searchWrap = document.getElementById('paSearchForm');
        if (searchWrap) {
            searchWrap.style.display = data.is_all_view ? 'flex' : 'none';
        }
        const searchInput = document.getElementById('paSearchInput');
        if (searchInput) {
            searchInput.value = data.search_query || '';
        }
        const clearLink = document.getElementById('paClearSearchLink');
        if (clearLink) {
            clearLink.style.display = data.search_query ? 'inline' : 'none';
        }

        paRenderInstitutionsTable(data.institutions, data.is_all_view, data.search_query);
        paRenderDashboardFooter(data);
    } catch (error) {
        console.error('Dashboard load error:', error);
    }
}

function paRenderInstitutionsTable(institutions, isAllView, searchQuery) {
    const tbody = document.getElementById('paInstitutionsBody');
    if (!tbody) return;
    tbody.innerHTML = '';

    if (!institutions || institutions.length === 0) {
        const message = (isAllView && searchQuery)
            ? `No institutions match "${paEscapeHtml(searchQuery)}".`
            : 'No institutions found.';
        tbody.innerHTML = `
            <tr>
                <td colspan="5" style="text-align:center;color:var(--text-muted);padding:28px;">${message}</td>
            </tr>
        `;
        return;
    }

    institutions.forEach((inst) => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td><b>${paEscapeHtml(inst.name)}</b></td>
            <td>${paEscapeHtml(inst.address ?? '—')}</td>
            <td>${paEscapeHtml(inst.phone ?? '—')}</td>
            <td>${paEscapeHtml(String(inst.total_seats ?? '0'))}</td>
            <td style="text-align:right;font-weight:700;color:var(--blue);">
                ${Number(inst.applicants_count).toLocaleString()}
            </td>
        `;
        tbody.appendChild(row);
    });
}

function paRenderDashboardFooter(data) {
    const footer = document.getElementById('paPanelFooter');
    if (!footer) return;
    footer.innerHTML = '';

    if (!data.is_all_view) {
        footer.innerHTML = `<a href="pa-dashboard.html?view=all" class="btn-see-all">See All</a>`;
        return;
    }

    if (data.total_pages <= 1) {
        return;
    }

    footer.className = 'panel-footer pagination';
    const qs = data.search_query ? `&q=${encodeURIComponent(data.search_query)}` : '';
    const page = Number(data.page);

    let html = '';
    if (page > 1) {
        html += `<a href="pa-dashboard.html?view=all${qs}&page=${page - 1}" class="btn-reset">Previous</a>`;
    }
    html += `<span class="page-indicator">Page ${page} of ${data.total_pages}</span>`;
    if (page < data.total_pages) {
        html += `<a href="pa-dashboard.html?view=all${qs}&page=${page + 1}" class="btn-reset">Next</a>`;
    }
    footer.innerHTML = html;
}

// ============================================================
// ONBOARD INSTITUTION
// ============================================================

function paInitOnboardInstitution() {
    const form = document.getElementById('paOnboardForm');
    const alertBox = document.getElementById('paOnboardAlert');
    const successView = document.getElementById('paOnboardSuccess');
    const formView = document.getElementById('paOnboardFormView');

    if (!form) return;

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        paClearAlert(alertBox);

        const submitButton = form.querySelector('button[type="submit"]');
        submitButton.disabled = true;

        try {
            const formData = new FormData(form);
            const result = await paPost('onboard_institution', formData);

            if (!result.success) {
                paShowAlert(alertBox, 'error', result.message || 'Something went wrong.');
                submitButton.disabled = false;
                return;
            }

            formView.style.display = 'none';
            successView.style.display = 'block';
            document.getElementById('paSuccessMessage').textContent = result.message;

            const passwordBox = document.getElementById('paGeneratedPasswordBox');
            if (result.data && result.data.generated_password) {
                document.getElementById('paGeneratedPassword').textContent = result.data.generated_password;
                passwordBox.style.display = 'block';
            } else {
                passwordBox.style.display = 'none';
            }
        } catch (error) {
            paShowAlert(alertBox, 'error', 'Could not reach the server. Please try again.');
            submitButton.disabled = false;
        }
    });

    const registerAnotherBtn = document.getElementById('paRegisterAnotherBtn');
    if (registerAnotherBtn) {
        registerAnotherBtn.addEventListener('click', () => {
            window.location.reload();
        });
    }
}

// ============================================================
// MANAGE INSTITUTIONS
// ============================================================

function paInitManageInstitution() {
    const searchForm = document.getElementById('paManageSearchForm');
    const alertBox = document.getElementById('paManageAlert');

    if (searchForm) {
        searchForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            paClearAlert(alertBox);

            const submitButton = searchForm.querySelector('button[type="submit"]');
            submitButton.disabled = true;

            try {
                const formData = new FormData(searchForm);
                const result = await paPost('manage_search', formData);

                if (!result.success) {
                    paShowAlert(alertBox, 'error', result.message || 'No match found.');
                    submitButton.disabled = false;
                    return;
                }

                paRenderManageEditForm(result.data);
                submitButton.disabled = false;
            } catch (error) {
                paShowAlert(alertBox, 'error', 'Could not reach the server. Please try again.');
                submitButton.disabled = false;
            }
        });
    }

    // Edit form is re-created dynamically after a successful search,
    // so its listeners are attached in paRenderManageEditForm().
}

function paRenderManageEditForm(record) {
    const searchView = document.getElementById('paManageSearchView');
    const editView = document.getElementById('paManageEditView');

    searchView.style.display = 'none';
    editView.style.display = 'block';

    editView.innerHTML = `
        <form method="POST" class="onboard-form" id="paManageEditForm">
            <input type="hidden" name="inst_id" value="${paEscapeHtml(record.institution_id)}">
            <input type="hidden" name="admin_id" value="${paEscapeHtml(record.admin_id)}">

            <div class="form-group">
                <label for="paInstName">Institution Name</label>
                <input type="text" id="paInstName" name="inst_name" value="${paEscapeHtml(record.inst_name)}" required>
            </div>

            <div class="form-group">
                <label for="paAdminNameEdit">Institution Admin Name</label>
                <input type="text" id="paAdminNameEdit" name="admin_name" value="${paEscapeHtml(record.admin_name)}" required>
            </div>

            <div class="form-group">
                <label for="paAdminNicEdit">Institution Admin NIC / Passport No.</label>
                <input type="text" id="paAdminNicEdit" name="admin_nic" value="${paEscapeHtml(record.admin_nic)}" required>
            </div>

            <div class="form-group">
                <label for="paAdminEmailEdit">Institution Admin Gmail</label>
                <input type="email" id="paAdminEmailEdit" name="admin_email" value="${paEscapeHtml(record.admin_email)}" required>
            </div>

            <hr style="border:none;border-top:1px solid var(--border);margin:10px 0;">

            <div class="form-group">
                <label>Institution Address</label>
                <input type="text" value="${paEscapeHtml(record.address ?? 'Not set')}" disabled>
                <div class="readonly-note">Only the institution admin can change this from their dashboard.</div>
            </div>

            <div class="form-group">
                <label>Institution Phone</label>
                <input type="text" value="${paEscapeHtml(record.phone ?? 'Not set')}" disabled>
            </div>

            <div class="form-group">
                <label>Total Seats Available</label>
                <input type="text" value="${paEscapeHtml(String(record.total_seats ?? '0'))}" disabled>
            </div>

            <div class="action-buttons">
                <button type="submit" name="pa_action" value="update" class="btn-primary">Save Changes</button>
                <button type="submit" name="pa_action" value="delete" class="btn-danger">Delete Institution</button>
                <a href="pa-manage-institution.html" class="btn-reset" style="margin-left:auto;">Cancel / Back</a>
            </div>
        </form>
    `;

    const form = document.getElementById('paManageEditForm');
    const alertBox = document.getElementById('paManageAlert');

    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const clickedAction = e.submitter ? e.submitter.value : 'update';

        if (clickedAction === 'update' && !window.confirm('Are you sure you want to save these changes?')) {
            return;
        }
        if (clickedAction === 'delete' && !window.confirm('Are you sure you want to delete this institution? This action cannot be undone.')) {
            return;
        }

        paClearAlert(alertBox);

        try {
            const formData = new FormData(form);
            const action = clickedAction === 'delete' ? 'manage_delete' : 'manage_update';
            const result = await paPost(action, formData);

            if (!result.success) {
                paShowAlert(alertBox, 'error', result.message || 'Something went wrong.');
                return;
            }

            if (action === 'manage_delete') {
                window.location.href = 'pa-manage-institution.html';
                return;
            }

            paShowAlert(alertBox, 'success', result.message);
            if (result.data && result.data.generated_password) {
                const box = document.createElement('div');
                box.className = 'temp-password-box';
                box.innerHTML = `
                    New temporary password: <b>${paEscapeHtml(result.data.generated_password)}</b>
                    <span class="temp-password-note">The email address was changed. Copy this now — it will not be shown again. Share it with the institution admin securely.</span>
                `;
                alertBox.appendChild(box);
            }

            if (result.data && result.data.record) {
                paRenderManageEditForm(result.data.record);
            }
        } catch (error) {
            paShowAlert(alertBox, 'error', 'Could not reach the server. Please try again.');
        }
    });
}

// ============================================================
// GLOBAL RULES
// ============================================================

function paInitGlobalRules() {
    const form = document.getElementById('paGlobalRulesForm');
    if (!form) return;

    const inputs = form.querySelectorAll('.quota-input');
    const totalVal = document.getElementById('paQuotaTotal');
    const submitBtn = document.getElementById('paQuotaSubmit');
    const alertBox = document.getElementById('paGlobalRulesAlert');

    function updateTotal() {
        let sum = 0;
        inputs.forEach((input) => {
            sum += parseInt(input.value, 10) || 0;
        });
        totalVal.textContent = `${sum}%`;
        if (sum === 100) {
            totalVal.className = 'quota-total-value ok';
            submitBtn.disabled = false;
        } else {
            totalVal.className = 'quota-total-value warn';
            submitBtn.disabled = true;
        }
    }

    paLoadGlobalRules(form, updateTotal);

    inputs.forEach((input) => {
        input.addEventListener('input', updateTotal);
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        paClearAlert(alertBox);
        submitBtn.disabled = true;

        try {
            const formData = new FormData(form);
            const result = await paPost('global_rules_save', formData);

            if (!result.success) {
                paShowAlert(alertBox, 'error', result.message || 'Could not save global rules.');
            } else {
                paShowAlert(alertBox, 'success', result.message);
            }
        } catch (error) {
            paShowAlert(alertBox, 'error', 'Could not reach the server. Please try again.');
        } finally {
            updateTotal();
        }
    });
}

async function paLoadGlobalRules(form, updateTotal) {
    try {
        const result = await paGet('global_rules_get');
        if (!result.success) return;

        Object.entries(result.data).forEach(([key, value]) => {
            const input = form.querySelector(`[name="${key}"]`);
            if (input) {
                input.value = value;
            }
        });

        updateTotal();
    } catch (error) {
        console.error('Unable to load global rules:', error);
    }
}

// ============================================================
// DEDUPLICATION
// ============================================================

function paInitDeduplication() {
    const button = document.getElementById('paRunDedupBtn');
    const alertBox = document.getElementById('paDedupAlert');
    if (!button) return;

    button.addEventListener('click', async () => {
        paClearAlert(alertBox);
        button.disabled = true;
        button.textContent = 'Running...';

        try {
            const result = await paPost('run_deduplication');
            paShowAlert(alertBox, result.success ? 'success' : 'error', result.message);
        } catch (error) {
            paShowAlert(alertBox, 'error', 'Could not reach the server. Please try again.');
        } finally {
            button.disabled = false;
            button.textContent = 'Run Deduplication Process';
        }
    });
}
