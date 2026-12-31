-- Yalnizca veritabani ILK olusturulurken calisir: testler icin ayri veritabani.
CREATE DATABASE IF NOT EXISTS healthdesk_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON healthdesk_test.* TO 'healthdesk'@'%';
