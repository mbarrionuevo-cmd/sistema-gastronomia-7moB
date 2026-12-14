CREATE TABLE
  categorias (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(60) NOT NULL UNIQUE,
    descripcion VARCHAR(150) NULL,
    orden INT NOT NULL DEFAULT 0,
    activo BOOLEAN NOT NULL DEFAULT TRUE
  ) ENGINE = InnoDB;

CREATE TABLE
  platos (
    id_plato INT AUTO_INCREMENT PRIMARY KEY,
    id_categoria INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT NULL,
    precio DECIMAL(10, 2) NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    apto_celiaco BOOLEAN NOT NULL DEFAULT FALSE,
    vegetariano BOOLEAN NOT NULL DEFAULT FALSE,
    destacado BOOLEAN NOT NULL DEFAULT FALSE,
    imagen_url VARCHAR(255) NULL,
    tiempo_preparacion INT NOT NULL DEFAULT 20,
    CONSTRAINT chk_platos_precio CHECK (precio >= 0),
    CONSTRAINT fk_platos_categoria FOREIGN KEY (id_categoria) REFERENCES categorias (id_categoria)
  ) ENGINE = InnoDB;