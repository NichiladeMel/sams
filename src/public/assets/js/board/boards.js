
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

    var announcementBody = byId('announcement-body');
    var announcementCounter = byId('announcement-character-count');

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

    if (announcementBody) {
        announcementBody.addEventListener('input', updateAnnouncementCounter);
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

    function addSession(values, sessionId) {
        var tbody = byId('sessions-table-body');

        if (!tbody) {
            return;
        }

        var row = document.createElement('tr');
        row.setAttribute('data-session-row', '');
        row.setAttribute('data-session-id', String(sessionId));
        row.setAttribute('data-board-id', String(tbody.dataset.boardId));
        row.setAttribute('data-status', 'scheduled');
        row.dataset.date = values.date;
        row.dataset.time = values.time;
        row.appendChild(createElement('td', 'board-session-enter-cell'));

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

        var firstScheduled = tbody.querySelector('[data-status="scheduled"]');

        if (firstScheduled) {
            tbody.insertBefore(row, firstScheduled);
        } else {
            tbody.appendChild(row);
        }
    }

    if (sessionForm) {
        sessionForm.addEventListener('submit', function (event) {
            event.preventDefault();

            var values = {
                title: sessionForm.elements.namedItem('title').value.trim(),
                date: sessionForm.elements.namedItem('date').value,
                time: sessionForm.elements.namedItem('time').value,
                writerId: sessionForm.elements.namedItem('writer').value,
                writer: sessionForm.elements.namedItem('writer').selectedOptions[0]?.dataset.name || ''
            };

            setFieldError(sessionForm, 'title', values.title ? '' : 'Add a session name.');
            setFieldError(sessionForm, 'date', values.date ? '' : 'Pick a date.');
            setFieldError(sessionForm, 'time', values.time ? '' : 'Pick a start time.');
            setFieldError(sessionForm, 'writer', values.writerId ? '' : 'Choose a writer.');

            if (!values.title || !values.date || !values.time || !values.writerId) {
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

            var boardId = byId('sessions-table-body')?.dataset.boardId;
            var evaluationLevelId = byId('sessions-table-body')?.dataset.evaluationLevelId || 1;

            fetch('/api/board/boards/' + encodeURIComponent(boardId) + '/sessions', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                body: JSON.stringify({
                    title: values.title,
                    scheduled_for: values.date + ' ' + values.time + ':00',
                    evaluation_level_id: Number(evaluationLevelId),
                    writer_id: Number(values.writerId)
                })
            }).then(function (response) {
                return response.json().then(function (body) {
                    if (!response.ok || body.success === false) {
                        throw new Error(body.message || 'Could not schedule the session.');
                    }
                    return body;
                });
            }).then(function (body) {
                addSession(values, body.data.session_id);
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
            }).catch(function (error) {
                window.alert(error.message);
                if (submitButton) {
                    submitButton.disabled = false;
                    submitButton.textContent = 'Schedule session';
                }
            });
        });
    }

    updateAnnouncementCounter();
    filterMembers();
    filterAnnouncements();
})();

document.addEventListener('DOMContentLoaded', () => {
    const button = document.getElementById('complete-verification-round');
    if (!button) return;
    const feedback = document.getElementById('verification-round-feedback');
    const boardId = document.getElementById('sessions-table-body')?.dataset.boardId;
    button.addEventListener('click', () => {
        if (!window.confirm('Confirm that verification is complete? This locks flags, comments and values for this board and level.')) return;
        button.disabled = true;

        fetch('/api/board/boards/' + encodeURIComponent(boardId) + '/complete-round', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
        }).then(response => response.json().then(body => {
            if (!response.ok || body.success === false) {
                throw new Error(body.message || 'The verification round could not be completed.');
            }
            return body;
        })).then(body => {
            button.textContent = 'Verification round complete';
            feedback.hidden = false;
            feedback.textContent = body.message;
        }).catch(error => {
            button.disabled = false;
            feedback.hidden = false;
            feedback.textContent = error.message;
        });
    });
});
