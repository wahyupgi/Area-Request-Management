const APPROVAL_TABS = ['masuk', 'approved', 'rejected', 'riwayat'];
const APPROVAL_TAB_STORAGE_KEY = 'approval_pending_tab';

export const normalizeApprovalTab = (tab) => (
    APPROVAL_TABS.includes(tab) ? tab : null
);

export const getApprovalTabFromUrl = () => {
    if (typeof window === 'undefined') return null;
    return normalizeApprovalTab(new URLSearchParams(window.location.search).get('tab'));
};

export const saveApprovalTab = (tab, { syncUrl = false } = {}) => {
    const validTab = normalizeApprovalTab(tab);
    if (!validTab || typeof window === 'undefined') return;

    try {
        window.sessionStorage.setItem(APPROVAL_TAB_STORAGE_KEY, validTab);
    } catch {
    }

    if (syncUrl) {
        const url = new URL(window.location.href);
        url.searchParams.set('tab', validTab);
        window.history.replaceState(window.history.state, '', url.toString());
    }
};

export const resolveApprovalReturnTab = () => {
    const urlTab = getApprovalTabFromUrl();
    if (urlTab) return urlTab;

    if (typeof window !== 'undefined') {
        try {
            const storedTab = normalizeApprovalTab(window.sessionStorage.getItem(APPROVAL_TAB_STORAGE_KEY));
            if (storedTab) return storedTab;
        } catch {
        }
    }

    return 'masuk';
};

export const approvalPendingUrl = (routeFn) => (
    routeFn('approvals.pending', { tab: resolveApprovalReturnTab() })
);
