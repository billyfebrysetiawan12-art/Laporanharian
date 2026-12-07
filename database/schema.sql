CREATE DATABASE IF NOT EXISTS screen_manufacturing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE screen_manufacturing;

CREATE TABLE IF NOT EXISTS users (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, username VARCHAR(50) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL, role ENUM('admin','supervisor','leader','operator','warehouse','viewer') NOT NULL DEFAULT 'operator',
 is_active TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
 id INT AUTO_INCREMENT PRIMARY KEY, product_code VARCHAR(40) NOT NULL UNIQUE, product_name VARCHAR(150) NOT NULL,
 description TEXT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS machines (
 id INT AUTO_INCREMENT PRIMARY KEY, machine_code VARCHAR(40) NOT NULL UNIQUE, machine_name VARCHAR(100) NOT NULL,
 location VARCHAR(100) NULL, is_active TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS production_reports (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, report_date DATE NOT NULL, shift VARCHAR(30) NOT NULL,
 operator_name VARCHAR(100) NOT NULL, product_id INT NULL, machine_id INT NULL, target_qty INT NOT NULL DEFAULT 0,
 actual_qty INT NOT NULL DEFAULT 0, reject_qty INT NOT NULL DEFAULT 0, notes TEXT NULL,
 created_by INT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_prod_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE SET NULL,
 CONSTRAINT fk_prod_machine FOREIGN KEY(machine_id) REFERENCES machines(id) ON DELETE SET NULL,
 CONSTRAINT fk_prod_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_prod_date(report_date)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS daily_activities (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, activity_date DATE NOT NULL, shift VARCHAR(30) NULL,
 employee_name VARCHAR(100) NOT NULL, activity_type VARCHAR(100) NOT NULL, start_time TIME NULL,
 end_time TIME NULL, status ENUM('planned','in_progress','completed','blocked') NOT NULL DEFAULT 'completed',
 description TEXT NULL, created_by INT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_activity_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_activity_date(activity_date)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS materials (
 id INT AUTO_INCREMENT PRIMARY KEY, item_code VARCHAR(40) NOT NULL UNIQUE, item_name VARCHAR(150) NOT NULL,
 category VARCHAR(80) NULL, unit VARCHAR(30) NOT NULL DEFAULT 'pcs', stock_qty DECIMAL(12,2) NOT NULL DEFAULT 0,
 min_stock DECIMAL(12,2) NOT NULL DEFAULT 0, location VARCHAR(100) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS material_transactions (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, material_id INT NOT NULL,
 transaction_type ENUM('in','out','adjustment') NOT NULL, quantity DECIMAL(12,2) NOT NULL,
 transaction_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, reference_no VARCHAR(60) NULL,
 purpose VARCHAR(150) NULL, notes TEXT NULL, user_id INT NULL,
 CONSTRAINT fk_mt_material FOREIGN KEY(material_id) REFERENCES materials(id),
 CONSTRAINT fk_mt_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_mt_date(transaction_date)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS screen_frames (
 id INT AUTO_INCREMENT PRIMARY KEY, frame_code VARCHAR(50) NOT NULL UNIQUE, length_cm DECIMAL(8,2) NULL,
 width_cm DECIMAL(8,2) NULL, mesh_type VARCHAR(80) NULL, condition_status ENUM('good','repair','damaged') NOT NULL DEFAULT 'good',
 availability_status ENUM('available','in_use','maintenance','damaged') NOT NULL DEFAULT 'available',
 storage_location VARCHAR(100) NULL, notes TEXT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_frame_status(availability_status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS frame_transactions (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, frame_id INT NOT NULL,
 transaction_type ENUM('checkout','return','maintenance','damage') NOT NULL,
 transaction_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, operator_name VARCHAR(100) NULL,
 product_name VARCHAR(150) NULL, reference_no VARCHAR(60) NULL, notes TEXT NULL, user_id INT NULL,
 CONSTRAINT fk_ft_frame FOREIGN KEY(frame_id) REFERENCES screen_frames(id),
 CONSTRAINT fk_ft_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS screen_images (
 id INT AUTO_INCREMENT PRIMARY KEY, image_code VARCHAR(50) NOT NULL UNIQUE, image_name VARCHAR(150) NOT NULL,
 image_type ENUM('digital','physical') NOT NULL DEFAULT 'digital', product_name VARCHAR(150) NULL,
 mesh_type VARCHAR(80) NULL, frame_id INT NULL, file_path VARCHAR(255) NULL,
 image_status ENUM('active','inactive','maintenance') NOT NULL DEFAULT 'active',
 notes TEXT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_image_frame FOREIGN KEY(frame_id) REFERENCES screen_frames(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit_logs (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, action VARCHAR(100) NOT NULL,
 detail TEXT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_audit_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
