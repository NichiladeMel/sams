(() => {
    const params = new URLSearchParams(location.search);
    const { board, session, sessionId } = JSON.parse(
        document.getElementById('session-board-data').textContent
    );
    const search = document.getElementById('review-search');
    const lanes = document.querySelectorAll('.review-lane');
    let applications = [];

    const api = (url, options = {}) => fetch(url, {
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
        },
        ...options,
    }).then(async response => {
        const body = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(body.message || 'Request failed');
        return body.data;
    });

    const applicationCode = id => 'SAMS-' + String(id).padStart(6, '0');

    function statusLane(application) {
        if (application.signed_off) return 2;
        return Number(application.verified_field_count || 0) > 0 ? 1 : 0;
    }

    function applicationCard(application) {
        const query = new URLSearchParams({
            board: board.id,
            session,
            session_id: sessionId,
            application: application.application_id,
        });

        return '<li class="review-card"><a href="?' +
            query.toString().replaceAll('&', '&amp;') + '">' +
            '<div><h3>' + application.applicant_name + '</h3>' +
            '<p>' + applicationCode(application.application_id) + '</p></div>' +
            '<div class="review-tags"><span>' + application.response_count +
            ' fields</span></div></a></li>';
    }

    function renderQueue() {
        const query = search.value.trim().toLowerCase();
        let total = 0;

        lanes.forEach((laneElement, index) => {
            const rows = applications.filter(application =>
                statusLane(application) === index &&
                application.applicant_name.toLowerCase().includes(query)
            );
            total += rows.length;
            laneElement.querySelector('h2 span').textContent = rows.length;
            laneElement.querySelector('ul').innerHTML = rows.length
                ? rows.map(applicationCard).join('')
                : '<li class="review-empty">No matching applications</li>';
        });

        document.getElementById('review-results').textContent =
            total + ' matching applications';
    }

    async function loadQueue() {
        applications = await api(
            `/api/board/boards/${board.id}/sessions/${sessionId}/applications`
        );
        renderQueue();
    }

    async function loadWorkspace(applicationId) {
        const workspace = await api(
            `/api/board/boards/${board.id}/sessions/${sessionId}/applications/${applicationId}`
        );
        renderWorkspace(workspace);
    }

    function renderWorkspace(workspace) {
        const application = workspace.application;
        const applicationId = application.application_id;
        const reviewer = document.querySelector('.reviewer');

        document.body.classList.add('is-reviewer');
        reviewer.hidden = false;
        document.title = application.applicant_name + ' | Application Reviewer';
        document.getElementById('review-session-name').textContent = session;

        document.querySelector('.reviewer-form').innerHTML =
            '<h1 id="reviewer-applicant">' + application.applicant_name + '</h1>' +
            '<p>' + applicationCode(applicationId) + '</p>' +
            '<section><h2>Application fields</h2><dl>' +
            workspace.fields.map(field =>
                '<div><dt>' + field.label + '</dt><dd>' +
                String(field.value ?? field.file_path ?? 'Not supplied') +
                '</dd><button type="button" data-field="' + field.field_id +
                '">Verify field</button></div>'
            ).join('') + '</dl></section>';

        document.querySelectorAll('[data-field]').forEach(button => {
            button.addEventListener('click', async () => {
                const field = workspace.fields.find(item =>
                    String(item.field_id) === button.dataset.field
                );
                const verification = window.prompt(
                    'Enter verified, flagged, or pending:',
                    field.verification || 'verified'
                );
                if (!['verified', 'flagged', 'pending'].includes(verification)) return;

                await api(
                    `/api/board/boards/${board.id}/sessions/${sessionId}/applications/${applicationId}/fields`,
                    {
                        method: 'PUT',
                        body: JSON.stringify({
                            field_id: Number(field.field_id),
                            verification,
                            note: field.note || '',
                            note_visibility: 'private',
                        }),
                    }
                );
                await loadQueue();
                await loadWorkspace(applicationId);
            });
        });

        const remarks = document.getElementById('reviewer-remarks');
        remarks.value = '';
        const remarkList = document.createElement('div');
        workspace.remarks.forEach(remark => {
            const item = document.createElement('p');
            item.textContent = remark.comment + ' (' + remark.visibility + ')';
            remarkList.append(item);
        });
        remarks.before(remarkList);

        const saveRemark = document.createElement('button');
        saveRemark.type = 'button';
        saveRemark.textContent = 'Save remark';
        document.querySelector('.reviewer-remarks-actions').prepend(saveRemark);
        saveRemark.addEventListener('click', async () => {
            if (!remarks.value.trim()) return;
            await api(
                `/api/board/boards/${board.id}/applications/${applicationId}/remarks`,
                {
                    method: 'POST',
                    body: JSON.stringify({
                        comment: remarks.value,
                        visibility: 'private',
                    }),
                }
            );
            await loadWorkspace(applicationId);
        });

        document.querySelectorAll('[data-review-action]').forEach(button => {
            button.addEventListener('click', async () => {
                if (button.dataset.reviewAction === 'Signoff') {
                    await api(
                        `/api/board/boards/${board.id}/sessions/${sessionId}/signoff`,
                        {
                            method: 'POST',
                            body: JSON.stringify({ application_id: Number(applicationId) }),
                        }
                    );
                    await loadQueue();
                    await loadWorkspace(applicationId);
                }
                document.querySelector('.reviewer-action-status').textContent = 'Saved.';
            });
        });

        document.getElementById('review-leave').href = '?' + new URLSearchParams({
            board: board.id,
            session,
            session_id: sessionId,
        });
    }

    document.getElementById('review-end').hidden = !board.isPresident;
    search.addEventListener('input', renderQueue);

    loadQueue()
        .then(() => {
            if (params.get('application')) {
                return loadWorkspace(Number(params.get('application')));
            }
        })
        .catch(error => {
            document.getElementById('review-results').textContent = error.message;
        });
})();
