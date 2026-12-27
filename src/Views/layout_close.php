<script>
// Two-click confirmation for destructive actions: first click arms, second submits.
document.querySelectorAll('form.confirm-delete').forEach(function (form) {
    var button = form.querySelector('button');
    var original = button.textContent;
    form.addEventListener('submit', function (e) {
        if (form.dataset.armed) return;
        e.preventDefault();
        form.dataset.armed = '1';
        button.textContent = 'Click again to confirm';
        button.style.color = 'var(--danger)';
        setTimeout(function () {
            delete form.dataset.armed;
            button.textContent = original;
            button.style.color = '';
        }, 3000);
    });
});
// Collapsible side panel drawer.
var filterBtn = document.getElementById('filter-btn');
if (filterBtn) {
    filterBtn.addEventListener('click', function () {
        document.body.classList.toggle('drawer-open');
    });
}
var backdrop = document.getElementById('drawer-backdrop');
if (backdrop) {
    backdrop.addEventListener('click', function () {
        document.body.classList.remove('drawer-open');
    });
}
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') document.body.classList.remove('drawer-open');
});
// Mobile header menu.
var mobileToggle = document.getElementById('mobile-menu-toggle');
var mobileMenu = document.getElementById('mobile-menu');
if (mobileToggle && mobileMenu) {
    mobileToggle.addEventListener('click', function (e) {
        e.stopPropagation();
        var open = mobileMenu.style.display === 'block';
        mobileMenu.style.display = open ? '' : 'block';
        mobileToggle.setAttribute('aria-expanded', String(!open));
    });
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.mobile-nav')) mobileMenu.style.display = '';
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') mobileMenu.style.display = '';
    });
}
</script>
</div>
</body>
</html>
