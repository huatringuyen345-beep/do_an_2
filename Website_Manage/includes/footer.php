        </div>
        <footer class="page-footer">© <?= date('Y') ?> Nhà xe Tài Nguyên · Khu vực dành cho nhân viên</footer>
    </main>
</div>
<script>
    document.querySelectorAll('.table-wrap').forEach((tableWrap) => {
        const canScroll = tableWrap.scrollHeight > tableWrap.clientHeight + 1
            || tableWrap.scrollWidth > tableWrap.clientWidth + 1;
        if (!canScroll) {
            return;
        }

        if (!tableWrap.hasAttribute('tabindex')) {
            tableWrap.tabIndex = 0;
        }
        tableWrap.setAttribute('role', 'region');
        const tableCard = tableWrap.closest('.card');
        const tableHeading = tableCard ? tableCard.querySelector('.card-head h2, .card-head h3') : null;
        const label = tableHeading ? tableHeading.textContent.trim() : 'Bảng dữ liệu';
        tableWrap.setAttribute('aria-label', label + ' — có thể cuộn');
    });

    const sideNav = document.querySelector('.side-nav');
    const adminShell = document.querySelector('.admin-shell');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sideNavScrollKey = 'adminSideNavScrollTop';
    const sidebarCollapsedKey = 'adminSidebarCollapsed';
    const mobileAdminLayout = window.matchMedia('(max-width: 700px)');

    function setSidebarCollapsed(collapsed, persist) {
        if (!adminShell || !sidebarToggle) {
            return;
        }

        adminShell.classList.toggle('sidebar-collapsed', collapsed);
        sidebarToggle.setAttribute('aria-expanded', String(!collapsed));
        sidebarToggle.setAttribute('aria-label', collapsed ? 'Mở menu' : 'Thu gọn menu');
        sidebarToggle.title = collapsed ? 'Mở menu' : 'Thu gọn menu';
        if (persist) {
            sessionStorage.setItem(sidebarCollapsedKey, String(collapsed));
        }
    }

    if (adminShell && sidebarToggle) {
        const savedCollapsed = sessionStorage.getItem(sidebarCollapsedKey);
        setSidebarCollapsed(savedCollapsed === null ? mobileAdminLayout.matches : savedCollapsed === 'true', false);
        sidebarToggle.addEventListener('click', () => {
            setSidebarCollapsed(!adminShell.classList.contains('sidebar-collapsed'), true);
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && mobileAdminLayout.matches) {
                setSidebarCollapsed(true, true);
                sidebarToggle.focus();
            }
        });
    }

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
                if (mobileAdminLayout.matches) {
                    setSidebarCollapsed(true, true);
                }
            }
        });
    }

    // Thu gọn các form "Thêm ..." mặc định để trang quản trị gọn hơn; bấm để mở ra.
    const hasPageError = Boolean(document.querySelector('.content > .notice-error'));
    document.querySelectorAll('.content section.card').forEach((card) => {
        const head = card.querySelector(':scope > .card-head');
        const heading = head ? head.querySelector('h2, h3') : null;
        const form = card.querySelector(':scope > form');
        if (!head || !heading || !form) {
            return;
        }
        const title = heading.textContent.trim();
        if (!/^Thêm\b/i.test(title) || /\bSửa\b/i.test(title)) {
            return;
        }
        const details = document.createElement('details');
        details.className = 'add-form-collapse';
        if (hasPageError) {
            details.open = true;
        }
        const summary = document.createElement('summary');
        summary.className = 'add-form-toggle';
        const labelSpan = document.createElement('span');
        labelSpan.textContent = title;
        const hintSpan = document.createElement('small');
        hintSpan.className = 'add-form-hint';
        hintSpan.textContent = 'Bấm để mở biểu mẫu';
        summary.append(labelSpan, hintSpan);
        details.appendChild(summary);
        head.replaceWith(details);
        details.appendChild(form);
    });
</script>
</body>
</html>

