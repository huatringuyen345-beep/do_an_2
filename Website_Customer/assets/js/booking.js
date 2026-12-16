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
    var input = document.getElementById('passengersVal');
    if (!form || !input) return;

    var selectedCount = parseInt(form.getAttribute('data-selected-count') || '0', 10) || 0;
    var hasSelectedTrip = form.getAttribute('data-has-trip') === '1';
    var summaryCount = document.getElementById('summaryTicketCount');
    var summaryBtn = document.getElementById('summarySubmitBtn');
    var hint = document.getElementById('seatRequirementHint');
    var stepButtons = document.querySelectorAll('[data-passenger-step]');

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
