USE interconnect_db;

-- Optional: the API creates these automatically the first time they are needed.
-- Existing users are marked as verified when the column is first created.
ALTER TABLE users ADD COLUMN IF NOT EXISTS phone_verified_at DATETIME NULL;

CREATE TABLE IF NOT EXISTS sms_verifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    phone VARCHAR(20) NOT NULL,
    code_hash CHAR(64) NOT NULL,
    attempts TINYINT NOT NULL DEFAULT 0,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_sv_user (user_id, created_at)
);
