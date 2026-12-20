import http from './http';

export function getRoles(params) {
    return http.get('/admin/roles', { params });
}

export function getRole(id) {
    return http.get(`/admin/roles/${id}`);
}

export function createRole(payload) {
    return http.post('/admin/roles', payload);
}

export function updateRole(id, payload) {
    return http.patch(`/admin/roles/${id}`, payload);
}

export function deleteRole(id) {
    return http.delete(`/admin/roles/${id}`);
}

export function getPermissions() {
    return http.get('/admin/permissions');
}
