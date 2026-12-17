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
