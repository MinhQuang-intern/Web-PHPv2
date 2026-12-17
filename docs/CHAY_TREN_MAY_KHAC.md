# Chạy SupplyDesk trên máy Windows khác bằng XAMPP

Gói dự án chứa PHP, HTML, CSS, font chữ, SQL tạo database và tài liệu. Không cần cài Node.js, npm hoặc Composer. Dùng XAMPP có PHP 8.0 trở lên; cần bật Apache và MySQL/MariaDB. Phần tìm kiếm AJAX chạy bằng JavaScript trong trình duyệt, còn backend vẫn là PHP thuần.

## 1. Lấy source từ GitHub

Nếu không dùng Git:

1. Mở repository trên GitHub.
2. Chọn **Code → Download ZIP**.
3. Giải nén. Mở vào thư mục chứa trực tiếp các mục `public`, `includes`, `config`, `database` và file `README.md`.
4. Đổi tên thư mục đó thành `nha-cung-cap` rồi đặt vào `C:\xampp\htdocs`.

Kết quả phải có đường dẫn:

```text
C:\xampp\htdocs\nha-cung-cap\public\index.php
C:\xampp\htdocs\nha-cung-cap\config\database.php
C:\xampp\htdocs\nha-cung-cap\database\schema.sql
```

Tránh lồng thêm một lớp như `nha-cung-cap\nha-cung-cap-main\public`.

Nếu đã cài Git, có thể mở terminal trong `C:\xampp\htdocs` và dùng:

```text
git clone https://github.com/MinhQuang-intern/Web-PHP.git nha-cung-cap
```

Lệnh này dùng cho repository `MinhQuang-intern/Web-PHP` sau khi code đã được tải lên. Repository riêng tư cần đăng nhập GitHub hoặc được chủ repository cấp quyền.

## 2. Khởi động XAMPP

Mở **XAMPP Control Panel**:

1. Bấm **Start** ở Apache.
2. Bấm **Start** ở MySQL.
3. Khi hai dịch vụ chạy, mở `http://localhost/phpmyadmin/`.

Nếu Apache dùng cổng khác 80, thêm cổng vào URL. Ví dụ Apache chạy cổng 8080 thì mở `http://localhost:8080/phpmyadmin/` và dùng cùng cổng đó khi mở website.

## 3. Tạo database trên máy mới

Source trên GitHub không tự mang theo database đang chạy trên máy cũ. File `database/schema.sql` tạo đủ 7 bảng và dữ liệu mẫu, gồm tài khoản admin, nhóm cung cấp, nhà cung cấp và đánh giá.

Với máy mới chưa có database của dự án:

1. Trong phpMyAdmin, bấm **Mới** ở thanh bên trái.
2. Tạo database tên **`quan_ly_nha_cung_cap`**, chọn đối chiếu **`utf8mb4_unicode_ci`**.
3. Bấm vào database vừa tạo để chọn đúng database.
4. Chọn tab **Nhập / Import → Chọn tệp**.
5. Chọn `C:\xampp\htdocs\nha-cung-cap\database\schema.sql`.
6. Giữ định dạng SQL, kéo xuống cuối rồi bấm **Nhập / Import**.

Kiểm tra có đủ các bảng:

```text
users
categories
suppliers
reviews
purchase_requests
supplier_quotes
quote_decisions
```

Không nhập lại `schema.sql` vào database đã có các bảng hoặc dữ liệu cần giữ. Nếu báo `Table already exists`, kiểm tra bạn có đang dùng database cũ hay không; không xóa dữ liệu để thử lại. File migration dành cho database cũ thiếu module nhu cầu, không cần nhập thêm khi vừa tạo bằng `schema.sql` đầy đủ.

## 4. Kiểm tra cấu hình kết nối

Mở `C:\xampp\htdocs\nha-cung-cap\config\database.php`:

```php
<?php
return [
    'host' => '127.0.0.1', 'port' => 3306,
    'name' => 'quan_ly_nha_cung_cap',
    'user' => 'root', 'password' => '',
];
```

- `port`: khớp cổng MySQL trong XAMPP. Bản source để `3306`; nếu máy mới dùng `3307`, sửa thành `3307`.
- `name`: đúng tên database đã nhập SQL.
- `user` và `password`: khớp tài khoản MySQL của máy mới. Cấu hình trên dùng tài khoản root không mật khẩu để chạy cục bộ với XAMPP.

Cổng MySQL dùng trong file cấu hình khác với cổng Apache dùng trong URL trình duyệt.

## 5. Mở website và đăng nhập

Trang khách hàng:

```text
http://localhost/nha-cung-cap/public/
```

Trang đăng nhập admin:

```text
http://localhost/nha-cung-cap/public/login.php
```

Tài khoản trong dữ liệu mẫu:

```text
Tên đăng nhập: admin
Mật khẩu: Admin@123
```

Mở qua Apache của XAMPP. Không mở file PHP bằng cách nhấp đúp hoặc chạy bằng Live Server của VS Code.

## 6. Kiểm tra sau khi cài

1. Mở trang khách, kiểm tra danh sách nhà cung cấp và font chữ hiển thị.
2. Gõ từ khóa tìm kiếm, kiểm tra danh sách thay đổi bằng AJAX.
3. Đăng nhập admin, mở Nhà cung cấp và kiểm tra có các nút Thêm, Sửa, Xóa.
4. Đăng xuất hoặc mở cửa sổ ẩn danh; truy cập trực tiếp `suppliers.php?action=form&id=1` phải chuyển về đăng nhập.
5. Nếu muốn thử luồng nhu cầu: khách gửi nhu cầu và giữ mã tra cứu; admin tiếp nhận, nhập báo giá, tính đề xuất rồi chốt kết quả; khách tra cứu lại bằng mã đã nhận.

## 7. Muốn giữ nguyên dữ liệu của máy cũ

Nếu cần mang cả các nhà cung cấp, nhu cầu và báo giá đã nhập trên máy cũ:

1. Ở máy cũ, mở phpMyAdmin, chọn `quan_ly_nha_cung_cap`.
2. Chọn **Xuất / Export → định dạng SQL → Xuất / Go** để xuất cả cấu trúc và dữ liệu.
3. Chuyển file SQL sang máy mới bằng USB hoặc một kênh riêng.
4. Tạo/chọn database trống trên máy mới, nhập file vừa xuất **thay cho** `database/schema.sql`.
5. Kiểm tra lại cấu hình kết nối. Tài khoản đăng nhập theo dữ liệu được xuất từ máy cũ, không nhất thiết giống tài khoản mẫu.

Không cần đưa bản xuất dữ liệu thực lên GitHub. Các mã tra cứu đang lưu ở trình duyệt cũ không tự chuyển sang trình duyệt mới; cần giữ lại mã nếu muốn tra cứu yêu cầu đó.

## 8. Nếu không mở được

| Hiện tượng | Chỗ kiểm tra |
| --- | --- |
| Trình duyệt không kết nối được localhost | Apache đã Start chưa; cổng Apache có đúng URL không |
| Lỗi 404 | Đúng đường dẫn `C:\xampp\htdocs\nha-cung-cap\public\index.php` chưa |
| Báo chưa kết nối được database | MySQL đã chạy chưa; kiểm tra port, name, user, password trong `config/database.php` |
| Báo thiếu bảng | Đã chọn đúng database và nhập `database/schema.sql` đầy đủ chưa |
| Đăng nhập không được | Với dữ liệu mẫu dùng `admin / Admin@123`; với bản xuất cũ dùng tài khoản của database cũ |
| Không có dữ liệu đã nhập trên máy cũ | Cần xuất/nhập database cũ theo mục 7; tải source không tự chuyển database |
| Báo `could not find driver` | Bật extension `pdo_mysql` trong PHP của XAMPP rồi khởi động lại Apache |
