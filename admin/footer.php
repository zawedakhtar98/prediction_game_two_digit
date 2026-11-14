<?php
// admin/footer.php - Unified Admin Layout Footer
?>
    </div><!-- /.admin-content -->
  </main><!-- /.admin-main -->
</div><!-- /.admin-layout -->

<!-- Bootstrap 5 Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Live Clock and Mobile Sidebar Drawer Script -->
<script>
  (function () {
    const sidebar = document.getElementById('adminSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    const closeBtn = document.getElementById('sidebarCloseBtn');

    function openSidebar() {
      if (sidebar) sidebar.classList.add('show');
      if (backdrop) backdrop.classList.add('show');
    }
    function closeSidebar() {
      if (sidebar) sidebar.classList.remove('show');
      if (backdrop) backdrop.classList.remove('show');
    }

    if (toggleBtn) toggleBtn.addEventListener('click', openSidebar);
    if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
    if (backdrop) backdrop.addEventListener('click', closeSidebar);

    function updateAdminClock() {
      const now = new Date();
      // Calculate IST (UTC+5:30)
      const istTime = new Date(now.getTime() + (now.getTimezoneOffset() * 60000) + (330 * 60000));
      
      let hours = istTime.getHours();
      const minutes = String(istTime.getMinutes()).padStart(2, '0');
      const seconds = String(istTime.getSeconds()).padStart(2, '0');
      const ampm = hours >= 12 ? 'P.M.' : 'A.M.';
      hours = hours % 12;
      hours = hours ? hours : 12;
      const formattedHours = String(hours).padStart(2, '0');
      const timeStr = `${formattedHours}:${minutes}:${seconds} ${ampm}`;

      const day = String(istTime.getDate()).padStart(2, '0');
      const month = String(istTime.getMonth() + 1).padStart(2, '0');
      const year = istTime.getFullYear();
      const dateStr = `${day}/${month}/${year}`;

      const clockEl = document.getElementById('sidebarLiveClock');
      if (clockEl) clockEl.textContent = timeStr;

      const dateEl = document.getElementById('sidebarLiveDate');
      if (dateEl) dateEl.textContent = dateStr;

      const topbarClockEl = document.getElementById('topbarLiveClock');
      if (topbarClockEl) topbarClockEl.textContent = `${timeStr}  •  ${dateStr}`;
    }

    setInterval(updateAdminClock, 1000);
    updateAdminClock();
  })();
</script>

