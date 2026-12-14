CREATE TABLE
  metodos_pago (
    id_metodo_pago INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(40) NOT NULL UNIQUE,
    descripcion VARCHAR(150) NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE
  ) ENGINE = InnoDB;

CREATE TABLE
  pedidos (
    id_pedido INT AUTO_INCREMENT PRIMARY KEY,
    id_cliente INT NOT NULL,
    id_cadete INT NULL,
    estado_pedido VARCHAR(40) NOT NULL DEFAULT 'Recibido',
    id_usuario INT NULL,
    id_metodo_pago INT NULL,
    tipo_entrega VARCHAR(10) NOT NULL DEFAULT 'Envio',
    fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_entrega DATETIME NULL,
    direccion_entrega VARCHAR(150) NOT NULL DEFAULT '',
    referencia_entrega VARCHAR(200) NULL,
    observaciones TEXT NULL,
    costo_envio DECIMAL(10, 2) NOT NULL DEFAULT 0,
    total DECIMAL(10, 2) NOT NULL DEFAULT 0,
    pagado BOOLEAN NOT NULL DEFAULT FALSE,
    CONSTRAINT fk_pedidos_cliente FOREIGN KEY (id_cliente) REFERENCES clientes (id_cliente),
    CONSTRAINT fk_pedidos_cadete FOREIGN KEY (id_cadete) REFERENCES cadetes (id_cadete) ON DELETE SET NULL,
    CONSTRAINT fk_pedidos_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario) ON DELETE SET NULL,
    CONSTRAINT fk_pedidos_pago FOREIGN KEY (id_metodo_pago) REFERENCES metodos_pago (id_metodo_pago) ON DELETE SET NULL,
    INDEX idx_pedidos_fecha (fecha_hora),
    INDEX idx_pedidos_entrega (fecha_entrega)
  ) ENGINE = InnoDB;

CREATE TABLE
  detalles_pedidos (
    id_detalle INT AUTO_INCREMENT PRIMARY KEY,
    id_pedido INT NOT NULL,
    id_plato INT NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10, 2) NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    observaciones VARCHAR(250) NULL,
    CONSTRAINT chk_dp_cantidad CHECK (cantidad > 0),
    CONSTRAINT fk_dp_pedido FOREIGN KEY (id_pedido) REFERENCES pedidos (id_pedido) ON DELETE CASCADE,
    CONSTRAINT fk_dp_plato FOREIGN KEY (id_plato) REFERENCES platos (id_plato)
  ) ENGINE = InnoDB;
