(function (window) {
    'use strict';

    const SAMSApi = {
        async request(url, options) {
            const response = await fetch(url, {
                ...options,
                headers: {
                    'Content-Type': 'application/json',
                    ...(options && options.headers
                        ? options.headers
                        : {})
                }
            });

            const contentType =
                response.headers.get('content-type') || '';

            const data = contentType.includes('application/json')
                ? await response.json()
                : await response.text();

            if (!response.ok) {
                const error = new Error(
                    'Request failed with status ' + response.status
                );

                error.status = response.status;
                error.data = data;

                throw error;
            }

            return data;
        },

        get(url, options = {}) {
            return this.request(url, {
                ...options,
                method: 'GET'
            });
        },

        post(url, body, options = {}) {
            return this.request(url, {
                ...options,
                method: 'POST',
                body: JSON.stringify(body)
            });
        }
    };

    window.SAMSApi = SAMSApi;

})(window);