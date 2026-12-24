(function () {
    'use strict';

    var form = document.getElementById('phoneDemoForm');
    var successPanel = document.getElementById('phoneDemoSuccess');
    var submitButton = document.getElementById('phoneDemoSubmit');
    var manualFields = document.getElementById('phoneDemoManualFields');
    var qrPanel = document.getElementById('phoneDemoQrPanel');
    var qrCodeContainer = document.getElementById('phoneDemoQrCode');
    var qrConfirmButton = document.getElementById('phoneDemoQrConfirm');

    if (!form || !successPanel || !submitButton || !manualFields || !qrPanel || !qrCodeContainer || !qrConfirmButton) return;

    var orderCode = qrCodeContainer.dataset.order || '';
    var amount = Number(qrCodeContainer.dataset.amount);
    var storageKey = 'tai_nguyen_payment:' + orderCode;

    function getSavedSuccess() {
        try {
            return window.localStorage.getItem(storageKey) === 'success';
        } catch (error) {
            return false;
        }
    }

    function saveSuccess() {
        try {
            window.localStorage.setItem(storageKey, 'success');
        } catch (error) {
            console.warn('Cannot persist demo payment status on this device.', error);
        }
    }

    function renderDemoQr() {
        if (typeof qrcode !== 'function') {
            qrCodeContainer.textContent = 'Không tải được bộ tạo mã QR cục bộ.';
            return;
        }

        try {
            var payload = [
                'TAI_NGUYEN_DEMO',
                'BANK=000000',
                'ACCOUNT=0000000000',
                'AMOUNT=' + (Number.isSafeInteger(amount) && amount > 0 ? amount : ''),
                'ORDER=' + orderCode
            ].join('|');
            var qr = qrcode(0, 'M');
            qr.addData(payload, 'Byte');
            qr.make();
            qrCodeContainer.innerHTML = qr.createSvgTag(4, 8);
            var qrSvg = qrCodeContainer.querySelector('svg');
            if (qrSvg) {
                qrSvg.setAttribute('role', 'img');
                qrSvg.setAttribute('aria-label', 'Mã QR xác nhận chuyển khoản');
            }
        } catch (error) {
            qrCodeContainer.textContent = 'Không thể tạo mã QR demo.';
            console.error('Unable to generate demo transfer QR code.', error);
        }
    }

    var otpPanel = document.getElementById('phoneDemoOtpPanel');
    var otpToast = document.getElementById('phoneDemoOtpToast');
    var otpInput = document.getElementById('phoneDemoOtpInput');
    var otpError = document.getElementById('phoneDemoOtpError');
    var otpVerify = document.getElementById('phoneDemoOtpVerify');
    var otpResend = document.getElementById('phoneDemoOtpResend');
    var generatedOtp = '';

    function showSuccess() {
        saveSuccess();
        var amountText = Number.isSafeInteger(amount) && amount > 0
            ? new Intl.NumberFormat('vi-VN').format(amount) + 'đ'
            : '—';
        var details = document.getElementById('phoneDemoSuccessDetails');
        if (details) details.textContent = 'Mã đơn ' + orderCode + ' · ' + amountText;
        form.hidden = true;
        if (otpPanel) otpPanel.hidden = true;
        successPanel.hidden = false;
        successPanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function sendFakeOtp() {
        if (!otpPanel || !otpToast || !otpInput) {
            showSuccess();
            return;
        }
        generatedOtp = String(Math.floor(100000 + Math.random() * 900000));
        otpToast.innerHTML = 'THÔNG BÁO: Mã xác nhận cho đơn <b>' + orderCode + '</b> là <b style="color:#60a5fa; letter-spacing:0.12em;">' + generatedOtp + '</b>';
        form.hidden = true;
        otpPanel.hidden = false;
        if (otpError) otpError.hidden = true;
        otpInput.value = '';
        otpInput.focus();
    }

    function setPaymentMode(mode) {
        var useQr = mode === 'qr';
        manualFields.hidden = useQr;
        manualFields.querySelectorAll('input, select').forEach(function (input) {
            input.disabled = useQr;
        });
        qrPanel.hidden = !useQr;
        if (useQr) renderDemoQr();
    }

    form.querySelectorAll('input[name="paymentMode"]').forEach(function (option) {
        option.addEventListener('change', function () {
            setPaymentMode(option.value);
        });
    });

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        if (form.querySelector('input[name="paymentMode"]:checked').value !== 'manual') return;
        if (!form.reportValidity()) return;

        submitButton.disabled = true;
        submitButton.setAttribute('aria-busy', 'true');
        submitButton.textContent = 'Đang gửi mã…';
        window.setTimeout(function () {
            submitButton.disabled = false;
            submitButton.removeAttribute('aria-busy');
            submitButton.textContent = 'Xác nhận thanh toán';
            sendFakeOtp();
        }, 450);
    });

    qrConfirmButton.addEventListener('click', function () {
        qrConfirmButton.disabled = true;
        qrConfirmButton.setAttribute('aria-busy', 'true');
        qrConfirmButton.textContent = 'Đang gửi mã…';
        window.setTimeout(function () {
            qrConfirmButton.disabled = false;
            qrConfirmButton.removeAttribute('aria-busy');
            qrConfirmButton.textContent = 'Xác nhận thanh toán';
            sendFakeOtp();
        }, 450);
    });

    if (otpVerify && otpInput) {
        otpVerify.addEventListener('click', function () {
            var entered = otpInput.value.replace(/\D+/g, '');
            if (entered.length !== 6 || entered !== generatedOtp) {
                if (otpError) {
                    otpError.textContent = entered.length !== 6 ? 'Vui lòng nhập đủ 6 chữ số.' : 'Mã xác nhận không khớp.';
                    otpError.hidden = false;
                }
                otpInput.focus();
                return;
            }
            if (otpError) otpError.hidden = true;
            showSuccess();
        });
    }
    if (otpResend) {
        otpResend.addEventListener('click', sendFakeOtp);
    }

    setPaymentMode('manual');
})();
