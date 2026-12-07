# Hướng dẫn chạy kiểm thử đăng nhập

Toàn bộ cấu hình trình duyệt, 50 kịch bản đăng nhập, kiểm tra lỗi và trace nằm trong [`e2e/login-load.spec.js`](./e2e/login-load.spec.js). Các lệnh npm ở `package.json` chỉ giúp cài và gọi Playwright.

## 1. Chuẩn bị website và tài khoản

1. Cần Node.js 20 trở lên.
2. Chạy Apache/MySQL và website trên máy local. Mặc định URL gốc là `http://localhost/Website_TaiNguyen/`; đặt `PLAYWRIGHT_BASE_URL` nếu đường dẫn cục bộ của bạn khác.
3. Tạo hoặc chọn tài khoản kiểm thử khách hàng và nhân viên/quản trị trong database local.
4. Cài Playwright và Chromium:

   ```bash
   npm install
   npx playwright install chromium
   ```

5. Đặt URL và credentials trong terminal; không ghi mật khẩu vào source:

   ```bash
   export PLAYWRIGHT_BASE_URL=http://localhost/Website_TaiNguyen/
   export PW_CUSTOMER_EMAIL=customer-test@example.com
   export PW_CUSTOMER_PASSWORD='your-local-customer-password'
   export PW_STAFF_EMAIL=staff-test@example.com
   export PW_STAFF_PASSWORD='your-local-staff-password'
   ```

   Trên PowerShell, dùng `$env:NAME = 'value'` thay cho `export`. Chỉ hostname local (`localhost`, `127.0.0.1`, `::1`) được chấp nhận.

## 2. Mở giao diện theo dõi

```bash
npm run test:e2e:ui
```

Trong Playwright UI Mode, chọn test/bot để xem các bước: mở trang, nhập email/mật khẩu, gửi form và kiểm tra điều hướng/thông báo. Mật khẩu không được đưa vào tên test hoặc diagnostics.

## 3. Tăng tải theo từng mức

Chạy từng lệnh theo thứ tự, chỉ tăng mức nếu website và máy chạy Apache/MySQL vẫn ổn:

```bash
npm run test:e2e:stage:3
npm run test:e2e:stage:10
npm run test:e2e:stage:20
npm run test:e2e:stage:50
```

Mỗi lượt chạy 50 test case; `--workers` quyết định số bot đồng thời. Mức 50 có thể làm cạn RAM của máy chạy test hoặc máy chủ local. Dừng nếu thấy nhiều timeout, HTTP 5xx, request lỗi hoặc dịch vụ không còn phản hồi. Không chạy trên production.

## 4. Xem trace và báo cáo

Trace, screenshot và video được lưu khi test lỗi. Xem báo cáo HTML bằng:

```bash
npx playwright show-report
```

Các ca hợp lệ dùng credentials môi trường ở nhiều browser context tách biệt; seed dự án hiện không có 50 tài khoản riêng. Mỗi vai trò cũng có các ca thông tin sai với email định dạng hợp lệ nhưng không tồn tại. Nếu chưa đặt credentials cho vai trò nào, ca thành công của vai trò đó sẽ bị đánh dấu skipped.
