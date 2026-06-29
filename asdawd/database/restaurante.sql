CREATE DATABASE IF NOT EXISTS restaurante_gestion CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE restaurante_gestion;

CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  rol ENUM('admin','empleado') NOT NULL DEFAULT 'empleado',
  activo TINYINT(1) NOT NULL DEFAULT 1,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE metodos_pago (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL UNIQUE,
  activo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE productos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(140) NOT NULL,
  categoria VARCHAR(100) NOT NULL,
  precio DECIMAL(10,2) NOT NULL,
  descripcion TEXT NULL,
  disponible TINYINT(1) NOT NULL DEFAULT 1,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE clientes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(140) NOT NULL,
  telefono VARCHAR(40) NULL,
  documento VARCHAR(60) NULL,
  correo VARCHAR(160) NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE ventas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  cliente_id INT NULL,
  metodo_pago_id INT NOT NULL,
  mesa_cliente VARCHAR(80) NOT NULL,
  fecha DATETIME NOT NULL,
  total DECIMAL(10,2) NOT NULL DEFAULT 0,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
  FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE SET NULL,
  FOREIGN KEY (metodo_pago_id) REFERENCES metodos_pago(id)
) ENGINE=InnoDB;

CREATE TABLE detalle_ventas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  venta_id INT NOT NULL,
  producto_id INT NOT NULL,
  cantidad INT NOT NULL,
  precio_unitario DECIMAL(10,2) NOT NULL,
  subtotal DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (venta_id) REFERENCES ventas(id) ON DELETE CASCADE,
  FOREIGN KEY (producto_id) REFERENCES productos(id)
) ENGINE=InnoDB;

CREATE TABLE facturas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  cliente_id INT NULL,
  numero VARCHAR(60) NOT NULL UNIQUE,
  cliente_nombre VARCHAR(140) NOT NULL,
  documento VARCHAR(60) NOT NULL,
  fecha DATE NOT NULL,
  subtotal DECIMAL(10,2) NOT NULL,
  iva DECIMAL(10,2) NOT NULL,
  total DECIMAL(10,2) NOT NULL,
  estado ENUM('pagada','pendiente','anulada') NOT NULL DEFAULT 'pendiente',
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
  FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE detalle_facturas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  factura_id INT NOT NULL,
  descripcion VARCHAR(180) NOT NULL,
  cantidad INT NOT NULL,
  precio_unitario DECIMAL(10,2) NOT NULL,
  subtotal DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (factura_id) REFERENCES facturas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO usuarios (nombre, email, password, rol) VALUES
('Administrador', 'admin@restaurante.com', '$2y$12$9RPuKFcXtL7vblFfdKVwvu7d7ZAeymM5EMyw5M9vA1EgWKxxMnCyC', 'admin'),
('Empleado Demo', 'empleado@restaurante.com', '$2y$12$9RPuKFcXtL7vblFfdKVwvu7d7ZAeymM5EMyw5M9vA1EgWKxxMnCyC', 'empleado');

INSERT INTO metodos_pago (nombre) VALUES ('Efectivo'), ('Tarjeta'), ('Transferencia'), ('Delivery'), ('Otros');

INSERT INTO productos (nombre, categoria, precio, descripcion, disponible) VALUES
('Risotto de hongos', 'Platos principales', 420.00, 'Arroz cremoso con hongos frescos y parmesano.', 1),
('Ensalada mediterranea', 'Entradas', 260.00, 'Mix verde, aceitunas, tomate, queso y vinagreta.', 1),
('Lomo con papas rusticas', 'Platos principales', 590.00, 'Lomo grillado con guarnicion de papas.', 1),
('Tiramisu de la casa', 'Postres', 210.00, 'Postre italiano con cafe y mascarpone.', 1),
('Limonada jengibre', 'Bebidas', 130.00, 'Limonada natural con jengibre y menta.', 1);

INSERT INTO clientes (nombre, telefono, documento, correo) VALUES
('Cliente Mostrador', '', 'N/A', ''),
('Sofia Martinez', '099123456', '45678912-3', 'sofia@example.com');
