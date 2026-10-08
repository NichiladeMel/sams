/**
 * SAMS Shared JavaScript Core
 *
 * Centralizes project URLs, backend endpoints, JSON requests,
 * and small shared helpers.
 */

(function () {
    'use strict';

    const configuredBaseUrl =
        document.documentElement.dataset.baseUrl || '';

    const baseUrl = configuredBaseUrl === '/'
        ? ''
        : configuredBaseUrl.replace(/\/+$/, '');

    function url(path = '') {
        if (/^https?:\/\//i.test(path)) {
            return path;
        }

        if (path === '') {
            return baseUrl || '/';
        }

        const normalizedPath = path.startsWith('/')
            ? path
            : `/${path}`;

        return `${baseUrl}${normalizedPath}`;
    }

    const routes = {
        dashboard: () => url('/Dashboard/'),
        applications: () => url('/Applications/'),
        children: () => url('/children/'),
        appeals: () => url('/appeals/'),
        notifications: () => url('/notifications/'),
        profile: () => url('/profile/'),

        createApplication: (childId = null) => {
            const target = url('/create-application/');

            return childId
                ? `${target}?child_id=${encodeURIComponent(childId)}`
                : target;
        },

        applicationView: (applicationId) => {
            return `${url('/Applications/view-application/')}?application_id=${encodeURIComponent(applicationId)}`;
        },

        documentView: (applicationId, fieldId) => {
            return `${url('/Applications/view-application/view-document.php')}?application_id=${encodeURIComponent(applicationId)}&field_id=${encodeURIComponent(fieldId)}`;
        }
    };

    const endpoints = {
        dashboard: () => url('/Dashboard/dashboard.php?action=get_data'),
        applications: () => url('/Applications/application.php'),
        childrenList: () => url('/children/children.php?action=list'),
        children: () => url('/children/children.php'),
        appeals: () => url('/appeals/appeal.php'),
        appealList: () => url('/appeals/appeal.php?action=get_appeals'),
        appealEligibleLists: () => url('/appeals/appeal.php?action=get_lists'),
        notifications: () => url('/notifications/notifications.php'),
        profile: () => url('/profile/profile.php'),
        profileData: () => url('/profile/profile.php?action=get_profile'),
        createApplication: () => url('/create-application/create-application.php'),
        createApplicationInit: () => url('/create-application/create-application.php?action=get_init_data'),
        landingRound: () => url('/Landing/landing.php?action=get_active_round'),
        viewApplication: (applicationId) => {
            return `${url('/Applications/view-application/view-application.php')}?application_id=${encodeURIComponent(applicationId)}`;
        }
    };

    async function fetchJson(target, options = {}) {
        const response = await fetch(target, {
            credentials: 'same-origin',
            ...options
        });

        let data;

        try {
            data = await response.json();
        } catch {
            throw new Error('The server returned an invalid response.');
        }

        if (!response.ok) {
            const message =
                data?.message ||
                data?.error ||
                `Request failed with status ${response.status}.`;

            const error = new Error(message);
            error.status = response.status;
            error.data = data;

            throw error;
        }

        return data;
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    window.SAMS = Object.freeze({
        baseUrl,
        url,
        routes: Object.freeze(routes),
        endpoints: Object.freeze(endpoints),
        fetchJson,
        escapeHtml
    });
})();
