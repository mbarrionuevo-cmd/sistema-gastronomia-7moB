INSERT INTO
    usuarios (
        nombre_usuario,
        nombre,
        apellido,
        email,
        telefono,
        direccion,
        password_hash,
        estado,
        creado_por
    )
VALUES
    (
        'admin',
        'Micaela',
        'Barrionuevo',
        'admin@outreblanc.com',
        '2914001001',
        'Av. Alem 100',
        '$2b$10$abcdefghijklmnopqrstuuGy4LJ6c21FD7ujrT/VmPmBrbT2SW9.q',
        'Activo',
        NULL
    ),
    (
        'gerente1',
        'Lucía',
        'Fernández',
        'gerencia@outreblanc.com',
        '2914001005',
        'Zapiola 340',
        '$2b$10$abcdefghijklmnopqrstuuGy4LJ6c21FD7ujrT/VmPmBrbT2SW9.q',
        'Activo',
        1
    ),
    (
        'cajero1',
        'Aldana',
        'Samudio',
        'caja@outreblanc.com',
        '2914001002',
        'Sarmiento 250',
        '$2b$10$abcdefghijklmnopqrstuuGy4LJ6c21FD7ujrT/VmPmBrbT2SW9.q',
        'Activo',
        1
    ),
    (
        'cocina1',
        'Nicolás',
        'Paz',
        'cocina@outreblanc.com',
        '2914001003',
        'Chiclana 780',
        '$2b$10$abcdefghijklmnopqrstuuGy4LJ6c21FD7ujrT/VmPmBrbT2SW9.q',
        'Activo',
        1
    ),
    (
        'cadete1',
        'Pedro',
        'Ramírez',
        'pedro@outreblanc.com',
        '2914601001',
        'Brown 1200',
        '$2b$10$abcdefghijklmnopqrstuuGy4LJ6c21FD7ujrT/VmPmBrbT2SW9.q',
        'Activo',
        1
    ),
    (
        'cadete2',
        'Camila',
        'Torres',
        'camila@outreblanc.com',
        '2914601002',
        'Donado 530',
        '$2b$10$abcdefghijklmnopqrstuuGy4LJ6c21FD7ujrT/VmPmBrbT2SW9.q',
        'Activo',
        1
    ),
    (
        'cadete3',
        'Nicolás',
        'Díaz',
        'nicolas@outreblanc.com',
        '2914601003',
        'Rodríguez 90',
        '$2b$10$abcdefghijklmnopqrstuuGy4LJ6c21FD7ujrT/VmPmBrbT2SW9.q',
        'Activo',
        1
    ),
    (
        'cliente1',
        'Lucciano',
        'Amaya',
        'lucciano@email.com',
        '2914501001',
        'Alsina 450',
        '$2b$10$abcdefghijklmnopqrstuuGy4LJ6c21FD7ujrT/VmPmBrbT2SW9.q',
        'Activo',
        1
    );

INSERT INTO
    usuarios_roles (id_usuario, id_rol)
SELECT
    u.id_usuario,
    r.id_rol
FROM
    usuarios u
    JOIN roles r ON r.nombre = CASE u.nombre_usuario
        WHEN 'admin' THEN 'Dueño'
        WHEN 'gerente1' THEN 'Administrador'
        WHEN 'cajero1' THEN 'Cajero'
        WHEN 'cocina1' THEN 'Cocina'
        WHEN 'cadete1' THEN 'Cadete'
        WHEN 'cadete2' THEN 'Cadete'
        WHEN 'cadete3' THEN 'Cadete'
        WHEN 'cliente1' THEN 'Cliente'
    END;

INSERT INTO
    cadetes (
        id_usuario,
        nombre,
        apellido,
        telefono,
        vehiculo,
        patente,
        fecha_ingreso
    )
VALUES
    (
        (
            SELECT
                id_usuario
            FROM
                usuarios
            WHERE
                nombre_usuario = 'cadete1'
        ),
        'Pedro',
        'Ramírez',
        '2914601001',
        'Moto',
        'AB123CD',
        '2024-03-01'
    ),
    (
        (
            SELECT
                id_usuario
            FROM
                usuarios
            WHERE
                nombre_usuario = 'cadete2'
        ),
        'Camila',
        'Torres',
        '2914601002',
        'Moto',
        'AC456EF',
        '2025-06-15'
    ),
    (
        (
            SELECT
                id_usuario
            FROM
                usuarios
            WHERE
                nombre_usuario = 'cadete3'
        ),
        'Nicolás',
        'Díaz',
        '2914601003',
        'Bicicleta',
        NULL,
        '2026-01-10'
    );

INSERT INTO
    clientes (
        documento,
        nombre,
        apellido,
        telefono,
        email,
        direccion,
        localidad,
        referencia
    )
VALUES
    (
        '40111222',
        'Lucciano',
        'Amaya',
        '2914501001',
        'lucciano@email.com',
        'Alsina 450',
        'Bahía Blanca',
        'Casa con puerta azul'
    ),
    (
        '42111222',
        'Juan',
        'Pérez',
        '2914501002',
        'juan@email.com',
        'San Martín 820',
        'Bahía Blanca',
        'Departamento 2'
    ),
    (
        '43111222',
        'Valentina',
        'López',
        '2914501003',
        'valentina@email.com',
        'Zelarrayán 1200',
        'Bahía Blanca',
        NULL
    ),
    (
        '38111222',
        'Martina',
        'Gómez',
        '2914501004',
        'martina@email.com',
        'Chiclana 300',
        'Bahía Blanca',
        'Timbre 4B'
    ),
    (
        '36111222',
        'Federico',
        'Ruiz',
        '2914501005',
        NULL,
        'Donado 1450',
        'Bahía Blanca',
        'Portón negro'
    ),
    (
        '35111222',
        'Sofía',
        'Medina',
        '2914501006',
        'sofia@email.com',
        'Belgrano 77',
        'Bahía Blanca',
        NULL
    ),
    (
        NULL,
        'Cliente',
        'Mostrador',
        '0000000000',
        NULL,
        NULL,
        NULL,
        'Ventas de mostrador sin datos'
    );