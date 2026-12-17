-- Chapa online payment tracking table.
-- This table is created automatically by api/chapa_helper.php (ensureChapaTable).
-- You only need to run this manually if the auto-create fails (e.g. the DB user lacks CREATE privilege).
--
-- Run once in phpMyAdmin → interconnect_db → SQL tab.

USE interconnect_db;

CREATE TABLE IF NOT EXISTS chapa_payments (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    order_id        INT NOT NULL,
    tx_ref          VARCHAR(60) NOT NULL,
    amount          DECIMAL(14,2) NOT NULL,
    status          VARCHAR(20) NOT NULL DEFAULT 'initiated',
    chapa_reference VARCHAR(100) NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    paid_at         DATETIME NULL,
    UNIQUE KEY uq_chapa_tx (tx_ref),
    INDEX idx_chapa_order (order_id)
);

-- This column should already exist from payment_status.sql;
-- Included here for completeness (IF NOT EXISTS is not standard MySQL ALTER syntax,
-- so comment it out if the column already exists):
-- ALTER TABLE orders ADD COLUMN payment_status VARCHAR(30) NOT NULL DEFAULT 'Pending' AFTER payment_method;
