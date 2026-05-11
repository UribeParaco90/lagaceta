-- ============================================
-- LA GACETA - Base de datos
-- Ejecutar este archivo una sola vez
-- ============================================

CREATE DATABASE IF NOT EXISTS lagaceta
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE lagaceta;

-- Tabla de usuarios
CREATE TABLE IF NOT EXISTS usuarios (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(100)  NOT NULL,
    username    VARCHAR(50)   NOT NULL UNIQUE,
    password    VARCHAR(255)  NOT NULL,
    email       VARCHAR(120),
    rol         ENUM('admin','periodista') NOT NULL DEFAULT 'periodista',
    activo      TINYINT(1)    NOT NULL DEFAULT 1,
    creado_en   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabla de artículos
CREATE TABLE IF NOT EXISTS articulos (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    titulo       VARCHAR(300)  NOT NULL,
    contenido    TEXT          NOT NULL,
    categoria    VARCHAR(50)   NOT NULL,
    estado       ENUM('borrador','publicado') NOT NULL DEFAULT 'borrador',
    autor_id     INT           NOT NULL,
    publicado_en DATETIME,
    creado_en    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (autor_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================
-- DATOS INICIALES (contraseña de todos: admin123)
-- ============================================
INSERT INTO usuarios (nombre, username, password, rol) VALUES
('Administrador', 'admin',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'admin');

INSERT INTO usuarios (nombre, username, password, email, rol) VALUES
('María García', 'mgarcia',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'mgarcia@lagaceta.co', 'periodista'),
('Carlos Ruiz', 'cruiz',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'cruiz@lagaceta.co', 'periodista');