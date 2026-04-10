CREATE DATABASE IF NOT EXISTS milestone;
USE milestone;
CREATE TABLE IF NOT EXISTS users (
    username PRIMARY KEY,
    password VARCHAR(200) NOT NULL,
    email VARCHAR(100) NOT NULL,
    photoId TIMESTAMP DEFAULT 'default.jpg'
	perms ENUM('adm', 'edt', 'usr')
);
CREATE TABLE IF NOT EXISTS 'log' (
    timestamp DATETIME(3) PRIMARY KEY,
    ip VARCHAR(64) NOT NULL,
);
INSERT INTO users (username, password, email, photoId, perms) VALUES 
('admin', '$2a$12$Gmdz.CL.BpQPRM5pXbEsmO9fRHAUoUGn/I7CgXZQtF74Jn6nb0Xsq', 'admin@gmail.com', 'default.jpg', 'adm');