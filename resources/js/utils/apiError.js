export function getApiErrorMessage(error, fallback = '') {
    return error?.response?.data?.message || error?.message || fallback;
}

export function getValidationErrors(error) {
    return error?.response?.data?.errors || {};
}
