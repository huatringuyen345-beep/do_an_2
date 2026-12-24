(function () {
    'use strict';

    var choices = Array.from(document.querySelectorAll('[data-service-choice]'));
    var freightFields = document.getElementById('freightFields');
    var deliveryAddressField = document.getElementById('deliveryAddressField');
    var locationLabel = document.getElementById('serviceLocationLabel');
    var hotelPartnerField = document.getElementById('hotelPartnerField');
    var hotelProvinceSelect = document.getElementById('hotel_province');
    var hotelPartnerSelect = document.getElementById('hotel_partner_id');
    var pickupAddressInput = document.getElementById('dia_chi_don');
    var dateLabel = document.getElementById('serviceDateLabel');
    var quantityLabel = document.getElementById('serviceQuantityLabel');
    var quantityInput = document.getElementById('so_luong');
    var serviceSummary = document.querySelector('[data-summary-service]');
    var priceSummary = document.querySelector('[data-summary-price]');
    var totalSummary = document.querySelector('[data-summary-total]');
    var quantitySummary = document.querySelector('[data-summary-quantity]');
    var insuranceRow = document.querySelector('[data-summary-insurance-row]');
    var insuranceSummary = document.querySelector('[data-summary-insurance]');
    var weightInput = document.getElementById('khoi_luong_kg');
    var declaredValueInput = document.getElementById('gia_tri_khai_bao');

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
        var isHotel = slug === 'khach_san';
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
        if (hotelPartnerField) hotelPartnerField.hidden = !isHotel;
        if (hotelProvinceSelect) {
            hotelProvinceSelect.disabled = !isHotel;
            hotelProvinceSelect.required = isHotel;
            if (!isHotel) hotelProvinceSelect.value = '';
        }
        if (hotelPartnerSelect) {
            hotelPartnerSelect.disabled = !isHotel;
            hotelPartnerSelect.required = isHotel;
            if (!isHotel) {
                hotelPartnerSelect.value = '';
            }
        }
        if (dateLabel) dateLabel.textContent = isHotel ? 'Ngày dự kiến nhận phòng' : 'Thời gian gửi / Đón xe';
        if (quantityLabel) quantityLabel.textContent = isHotel ? 'Số phòng / số khách cần tư vấn' : 'Số lượng (kiện hàng / số khách)';
        if (locationLabel) {
            locationLabel.textContent = isFreight
                ? 'Địa chỉ lấy hàng / điểm đi'
                : (slug === 'trung_chuyen'
                    ? 'Địa chỉ đón khách'
                    : (isHotel ? 'Điểm đến / khu vực lưu trú' : 'Địa điểm cần hỗ trợ'));
        }
        var weight = isFreight && weightInput
            ? Math.max(0.1, Number(weightInput.value) || 0.1)
            : 0;
        var declaredValue = isFreight && declaredValueInput
            ? Math.max(0, Number(declaredValueInput.value) || 0)
            : 0;
        var weightBlocks = isFreight ? Math.max(1, Math.ceil(weight / 10)) : 0;
        var weightFee = isFreight ? 10000 * weightBlocks * quantity : 0;
        var insuranceFee = isFreight && declaredValue > 500000
            ? Math.round((declaredValue - 500000) * 0.01)
            : 0;
        var freightTotal = weightFee + insuranceFee;
        var displayPrice = isFreight ? freightTotal : (price > 0 ? price : null);

        if (serviceSummary) serviceSummary.textContent = selected.dataset.serviceName;
        if (priceSummary) priceSummary.textContent = isFreight
            ? formatMoney(10000 * weightBlocks) + ' / kiện (' + weightBlocks + ' bậc 10kg)'
            : (price > 0 ? formatMoney(price) : 'Nhân viên báo giá');
        if (insuranceRow) insuranceRow.hidden = !isFreight;
        if (insuranceSummary) insuranceSummary.textContent = insuranceFee > 0
            ? '+' + formatMoney(insuranceFee)
            : '0đ (≤ 500.000đ)';
        if (totalSummary) totalSummary.textContent = displayPrice !== null
            ? formatMoney(isFreight ? freightTotal : displayPrice * quantity)
            : 'Nhân viên báo giá';
        if (quantitySummary) quantitySummary.textContent = quantity + (isFreight ? ' kiện' : ' người / yêu cầu');
    }

    function filterHotelsByProvince() {
        if (!hotelProvinceSelect || !hotelPartnerSelect) return;
        var selectedProvince = hotelProvinceSelect.value.trim();
        var options = Array.from(hotelPartnerSelect.options);
        var currentValid = false;
        options.forEach(function (opt) {
            if (!opt.value) {
                opt.hidden = false;
                opt.disabled = false;
                opt.textContent = selectedProvince
                    ? 'Chọn khách sạn tại ' + selectedProvince
                    : 'Chọn khu vực trước';
                return;
            }
            var match = selectedProvince !== '' && opt.dataset.province === selectedProvince;
            opt.hidden = !match;
            opt.disabled = !match;
            if (match && opt.value === hotelPartnerSelect.value) {
                currentValid = true;
            }
        });
        if (!currentValid) {
            hotelPartnerSelect.value = '';
        }
        if (selectedProvince && pickupAddressInput && !pickupAddressInput.value.trim()) {
            pickupAddressInput.value = selectedProvince;
        }
    }

    if (hotelProvinceSelect) {
        hotelProvinceSelect.addEventListener('change', filterHotelsByProvince);
        filterHotelsByProvince();
    }

    choices.forEach(function (choice) {
        var input = choice.querySelector('input[name="service_id"]');
        if (input) input.addEventListener('change', updateServiceForm);
    });
    if (quantityInput) quantityInput.addEventListener('input', updateServiceForm);
    if (weightInput) weightInput.addEventListener('input', updateServiceForm);
    if (declaredValueInput) declaredValueInput.addEventListener('input', updateServiceForm);
    updateServiceForm();
})();
