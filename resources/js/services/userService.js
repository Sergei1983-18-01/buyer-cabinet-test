import http from './http';

export function getUsers(params) {
    return http.get('/admin/users', { params });
}

export function getUser(id) {
    return http.get(`/admin/users/${id}`);
}

export function createUser(payload) {
    return http.post('/admin/users', payload);
}

export function updateUser(id, payload) {
    return http.patch(`/admin/users/${id}`, payload);
}

export function deleteUser(id) {
    return http.delete(`/admin/users/${id}`);
}

export function updateUserStatus(id, isActive) {
    return http.patch(`/admin/users/${id}/status`, { is_active: isActive });
}

export function updateUserPassword(id, payload) {
    return http.patch(`/admin/users/${id}/password`, payload);
}
