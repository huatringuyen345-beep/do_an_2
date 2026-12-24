(function () {
    'use strict';

    var requestForm = document.querySelector('.combo-request-form');
    if (requestForm) {
        requestForm.addEventListener('submit', function (event) {
            var submitButton = event.submitter
                ? event.submitter.matches('[data-submit-state]') ? event.submitter : null
                : requestForm.querySelector('[data-submit-state]');
            if (!submitButton || submitButton.disabled) return;
            submitButton.disabled = true;
            submitButton.classList.add('is-submitting');
            submitButton.setAttribute('aria-busy', 'true');
            var submitLabel = submitButton.querySelector('[data-submit-label]');
            if (submitLabel) submitLabel.textContent = 'Đang gửi yêu cầu…';
        });
    }

    var cards = document.querySelectorAll('[data-tour-combo-card]');
    var dialog = document.getElementById('comboDetailDialog');
    var titleElement = document.getElementById('comboDetailTitle');
    var imageElement = document.getElementById('comboDetailImage');
    var nightsElement = document.getElementById('comboDetailNights');
    var hotelElement = document.getElementById('comboDetailHotel');
    var descriptionElement = document.getElementById('comboDetailDescription');
    var routesElement = document.getElementById('comboDetailRoutes');
    var stopsElement = document.getElementById('comboDetailStops');
    var priceElement = document.getElementById('comboDetailPrice');
    var chooseElement = document.getElementById('comboDetailChoose');

    function openDetail(card) {
        if (!dialog) {
            return;
        }

        var title = card.querySelector('.combo-card-title');
        var image = card.querySelector('.combo-card-media img');
        var routes = card.querySelector('.combo-route-pair');
        var stops = card.querySelector('.combo-stops');
        var slug = card.getAttribute('data-combo-slug') || '';

        if (titleElement) {
            titleElement.textContent = title ? title.textContent : '';
        }
        if (imageElement) {
            imageElement.src = image ? image.src : '';
            imageElement.alt = title ? title.textContent : 'Hình ảnh gói du lịch';
        }
        if (nightsElement) {
            nightsElement.textContent = card.getAttribute('data-combo-duration') || '';
        }
        if (hotelElement) {
            hotelElement.textContent = card.getAttribute('data-combo-hotel') || '';
        }
        if (descriptionElement) {
            descriptionElement.textContent = card.getAttribute('data-combo-description') || '';
        }
        if (routesElement) {
            routesElement.innerHTML = routes ? routes.outerHTML : '';
        }
        if (stopsElement) {
            stopsElement.innerHTML = stops ? stops.outerHTML : '';
        }
        if (priceElement) {
            priceElement.textContent = card.getAttribute('data-combo-price') || '';
        }
        if (chooseElement) {
            chooseElement.href = 'TourCombo.php?tour=' + encodeURIComponent(slug) + '#request-form';
        }

        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        } else {
            dialog.setAttribute('open', '');
        }
    }

    function closeDetail() {
        if (!dialog) {
            return;
        }
        if (typeof dialog.close === 'function') {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
        }
    }

    // Đóng hộp chi tiết trước để trang cuộn được xuống biểu mẫu.
    if (chooseElement) {
        chooseElement.addEventListener('click', closeDetail);
    }

    document.querySelectorAll('[data-combo-detail-close]').forEach(function (button) {
        button.addEventListener('click', closeDetail);
    });

    if (dialog) {
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                closeDetail();
            }
        });
    }

    cards.forEach(function (card) {
        card.setAttribute('tabindex', '0');
        var cardTitle = card.querySelector('.combo-card-title');
        card.setAttribute('aria-label', 'Xem chi tiết tour: ' + (cardTitle ? cardTitle.textContent : ''));

        card.addEventListener('click', function (event) {
            if (event.target.closest('a, button, input, select, textarea')) {
                return;
            }
            openDetail(card);
        });

        card.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                openDetail(card);
            }
        });

        var detailButton = card.querySelector('[data-combo-detail]');
        if (detailButton) {
            detailButton.addEventListener('click', function () {
                openDetail(card);
            });
        }
    });

    if (window.location.hash === '#request-form') {
        window.requestAnimationFrame(function () {
            var requestForm = document.getElementById('request-form');
            if (requestForm) {
                requestForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    }

    var estimate = document.querySelector('[data-estimate]');
    var guestsInput = document.getElementById('comboGuests');
    var vehicleSelect = document.getElementById('comboVehicle');
    var vehicleUnitSelect = document.getElementById('comboVehicleUnit');
    if (vehicleSelect && vehicleUnitSelect) {
        function syncVehicleUnits() {
            var vehicleType = vehicleSelect.value;
            var selectedStillVisible = false;
            var firstVisibleOption = null;
            vehicleUnitSelect.querySelectorAll('option[data-vehicle-type]').forEach(function (option) {
                var visible = option.getAttribute('data-vehicle-type') === vehicleType;
                option.hidden = !visible;
                option.disabled = !visible;
                if (visible && !firstVisibleOption) {
                    firstVisibleOption = option;
                }
                if (visible && option.value === vehicleUnitSelect.value) {
                    selectedStillVisible = true;
                }
            });
            if (!selectedStillVisible) {
                vehicleUnitSelect.value = firstVisibleOption ? firstVisibleOption.value : '';
            }
        }
        vehicleSelect.addEventListener('change', syncVehicleUnits);
        syncVehicleUnits();
    }

    var tourCatalog = document.querySelector('.tour-catalog');
    if (tourCatalog) {
        var regionFilter = document.getElementById('tourRegionFilter');
        var starsFilter = document.getElementById('tourStarsFilter');
        var catalogStatus = document.getElementById('tourCatalogStatus');
        var emptyCatalogMessage = tourCatalog.querySelector('[data-tour-catalog-empty]');
        var catalogCards = tourCatalog.querySelectorAll('[data-catalog-tour]');
        var resetFiltersButton = tourCatalog.querySelector('[data-tour-filter-reset]');

        function filterTourCatalog() {
            var selectedRegion = regionFilter ? regionFilter.value : '';
            var selectedStars = starsFilter ? starsFilter.value : '';
            var visibleCount = 0;

            catalogCards.forEach(function (card) {
                var matchesRegion = !selectedRegion || card.getAttribute('data-tour-region') === selectedRegion;
                var matchesStars = !selectedStars || card.getAttribute('data-tour-stars') === selectedStars;
                var visible = matchesRegion && matchesStars;
                card.hidden = !visible;
                if (visible) visibleCount += 1;
            });

            if (catalogStatus) {
                catalogStatus.textContent = 'Đang hiển thị ' + visibleCount + ' / ' + catalogCards.length + ' tour.';
            }
            if (emptyCatalogMessage) {
                emptyCatalogMessage.hidden = visibleCount > 0;
            }
        }

        if (regionFilter) regionFilter.addEventListener('change', filterTourCatalog);
        if (starsFilter) starsFilter.addEventListener('change', filterTourCatalog);
        if (resetFiltersButton) {
            resetFiltersButton.addEventListener('click', function () {
                if (regionFilter) regionFilter.value = '';
                if (starsFilter) starsFilter.value = '';
                filterTourCatalog();
            });
        }
        filterTourCatalog();
    }

    var tourEstimate = document.querySelector('[data-tour-estimate]');
    if (tourEstimate && guestsInput) {
        guestsInput.addEventListener('input', function () {
            var guests = Number(guestsInput.value);
            var price = Number(tourEstimate.getAttribute('data-tour-estimate'));
            if (!Number.isInteger(guests) || guests < 1 || guests > 10) return;
            tourEstimate.querySelectorAll('[data-tour-guests]').forEach(function (element) {
                element.textContent = guests;
            });
            if (price > 0) {
                tourEstimate.querySelector('[data-tour-total]').textContent =
                    new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND', maximumFractionDigits: 0 }).format(price * guests);
            }
        });
    }

    if (!estimate || !guestsInput || !vehicleSelect) {
        return;
    }

    var transportTotal = estimate.querySelector('[data-transport-total]');
    var hotelTotal = estimate.querySelector('[data-hotel-total]');
    var grandTotal = estimate.querySelector('[data-grand-total]');
    var moneyFormatter = new Intl.NumberFormat('vi-VN', {
        style: 'currency',
        currency: 'VND',
        maximumFractionDigits: 0
    });

    function updateEstimate() {
        var guests = Number(guestsInput.value);
        if (!Number.isInteger(guests) || guests < 1 || guests > 10) {
            return;
        }

        var vehicleType = vehicleSelect.value;
        var outboundFare = Number(estimate.getAttribute(vehicleType === 'giuong' ? 'data-bed-out' : 'data-seat-out'));
        var returnFare = Number(estimate.getAttribute(vehicleType === 'giuong' ? 'data-bed-return' : 'data-seat-return'));
        var surcharge = Number(estimate.getAttribute('data-surcharge'));
        var nightlyHotelPrice = Number(estimate.getAttribute('data-hotel-night'));
        var nights = Number(estimate.getAttribute('data-nights'));
        var rooms = Math.ceil(guests / 2);
        var transport = (outboundFare + returnFare + surcharge) * guests;
        var hotel = nightlyHotelPrice * nights * rooms;

        transportTotal.textContent = moneyFormatter.format(transport);
        hotelTotal.textContent = moneyFormatter.format(hotel);
        grandTotal.textContent = moneyFormatter.format(transport + hotel);
    }

    guestsInput.addEventListener('input', updateEstimate);
    vehicleSelect.addEventListener('change', updateEstimate);
    updateEstimate();
})();
