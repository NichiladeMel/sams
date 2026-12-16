(() => {
    const params = new URLSearchParams(location.search);
    const {board, session, sessionId} = JSON.parse(document.getElementById('session-board-data').textContent);
    document.getElementById('review-session-name').textContent = session;

    const sample = [
        [['Aanya Perera',124,['Children of residents','Siblings']],['Dineth Jayasinghe',126,['Children of residents']],['Mihiri Fernando',129,['Children of past pupils']],['Rayan Silva',132,['Siblings']]],
        [['Kavindi Wickramasinghe',118,['Children of residents']],['Thevin Nadarajah',121,['Children of past pupils','Siblings']],['Amaya De Silva',123,['Siblings']]],
        [['Nethum Bandara',112,['Children of residents','Siblings']],['Sahana Rajendran',115,['Children of past pupils']]]
    ];
    const search = document.getElementById('review-search');
    const lanes = document.querySelectorAll('.review-lane');
    const requestedId = params.get('application');
    const reviewKey = 'sams-mock-review:'+JSON.stringify([board.id,session]);
    let reviews = {};
    function readReviews() {
        try { reviews = JSON.parse(localStorage.getItem(reviewKey)) || {}; } catch {}
    }
    readReviews();
    const applications = sample.flat().map(item => ({
        item, initialLane: sample.findIndex(group => group.includes(item))
    }));
    const queueItems = index => applications
        .filter(({item,initialLane}) => (reviews[item[1]]?.lane ?? initialLane) === index)
        .map(({item}) => item);
    const application = applications.find(({item}) => String(item[1]) === requestedId);
    const applicationId = id => 'SAMS-2026-'+String(id).padStart(5,'0');
    function card([name,id,categories], inReviewer = false) {
        const link = new URLSearchParams({board:board.id,session,application:id});
        const selected = inReviewer && String(id) === requestedId;
        const behavior = inReviewer ? (selected ? ' aria-current="page"' : '') : ' target="_blank" rel="noopener"';
        return '<li class="review-card"><a href="?'+link.toString().replaceAll('&','&amp;')+'"'+behavior+'><div><h3>'+name+'</h3><p>'+applicationId(id)+'</p></div>'+
            '<div class="review-tags">'+categories.map(category => '<span>'+category+'</span>').join('')+'</div></a></li>';
    }
    if (application) {
        const [name,id,categories] = application.item;
        const review = reviews[id] || {lane:application.initialLane, remarks:'', fields:{}};
        document.body.classList.add('is-reviewer');
        document.querySelector('.reviewer').hidden = false;
        document.title = name+' | Application Reviewer';
        const statusPicker = document.createElement('select');
        statusPicker.setAttribute('aria-label','Application status');
        const statusToggle = document.createElement('label');
        statusToggle.className = 'reviewer-status-toggle';
        statusToggle.append(statusPicker);
        const queueList = document.getElementById('reviewer-queue-list');
        const statusNames = Array.from(lanes, lane => lane.querySelector('h2').textContent.trim());
        statusNames.forEach((label,index) => statusPicker.add(new Option(label,index)));
        statusPicker.value = review.lane;
        function renderQueue() {
            const index = Number(statusPicker.value);
            const queue = lanes[index].cloneNode(true);
            const heading = queue.querySelector('h2');
            heading.id = 'reviewer-queue-title';
            queue.setAttribute('aria-labelledby',heading.id);
            queue.style.setProperty('--lane',['#f9eac7','#dceafd','#d8efe4'][index]);
            queue.style.setProperty('--lane-text',['#654812','#234b7c','#225b47'][index]);
            const items = queueItems(index);
            heading.querySelector('span').textContent = items.length;
            heading.append(statusToggle);
            queue.querySelector('ul').innerHTML = items.length ? items.map(item => card(item,true)).join('') : '<li class="review-empty">No applications</li>';
            queueList.replaceChildren(queue);
            queueList.scrollTop = 0;
        }
        statusPicker.addEventListener('change',() => {
            renderQueue();
            statusPicker.focus();
        });
        renderQueue();
        const remarks = document.getElementById('reviewer-remarks');
        const actionStatus = document.querySelector('.reviewer-action-status');
        remarks.value = review.remarks;
        const actionButtons = document.querySelectorAll('[data-review-action]');
        const edit = document.createElement('button');
        edit.type = 'button';
        edit.className = 'board-primary-button';
        edit.textContent = 'Edit review';
        document.querySelector('.reviewer-remarks-actions').append(edit);
        function saveReview() {
            readReviews();
            reviews[id] = review;
            try { localStorage.setItem(reviewKey,JSON.stringify(reviews)); } catch {}
        }
        function updateControls() {
            const verified = review.lane === 2;
            remarks.readOnly = verified;
            edit.hidden = !verified;
            actionButtons.forEach(button => { button.hidden = verified; });
            document.querySelectorAll('.reviewer-flag').forEach(flag => { flag.hidden = verified; });
            document.querySelectorAll('#reviewer-flag-reason-fields textarea').forEach(input => { input.readOnly = verified; });
        }
        function moveReview(lane,message) {
            review.lane = lane;
            saveReview();
            statusPicker.value = lane;
            renderQueue();
            updateControls();
            actionStatus.textContent = message;
        }
        edit.addEventListener('click', () => {
            moveReview(0,'Application moved to Not reviewed.');
            remarks.focus();
        });
        actionButtons.forEach(button => {
            button.addEventListener('click', async () => {
                const signoff = button.dataset.reviewAction === 'Signoff';
                if (signoff) {
                    const response = await fetch(`/api/board/boards/${encodeURIComponent(board.id)}/sessions/${encodeURIComponent(sessionId)}/signoff`, {
                        method: 'POST', credentials: 'same-origin',
                        headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                        body: JSON.stringify({application_id: Number(id)})
                    });
                    if (!response.ok) {
                        document.querySelector('.reviewer-action-status').textContent = 'President sign-off could not be saved.';
                        return;
                    }
                }
                moveReview(signoff ? 2 : 1,signoff ? 'Application moved to Verified.' : 'Application moved to Pending Signoff.');
                if (signoff) edit.focus();
            });
        });
        remarks.addEventListener('input', () => {
            review.remarks = remarks.value;
            saveReview();
        });
        const back = '?'+new URLSearchParams({board:board.id,session});
        document.getElementById('review-leave').href = back;
        const end = document.getElementById('review-end');
        end.hidden = !board.isPresident;
        end.addEventListener('click', async () => {
            if (!window.confirm('End this session?')) return;
            readReviews();
            const pendingSignoffs = applications.filter(({item, initialLane}) =>
                (reviews[item[1]]?.lane ?? initialLane) === 1
            ).length;
            if (pendingSignoffs > 0) {
                window.alert(`${pendingSignoffs} application(s) still require president sign-off.`);
                return;
            }
            const response = await fetch(`/api/board/boards/${encodeURIComponent(board.id)}/sessions/${encodeURIComponent(sessionId)}/end`, {
                method: 'POST', credentials: 'same-origin', headers: {'Accept': 'application/json'}
            });
            const body = await response.json().catch(() => ({}));
            if (!response.ok || body.success === false) {
                window.alert(body.message || 'The session cannot be ended yet.');
                return;
            }
            location.href = '/board/boards/'+encodeURIComponent(board.id)+'?tab=sessions';
        });
        document.querySelector('.reviewer-form').innerHTML =
            '<p>Grade 1 admission · '+board.institution+'</p><h1 id="reviewer-applicant">'+name+'</h1><p>'+applicationId(id)+'</p>'+
            '<section><h2>Applicant details</h2><dl><div><dt>Child’s full name</dt><dd>'+name+'</dd></div><div><dt>Date of birth</dt><dd>18 May 2020</dd></div><div><dt>Grade applied for</dt><dd>Grade 1</dd></div><div><dt>Admission year</dt><dd>2026</dd></div></dl></section>'+
            '<section><h2>Parent or guardian details</h2><dl><div><dt>Name</dt><dd>K. '+name.split(' ').at(-1)+'</dd></div><div><dt>Relationship</dt><dd>Parent</dd></div><div><dt>Residential address</dt><dd>24 Lake Road, Colombo</dd></div></dl></section>'+
            '<section><h2>Admission categories</h2><div class="review-tags">'+categories.map(category => '<span>'+category+'</span>').join(' ')+'</div></section>';
        const reasonSection = document.getElementById('reviewer-flag-reasons');
        const reasonFields = document.getElementById('reviewer-flag-reason-fields');
        document.querySelectorAll('.reviewer-form dd').forEach((value,index) => {
            const fieldName = value.previousElementSibling.textContent;
            const field = review.fields[index] || {flagged:false,reason:''};
            const reason = document.createElement('div');
            const reasonInput = document.createElement('textarea');
            reasonInput.id = 'reviewer-flag-reason-'+index;
            reasonInput.rows = 2;
            reasonInput.value = field.reason;
            reasonInput.addEventListener('input', () => {
                field.reason = reasonInput.value;
                saveReview();
            });
            const reasonLabel = document.createElement('label');
            reasonLabel.htmlFor = reasonInput.id;
            reasonLabel.textContent = 'Why was '+fieldName.toLowerCase()+' flagged?';
            reason.append(reasonLabel,reasonInput);
            reason.hidden = !field.flagged;
            reasonFields.append(reason);
            const flag = document.createElement('button');
            flag.type = 'button';
            flag.className = 'reviewer-flag';
            const label = 'Flag '+value.previousElementSibling.textContent+' as potentially false or fraudulent';
            flag.setAttribute('aria-label',label);
            flag.title = label;
            flag.setAttribute('aria-pressed',String(field.flagged));
            flag.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v5m0 3h.01"/></svg>';
            flag.addEventListener('click', () => {
                field.flagged = !field.flagged;
                review.fields[index] = field;
                flag.setAttribute('aria-pressed',String(field.flagged));
                reason.hidden = !field.flagged;
                reasonSection.hidden = !reasonFields.querySelector('div:not([hidden])');
                saveReview();
            });
            value.append(flag);
        });
        reasonSection.hidden = !reasonFields.querySelector('div:not([hidden])');
        updateControls();
        return;
    }
    function render() {
        const query = search.value.trim().toLowerCase();
        let count = 0;
        lanes.forEach((lane, index) => {
            const items = queueItems(index);
            lane.querySelector('h2 span').textContent = items.length;
            const matches = items.filter(([name]) => name.toLowerCase().includes(query));
            count += matches.length;
            const list = lane.querySelector('ul');
            list.innerHTML = matches.length ? matches.map(item => card(item)).join('') : '<li class="review-empty">No matching applications</li>';
        });
        document.getElementById('review-results').textContent = count+' matching applications';
    }
    search.addEventListener('input', render);
    window.addEventListener('focus', () => { readReviews(); render(); });
    window.addEventListener('storage', event => {
        if (event.key === reviewKey) { readReviews(); render(); }
    });
    render();
})();
