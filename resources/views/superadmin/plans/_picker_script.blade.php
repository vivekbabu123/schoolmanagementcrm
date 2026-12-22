<script>
    // "All" / "None" links in the plan form's module picker
    document.addEventListener('click', (e) => {
        const all = e.target.closest('[data-pick-all]'), none = e.target.closest('[data-pick-none]');
        if (!all && !none) return;
        e.preventDefault();
        e.target.closest('form').querySelectorAll('input[name="modules[]"]').forEach((b) => { b.checked = !!all; });
    });
</script>
