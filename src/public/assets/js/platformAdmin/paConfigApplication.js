// The builder only edits local templates. Preview answers never enter the draft.
function paInitConfigApplication() {
    const root = paElement('paConfig');
    const general = paElement('paConfigApplicationForm');
    const panel = paElement('cfgPanel');
    const dialog = paElement('cfgDialog');
    const alert = paElement('paConfigAlert');
    const escape = paEscapeHtml;
    const key = 'sams-platform-application-draft';
    const paths = {
        eye: 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12ZM15 12a3 3 0 1 1-6 0 3 3 0 1 1 6 0Z',
        save: 'M4 3h13l4 4v14H3V3h1Zm3 0v6h9V3M7 21v-8h10v8',
        settings: 'M3 7h4m4 0h10M3 17h10m4 0h4M11 7a2 2 0 1 1-4 0 2 2 0 1 1 4 0Zm6 10a2 2 0 1 1-4 0 2 2 0 1 1 4 0Z',
        grid: 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
        form: 'M4 3h16v18H4zM8 8h8M8 12h8M8 16h4',
        file: 'M5 2h9l5 5v15H5zM14 2v6h5M9 12h6M9 16h4',
        score: 'M3 3v18h18M8 16v-4m5 4V5m5 11V9',
        check: 'M22 12A10 10 0 1 1 12 2q3 0 5 1M8 11l4 4L22 4',
        calendar: 'M3 5h18v16H3zM3 10h18M7 3v4m10-4v4',
        copy: 'M9 9h12v12H9zM15 6V3H3v12h3',
        trash: 'M3 6h18M9 6V3h6v3M6 6l1 15h10l1-15M10 10v7m4-7v7',
        edit: 'M4 16 17 3l4 4-13 13-5 1zM14 6l4 4',
        up: 'M6 15l6-6 6 6', down: 'M6 9l6 6 6-6', right: 'M9 6l6 6-6 6',
        plus: 'M12 5v14M5 12h14', close: 'M6 6l12 12M18 6 6 18',
    };
    const icon = name => `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${paths[name]}"/></svg>`;
    root.querySelectorAll('[data-icon]').forEach(span => span.innerHTML = icon(span.dataset.icon));

    const types = {text: 'Text', number: 'Number', email: 'Email', date: 'Date', select: 'Dropdown'};
    const methods = {none: 'Not scored', manual: 'Manual marks', pass: 'Pass / fail'};
    const formats = ['PDF', 'JPG', 'PNG'];
    const labels = {categories: 'category', sections: 'section', questions: 'question', documents: 'document'};
    const nextId = list => Math.max(0, ...list.map(item => item.id)) + 1;
    const find = (list, id) => list.find(item => item.id === id);
    const basicKeys = Array.from(general.elements, input => input.name);

    function starter(blank = false) {
        const template = {
            title: blank ? '' : 'Grade One Admission Application',
            description: '', max_school_preferences: '3', applications_open_date: '',
            applications_close_date: '', cutoff_dob_lower: '', cutoff_dob_upper: '',
            status: 'Draft', categories: [], sections: [], questions: [], documents: [],
        };
        if (blank) return template;
        const examples = [
            ['School proximity', 'Children living near the school.', 'Residence', 'Distance to school (km)', 'Proof of residence'],
            ['Past pupils', 'Children of former pupils.', 'Past pupil details', 'Parent’s last year at school', 'School leaving certificate'],
            ['Siblings', 'Children with a sibling currently at the school.', 'Sibling details', 'Sibling’s admission number', 'Sibling’s school certificate'],
            ['Education staff', 'Children of staff directly involved in school education.', 'Employment', 'Place of employment', 'Employment confirmation'],
            ['Transferred officers', 'Children of officers who have been transferred.', 'Transfer details', 'Transfer date', 'Transfer letter'],
            ['Returning from abroad', 'Families returning after living abroad with the child.', 'Overseas residence', 'Date of return', 'Proof of overseas residence'],
        ];
        template.sections.push({id: 1, name: 'Child and guardian details', category: 0, required: true});
        function addField(section, name, type) {
            const field = {section, name, description: '', required: true, method: 'none', marks: '', criteria: ''};
            if (type === 'document') {
                template.documents.push({...field, id: nextId(template.documents), formats: [...formats], size: 5});
            } else {
                template.questions.push({...field, id: nextId(template.questions), type, length: 150, options: []});
            }
        }
        addField(1, 'Full name of child', 'text');
        addField(1, 'Guardian’s email address', 'email');
        addField(1, 'Birth certificate', 'document');
        examples.forEach(([name, description, section, question, document], i) => {
            template.categories.push({id: i + 1, name, description, active: true});
            template.sections.push({id: i + 2, name: section, category: i + 1, required: true});
            addField(i + 2, question, ['number', 'number', 'text', 'text', 'date', 'date'][i]);
            addField(i + 2, document, 'document');
        });
        return template;
    }

    // Check stored identifiers and field settings before rendering the local library.
    function validTemplate(template) {
        if (!basicKeys.every(name => typeof template[name] === 'string')) return false;
        for (const key of Object.keys(labels)) {
            const list = template[key];
            if (!Array.isArray(list) || !list.every(item => Number.isSafeInteger(item.id) && item.id > 0
                && typeof item.name === 'string') || new Set(list.map(item => item.id)).size !== list.length) return false;
        }
        const linked = item => find(template.sections, item.section) && Object.hasOwn(methods, item.method);
        return template.sections.every(s => s.category === 0 || find(template.categories, s.category))
            && template.questions.every(q => linked(q) && Object.hasOwn(types, q.type)
                && Number.isInteger(q.length) && Array.isArray(q.options) && q.options.every(o => typeof o === 'string'))
            && template.documents.every(d => linked(d) && Number.isFinite(d.size)
                && Array.isArray(d.formats) && d.formats.every(f => formats.includes(f)));
    }

    let library = {version: 2, index: 0, templates: [starter()]};
    let tab = 'general';
    let dirty = false;
    function warn(message = '') {
        alert.textContent = message;
        alert.hidden = !message;
    }
    try {
        const saved = JSON.parse(localStorage.getItem(key) || 'null');
        if (saved?.version === 2) {
            if (!Number.isInteger(saved.index) || !saved.templates?.[saved.index]
                || !saved.templates.every(validTemplate)) throw new Error();
            library = saved;
        } else if (saved) {
            for (const name of basicKeys) {
                if (typeof saved[name] === 'string') library.templates[0][name] = saved[name];
            }
        }
    } catch {
        warn('Could not load the local draft. Saving will replace the stored templates.');
    }
    let draft = library.templates[library.index];
    const activeCategories = () => draft.categories.filter(c => c.active);
    const included = s => !s.category || find(draft.categories, s.category)?.active;
    const fields = (kind, section) => draft[kind].filter(field => field.section === section);
    const audience = section => section.category ? find(draft.categories, section.category)?.name : 'All applicants';
    const required = (section, field) => section.required && field.required;
    function changed() {
        dirty = true;
        draft.status = 'Draft';
        warn();
        paElement('cfgSaveState').textContent = 'Unsaved changes · This browser only';
        summary();
    }
    function save() {
        try {
            localStorage.setItem(key, JSON.stringify(library));
            dirty = false;
            warn();
            paElement('cfgSaveState').textContent = 'Saved in this browser. Live applications are unaffected.';
            return true;
        } catch {
            warn('Unable to save. Check browser storage and try again.');
            return false;
        }
    }

    function summary() {
        paElement('cfgTitle').textContent = draft.title.trim() || 'Untitled application';
        paElement('cfgStatus').textContent = draft.status === 'Draft' ? 'Draft' : draft.status + ' · simulation';
        const rows = [
            ['categories', 'grid', 'Active categories', activeCategories().length],
            ['builder', 'form', 'Form sections', draft.sections.length],
            ['builder', 'settings', 'Questions', draft.questions.length],
            ['documents', 'file', 'Documents', draft.documents.length],
            ['scoring', 'score', 'Scored fields', [...draft.questions, ...draft.documents].filter(f => f.method !== 'none').length],
        ];
        paElement('cfgSummary').innerHTML = rows.map(([target, glyph, name, count]) =>
            `<button data-tab="${target}">${icon(glyph)}${name}<strong>${count}</strong>${icon('right')}</button>`).join('');
        paElement('cfgSwitch').hidden = library.templates.length < 2;
        paElement('cfgTemplates').innerHTML = library.templates.map((item, index) =>
            `<option value="${index}" ${index === library.index ? 'selected' : ''}>${index + 1}. ${escape(item.title || 'Untitled')}</option>`).join('');
    }

    function loadTemplate() {
        draft = library.templates[library.index];
        for (const key of basicKeys) general.elements.namedItem(key).value = draft[key];
        showTab('general');
    }
    function showTab(name) {
        tab = name;
        root.querySelectorAll('.cfg-nav button').forEach(button => {
            if (button.dataset.tab === tab) button.setAttribute('aria-current', 'page');
            else button.removeAttribute('aria-current');
        });
        general.hidden = tab !== 'general';
        panel.hidden = !general.hidden;
        summary();
        if (!panel.hidden) panel.innerHTML = panels[tab]();
    }

    function action(command, text, glyph, style = '', extra = '') {
        return `<button type="button" class="${style}" data-action="${command}" ${extra}>${glyph ? icon(glyph) : ''}${escape(text)}</button>`;
    }
    function tools(list, item) {
        const button = (command, label, disabled) => {
            const title = escape(label + ' ' + item.name);
            return action(command, '', command, 'cfg-icon', `title="${title}" aria-label="${title}" ${disabled ? 'disabled' : ''}`);
        };
        return `<div class="cfg-line cfg-compact">
            ${button('up', 'Move up', item === list[0])}${button('down', 'Move down', item === list.at(-1))}
            ${button('edit', 'Edit')}${button('trash', 'Remove')}</div>`;
    }
    const row = (kind, item, detail, buttons, prefix = '') => `
        <div class="cfg-row" data-kind="${kind}" data-id="${item.id}">
            ${prefix}<div class="cfg-grow"><h3>${escape(item.name)}</h3><p>${escape(detail)}</p></div>${buttons}
        </div>`;
    const heading = (title, note, button = '') => `<div class="cfg-row cfg-heading">
        <div class="cfg-grow"><h2>${title}</h2><p>${note}</p></div>${button}</div>`;
    const empty = message => `<p class="cfg-empty">${message}</p>`;
    const add = (kind, section = '') => action('add', 'Add ' + labels[kind], 'plus',
        section ? 'cfg-link' : 'cfg-primary', `data-kind="${kind}" data-section="${section}"`);
    const badge = text => `<span class="cfg-tag">${escape(text)}</span>`;

    function categories() {
        return `<section class="cfg-card">${heading('Admission categories',
            'Choose the options applicants see. Assign sections in the form builder. Quotas stay in <a href="/platform/global-rules">Global Rules</a>.', add('categories'))}
            ${draft.categories.map(c => {
                const sections = draft.sections.filter(s => s.category === c.id);
                return row('categories', c, [c.description, 'Sections: ' + (sections.map(s => s.name).join(', ') || 'None')].filter(Boolean).join(' · '),
                    tools(draft.categories, c), `<label class="cfg-toggle"><input type="checkbox" data-active="${c.id}"
                    aria-label="Enable ${escape(c.name)}" ${c.active ? 'checked' : ''}></label>`);
            }).join('') || empty('Add a category to get started.')}
        </section>`;
    }

    function builder() {
        return `<section class="cfg-card">${heading('Form builder', 'Organize questions into common and category-specific sections.', add('sections'))}</section>`
            + draft.sections.map(s => {
                const list = fields('questions', s.id);
                return `<section class="cfg-card">
                    ${row('sections', s, [audience(s), s.required ? 'Required section' : 'Optional section', included(s) ? '' : 'Inactive'].filter(Boolean).join(' · '), tools(draft.sections, s), icon('form'))}
                    ${list.map(q => row('questions', q, [types[q.type], required(s, q) ? 'Required' : 'Optional',
                        q.type === 'select' ? q.options.join(', ') : ''].filter(Boolean).join(' · '), tools(list, q))).join('')}
                    <div class="cfg-line cfg-add">${add('questions', s.id)}${add('documents', s.id)}</div>
                </section>`;
            }).join('');
    }
    function documents() {
        return `<section class="cfg-card">${heading('Supporting documents', 'Set upload requirements and order within each section.',
            draft.sections.length ? add('documents') : '')}
            ${draft.sections.map(s => {
                const list = fields('documents', s.id);
                if (!list.length) return '';
                return `<h3 class="cfg-group">${escape(s.name)} · ${escape(audience(s))}</h3>`
                    + list.map(d => row('documents', d, [d.formats.join(', '), d.size + ' MB', required(s, d) ? 'Required' : 'Optional'].join(' · '),
                        tools(list, d), icon('file'))).join('');
            }).join('') || empty(draft.sections.length ? 'No documents added yet.' : 'Create a section in the form builder first.')}
        </section>`;
    }
    function scoring() {
        return `<section class="cfg-card">${heading('Field scoring', 'Define marks and instructions for reviewers. Applicants will not see them.')}
            ${draft.sections.map(s => {
                const items = ['questions', 'documents'].map(kind => fields(kind, s.id).map(f =>
                    row(kind, f, [methods[f.method], f.method !== 'none' ? f.marks + ' marks' : '', f.criteria].filter(Boolean).join(' · '),
                        action('score', 'Scoring', 'edit'), icon(kind === 'documents' ? 'file' : 'form'))).join('')).join('');
                return items ? `<h3 class="cfg-group">${escape(s.name)} · ${escape(audience(s))}</h3>${items}` : '';
            }).join('') || empty('Add questions or documents before setting up scoring.')}
        </section>`;
    }

    function checks() {
        const valid = name => general.elements.namedItem(name).validity.valid;
        return [
            [draft.title.trim() && valid('max_school_preferences'), 'Application title and school limit', 'general'],
            [draft.applications_open_date && draft.applications_open_date <= draft.applications_close_date, 'Opening and closing dates in order', 'general'],
            [draft.cutoff_dob_lower && draft.cutoff_dob_lower <= draft.cutoff_dob_upper, 'Eligible birth dates in order', 'general'],
            [activeCategories().length, 'At least one active category', 'categories'],
            [draft.sections.some(s => included(s) && (fields('questions', s.id).length || fields('documents', s.id).length)),
                'At least one visible question or document', 'builder'],
        ];
    }
    function review() {
        const results = checks();
        return `<section class="cfg-card">${heading('Review template', 'Check your configuration before simulating publication.', action('preview', 'Preview', 'eye'))}
            ${results.map(([ok, text, target]) => `<div class="cfg-row"><span class="cfg-grow">${text}</span>
                ${ok ? badge('Ready') : `<button data-tab="${target}">Complete ${icon('right')}</button>`}</div>`).join('')}
            <div class="cfg-block">
                <h2>Publication simulation</h2>
                <p>These actions only update the local template status. No application will open, close or be published in SAMS. Editing returns the template to draft.</p>
                <div class="cfg-line">
                    ${action('publish', 'Simulate publish', 'check', 'cfg-primary', draft.status === 'Published' || results.some(([ok]) => !ok) ? 'disabled' : '')}
                    ${action('close-round', 'Simulate close', '', '', draft.status !== 'Published' ? 'disabled' : '')}
                    ${action('archive', 'Simulate archive', '', '', draft.status === 'Archived' ? 'disabled' : '')}
                    ${draft.status !== 'Draft' ? action('restore', 'Return to draft') : ''}
                </div>
            </div></section>`;
    }
    const panels = {categories, builder, documents, scoring, review};

    function openDialog(title, body, submitLabel, onSubmit) {
        dialog.classList.toggle('cfg-preview', !submitLabel);
        dialog.innerHTML = `<form method="dialog" autocomplete="off">
            <header class="cfg-row"><h2 class="cfg-grow" id="cfgDialogTitle">${escape(title)}</h2>
                ${action('dismiss', '', 'close', 'cfg-icon', 'aria-label="Close"')}</header>
            <div class="cfg-dialog-body">${body}<p role="alert" hidden></p></div>
            <footer class="cfg-line">${action('dismiss', submitLabel ? 'Cancel' : 'Close preview')}
                ${submitLabel ? `<button class="cfg-primary" type="submit">${escape(submitLabel)}</button>` : ''}</footer>
        </form>`;
        const form = dialog.querySelector('form');
        form.onsubmit = event => {
            event.preventDefault();
            if (!onSubmit) return;
            const message = onSubmit(new FormData(form));
            if (!message) {
                dialog.close();
                return;
            }
            const error = dialog.querySelector('[role=alert]');
            error.textContent = message;
            error.hidden = false;
            error.scrollIntoView({block: 'nearest'});
        };
        dialog.showModal();
        return form;
    }
    dialog.addEventListener('close', () => dialog.replaceChildren());

    const input = (label, key, value, attrs = '') => `<label>${label}<input name="${key}" value="${escape(value)}" ${attrs}></label>`;
    const area = (label, key, value) => `<label>${label}<textarea name="${key}" rows="3">${escape(value)}</textarea></label>`;
    const select = (label, key, options, value) => `<label>${label}<select name="${key}">${options.map(([id, name]) =>
        `<option value="${escape(id)}" ${id === value ? 'selected' : ''}>${escape(name)}</option>`).join('')}</select></label>`;
    const check = (label, key, checked, value = 'yes') => `<label class="cfg-check">
        <input type="checkbox" name="${key}" value="${value}" ${checked ? 'checked' : ''}>${escape(label)}</label>`;

    function editor(kind, existing, section) {
        const item = existing || {id: nextId(draft[kind]), active: true, category: 0, section: section || draft.sections[0]?.id,
            required: true, type: 'text', options: [], length: 150, formats, size: 5, method: 'none', marks: '', criteria: ''};
        const isField = kind === 'questions' || kind === 'documents';
        const max = kind === 'categories' ? 100 : 150;
        let body = input(kind === 'questions' ? 'Question label' : 'Name', 'name', item.name, `required maxlength="${max}"`);
        if (kind !== 'sections') body += area(isField ? 'Instructions for applicants' : 'Description', 'description', item.description);
        if (kind === 'categories') body += check('Active category', 'active', item.active);
        if (kind === 'sections') {
            body += select('Show this section to', 'category', [[0, 'All applicants'], ...draft.categories.map(c => [c.id, c.name])], item.category)
                + check('Required section', 'required', item.required)
                + '<p>In an optional section, all questions and documents are optional.</p>';
        }
        if (isField) body += select('Form section', 'section', draft.sections.map(s => [s.id, s.name]), item.section);
        if (kind === 'questions') {
            body += select('Input type', 'type', Object.entries(types), item.type)
                + `<div data-for="text email">${input('Maximum length', 'length', item.length, 'type="number" min="1" max="500" required')}</div>
                   <div data-for="select">${area('Dropdown options (one per line)', 'options', item.options.join('\n'))}</div>`;
        }
        if (kind === 'documents') {
            body += `<fieldset><legend>Allowed file formats</legend><div class="cfg-line">
                ${formats.map(f => check(f, 'formats', item.formats.includes(f), f)).join('')}</div></fieldset>`
                + input('Maximum file size (MB)', 'size', item.size, 'type="number" min="0.1" step="0.1" required');
        }
        if (isField) body += check('Required when the section is required', 'required', item.required);

        const title = (existing ? 'Edit ' : 'Add ') + labels[kind];
        const form = openDialog(title, body, existing ? 'Save changes' : title, data => {
            const name = data.get('name').trim();
            if (!name) return 'Enter a name or label.';
            const result = {...item, name};
            if (kind !== 'categories') result.required = data.has('required');
            if (kind !== 'sections') result.description = data.get('description').trim();
            if (kind === 'categories') result.active = data.has('active');
            if (kind === 'sections') result.category = Number(data.get('category'));
            if (isField) result.section = Number(data.get('section'));
            if (kind === 'questions') {
                result.type = data.get('type');
                result.length = Number(data.get('length') || 150);
                result.options = [...new Set((data.get('options') || '').split('\n').map(s => s.trim()).filter(Boolean))];
                if (result.type === 'select' && !result.options.length) return 'Enter at least one dropdown option.';
            }
            if (kind === 'documents') {
                result.formats = data.getAll('formats');
                result.size = Number(data.get('size'));
                if (!result.formats.length) return 'Select at least one file format.';
            }
            if (existing) Object.assign(existing, result);
            else draft[kind].push(result);
            changed();
            showTab(kind === 'documents' ? 'documents' : tab);
        });
        if (kind === 'questions') {
            const updateType = () => form.querySelectorAll('[data-for]').forEach(group => {
                group.hidden = !group.dataset.for.split(' ').includes(form.elements.type.value);
                group.querySelector('input,textarea').disabled = group.hidden;
            });
            form.elements.type.onchange = updateType;
            updateType();
        }
    }

    function editScore(item) {
        const form = openDialog('Scoring · ' + item.name,
            select('Scoring method', 'method', Object.entries(methods), item.method)
            + `<div class="cfg-stack">${input('Maximum marks', 'marks', item.marks, 'type="number" min="0.01" max="999.99" step="0.01" required')}
                ${area('Scoring criteria', 'criteria', item.criteria)}</div>`, 'Save scoring', data => {
                item.method = data.get('method');
                item.marks = data.get('marks') || '';
                item.criteria = data.get('criteria')?.trim() || '';
                changed();
                showTab(tab);
            });
        const toggle = () => {
            const hidden = form.elements.namedItem('method').value === 'none';
            form.querySelector('.cfg-stack').hidden = hidden;
            form.elements.marks.disabled = form.elements.criteria.disabled = hidden;
        };
        form.elements.namedItem('method').onchange = toggle;
        toggle();
    }

    function previewField(s, f, document) {
        let control;
        if (document) {
            control = `<input type="file" accept="${f.formats.map(t => '.' + t.toLowerCase()).join(',')}" data-limit="${f.size}">
                <small>${f.formats.join(', ')} · Up to ${f.size} MB</small>`;
        } else if (f.type === 'select') {
            control = `<select><option value="">Select an answer</option>${f.options.map(o => `<option>${escape(o)}</option>`).join('')}</select>`;
        } else {
            control = `<input type="${escape(f.type)}" maxlength="${f.length}">`;
        }
        return `<label>${escape(f.name)}${required(s, f) ? ' *' : ''}
            ${f.description ? `<small>${escape(f.description)}</small>` : ''}${control}</label>`;
    }
    function preview() {
        const body = `<p>Preview only. Answers and files are never saved or submitted. * indicates a required field.</p>
            <h2>${escape(draft.title || 'Untitled application')}</h2>
            <p>${escape(draft.description)}</p>
            <div class="cfg-grid">
                <div><h3>Application window</h3><p>${escape(draft.applications_open_date || 'Unset')} – ${escape(draft.applications_close_date || 'Unset')}</p></div>
                <div><h3>Eligible birth dates</h3><p>${escape(draft.cutoff_dob_lower || 'Unset')} – ${escape(draft.cutoff_dob_upper || 'Unset')}</p></div>
            </div>
            <p>Rank up to ${escape(draft.max_school_preferences || '—')} schools in order of preference.</p>
            <fieldset><legend>Admission categories *</legend><div class="cfg-grid">
                ${activeCategories().map(c => `<div>${check(c.name, 'category', false, c.id)}<p>${escape(c.description)}</p></div>`).join('') || 'No active categories.'}
            </div></fieldset>
            ${draft.sections.filter(included).map(s => `
                <section class="cfg-stack" data-category="${s.category}" ${s.category ? 'hidden' : ''}>
                    <h3>${escape(s.name)}</h3>
                    ${fields('questions', s.id).map(q => previewField(s, q, false)).join('')}
                    ${fields('documents', s.id).map(d => previewField(s, d, true)).join('')}
                </section>`).join('')}
            ${check('I confirm the application details and uploaded documents are accurate.', 'declaration', false)}`;
        const form = openDialog('Applicant preview', body);
        form.onchange = event => {
            const control = event.target;
            if (control.name === 'category') {
                form.querySelectorAll('[data-category]').forEach(group => {
                    if (group.dataset.category === control.value) group.hidden = !control.checked;
                });
            }
            if (control.type === 'file') {
                const tooLarge = control.files[0]?.size > Number(control.dataset.limit) * 1024 * 1024;
                control.setCustomValidity(tooLarge ? 'This file exceeds the selected size limit.' : '');
                control.reportValidity();
            }
        };
    }

    function removeItem(kind, item) {
        const linked = kind === 'categories' && draft.sections.some(s => s.category === item.id)
            || kind === 'sections' && (fields('questions', item.id).length || fields('documents', item.id).length);
        if (linked) {
            openDialog('In use', kind === 'categories' ? 'Reassign or remove linked sections in the form builder first.'
                : 'Move or remove the questions and documents in this section first.', 'OK', () => {});
            return;
        }
        openDialog('Remove ' + labels[kind], `<p>Remove “${escape(item.name)}” from this template?</p>`, 'Remove', () => {
            draft[kind] = draft[kind].filter(entry => entry !== item);
            changed();
            showTab(tab);
        });
    }
    function move(kind, item, delta) {
        const all = draft[kind];
        const list = item.section ? fields(kind, item.section) : all;
        const other = list[list.indexOf(item) + delta];
        if (!other) return;
        const a = all.indexOf(item);
        const b = all.indexOf(other);
        [all[a], all[b]] = [all[b], all[a]];
        changed();
        showTab(tab);
        panel.querySelector(`[data-kind="${kind}"][data-id="${item.id}"] [data-action="edit"]`)?.focus();
    }
    function duplicate() {
        openDialog('Duplicate template', input('New application title', 'title', draft.title.slice(0, 43) + ' (copy)', 'required maxlength="50"')
            + '<p>The current template and the new draft will both be saved in this browser.</p>', 'Duplicate', data => {
            const title = data.get('title').trim();
            if (!title) return 'Enter a title.';
            library.templates.push({...structuredClone(draft), title, status: 'Draft'});
            library.index = library.templates.length - 1;
            loadTemplate();
            changed();
            save();
        });
    }
    function clear() {
        openDialog('Clear local draft', '<p>This removes the current local template and its settings from this browser. Other templates are kept.</p>', 'Clear draft', () => {
            library.templates.splice(library.index, 1);
            if (!library.templates.length) library.templates.push(starter(true));
            library.index = 0;
            loadTemplate();
            dirty = true;
            save();
        });
    }
    function validSettings() {
        const invalid = (start, end) => draft[start] && draft[end] && draft[start] > draft[end];
        let message = '';
        if (invalid('applications_open_date', 'applications_close_date')) {
            message = 'Applications must close on or after the opening date.';
        } else if (invalid('cutoff_dob_lower', 'cutoff_dob_upper')) {
            message = 'The latest birth date must be on or after the earliest birth date.';
        } else if (general.elements.max_school_preferences.value && !general.elements.max_school_preferences.validity.valid) {
            message = 'Enter a school preference limit from 1 to 20.';
        }
        if (!message) return true;
        showTab('general');
        warn(message);
        alert.scrollIntoView({block: 'nearest'});
        return false;
    }
    general.addEventListener('input', event => {
        draft[event.target.name] = event.target.value;
        changed();
    });
    general.addEventListener('submit', event => event.preventDefault());
    paElement('cfgTemplates').addEventListener('change', event => {
        const index = Number(event.target.value);
        if (dirty && (!validSettings() || !save())) {
            event.target.value = library.index;
            return;
        }
        library.index = index;
        loadTemplate();
        save();
    });
    panel.addEventListener('change', event => {
        if (event.target.dataset.active) {
            find(draft.categories, Number(event.target.dataset.active)).active = event.target.checked;
            changed();
        }
    });
    const states = {publish: 'Published', 'close-round': 'Closed', archive: 'Archived', restore: 'Draft'};
    root.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button) return;
        const {action, tab: target, section} = button.dataset;
        const {kind, id} = button.closest('[data-kind]')?.dataset || {};
        const item = id ? find(draft[kind], Number(id)) : null;
        if (target) {
            showTab(target);
            root.querySelector('[aria-current]').scrollIntoView({block: 'nearest', inline: 'nearest'});
        } else if (action in states) {
            if (!validSettings()) return;
            draft.status = states[action];
            dirty = true;
            showTab(tab);
            save();
        } else {
            switch (action) {
                case 'save': if (validSettings()) save(); break;
                case 'dismiss': dialog.close(); break;
                case 'add': editor(kind, null, Number(section)); break;
                case 'edit': editor(kind, item); break;
                case 'score': editScore(item); break;
                case 'trash': removeItem(kind, item); break;
                case 'up': move(kind, item, -1); break;
                case 'down': move(kind, item, 1); break;
                case 'preview': preview(); break;
                case 'duplicate': if (validSettings()) duplicate(); break;
                case 'clear': clear(); break;
            }
        }
    });
    window.addEventListener('beforeunload', event => {
        if (!dirty) return;
        event.preventDefault();
        event.returnValue = '';
    });
    loadTemplate();
}
