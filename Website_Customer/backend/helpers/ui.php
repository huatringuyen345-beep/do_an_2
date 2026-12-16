<?php

/**
 * Trả về thẻ hidden chứa CSRF token dùng chung cho biểu mẫu khách hàng.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Hiển thị khung thông báo lỗi chuẩn dạng danh sách từ mảng thông báo.
 */
function render_error_alert(
    array $errors,
    string $heading = 'Vui lòng kiểm tra lại thông tin:',
    bool $withIcon = true
): string {
    if (!$errors) {
        return '';
    }

    $items = '';
    foreach ($errors as $error) {
        $items .= '<li>' . e($error) . '</li>';
    }

    $headingHtml = $withIcon
        ? '<p style="font-weight:700; margin-bottom:6px; display:flex; align-items:center; gap:8px;">'
            . icon('alert-circle', 20) . ' <span>' . e($heading) . '</span></p>'
        : '<p style="font-weight:700; margin-bottom:6px;">' . e($heading) . '</p>';

    return '<div class="alert alert-bad" role="alert">' . $headingHtml . '<ul>' . $items . '</ul></div>';
}

/**
 * Hiển thị danh sách cam kết dưới chân khung tóm tắt (đặt vé, đặt dịch vụ).
 *
 * @param array<int, array{0: string, 1: string}> $features
 */
function render_summary_features(array $features): string
{
    if (!$features) {
        return '';
    }

    $items = '';
    foreach ($features as $feature) {
        $items .= '<li>' . icon($feature[0], 16) . ' <span>' . e($feature[1]) . '</span></li>';
    }

    return '<ul class="summary-features">' . $items . '</ul>';
}
