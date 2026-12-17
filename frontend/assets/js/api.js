class ApiError extends Error {
    constructor(message, status, errors) {
        super(message);
        this.status = status;
        this.errors = errors || {};
    }
}

const Api = {
    async request(method, path, body = null, retried = false) {
        const headers = { Accept: 'application/json' };
        const token = localStorage.getItem(NDIHMO_CONFIG.tokenKey);
        if (token) headers.Authorization = 'Bearer ' + token;
        if (body !== null) headers['Content-Type'] = 'application/json';

        let response;
        try {
            response = await fetch(NDIHMO_CONFIG.apiBase + path, {
                method,
                headers,
                body: body !== null ? JSON.stringify(body) : undefined,
            });
        } catch (e) {
            throw new ApiError('Nuk u arrit lidhja me serverin. Kontrolloni nëse Apache është ndezur në XAMPP.', 0);
        }

        let json;
        try {
            json = await response.json();
        } catch (e) {
            throw new ApiError('Serveri ktheu një përgjigje të papritur (HTTP ' + response.status + ').', response.status);
        }

        if (!response.ok || !json.success) {
            if (response.status === 401 && token && !retried) {
                Auth.clear();
                if (method === 'GET') return this.request(method, path, body, true);
            }
            throw new ApiError(json.message || 'Ndodhi një gabim.', response.status, json.errors);
        }
        return json;
    },

    get(path, params) {
        const query = params ? '?' + new URLSearchParams(Object.entries(params).filter(([, v]) => v !== '' && v != null)).toString() : '';
        return this.request('GET', path + (query === '?' ? '' : query));
    },
    post(path, body = {}) { return this.request('POST', path, body); },
    put(path, body = {}) { return this.request('PUT', path, body); },
};
