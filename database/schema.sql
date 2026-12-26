-- XAMPP MySQL / MariaDB. All monetary amounts are integer centavos.
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS tenants (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(200) NOT NULL, email VARCHAR(254) NOT NULL, contact VARCHAR(80) NOT NULL, status ENUM('active','moved_out') NOT NULL DEFAULT 'active', move_in DATE NOT NULL, move_out DATE NULL, final_covered_period CHAR(7) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS users (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, username VARCHAR(100) UNIQUE NOT NULL, email VARCHAR(254) NULL, password_hash VARCHAR(255) NOT NULL, role ENUM('admin','staff','tenant') NOT NULL, name VARCHAR(200) NOT NULL, tenant_id INT UNSIGNED UNIQUE NULL, active TINYINT DEFAULT 1, must_change TINYINT DEFAULT 1, UNIQUE KEY uq_users_email (email), FOREIGN KEY(tenant_id) REFERENCES tenants(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS tenant_qr_codes (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id INT UNSIGNED NOT NULL, token CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, status ENUM('active','revoked') NOT NULL DEFAULT 'active', active_tenant INT UNSIGNED GENERATED ALWAYS AS (CASE WHEN status='active' THEN tenant_id ELSE NULL END) STORED, generated_by INT UNSIGNED NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, revoked_at DATETIME NULL, UNIQUE KEY uq_tenant_qr_token (token), UNIQUE KEY uq_tenant_qr_active_tenant (active_tenant), KEY ix_tenant_qr_tenant (tenant_id,id), FOREIGN KEY(tenant_id) REFERENCES tenants(id), FOREIGN KEY(generated_by) REFERENCES users(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS rooms (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, number VARCHAR(50) UNIQUE NOT NULL, capacity INT NOT NULL CHECK(capacity BETWEEN 1 AND 30), rent BIGINT NOT NULL CHECK(rent>=0), fixed_electricity BIGINT NULL CHECK(fixed_electricity>=0), fixed_water BIGINT NULL CHECK(fixed_water>=0), status ENUM('active','maintenance') DEFAULT 'active') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS bed_spaces (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, room_id INT UNSIGNED NOT NULL, label VARCHAR(50) NOT NULL, UNIQUE(room_id,label), FOREIGN KEY(room_id) REFERENCES rooms(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS tenant_assignments (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id INT UNSIGNED NOT NULL, bed_id INT UNSIGNED NOT NULL, start_date DATE NOT NULL, end_date DATE NULL, active_bed INT UNSIGNED GENERATED ALWAYS AS (CASE WHEN end_date IS NULL THEN bed_id ELSE NULL END) STORED UNIQUE, active_tenant INT UNSIGNED GENERATED ALWAYS AS (CASE WHEN end_date IS NULL THEN tenant_id ELSE NULL END) STORED UNIQUE, FOREIGN KEY(tenant_id) REFERENCES tenants(id), FOREIGN KEY(bed_id) REFERENCES bed_spaces(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS billing (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id INT UNSIGNED NOT NULL, assignment_id INT UNSIGNED NOT NULL, period CHAR(7) NOT NULL, cutoff DATE NOT NULL, due_date DATE NOT NULL, rent BIGINT NOT NULL CHECK(rent>=0), electricity BIGINT NOT NULL CHECK(electricity>=0), water BIGINT NOT NULL CHECK(water>=0), previous_balance BIGINT NOT NULL DEFAULT 0 CHECK(previous_balance>=0), total_due BIGINT NOT NULL CHECK(total_due>=0), deposit_credit BIGINT NOT NULL DEFAULT 0 CHECK(deposit_credit>=0), advance_credit BIGINT NOT NULL DEFAULT 0 CHECK(advance_credit>=0), carried_to INT UNSIGNED NULL, created_by INT UNSIGNED NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE(tenant_id,period), KEY(due_date), FOREIGN KEY(tenant_id) REFERENCES tenants(id), FOREIGN KEY(assignment_id) REFERENCES tenant_assignments(id), FOREIGN KEY(carried_to) REFERENCES billing(id), FOREIGN KEY(created_by) REFERENCES users(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS billing_adjustments (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, billing_id INT UNSIGNED NOT NULL, type ENUM('discount','adjustment') NOT NULL, amount BIGINT NOT NULL, reason TEXT NOT NULL, created_by INT UNSIGNED NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(billing_id) REFERENCES billing(id), FOREIGN KEY(created_by) REFERENCES users(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS utility_charges (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, billing_id INT UNSIGNED NOT NULL, type ENUM('water','electricity') NOT NULL, amount BIGINT NOT NULL CHECK(amount>=0), UNIQUE(billing_id,type), FOREIGN KEY(billing_id) REFERENCES billing(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS payments (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, billing_id INT UNSIGNED NULL, tenant_id INT UNSIGNED NOT NULL, amount BIGINT NOT NULL CHECK(amount>0), method ENUM('GCash','Cash','Personal Payment','Deposit') NOT NULL, payer VARCHAR(200) NOT NULL, payment_date DATE NOT NULL, reference VARCHAR(150) NULL, received_by INT UNSIGNED NOT NULL, idempotency_key VARCHAR(100) UNIQUE NOT NULL, balance_after BIGINT NULL, voided_at DATETIME NULL, voided_by INT UNSIGNED NULL, void_reason TEXT NULL, gcash_reference VARCHAR(150) GENERATED ALWAYS AS (CASE WHEN method='GCash' THEN reference ELSE NULL END) STORED UNIQUE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY(payment_date), FOREIGN KEY(billing_id) REFERENCES billing(id), FOREIGN KEY(tenant_id) REFERENCES tenants(id), FOREIGN KEY(received_by) REFERENCES users(id), FOREIGN KEY(voided_by) REFERENCES users(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS advance_applications (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, advance_payment_id INT UNSIGNED NOT NULL, tenant_id INT UNSIGNED NOT NULL, billing_id INT UNSIGNED NOT NULL, amount BIGINT NOT NULL CHECK(amount>0), applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, applied_by INT UNSIGNED NULL, voided_at DATETIME NULL, voided_by INT UNSIGNED NULL, void_reason TEXT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uq_advance_application_payment (advance_payment_id), UNIQUE KEY uq_advance_application_bill (billing_id), KEY ix_advance_application_tenant (tenant_id,billing_id), FOREIGN KEY(advance_payment_id) REFERENCES payments(id), FOREIGN KEY(tenant_id) REFERENCES tenants(id), FOREIGN KEY(billing_id) REFERENCES billing(id), FOREIGN KEY(applied_by) REFERENCES users(id), FOREIGN KEY(voided_by) REFERENCES users(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS billing_utility_waivers (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, billing_id INT UNSIGNED NOT NULL, tenant_id INT UNSIGNED NOT NULL, period CHAR(7) NOT NULL, original_electricity BIGINT NOT NULL CHECK(original_electricity>=0), original_water BIGINT NOT NULL CHECK(original_water>=0), waived_amount BIGINT NOT NULL CHECK(waived_amount>=0), status ENUM('WAIVED') NOT NULL DEFAULT 'WAIVED', reason TEXT NOT NULL, review_required TINYINT(1) NOT NULL DEFAULT 0, review_note TEXT NULL, applied_by INT UNSIGNED NULL, applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, reviewed_by INT UNSIGNED NULL, reviewed_at DATETIME NULL, review_resolution TEXT NULL, UNIQUE KEY uq_billing_utility_waiver_bill (billing_id), KEY ix_utility_waiver_tenant_period (tenant_id,period), FOREIGN KEY(billing_id) REFERENCES billing(id), FOREIGN KEY(tenant_id) REFERENCES tenants(id), FOREIGN KEY(applied_by) REFERENCES users(id), FOREIGN KEY(reviewed_by) REFERENCES users(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS deposits (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id INT UNSIGNED NOT NULL, amount BIGINT NOT NULL CHECK(amount>0), received_date DATE NOT NULL, refund_amount BIGINT NULL CHECK(refund_amount>=0 AND refund_amount<=amount), deduction_reason TEXT NULL, refunded_date DATE NULL, applied_billing_id INT UNSIGNED NULL, applied_amount BIGINT NOT NULL DEFAULT 0 CHECK(applied_amount>=0), applied_at DATETIME NULL, recorded_by INT UNSIGNED NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uq_deposits_applied_billing_id (applied_billing_id), FOREIGN KEY(tenant_id) REFERENCES tenants(id), CONSTRAINT fk_deposits_applied_billing FOREIGN KEY(applied_billing_id) REFERENCES billing(id), FOREIGN KEY(recorded_by) REFERENCES users(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS occupancy_scans (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, room_id INT UNSIGNED NOT NULL, detected_count INT NOT NULL CHECK(detected_count>=0), registered_count INT NOT NULL, capacity INT NOT NULL, source ENUM('manual','camera') NOT NULL, notes TEXT NULL, scanned_by INT UNSIGNED NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(room_id) REFERENCES rooms(id), FOREIGN KEY(scanned_by) REFERENCES users(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS notifications (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id INT UNSIGNED NOT NULL, billing_id INT UNSIGNED NULL, type VARCHAR(30) NOT NULL, email VARCHAR(254) NOT NULL, subject VARCHAR(255) NOT NULL, message TEXT NOT NULL, status ENUM('queued','sent','failed') DEFAULT 'queued', error TEXT NULL, sent_at DATETIME NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, dedup_key VARCHAR(150) UNIQUE NULL, FOREIGN KEY(tenant_id) REFERENCES tenants(id), FOREIGN KEY(billing_id) REFERENCES billing(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS audit_logs (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NULL, action VARCHAR(255) NOT NULL, record_type VARCHAR(80) NULL, record_id INT UNSIGNED NULL, details TEXT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES users(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS login_attempts (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, identity CHAR(64) NOT NULL, attempted_at BIGINT NOT NULL, KEY(identity,attempted_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS settings (`key` VARCHAR(80) PRIMARY KEY, value TEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS maintenance_requests (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id INT UNSIGNED NOT NULL, room_id INT UNSIGNED NOT NULL, title VARCHAR(200) NOT NULL, description TEXT NOT NULL, priority ENUM('normal','urgent') DEFAULT 'normal', status ENUM('open','in_progress','resolved') DEFAULT 'open', admin_note TEXT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NULL, FOREIGN KEY(tenant_id) REFERENCES tenants(id), FOREIGN KEY(room_id) REFERENCES rooms(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS announcements (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, title VARCHAR(200) NOT NULL, message TEXT NOT NULL, expires_on DATE NULL, active TINYINT DEFAULT 1, created_by INT UNSIGNED NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(created_by) REFERENCES users(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS payment_submissions (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id INT UNSIGNED NOT NULL, billing_id INT UNSIGNED NOT NULL,
 amount BIGINT NOT NULL CHECK(amount>0), payer VARCHAR(200) NOT NULL, payment_date DATE NOT NULL,
 reference VARCHAR(150) NOT NULL, proof_file VARCHAR(100) NULL, notes TEXT NULL,
 status ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
 active_reference VARCHAR(150) GENERATED ALWAYS AS (CASE WHEN status IN ('pending','approved') THEN reference ELSE NULL END) STORED UNIQUE,
 submission_key VARCHAR(100) UNIQUE NOT NULL, payment_id INT UNSIGNED NULL UNIQUE,
 reviewed_by INT UNSIGNED NULL, review_note TEXT NULL, reviewed_at DATETIME NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(tenant_id) REFERENCES tenants(id), FOREIGN KEY(billing_id) REFERENCES billing(id),
 FOREIGN KEY(payment_id) REFERENCES payments(id), FOREIGN KEY(reviewed_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cash_payment_requests (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, request_key VARCHAR(100) NOT NULL UNIQUE,
 tenant_id INT UNSIGNED NOT NULL, billing_id INT UNSIGNED NOT NULL, amount BIGINT NOT NULL CHECK(amount>0),
 payer VARCHAR(200) NOT NULL, status ENUM('pending','confirmed','declined') NOT NULL DEFAULT 'pending',
 payment_id INT UNSIGNED NULL UNIQUE, review_note TEXT NULL, reviewed_by INT UNSIGNED NULL,
 reviewed_at DATETIME NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 KEY ix_cash_payment_requests_status_id (status,id),
 FOREIGN KEY(tenant_id) REFERENCES tenants(id), FOREIGN KEY(billing_id) REFERENCES billing(id),
 FOREIGN KEY(payment_id) REFERENCES payments(id), FOREIGN KEY(reviewed_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS tenant_inquiries (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id INT UNSIGNED NOT NULL,
 category ENUM('Billing','Payment','Room assignment','Deposit','Other') NOT NULL,
 subject VARCHAR(200) NOT NULL, message TEXT NOT NULL,
 status ENUM('open','resolved') NOT NULL DEFAULT 'open', reply TEXT NULL,
 replied_by INT UNSIGNED NULL, replied_at DATETIME NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(tenant_id) REFERENCES tenants(id), FOREIGN KEY(replied_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS move_out_requests (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id INT UNSIGNED NOT NULL, requested_by INT UNSIGNED NOT NULL,
 room_id INT UNSIGNED NULL, bed_id INT UNSIGNED NULL, room_number VARCHAR(50) NULL, bed_label VARCHAR(50) NULL,
 deposit_id INT UNSIGNED NULL, deposit_amount BIGINT NOT NULL DEFAULT 0,
 covered_month CHAR(7) NULL, requested_move_out_date DATE NOT NULL, approved_move_out_date DATE NULL, actual_move_out_date DATE NULL,
 status ENUM('pending','approved','rejected','cancelled','completed') NOT NULL DEFAULT 'pending',
 tenant_note TEXT NULL, admin_note TEXT NULL, reviewed_by INT UNSIGNED NULL, reviewed_at DATETIME NULL, processed_at DATETIME NULL,
 billing_id INT UNSIGNED NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 KEY ix_move_out_requests_tenant (tenant_id,status,id), KEY ix_move_out_requests_status (status,approved_move_out_date),
 FOREIGN KEY(tenant_id) REFERENCES tenants(id), FOREIGN KEY(requested_by) REFERENCES users(id), FOREIGN KEY(room_id) REFERENCES rooms(id),
 FOREIGN KEY(bed_id) REFERENCES bed_spaces(id), FOREIGN KEY(deposit_id) REFERENCES deposits(id), FOREIGN KEY(reviewed_by) REFERENCES users(id), FOREIGN KEY(billing_id) REFERENCES billing(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS password_reset_otps (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 email VARCHAR(254) NOT NULL,
 otp_hash VARCHAR(255) NOT NULL,
 expires_at DATETIME NOT NULL,
 attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
 max_attempts TINYINT UNSIGNED NOT NULL DEFAULT 5,
 resend_available_at DATETIME NOT NULL,
 verified_at DATETIME NULL,
 used_at DATETIME NULL,
 request_ip_hash CHAR(64) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 KEY ix_password_reset_otps_user (user_id,created_at),
 KEY ix_password_reset_otps_email (email,created_at),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
