USE interconnect_db;

-- Optional: the API adds this column automatically the first time it is needed.
ALTER TABLE notifications ADD COLUMN IF NOT EXISTS related_id INT NULL;
