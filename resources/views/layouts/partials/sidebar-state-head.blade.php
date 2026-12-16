<!-- Read persisted sidebar state BEFORE first paint so the server-rendered
     (always expanded) sidebar never flashes on load or wire:navigate.
     Key must match Alpine $persist(...).as('sidebar-collapsed') on <body>,
     which stores the value JSON-encoded. -->
<script>
    try {
        if (JSON.parse(localStorage.getItem('sidebar-collapsed')) === true) {
            document.documentElement.setAttribute('data-sidebar-collapsed', 'true');
        }
    } catch (e) {}
</script>
