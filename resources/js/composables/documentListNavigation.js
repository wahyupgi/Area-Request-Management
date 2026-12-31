const VALID_DOCUMENT_STATUSES = ['', 'draft', 'submitted', 'approved', 'rejected'];

const storageKey = (type) => `document_list_status_${type}`;

export const normalizeDocumentStatus = (status) => {
    const value = String(status ?? '');
    return VALID_DOCUMENT_STATUSES.includes(value) ? value : null;
};

export const getDocumentStatusFromUrl = () => {
    if (typeof window === 'undefined') return null;
    const raw = new URLSearchParams(window.location.search).get('status');
    return raw === null ? null : normalizeDocumentStatus(raw);
};

export const saveDocumentStatus = (type, status, { syncUrl = false } = {}) => {
    const validStatus = normalizeDocumentStatus(status);
    if (validStatus === null || typeof window === 'undefined') return;

    try {
        window.sessionStorage.setItem(storageKey(type), validStatus);
    } catch {
    }

    if (syncUrl) {
        const url = new URL(window.location.href);
        if (validStatus) {
            url.searchParams.set('status', validStatus);
        } else {
            url.searchParams.delete('status');
        }
        window.history.replaceState(window.history.state, '', url.toString());
    }
};

export const resolveDocumentReturnStatus = (type) => {
    const urlStatus = getDocumentStatusFromUrl();
    if (urlStatus !== null) return urlStatus;

    if (typeof window !== 'undefined') {
        try {
            const storedStatus = normalizeDocumentStatus(window.sessionStorage.getItem(storageKey(type)));
            if (storedStatus !== null) return storedStatus;
        } catch {
        }
    }

    return '';
};

export const documentIndexUrl = (routeFn, type) => {
    const status = resolveDocumentReturnStatus(type);
    return routeFn(`${type}.index`, status ? { status } : {});
};
