(function () {
    'use strict';

    var methodSelect = document.getElementById('phuong_thuc');
    var qrPanel = document.getElementById('mockQrPanel');
    var confirmLabel = document.querySelector('[data-payment-confirm] span');
    if (!methodSelect || !qrPanel) return;

    function updatePaymentMethod() {
        var isTransfer = methodSelect.value === 'ck';
        qrPanel.hidden = !isTransfer;
        if (confirmLabel) {
            confirmLabel.textContent = isTransfer
                ? 'Xác nhận đã chuyển (mô phỏng)'
                : 'Xác nhận thanh toán mô phỏng';
        }
    }

    methodSelect.addEventListener('change', updatePaymentMethod);
    updatePaymentMethod();
})();
