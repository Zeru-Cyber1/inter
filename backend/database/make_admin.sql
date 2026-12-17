USE interconnect_db;

-- Make ONE existing account a System Admin. Replace the email, then run it in phpMyAdmin.
UPDATE users SET role = 'System Admin' WHERE email = 'YOUR_EMAIL_HERE';
