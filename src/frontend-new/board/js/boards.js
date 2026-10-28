
(function () {
    'use strict';

    function byId(id) {
        return document.getElementById(id);
    }

    function setHidden(element, hidden) {
        if (element) {
            element.hidden = hidden;
        }
    }

    function setExpanded(button, expanded) {
        if (button) {
            button.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        }
    }

    function showForm(buttonId, formId, focusId) {
        var button = byId(buttonId);
        var panel = byId(formId);

        if (!button || !panel) {
            return;
        }

        button.addEventListener('click', function () {
            setHidden(panel, false);
            setExpanded(button, true);

            if (focusId) {
                var focusTarget = byId(focusId);
                if (focusTarget) {
                    focusTarget.focus();
                }
            }
        });
    }

    function hideForm(buttonId, formId, triggerId) {
        var button = byId(buttonId);
        var panel = byId(formId);

        if (!button || !panel) {
            return;
        }

        button.addEventListener('click', function () {
            setHidden(panel, true);

            var trigger = byId(triggerId);
            setExpanded(trigger, false);

            if (trigger) {
                trigger.focus();
            }
        });
    }

    /* Member search and role filter */

    var memberSearch = byId('member-search');
    var memberRole = byId('member-role-filter');
    var memberRows = Array.prototype.slice.call(
        document.querySelectorAll('[data-member-row]')
    );
    var membersEmpty = byId('members-empty');

    function filterMembers() {
        if (!memberRows.length) {
            return;
        }

        var query = memberSearch ? memberSearch.value.trim().toLowerCase() : '';
        var role = memberRole ? memberRole.value : 'All';
        var shown = 0;

        memberRows.forEach(function (row) {
            var name = row.getAttribute('data-name') || '';
            var rowRole = row.getAttribute('data-role') || '';
            var matches = (!query || name.indexOf(query) !== -1) &&
                (role === 'All' || role === rowRole);

            row.hidden = !matches;

            if (matches) {
                shown += 1;
            }
        });

        setHidden(membersEmpty, shown !== 0);
    }

    if (memberSearch) {
        memberSearch.addEventListener('input', filterMembers);
    }

    if (memberRole) {
        memberRole.addEventListener('change', filterMembers);
    }

    /* Announcement filtering */

    var sourceFilter = byId('announcement-source-filter');
    var announcementItems = Array.prototype.slice.call(
        document.querySelectorAll('[data-announcement-item]')
    );
    var announcementFilterEmpty = byId('announcement-filter-empty');
    var announcementsEmpty = byId('announcements-empty');

    function filterAnnouncements() {
        if (!announcementItems.length) {
            return;
        }

        var source = sourceFilter ? sourceFilter.value : 'All';
        var visibleCount = 0;

        announcementItems.forEach(function (item) {
            var itemSource = item.getAttribute('data-source') || '';
            var matches = source === 'All' || source === itemSource;

            item.hidden = !matches;

            if (matches) {
                visibleCount += 1;
            }
        });

        setHidden(announcementFilterEmpty, visibleCount !== 0);
        setHidden(announcementsEmpty, announcementItems.length !== 0);
    }

    if (sourceFilter) {
        sourceFilter.addEventListener('change', filterAnnouncements);
    }

    /* Read more / read less */

    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-read-more]');

        if (!button) {
            return;
        }

        var item = button.closest('.announcement-content');
        var body = item ? item.querySelector('[data-announcement-body]') : null;

        if (!body) {
            return;
        }

        var expanded = button.getAttribute('aria-expanded') === 'true';

        body.classList.toggle('is-collapsed', expanded);
        button.setAttribute('aria-expanded', expanded ? 'false' : 'true');
        button.textContent = expanded ? 'Read more' : 'Show less';
    });

    /* Announcement composer */

    var announcementForm = byId('announcement-form');
    var announcementPanel = byId('announcement-composer');
    var announcementTrigger = byId('show-announcement-form');
    var announcementTitle = byId('announcement-title');
    var announcementBody = byId('announcement-body');
    var announcementCounter = byId('announcement-character-count');

    showForm(
        'show-announcement-form',
        'announcement-composer',
        'announcement-title'
    );

    hideForm(
        'cancel-announcement',
        'announcement-composer',
        'show-announcement-form'
    );

    function updateAnnouncementCounter() {
        if (announcementBody && announcementCounter) {
            announcementCounter.textContent =
                announcementBody.value.length + ' / 600';
        }
    }

    function setFieldError(form, name, message) {
        var field = form.elements.namedItem(name);
        var error = form.querySelector('[data-error-for="' + name + '"]');

        if (error) {
            error.textContent = message || '';
        }

        if (field && typeof field.setAttribute === 'function') {
            if (message) {
                field.setAttribute('aria-invalid', 'true');
            } else {
                field.removeAttribute('aria-invalid');
            }
        }
    }

    function createElement(tag, className, text) {
        var element = document.createElement(tag);

        if (className) {
            element.className = className;
        }

        if (typeof text === 'string') {
            element.textContent = text;
        }

        return element;
    }

    function addAnnouncement(title, body) {
        var list = byId('announcement-list');

        if (!list) {
            window.location.reload();
            return;
        }

        var item = document.createElement('li');
        item.className = 'announcement-list-item';
        item.setAttribute('data-announcement-item', '');
        item.setAttribute('data-source', 'Board members');

        var article = createElement('article', 'announcement-item');
        var avatar = createElement('span', 'board-avatar announcement-avatar is-president', 'RJ');
        avatar.setAttribute('aria-hidden', 'true');

        var content = createElement('div', 'announcement-content');
        var meta = createElement('div', 'announcement-meta');

        meta.appendChild(createElement('span', 'announcement-author', 'Dr. R. Jayawardena'));
        meta.appendChild(createElement('span', 'announcement-source is-president', 'President'));
        meta.appendChild(createElement('span', '', '·'));

        var now = new Date();
        var dateText = now.toLocaleDateString('en-GB', {
            day: 'numeric',
            month: 'short',
            year: 'numeric'
        });

        var time = createElement('time', '', dateText);
        meta.appendChild(time);

        var heading = createElement('h2', '', title);
        var message = createElement('p', 'announcement-body', body);
        message.setAttribute('data-announcement-body', '');

        content.appendChild(meta);
        content.appendChild(heading);
        content.appendChild(message);
        article.appendChild(avatar);
        article.appendChild(content);
        item.appendChild(article);

        list.insertBefore(item, list.firstChild);
        announcementItems.unshift(item);

        if (sourceFilter) {
            sourceFilter.value = 'All';
        }

        filterAnnouncements();
        setHidden(announcementsEmpty, true);
    }

    if (announcementBody) {
        announcementBody.addEventListener('input', updateAnnouncementCounter);
    }

    if (announcementForm) {
        announcementForm.addEventListener('submit', function (event) {
            event.preventDefault();

            var title = announcementTitle.value.trim();
            var body = announcementBody.value.trim();

            setFieldError(announcementForm, 'title', title ? '' : 'Add a title.');
            setFieldError(announcementForm, 'body', body ? '' : 'Write a message.');

            if (!title || !body) {
                if (!title) {
                    announcementTitle.focus();
                } else {
                    announcementBody.focus();
                }
                return;
            }

            var submitButton = byId('submit-announcement');
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.textContent = 'Posting…';
            }

            window.setTimeout(function () {
                addAnnouncement(title, body);
                announcementForm.reset();
                updateAnnouncementCounter();

                setHidden(announcementPanel, true);
                setExpanded(announcementTrigger, false);

                if (submitButton) {
                    submitButton.disabled = false;
                    submitButton.textContent = 'Post announcement';
                }

                if (announcementTrigger) {
                    announcementTrigger.focus();
                }
            }, 250);
        });
    }

    /* Session scheduler */

    showForm('show-session-form', 'session-scheduler', 'session-title');

    hideForm(
        'cancel-session',
        'session-scheduler',
        'show-session-form'
    );

    var sessionForm = byId('session-scheduler-form');

    function formatSessionDate(dateValue) {
        var date = new Date(dateValue + 'T12:00:00');

        return date.toLocaleDateString('en-GB', {
            weekday: 'short',
            day: 'numeric',
            month: 'short'
        });
    }

    function formatSessionTime(timeValue) {
        var parts = timeValue.split(':');
        var hour = Number(parts[0]);
        var minute = parts[1] || '00';
        var suffix = hour >= 12 ? 'PM' : 'AM';

        return (hour % 12 || 12) + ':' + minute + ' ' + suffix;
    }

    function addSession(values) {
        var tbody = byId('sessions-table-body');

        if (!tbody) {
            return;
        }

        var row = document.createElement('tr');
        row.setAttribute('data-session-row', '');
        row.setAttribute('data-status', 'scheduled');

        var dateCell = createElement('td', 'session-date-cell');
        dateCell.appendChild(createElement('strong', '', formatSessionDate(values.date)));
        dateCell.appendChild(createElement('span', '', formatSessionTime(values.time)));

        row.appendChild(dateCell);
        row.appendChild(createElement('td', 'session-title-cell', values.title));
        row.appendChild(createElement('td', '', values.writer));
        row.appendChild(createElement('td', 'numeric-cell', '—'));

        var statusCell = document.createElement('td');
        var status = createElement('span', 'session-status-label is-scheduled');
        status.appendChild(createElement('span', 'status-dot'));
        status.appendChild(document.createTextNode('Scheduled'));
        statusCell.appendChild(status);
        row.appendChild(statusCell);
        row.appendChild(document.createElement('td'));

        var firstScheduled = tbody.querySelector('[data-status="scheduled"]');

        if (firstScheduled) {
            tbody.insertBefore(row, firstScheduled);
        } else {
            tbody.appendChild(row);
        }

        var toolbar = document.querySelector('.board-sessions-toolbar p');

        if (toolbar) {
            var total = tbody.querySelectorAll('tr').length;
            var upcoming = tbody.querySelectorAll('[data-status="scheduled"]').length;
            toolbar.textContent = total + ' total · ' + upcoming + ' upcoming';
        }
    }

    if (sessionForm) {
        sessionForm.addEventListener('submit', function (event) {
            event.preventDefault();

            var values = {
                title: sessionForm.elements.namedItem('title').value.trim(),
                date: sessionForm.elements.namedItem('date').value,
                time: sessionForm.elements.namedItem('time').value,
                writer: sessionForm.elements.namedItem('writer').value
            };

            setFieldError(sessionForm, 'title', values.title ? '' : 'Add a session name.');
            setFieldError(sessionForm, 'date', values.date ? '' : 'Pick a date.');
            setFieldError(sessionForm, 'time', values.time ? '' : 'Pick a start time.');
            setFieldError(sessionForm, 'writer', values.writer ? '' : 'Choose a writer.');

            if (!values.title || !values.date || !values.time || !values.writer) {
                var firstInvalid = sessionForm.querySelector('[aria-invalid="true"]');

                if (firstInvalid) {
                    firstInvalid.focus();
                }
                return;
            }

            var submitButton = byId('submit-session');

            if (submitButton) {
                submitButton.disabled = true;
                submitButton.textContent = 'Scheduling…';
            }

            window.setTimeout(function () {
                addSession(values);
                sessionForm.reset();

                var titleInput = byId('session-title');
                if (titleInput) {
                    titleInput.value = 'Verification batch';
                }

                setHidden(byId('session-scheduler'), true);
                setExpanded(byId('show-session-form'), false);

                if (submitButton) {
                    submitButton.disabled = false;
                    submitButton.textContent = 'Schedule session';
                }

                var trigger = byId('show-session-form');
                if (trigger) {
                    trigger.focus();
                }
            }, 250);
        });
    }

    updateAnnouncementCounter();
    filterMembers();
    filterAnnouncements();
})();
