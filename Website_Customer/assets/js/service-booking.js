(function () {
    'use strict';

    var choices = Array.from(document.querySelectorAll('[data-service-choice]'));
    var freightFields = document.getElementById('freightFields');
    var deliveryAddressField = document.getElementById('deliveryAddressField');
    var locationLabel = document.getElementById('serviceLocationLabel');
    var quantityInput = document.getElementById('so_luong');
    var serviceSummary = document.querySelector('[data-summary-service]');
    var priceSummary = document.querySelector('[data-summary-price]');
    var totalSummary = document.querySelector('[data-summary-total]');
    var quantitySummary = document.querySelector('[data-summary-quantity]');

    if (!choices.length) return;

    function formatMoney(value) {
        return Number(value).toLocaleString('vi-VN') + 'đ';
    }

    function updateServiceForm() {
        var selected = choices.find(function (choice) {
            return choice.querySelector('input[name="service_id"]').checked;
        });
        if (!selected) return;

        var slug = selected.dataset.serviceSlug;
        var isFreight = slug === 'van_chuyen_hang';
        var price = Number(selected.dataset.servicePrice || 0);
        var quantity = Math.max(1, Number(quantityInput ? quantityInput.value : 1) || 1);

        choices.forEach(function (choice) {
            choice.classList.toggle('is-selected', choice === selected);
        });
        if (freightFields) {
            freightFields.disabled = !isFreight;
            freightFields.hidden = !isFreight;
        }
        if (deliveryAddressField) deliveryAddressField.hidden = !isFreight;
        if (locationLabel) {
            locationLabel.textContent = isFreight
                ? 'Địa chỉ lấy hàng / điểm đi'
                : (slug === 'trung_chuyen'
                    ? 'Địa chỉ đón khách'
                    : (slug === 'khach_san' ? 'Điểm đến / khách sạn cần tư vấn' : 'Tuyến đường / điểm dừng cần tư vấn'));
        }
        if (serviceSummary) serviceSummary.textContent = selected.dataset.serviceName;
        if (priceSummary) priceSummary.textContent = price > 0 ? formatMoney(price) : 'Nhân viên báo giá';
        if (totalSummary) totalSummary.textContent = price > 0 ? formatMoney(price * quantity) : 'Nhân viên báo giá';
        if (quantitySummary) quantitySummary.textContent = quantity + (isFreight ? ' kiện' : ' người / yêu cầu');
    }

    choices.forEach(function (choice) {
        var input = choice.querySelector('input[name="service_id"]');
        if (input) input.addEventListener('change', updateServiceForm);
    });
    if (quantityInput) quantityInput.addEventListener('input', updateServiceForm);
    updateServiceForm();
})();
