-- The local Desktop application user intentionally has no password.
-- MySQL's image skips MYSQL_USER creation when MYSQL_PASSWORD is empty.
CREATE USER IF NOT EXISTS 'bhatti'@'%' IDENTIFIED BY '';
GRANT ALL PRIVILEGES ON `bhatti_accounts`.* TO 'bhatti'@'%';
