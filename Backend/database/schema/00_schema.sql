CREATE TABLE
  roles (
    id_rol INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(60) NOT NULL UNIQUE,
    descripcion VARCHAR(150) NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE
  ) ENGINE = InnoDB;

CREATE TABLE
  usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nombre_usuario VARCHAR(50) NOT NULL UNIQUE,
    nombre VARCHAR(60) NOT NULL,
    apellido VARCHAR(60) NOT NULL,
    documento VARCHAR(255) NULL,
    id_fiscal VARCHAR(255) NULL,
    email VARCHAR(120) NULL,
    telefono VARCHAR(25) NULL,
    password_hash VARCHAR(255) NOT NULL,
    doble_factor BOOLEAN NOT NULL DEFAULT FALSE,
    intentos_fallidos INT NOT NULL DEFAULT 0,
    bloqueado_hasta DATETIME NULL,
    direccion VARCHAR(150) NULL,
    razon_social VARCHAR(120) NULL,
    referencia VARCHAR(150) NULL,
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    estado VARCHAR(20) NOT NULL DEFAULT 'Activo',
    foto VARCHAR(255) NULL,
    ultimo_login DATETIME NULL,
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    creado_por INT NULL,
    CONSTRAINT fk_usuarios_creador FOREIGN KEY (creado_por) REFERENCES usuarios (id_usuario) ON DELETE SET NULL
  ) ENGINE = InnoDB;

CREATE TABLE
  usuarios_roles (
    id_usuario INT NOT NULL,
    id_rol INT NOT NULL,
    PRIMARY KEY (id_usuario, id_rol),
    CONSTRAINT fk_ur_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario) ON DELETE CASCADE,
    CONSTRAINT fk_ur_rol FOREIGN KEY (id_rol) REFERENCES roles (id_rol)
  ) ENGINE = InnoDB;

CREATE TABLE
  clientes (
    id_cliente INT AUTO_INCREMENT PRIMARY KEY,
    documento VARCHAR(255) NULL,
    nombre VARCHAR(60) NOT NULL,
    apellido VARCHAR(60) NOT NULL DEFAULT '',
    telefono VARCHAR(25) NOT NULL,
    email VARCHAR(120) NULL,
    direccion VARCHAR(150) NULL,
    localidad VARCHAR(80) NULL,
    referencia VARCHAR(200) NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_clientes_telefono (telefono)
  ) ENGINE = InnoDB;

CREATE TABLE
  cadetes (
    id_cadete INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NULL UNIQUE,
    nombre VARCHAR(60) NOT NULL,
    apellido VARCHAR(60) NOT NULL,
    telefono VARCHAR(25) NOT NULL,
    vehiculo VARCHAR(50) NOT NULL DEFAULT 'Moto',
    patente VARCHAR(15) NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    fecha_ingreso DATE NULL,
    CONSTRAINT fk_cadetes_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario) ON DELETE SET NULL
  ) ENGINE = InnoDB;