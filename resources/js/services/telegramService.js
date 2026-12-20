import http from './http';

export function getSettings() {
    return http.get('/admin/telegram/settings');
}

export function updateSettings(payload) {
    return http.patch('/admin/telegram/settings', payload);
}

export function testBot() {
    return http.post('/admin/telegram/test-bot');
}

export function setWebhook() {
    return http.post('/admin/telegram/webhook/set');
}

export function deleteWebhook(payload) {
    return http.post('/admin/telegram/webhook/delete', payload);
}

export function getWebhookInfo() {
    return http.get('/admin/telegram/webhook/info');
}
