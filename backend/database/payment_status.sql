USE interconnect_db;

-- STEP 9.9: Add payment tracking to the existing orders table.
-- Run this ONCE in phpMyAdmin -> interconnect_db -> SQL.
ALTER TABLE orders
ADD COLUMN payment_status VARCHAR(30) NOT NULL DEFAULT 'Pending' AFTER payment_method;

-- Existing orders start as Pending. The Cooperative Admin can later mark them Paid,
-- Failed, or Refunded from the Payments page.
