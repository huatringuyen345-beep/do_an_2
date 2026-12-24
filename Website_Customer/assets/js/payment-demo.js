(function () {
    'use strict';

    var methodSelect = document.getElementById('phuong_thuc');
    var qrPanel = document.getElementById('mockQrPanel');
    var confirmLabel = document.querySelector('[data-payment-confirm] span');
    var confirmButton = document.querySelector('[data-payment-confirm]');
    var qrContainer = document.getElementById('paymentQrImage');
    var qrHelp = document.getElementById('paymentQrHelp');
    var paymentForm = document.getElementById('paymentDemoForm');
    var transferChoice = document.getElementById('transferChoice');
    var manualTransferPanel = document.getElementById('manualTransferPanel');
    var walletDemoPanel = document.getElementById('walletDemoPanel');
    var walletMockConfirm = document.getElementById('walletMockConfirm');
    var walletProvider = document.getElementById('walletProvider');
    var walletMockProvider = document.getElementById('walletMockProvider');
    var walletBackButton = document.getElementById('walletBack');
    var walletFinalConfirm = document.getElementById('walletFinalConfirm');
    var cardDemoPanel = document.getElementById('cardDemoPanel');
    var cardNumberInput = document.getElementById('demoCardNumber');
    var manualTransferFields = manualTransferPanel ? manualTransferPanel.querySelectorAll('input, select') : [];
    var cancelButton = document.querySelector('[data-payment-cancel]');
    var walletConfirming = false;
    var canceling = false;

    var walletQrImage = document.getElementById('walletQrImage');
    var walletQrKicker = document.getElementById('walletQrKicker');
    var walletQrPhoneLink = document.getElementById('walletQrPhoneLink');

    function renderQrInto(container, provider) {
        if (!container || typeof qrcode !== 'function') return;
        try {
            var base = (container.dataset.phoneBase && container.dataset.phoneBase.trim() !== '')
                ? container.dataset.phoneBase.trim()
                : 'https://huatringuyen345-beep.github.io/do_an_2/ThanhToanDemo.html';
            var orderCode = container.dataset.order || '';
            var amount = Number(container.dataset.amount);
            if (!/^[A-Z0-9_-]{1,50}$/i.test(orderCode) || !Number.isSafeInteger(amount) || amount <= 0) {
                container.textContent = 'Thiếu mã đơn hoặc số tiền hợp lệ.';
                return;
            }
            var url = new URL(base);
            url.searchParams.set('order', orderCode);
            url.searchParams.set('amount', String(amount));
            if (provider) url.searchParams.set('provider', provider);
            var qrCode = qrcode(0, 'M');
            qrCode.addData(url.toString(), 'Byte');
            qrCode.make();
            container.innerHTML = qrCode.createSvgTag(4, 8);
            var qrSvg = container.querySelector('svg');
            if (qrSvg) {
                qrSvg.setAttribute('role', 'img');
                qrSvg.setAttribute('aria-label', 'Quét để mở trang xác nhận thanh toán trên điện thoại');
            }
            return url.toString();
        } catch (error) {
            container.textContent = 'Không thể tạo mã QR trên thiết bị này.';
        }
    }

    function updateWalletQr() {
        if (!walletQrImage || !walletProvider) return;
        var provider = walletProvider.value === 'zalopay' ? 'zalopay' : 'momo';
        if (walletQrKicker) {
            walletQrKicker.textContent = provider === 'zalopay' ? 'QUÉT MÃ ZALOPAY' : 'QUÉT MÃ MOMO';
        }
        var url = renderQrInto(walletQrImage, provider);
        if (url && walletQrPhoneLink) {
            walletQrPhoneLink.href = url;
        }
    }

    if (qrContainer) {
        var phoneBaseUrl = (qrContainer.dataset.phoneBase && qrContainer.dataset.phoneBase.trim() !== '')
            ? qrContainer.dataset.phoneBase.trim()
            : 'https://huatringuyen345-beep.github.io/do_an_2/ThanhToanDemo.html';
        if (qrHelp) {
            qrHelp.textContent = 'Mã QR mở trang xác nhận thanh toán trên điện thoại.';
        }

        function renderPaymentQr() {
            if (typeof qrcode !== 'function') {
                qrContainer.textContent = 'Không tải được bộ tạo mã QR cục bộ.';
                if (qrHelp) qrHelp.textContent = 'Tải lại trang để thử tạo lại mã.';
                return;
            }

            try {
                var orderCode = qrContainer.dataset.order || '';
                var amount = Number(qrContainer.dataset.amount);
                if (!/^[A-Z0-9_-]{1,50}$/i.test(orderCode) || !Number.isSafeInteger(amount) || amount <= 0) {
                    qrContainer.textContent = 'Thiếu mã đơn hoặc số tiền hợp lệ. Vui lòng tải lại trang thanh toán.';
                    if (qrHelp) qrHelp.textContent = 'Không tạo mã QR với thông tin đơn hàng không hợp lệ.';
                    return;
                }
                var phonePaymentUrl = new URL(phoneBaseUrl);
                phonePaymentUrl.searchParams.set('order', orderCode);
                phonePaymentUrl.searchParams.set('amount', String(amount));
                var qrCode = qrcode(0, 'M');
                qrCode.addData(phonePaymentUrl.toString(), 'Byte');
                qrCode.make();
                qrContainer.innerHTML = qrCode.createSvgTag(4, 8);
                var qrSvg = qrContainer.querySelector('svg');
                if (qrSvg) {
                    qrSvg.setAttribute('role', 'img');
                    qrSvg.setAttribute('aria-label', 'Quét để mở trang thanh toán trên điện thoại');
                }
            } catch (error) {
                qrContainer.textContent = 'Không thể tạo mã QR trên thiết bị này.';
                if (qrHelp) {
                    qrHelp.textContent = 'Vui lòng mở lại trang hoặc dùng địa chỉ thanh toán trên điện thoại.';
                }
                console.error('Unable to generate local demo payment QR code.', error);
            }
        }
        renderPaymentQr();
    }

    if (methodSelect && paymentForm) {
        function updatePaymentMethod() {
            var method = methodSelect.value;
            var isTransfer = method === 'ck';
            var isQrTransfer = isTransfer && paymentForm.querySelector('input[name="transferMode"]:checked').value === 'qr';
            var isWallet = method === 'vi';
            var isCard = method === 'the';
            if (transferChoice) transferChoice.hidden = !isTransfer;
            if (qrPanel) qrPanel.hidden = !isQrTransfer;
            if (manualTransferPanel) manualTransferPanel.hidden = !isTransfer || isQrTransfer;
            manualTransferFields.forEach(function (input) {
                input.disabled = !isTransfer || isQrTransfer;
            });
            if (walletDemoPanel) walletDemoPanel.hidden = !isWallet || walletConfirming;
            if (walletMockConfirm) walletMockConfirm.hidden = !isWallet || !walletConfirming;
            if (cardDemoPanel) cardDemoPanel.hidden = !isCard;
            if (cardDemoPanel) {
                cardDemoPanel.querySelectorAll('input').forEach(function (input) {
                    input.disabled = !isCard;
                });
            }
            if (confirmLabel) {
                confirmLabel.textContent = isTransfer
                    ? (isQrTransfer ? 'Xác nhận đã chuyển khoản QR' : 'Xác nhận chuyển khoản')
                    : (isWallet ? 'Tiếp tục đến ví điện tử' : (isCard ? 'Thanh toán bằng thẻ' : 'Xác nhận thanh toán'));
            }
            if (confirmButton) confirmButton.hidden = (isWallet && walletConfirming);
        }

        if (walletProvider) {
            walletProvider.addEventListener('change', updateWalletQr);
        }
        methodSelect.addEventListener('change', function () {
            walletConfirming = false;
            updatePaymentMethod();
            if (methodSelect.value === 'vi') updateWalletQr();
        });
        paymentForm.querySelectorAll('input[name="transferMode"]').forEach(function (option) {
            option.addEventListener('change', updatePaymentMethod);
        });
        updatePaymentMethod();
        updateWalletQr();

        paymentForm.addEventListener('submit', function (event) {
            if (methodSelect.value === 'vi' && !walletConfirming && !canceling) {
                event.preventDefault();
                walletConfirming = true;
                var providerName = walletProvider.value === 'zalopay' ? 'ZaloPay' : 'MoMo';
                walletMockProvider.textContent = providerName;
                walletMockConfirm.hidden = false;
                walletDemoPanel.hidden = true;
                confirmButton.hidden = true;
                walletFinalConfirm.focus();
                return;
            }
            canceling = false;
        });

        if (cancelButton) {
            cancelButton.addEventListener('click', function () {
                canceling = true;
            });
        }

        if (walletBackButton) {
            walletBackButton.addEventListener('click', function () {
                walletConfirming = false;
                updatePaymentMethod();
                if (confirmButton) confirmButton.focus();
            });
        }

        if (walletFinalConfirm) {
            walletFinalConfirm.addEventListener('click', function () {
                walletConfirming = true;
            });
        }

        if (cardNumberInput) {
            cardNumberInput.addEventListener('input', function () {
                var digitCount = cardNumberInput.value.replace(/\D/g, '').length;
                cardNumberInput.setCustomValidity(
                    digitCount >= 12 && digitCount <= 19
                        ? ''
                        : 'Nhập từ 12 đến 19 chữ số.'
                );
            });
        }
    }

    var successModal = document.getElementById('paymentSuccessModal');
    if (successModal) {
        var closeButton = document.getElementById('closePaymentSuccess');
        var backdrop = successModal.querySelector('[data-close-success]');
        var previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        closeButton.focus();

        function closeSuccessModal() {
            successModal.classList.add('is-closing');
            document.body.style.overflow = previousOverflow;
            window.setTimeout(function () {
                successModal.remove();
            }, 180);
        }

        closeButton.addEventListener('click', closeSuccessModal);
        backdrop.addEventListener('click', closeSuccessModal);
        document.addEventListener('keydown', function onEscape(event) {
            if (event.key === 'Escape') {
                closeSuccessModal();
                document.removeEventListener('keydown', onEscape);
            }
        });
    }
})();
