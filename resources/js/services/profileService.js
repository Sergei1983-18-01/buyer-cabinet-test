import http from './http';

export function getProfile() {
    return http.get('/profile');
}

export function updateProfile(payload) {
    return http.patch('/profile', payload);
}

export function updatePassword(payload) {
    return http.patch('/profile/password', payload);
}

export function updateAvatar(file) {
    const formData = new FormData();

    formData.append('avatar', file);

    return http.post('/profile/avatar', formData);
}

export function deleteAvatar() {
    return http.delete('/profile/avatar');
}

export function updateLocale(locale) {
    return http.patch('/profile/locale', { locale });
}
