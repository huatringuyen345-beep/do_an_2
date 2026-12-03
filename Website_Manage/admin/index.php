<?php
/*
 * Cổng vào khu quản lý: chuyển đến chức năng đầu tiên mà tài khoản được phép dùng
 * (admin vào Tổng quan; nhân viên vào chức năng đã được admin cấp quyền).
 */
require_once __DIR__ . '/_bootstrap.php';
admin_require_staff();
admin_redirect(admin_url(admin_home_path()));
