(() => {
    const params = new URLSearchParams(location.search);
    const {board, session, sessionId, writerIds = []} = JSON.parse(document.getElementById('session-board-data').textContent);
    document.getElementById('review-session-name').textContent = session;
    const canWrite = board.isPresident || writerIds.map(String).includes(String(board.currentMemberId));

    function showToast(message, isError = false) {
        let container = document.getElementById('workspace-toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'workspace-toast-container';
            container.setAttribute('role', 'status');
            container.setAttribute('aria-live', 'polite');
            document.body.append(container);
        }
        const toast = document.createElement('div');
        toast.className = 'workspace-toast' + (isError ? ' is-error' : '');
        toast.textContent = message;
        container.append(toast);
        setTimeout(() => toast.remove(), 10000);
    }

    function showConfirm(message, confirmLabel, onConfirm) {
        return new Promise(resolve => {
            const dialog = document.createElement('dialog');
            dialog.className = 'workspace-confirm-dialog';
            dialog.innerHTML = '<p>' + message + '</p>'
                + '<p class="workspace-confirm-error" role="alert" hidden></p>'
                + '<div class="workspace-confirm-actions">'
                + '<button type="button" class="board-secondary-button" data-choice="cancel">Cancel</button>'
                + '<button type="button" class="board-primary-button" data-choice="confirm">' + confirmLabel + '</button>'
                + '</div>';
            document.body.append(dialog);
            const errorText = dialog.querySelector('.workspace-confirm-error');
            const confirmButton = dialog.querySelector('[data-choice="confirm"]');
            dialog.addEventListener('click', async event => {
                const choice = event.target.closest('[data-choice]')?.dataset.choice;
                if (choice === 'cancel') {
                    dialog.close();
                    return;
                }
                if (choice !== 'confirm') return;
                confirmButton.disabled = true;
                try {
                    await onConfirm();
                    dialog.close();
                } catch (error) {
                    errorText.textContent = error.message;
                    errorText.hidden = false;
                    confirmButton.disabled = false;
                }
            });
            dialog.addEventListener('close', () => {
                dialog.remove();
                resolve();
            });
            dialog.showModal();
        });
    }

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

    const PENDING_SIGNOFF_LANE = 1;

    /** Adds the president's "Verify all" button to the Pending Signoff lane, replacing any stale one. */
    function addVerifyAllButton(lane, laneIndex) {
        lane.querySelector('.review-verify-all')?.remove();
        if (laneIndex !== PENDING_SIGNOFF_LANE || !board.isPresident) return;

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'review-verify-all board-primary-button';
        button.textContent = 'Verify all';
        button.onclick = async () => {
            try {
                const result = await api(`/api/board/boards/${board.id}/sessions/${sessionId}/signoff-all`, {method: 'POST'});
                showToast(result.verified > 0
                    ? `Verified ${result.verified} application${result.verified === 1 ? '' : 's'}.`
                    : 'No applications are ready to verify.');
                await loadQueue();
            } catch (error) {
                showToast(error.message, true);
            }
        };
        lane.querySelector('ul').before(button);
    }

    function renderQueue() {
        document.querySelectorAll('body > .reviewer-status-menu').forEach(menu => menu.remove());
        const query = search.value.trim().toLowerCase();
        lanes.forEach((lane, index) => {
            const rows = applications.filter(app => statusLane(app) === index && app.applicant_name.toLowerCase().includes(query));
            lane.querySelector('h2 span').textContent = rows.length;
            lane.querySelector('ul').innerHTML = rows.length ? rows.map(app => card(app)).join('') : '<li class="review-empty">No matching applications</li>';
            addVerifyAllButton(lane, index);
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
                    if (index === reviewerLane) {
                        menu.remove();
                        return;
                    }
                    try {
                        if (saveCurrentReview) await saveCurrentReview();
                        reviewerLane = index;
                        menu.remove();
                        renderQueue();
                    } catch (error) {
                        menu.remove();
                        showToast(error.message, true);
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
            addVerifyAllButton(lane, reviewerLane);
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
                        showToast(error.message, true);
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

    /** After an action moves an application out of the reviewer's current lane, open the next one in that lane. */
    async function openNextInLane(movedApplicationId) {
        const next = applications.find(app =>
            statusLane(app) === reviewerLane && String(app.application_id) !== String(movedApplicationId));

        if (next) {
            params.set('application', String(next.application_id));
        } else {
            params.delete('application');
        }
        history.replaceState(null, '', `?${params}`);
        renderQueue();

        if (next) {
            await loadWorkspace(next.application_id);
        } else {
            currentApplicationId = null;
            document.body.classList.remove('is-reviewer');
            document.querySelector('.reviewer').hidden = true;
        }
    }

    function addFlag(field, row, reasonSection, reasonFields, allowWrite) {
        field.flagged = field.verification === 'flagged';
        field.savedNote = field.flagged ? String(field.note || '') : '';
        row.classList.toggle('is-flagged', field.flagged);
        let mode = null; // 'flagging' while raising a flag, 'dismissing' while the president removes one
        const reason = document.createElement('div');
        const input = document.createElement('textarea');
        input.rows = 2;
        input.value = field.note || '';
        const label = document.createElement('label');
        label.textContent = 'Why was this field flagged?';
        label.append(input);
        reason.append(label);
        reason.hidden = !field.flagged;
        reasonFields.append(reason);

        const flag = document.createElement('button');
        flag.type = 'button';
        flag.className = 'reviewer-flag';
        flag.setAttribute('aria-label', 'Flag ' + field.label);
        flag.title = 'Flag ' + field.label;
        flag.setAttribute('aria-pressed', String(field.flagged));
        flag.hidden = !allowWrite;
        flag.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v5m0 3h.01"/></svg>';
        const saveFlag = async (verification, note) => {
            await api(`${queueUrl}/${field.application_id}/fields`, {
                method: 'PUT', body: JSON.stringify({field_id: Number(field.field_id), verification, note, note_visibility: 'private'})
            });
            field.savedNote = note;
            await loadQueue();
            await loadWorkspace(field.application_id);
        };
        flag.addEventListener('click', async () => {
            const wasFlagged = flag.getAttribute('aria-pressed') === 'true';
            const flagged = !wasFlagged;
            field.flagged = flagged;
            currentReviewDirty = true;
            flag.setAttribute('aria-pressed', String(flagged));
            row.classList.toggle('is-flagged', flagged);

            if (flagged) {
                mode = 'flagging';
                label.firstChild.textContent = 'Why was this field flagged?';
                reason.hidden = false;
                reasonSection.hidden = false;
                input.focus();
                return;
            }

            if (board.isPresident && wasFlagged) {
                // The president must give a reason before a flag can be dismissed.
                mode = 'dismissing';
                label.firstChild.textContent = 'Why are you removing this flag?';
                input.value = '';
                field.note = '';
                reason.hidden = false;
                reasonSection.hidden = false;
                input.focus();
                return;
            }

            mode = null;
            reason.hidden = true;
            reasonSection.hidden = !reasonFields.querySelector('div:not([hidden])');
            try {
                await saveFlag('verified', '');
            } catch (error) {
                field.flagged = true;
                flag.setAttribute('aria-pressed', 'true');
                reason.hidden = false;
                row.classList.add('is-flagged');
                reasonSection.hidden = false;
                showToast(`Cannot save "${field.label}": ${error.message}`, true);
            }
        });
        input.addEventListener('input', () => {
            field.note = input.value;
            currentReviewDirty = true;
        });
        input.addEventListener('change', async () => {
            const note = input.value.trim();
            if (!note) return;
            if (mode === 'flagging' && flag.getAttribute('aria-pressed') === 'true') {
                try {
                    await saveFlag('rejected', note);
                    mode = null;
                } catch (error) {
                    showToast(`Cannot save "${field.label}": ${error.message}`, true);
                }
            } else if (mode === 'dismissing' && flag.getAttribute('aria-pressed') === 'false') {
                try {
                    await saveFlag('verified', note);
                    mode = null;
                } catch (error) {
                    field.flagged = true;
                    flag.setAttribute('aria-pressed', 'true');
                    row.classList.add('is-flagged');
                    showToast(`Cannot save "${field.label}": ${error.message}`, true);
                }
            }
        });
        return {flag, reason};
    }

    async function renderWorkspace(workspace) {
        const application = workspace.application;
        const id = application.application_id;
        const roundLocked = Number(application.round_completed) === 1;
        const allowWrite = canWrite && !roundLocked;
        currentApplicationId = String(id);
        currentReviewDirty = false;
        document.body.classList.add('is-reviewer');
        document.querySelector('.reviewer').hidden = false;
        document.title = application.applicant_name + ' | Application Reviewer';
        const form = document.querySelector('.reviewer-form');
        form.replaceChildren();
        const heading = document.createElement('h1');
        heading.id = 'reviewer-applicant';
        heading.textContent = application.applicant_name;
        form.append(heading, Object.assign(document.createElement('p'), {textContent: applicationId(id)}));
        if (roundLocked) {
            form.append(Object.assign(document.createElement('p'), {
                className: 'reviewer-round-locked',
                textContent: 'This verification round is complete. Applications are read-only.',
            }));
        }
        const section = document.createElement('section');
        section.innerHTML = '<h2>Application fields</h2>';
        const fields = document.createElement('dl');
        const reasonSection = document.getElementById('reviewer-flag-reasons');
        const reasonFields = document.getElementById('reviewer-flag-reason-fields');
        reasonFields.replaceChildren();
        workspace.fields.forEach(field => {
            const row = document.createElement('div');
            row.className = 'reviewer-field-row';
            const label = document.createElement('dt'); label.textContent = field.label;
            const value = document.createElement('dd');
            if (!field.file_path && field.field_type !== 'document') {
                const valueText = document.createElement('span');
                valueText.textContent = field.value || 'Not supplied';
                value.append(valueText);
            }
            field.application_id = id;
            const controls = addFlag(field, row, reasonSection, reasonFields, allowWrite);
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

            let promptRow = null;
            if (field.value_prompt) {
                const isAuthoritative = field.distance_mode === 'authoritative';

                promptRow = document.createElement('div');
                promptRow.className = 'reviewer-value-prompt';

                const distanceLabel = document.createElement('label');
                distanceLabel.className = 'reviewer-distance-label';
                distanceLabel.textContent = field.value_prompt;
                const distanceInput = document.createElement('input');
                distanceInput.className = 'reviewer-distance-input';
                distanceInput.type = 'number';
                distanceInput.min = '0';
                distanceInput.step = '0.01';
                distanceInput.inputMode = 'decimal';
                distanceInput.value = field.entered_value ?? '';
                distanceInput.disabled = !allowWrite || isAuthoritative;
                distanceInput.setAttribute('aria-label', field.value_prompt);

                async function saveDistanceValue(body) {
                    await api(`${queueUrl}/${field.application_id}/fields`, {
                        method: 'PUT',
                        body: JSON.stringify({field_id: Number(field.field_id), ...body})
                    });
                }

                distanceInput.addEventListener('change', async () => {
                    const rawValue = distanceInput.value.trim();
                    if (rawValue === '') return;
                    try {
                        await saveDistanceValue({entered_value: Number(rawValue)});
                        field.entered_value = rawValue;
                    } catch (error) {
                        showToast(`Cannot save "${field.label}": ${error.message}`, true);
                    }
                });
                distanceLabel.append(distanceInput);
                promptRow.append(distanceLabel);

                if (allowWrite && window.SamsDistanceMap) {
                    const mapButton = document.createElement('button');
                    mapButton.type = 'button';
                    mapButton.className = 'reviewer-document-button';
                    mapButton.textContent = 'Use map';
                    mapButton.addEventListener('click', () => {
                        if (application.institution_lat == null || application.institution_lng == null) {
                            showToast('This institution has not pinned its own location yet.', true);
                            return;
                        }
                        window.SamsDistanceMap.openDistanceModal({
                            schoolLat: Number(application.institution_lat),
                            schoolLng: Number(application.institution_lng),
                            houseLat: application.house_lat != null ? Number(application.house_lat) : null,
                            houseLng: application.house_lng != null ? Number(application.house_lng) : null,
                            addressText: field.value || '',
                            onConfirm: async (lat, lng, km) => {
                                try {
                                    await saveDistanceValue({house_lat: lat, house_lng: lng});
                                    field.entered_value = km.toFixed(2);
                                    application.house_lat = lat;
                                    application.house_lng = lng;
                                    distanceInput.value = km.toFixed(2);
                                    showToast(`"${field.label}" set from the map: ${km.toFixed(2)} km.`);
                                } catch (error) {
                                    showToast(`Cannot save "${field.label}": ${error.message}`, true);
                                }
                            },
                        });
                    });
                    promptRow.append(mapButton);
                }
            }

            if (controls.flag) {
                value.append(controls.flag);
            }
            row.append(label, value);
            if (promptRow) {
                row.append(promptRow);
            }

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
        reasonSection.hidden = Number(application.review_completed) === 1
            || !reasonFields.querySelector('div:not([hidden])');

        const remarksList = document.getElementById('reviewer-remarks-list');
        const savedRemarks = workspace.remarks || [];
        remarksList.replaceChildren();
        if (savedRemarks.length) {
            savedRemarks.forEach(remark => {
                const item = document.createElement('div');
                item.className = 'reviewer-remark';
                const meta = document.createElement('strong');
                const author = Number(remark.created_by) === Number(board.currentMemberId)
                    ? 'You' : (remark.author_name || 'Board member');
                meta.textContent = `${author} · ${remark.created_at}`;
                const text = document.createElement('p');
                text.textContent = remark.comment;
                item.append(meta, text);
                remarksList.append(item);
            });
        }
        remarksList.hidden = savedRemarks.length === 0;

        const remarks = document.getElementById('reviewer-remarks');
        const remarksLabel = document.querySelector('label[for="reviewer-remarks"]');
        remarks.value = '';
        remarks.hidden = !allowWrite;
        remarksLabel.hidden = !allowWrite;
        remarks.onchange = async () => {
            if (!remarks.value.trim()) return;
            try {
                await api(`${queueUrl}/${id}/remarks`, {method: 'POST', body: JSON.stringify({comment: remarks.value, visibility: 'private'})});
                showToast('Remark saved.');
                await loadWorkspace(id);
            } catch (error) {
                showToast(error.message, true);
            }
        };
        saveCurrentReview = async () => {
            if (!currentReviewDirty) return;
            const flaggedFields = workspace.fields.filter(field => field.flagged);
            const missingReason = flaggedFields.find(field => !String(field.note || '').trim());
            if (missingReason) {
                throw new Error(`"${missingReason.label}" needs a reason before you can continue.`);
            }
            for (const field of flaggedFields) {
                const note = String(field.note).trim();
                if (note === field.savedNote) continue;
                await api(`${queueUrl}/${id}/fields`, {
                    method: 'PUT',
                    body: JSON.stringify({field_id: Number(field.field_id), verification: 'rejected', note, note_visibility: 'private'})
                });
                field.savedNote = note;
            }
            await loadQueue();
            currentReviewDirty = false;
        };
        document.querySelectorAll('[data-review-action]').forEach(button => {
            button.onclick = async () => {
                try {
                    if (button.dataset.reviewAction === 'Review complete') {
                        await saveCurrentReview();
                        await api(`${queueUrl}/${id}/complete`, {method: 'POST'});
                        await loadQueue();
                        showToast('Review marked complete.');
                        await openNextInLane(id);
                        return;
                    }
                    await saveCurrentReview();
                    await api(`/api/board/boards/${board.id}/sessions/${sessionId}/signoff`, {
                        method: 'POST',
                        body: JSON.stringify({
                            application_id: Number(id),
                            decision: button.dataset.reviewAction === 'Reject' ? 'rejected' : 'verified',
                            last_history_id: Number(application.last_history_id),
                        }),
                    });
                    await loadQueue();
                    showToast(button.dataset.reviewAction === 'Reject' ? 'Application rejected.' : 'Application verified.');
                    await openNextInLane(id);
                } catch (error) {
                    showToast(error.message, true);
                }
            };
        });

        const currentLane = applications.find(app => String(app.application_id) === String(id))?.lane;
        const flagCount = Number(applications.find(app => String(app.application_id) === String(id))?.flag_count || 0);
        const reviewCompleteButton = document.querySelector('[data-review-action="Review complete"]');
        const verifyButton = document.querySelector('[data-review-action="Verify"]');
        const rejectButton = document.querySelector('[data-review-action="Reject"]');
        reviewCompleteButton.hidden = !allowWrite;
        reviewCompleteButton.disabled = Number(application.review_completed) === 1;
        verifyButton.hidden = !board.isPresident || currentLane !== 'pending_verification' || roundLocked;
        rejectButton.hidden = !board.isPresident || currentLane !== 'pending_verification' || roundLocked;
        verifyButton.disabled = flagCount > 0;
        rejectButton.disabled = flagCount === 0;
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
    document.getElementById('review-end').onclick = () => showConfirm('End this session now?', 'End session', async () => {
        await api(`/api/board/boards/${board.id}/sessions/${sessionId}/end`, {method: 'POST'});
        location.href = `/board/boards/${board.id}?tab=sessions`;
    });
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
