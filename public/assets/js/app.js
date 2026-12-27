function updateFilter(key, value) {
    const url = new URL(window.location);
    if (value) {
        url.searchParams.set(key, value);
    } else {
        url.searchParams.delete(key);
    }
    window.location.href = url.toString();
}

function removeFilter(key) {
    const url = new URL(window.location);
    url.searchParams.delete(key);
    window.location.href = url.toString();
}

function clearFilters() {
    const url = new URL(window.location);
    url.search = '';
    window.location.href = url.toString();
}

function showInlineNotice(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `position-fixed top-0 start-50 translate-middle-x alert alert-${type} alert-dismissible fade show mt-3 shadow`;
    toast.style.zIndex = '9999';
    const icon = document.createElement('i');
    icon.className = `bi bi-${type === 'success' ? 'check-circle' : 'exclamation-triangle'} me-2`;
    toast.appendChild(icon);
    toast.appendChild(document.createTextNode(String(message || '')));
    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'btn-close';
    closeBtn.setAttribute('data-bs-dismiss', 'alert');
    toast.appendChild(closeBtn);
    document.body.appendChild(toast);
    setTimeout(() => {
        if (toast.parentNode) toast.parentNode.removeChild(toast);
    }, 3000);
}

document.addEventListener('DOMContentLoaded', function () {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.forEach(function (tooltipTriggerEl) {
        new bootstrap.Tooltip(tooltipTriggerEl);
    });

    const firstAlert = document.querySelector('#flash-messages [role="alert"]');
    if (firstAlert) {
        firstAlert.setAttribute('tabindex', '-1');
        firstAlert.focus();
    }

    // Delegated handler for Copy IP buttons (replaces unsafe inline onclick)
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.js-copy-ip');
        if (!btn) return;
        e.preventDefault();
        e.stopPropagation();
        const address = btn.getAttribute('data-address') || '';
        const copiedMsg = btn.getAttribute('data-copied-message') || 'IP скопирован в буфер обмена!';
        copyToClipboard(address, copiedMsg);
    });

    // Only lock submit buttons on non-AJAX forms so client-side handlers do not race
    const ajaxFormIds = new Set(['commentForm', 'blogForm', 'reportForm']);
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        if (ajaxFormIds.has(form.id)) return;
        form.addEventListener('submit', function (event) {
            if (event.defaultPrevented) return;
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                form.setAttribute('aria-busy', 'true');
                submitBtn.disabled = true;
                submitBtn.setAttribute('aria-disabled', 'true');
                const spinner = document.createElement('span');
                spinner.className = 'spinner-border spinner-border-sm me-2';
                spinner.setAttribute('aria-hidden', 'true');
                submitBtn.textContent = '';
                submitBtn.appendChild(spinner);
                submitBtn.appendChild(document.createTextNode(document.documentElement.lang === 'ru' ? 'Загрузка...' : 'Loading...'));
            }
        });
    });

    const urlParams = new URLSearchParams(window.location.search);

    document.querySelectorAll('select[onchange]').forEach(select => {
        const match = (select.getAttribute('onchange') || '').match(/'([^']+)'/);
        if (match && urlParams.has(match[1])) {
            select.value = urlParams.get(match[1]);
        }
    });

    document.querySelectorAll('input[type="checkbox"][onchange]').forEach(checkbox => {
        const match = (checkbox.getAttribute('onchange') || '').match(/'([^']+)'/);
        if (match && urlParams.has(match[1])) {
            checkbox.checked = true;
        }
    });
});

function confirmDelete(message = 'Are you sure you want to delete this?') {
    return confirm(message);
}

function copyToClipboard(text, successMessage = 'IP скопирован в буфер обмена!') {
    if (!navigator.clipboard) {
        showInlineNotice(text, 'info');
        return;
    }
    navigator.clipboard.writeText(text).then(function () {
        showInlineNotice(successMessage, 'success');
    }, function (err) {
        console.error('Could not copy text: ', err);
    });
}

function formatRelativeTime(timestamp) {
    const now = new Date();
    const time = new Date(timestamp);
    const diff = now - time;

    const seconds = Math.floor(diff / 1000);
    const minutes = Math.floor(seconds / 60);
    const hours = Math.floor(minutes / 60);
    const days = Math.floor(hours / 24);
    const isRu = document.documentElement.lang === 'ru';

    if (days > 0) return isRu ? `${days} дн. назад` : `${days} day${days > 1 ? 's' : ''} ago`;
    if (hours > 0) return isRu ? `${hours} ч. назад` : `${hours} hour${hours > 1 ? 's' : ''} ago`;
    if (minutes > 0) return isRu ? `${minutes} мин. назад` : `${minutes} minute${minutes > 1 ? 's' : ''} ago`;
    return isRu ? 'только что' : 'Just now';
}
