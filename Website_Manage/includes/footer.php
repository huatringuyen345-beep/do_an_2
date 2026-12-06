        </div>
        <footer class="page-footer">© <?= date('Y') ?> Nhà xe Tài Nguyên · Khu vực dành cho nhân viên</footer>
    </main>
</div>
<script>
    const sideNav = document.querySelector('.side-nav');
    const sideNavScrollKey = 'adminSideNavScrollTop';
    if (sideNav) {
        const savedScrollTop = sessionStorage.getItem(sideNavScrollKey);
        if (savedScrollTop !== null) {
            sideNav.scrollTop = Number(savedScrollTop) || 0;
            sessionStorage.removeItem(sideNavScrollKey);
        }

        sideNav.addEventListener('click', (event) => {
            const link = event.target.closest('a');
            if (
                link
                && !event.defaultPrevented
                && event.button === 0
                && !event.ctrlKey
                && !event.metaKey
                && !event.shiftKey
                && !event.altKey
                && link.target !== '_blank'
            ) {
                sessionStorage.setItem(sideNavScrollKey, String(sideNav.scrollTop));
            }
        });
    }
</script>
</body>
</html>

