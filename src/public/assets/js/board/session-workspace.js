(() => {
    const params = new URLSearchParams(location.search);
    const {board, session, sessionId} = JSON.parse(document.getElementById('session-board-data').textContent);
    document.getElementById('review-session-name').textContent = session;

    const api = (url, options = {}) => fetch(url, {
        credentials: 'same-origin',
        headers: {Accept: 'application/json', 'Content-Type': 'application/json'},
        ...options,
    }).then(async response => {
        const body = await response.json().catch(() => ({}));
        if (!response.ok || body.success === false) throw new Error(body.message || 'Request failed');
        return body.data;
    });

    let applications = [];
    let reviewerLane = 0;
    let reviewerLaneInitialized = false;
    let currentApplicationId = params.get('application');
    let saveCurrentReview = null;
    let currentReviewDirty = false;
    const applicationId = id => 'SAMS-' + String(id).padStart(6, '0');
    const statusLane = app => ({
        not_reviewed: 0,
        pending_verification: 1,
        verified: 2,
        rejected: 3,
    }[app.lane] ?? 0);
    const queueUrl = `/api/board/boards/${board.id}/sessions/${sessionId}/applications`;
    const search = document.getElementById('review-search');
    const lanes = document.querySelectorAll('.review-lane');

    function card(app, selected = false, sidePane = false) {
        const query = new URLSearchParams({board: board.id, session_id: sessionId, application: app.application_id});
        const flagged = Number(app.flag_count || 0) > 0;
        const flagBadge = flagged ? `<span class="review-flag-badge">Flagged · ${app.flag_count}</span>` : '';
        return `<li class="review-card"><a href="?${query}"${selected ? ' aria-current="page"' : ''}><div><h3>${app.applicant_name}</h3><p>${applicationId(app.application_id)}</p></div><div class="review-tags"><span>${app.response_count} fields</span>${flagBadge}</div></a></li>`;
    }

    function renderQueue() {
        document.querySelectorAll('body > .reviewer-status-menu').forEach(menu => menu.remove());
        const query = search.value.trim().toLowerCase();
        lanes.forEach((lane, index) => {
            const rows = applications.filter(app => statusLane(app) === index && app.applicant_name.toLowerCase().includes(query));
            lane.querySelector('h2 span').textContent = rows.length;
            lane.querySelector('ul').innerHTML = rows.length ? rows.map(app => card(app)).join('') : '<li class="review-empty">No matching applications</li>';
        });
        const reviewerQueue = document.getElementById('reviewer-queue-list');
        if (reviewerQueue) {
            const selected = applications.find(app => String(app.application_id) === params.get('application'));
            if (selected && !reviewerLaneInitialized) {
                reviewerLane = statusLane(selected);
                reviewerLaneInitialized = true;
            }
            const source = lanes[reviewerLane];
            const lane = source.cloneNode(true);
            lane.style.setProperty('--lane', ['#f9eac7', '#dceafd', '#d8efe4', '#f7d8d8'][reviewerLane]);
            lane.style.setProperty('--lane-text', ['#654812', '#234b7c', '#225b47', '#7d2424'][reviewerLane]);
            const rows = applications.filter(app => statusLane(app) === reviewerLane);
            const statusToggle = document.createElement('label');
            statusToggle.className = 'reviewer-status-toggle';
            const toggleButton = document.createElement('button');
            toggleButton.type = 'button';
            toggleButton.className = 'reviewer-status-button';
            toggleButton.setAttribute('aria-label', 'Application list');
            toggleButton.textContent = 'Lists';
            const menu = document.createElement('div');
            menu.className = 'reviewer-status-menu';
            menu.hidden = true;
            menu.style.width = '220px';
            menu.style.minWidth = '220px';
            menu.style.maxWidth = '220px';
            menu.style.whiteSpace = 'nowrap';
            statusToggle.style.overflow = 'visible';
            ['Not reviewed', 'Pending Signoff', 'Verified', 'Rejected'].forEach((label, index) => {
                const count = applications.filter(app => statusLane(app) === index).length;
                const option = document.createElement('button');
                option.type = 'button';
                option.className = 'reviewer-status-option';
                option.style.display = 'block';
                option.style.width = '100%';
                option.style.whiteSpace = 'nowrap';
                option.textContent = `${label} (${count})`;
                option.setAttribute('aria-current', String(index === reviewerLane));
                option.onclick = async () => {
                    if (index === reviewerLane) { menu.remove(); return; }
                    try {
                        if (saveCurrentReview) await saveCurrentReview();
                        reviewerLane = index;
                        menu.remove();
                        renderQueue();
                    } catch (error) {
                        menu.remove();
                        document.querySelector('.reviewer-action-status').textContent = error.message;
                    }
                };
                menu.append(option);
            });
            toggleButton.onclick = () => {
                if (!menu.isConnected) {
                    const rect = toggleButton.getBoundingClientRect();
                    menu.style.position = 'fixed';
                    menu.style.top = `${rect.bottom + 6}px`;
                    menu.style.left = `${rect.left + rect.width / 2}px`;
                    menu.style.transform = 'translateX(-50%)';
                    document.body.append(menu);
                }
                menu.hidden = !menu.hidden;
            };
            statusToggle.append(toggleButton);
            const heading = lane.querySelector('h2');
            heading.append(statusToggle);
            lane.querySelector('ul').innerHTML = rows.length
                ? rows.map(app => card(app, String(app.application_id) === params.get('application'), true)).join('')
                : '<li class="review-empty">No applications</li>';
            reviewerQueue.replaceChildren(lane);
            reviewerQueue.querySelectorAll('a[href]').forEach(link => {
                link.onclick = async event => {
                    const next = new URL(link.href).searchParams.get('application');
                    if (!next || next === currentApplicationId || !saveCurrentReview) return;
                    event.preventDefault();
                    try {
                        await saveCurrentReview();
                        window.location.href = link.href;
                    } catch (error) {
                        document.querySelector('.reviewer-action-status').textContent = error.message;
                    }
                };
            });
        }
        document.getElementById('review-results').textContent = applications.length + ' applications';
    }

    async function loadQueue() {
        applications = await api(queueUrl);
        renderQueue();
    }

    async function loadWorkspace(id) {
        const workspace = await api(`${queueUrl}/${id}`);
        renderWorkspace(workspace);
    }

    function addFlag(field, value, reasonSection, reasonFields) {
        field.flagged = ['rejected', 'fraud'].includes(field.verification);
        const reason = document.createElement('div');
        const input = document.createElement('textarea');
        input.rows = 2;
        input.value = field.note || '';
        const label = document.createElement('label');
        label.textContent = 'Why was this field flagged?';
        label.append(input);
        reason.append(label);
        reason.hidden = !['rejected', 'fraud'].includes(field.verification);
        reasonFields.append(reason);

        const flag = document.createElement('button');
        flag.type = 'button';
        flag.className = 'reviewer-flag';
        flag.setAttribute('aria-label', 'Flag ' + field.label);
        flag.title = 'Flag ' + field.label;
        flag.setAttribute('aria-pressed', String(['rejected', 'fraud'].includes(field.verification)));
        flag.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v5m0 3h.01"/></svg>';
        const saveFlag = async (verification, note) => {
            await api(`${queueUrl}/${field.application_id || new URLSearchParams(location.search).get('application')}/fields`, {
                method: 'PUT', body: JSON.stringify({field_id: Number(field.field_id), verification, note, note_visibility: 'private'})
            });
            await loadQueue();
            await loadWorkspace(new URLSearchParams(location.search).get('application'));
        };
        flag.addEventListener('click', async () => {
            const flagged = flag.getAttribute('aria-pressed') !== 'true';
            field.flagged = flagged;
            currentReviewDirty = true;
            flag.setAttribute('aria-pressed', String(flagged));
            reason.hidden = !flagged;
            reasonSection.hidden = !reasonFields.querySelector('div:not([hidden])');
            if (flagged) input.focus();
            else await saveFlag('verified', '');
        });
        input.addEventListener('input', () => {
            field.note = input.value;
            currentReviewDirty = true;
        });
        input.addEventListener('change', async () => {
            const note = input.value.trim();
            if (note && flag.getAttribute('aria-pressed') === 'true') await saveFlag('rejected', note);
        });
        return {flag, reason};
    }

    async function renderWorkspace(workspace) {
        const application = workspace.application;
        const id = application.application_id;
        currentApplicationId = String(id);
        currentReviewDirty = false;
        document.querySelector('.reviewer-action-status').textContent = '';
        document.body.classList.add('is-reviewer');
        document.querySelector('.reviewer').hidden = false;
        document.title = application.applicant_name + ' | Application Reviewer';
        const form = document.querySelector('.reviewer-form');
        form.replaceChildren();
        const heading = document.createElement('h1');
        heading.id = 'reviewer-applicant';
        heading.textContent = application.applicant_name;
        form.append(heading, Object.assign(document.createElement('p'), {textContent: applicationId(id)}));
        const section = document.createElement('section');
        section.innerHTML = '<h2>Application fields</h2>';
        const fields = document.createElement('dl');
        const reasonSection = document.getElementById('reviewer-flag-reasons');
        const reasonFields = document.getElementById('reviewer-flag-reason-fields');
        reasonFields.replaceChildren();
        workspace.fields.forEach(field => {
            const row = document.createElement('div');
            const label = document.createElement('dt'); label.textContent = field.label;
            const value = document.createElement('dd');
            if (!field.file_path && field.field_type !== 'document') {
                const valueText = document.createElement('span');
                valueText.textContent = field.value || 'Not supplied';
                value.append(valueText);
            }
            const controls = Number(field.configured) === 1
                ? addFlag({...field, application_id: id}, value, reasonSection, reasonFields)
                : {flag: null};
            if (field.field_type === 'document') {
                const documentButton = document.createElement('button');
                documentButton.type = 'button';
                documentButton.className = 'reviewer-document-button';
                const hasDocument = Boolean(field.file_path);
                const documentLabel = hasDocument
                    ? `Open ${field.label}`
                    : 'Document not available';
                documentButton.innerHTML = '<span aria-hidden="true">📄</span>';
                documentButton.append(document.createTextNode(documentLabel));
                documentButton.title = documentLabel;
                documentButton.setAttribute('aria-label', documentLabel);
                documentButton.disabled = !hasDocument;
                if (hasDocument) {
                    documentButton.onclick = () => openDocument(field.field_id, field.label);
                }
                value.append(documentButton);
            }

            if (field.label.toLowerCase().includes('residence')) {
                const distanceLabel = document.createElement('label');
                distanceLabel.className = 'reviewer-distance-label';
                distanceLabel.textContent = 'Displacement from school (km)';
                const distanceInput = document.createElement('input');
                distanceInput.className = 'reviewer-distance-input';
                distanceInput.type = 'number';
                distanceInput.min = '0';
                distanceInput.step = '0.01';
                distanceInput.inputMode = 'decimal';
                distanceInput.value = field.entered_value ?? '';
                distanceInput.setAttribute('aria-label', 'Displacement from school in kilometres');
                distanceLabel.append(distanceInput);
                value.append(distanceLabel);
            }

            if (controls.flag) {
                value.append(controls.flag);
            }
            row.append(label, value);

            const fieldHistory = document.createElement('div');
            fieldHistory.className = 'reviewer-field-history';
            (field.history || []).forEach(entry => {
                const item = document.createElement('div');
                item.className = 'reviewer-history-entry';
                const title = document.createElement('strong');
                title.textContent = entry.action === 'dismissed'
                    ? 'Flag dismissed'
                    : entry.action === 'flagged' ? 'Flag raised' : entry.action;
                const detail = document.createElement('span');
                detail.textContent = [entry.reason, entry.actor_name, entry.created_at]
                    .filter(Boolean).join(' · ');
                item.append(title, detail);
                fieldHistory.append(item);
            });
            const earlierEntries = (workspace.earlier_levels?.entries || [])
                .filter(entry => Number(entry.field_id) === Number(field.field_id));
            if (earlierEntries.length) {
                const earlier = document.createElement('div');
                earlier.className = 'reviewer-earlier-history';
                const heading = document.createElement('strong');
                heading.textContent = 'Earlier level history';
                earlier.append(heading);
                earlierEntries.forEach(entry => {
                    const item = document.createElement('div');
                    item.textContent = `${entry.evaluation_level_name}: ${entry.action}${entry.reason ? ` · ${entry.reason}` : ''}`;
                    earlier.append(item);
                });
                fieldHistory.append(earlier);
            }
            if (fieldHistory.childElementCount) {
                row.append(fieldHistory);
            }
            fields.append(row);
        });
        section.append(fields); form.append(section);

        const earlierComments = workspace.earlier_levels?.comments || [];
        if (earlierComments.length) {
            const commentsSection = document.createElement('section');
            commentsSection.className = 'reviewer-earlier-comments';
            commentsSection.innerHTML = '<h2>Earlier level comments</h2>';
            earlierComments.forEach(comment => {
                const item = document.createElement('p');
                item.textContent = `${comment.evaluation_level_name}: ${comment.comment}`;
                commentsSection.append(item);
            });
            form.append(commentsSection);
        }
        reasonSection.hidden = !reasonFields.querySelector('div:not([hidden])');

        const remarks = document.getElementById('reviewer-remarks');
        remarks.value = '';
        remarks.onchange = async () => {
            if (!remarks.value.trim()) return;
            currentReviewDirty = true;
            await api(`${queueUrl}/${id}/remarks`, {method: 'POST', body: JSON.stringify({comment: remarks.value, visibility: 'private'})});
            document.querySelector('.reviewer-action-status').textContent = 'Remark saved.';
        };
        saveCurrentReview = async () => {
            if (!currentReviewDirty) return;
            const flaggedFields = workspace.fields.filter(field => field.flagged);
            const missingReason = flaggedFields.find(field => !String(field.note || '').trim());
            if (missingReason) {
                throw new Error('Every flagged field requires a reason before saving the review.');
            }
            for (const field of workspace.fields) {
                await api(`${queueUrl}/${id}/fields`, {
                    method: 'PUT',
                    body: JSON.stringify({field_id: Number(field.field_id), verification: field.flagged ? 'rejected' : 'verified', note: field.flagged ? String(field.note).trim() : '', note_visibility: 'private'})
                });
            }
            await loadQueue();
            currentReviewDirty = false;
        };
        document.querySelectorAll('[data-review-action]').forEach(button => {
            button.onclick = async () => {
                if (button.dataset.reviewAction !== 'Signoff') {
                    await saveCurrentReview();
                    await api(`${queueUrl}/${id}/complete`, {method: 'POST'});
                    await loadWorkspace(id);
                    document.querySelector('.reviewer-action-status').textContent = 'Review saved.';
                    return;
                }
                const hasOpenFlag = workspace.fields.some(field =>
                    ['flagged', 'rejected', 'fraud'].includes(field.verification)
                );
                await api(`/api/board/boards/${board.id}/sessions/${sessionId}/signoff`, {
                    method: 'POST',
                    body: JSON.stringify({
                        application_id: Number(id),
                        decision: hasOpenFlag ? 'rejected' : 'verified',
                        last_history_id: Number(application.last_history_id),
                    }),
                });
                await loadQueue(); await loadWorkspace(id);
                document.querySelector('.reviewer-action-status').textContent = 'Signed off.';
            };
        });
    }

    function openDocument(fieldId, label) {
        const modal = document.createElement('div');
        modal.className = 'document-modal';
        const card = document.createElement('div');
        card.className = 'document-modal-card';
        card.setAttribute('role', 'dialog');
        card.setAttribute('aria-modal', 'true');
        card.setAttribute('aria-label', label);
        const closeButton = document.createElement('button');
        closeButton.type = 'button';
        closeButton.className = 'document-modal-close';
        closeButton.setAttribute('aria-label', 'Close document');
        closeButton.textContent = '×';
        const viewer = document.createElement('div');
        viewer.className = 'document-modal-viewer';
        card.append(closeButton, viewer);
        modal.append(card);
        const close = () => { modal.remove(); };
        closeButton.onclick = close;
        modal.onclick = event => { if (event.target === modal) close(); };
        document.body.append(modal);
        const frame = document.createElement('iframe');
        frame.title = label;
        frame.src = `${queueUrl}/${currentApplicationId}/documents/${fieldId}`;
        viewer.append(frame);
    }

    document.getElementById('review-end').hidden = !board.isPresident;
    document.getElementById('review-end').onclick = async () => {
        if (!window.confirm('End this session?')) return;
        try { await api(`/api/board/boards/${board.id}/sessions/${sessionId}/end`, {method: 'POST'}); location.href = `/board/boards/${board.id}?tab=sessions`; }
        catch (error) { window.alert(error.message); }
    };
    search.addEventListener('input', renderQueue);
    document.addEventListener('visibilitychange', async () => {
        if (document.visibilityState !== 'visible') return;
        await loadQueue();
        const id = new URLSearchParams(location.search).get('application');
        if (id) await loadWorkspace(id);
    });
    loadQueue().then(() => { const id = params.get('application'); if (id) return loadWorkspace(id); }).catch(error => { document.getElementById('review-results').textContent = error.message; });
    return;

})();
