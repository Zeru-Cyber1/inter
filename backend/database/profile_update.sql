USE interconnect_db;

-- Optional: the API adds these columns automatically on first use.
-- Run this by hand only if you prefer to (MariaDB / XAMPP syntax).
ALTER TABLE users ADD COLUMN IF NOT EXISTS location VARCHAR(150) NULL AFTER organization;
ALTER TABLE users ADD COLUMN IF NOT EXISTS bio TEXT NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS avatar VARCHAR(255) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS bank_name VARCHAR(80) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS bank_account_name VARCHAR(100) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS bank_account_number VARCHAR(30) NULL;
