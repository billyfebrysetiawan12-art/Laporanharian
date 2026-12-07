-- Screen Manufacturing Management System
-- Migration: persediaan material khusus ruangan Screen
-- Jalankan SATU KALI pada database screen_manufacturing yang sudah ada.
-- Tidak menghapus/mengubah nilai stok lama pada materials.stock_qty atau material_transactions.

ALTER TABLE materials ADD COLUMN description TEXT NULL AFTER location;
ALTER TABLE daily_activities ADD COLUMN submission_token CHAR(64) NULL;
ALTER TABLE daily_activities ADD UNIQUE KEY uq_daily_activity_submission_token (submission_token);

CREATE TABLE IF NOT EXISTS screen_material_stock (
    material_id INT NOT NULL PRIMARY KEY,
    stock_qty DECIMAL(14,2) NOT NULL DEFAULT 0,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_sms_material FOREIGN KEY (material_id) REFERENCES materials(id) ON DELETE RESTRICT,
    CONSTRAINT chk_sms_stock_nonnegative CHECK (stock_qty >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Master material lama otomatis dibuatkan saldo ruangan = 0.
-- Saldo lama tidak disalin karena sebelumnya tidak diketahui apakah stok perusahaan atau stok ruangan.
INSERT IGNORE INTO screen_material_stock (material_id, stock_qty)
SELECT id, 0 FROM materials;

CREATE TABLE IF NOT EXISTS screen_material_transactions (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    material_id INT NOT NULL,
    transaction_type ENUM('in','out','use','return','adjustment') NOT NULL,
    quantity DECIMAL(14,2) NOT NULL,
    stock_before DECIMAL(14,2) NOT NULL,
    stock_after DECIMAL(14,2) NOT NULL,
    transaction_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    activity_id BIGINT NULL,
    reference_no VARCHAR(80) NULL,
    request_token CHAR(64) NULL,
    purpose VARCHAR(180) NULL,
    notes TEXT NULL,
    user_id INT NULL,
    CONSTRAINT fk_smt_material FOREIGN KEY (material_id) REFERENCES materials(id) ON DELETE RESTRICT,
    CONSTRAINT fk_smt_activity FOREIGN KEY (activity_id) REFERENCES daily_activities(id) ON DELETE SET NULL,
    CONSTRAINT fk_smt_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT chk_smt_quantity_positive CHECK (quantity > 0),
    INDEX idx_smt_date (transaction_date),
    INDEX idx_smt_material_date (material_id, transaction_date),
    INDEX idx_smt_activity (activity_id),
    UNIQUE KEY uq_smt_request_token (request_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity_material_usages (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    activity_id BIGINT NOT NULL,
    material_id INT NOT NULL,
    quantity DECIMAL(14,2) NOT NULL,
    transaction_id BIGINT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_amu_activity FOREIGN KEY (activity_id) REFERENCES daily_activities(id) ON DELETE CASCADE,
    CONSTRAINT fk_amu_material FOREIGN KEY (material_id) REFERENCES materials(id) ON DELETE RESTRICT,
    CONSTRAINT fk_amu_transaction FOREIGN KEY (transaction_id) REFERENCES screen_material_transactions(id) ON DELETE SET NULL,
    CONSTRAINT chk_amu_quantity_positive CHECK (quantity > 0),
    UNIQUE KEY uq_activity_material (activity_id, material_id),
    INDEX idx_amu_material (material_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Catatan: materials.stock_qty dan material_transactions dipertahankan untuk kompatibilitas
-- dengan data/modul lama. Halaman Stok Material Ruangan hanya membaca screen_material_stock.
