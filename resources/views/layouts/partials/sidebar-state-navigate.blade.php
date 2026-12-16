<!-- Keep pre-paint sidebar state across Livewire SPA navigations.
     replaceHtmlAttributes() strips data-sidebar-collapsed from <html> on every
     swap (server HTML never has it), so re-assert it from the same persisted
     key synchronously via onSwap — same task as the DOM swap, before paint.
     data-navigate-once: register this document-level listener exactly once. -->
<script data-navigate-once>
    document.addEventListener('alpine:navigating', (event) => {
        event.detail.onSwap(() => {
            try {
                if (JSON.parse(localStorage.getItem('sidebar-collapsed')) === true) {
                    document.documentElement.setAttribute('data-sidebar-collapsed', 'true');
                } else {
                    document.documentElement.removeAttribute('data-sidebar-collapsed');
                }
            } catch (e) {}
        });
    });
</script>
