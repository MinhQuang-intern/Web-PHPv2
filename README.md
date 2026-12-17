# SupplyDesk — backend PHP thuần

Backend dùng PHP thuần và PDO, không Node.js hoặc framework. Tìm kiếm/lọc có AJAX bằng đoạn JavaScript nhỏ phía trình duyệt, dùng lại chính trang PHP và không tạo thêm file API. Thêm/sửa/xóa vẫn gửi form PHP thông thường.

## Cấu trúc đã gom

```text
nha-cung-cap/
├── index.php                 Chuyển vào public/
├── config/database.php       Thông tin kết nối MySQL/MariaDB
├── includes/
│   ├── bootstrap.php         Session, kết nối PDO, nạp hàm/giao diện chung
│   ├── functions.php         Hàm PDO, CSRF, điểm và quy tắc tư vấn
│   └── layout.php            Giao diện, xác nhận xóa PHP và hỗ trợ AJAX tìm kiếm
├── public/
│   ├── index.php             Danh bạ khách + gửi nhu cầu + mã + tra cứu
│   ├── login.php             Đăng nhập và đăng xuất
│   ├── dashboard.php         Tổng quan
│   ├── suppliers.php         Toàn bộ quản lý NCC + đánh giá + xuất CSV
│   ├── categories.php        Toàn bộ quản lý nhóm
│   ├── requests.php          Danh sách và xử lý yêu cầu khách
│   ├── quotes.php            So sánh nhanh
│   └── assets/               CSS và font Be Vietnam Pro; script tìm kiếm ở layout.php
├── database/                 Schema 7 bảng và migration
├── scripts/migrate.php       Migration bằng PHP CLI
├── tests/                    2 bài kiểm tra viết bằng PHP
└── docs/GIAI_THICH_TAT_CA_CAC_NUT.md
```

Mỗi trang gom xử lý theo nhánh URL để giảm số file. Ví dụ:

- `suppliers.php`: danh sách, GET tìm/lọc.
- `suppliers.php?action=form`: thêm NCC; có `&id=1` thì sửa NCC 1.
- `suppliers.php?action=detail&id=1`: xem chi tiết.
- `suppliers.php?action=delete`: nhận POST xóa, xác nhận bằng trang PHP.
- `suppliers.php?action=review&supplier_id=1`: thêm đánh giá.
- `suppliers.php?action=review&id=1`: sửa đánh giá.
- `index.php?action=request`, `index.php?action=sent`, `index.php?action=track`: gửi nhu cầu, nhận mã và tra cứu.
- `requests.php`: danh sách; `requests.php?id=1`: tiếp nhận, nhập báo giá và chốt kết quả.

## Chạy trên XAMPP

1. Đặt thư mục tại `C:\xampp\htdocs\nha-cung-cap`.
2. Bật Apache và MySQL.
3. Database đã có thì giữ nguyên. Chỉ database mới dùng `database/schema.sql`; bản cũ thiếu module nhu cầu dùng `database/migrations/001_purchase_requests.sql`.
4. Kiểm tra `config/database.php` đúng cổng/user/password của máy. Bản nguồn để cổng MySQL **3306**; nếu MySQL của máy bạn dùng **3307** thì sửa cho khớp.
5. Mở `http://localhost/nha-cung-cap/public/`.
6. Admin: `http://localhost/nha-cung-cap/public/login.php`, tài khoản **admin / Admin@123**.

Khi cập nhật vào bản đã chạy, giữ cấu hình database hiện có. Không dùng Live Server để thực thi PHP.

## Cách hoạt động

- Tìm kiếm/lọc: gõ xong 350 ms hoặc chọn điều kiện sẽ tải kết quả bằng AJAX; nút Tìm kiếm / Lọc cũng hoạt động. Nếu tắt JavaScript, form GET vẫn tìm được bằng cách tải lại trang.
- Xóa: POST mở trang xác nhận; bấm Xác nhận xóa mới thực hiện DELETE. Không dùng hộp thoại JS.
- Mã tra cứu: chọn mã rồi Ctrl+C để sao chép, không có nút clipboard JS.
- Báo giá của yêu cầu: cùng một form chứa báo giá và trọng số. **Lưu các báo giá** lưu các dòng; **Lưu và tính đề xuất** kiểm tra, lưu các dòng đang nhập và tính lại bằng PHP. Chỉ khi Chốt mới lưu quyết định cuối cùng và trọng số đã dùng.
- So sánh nhanh: POST tính điểm, không lưu lịch sử.

Khách không cần đăng nhập. Admin cần session cho các trang quản trị. PDO/CSRF/validation, kiểm tra phiên bản và transaction vẫn được giữ.

## Database và module tư vấn

7 bảng: users, categories, suppliers, reviews, purchase_requests, supplier_quotes, quote_decisions.

Khách gửi nhu cầu → admin tiếp nhận → nhập báo giá → lọc ngân sách/hạn giao/bảo hành → xếp hạng theo trọng số → admin chọn và ghi lý do → khách tra cứu bằng mã. Module này hỗ trợ tư vấn, không tự đặt hàng.

AJAX nằm ở danh bạ khách và danh sách NCC admin. PHP nhận GET, query và dựng HTML; JavaScript lấy vùng kết quả để cập nhật. Mở F12 → Network → Fetch/XHR để demo. Code vẫn giữ 15 file PHP và 7 trang chính.

## Kiểm tra

Từ thư mục dự án, dùng PHP CLI:

```text
php tests/request_rules.php
php tests/workflow_http.php http://localhost/nha-cung-cap/public/
```

Trên Windows XAMPP có thể thay `php` bằng `C:\xampp\php\php.exe`. Bài HTTP tạo dữ liệu kiểm thử riêng, tự dọn và kiểm tra số bản ghi ban đầu được giữ nguyên.
