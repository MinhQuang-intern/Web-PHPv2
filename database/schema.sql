-- Chạy trong phpMyAdmin > Import. Chỉ dùng cho database mới.
-- Không DROP bảng/database để tránh xóa dữ liệu ngoài ý muốn.
CREATE DATABASE IF NOT EXISTS quan_ly_nha_cung_cap CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE quan_ly_nha_cung_cap;
SET NAMES utf8mb4;

CREATE TABLE users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(50) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 full_name VARCHAR(100) NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL UNIQUE,
 description VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB;

CREATE TABLE suppliers (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 category_id INT UNSIGNED NOT NULL,
 code VARCHAR(20) NOT NULL UNIQUE,
 name VARCHAR(150) NOT NULL,
 contact_name VARCHAR(100) NOT NULL DEFAULT '',
 phone VARCHAR(20) NOT NULL,
 email VARCHAR(150) NOT NULL DEFAULT '',
 address VARCHAR(255) NOT NULL DEFAULT '',
 tax_code VARCHAR(13) NULL UNIQUE,
 status ENUM('active','inactive') NOT NULL DEFAULT 'active',
 note TEXT NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_supplier_name(name),
 INDEX idx_supplier_status(status),
 CONSTRAINT fk_supplier_category FOREIGN KEY(category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE reviews (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 supplier_id INT UNSIGNED NOT NULL,
 user_id INT UNSIGNED NOT NULL,
 quality TINYINT UNSIGNED NOT NULL,
 delivery TINYINT UNSIGNED NOT NULL,
 price TINYINT UNSIGNED NOT NULL,
 review_date DATE NOT NULL,
 comment VARCHAR(1000) NOT NULL DEFAULT '',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT chk_quality CHECK(quality BETWEEN 1 AND 5),
 CONSTRAINT chk_delivery CHECK(delivery BETWEEN 1 AND 5),
 CONSTRAINT chk_price CHECK(price BETWEEN 1 AND 5),
 CONSTRAINT fk_review_supplier FOREIGN KEY(supplier_id) REFERENCES suppliers(id) ON DELETE RESTRICT,
 CONSTRAINT fk_review_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE RESTRICT,
 INDEX idx_review_supplier_date(supplier_id,review_date)
) ENGINE=InnoDB;

-- Tài khoản demo: admin / Admin@123. Mật khẩu được băm bcrypt.
INSERT INTO users(username,password_hash,full_name) VALUES
('admin','$2b$12$/CxuF1b2SEpVAYWTXQbq6.II7j61Q.eWFSCr5W7bv/1Qap29FgH46','Vũ Văn Quang');
INSERT INTO categories(name,description) VALUES
('Thiết bị công nghệ','Máy tính và phụ kiện'),('Văn phòng phẩm','Giấy và dụng cụ văn phòng'),
('Nội thất','Bàn, ghế và tủ'),('Dịch vụ','Vận chuyển và bảo trì');
-- Toàn bộ công ty, số điện thoại và MST bên dưới là dữ liệu giả lập để học tập.
INSERT INTO suppliers(category_id,code,name,contact_name,phone,email,address,tax_code,status,note) VALUES
(1,'NCC001','Công nghệ An Phát Demo','Nguyễn Minh An','0900000001','anphat@example.com','Cầu Giấy, Hà Nội','0000000001','active','Đối tác thiết bị văn phòng.'),
(2,'NCC002','Văn phòng phẩm Bình Minh Demo','Trần Thu Hà','0900000002','binhminh@example.com','Thanh Xuân, Hà Nội','0000000002','active','Giao định kỳ hằng tháng.'),
(3,'NCC003','Nội thất Mộc Việt Demo','Lê Hoàng Nam','0900000003','mocviet@example.com','Hà Đông, Hà Nội','0000000003','active','Cần theo dõi thời gian giao hàng.'),
(4,'NCC004','Dịch vụ Thành Công Demo','Phạm Hải Anh','0900000004','thanhcong@example.com','Long Biên, Hà Nội','0000000004','active','Bảo trì thiết bị.'),
(1,'NCC005','Thiết bị Sao Mai Demo','Vũ Huy Hoàng','0900000005','saomai@example.com','Đống Đa, Hà Nội','0000000005','active','Phụ kiện máy tính.'),
(2,'NCC006','Giấy Việt Xanh Demo','Đỗ Mai Linh','0900000006','vietxanh@example.com','Hoàng Mai, Hà Nội','0000000006','inactive','Tạm ngừng hợp tác theo thỏa thuận.'),
(3,'NCC007','Nội thất Hòa An Demo','Bùi Quốc Hưng','0900000007','hoaan@example.com','Nam Từ Liêm, Hà Nội','0000000007','active','Nhà cung cấp mới, chưa đánh giá.'),
(4,'NCC008','Vận chuyển Đông Nam Demo','Phan Ngọc Minh','0900000008','dongnam@example.com','Gia Lâm, Hà Nội','0000000008','active','Vận chuyển nội thành.'),
(1,'NCC009','Điện tử Tân Tiến Demo','Ngô Đức Anh','0900000009','tantien@example.com','Bắc Từ Liêm, Hà Nội','0000000009','active','Linh kiện điện tử.'),
(2,'NCC010','Văn phòng An Nhiên Demo','Lý Thanh Tâm','0900000010','annhien@example.com','Hai Bà Trưng, Hà Nội','0000000010','active','Chưa có giao dịch đánh giá.');
INSERT INTO reviews(supplier_id,user_id,quality,delivery,price,review_date,comment) VALUES
(1,1,5,5,4,'2026-09-01','Thiết bị đúng mô tả, giao đúng hẹn.'),
(1,1,4,5,5,'2026-09-15','Giá hợp lý, hỗ trợ nhanh.'),
(2,1,4,4,4,'2026-09-03','Chất lượng ổn định.'),
(3,1,2,1,3,'2026-09-04','Giao trễ, sản phẩm cần hoàn thiện.'),
(3,1,3,2,2,'2026-09-18','Cần cải thiện tiến độ và giá.'),
(4,1,4,3,4,'2026-09-05','Dịch vụ đạt yêu cầu.'),
(5,1,5,4,4,'2026-09-06','Phụ kiện tốt.'),
(6,1,3,3,3,'2026-09-07','Chất lượng trung bình.'),
(8,1,4,5,4,'2026-09-08','Giao nhanh, hàng nguyên vẹn.'),
(9,1,3,4,3,'2026-09-09','Cần cải thiện giá.');

-- Module tiếp nhận nhu cầu và lựa chọn báo giá
-- Chọn database hiện có trước khi import. Không xóa hoặc sửa dữ liệu cũ.
CREATE TABLE IF NOT EXISTS purchase_requests (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 tracking_hash CHAR(64) NOT NULL UNIQUE,
 category_id INT UNSIGNED NOT NULL,
 customer_name VARCHAR(100) NOT NULL,
 phone VARCHAR(20) NOT NULL,
 email VARCHAR(150) NOT NULL DEFAULT '',
 item VARCHAR(150) NOT NULL,
 specification VARCHAR(1000) NOT NULL DEFAULT '',
 quantity INT UNSIGNED NOT NULL,
 budget BIGINT UNSIGNED NOT NULL,
 needed_by DATE NOT NULL,
 min_warranty SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 status ENUM('new','processing','completed','cancelled') NOT NULL DEFAULT 'new',
 price_weight TINYINT UNSIGNED NOT NULL DEFAULT 60,
 delivery_weight TINYINT UNSIGNED NOT NULL DEFAULT 25,
 warranty_weight TINYINT UNSIGNED NOT NULL DEFAULT 15,
 response_note VARCHAR(2000) NOT NULL DEFAULT '',
 version INT UNSIGNED NOT NULL DEFAULT 1,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 processing_at DATETIME NULL,
 resolved_at DATETIME NULL,
 INDEX idx_request_status_created(status,created_at),
 CONSTRAINT fk_request_category FOREIGN KEY(category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS supplier_quotes (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 request_id INT UNSIGNED NOT NULL,
 supplier_id INT UNSIGNED NOT NULL,
 supplier_name VARCHAR(150) NOT NULL,
 supplier_code VARCHAR(20) NOT NULL,
 price BIGINT UNSIGNED NOT NULL,
 shipping BIGINT UNSIGNED NOT NULL DEFAULT 0,
 days SMALLINT UNSIGNED NOT NULL,
 warranty SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_request_supplier(request_id,supplier_id),
 CONSTRAINT fk_quote_request FOREIGN KEY(request_id) REFERENCES purchase_requests(id) ON DELETE RESTRICT,
 CONSTRAINT fk_quote_supplier FOREIGN KEY(supplier_id) REFERENCES suppliers(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS quote_decisions (
 request_id INT UNSIGNED PRIMARY KEY,
 quote_id INT UNSIGNED NOT NULL UNIQUE,
 chosen_by INT UNSIGNED NOT NULL,
 reason VARCHAR(2000) NOT NULL,
 score DECIMAL(8,4) NOT NULL,
 evaluated_on DATE NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_decision_request FOREIGN KEY(request_id) REFERENCES purchase_requests(id) ON DELETE RESTRICT,
 CONSTRAINT fk_decision_quote FOREIGN KEY(quote_id) REFERENCES supplier_quotes(id) ON DELETE RESTRICT,
 CONSTRAINT fk_decision_admin FOREIGN KEY(chosen_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
