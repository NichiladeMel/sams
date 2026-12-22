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

        const item = document.createElement('li');
        item.className = 'review-card';
        const link = document.createElement('a');
        link.href = '?' + query.toString();
        const details = document.createElement('div');
        const name = document.createElement('h3');
        name.textContent = application.applicant_name;
        const code = document.createElement('p');
        code.textContent = applicationCode(application.application_id);
        details.append(name, code);
        const tags = document.createElement('div');
        tags.className = 'review-tags';
        const responseCount = document.createElement('span');
        responseCount.textContent = application.response_count + ' fields';
        tags.append(responseCount);
        link.append(details, tags);
        item.append(link);
        return item;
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
            const list = laneElement.querySelector('ul');
            list.replaceChildren();
            if (rows.length) {
                rows.forEach(application => list.append(applicationCard(application)));
            } else {
                const empty = document.createElement('li');
                empty.className = 'review-empty';
                empty.textContent = 'No matching applications';
                list.append(empty);
            }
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

        const form = document.querySelector('.reviewer-form');
        form.replaceChildren();
        const heading = document.createElement('h1');
        heading.id = 'reviewer-applicant';
        heading.textContent = application.applicant_name;
        const code = document.createElement('p');
        code.textContent = applicationCode(applicationId);
        const section = document.createElement('section');
        const sectionHeading = document.createElement('h2');
        sectionHeading.textContent = 'Application fields';
        const fields = document.createElement('dl');

        workspace.fields.forEach(field => {
            const row = document.createElement('div');
            const label = document.createElement('dt');
            label.textContent = field.label;
            const value = document.createElement('dd');
            value.textContent = String(field.value ?? field.file_path ?? 'Not supplied');
            const verify = document.createElement('button');
            verify.type = 'button';
            verify.dataset.field = field.field_id;
            verify.textContent = 'Verify field';
            row.append(label, value, verify);
            fields.append(row);
        });

        section.append(sectionHeading, fields);
        form.append(heading, code, section);

        document.querySelectorAll('[data-field]').forEach(button => {
            button.addEventListener('click', async () => {
                const field = workspace.fields.find(item =>
                    String(item.field_id) === button.dataset.field
                );
                const verification = window.prompt(
                    'Enter pending, verified, rejected, or fraud:',
                    field.verification || 'verified'
                );
                if (!['pending', 'verified', 'rejected', 'fraud'].includes(verification)) return;

                let note = field.note || '';
                if (['rejected', 'fraud'].includes(verification)) {
                    note = window.prompt('Enter the mandatory reason:', note);
                    if (!note || !note.trim()) return;
                }

                await api(
                    `/api/board/boards/${board.id}/sessions/${sessionId}/applications/${applicationId}/fields`,
                    {
                        method: 'PUT',
                        body: JSON.stringify({
                            field_id: Number(field.field_id),
                            verification,
                            note,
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
                `/api/board/boards/${board.id}/sessions/${sessionId}/applications/${applicationId}/remarks`,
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
