(function () {
    'use strict';

    var apiMeta = document.querySelector('meta[name="api-base-url"]');
    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var loginMeta = document.querySelector('meta[name="login-url"]');
    var apiBase = apiMeta ? apiMeta.content.replace(/\/$/, '') : '/api';

    function endpointUrl(endpoint, params) {
        var name = String(endpoint || '').split('/').filter(Boolean).map(encodeURIComponent).join('/');
        var url = apiBase + '/' + name;
        if (params && Object.keys(params).length) {
            var query = new URLSearchParams();
            Object.keys(params).forEach(function (key) {
                if (params[key] !== undefined && params[key] !== null) query.set(key, params[key]);
            });
            url += '?' + query.toString();
        }
        return url;
    }

    function syncCsrfToken(token) {
        if (!token) return;
        if (csrfMeta) csrfMeta.content = token;
        // Plain HTML forms (logout, etc.) carry their own hidden token; keep
        // those in sync after actions that rotate the CSRF token.
        document.querySelectorAll('input[name="csrf_token"]').forEach(function (input) {
            input.value = token;
        });
    }

    function handleJsonResponse(response) {
        return response.json().catch(function () { return {}; }).then(function (data) {
            if (data.csrf_token) syncCsrfToken(data.csrf_token);
            if (!response.ok || data.success === false) {
                if (response.status === 401 && loginMeta && window.APP_USER && Number(window.APP_USER.id) > 0) {
                    window.location.assign(loginMeta.content);
                }
                var error = new Error(data.error || data.message || 'Request failed.');
                error.status = response.status;
                error.data = data;
                throw error;
            }
            return data;
        });
    }

    function request(method, endpoint, payload, params) {
        var headers = { 'Accept': 'application/json' };
        var options = { method: method, headers: headers, credentials: 'same-origin' };
        if (method !== 'GET') {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-Token'] = csrfMeta ? csrfMeta.content : '';
            options.body = JSON.stringify(payload || {});
        }
        return fetch(endpointUrl(endpoint, params), options).then(handleJsonResponse);
    }

    function upload(endpoint, formData) {
        var headers = {
            'Accept': 'application/json',
            'X-CSRF-Token': csrfMeta ? csrfMeta.content : ''
        };
        return fetch(endpointUrl(endpoint), {
            method: 'POST',
            headers: headers,
            credentials: 'same-origin',
            body: formData
        }).then(handleJsonResponse);
    }

    function download(endpoint, params, fallbackFilename) {
        return fetch(endpointUrl(endpoint, params), {
            method: 'GET',
            headers: { 'Accept': 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' },
            credentials: 'same-origin'
        }).then(function (response) {
            if (!response.ok) {
                return response.json().catch(function () { return {}; }).then(function (data) {
                    var error = new Error(data.error || data.message || 'Download failed.');
                    error.status = response.status;
                    error.data = data;
                    throw error;
                });
            }
            var filename = fallbackFilename || 'export.xlsx';
            var disposition = response.headers.get('Content-Disposition') || '';
            var match = disposition.match(/filename="?([^"]+)"?/);
            if (match) filename = match[1];
            return response.blob().then(function (blob) {
                var url = URL.createObjectURL(blob);
                var link = document.createElement('a');
                link.href = url;
                link.download = filename;
                document.body.appendChild(link);
                link.click();
                link.remove();
                setTimeout(function () { URL.revokeObjectURL(url); }, 1000);

                return { ok: true, filename: filename };
            });
        });
    }

    window.Api = {
        get: function (endpoint, params) { return request('GET', endpoint, null, params); },
        post: function (endpoint, payload) { return request('POST', endpoint, payload); },
        put: function (endpoint, payload) { return request('PUT', endpoint, payload); },
        delete: function (endpoint, payload) { return request('DELETE', endpoint, payload); },
        upload: upload,
        download: download
    };
})();
