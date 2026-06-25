<?php
// includes/footer.php
?>
    <!-- MDB UI Kit JS -->
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/6.4.0/mdb.min.js"></script>
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Custom JS -->
    <script>
        // Mobile Sidebar Toggle Logic
        document.addEventListener('DOMContentLoaded', () => {
            const topbar = document.querySelector('.topbar');
            const sidebar = document.querySelector('.sidebar');
            if (topbar && sidebar) {
                const toggleBtn = document.createElement('button');
                toggleBtn.className = 'mobile-toggle me-3';
                toggleBtn.innerHTML = '<i class="fa-solid fa-bars"></i>';
                topbar.prepend(toggleBtn);

                const overlay = document.createElement('div');
                overlay.className = 'sidebar-overlay';
                document.body.appendChild(overlay);

                toggleBtn.addEventListener('click', () => {
                    sidebar.classList.toggle('active');
                    overlay.classList.toggle('active');
                });

                overlay.addEventListener('click', () => {
                    sidebar.classList.remove('active');
                    overlay.classList.remove('active');
                });
            }
        });
    </script>
</body>
</html>
