/* main.js - menu di động, hiệu ứng sơ đồ tuyến, bộ lọc lịch trình, ước tính cước gửi hàng, dropdown tài khoản */
(function () {
    'use strict';

    /* ----- Chuông thông báo khách hàng ----- */
    var notificationPopover = document.getElementById('notificationPopover');
    var notificationBell = document.getElementById('notificationBell');
    var notificationPanel = document.getElementById('notificationPanel');
    var notificationClose = document.getElementById('notificationClose');
    if (notificationPopover && notificationBell && notificationPanel) {
        var closeNotifications = function () {
            notificationPanel.hidden = true;
            notificationBell.setAttribute('aria-expanded', 'false');
        };
        var markNotificationsRead = function () {
            var csrfInput = document.querySelector('input[name="csrf_token"]');
            var csrf = csrfInput ? csrfInput.value : '';
            fetch('ThongBao.php', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'csrf_token=' + encodeURIComponent(csrf)
            }).then(function (response) {
                if (!response.ok) return;
                var badge = notificationBell.querySelector('.notification-badge');
                if (badge) badge.remove();
                notificationBell.setAttribute('aria-label', 'Thông báo');
                notificationPanel.querySelectorAll('.notification-item.is-unread').forEach(function (item) {
                    item.classList.remove('is-unread');
                });
            }).catch(function () {});
        };
        notificationBell.addEventListener('click', function (event) {
            event.stopPropagation();
            var willOpen = notificationPanel.hidden;
            notificationPanel.hidden = !willOpen;
            notificationBell.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            if (willOpen) markNotificationsRead();
        });
        if (notificationClose) notificationClose.addEventListener('click', closeNotifications);
        document.addEventListener('click', function (event) {
            if (!notificationPopover.contains(event.target)) closeNotifications();
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !notificationPanel.hidden) {
                closeNotifications();
                notificationBell.focus();
            }
        });
    }

    /* ----- Menu trên điện thoại ----- */
    var toggle = document.querySelector('.nav-toggle');
    var menu = document.getElementById('menu');
    if (toggle && menu) {
        toggle.addEventListener('click', function () {
            var open = menu.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    /* ----- Hộp thoại tra cứu trên header ----- */
    var lookupPopover = document.getElementById('lookupPopover');
    var lookupButton = document.getElementById('lookupPopoverButton');
    var lookupPanel = document.getElementById('lookupPanel');
    var lookupClose = document.getElementById('lookupPanelClose');
    if (lookupPopover && lookupButton && lookupPanel) {
        var closeLookup = function (restoreFocus) {
            if (typeof lookupPanel.close === 'function' && lookupPanel.open) {
                lookupPanel.close();
            }
            lookupButton.setAttribute('aria-expanded', 'false');
            if (restoreFocus) lookupButton.focus();
        };
        var positionLookup = function () {
            var anchor = document.querySelector('.hero-photo-credit') || lookupButton;
            var rect = anchor.getBoundingClientRect();
            var right = Math.max(12, window.innerWidth - rect.right);
            var top = rect.bottom + 10;
            var maxTop = Math.max(12, window.innerHeight - 360);
            top = Math.min(top, maxTop);
            lookupPanel.style.setProperty('--lookup-top', Math.round(top) + 'px');
            lookupPanel.style.setProperty('--lookup-right', Math.round(right) + 'px');
        };
        lookupButton.addEventListener('click', function (event) {
            event.stopPropagation();
            if (lookupPanel.open) {
                closeLookup(false);
                return;
            }
            positionLookup();
            if (typeof lookupPanel.show === 'function') lookupPanel.show();
            lookupButton.setAttribute('aria-expanded', 'true');
            var firstInput = lookupPanel.querySelector('input[type="text"]');
            if (firstInput) firstInput.focus();
        });
        if (lookupClose) {
            lookupClose.addEventListener('click', function () { closeLookup(true); });
        }
        lookupPanel.addEventListener('close', function () {
            lookupButton.setAttribute('aria-expanded', 'false');
        });
        lookupPanel.addEventListener('cancel', function (event) {
            event.preventDefault();
            closeLookup(true);
        });
        lookupPanel.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                event.preventDefault();
                closeLookup(true);
            }
        });
        document.addEventListener('pointerdown', function (event) {
            if (lookupPanel.open && !lookupPanel.contains(event.target) && !lookupButton.contains(event.target)) {
                closeLookup(false);
            }
        });
        lookupPanel.querySelectorAll('.lookup-tab input').forEach(function (radio) {
            radio.addEventListener('change', function () {
                lookupPanel.querySelectorAll('.lookup-tab').forEach(function (tab) {
                    tab.classList.toggle('is-active', tab.querySelector('input').checked);
                });
            });
        });
    }

    /* ----- Menu người dùng (Avatar Dropdown) trên thanh Header ----- */
    var userMenuWrap = document.getElementById('userMenuWrap');
    var userMenuBtn = document.getElementById('userMenuBtn');
    if (userMenuWrap && userMenuBtn) {
        userMenuBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            var isOpen = userMenuWrap.classList.toggle('is-open');
            userMenuBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        document.addEventListener('click', function (e) {
            if (!userMenuWrap.contains(e.target)) {
                userMenuWrap.classList.remove('is-open');
                userMenuBtn.setAttribute('aria-expanded', 'false');
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && userMenuWrap.classList.contains('is-open')) {
                userMenuWrap.classList.remove('is-open');
                userMenuBtn.setAttribute('aria-expanded', 'false');
                userMenuBtn.focus();
            }
        });
    }

    /* ----- Sơ đồ tuyến: vẽ các đường khi cuộn tới ----- */
    var fan = document.querySelector('.fan');
    if (fan) {
        if ('IntersectionObserver' in window) {
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (en) {
                    if (en.isIntersecting) {
                        fan.classList.add('in');
                        io.disconnect();
                    }
                });
            }, { threshold: 0.25 });
            io.observe(fan);
        } else {
            fan.classList.add('in');
        }
    }

    /* ----- Lọc lịch trình theo nhóm + tìm kiếm ----- */
    var list = document.getElementById('routeList');
    if (list) {
        var rows = Array.prototype.slice.call(list.querySelectorAll('.route-row'));
        var chips = document.querySelectorAll('.chip[data-group]');
        var search = document.getElementById('routeSearch');
        var empty = document.getElementById('routeEmpty');
        var group = 'all';

        var normalize = function (s) {
            return s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');
        };

        var apply = function () {
            var q = normalize(search ? search.value.trim() : '');
            var shown = 0;
            rows.forEach(function (r) {
                var okGroup = group === 'all' || r.dataset.group === group;
                var okText = !q || normalize(r.dataset.name).indexOf(q) !== -1;
                r.hidden = !(okGroup && okText);
                if (!r.hidden) shown++;
            });
            if (empty) empty.hidden = shown !== 0;
        };

        chips.forEach(function (c) {
            c.addEventListener('click', function () {
                chips.forEach(function (x) { x.setAttribute('aria-pressed', 'false'); });
                c.setAttribute('aria-pressed', 'true');
                group = c.dataset.group;
                apply();
            });
        });
        if (search) search.addEventListener('input', apply);
    }

    /* ----- Helper dùng chung cho thẻ <dialog> ----- */
    var bindDialog = function (dialog, closeSelector, options) {
        if (!dialog) return null;
        var opts = options || {};

        var openDialog = function () {
            if (typeof dialog.showModal === 'function') {
                dialog.showModal();
            } else {
                dialog.setAttribute('open', '');
            }
        };

        var closeDialog = function (event) {
            if (event) {
                event.preventDefault();
                event.stopPropagation();
            }
            if (typeof dialog.close === 'function') {
                dialog.close();
            } else {
                dialog.removeAttribute('open');
                if (typeof opts.onClose === 'function') opts.onClose();
            }
        };

        if (closeSelector) {
            document.querySelectorAll(closeSelector).forEach(function (button) {
                button.addEventListener('click', closeDialog);
            });
        }
        if (typeof opts.onClose === 'function') {
            dialog.addEventListener('close', opts.onClose);
        }
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) closeDialog();
        });

        return { open: openDialog, close: closeDialog };
    };

    window.TaiNguyenUI = window.TaiNguyenUI || {};
    window.TaiNguyenUI.bindDialog = bindDialog;

    /* ----- Danh sach chuyen trong lich trình ----- */
    var tripDialog = document.getElementById('tripDialog');
    var tripDate = document.getElementById('tripDate');
    var tripDialogTitle = document.getElementById('tripDialogTitle');
    var tripDialogStatus = document.getElementById('tripDialogStatus');
    var tripDialogList = document.getElementById('tripDialogList');
    var selectedRoute = 'all';
    var dialogOpener = null;
    var tripDialogController = bindDialog(tripDialog, '#tripDialogClose', {
        onClose: function () {
            if (dialogOpener && typeof dialogOpener.focus === 'function') dialogOpener.focus();
        }
    });

    var moneyFormatter = new Intl.NumberFormat('vi-VN');

    var escapeHtml = function (value) {
        var div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    };

    var openTripDialog = function (routeSlug, routeName, opener) {
        if (!tripDialogController) return;
        selectedRoute = routeSlug || 'all';
        dialogOpener = opener || null;
        tripDialogTitle.textContent = routeName
            ? 'Chuyến đi: Bạc Liêu – ' + routeName
            : 'Danh sách chuyến đi miền Nam';
        tripDialogController.open();
        loadTrips();
    };

    var loadTrips = function () {
        if (!tripDialog || !tripDate || !tripDialogList) return;
        var date = tripDate.value;
        tripDialogStatus.textContent = 'Đang tải chuyến xe...';
        tripDialogList.innerHTML = '';

        fetch('LichTrinh.php?action=trips&route=' + encodeURIComponent(selectedRoute) + '&date=' + encodeURIComponent(date), {
            headers: { 'Accept': 'application/json' }
        })
            .then(function (response) {
                if (!response.ok) throw new Error('Không thể tải lịch chuyến');
                return response.json();
            })
            .then(function (data) {
                var trips = data.trips || [];
                tripDialogStatus.textContent = trips.length
                    ? trips.length + ' chuyến đang mở bán'
                    : 'Không có chuyến mở bán trong ngày này';

                tripDialogList.innerHTML = trips.map(function (trip) {
                    var routeName = trip.ten_tuyen
                        ? escapeHtml(trip.ten_tuyen)
                        : 'Bạc Liêu';
                    var remaining = Number(trip.so_ghe_con_trong || 0);
                    var fare = moneyFormatter.format(Number(trip.gia_ve || 0));
                    var departureDate = trip.ngay
                        ? escapeHtml(trip.ngay)
                        : escapeHtml(tripDate.value);
                    var rawSlug = String(trip.slug || selectedRoute || '');
                    var tripDirection = rawSlug.endsWith('-bac-lieu') ? 've' : 'di';
                    var bookingSlug = tripDirection === 've' ? rawSlug.replace(/-bac-lieu$/, '') : rawSlug;
                    var bookingParams = new URLSearchParams({
                        tuyen: bookingSlug,
                        chieu: tripDirection,
                        ngay: tripDate.value,
                        trip_id: String(trip.ma_chuyen || ''),
                        gio: String(trip.gio || ''),
                        loai: String(trip.loai || '')
                    });
                    return '<article class="trip-dialog-card">'
                        + '<div class="trip-dialog-card-route"><strong>' + routeName + '</strong><small>' + escapeHtml(trip.ten_loai_xe || '') + '</small></div>'
                        + '<div class="trip-dialog-card-time"><strong>' + departureDate + '</strong><small>Khởi hành lúc ' + escapeHtml(trip.gio || '') + '</small></div>'
                        + '<div><strong>' + fare + ' đ</strong><small>Còn ' + remaining + ' chỗ</small></div>'
                        + '<a class="btn btn-y btn-sm" href="DatVe.php?' + escapeHtml(bookingParams.toString()) + '">Đặt vé</a>'
                        + '</article>';
                }).join('');
            })
            .catch(function () {
                tripDialogStatus.textContent = 'Không thể tải lịch chuyến. Vui lòng thử lại.';
            });
    };

    var showAllTrips = document.getElementById('showAllTrips');
    if (showAllTrips) {
        showAllTrips.addEventListener('click', function () {
            openTripDialog('all', '', showAllTrips);
        });
    }

    document.querySelectorAll('.route-trip-button').forEach(function (button) {
        button.addEventListener('click', function () {
            openTripDialog(button.dataset.route, button.dataset.routeName, button);
        });
    });

    if (tripDate) tripDate.addEventListener('change', loadTrips);

})();
