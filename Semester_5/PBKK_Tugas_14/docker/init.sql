CREATE DATABASE IF NOT EXISTS tiketin CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS tiketin_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL ON tiketin.* TO 'tiketin'@'%';
GRANT ALL ON tiketin_test.* TO 'tiketin'@'%';
