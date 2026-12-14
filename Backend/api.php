<?php

declare(strict_types=1);
// Funciones comunes y consultas compartidas.
function fecha_param($v): ?string
{
    $v = (string) $v;
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
}
function mi_cadete(PDO $pdo): ?int
{
    $u = user();
    $q = $pdo->prepare('SELECT id_cadete FROM cadetes WHERE id_usuario = ?');
    $q->execute([$u['id'] ?? 0]);
    $v = $q->fetchColumn();
    return $v ? (int) $v : null;
}
function sql_pedidos(): string
{
    return "SELECT p.id_pedido AS id, p.id_cliente, p.id_cadete, p.estado_pedido AS estado,
        CASE WHEN p.estado_pedido IN ('Entregado','Cancelado') THEN 1 ELSE 0 END AS es_final,
        p.tipo_entrega, p.fecha_hora, p.fecha_entrega,
        p.direccion_entrega, p.referencia_entrega, p.observaciones, p.costo_envio, p.total, p.pagado,
        p.id_metodo_pago, mp.nombre AS metodo_pago,
        CONCAT(cl.nombre, ' ', cl.apellido) AS cliente, cl.telefono AS telefono_cliente,
        CONCAT(cd.nombre, ' ', cd.apellido) AS cadete,
        (SELECT GROUP_CONCAT(CONCAT(d.cantidad, '× ', pl.nombre) ORDER BY d.id_detalle SEPARATOR ', ')
           FROM detalles_pedidos d JOIN platos pl ON pl.id_plato = d.id_plato WHERE d.id_pedido = p.id_pedido) AS items
      FROM pedidos p
      JOIN clientes cl ON cl.id_cliente = p.id_cliente
      LEFT JOIN cadetes cd ON cd.id_cadete = p.id_cadete
      LEFT JOIN metodos_pago mp ON mp.id_metodo_pago = p.id_metodo_pago";
}
function es_solo_cadete(): bool
{
    $u = user();
    return $u && in_array('Cadete', $u['roles'] ?? [], true) && !has_role(R_STAFF);
}
function pedido_publico(PDO $pdo, int $id, string $tel): array
{
    $digits = preg_replace('/\D/', '', $tel) ?? '';
    if ($id <= 0 || strlen($digits) < 6) {
        throw new NegocioError('Ingresá el número de pedido y el teléfono con el que lo hiciste.', 422);
    }
    $q = $pdo->prepare("SELECT p.id_pedido AS id, p.id_cliente, p.total, p.costo_envio, p.tipo_entrega, p.fecha_hora, p.fecha_entrega, p.direccion_entrega, p.estado_pedido AS estado, cl.nombre AS cliente, cl.telefono,
            (SELECT COUNT(*) FROM resenas r WHERE r.id_pedido = p.id_pedido) AS tiene_resena
        FROM pedidos p JOIN clientes cl ON cl.id_cliente = p.id_cliente WHERE p.id_pedido = ?");
    $q->execute([$id]);
    $p = $q->fetch();
    $real = $p ? (preg_replace('/\D/', '', (string) $p['telefono']) ?? '') : '';
    if (!$p || strlen($real) < 6 || substr($real, -6) !== substr($digits, -6)) {
        throw new NegocioError('No encontramos un pedido con esos datos.', 404);
    }
    return $p;
}
function recalcular_total_pedido(PDO $pdo, int $idPedido): void
{
    $q = $pdo->prepare('SELECT costo_envio FROM pedidos WHERE id_pedido = ?');
    $q->execute([$idPedido]);
    $envio = $q->fetchColumn();
    if ($envio === false) {
        throw new NegocioError('No se encontró el pedido para actualizar su total.');
    }
    $q = $pdo->prepare('SELECT COALESCE(SUM(subtotal), 0) FROM detalles_pedidos WHERE id_pedido = ?');
    $q->execute([$idPedido]);
    $items = (float) $q->fetchColumn();
    $total = round($items + (float) $envio, 2);
    $pdo->prepare('UPDATE pedidos SET total = ? WHERE id_pedido = ?')->execute([$total, $idPedido]);
    $pdo->prepare("UPDATE ventas SET subtotal = ?, total = GREATEST(0, ? - descuento) WHERE id_pedido = ? AND estado = 'Pendiente'")
        ->execute([$total, $total, $idPedido]);
}
function bloquear_detalle_si_venta_pagada(PDO $pdo, int $idPedido): void
{
    $q = $pdo->prepare("SELECT 1 FROM ventas WHERE id_pedido = ? AND estado = 'Pagado' LIMIT 1");
    $q->execute([$idPedido]);
    if ($q->fetchColumn()) {
        throw new NegocioError('No se puede modificar un pedido con venta pagada. Anulá la venta antes de cambiar sus productos.', 409);
    }
}
function desactivar_registro_relacionado(PDO $pdo, string $recurso, int $id): bool
{
    $E = entidades()[$recurso] ?? null;
    if (!$E) return false;
    $campo = array_key_exists('activo', $E['f'] ?? []) ? 'activo'
        : (array_key_exists('visible', $E['f'] ?? []) ? 'visible'
            : ((($E['hook'] ?? null) === 'usuarios') ? 'estado' : null));
    if (!$campo) return false;
    $valor = $campo === 'estado' ? 'Inactivo' : 0;
    $q = $pdo->prepare("UPDATE `{$E['t']}` SET `$campo` = ? WHERE `{$E['pk']}` = ?");
    $q->execute([$valor, $id]);
    $q = $pdo->prepare("SELECT 1 FROM `{$E['t']}` WHERE `{$E['pk']}` = ?");
    $q->execute([$id]);
    return (bool) $q->fetchColumn();
}
// Rutas públicas: carta, pedidos web, seguimiento y acceso.
function api_route_public(PDO $pdo, string $r, string $method, int $id): void
{
    if ($r === 'health') {
        out(['ok' => true] + db_listo());
    }
    if ($r === 'carta' && $method === 'GET') {
        $cats = $pdo->query('SELECT id_categoria AS id, nombre, descripcion FROM categorias WHERE activo = 1 ORDER BY orden, nombre')->fetchAll();
        $platos = $pdo->query('SELECT id_plato AS id, id_categoria, nombre, descripcion, precio, apto_celiaco, vegetariano, destacado, imagen_url, tiempo_preparacion FROM platos WHERE activo = 1 ORDER BY destacado DESC, nombre')->fetchAll();
        $por = [];
        foreach ($platos as $p) {
            $por[$p['id_categoria']][] = $p;
        }
        foreach ($cats as &$c) {
            $c['platos'] = $por[$c['id']] ?? [];
        }
        unset($c);
        out(['ok' => true, 'categorias' => array_values(array_filter($cats, fn($c) => count($c['platos']) > 0)), 'total' => count($platos)]);
    }
    if ($r === 'metodos_pago_publicos' && $method === 'GET') {
        out(['ok' => true, 'data' => $pdo->query("SELECT id_metodo_pago AS id, nombre, descripcion FROM metodos_pago WHERE activo = 1 ORDER BY id_metodo_pago")->fetchAll()]);
    }
    if ($r === 'registro_cliente' && $method === 'POST') {
        $in = json_in();
        if (!empty($in['website'])) out(['ok' => true]);
        rate_limit('registro_cliente', 5, 600);
        tx($pdo, fn() => upsert_cliente($pdo, [
            'nombre' => $in['nombre'] ?? '',
            'apellido' => $in['apellido'] ?? '',
            'documento' => $in['documento'] ?? '',
            'telefono' => $in['telefono'] ?? '',
            'telefono_prefijo' => $in['telefono_prefijo'] ?? '+54',
            'email' => $in['email'] ?? '',
            'direccion' => $in['direccion'] ?? '',
            'referencia' => $in['referencia'] ?? '',
        ]));
        out(['ok' => true, 'message' => 'Perfil de cliente guardado. Ya podés hacer tu pedido.'], 201);
    }
    if ($r === 'resenas_publicas' && $method === 'GET') {
        $rows = $pdo->query("SELECT r.calificacion, r.comentario, r.fecha_hora, c.nombre FROM resenas r JOIN clientes c ON c.id_cliente = r.id_cliente WHERE r.visible = 1 ORDER BY r.fecha_hora DESC LIMIT 12")->fetchAll();
        $res = $pdo->query('SELECT COUNT(*) AS n, COALESCE(AVG(calificacion), 0) AS prom FROM resenas WHERE visible = 1')->fetch();
        out(['ok' => true, 'data' => $rows, 'cantidad' => (int) $res['n'], 'promedio' => round((float) $res['prom'], 1)]);
    }
    if ($r === 'pedido_web' && $method === 'POST') {
        $in = json_in();
        if (!empty($in['website'])) {
            out(['ok' => true]);
        }
        rate_limit('pedido_web', 6, 600);
        $res = tx($pdo, function () use ($pdo, $in) {
            $tipo = (($in['tipo_entrega'] ?? 'Envio') === 'Retiro') ? 'Retiro' : 'Envio';
            $idCli = upsert_cliente($pdo, [
                'nombre' => $in['nombre'] ?? '',
                'apellido' => $in['apellido'] ?? '',
                'telefono' => $in['telefono'] ?? '',
                'telefono_prefijo' => $in['telefono_prefijo'] ?? '+54',
                'direccion' => $tipo === 'Envio' ? ($in['direccion'] ?? '') : '',
                'referencia' => $in['referencia'] ?? '',
                'email' => $in['email'] ?? '',
            ]);
            $pago = (int) ($in['id_metodo_pago'] ?? 0);
            $q = $pdo->prepare("SELECT COUNT(*) FROM metodos_pago WHERE id_metodo_pago = ? AND activo = 1");
            $q->execute([$pago]);
            if (!$q->fetchColumn()) {
                throw new NegocioError('Elegí un método de pago.');
            }
            $idPedido = crear_pedido($pdo, [
                'id_cliente' => $idCli,
                'id_metodo_pago' => $pago,
                'tipo_entrega' => $tipo,
                'direccion_entrega' => $in['direccion'] ?? '',
                'referencia_entrega' => $in['referencia'] ?? '',
                'observaciones' => $in['observaciones'] ?? '',
                'items' => $in['items'] ?? [],
            ], null);
            $t = $pdo->prepare('SELECT total FROM pedidos WHERE id_pedido = ?');
            $t->execute([$idPedido]);
            return ['id' => $idPedido, 'total' => (float) $t->fetchColumn()];
        });
        out(['ok' => true] + $res, 201);
    }
    if ($r === 'seguimiento' && $method === 'GET') {
        $p = pedido_publico($pdo, (int) ($_GET['id'] ?? 0), (string) ($_GET['tel'] ?? ''));
        $it = $pdo->prepare('SELECT d.cantidad, pl.nombre, d.subtotal FROM detalles_pedidos d JOIN platos pl ON pl.id_plato = d.id_plato WHERE d.id_pedido = ? ORDER BY d.id_detalle');
        $it->execute([$p['id']]);
        $est = array_map(fn($nombre, $orden) => ['nombre' => $nombre, 'orden' => $orden], array_slice(ESTADOS_PEDIDO, 0, 5), range(1, 5));
        unset($p['id_cliente'], $p['telefono']);
        $p['orden'] = array_search($p['estado'], ESTADOS_PEDIDO, true) + 1;
        out(['ok' => true, 'pedido' => $p, 'items' => $it->fetchAll(), 'estados' => $est]);
    }
    if ($r === 'resena_publica' && $method === 'POST') {
        $in = json_in();
        rate_limit('resena', 5, 600);
        $p = pedido_publico($pdo, (int) ($in['id_pedido'] ?? 0), (string) ($in['telefono'] ?? ''));
        if ($p['estado'] !== 'Entregado') {
            throw new NegocioError('Solo podés reseñar un pedido ya entregado.', 422);
        }
        $cal = (int) ($in['calificacion'] ?? 0);
        if ($cal < 1 || $cal > 5) {
            throw new NegocioError('La calificación va de 1 a 5 estrellas.');
        }
        $pdo->prepare('INSERT INTO resenas(id_cliente,id_pedido,calificacion,comentario) VALUES(?,?,?,?)')
            ->execute([$p['id_cliente'], $p['id'], $cal, ($in['comentario'] ?? '') === '' ? null : mb_substr(trim((string) $in['comentario']), 0, 500)]);
        out(['ok' => true, 'message' => '¡Gracias por tu opinión!'], 201);
    }
}
function api_route_auth(PDO $pdo, string $r, string $method): void
{
    if ($r === 'login' && $method === 'POST') {
        $in = json_in();
        rate_limit('login', 25, 600);
        $q = $pdo->prepare('SELECT * FROM usuarios WHERE nombre_usuario = ?');
        $q->execute([trim((string) ($in['usuario'] ?? ''))]);
        $u = $q->fetch();
        $bloqueadoHasta = $u['bloqueado_hasta'] ?? null;
        if ($bloqueadoHasta && strtotime((string) $bloqueadoHasta) > time()) {
            throw new NegocioError('Cuenta bloqueada por demasiados intentos. Probá de nuevo en 15 minutos.', 423);
        }
        if (!$u || $u['estado'] !== 'Activo' || !password_verify((string) ($in['password'] ?? ''), (string) $u['password_hash'])) {
            if ($u) {
                $n = (int) ($u['intentos_fallidos'] ?? 0) + 1;
                $cambios = [];
                $valores = [];
                if (array_key_exists('intentos_fallidos', $u)) {
                    $cambios[] = 'intentos_fallidos = ?';
                    $valores[] = $n;
                }
                if (array_key_exists('bloqueado_hasta', $u)) {
                    $cambios[] = 'bloqueado_hasta = ?';
                    $valores[] = $n >= 5 ? date('Y-m-d H:i:s', time() + 900) : null;
                }
                if ($cambios) {
                    $valores[] = $u['id_usuario'];
                    $pdo->prepare('UPDATE usuarios SET ' . implode(', ', $cambios) . ' WHERE id_usuario = ?')->execute($valores);
                }
            }
            throw new NegocioError('Usuario o contraseña incorrectos.', 401);
        }
        $rq = $pdo->prepare('SELECT r.nombre FROM usuarios_roles ur JOIN roles r ON r.id_rol = ur.id_rol WHERE ur.id_usuario = ?');
        $rq->execute([$u['id_usuario']]);
        $roles = $rq->fetchAll(PDO::FETCH_COLUMN);
        start_session();
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int) $u['id_usuario'], 'name' => $u['nombre'] . ' ' . $u['apellido'], 'username' => $u['nombre_usuario'], 'roles' => $roles];
        $cambios = [];
        $valores = [];
        if (array_key_exists('intentos_fallidos', $u)) $cambios[] = 'intentos_fallidos = 0';
        if (array_key_exists('bloqueado_hasta', $u)) $cambios[] = 'bloqueado_hasta = NULL';
        if (array_key_exists('ultimo_login', $u)) {
            $cambios[] = 'ultimo_login = ?';
            $valores[] = date('Y-m-d H:i:s');
        }
        if ($cambios) {
            $valores[] = $u['id_usuario'];
            $pdo->prepare('UPDATE usuarios SET ' . implode(', ', $cambios) . ' WHERE id_usuario = ?')->execute($valores);
        }
        if (password_needs_rehash((string) $u['password_hash'], PASSWORD_DEFAULT)) {
            $pdo->prepare('UPDATE usuarios SET password_hash = ? WHERE id_usuario = ?')->execute([password_hash((string) $in['password'], PASSWORD_DEFAULT), $u['id_usuario']]);
        }
        out(['ok' => true, 'user' => $_SESSION['user'], 'csrf' => csrf_token()]);
    }
    if ($r === 'me' && $method === 'GET') {
        $u = user();
        out(['ok' => true, 'user' => $u, 'csrf' => $u ? csrf_token() : null]);
    }
}
// Rutas de pedidos y opciones de Gestión.
function api_route_orders(PDO $pdo, string $r, string $method, int $id, array $u): void
{
    if ($r === 'pedidos_version' && $method === 'GET') {
        $v = $pdo->query('SELECT id_pedido, estado_pedido, id_cadete, pagado FROM pedidos ORDER BY id_pedido')->fetchAll();
        out(['ok' => true, 'v' => hash('sha256', json_encode($v))]);
    }
    if ($r === 'opciones' && $method === 'GET') {
        $mapa = [
            'clientes'        => "SELECT id_cliente AS id, CONCAT(nombre, ' ', apellido, ' · ', telefono) AS nombre FROM clientes WHERE activo = 1 ORDER BY nombre",
            'cadetes'         => "SELECT id_cadete AS id, CONCAT(nombre, ' ', apellido) AS nombre FROM cadetes WHERE activo = 1 ORDER BY nombre",
            'cadetes_todos'   => "SELECT id_cadete AS id, CONCAT(nombre, ' ', apellido) AS nombre FROM cadetes ORDER BY nombre",
            'platos'          => 'SELECT p.id_plato AS id, p.nombre, p.precio, p.id_categoria, c.nombre AS categoria, p.tiempo_preparacion FROM platos p JOIN categorias c ON c.id_categoria = p.id_categoria WHERE p.activo = 1 AND c.activo = 1 ORDER BY c.orden, p.nombre',
            'platos_todos'    => 'SELECT id_plato AS id, nombre FROM platos ORDER BY nombre',
            'categorias'      => 'SELECT id_categoria AS id, nombre FROM categorias WHERE activo = 1 ORDER BY orden, nombre',
            'metodos'         => 'SELECT id_metodo_pago AS id, nombre FROM metodos_pago WHERE activo = 1 ORDER BY nombre',
            'roles'           => 'SELECT id_rol AS id, nombre FROM roles WHERE activo = 1 ORDER BY id_rol',
            'cadete_usuarios' => "SELECT u.id_usuario AS id, CONCAT(u.nombre, ' ', u.apellido, ' · ', u.nombre_usuario) AS nombre FROM usuarios u JOIN usuarios_roles ur ON ur.id_usuario = u.id_usuario JOIN roles r ON r.id_rol = ur.id_rol WHERE r.nombre = 'Cadete' AND u.estado = 'Activo' ORDER BY u.nombre",
            'pedidos_sin_resena' => "SELECT p.id_pedido AS id, CONCAT('Pedido #', p.id_pedido, ' · ', c.nombre, ' ', c.apellido, ' · ', DATE_FORMAT(p.fecha_hora, '%d/%m/%Y')) AS nombre, p.id_cliente FROM pedidos p JOIN clientes c ON c.id_cliente = p.id_cliente WHERE p.estado_pedido = 'Entregado' AND NOT EXISTS (SELECT 1 FROM resenas r WHERE r.id_pedido = p.id_pedido) ORDER BY p.fecha_hora DESC LIMIT 200",
            'pedidos_todos' => "SELECT p.id_pedido AS id, CONCAT('Pedido #', p.id_pedido, ' · ', c.nombre, ' ', c.apellido, ' · ', DATE_FORMAT(p.fecha_hora, '%d/%m/%Y'), ' · $', p.total) AS nombre FROM pedidos p JOIN clientes c ON c.id_cliente = p.id_cliente ORDER BY p.fecha_hora DESC LIMIT 500",
        ];
        $t = (string) ($_GET['tipo'] ?? '');
        if (!isset($mapa[$t])) {
            fail('Tipo de opciones desconocido.', 404);
        }
        if (es_solo_cadete()) {
            fail('Sin permiso.', 403);
        }
        out(['ok' => true, 'data' => $pdo->query($mapa[$t])->fetchAll()]);
    }
    if ($r === 'pedidos' && $method === 'GET') {
        $w = [];
        $p = [];
        if (($_GET['hoy'] ?? '') === '1') {
            $w[] = 'p.fecha_hora >= ? AND p.fecha_hora < ?';
            $p[] = date('Y-m-d 00:00:00');
            $p[] = date('Y-m-d 00:00:00', strtotime('+1 day'));
        }
        if ($d = fecha_param($_GET['desde'] ?? '')) {
            $w[] = 'p.fecha_hora >= ?';
            $p[] = $d . ' 00:00:00';
        }
        if ($h = fecha_param($_GET['hasta'] ?? '')) {
            $w[] = 'p.fecha_hora < ?';
            $p[] = date('Y-m-d 00:00:00', strtotime($h . ' +1 day'));
        }
        if (($_GET['estado'] ?? '') !== '') {
            $w[] = 'p.estado_pedido = ?';
            $p[] = (string) $_GET['estado'];
        }
        if (($_GET['id_cadete'] ?? '') !== '') {
            $w[] = 'p.id_cadete = ?';
            $p[] = (int) $_GET['id_cadete'];
        }
        if (($_GET['activos'] ?? '') === '1') {
            $w[] = "p.estado_pedido NOT IN ('Entregado','Cancelado')";
        }
        if (es_solo_cadete()) {
            $w[] = 'p.id_cadete = ?';
            $p[] = mi_cadete($pdo) ?? -1;
            $w[] = "p.estado_pedido <> 'Cancelado'";
        }
        $sql = sql_pedidos() . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY p.fecha_hora DESC LIMIT 500';
        $q = $pdo->prepare($sql);
        $q->execute($p);
        out(['ok' => true, 'data' => $q->fetchAll()]);
    }
    if ($r === 'pedido' && $method === 'GET') {
        $q = $pdo->prepare(sql_pedidos() . ' WHERE p.id_pedido = ?');
        $q->execute([$id]);
        $row = $q->fetch();
        if (!$row) {
            fail('Pedido no encontrado.', 404);
        }
        if (es_solo_cadete() && (int) $row['id_cadete'] !== (mi_cadete($pdo) ?? -1)) {
            fail('Pedido no asignado a vos.', 403);
        }
        $it = $pdo->prepare('SELECT d.id_detalle, d.id_plato, pl.nombre, d.cantidad, d.precio_unitario, d.subtotal, d.observaciones FROM detalles_pedidos d JOIN platos pl ON pl.id_plato = d.id_plato WHERE d.id_pedido = ? ORDER BY d.id_detalle');
        $it->execute([$id]);
        out(['ok' => true, 'data' => $row, 'items' => $it->fetchAll()]);
    }
    if ($r === 'pedidos' && $method === 'POST') {
        require_role(R_CAJA);
        $in = json_in();
        $idPedido = tx($pdo, function () use ($pdo, $in, $u) {
            $idCli = !empty($in['id_cliente']) ? (int) $in['id_cliente'] : upsert_cliente($pdo, is_array($in['cliente'] ?? null) ? $in['cliente'] : []);
            return crear_pedido($pdo, array_merge($in, ['id_cliente' => $idCli]), (int) $u['id']);
        });
        out(['ok' => true, 'id' => $idPedido], 201);
    }
    if ($r === 'pedidos' && $method === 'PUT') {
        require_role(R_CAJA);
        if (!$id) {
            fail('Falta el identificador del pedido.', 422);
        }
        $in = json_in();
        tx($pdo, function () use ($pdo, $in, $id, $u) {
            $sets = [];
            $par  = [];
            foreach (['id_cadete' => 'fk', 'id_metodo_pago' => 'fk', 'direccion_entrega' => 'str:150', 'referencia_entrega' => 'str:200', 'observaciones' => 'text', 'pagado' => 'bool'] as $f => $spec) {
                if (array_key_exists($f, $in)) {
                    $sets[] = "$f = ?";
                    $par[]  = limpiar_campo($f, $spec, $in[$f]);
                }
            }
            if ($sets) {
                $par[] = $id;
                $pdo->prepare('UPDATE pedidos SET ' . implode(', ', $sets) . ' WHERE id_pedido = ?')->execute($par);
            }
            if (!empty($in['estado_pedido'])) {
                cambiar_estado($pdo, $id, (string) $in['estado_pedido']);
            }
            sync_venta($pdo, $id, (int) $u['id']);
        });
        out(['ok' => true]);
    }
    if ($r === 'pedido_estado' && $method === 'POST') {
        $in = json_in();
        $idPedido = (int) ($in['id'] ?? 0);
        $nuevo = validar_estado_pedido((string) ($in['estado_pedido'] ?? ''));
        if (has_role(R_CAJA)) {
        } elseif (has_role(['Cocina']) && in_array($nuevo, ['Recibido', 'En preparación', 'Listo'], true)) {
        } elseif (in_array('Cadete', $u['roles'], true) && in_array($nuevo, ['En camino', 'Entregado'], true)) {
            $q = $pdo->prepare('SELECT id_cadete FROM pedidos WHERE id_pedido = ?');
            $q->execute([$idPedido]);
            if ((int) $q->fetchColumn() !== (mi_cadete($pdo) ?? -1)) {
                throw new NegocioError('Ese pedido no está asignado a vos.', 403);
            }
        } else {
            throw new NegocioError('Tu rol no puede pasar el pedido a «' . $nuevo . '».', 403);
        }
        tx($pdo, fn() => cambiar_estado($pdo, $idPedido, $nuevo));
        out(['ok' => true]);
    }
    if ($r === 'pedidos' && $method === 'DELETE') {
        require_role(R_GESTION);
        $cancelado = false;
        try {
            $pdo->prepare('DELETE FROM pedidos WHERE id_pedido = ?')->execute([$id]);
        } catch (PDOException $e) {
            $codigo = (int) ($e->errorInfo[1] ?? 0);
            if (!in_array($codigo, [1217, 1451], true)) {
                throw $e;
            }
            tx($pdo, function () use ($pdo, $id, $u) {
                $q = $pdo->prepare('SELECT id_pedido FROM pedidos WHERE id_pedido = ?');
                $q->execute([$id]);
                if (!$q->fetchColumn()) {
                    fail('Pedido no encontrado.', 404);
                }
                cambiar_estado($pdo, $id, 'Cancelado');
            });
            $cancelado = true;
        }
        out(['ok' => true, 'cancelado' => $cancelado]);
    }
    if ($r === 'cliente_buscar' && $method === 'GET') {
        require_role(R_CAJA);
        $term = trim((string) ($_GET['q'] ?? ''));
        if (mb_strlen($term) < 2) {
            out(['ok' => true, 'data' => []]);
        }
        $like = '%' . $term . '%';
        $q = $pdo->prepare("SELECT id_cliente AS id, nombre, apellido, telefono, direccion, referencia, (SELECT COUNT(*) FROM pedidos p WHERE p.id_cliente = c.id_cliente) AS pedidos FROM clientes c WHERE c.activo = 1 AND (c.telefono LIKE ? OR CONCAT(c.nombre, ' ', c.apellido) LIKE ?) ORDER BY pedidos DESC, c.nombre LIMIT 8");
        $q->execute([$like, $like]);
        out(['ok' => true, 'data' => $q->fetchAll()]);
    }
}
// Reportes y despacho de entidades del ABM.
function api_route_management(PDO $pdo, string $r, string $method, int $id, array $u): void
{
    if ($r === 'subir_imagen' && $method === 'POST') {
        subir_imagen_plato();
    }
    if ($r === 'reporte_cadete' && $method === 'GET') {
        require_role(['Administrador', 'Cajero', 'Cadete']);
        $desde  = fecha_param($_GET['desde'] ?? ($_GET['fecha'] ?? '')) ?? date('Y-m-d');
        $hasta  = fecha_param($_GET['hasta'] ?? '') ?? $desde;
        $estado = (string) ($_GET['estado'] ?? 'Entregado');
        $idc    = (isset($_GET['id_cadete']) && $_GET['id_cadete'] !== '') ? (int) $_GET['id_cadete'] : null;
        if (!has_role(R_CAJA)) {
            $idc = mi_cadete($pdo) ?? -1;
        }
        $w = ['p.fecha_hora >= ?', 'p.fecha_hora < ?'];
        $p = [$desde . ' 00:00:00', date('Y-m-d 00:00:00', strtotime($hasta . ' +1 day'))];
        if ($estado !== '') {
            $w[] = 'p.estado_pedido = ?';
            $p[] = $estado;
        }
        if ($idc !== null) {
            $w[] = 'p.id_cadete = ?';
            $p[] = $idc;
        }
        $q = $pdo->prepare("SELECT p.id_pedido AS id, p.fecha_hora, p.fecha_entrega, p.total, p.costo_envio, p.estado_pedido AS estado,
                CONCAT(cl.nombre, ' ', cl.apellido) AS cliente, p.direccion_entrega, p.id_cadete, CONCAT(COALESCE(cd.nombre, 'Sin'), ' ', COALESCE(cd.apellido, 'asignar')) AS cadete
            FROM pedidos p
            JOIN clientes cl ON cl.id_cliente = p.id_cliente LEFT JOIN cadetes cd ON cd.id_cadete = p.id_cadete
            WHERE " . implode(' AND ', $w) . ' ORDER BY cd.apellido, cd.nombre, p.fecha_hora');
        $q->execute($p);
        $rows  = $q->fetchAll();
        $res = [];
        foreach ($rows as $row) {
            if ($row['estado'] !== 'Entregado' || !$row['id_cadete']) {
                continue;
            }
            $k = $row['id_cadete'];
            $res[$k] ??= ['id_cadete' => (int) $k, 'cadete' => $row['cadete'], 'entregas' => 0, 'total_vendido' => 0.0];
            $res[$k]['entregas']++;
            $res[$k]['total_vendido'] += (float) $row['total'];
        }
        out(['ok' => true, 'data' => $rows, 'resumen' => array_values($res), 'desde' => $desde, 'hasta' => $hasta]);
    }
    if ($r === 'reporte_ventas' && $method === 'GET') {
        require_role(R_CAJA);
        $desde = fecha_param($_GET['desde'] ?? '') ?? date('Y-m-01');
        $hasta = fecha_param($_GET['hasta'] ?? '') ?? date('Y-m-d');
        $q = $pdo->prepare('SELECT v.id_venta AS id, v.id_pedido, v.fecha_hora, mp.nombre AS metodo_pago, v.total, v.estado FROM ventas v JOIN metodos_pago mp ON mp.id_metodo_pago = v.id_metodo_pago WHERE v.fecha_hora >= ? AND v.fecha_hora < ? ORDER BY v.fecha_hora DESC');
        $q->execute([$desde . ' 00:00:00', date('Y-m-d 00:00:00', strtotime($hasta . ' +1 day'))]);
        $rows = $q->fetchAll();
        $tot = ['cobrado' => 0.0, 'pendiente' => 0.0, 'comprobantes' => 0];
        $metodo = [];
        $dia    = [];
        foreach ($rows as $row) {
            if ($row['estado'] === 'Anulada') {
                continue;
            }
            $tot['comprobantes']++;
            if ($row['estado'] === 'Pagado') {
                $tot['cobrado'] += (float) $row['total'];
                $metodo[$row['metodo_pago']] = ($metodo[$row['metodo_pago']] ?? 0) + (float) $row['total'];
                $d = substr((string) $row['fecha_hora'], 0, 10);
                $dia[$d] = ($dia[$d] ?? 0) + (float) $row['total'];
            } else {
                $tot['pendiente'] += (float) $row['total'];
            }
        }
        ksort($dia);
        out(['ok' => true, 'data' => $rows, 'resumen' => $tot, 'por_metodo' => $metodo, 'por_dia' => $dia, 'desde' => $desde, 'hasta' => $hasta]);
    }
    if ($r === 'resumen' && $method === 'GET') {
        $h0 = date('Y-m-d 00:00:00');
        $h1 = date('Y-m-d 00:00:00', strtotime('+1 day'));
        $m0 = date('Y-m-01 00:00:00');
        $one = function (string $sql, array $p = []) use ($pdo) {
            $q = $pdo->prepare($sql);
            $q->execute($p);
            return $q->fetchColumn();
        };
        $d = [
            'pedidos_hoy'      => (int) $one('SELECT COUNT(*) FROM pedidos WHERE fecha_hora >= ? AND fecha_hora < ?', [$h0, $h1]),
            'pedidos_activos'  => (int) $one("SELECT COUNT(*) FROM pedidos WHERE estado_pedido NOT IN ('Entregado','Cancelado')"),
            'entregados_hoy'   => (int) $one("SELECT COUNT(*) FROM pedidos WHERE estado_pedido = 'Entregado' AND fecha_hora >= ? AND fecha_hora < ?", [$h0, $h1]),
            'clientes'         => (int) $one('SELECT COUNT(*) FROM clientes WHERE activo = 1'),
            'platos'           => (int) $one('SELECT COUNT(*) FROM platos WHERE activo = 1'),
            'cadetes'          => (int) $one('SELECT COUNT(*) FROM cadetes WHERE activo = 1'),
        ];
        if (has_role(R_CAJA)) {
            $d['ventas_hoy'] = (float) $one("SELECT COALESCE(SUM(total), 0) FROM ventas WHERE estado = 'Pagado' AND fecha_hora >= ? AND fecha_hora < ?", [$h0, $h1]);
            $d['ventas_mes'] = (float) $one("SELECT COALESCE(SUM(total), 0) FROM ventas WHERE estado = 'Pagado' AND fecha_hora >= ?", [$m0]);
        }
        $q = $pdo->prepare('SELECT estado_pedido AS nombre, COUNT(*) AS n FROM pedidos WHERE fecha_hora >= ? AND fecha_hora < ? GROUP BY estado_pedido');
        $q->execute([$h0, $h1]);
        $cuentas = array_column($q->fetchAll(), 'n', 'nombre');
        $d['por_estado'] = array_map(fn($nombre) => ['nombre' => $nombre, 'n' => (int) ($cuentas[$nombre] ?? 0)], ESTADOS_PEDIDO);
        out(['ok' => true, 'data' => $d]);
    }
    $ent = entidades();
    if (isset($ent[$r])) {
        abm($pdo, $r, $ent[$r], $method, $id, $u);
    }
}
// Comprueba sesión, permisos y envía cada solicitud a su módulo.
function route(PDO $pdo, string $r, string $method, int $id): void
{
    api_route_public($pdo, $r, $method, $id);
    api_route_auth($pdo, $r, $method);
    $u = user();
    if (!$u) {
        fail('Iniciá sesión para continuar.', 401);
    }
    if ($method !== 'GET') {
        check_csrf();
    }
    if ($r === 'logout' && $method === 'POST') {
        $_SESSION = [];
        session_destroy();
        out(['ok' => true]);
    }
    if (!has_role(['Administrador', 'Cajero', 'Cocina', 'Cadete'])) {
        fail('Tu perfil no tiene acceso al panel de gestión.', 403);
    }
    api_route_orders($pdo, $r, $method, $id, $u);
    api_route_management($pdo, $r, $method, $id, $u);
}
