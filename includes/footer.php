<?php

declare(strict_types=1);
?>
<?php if (currentUser()): ?>
        </main>
    </div>
</div>
<script>
document.getElementById('sidebarToggle')?.addEventListener('click', function () {
    document.getElementById('appSidebar')?.classList.toggle('open');
    document.querySelector('.app-main')?.classList.toggle('sidebar-open');
});
</script>
<?php else: ?>
</main>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
