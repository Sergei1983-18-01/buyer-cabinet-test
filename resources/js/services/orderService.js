import http from './http';

export function getBuyerOrder() {
    return http.get('/buyer/order');
}

export function getOrder(number) {
    return http.get(`/admin/orders/${encodeURIComponent(number)}`);
}

export function saveOrder({ number, version, stage, paymentStatus, items }) {
    return http.put(`/admin/orders/${encodeURIComponent(number)}`, {
        version, stage, paymentStatus,
        items: items.map(({ id, lineTotalKopecks, ...fields }) => fields),
    });
}

export function uploadInvoice({ number, version }, file) {
    const data = new FormData();
    data.append('version', version);
    data.append('invoice', file);
    return http.post(`/admin/orders/${encodeURIComponent(number)}/invoice`, data);
}
