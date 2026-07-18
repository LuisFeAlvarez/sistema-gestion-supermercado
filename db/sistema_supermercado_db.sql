CREATE DATABASE IF NOT EXISTS sistema_supermercado;
USE sistema_supermercado;

CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    rut VARCHAR(12) UNIQUE NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    clave VARCHAR(255) NOT NULL,
    rol ENUM('Administrador', 'Jefe de Local', 'Encargado de Bodega') NOT NULL
);

CREATE TABLE asistencia (
    id_asistencia INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    tipo_registro ENUM('Entrada', 'Salida') NOT NULL,
    fecha_hora DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
);

CREATE TABLE productos (
    id_producto INT AUTO_INCREMENT PRIMARY KEY,
    codigo_barra VARCHAR(50) UNIQUE NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    stock INT NOT NULL DEFAULT 0
);

CREATE TABLE mermas (
    id_merma INT AUTO_INCREMENT PRIMARY KEY,
    id_producto INT NOT NULL,
    id_usuario INT NOT NULL,
    cantidad INT NOT NULL,
    motivo VARCHAR(100) NOT NULL,
    fecha_registro DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_producto) REFERENCES productos(id_producto),
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
);

-- Insertar datos de prueba
INSERT INTO usuarios (rut, nombre, clave, rol) VALUES 
('11111111-1', 'Admin General', '123456', 'Administrador'),
('22222222-2', 'Jefe Operativo', '123456', 'Jefe de Local'),
('33333333-3', 'Bodeguero Central', '123456', 'Encargado de Bodega');

INSERT INTO productos (codigo_barra, nombre, stock) VALUES 
('78012345', 'Leche Entera 1L', 50),
('78054321', 'Pan de Molde', 20);