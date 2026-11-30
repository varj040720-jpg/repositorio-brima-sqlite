-- ============================================================
-- BRIMA López - Tablas para Módulos de Medicina y Nutrición
-- Ejecutar en phpMyAdmin (XAMPP) sobre la base de datos: brima_lopez
-- Las tablas de Fisioterapia (pacientes_fisioterapia, etc.) NO se tocan.
-- ============================================================

USE brima_lopez;

-- ----------------------------------------------------------
-- MÓDULO MEDICINA
-- ----------------------------------------------------------

CREATE TABLE IF NOT EXISTS servicios_medicina (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    precio DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    descripcion VARCHAR(255) DEFAULT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pacientes_medicina (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATE DEFAULT NULL,
    hora TIME DEFAULT NULL,
    nombre VARCHAR(150) NOT NULL,
    telefono VARCHAR(30) DEFAULT NULL,
    motivo_consulta TEXT DEFAULT NULL,
    diagnostico TEXT DEFAULT NULL,
    tratamiento TEXT DEFAULT NULL,
    nota_especial TEXT DEFAULT NULL,
    precio_pagar DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    pago DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    asistio ENUM('Pendiente','Asistió','No asistió','Cancelado') NOT NULL DEFAULT 'Pendiente',
    monto_descuento DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    cupon VARCHAR(100) DEFAULT NULL,
    es_gratuito TINYINT(1) NOT NULL DEFAULT 0,
    servicio_descuento_id INT DEFAULT NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS paciente_servicios_medicina (
    id INT AUTO_INCREMENT PRIMARY KEY,
    paciente_id INT NOT NULL,
    servicio_id INT NOT NULL,
    FOREIGN KEY (paciente_id) REFERENCES pacientes_medicina(id) ON DELETE CASCADE,
    FOREIGN KEY (servicio_id) REFERENCES servicios_medicina(id) ON DELETE RESTRICT,
    UNIQUE KEY uk_pac_serv_med (paciente_id, servicio_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Servicios de ejemplo para Medicina
INSERT INTO servicios_medicina (nombre, precio, descripcion) VALUES
('Consulta general', 400.00, 'Consulta médica de primera vez o seguimiento'),
('Consulta de seguimiento', 300.00, 'Control de paciente ya diagnosticado'),
('Receta / Valoración rápida', 200.00, 'Emisión de receta o revisión breve')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre);

-- ----------------------------------------------------------
-- MÓDULO NUTRICIÓN
-- ----------------------------------------------------------

CREATE TABLE IF NOT EXISTS servicios_nutricion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    precio DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    descripcion VARCHAR(255) DEFAULT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pacientes_nutricion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATE DEFAULT NULL,
    hora TIME DEFAULT NULL,
    nombre VARCHAR(150) NOT NULL,
    telefono VARCHAR(30) DEFAULT NULL,
    peso DECIMAL(6,2) DEFAULT NULL COMMENT 'kg',
    talla DECIMAL(5,2) DEFAULT NULL COMMENT 'metros, ej: 1.70',
    imc DECIMAL(5,2) DEFAULT NULL,
    objetivo VARCHAR(255) DEFAULT NULL,
    plan_alimenticio TEXT DEFAULT NULL,
    nota_especial TEXT DEFAULT NULL,
    precio_pagar DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    pago DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    asistio ENUM('Pendiente','Asistió','No asistió','Cancelado') NOT NULL DEFAULT 'Pendiente',
    monto_descuento DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    cupon VARCHAR(100) DEFAULT NULL,
    es_gratuito TINYINT(1) NOT NULL DEFAULT 0,
    servicio_descuento_id INT DEFAULT NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS paciente_servicios_nutricion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    paciente_id INT NOT NULL,
    servicio_id INT NOT NULL,
    FOREIGN KEY (paciente_id) REFERENCES pacientes_nutricion(id) ON DELETE CASCADE,
    FOREIGN KEY (servicio_id) REFERENCES servicios_nutricion(id) ON DELETE RESTRICT,
    UNIQUE KEY uk_pac_serv_nut (paciente_id, servicio_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Servicios de ejemplo para Nutrición
INSERT INTO servicios_nutricion (nombre, precio, descripcion) VALUES
('Consulta nutricional inicial', 450.00, 'Valoración antropométrica y plan inicial'),
('Seguimiento nutricional', 350.00, 'Control de avance y ajuste de plan'),
('Plan alimenticio personalizado', 500.00, 'Diseño de menú semanal detallado')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre);

-- ============================================================
-- Verificación rápida (opcional):
-- SHOW TABLES LIKE 'pacientes_%';
-- SHOW TABLES LIKE 'servicios_%';
-- ============================================================
