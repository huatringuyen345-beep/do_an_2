/* booking.js - modal chi tiết tour và bộ chọn số vé ở trang đặt vé */
(function () {
    'use strict';

    var tourModal = document.getElementById('bookingTourModal');
    if (tourModal && window.TaiNguyenUI && typeof window.TaiNguyenUI.bindDialog === 'function') {
        var tourDialogController = window.TaiNguyenUI.bindDialog(tourModal, '[data-booking-tour-close]');
        if (tourDialogController) {
            tourDialogController.open();
        }
    }

    var form = document.getElementById('bookForm');
    if (form) {
        form.addEventListener('submit', function (event) {
            var submitButton = event.submitter
                ? event.submitter.matches('[data-submit-state]') ? event.submitter : null
                : form.querySelector('[data-submit-state]');
            if (!submitButton || submitButton.disabled) return;
            submitButton.disabled = true;
            submitButton.classList.add('is-submitting');
            submitButton.setAttribute('aria-busy', 'true');
            var submitLabel = submitButton.querySelector('[data-submit-label]');
            if (submitLabel) submitLabel.textContent = 'Đang gửi yêu cầu…';
        });
    }
    var input = document.getElementById('passengersVal');
    var refreshButton = document.querySelector('.booking-refresh-btn');
    if (form && refreshButton) {
        refreshButton.addEventListener('click', function () {
            form.action = 'DatVe.php#step-trip';
        });
        ['chieu', 'tuyen', 'loai', 'trip_id'].forEach(function (fieldId) {
            var field = document.getElementById(fieldId);
            if (!field) return;
            field.addEventListener('change', function () {
                form.action = 'DatVe.php#step-trip';
                refreshButton.click();
            });
        });
        var dateField = document.getElementById('ngay');
        if (dateField) {
            dateField.addEventListener('change', function () {
                if (!/^\d{4}-\d{2}-\d{2}$/.test(dateField.value)) return;
                if (dateField.min && dateField.value < dateField.min) return;
                if (dateField.max && dateField.value > dateField.max) return;
                form.action = 'DatVe.php#step-trip';
                refreshButton.click();
            });
        }
    }
    if (form) {
        document.querySelectorAll('.seat[name="toggle_seat"]').forEach(function (seatButton) {
            seatButton.addEventListener('click', function () {
                form.action = 'DatVe.php#step-seats';
            });
        });
    }
    var toast = document.getElementById('bookingUpdateToast');
    if (toast) {
        var closeToast = toast.querySelector('[data-booking-toast-close]');
        if (closeToast) {
            closeToast.addEventListener('click', function () {
                toast.hidden = true;
            });
        }
        window.setTimeout(function () {
            if (toast.isConnected) toast.hidden = true;
        }, 6000);
    }

    var hotelRequestCheckbox = document.getElementById('yeu_cau_khach_san');
    var hotelRequestFields = document.getElementById('hotelRequestFields');
    if (hotelRequestCheckbox && hotelRequestFields) {
        function syncHotelRequestFields() {
            var enabled = hotelRequestCheckbox.checked;
            hotelRequestFields.hidden = !enabled;
            hotelRequestFields.querySelectorAll('input, select').forEach(function (field) {
                field.disabled = !enabled;
                field.required = enabled;
            });
        }
        hotelRequestCheckbox.addEventListener('change', syncHotelRequestFields);
        syncHotelRequestFields();
    }

    if (!form || !input) return;

    var selectedCount = parseInt(form.getAttribute('data-selected-count') || '0', 10) || 0;
    var hasSelectedTrip = form.getAttribute('data-has-trip') === '1';
    var summaryCount = document.getElementById('summaryTicketCount');
    var summaryBtn = document.getElementById('summarySubmitBtn');
    var hint = document.getElementById('seatRequirementHint');
    var seatStatus = document.getElementById('seatSelectionStatus');
    var stepButtons = document.querySelectorAll('[data-passenger-step]');
    var seatButtons = document.querySelectorAll('.seat[name="toggle_seat"]');

    function syncTicketCount() {
        var raw = parseInt(input.value, 10);
        var valid = Number.isInteger(raw) && raw >= 1 && raw <= 10 && input.checkValidity();
        var count = valid ? raw : 1;

        stepButtons.forEach(function (button) {
            var delta = Number(button.getAttribute('data-passenger-step') || 0);
            button.disabled = (delta < 0 && count <= 1) || (delta > 0 && count >= 10);
        });

        if (summaryCount) {
            summaryCount.textContent = valid ? (count + ' vé') : 'Không hợp lệ';
        }
        if (hint) {
            if (!valid) {
                hint.textContent = 'Số vé phải từ 1 đến 10.';
                hint.hidden = false;
            } else if (selectedCount > count) {
                hint.textContent = 'Bạn đang chọn ' + selectedCount + ' chỗ, nhiều hơn số vé (' + count + '). Vui lòng bỏ bớt chỗ hoặc tăng số vé.';
                hint.hidden = false;
            } else if (count > 1) {
                hint.textContent = 'Bạn dự định đi ' + count + ' người, hãy chọn đủ ' + count + ' chỗ (đã chọn ' + selectedCount + '/' + count + ').';
                hint.hidden = false;
            } else {
                hint.hidden = true;
            }
        }
        if (summaryBtn) {
            summaryBtn.disabled = !hasSelectedTrip || !valid || selectedCount < 1 || selectedCount !== count;
        }
        if (seatStatus) {
            var remaining = Math.max(0, count - selectedCount);
            seatStatus.innerHTML = '<strong>Đã chọn ' + selectedCount + '/' + count + ' ghế</strong>'
                + (remaining > 0
                    ? '<span>Còn cần chọn ' + remaining + ' ghế nữa.</span>'
                    : '<span>Đã đủ số ghế theo số vé.</span>');
            seatStatus.classList.toggle('is-complete', remaining === 0);
        }
        seatButtons.forEach(function (seatButton) {
            var isSelected = seatButton.getAttribute('aria-pressed') === 'true';
            var isTaken = seatButton.classList.contains('is-taken');
            var isSeatLimitDisabled = seatButton.hasAttribute('data-seat-limit');
            if (isTaken) {
                seatButton.disabled = true;
            } else if (isSeatLimitDisabled) {
                seatButton.disabled = valid && selectedCount >= count && !isSelected;
            } else {
                seatButton.disabled = valid && selectedCount >= count && !isSelected;
            }
        });
    }

    stepButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            var current = parseInt(input.value, 10);
            if (!Number.isInteger(current)) current = 1;
            var delta = Number(button.getAttribute('data-passenger-step') || 0);
            var next = Math.min(10, Math.max(1, current + delta));
            input.value = String(next);
            syncTicketCount();
        });
    });

    input.addEventListener('input', syncTicketCount);
    input.addEventListener('change', syncTicketCount);
    syncTicketCount();
})();
