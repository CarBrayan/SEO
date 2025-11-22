-- Script de creación de la base de datos para el proyecto Terminal de Transporte

-- Crear base de datos si no existe
CREATE DATABASE IF NOT EXISTS terminal_transporte CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE terminal_transporte;

-- Tabla de empresas de transporte
DROP TABLE IF EXISTS empresas;
CREATE TABLE empresas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT
) ENGINE=InnoDB;

INSERT INTO empresas (nombre, descripcion) VALUES
('Concorde', 'Transporte intermunicipal de calidad'),
('Rápido Duitama', 'Rapidez y seguridad'),
('Expreso Alianza', 'Unidos por el mejor servicio de transporte');

-- Tabla de rutas
DROP TABLE IF EXISTS rutas;
CREATE TABLE rutas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    origen VARCHAR(100) NOT NULL,
    destino VARCHAR(100) NOT NULL,
    precio DECIMAL(10,2) NOT NULL
) ENGINE=InnoDB;

INSERT INTO rutas (origen, destino, precio) VALUES
('Bogotá','Zipaquirá',25000),
('Tunja','Duitama',15000),
('Medellín','Cali',80000),
('Bogotá','Tunja',30000);

-- Tabla de horarios
DROP TABLE IF EXISTS horarios;
CREATE TABLE horarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ruta_id INT NOT NULL,
    hora_salida TIME NOT NULL,
    FOREIGN KEY (ruta_id) REFERENCES rutas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO horarios (ruta_id, hora_salida) VALUES
(1,'06:00'), (1,'12:00'),
(2,'08:00'), (2,'14:00'),
(3,'07:00'), (3,'15:00'),
(4,'09:00'), (4,'18:00');

-- Tabla de vehículos
DROP TABLE IF EXISTS vehiculos;
CREATE TABLE vehiculos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT NOT NULL,
    tipo VARCHAR(50) NOT NULL,
    capacidad INT NOT NULL,
    placa VARCHAR(20),
    FOREIGN KEY (empresa_id) REFERENCES empresas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO vehiculos (empresa_id, tipo, capacidad, placa) VALUES
(1,'Bus',40,'ABC123'),
(2,'Buseta',30,'XYZ789'),
(3,'Microbus',20,'MNO456');

-- Tabla de usuarios
DROP TABLE IF EXISTS usuarios;
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rol ENUM('admin','vendedor','cliente') DEFAULT 'cliente'
) ENGINE=InnoDB;

INSERT INTO usuarios (nombre, email, password, rol) VALUES
('Administrador','admin@demo.com',MD5('123456'),'admin'),
('Vendedor','vendedor@demo.com',MD5('123456'),'vendedor'),
('Cliente','cliente@demo.com',MD5('123456'),'cliente');

-- Tabla de compras de tiquetes
DROP TABLE IF EXISTS compras;
CREATE TABLE compras (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    ruta_id INT NOT NULL,
    fecha DATE NOT NULL,
    hora_salida TIME NOT NULL,
    cantidad_personas INT NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    metodo_pago VARCHAR(20),
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (ruta_id) REFERENCES rutas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Tabla de mensajes de contacto
DROP TABLE IF EXISTS contactos;
CREATE TABLE contactos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    telefono VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL,
    asunto VARCHAR(100) NOT NULL,
    mensaje TEXT NOT NULL,
    fecha_envio DATETIME NOT NULL
) ENGINE=InnoDB;
