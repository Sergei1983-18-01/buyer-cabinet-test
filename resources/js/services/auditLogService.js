import http from './http';

export function getLogs(params) {
    return http.get('/admin/audit-logs', { params });
}

export function getActions() {
    return http.get('/admin/audit-logs/actions');
}
