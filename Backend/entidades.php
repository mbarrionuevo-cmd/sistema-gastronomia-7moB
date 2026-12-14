<?php

declare(strict_types=1);
const R_STAFF = ['Administrador', 'Cajero', 'Cocina'];
const R_GESTION = ['Administrador'];
const R_CAJA = ['Administrador', 'Cajero'];
function entidades_catalogo(): array
{
    return [
        'clientes' => [
            't' => 'clientes',
            'pk' => 'id_cliente',
            'enc' => ['documento'],
            'f' => ['documento' => 'str:20', 'nombre' => 'str:60!', 'apellido' => 'str:60', 'telefono' => 'tel!', 'email' => 'email', 'direccion' => 'str:150', 'localidad' => 'str:80', 'referencia' => 'str:200', 'activo' => 'bool'],
            'sql' => 'SELECT * FROM clientes ORDER BY id_cliente DESC',
            'r' => R_CAJA,
            'w' => R_CAJA,
            'd' => R_GESTION,
        ],
        'usuarios' => [
            't' => 'usuarios',
            'pk' => 'id_usuario',
            'enc' => ['documento', 'id_fiscal'],
            'hook' => 'usuarios',
            'f' => ['nombre_usuario' => 'str:50!', 'nombre' => 'str:60!', 'apellido' => 'str:60!', 'documento' => 'str:20', 'id_fiscal' => 'str:20', 'email' => 'email', 'telefono' => 'tel', 'direccion' => 'str:150', 'razon_social' => 'str:120', 'estado' => 'str:20!'],
            'sql' => "SELECT u.id_usuario, u.nombre_usuario, u.nombre, u.apellido, u.documento, u.id_fiscal, u.email, u.telefono, u.direccion, u.razon_social, u.estado, u.ultimo_login, u.intentos_fallidos, u.bloqueado_hasta, MIN(ur.id_rol) AS id_rol, GROUP_CONCAT(r.nombre ORDER BY r.nombre SEPARATOR ', ') AS rol FROM usuarios u LEFT JOIN usuarios_roles ur ON ur.id_usuario = u.id_usuario LEFT JOIN roles r ON r.id_rol = ur.id_rol GROUP BY u.id_usuario, u.nombre_usuario, u.nombre, u.apellido, u.documento, u.id_fiscal, u.email, u.telefono, u.direccion, u.razon_social, u.estado, u.ultimo_login, u.intentos_fallidos, u.bloqueado_hasta ORDER BY u.id_usuario DESC",
            'r' => [],
            'w' => [],
            'd' => [],
        ],
        'cadetes' => [
            't' => 'cadetes',
            'pk' => 'id_cadete',
            'enc' => [],
            'f' => ['id_usuario' => 'fk', 'nombre' => 'str:60!', 'apellido' => 'str:60!', 'telefono' => 'tel!', 'vehiculo' => 'str:50!', 'patente' => 'str:15', 'fecha_ingreso' => 'date', 'activo' => 'bool'],
            'sql' => 'SELECT c.*, u.nombre_usuario AS usuario FROM cadetes c LEFT JOIN usuarios u ON u.id_usuario = c.id_usuario ORDER BY c.activo DESC, c.nombre',
            'r' => R_STAFF,
            'w' => R_GESTION,
            'd' => R_GESTION,
        ],
        'categorias' => [
            't' => 'categorias',
            'pk' => 'id_categoria',
            'enc' => [],
            'f' => ['nombre' => 'str:60!', 'descripcion' => 'str:150', 'orden' => 'int', 'activo' => 'bool'],
            'sql' => 'SELECT c.*, (SELECT COUNT(*) FROM platos p WHERE p.id_categoria = c.id_categoria) AS platos FROM categorias c ORDER BY c.orden, c.nombre',
            'r' => R_STAFF,
            'w' => R_GESTION,
            'd' => R_GESTION,
        ],
        'platos' => [
            't' => 'platos',
            'pk' => 'id_plato',
            'enc' => [],
            'f' => ['id_categoria' => 'fk!', 'nombre' => 'str:100!', 'descripcion' => 'text', 'precio' => 'dec!', 'activo' => 'bool', 'apto_celiaco' => 'bool', 'vegetariano' => 'bool', 'destacado' => 'bool', 'imagen_url' => 'str:255', 'tiempo_preparacion' => 'int'],
            'sql' => 'SELECT p.id_plato, p.id_categoria, p.nombre, p.descripcion, p.precio, p.activo, p.fecha_creacion, p.apto_celiaco, p.vegetariano, p.destacado, p.imagen_url, p.tiempo_preparacion, c.nombre AS categoria FROM platos p JOIN categorias c ON c.id_categoria = p.id_categoria ORDER BY c.orden, p.nombre',
            'r' => R_STAFF,
            'w' => ['Administrador', 'Cocina'],
            'd' => R_GESTION,
        ],
        'metodos_pago' => [
            't' => 'metodos_pago',
            'pk' => 'id_metodo_pago',
            'enc' => [],
            'f' => ['nombre' => 'str:40!', 'descripcion' => 'str:150', 'activo' => 'bool'],
            'sql' => 'SELECT * FROM metodos_pago ORDER BY nombre',
            'r' => R_CAJA,
            'w' => R_GESTION,
            'd' => R_GESTION,
        ],
    ];
}
function entidades_operacion(): array
{
    return [
        'ventas' => [
            't' => 'ventas',
            'pk' => 'id_venta',
            'enc' => [],
            'hook' => 'ventas',
            'f' => ['id_pedido' => 'fk!', 'id_metodo_pago' => 'fk!', 'fecha_hora' => 'date', 'descuento' => 'dec', 'estado' => 'str:30!', 'observaciones' => 'str:250'],
            'sql' => "SELECT v.*, CONCAT(c.nombre, ' ', c.apellido) AS cliente, mp.nombre AS metodo_pago, CONCAT(COALESCE(u.nombre, ''), ' ', COALESCE(u.apellido, '')) AS usuario FROM ventas v JOIN pedidos p ON p.id_pedido = v.id_pedido JOIN clientes c ON c.id_cliente = p.id_cliente JOIN metodos_pago mp ON mp.id_metodo_pago = v.id_metodo_pago LEFT JOIN usuarios u ON u.id_usuario = v.id_usuario ORDER BY v.fecha_hora DESC, v.id_venta DESC",
            'r' => R_CAJA,
            'w' => R_CAJA,
            'd' => R_GESTION,
        ],
        'detalles_pedidos' => [
            't' => 'detalles_pedidos',
            'pk' => 'id_detalle',
            'enc' => [],
            'hook' => 'detalle_pedido',
            'f' => ['id_pedido' => 'fk!', 'id_plato' => 'fk!', 'cantidad' => 'int!', 'observaciones' => 'str:250'],
            'sql' => "SELECT d.*, CONCAT(c.nombre, ' ', c.apellido) AS cliente, p.fecha_hora AS fecha_pedido, pl.nombre AS plato FROM detalles_pedidos d JOIN pedidos p ON p.id_pedido = d.id_pedido JOIN clientes c ON c.id_cliente = p.id_cliente JOIN platos pl ON pl.id_plato = d.id_plato ORDER BY p.fecha_hora DESC, d.id_detalle DESC",
            'r' => R_CAJA,
            'w' => R_CAJA,
            'd' => R_GESTION,
        ],
        'resenas' => [
            't' => 'resenas',
            'pk' => 'id_resena',
            'enc' => [],
            'hook' => 'resenas',
            'f' => ['id_cliente' => 'fk!', 'id_pedido' => 'fk!', 'calificacion' => 'int!', 'comentario' => 'str:500', 'visible' => 'bool'],
            'sql' => "SELECT r.*, CONCAT(c.nombre, ' ', c.apellido) AS cliente FROM resenas r JOIN clientes c ON c.id_cliente = r.id_cliente ORDER BY r.fecha_hora DESC",
            'r' => R_CAJA,
            'w' => R_CAJA,
            'd' => R_GESTION,
        ],
    ];
}
function limpiar_campo(string $campo, string $spec, $valor)
{
    $req   = str_ends_with($spec, '!');
    $spec  = rtrim($spec, '!');
    $parts = explode(':', $spec, 2);
    $tipo  = $parts[0];
    $arg   = $parts[1] ?? null;
    $label = str_replace('_', ' ', $campo);
    if ($tipo === 'bool') {
        return in_array($valor, [true, 1, '1', 'Sí', 'Si', 'si', 'Activo', 'true', 'on'], true) ? 1 : 0;
    }
    if ($valor === '' || $valor === null) {
        if ($req) {
            throw new NegocioError("El campo «$label» es obligatorio.");
        }
        return null;
    }
    switch ($tipo) {
        case 'int':
        case 'fk':
            if (!is_numeric($valor)) {
                throw new NegocioError("El campo «$label» debe ser un número.");
            }
            return (int) $valor;
        case 'dec':
            if (!is_numeric($valor) || (float) $valor < 0) {
                throw new NegocioError("El campo «$label» debe ser un número válido (no negativo).");
            }
            return round((float) $valor, 2);
        case 'date':
            if (!preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $valor)) {
                throw new NegocioError("El campo «$label» debe ser una fecha (AAAA-MM-DD).");
            }
            return substr((string) $valor, 0, 10);
        case 'email':
            if (!filter_var((string) $valor, FILTER_VALIDATE_EMAIL)) {
                throw new NegocioError('El correo electrónico no es válido.');
            }
            return mb_substr(trim((string) $valor), 0, 120);
        case 'tel':
            $t = trim((string) $valor);
            if (!preg_match('/^\+[1-9][0-9]{7,14}$/', $t)) {
                throw new NegocioError('Ingresá un teléfono válido con prefijo y solo números.');
            }
            return mb_substr($t, 0, 25);
        case 'text':
            return trim((string) $valor);
        default:
            $s = trim((string) $valor);
            if ($arg !== null && mb_strlen($s) > (int) $arg) {
                throw new NegocioError("El campo «$label» admite hasta $arg caracteres.");
            }
            return $s;
    }
}
function entidades(): array
{
    return entidades_catalogo() + entidades_operacion();
}
