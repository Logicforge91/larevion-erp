const statusMessages = {
    400: 'Check your request and try again.',
    401: 'Your session may have expired. Please sign in and try again.',
    403: 'You do not have permission to perform this action.',
    404: 'The requested record or page could not be found.',
    409: 'The record has changed or already exists. Refresh and try again.',
    419: 'Your session expired. Reload the form and try again.',
    422: 'Review the highlighted fields and try again.',
    429: 'Too many requests. Wait a moment and try again.',
    500: 'Something went wrong. Please try again.',
    503: 'The service is temporarily unavailable. Please try again shortly.',
};

export function apiErrorMessage(response, payload, fallback = 'The request could not be completed.') {
    const status = response?.status;
    if (status >= 500) {
        const message = statusMessages[status] || statusMessages[500];
        const reference = payload?.reference;
        return typeof reference === 'string' && /^[0-9a-f-]{36}$/i.test(reference)
            ? `${message} Reference: ${reference}`
            : message;
    }

    const validationMessages = Object.values(payload?.errors || {}).flat()
        .filter((message) => typeof message === 'string' && message.trim());

    if (validationMessages.length) return validationMessages.join(' ');
    if (response?.redirected) return statusMessages[401];
    if (typeof payload?.message === 'string' && payload.message.trim()) return payload.message;

    return statusMessages[status] || fallback;
}

export async function readApiResponse(response, fallback) {
    const isJson = /\bjson\b/i.test(response.headers.get('Content-Type') || '');
    const payload = isJson ? await response.json().catch(() => null) : null;
    if (response.ok && !response.redirected) {
        if (response.status === 204) return {};
        if (payload !== null && typeof payload === 'object' && payload.success !== false) return payload;
    }

    throw new Error(apiErrorMessage(response, payload, fallback));
}
