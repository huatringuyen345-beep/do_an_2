(function () {
    'use strict';

    var routes = Array.isArray(window.TAI_NGUYEN_ROUTES) ? window.TAI_NGUYEN_ROUTES : [];
    var today = new Date();
    today.setHours(0, 0, 0, 0);
    var minDateStr = [
        today.getFullYear(),
        String(today.getMonth() + 1).padStart(2, '0'),
        String(today.getDate()).padStart(2, '0')
    ].join('-');
    var initialDateEl = document.getElementById('departDateInput');
    var state = {
        toCity: '',
        departDate: (initialDateEl && initialDateEl.value) ? initialDateEl.value : minDateStr
    };
    var selectedRoute = null;
    var lastSelectedRoute = null;
    var tripRequestId = 0;

    function formatMoney(amount) {
        return Number(amount).toLocaleString('vi-VN') + 'đ';
    }

    function formatDuration(minutes) {
        var totalMinutes = Number(minutes) || 0;
        var hours = Math.floor(totalMinutes / 60);
        var remainingMinutes = totalMinutes % 60;
        if (hours && remainingMinutes) return hours + ' giờ ' + remainingMinutes + ' phút';
        if (hours) return hours + ' giờ';
        return remainingMinutes + ' phút';
    }

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, function (character) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            }[character];
        });
    }

    function findRouteByName(name) {
        var normalized = String(name || '').toLowerCase();
        return routes.find(function (route) {
            return route.name.toLowerCase().indexOf(normalized) !== -1;
        });
    }

    function goToBooking(route, trip) {
        if (!route) return;
        var params = new URLSearchParams();
        params.set('tuyen', route.slug);
        params.set('ngay', state.departDate);
        if (trip) {
            params.set('trip_id', String(trip.ma_chuyen));
            params.set('gio', trip.gio);
            params.set('loai', trip.loai);
        }
        window.location.href = 'DatVe.php?' + params.toString();
    }

    function showToast(message, type) {
        var toast = document.getElementById('toastNotice');
        var text = document.getElementById('toastMessage');
        if (!toast || !text) return;
        text.textContent = message;
        toast.className = 'toast-notice show ' + (type || 'success');
        window.setTimeout(function () { toast.classList.remove('show'); }, 3000);
    }

    function scrollToResults() {
        var section = document.getElementById('tripResultsSection');
        if (section) section.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function applyTimeFilters() {
        var container = document.getElementById('tripsListContainer');
        var count = document.getElementById('resultsCountNumber');
        if (!container) return;
        var selected = Array.from(document.querySelectorAll('input[name="filterTime"]:checked')).map(function (input) {
            return input.value;
        });
        var direction = document.getElementById('filterDirection');
        var vehicle = document.getElementById('filterVehicle');
        var selectedDirection = direction ? direction.value : 'all';
        var selectedVehicle = vehicle ? vehicle.value : 'all';
        var shown = 0;
        Array.from(container.querySelectorAll('.trip-card')).forEach(function (card) {
            var time = (card.dataset.departure || '00:00').substring(0, 5);
            var hour = parseInt(time.substring(0, 2), 10);
            var matchesTime = !selected.length
                || (selected.indexOf('early') !== -1 && hour < 6)
                || (selected.indexOf('morning') !== -1 && hour >= 6 && hour < 12)
                || (selected.indexOf('afternoon') !== -1 && hour >= 12 && hour < 18)
                || (selected.indexOf('night') !== -1 && hour >= 18);
            var matchesDirection = selectedDirection === 'all'
                || card.dataset.direction === selectedDirection;
            var matchesVehicle = selectedVehicle === 'all'
                || card.dataset.vehicle === selectedVehicle;
            var matches = matchesTime && matchesDirection && matchesVehicle;
            card.hidden = !matches;
            if (matches) shown++;
        });
        if (count) count.textContent = String(shown);
    }

    function renderTripsForRoute(route) {
        var container = document.getElementById('tripsListContainer');
        var count = document.getElementById('resultsCountNumber');
        var routeHeader = document.getElementById('resultsRouteHeader');
        var allSouthernRoutes = route === 'all';
        if (!container || (!route && !allSouthernRoutes)) return;

        if (!allSouthernRoutes) lastSelectedRoute = route;
        selectedRoute = allSouthernRoutes ? 'all' : route;
        var currentRequestId = ++tripRequestId;
        if (routeHeader) {
            routeHeader.textContent = allSouthernRoutes
                ? 'Tất cả chuyến miền Nam'
                : 'Bạc Liêu ➔ ' + route.name;
        }
        var showSouthernTripsButton = document.getElementById('showSouthernTrips');
        if (showSouthernTripsButton) {
            showSouthernTripsButton.textContent = allSouthernRoutes
                ? 'Quay lại tuyến đang chọn'
                : 'Hiển thị danh sách chuyến đi';
            showSouthernTripsButton.setAttribute('aria-pressed', allSouthernRoutes ? 'true' : 'false');
        }
        if (count) count.textContent = '0';
        container.setAttribute('aria-busy', 'true');
        container.innerHTML = '<p class="empty">Đang tải lịch chuyến đã được lên lịch...</p>';

        var params = new URLSearchParams({
            route: allSouthernRoutes ? 'all' : route.slug,
            date: state.departDate
        });
        fetch('ChuyenXe.php?' + params.toString(), {
            headers: { Accept: 'application/json' }
        }).then(function (response) {
            if (!response.ok) throw new Error('Trip schedule request failed.');
            return response.json();
        }).then(function (payload) {
            if (currentRequestId !== tripRequestId) return;
            if (!Array.isArray(payload.trips)) throw new Error('Trip schedule response is invalid.');
            container.innerHTML = '';
            if (!payload.trips.length) {
                container.setAttribute('aria-busy', 'false');
                container.innerHTML = '<div class="empty" role="status">Chưa có chuyến được lên lịch còn chỗ cho ngày này. Hãy chọn ngày khác hoặc liên hệ <a href="HoTro.php">bộ phận hỗ trợ</a>.</div>';
                if (count) count.textContent = '0';
                return;
            }

            payload.trips.forEach(function (trip) {
                var time = String(trip.gio || '').substring(0, 5);
                var tripRoute = route;
                if (allSouthernRoutes) {
                    var matchingRoute = routes.find(function (item) { return item.slug === trip.slug; });
                    var routeParts = String(trip.ten_tuyen || '').split(' - ');
                    tripRoute = matchingRoute || {
                        slug: trip.slug,
                        name: routeParts.slice(1).join(' - ') || trip.ten_tuyen,
                        duration: formatDuration(trip.thoi_gian_phut)
                    };
                }
                if (!tripRoute) return;
                var tripDirection = String(trip.slug || '').endsWith('-bac-lieu') ? 've' : 'di';
                var bookingRouteSlug = tripDirection === 've'
                    ? String(trip.slug || '').replace(/-bac-lieu$/, '')
                    : String(trip.slug || tripRoute.slug || '');
                var bookingParams = new URLSearchParams({
                    tuyen: bookingRouteSlug,
                    ngay: state.departDate,
                    trip_id: String(trip.ma_chuyen),
                    gio: time,
                    loai: trip.loai || '',
                    chieu: tripDirection
                });
                var card = document.createElement('article');
                card.className = 'trip-card';
                card.dataset.departure = time;
                card.dataset.route = tripRoute.slug;
                card.dataset.price = String(trip.gia_ve);
                card.dataset.direction = String(trip.slug || '').endsWith('-bac-lieu') ? 've' : 'di';
                card.dataset.vehicle = trip.loai || '';
                card.tabIndex = 0;
                card.setAttribute('role', 'link');
                card.setAttribute('aria-label', 'Chọn chuyến ' + time + ' đi ' + (tripRoute.name || ''));
                card.innerHTML =
                    '<div class="trip-card-main">' +
                        '<div class="trip-info-left">' +
                            (allSouthernRoutes ? '<strong class="trip-route-label">' + escapeHtml(trip.ten_tuyen) + '</strong>' : '') +
                            '<span class="trip-bus-type-tag">' + escapeHtml(trip.ten_loai_xe) + '</span>' +
                            '<div class="trip-timeline">' +
                                '<div class="timeline-point"><span class="time">' + escapeHtml(time) + '</span><span class="place">' + escapeHtml(trip.diem_di || 'Bạc Liêu') + '</span></div>' +
                                '<div class="timeline-duration-indicator"><span>' + escapeHtml(tripRoute.duration) + '</span><div class="timeline-bar"></div><span style="font-size:.75rem;color:#10b981">✓ Chạy thẳng</span></div>' +
                                '<div class="timeline-point" style="text-align:right"><span class="time">Còn ' + Number(trip.so_ghe_con_trong) + ' chỗ</span><span class="place">' + escapeHtml(trip.diem_den || tripRoute.name) + '</span></div>' +
                            '</div>' +
                        '</div>' +
                        '<div class="trip-action-right"><span class="trip-seat-availability">' + formatMoney(trip.gia_ve) + ' / vé</span><a class="btn btn-primary btn-block btn-select-trip" href="DatVe.php?' + escapeHtml(bookingParams.toString()) + '">Chọn chuyến</a></div>' +
                    '</div>';
                card.addEventListener('click', function (event) {
                    if (event.target.closest('a, button')) return;
                    window.location.href = 'DatVe.php?' + bookingParams.toString();
                });
                card.addEventListener('keydown', function (event) {
                    if (event.key !== 'Enter' && event.key !== ' ') return;
                    event.preventDefault();
                    window.location.href = 'DatVe.php?' + bookingParams.toString();
                });
                container.appendChild(card);
            });
            container.setAttribute('aria-busy', 'false');
            applyTimeFilters();
        }).catch(function () {
            if (currentRequestId !== tripRequestId) return;
            container.setAttribute('aria-busy', 'false');
            container.innerHTML = '<p class="empty" role="alert">Không tải được lịch chuyến. Vui lòng thử lại sau.</p>';
            if (count) count.textContent = '0';
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('a[href^="#"]').forEach(function (anchor) {
            anchor.addEventListener('click', function (event) {
                var target = document.querySelector(anchor.getAttribute('href'));
                if (target) {
                    event.preventDefault();
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });

        var departInput = document.getElementById('departDateInput');
        if (departInput) {
            departInput.value = state.departDate;
            departInput.min = minDateStr;
            var maxDate = new Date(today.getTime());
            maxDate.setDate(maxDate.getDate() + 15);
            departInput.max = [
                maxDate.getFullYear(),
                String(maxDate.getMonth() + 1).padStart(2, '0'),
                String(maxDate.getDate()).padStart(2, '0')
            ].join('-');
            departInput.addEventListener('change', function () {
                state.departDate = departInput.value;
                var dateLabel = document.getElementById('departDateVal');
                if (dateLabel) dateLabel.textContent = departInput.value.split('-').reverse().join('/');
                var sidebarDate = document.getElementById('filterTripDate');
                if (sidebarDate) sidebarDate.value = departInput.value;
                if (selectedRoute) renderTripsForRoute(selectedRoute);
            });
            var departBox = document.getElementById('fieldBoxDepart');
            if (departBox) {
                var openDatePicker = function () {
                    if (typeof departInput.showPicker === 'function') departInput.showPicker();
                    else departInput.focus();
                };
                departBox.addEventListener('click', openDatePicker);
                departBox.addEventListener('keydown', function (event) {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        openDatePicker();
                    }
                });
            }
        }
        var selectedCity = document.getElementById('toCityVal');
        if (selectedCity) state.toCity = selectedCity.textContent.trim();

        var tripSearchPanel = document.getElementById('tripSearchPanel');
        var siteSearchForm = document.getElementById('siteSearchForm');
        document.querySelectorAll('.search-mode-btn').forEach(function (button) {
            button.addEventListener('click', function () {
                var contentMode = button.dataset.searchMode === 'content';
                document.querySelectorAll('.search-mode-btn').forEach(function (modeButton) {
                    var isSelected = modeButton === button;
                    modeButton.classList.toggle('active', isSelected);
                    modeButton.setAttribute('aria-pressed', String(isSelected));
                });
                if (tripSearchPanel) tripSearchPanel.hidden = contentMode;
                if (siteSearchForm) {
                    siteSearchForm.hidden = !contentMode;
                    if (contentMode) {
                        var contentInput = document.getElementById('siteSearchQuery');
                        if (contentInput) contentInput.focus();
                    }
                }
            });
        });

        document.querySelectorAll('.search-tab-btn').forEach(function (button) {
            button.addEventListener('click', function () {
                document.querySelectorAll('.search-tab-btn').forEach(function (item) { item.classList.remove('active'); });
                if (button.dataset.tab === 'parcel') {
                    window.location.href = 'DatDichVu.php?service=van_chuyen_hang';
                } else if (button.dataset.tab === 'rent') {
                    window.location.href = 'LienHe.php';
                } else {
                    button.classList.add('active');
                }
            });
        });

        var searchButton = document.getElementById('btnMainSearch');
        if (searchButton) {
            searchButton.addEventListener('click', function () {
                var route = findRouteByName(state.toCity);
                if (route) {
                    renderTripsForRoute(route);
                    scrollToResults();
                } else {
                    showToast('Không tìm thấy tuyến trong cơ sở dữ liệu.', 'error');
                }
            });
        }

        document.querySelectorAll('.quick-tag-pill').forEach(function (pill) {
            pill.addEventListener('click', function () {
                var route = routes.find(function (item) { return item.slug === pill.dataset.routeSlug; });
                if (route) goToBooking(route);
            });
        });

        var modal = document.getElementById('cityModal');
        var modalTitle = document.getElementById('cityModalTitle');
        var cityList = document.getElementById('cityModalList');
        var searchInput = document.getElementById('citySearchInput');
        function renderCities(query) {
            if (!cityList) return;
            cityList.innerHTML = '';
            routes.filter(function (route) {
                return !query || route.name.toLowerCase().indexOf(query.toLowerCase()) !== -1;
            }).forEach(function (route) {
                var item = document.createElement('button');
                item.type = 'button';
                item.className = 'city-pick-item';
                item.textContent = route.name;
                item.addEventListener('click', function () {
                    state.toCity = route.name;
                    var label = document.getElementById('toCityVal');
                    if (label) label.textContent = route.name;
                    renderTripsForRoute(route);
                    modal.classList.remove('open');
                    scrollToResults();
                });
                cityList.appendChild(item);
            });
        }

        var fieldTo = document.getElementById('fieldBoxTo');
        if (fieldTo && modal) {
            fieldTo.addEventListener('click', function () {
                modalTitle.textContent = 'Chọn điểm đến';
                renderCities('');
                searchInput.value = '';
                modal.classList.add('open');
            });
        }

        var closeModal = document.getElementById('closeCityModal');
        if (closeModal) closeModal.addEventListener('click', function () { modal.classList.remove('open'); });
        if (searchInput) searchInput.addEventListener('input', function () { renderCities(searchInput.value); });
        if (modal) modal.addEventListener('click', function (event) { if (event.target === modal) modal.classList.remove('open'); });

        document.querySelectorAll('.sort-chip').forEach(function (chip) {
            chip.addEventListener('click', function () {
                document.querySelectorAll('.sort-chip').forEach(function (item) { item.classList.remove('active'); });
                chip.classList.add('active');
                var container = document.getElementById('tripsListContainer');
                if (!container) return;
                var cards = Array.from(container.querySelectorAll('.trip-card'));
                cards.sort(function (a, b) {
                    return chip.dataset.sort === 'price-asc'
                        ? Number(a.dataset.price || 0) - Number(b.dataset.price || 0)
                        : (a.dataset.departure || '').localeCompare(b.dataset.departure || '');
                });
                cards.forEach(function (card) { container.appendChild(card); });
            });
        });

        var reset = document.getElementById('btnResetFilters');
        if (reset) {
            reset.addEventListener('click', function () {
                document.querySelectorAll('.filter-card input[type="checkbox"]').forEach(function (input) { input.checked = false; });
                document.querySelectorAll('.filter-card select').forEach(function (select) {
                    if (select.id !== 'filterOrigin') select.value = select.id === 'filterDestination' ? 'tp-hcm' : 'all';
                });
                var filterDate = document.getElementById('filterTripDate');
                if (filterDate) {
                    filterDate.value = state.departDate;
                    var departInput = document.getElementById('departDateInput');
                    if (departInput) departInput.value = state.departDate;
                }
                var defaultRoute = routes.find(function (route) { return route.slug === 'tp-hcm'; }) || routes[0];
                if (defaultRoute) renderTripsForRoute(defaultRoute);
            });
        }

        document.querySelectorAll('input[name="filterTime"]').forEach(function (checkbox) {
            checkbox.addEventListener('change', function () {
                applyTimeFilters();
            });
        });

        var filterDirection = document.getElementById('filterDirection');
        if (filterDirection) filterDirection.addEventListener('change', applyTimeFilters);
        var filterVehicle = document.getElementById('filterVehicle');
        if (filterVehicle) filterVehicle.addEventListener('change', applyTimeFilters);

        var filterDestination = document.getElementById('filterDestination');
        if (filterDestination) {
            filterDestination.addEventListener('change', function () {
                if (filterDestination.value === 'all') {
                    renderTripsForRoute('all');
                    return;
                }
                var route = routes.find(function (item) { return item.slug === filterDestination.value; });
                if (route) {
                    state.toCity = route.name;
                    var topDestination = document.getElementById('toCityVal');
                    if (topDestination) topDestination.textContent = route.name;
                    renderTripsForRoute(route);
                }
            });
        }

        var filterTripDate = document.getElementById('filterTripDate');
        if (filterTripDate) {
            filterTripDate.addEventListener('change', function () {
                state.departDate = filterTripDate.value;
                var departInput = document.getElementById('departDateInput');
                var dateLabel = document.getElementById('departDateVal');
                if (departInput) departInput.value = state.departDate;
                if (dateLabel) dateLabel.textContent = state.departDate.split('-').reverse().join('/');
                if (selectedRoute) renderTripsForRoute(selectedRoute);
            });
        }

        var defaultRoute = routes.find(function (route) { return route.slug === 'tp-hcm'; }) || routes[0];
        if (defaultRoute) renderTripsForRoute(defaultRoute);

        var showSouthernTripsButton = document.getElementById('showSouthernTrips');
        if (showSouthernTripsButton) {
            showSouthernTripsButton.addEventListener('click', function () {
                if (selectedRoute === 'all') {
                    var routeToRestore = lastSelectedRoute || routes.find(function (route) {
                        return route.slug === 'tp-hcm';
                    }) || routes[0];
                    if (routeToRestore) renderTripsForRoute(routeToRestore);
                } else {
                    renderTripsForRoute('all');
                }
            });
        }
    });
})();

/* ===== Carousel cho tuyến đường, tour du lịch và ưu đãi ===== */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-carousel]').forEach(function (carousel) {
            var track = carousel.querySelector('.carousel-track');
            if (!track) return;

            var scrollByOneCard = function (direction) {
                var card = track.firstElementChild;
                var distance = card ? card.getBoundingClientRect().width + 18 : 320;
                track.scrollBy({ left: distance * direction, behavior: 'smooth' });
            };

            var previous = carousel.querySelector('[data-carousel-prev]');
            var next = carousel.querySelector('[data-carousel-next]');
            if (previous) previous.addEventListener('click', function () { scrollByOneCard(-1); });
            if (next) next.addEventListener('click', function () { scrollByOneCard(1); });

            var updateArrows = function () {
                var canScroll = track.scrollWidth > track.clientWidth + 8;
                if (previous) previous.hidden = !canScroll;
                if (next) next.hidden = !canScroll;
            };
            updateArrows();
            window.addEventListener('resize', updateArrows);
        });

        document.querySelectorAll('[data-route-carousel] .carousel-track').forEach(function (track) {
            var pointerId = null;
            var pointerStartX = 0;
            var scrollStart = 0;
            var dragged = false;
            var suppressClick = false;
            var suppressClickTimer = null;

            track.addEventListener('pointerdown', function (event) {
                if (event.pointerType !== 'mouse' || event.button !== 0) return;
                window.clearTimeout(suppressClickTimer);
                suppressClick = false;
                pointerId = event.pointerId;
                pointerStartX = event.clientX;
                scrollStart = track.scrollLeft;
                dragged = false;
            });

            document.addEventListener('pointermove', function (event) {
                if (event.pointerId !== pointerId) return;
                var distance = event.clientX - pointerStartX;
                if (Math.abs(distance) > 6) {
                    dragged = true;
                    track.classList.add('is-dragging');
                    track.scrollLeft = scrollStart - distance;
                    event.preventDefault();
                }
            });

            var finishDrag = function (event) {
                if (event.pointerId !== pointerId) return;
                pointerId = null;
                track.classList.remove('is-dragging');
                if (dragged) {
                    suppressClick = true;
                    suppressClickTimer = window.setTimeout(function () {
                        suppressClick = false;
                        dragged = false;
                    }, 250);
                }
            };
            document.addEventListener('pointerup', finishDrag);
            document.addEventListener('pointercancel', finishDrag);

            track.addEventListener('click', function (event) {
                if (suppressClick && event.detail > 0) {
                    event.preventDefault();
                    event.stopPropagation();
                    window.clearTimeout(suppressClickTimer);
                    suppressClick = false;
                    dragged = false;
                }
            }, true);
            track.addEventListener('dragstart', function (event) { event.preventDefault(); });
        });

        var routePreviewDialog = document.getElementById('routePreviewDialog');
        if (routePreviewDialog) {
            var routeDialogScrollPosition = 0;
            var routePreviewImage = document.getElementById('routePreviewImage');
            var routePreviewBooking = document.getElementById('routePreviewBooking');

            document.querySelectorAll('[data-route-preview]').forEach(function (button) {
                button.addEventListener('click', function () {
                    routeDialogScrollPosition = window.scrollY;
                    var name = button.getAttribute('data-route-name') || '';
                    var image = button.getAttribute('data-route-image') || '';
                    var distance = button.getAttribute('data-route-km') || '0';
                    var duration = button.getAttribute('data-route-duration') || '';
                    var times = button.getAttribute('data-route-times') || '';
                    var price = button.getAttribute('data-route-price') || 'Liên hệ';
                    var slug = button.getAttribute('data-route-slug') || '';

                    document.getElementById('routePreviewTitle').textContent = 'Bạc Liêu đi ' + name;
                    document.getElementById('routePreviewSummary').textContent =
                        'Xem thông tin tham khảo trước khi chọn đặt vé. Giờ chạy và giá vé có thể thay đổi theo ngày đi.';
                    document.getElementById('routePreviewDistance').textContent = distance + ' km';
                    document.getElementById('routePreviewDuration').textContent = duration;
                    document.getElementById('routePreviewTimes').textContent =
                        times || 'Chưa có giờ tham khảo. Chọn ngày đi để xem lịch chuyến.';
                    document.getElementById('routePreviewPrice').textContent = price;

                    if (image) {
                        routePreviewImage.src = image;
                        routePreviewImage.alt = 'Hình ảnh tuyến Bạc Liêu đi ' + name;
                        routePreviewImage.hidden = false;
                    } else {
                        routePreviewImage.removeAttribute('src');
                        routePreviewImage.alt = '';
                        routePreviewImage.hidden = true;
                    }
                    routePreviewBooking.href = 'DatVe.php?tuyen=' + encodeURIComponent(slug);

                    if (typeof routePreviewDialog.showModal === 'function') routePreviewDialog.showModal();
                    else routePreviewDialog.setAttribute('open', '');
                });
            });

            var closeRoutePreview = function () {
                if (typeof routePreviewDialog.close === 'function') routePreviewDialog.close();
                else {
                    routePreviewDialog.removeAttribute('open');
                    window.scrollTo(0, routeDialogScrollPosition);
                }
            };
            routePreviewDialog.addEventListener('close', function () {
                var scrollPosition = routeDialogScrollPosition;
                window.requestAnimationFrame(function () {
                    window.scrollTo(0, scrollPosition);
                });
            });
            routePreviewDialog.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    event.preventDefault();
                    closeRoutePreview();
                }
            });
            document.querySelectorAll('[data-route-preview-close]').forEach(function (button) {
                button.addEventListener('click', closeRoutePreview);
            });
            routePreviewDialog.addEventListener('click', function (event) {
                if (event.target === routePreviewDialog) closeRoutePreview();
            });
        }

        document.querySelectorAll('.tour-card').forEach(function (card) {
            var openCard = function () {
                var titleButton = card.querySelector('.tour-title-button');
                if (titleButton) titleButton.click();
            };

            card.addEventListener('click', function (event) {
                if (event.target.closest('button, a')) return;
                openCard();
            });
            card.addEventListener('keydown', function (event) {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    openCard();
                }
            });
        });

        document.querySelectorAll('.offer-card').forEach(function (card) {
            var openOffer = function () {
                var link = card.querySelector('.offer-link');
                if (link) window.location.href = link.href;
            };
            card.addEventListener('click', function (event) {
                if (event.target.closest('a, button')) return;
                openOffer();
            });
            card.addEventListener('keydown', function (event) {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    openOffer();
                }
            });
        });
    });
})();

/* ===== Làm mới trang chủ: tab nhóm tour + nhãn thứ của ngày đi ===== */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        var tabs = document.querySelectorAll('.tour-tab');
        var panels = document.querySelectorAll('.tour-group');
        if (tabs.length && panels.length) {
            var showGroup = function (index) {
                tabs.forEach(function (tab) {
                    var active = tab.getAttribute('data-tour-group') === index;
                    tab.classList.toggle('is-active', active);
                    tab.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                panels.forEach(function (panel) {
                    panel.hidden = panel.getAttribute('data-tour-panel') !== index;
                });
            };
            tabs.forEach(function (tab) {
                tab.addEventListener('click', function () { showGroup(tab.getAttribute('data-tour-group')); });
            });
            showGroup('0');
        }

        var input = document.getElementById('departDateInput');
        var sub = document.getElementById('departDateSub');
        if (input && sub) {
            var names = ['Chủ nhật', 'Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7'];
            input.addEventListener('change', function () {
                var parts = input.value.split('-');
                if (parts.length !== 3) return;
                var date = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
                sub.textContent = names[date.getDay()] + ', ' + parts.reverse().join('/');
            });
        }

        var tourDialog = document.getElementById('tourDetailDialog');
        if (tourDialog) {
            var dialogScrollPosition = 0;
            document.querySelectorAll('[data-tour-detail]').forEach(function (button) {
                button.addEventListener('click', function () {
                    dialogScrollPosition = window.scrollY;
                    var title = button.getAttribute('data-tour-title') || '';
                    var image = button.getAttribute('data-tour-image') || '';
                    var duration = button.getAttribute('data-tour-duration') || '';
                    var places = button.getAttribute('data-tour-places') || '';
                    var vehicles = button.getAttribute('data-tour-vehicles') || '';
                    var details = button.getAttribute('data-tour-details') || '';
                    var tourSlug = button.getAttribute('data-tour-slug') || '';

                    document.getElementById('tourDetailTitle').textContent = title;
                    document.getElementById('tourDetailDescription').textContent = details;
                    document.getElementById('tourDetailPlaces').textContent = places;
                    document.getElementById('tourDetailVehicles').textContent = vehicles;
                    document.getElementById('tourDetailDuration').textContent = duration;
                    document.getElementById('tourDetailDuration').hidden = !duration;
                    document.getElementById('tourDetailVehiclesRow').hidden = !vehicles;

                    var detailImage = document.getElementById('tourDetailImage');
                    detailImage.src = image;
                    detailImage.alt = 'Hình ảnh hành trình ' + title;

                    var bookingLink = document.getElementById('tourDetailBooking');
                    bookingLink.href = 'TourCombo.php?tour=' + encodeURIComponent(tourSlug);

                    if (typeof tourDialog.showModal === 'function') tourDialog.showModal();
                    else tourDialog.setAttribute('open', '');
                });
            });

            var closeDialog = function () {
                if (typeof tourDialog.close === 'function') tourDialog.close();
                else {
                    tourDialog.removeAttribute('open');
                    window.scrollTo(0, dialogScrollPosition);
                }
            };
            tourDialog.addEventListener('close', function () {
                var scrollPosition = dialogScrollPosition;
                window.requestAnimationFrame(function () {
                    window.scrollTo(0, scrollPosition);
                });
            });
            document.querySelectorAll('[data-tour-dialog-close]').forEach(function (button) {
                button.addEventListener('click', function (event) {
                    event.preventDefault();
                    event.stopPropagation();
                    closeDialog();
                });
            });
            tourDialog.addEventListener('click', function (event) {
                if (event.target === tourDialog) closeDialog();
            });
        }
    });
})();
