(function () {
    'use strict';

    var routes = Array.isArray(window.TAI_NGUYEN_ROUTES) ? window.TAI_NGUYEN_ROUTES : [];
    var today = new Date();
    var state = {
        fromCity: 'Bạc Liêu',
        toCity: '',
        tripMode: 'oneway',
        returnDate: '',
        departDate: [
            today.getFullYear(),
            String(today.getMonth() + 1).padStart(2, '0'),
            String(today.getDate()).padStart(2, '0')
        ].join('-'),
        passengers: 1
    };

    function formatMoney(amount) {
        return Number(amount).toLocaleString('vi-VN') + 'đ';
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
        var normalized = name.toLowerCase();
        return routes.find(function (route) {
            return route.name.toLowerCase().indexOf(normalized) !== -1;
        });
    }

    function findRouteByCityName(name) {
        return findRouteByName(name);
    }

    function goToBooking(route) {
        if (!route) return;
        var params = new URLSearchParams();
        params.set('tuyen', route.slug);
        params.set('ngay', state.departDate);
        params.set('sl', String(state.passengers));
        if (route.selectedDeparture) params.set('gio', route.selectedDeparture);
        if (state.tripMode === 'roundtrip') {
            params.set('chieu', 'di');
            params.set('ve', state.returnDate);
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

    function renderTripsForRoute(route) {
        var container = document.getElementById('tripsListContainer');
        var count = document.getElementById('resultsCountNumber');
        var routeHeader = document.getElementById('resultsRouteHeader');
        if (!container || !route) return;

        routeHeader.textContent = 'Bạc Liêu ➔ ' + route.name;
        count.textContent = String(route.departures.length);
        container.innerHTML = '';

        if (!route.departures.length) {
            container.innerHTML = '<div style="padding:32px;text-align:center;background:#fff;border:1px dashed #cbd5e1;border-radius:12px;">Chưa có giờ khởi hành trong cơ sở dữ liệu cho tuyến này.</div>';
            return;
        }

        route.departures.forEach(function (departure) {
            var time = departure.substring(0, 5);
            var card = document.createElement('article');
            card.className = 'trip-card';
            card.dataset.departure = departure;
            card.dataset.route = route.slug;
            card.innerHTML =
                '<div class="trip-card-main">' +
                    '<div class="trip-info-left">' +
                        '<span class="trip-bus-type-tag">Ghế ngồi / Giường nằm</span>' +
                        '<div class="trip-timeline">' +
                            '<div class="timeline-point"><span class="time">' + escapeHtml(time) + '</span><span class="place">Bạc Liêu</span></div>' +
                            '<div class="timeline-duration-indicator"><span>' + escapeHtml(route.duration) + '</span><div class="timeline-bar"></div><span style="font-size:.75rem;color:#10b981">✓ Chạy thẳng</span></div>' +
                            '<div class="timeline-point" style="text-align:right"><span class="time">Theo lịch thực tế</span><span class="place">' + escapeHtml(route.name) + '</span></div>' +
                        '</div>' +
                    '</div>' +
                    '<div class="trip-action-right"><span class="trip-seat-availability">Giá từ ' + formatMoney(route.seatPrice) + '</span><button type="button" class="btn btn-primary btn-block btn-select-trip">Chọn chuyến</button></div>' +
                '</div>';
            card.querySelector('.btn-select-trip').addEventListener('click', function () {
                route.selectedDeparture = time;
                goToBooking(route);
            });
            container.appendChild(card);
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
            departInput.min = state.departDate;
            departInput.addEventListener('change', function () {
                state.departDate = departInput.value;
                var dateLabel = document.getElementById('departDateVal');
                if (dateLabel) dateLabel.textContent = departInput.value.split('-').reverse().join('/');
                var returnInput = document.getElementById('returnDateInput');
                if (returnInput) {
                    returnInput.min = state.departDate;
                    if (!returnInput.value || returnInput.value < state.departDate) returnInput.value = state.departDate;
                    state.returnDate = returnInput.value;
                }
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

        var swapButton = document.getElementById('btnSwapLocations');
        if (swapButton) {
            swapButton.addEventListener('click', function () {
                var route = findRouteByCityName(state.toCity);
                var params = new URLSearchParams({ chieu: 've' });
                if (route) params.set('tuyen', route.slug);
                window.location.href = 'DatVe.php?' + params.toString();
            });
        }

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

        var returnBox = document.getElementById('returnDateBox');
        var returnInput = document.getElementById('returnDateInput');
        var returnValue = document.getElementById('returnDateVal');
        if (returnInput) {
            returnInput.min = state.departDate;
            returnInput.value = state.departDate;
            state.returnDate = state.departDate;
        }
        document.querySelectorAll('input[name="tripMode"]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                state.tripMode = radio.value;
                var roundtrip = radio.value === 'roundtrip';
                if (returnBox) {
                    returnBox.style.opacity = roundtrip ? '1' : '0.5';
                    returnBox.style.pointerEvents = roundtrip ? 'auto' : 'none';
                }
            });
        });
        if (returnBox && returnInput) {
            var openReturnPicker = function () {
                var checkedMode = document.querySelector('input[name="tripMode"]:checked');
                if (!checkedMode || checkedMode.value !== 'roundtrip') {
                    showToast('Chọn “Khứ hồi” trước khi chọn ngày về.', 'error');
                    return;
                }
                if (typeof returnInput.showPicker === 'function') returnInput.showPicker();
                else returnInput.focus();
            };
            returnBox.addEventListener('click', openReturnPicker);
            returnBox.addEventListener('keydown', function (event) {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    openReturnPicker();
                }
            });
            returnInput.addEventListener('change', function () {
                if (!returnInput.value || returnInput.value < state.departDate) {
                    returnInput.value = state.departDate;
                }
                state.returnDate = returnInput.value;
                if (returnValue) returnValue.textContent = returnInput.value.split('-').reverse().join('/');
            });
        }

        var passengerField = document.getElementById('passengersField');
        var passengerValue = document.getElementById('passengersVal');
        var openPassengerPicker = function () {
            var answer = window.prompt('Nhập số khách (1 - 10):', String(state.passengers));
            if (answer === null) return;
            var count = parseInt(answer, 10);
            if (!Number.isInteger(count) || count < 1 || count > 10) {
                showToast('Số khách phải từ 1 đến 10.', 'error');
                return;
            }
            state.passengers = count;
            if (passengerValue) passengerValue.textContent = count + ' khách';
        };
        if (passengerField) {
            passengerField.addEventListener('click', openPassengerPicker);
            passengerField.addEventListener('keydown', function (event) {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    openPassengerPicker();
                }
            });
        }

        var searchButton = document.getElementById('btnMainSearch');
        if (searchButton) {
            searchButton.addEventListener('click', function () {
                var route = findRouteByCityName(state.toCity);
                if (route) {
                    goToBooking(route);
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
                    return (chip.dataset.sort === 'price-asc') ? 0 : (a.dataset.departure || '').localeCompare(b.dataset.departure || '');
                });
                cards.forEach(function (card) { container.appendChild(card); });
            });
        });

        var reset = document.getElementById('btnResetFilters');
        if (reset) {
            reset.addEventListener('click', function () {
                document.querySelectorAll('.filter-card input[type="checkbox"]').forEach(function (input) { input.checked = false; });
                var defaultRoute = routes.find(function (route) { return route.slug === 'tp-hcm'; }) || routes[0];
                if (defaultRoute) renderTripsForRoute(defaultRoute);
            });
        }

        document.querySelectorAll('input[name="filterTime"]').forEach(function (checkbox) {
            checkbox.addEventListener('change', function () {
                var container = document.getElementById('tripsListContainer');
                var selected = Array.from(document.querySelectorAll('input[name="filterTime"]:checked')).map(function (input) { return input.value; });
                if (!container) return;
                var shown = 0;
                Array.from(container.querySelectorAll('.trip-card')).forEach(function (card) {
                    var time = (card.dataset.departure || '00:00').substring(0, 5);
                    var hour = parseInt(time.substring(0, 2), 10);
                    var match = !selected.length ||
                        (selected.indexOf('early') !== -1 && hour < 6) ||
                        (selected.indexOf('morning') !== -1 && hour >= 6 && hour < 12) ||
                        (selected.indexOf('afternoon') !== -1 && hour >= 12 && hour < 18) ||
                        (selected.indexOf('night') !== -1 && hour >= 18);
                    card.hidden = !match;
                    if (match) shown++;
                });
                var count = document.getElementById('resultsCountNumber');
                if (count) count.textContent = String(shown);
            });
        });

        var defaultRoute = routes.find(function (route) { return route.slug === 'tp-hcm'; }) || routes[0];
        if (defaultRoute) renderTripsForRoute(defaultRoute);
    });
})();

/* ===== Carousel cho Tour du lịch và Ưu đãi ===== */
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
            document.querySelectorAll('[data-tour-detail]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var title = button.getAttribute('data-tour-title') || '';
                    var image = button.getAttribute('data-tour-image') || '';
                    var duration = button.getAttribute('data-tour-duration') || '';
                    var places = button.getAttribute('data-tour-places') || '';
                    var vehicles = button.getAttribute('data-tour-vehicles') || '';
                    var details = button.getAttribute('data-tour-details') || '';
                    var route = button.getAttribute('data-tour-route') || '';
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
                    bookingLink.href = 'DatVe.php?tuyen=' + encodeURIComponent(route) + '&tour=' + encodeURIComponent(tourSlug);

                    if (typeof tourDialog.showModal === 'function') tourDialog.showModal();
                    else tourDialog.setAttribute('open', '');
                });
            });

            var closeDialog = function () {
                if (typeof tourDialog.close === 'function') tourDialog.close();
                else tourDialog.removeAttribute('open');
            };
            document.querySelectorAll('[data-tour-dialog-close]').forEach(function (button) {
                button.addEventListener('click', closeDialog);
            });
            tourDialog.addEventListener('click', function (event) {
                if (event.target === tourDialog) closeDialog();
            });
        }
    });
})();
