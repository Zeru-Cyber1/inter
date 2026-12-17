USE interconnect_db;

-- Optional: the API adds these columns by itself the first time they are needed.
-- (The new account type "Logistics" is just a value of users.role; nothing to change for it.)
ALTER TABLE orders ADD COLUMN IF NOT EXISTS received_at DATETIME NULL;
ALTER TABLE orders ADD COLUMN IF NOT EXISTS video_token VARCHAR(32) NULL;
ALTER TABLE orders ADD COLUMN IF NOT EXISTS carrier_id INT NULL;
ALTER TABLE orders ADD COLUMN IF NOT EXISTS carrier_accepted_at DATETIME NULL;
ALTER TABLE orders ADD COLUMN IF NOT EXISTS dispatched_at DATETIME NULL;
