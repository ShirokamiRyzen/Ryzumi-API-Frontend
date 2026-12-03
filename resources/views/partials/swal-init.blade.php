<script data-navigate-once>
    window.cleanupStaleSwal = () => {
        if (!document.body || !document.body.querySelector('.swal2-container')) {
            const staleClasses = ['swal2-shown', 'swal2-height-auto', 'swal2-toast-shown', 'swal2-no-backdrop'];
            document.documentElement.classList.remove(...staleClasses);
            if (document.body) {
                document.body.classList.remove(...staleClasses);
            }
        }
    };

    window.showToast = (title, text, icon = 'info') => {
        setTimeout(() => {
            if (typeof window.Swal === 'undefined') {
                return;
            }
            window.cleanupStaleSwal();
            const isDark = document.documentElement.classList.contains('dark');
            window.Swal.fire({
                title: title,
                text: text,
                icon: icon,
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                showCloseButton: true,
                timer: 3000,
                timerProgressBar: true,
                background: isDark ? '#0c0c0f' : '#ffffff',
                color: isDark ? '#fafafa' : '#09090b',
                didOpen: (toast) => {
                    toast.onmouseenter = window.Swal.stopTimer;
                    toast.onmouseleave = window.Swal.resumeTimer;
                    toast.addEventListener('click', () => window.Swal.close());
                }
            });
        }, 0);
    };

    window.showSwal = (options = {}) => {
        setTimeout(() => {
            if (typeof window.Swal === 'undefined') {
                return;
            }
            window.cleanupStaleSwal();
            const isDark = document.documentElement.classList.contains('dark');
            window.Swal.fire({
                background: isDark ? '#0c0c0f' : '#ffffff',
                color: isDark ? '#fafafa' : '#09090b',
                ...options,
            });
        }, 0);
    };

    if (!window.__swalLifecycleBound) {
        window.__swalLifecycleBound = true;

        window.addEventListener('toast', (event) => {
            const d = Array.isArray(event.detail) ? event.detail[0] : (event.detail || {});
            window.showToast(d.title || '', d.text || '', d.icon || 'info');
        });

        window.addEventListener('swal', (event) => {
            const d = Array.isArray(event.detail) ? event.detail[0] : (event.detail || {});
            window.showSwal(d);
        });

        document.addEventListener('livewire:navigating', () => {
            if (window.Swal && typeof window.Swal.isVisible === 'function' && window.Swal.isVisible()) {
                window.Swal.close();
            }
        });

        document.addEventListener('livewire:navigated', () => {
            window.cleanupStaleSwal();
        });
    }
</script>
