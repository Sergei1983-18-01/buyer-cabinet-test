import http from './http';

export function getPublicSettings() {
    return http.get('/app/settings');
}

export function getAdminSettings() {
    return http.get('/admin/settings');
}

export function updateAdminSettings(payload) {
    return http.patch('/admin/settings', payload);
}

export function uploadLogo(file) {
    const formData = new FormData();

    formData.append('logo', file);

    return http.post('/admin/settings/logo', formData);
}

export function deleteLogo() {
    return http.delete('/admin/settings/logo');
}

export function uploadFavicon(file) {
    const formData = new FormData();

    formData.append('favicon', file);

    return http.post('/admin/settings/favicon', formData);
}

export function deleteFavicon() {
    return http.delete('/admin/settings/favicon');
}
