import http from './http';

export function login(credentials) {
    return http.post('/auth/login', credentials);
}

export function register(payload) {
    return http.post('/auth/register', payload);
}

export function forgotPassword(payload) {
    return http.post('/auth/forgot-password', payload);
}

export function resetPassword(payload) {
    return http.post('/auth/reset-password', payload);
}

export function me() {
    return http.get('/auth/me');
}

export function logout() {
    return http.post('/auth/logout');
}
