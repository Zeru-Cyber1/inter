USE interconnect_db;

-- Optional: the API creates these automatically the first time they are needed.
-- Existing users are marked as verified when the column is first created.
ALTER TABLE users ADD COLUMN IF NOT EXISTS email_verified_at DATETIME NULL;

CREATE TABLE IF NOT EXISTS email_verifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    email VARCHAR(190) NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ev_token (token_hash),
    INDEX idx_ev_user (user_id, created_at)
);
