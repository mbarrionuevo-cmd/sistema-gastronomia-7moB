<?php
declare(strict_types=1);
class NegocioError extends RuntimeException
{
}
const ESTADOS_PEDIDO = ['Recibido', 'En preparación', 'Listo', 'En camino', 'Entregado', 'Cancelado'];
function validar_estado_pedido(string $estado): string
{
    if (!in_array($estado, ESTADOS_PEDIDO, true)) {
        throw new NegocioError('Estado de pedido inválido.');
    }
    return $estado;
}
function fecha_sql($v): ?string
{
    if (!$v) {
        return null;
    }
    $v = str_replace('T', ' ', trim((string) $v));
    $t = strtotime($v);
    return $t ? date('Y-m-d H:i:s', $t) : null;
}
function normalizar_telefono(?string $t): string
{
    return preg_replace('/[^0-9+]/', '', (string) $t) ?? '';
}
function telefono_canonico(?string $numero, ?string $prefijo = '+54'): string
{
    $prefijos = prefijos_telefono();
    $prefijo = (string) $prefijo;
    $numero = trim((string) $numero);
    if (!isset($prefijos[$prefijo])) {
        throw new NegocioError('Elegí un prefijo telefónico válido.');
    }
    if ($numero === '' || !preg_match('/^[0-9]+$/', $numero)) {
        throw new NegocioError('El teléfono solo puede contener números.');
    }
    if (!in_array(strlen($numero), $prefijos[$prefijo]['digitos'], true)) {
        $longitudes = implode(' o ', $prefijos[$prefijo]['digitos']);
        throw new NegocioError('El teléfono con prefijo ' . $prefijo . ' debe tener ' . $longitudes . ' dígitos.');
    }
    return $prefijo . $numero;
}
function normalizar_items($items): array
{
    $out = [];
    foreach ((is_array($items) ? $items : []) as $it) {
        if (!is_array($it)) {
            continue;
        }
        $id  = (int) ($it['id_plato'] ?? 0);
        $qty = (int) ($it['cantidad'] ?? 0);
        if ($id <= 0 || $qty <= 0) {
            continue;
        }
        $qty = min($qty, 99);
        if (isset($out[$id])) {
            $out[$id]['cantidad'] = min(99, $out[$id]['cantidad'] + $qty);
        } else {
            $out[$id] = [
                'id_plato'      => $id,
                'cantidad'      => $qty,
                'precio'        => (isset($it['precio']) && $it['precio'] !== '' && $it['precio'] !== null) ? max(0.0, (float) $it['precio']) : null,
                'observaciones' => isset($it['observaciones']) ? mb_substr((string) $it['observaciones'], 0, 250) : null,
            ];
        }
    }
    return array_values($out);
}
function upsert_cliente(PDO $pdo, array $c): int
{
    $local = trim((string) ($c['telefono'] ?? ''));
    $prefijo = (string) ($c['telefono_prefijo'] ?? '+54');
    $tel = telefono_canonico($local, $prefijo);
    $soloDigitos = preg_replace('/\D/', '', $tel) ?? '';
    $nombre = trim((string) ($c['nombre'] ?? ''));
    if ($nombre === '') {
        throw new NegocioError('El nombre del cliente es obligatorio.');
    }
    $apellido = trim((string) ($c['apellido'] ?? ''));
    $documento = trim((string) ($c['documento'] ?? ''));
    if (mb_strlen($documento) > 20) {
        throw new NegocioError('El documento admite hasta 20 caracteres.');
    }
    $documentoCifrado = $documento === '' ? null : cifrar($documento);
    $dir      = trim((string) ($c['direccion'] ?? ''));
    $ref      = trim((string) ($c['referencia'] ?? ''));
    $mail     = trim((string) ($c['email'] ?? ''));
    if ($mail !== '' && !filter_var($mail, FILTER_VALIDATE_EMAIL)) {
        throw new NegocioError('Ingresá un correo electrónico válido.');
    }
    $q = $pdo->prepare('SELECT id_cliente FROM clientes WHERE telefono IN (?, ?, ?) ORDER BY id_cliente LIMIT 1');
    $q->execute([$tel, $soloDigitos, $local]);
    $id = $q->fetchColumn();
    if ($id) {
        $pdo->prepare('UPDATE clientes SET telefono = ?, documento = COALESCE(?, documento), direccion = COALESCE(NULLIF(?, \'\'), direccion), referencia = COALESCE(NULLIF(?, \'\'), referencia), email = COALESCE(NULLIF(?, \'\'), email) WHERE id_cliente = ?')
            ->execute([$tel, $documentoCifrado, $dir, $ref, $mail, $id]);
        return (int) $id;
    }
    $pdo->prepare('INSERT INTO clientes(documento,nombre,apellido,telefono,email,direccion,localidad,referencia,activo) VALUES(?,?,?,?,?,?,?,?,1)')
        ->execute([
            $documentoCifrado,
            mb_substr($nombre, 0, 60),
            mb_substr($apellido, 0, 60),
            mb_substr($tel, 0, 25),
            $mail === '' ? null : mb_substr($mail, 0, 120),
            $dir === '' ? null : mb_substr($dir, 0, 150),
            isset($c['localidad']) && $c['localidad'] !== '' ? mb_substr((string) $c['localidad'], 0, 80) : null,
            $ref === '' ? null : mb_substr($ref, 0, 200),
        ]);
    return (int) $pdo->lastInsertId();
}
function tx(PDO $pdo, callable $fn)
{
    $pdo->beginTransaction();
    try {
        $r = $fn();
        $pdo->commit();
        return $r;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
function crear_pedido(PDO $pdo, array $d, ?int $idUsuario): int
{
    $items = normalizar_items($d['items'] ?? []);
    if (!$items) {
        throw new NegocioError('Agregá al menos un plato al pedido.');
    }
    $tipo = (($d['tipo_entrega'] ?? 'Envio') === 'Retiro') ? 'Retiro' : 'Envio';
    $dir  = trim((string) ($d['direccion_entrega'] ?? ''));
    if ($tipo === 'Envio' && $dir === '') {
        throw new NegocioError('La dirección de entrega es obligatoria para los envíos.');
    }
    $idCliente = (int) ($d['id_cliente'] ?? 0);
    if ($idCliente <= 0) {
        throw new NegocioError('Elegí un cliente.');
    }
    $q = $pdo->prepare('SELECT id_plato, precio FROM platos WHERE id_plato = ? AND activo = 1');
    $lineas = [];
    $sub = 0.0;
    foreach ($items as $it) {
        $q->execute([$it['id_plato']]);
        $p = $q->fetch();
        if (!$p) {
            throw new NegocioError('Uno de los platos ya no está disponible. Actualizá la carta.');
        }
        $precio = $it['precio'] ?? (float) $p['precio'];
        $lineas[] = [$it['id_plato'], $it['cantidad'], $precio, $precio * $it['cantidad'], $it['observaciones']];
        $sub += $precio * $it['cantidad'];
    }
    if ($tipo === 'Retiro') {
        $envio = 0.0;
    } elseif (isset($d['costo_envio']) && $d['costo_envio'] !== '' && $d['costo_envio'] !== null) {
        $envio = max(0.0, (float) $d['costo_envio']);
    } else {
        $envio = (float) config_val('costo_envio', '0');
    }
    $total    = $sub + $envio;
    $estado   = validar_estado_pedido((string) ($d['estado_pedido'] ?? 'Recibido'));
    $fecha    = fecha_sql($d['fecha_hora'] ?? null) ?? date('Y-m-d H:i:s');
    $pagado   = !empty($d['pagado']) ? 1 : 0;
    $idPago   = !empty($d['id_metodo_pago']) ? (int) $d['id_metodo_pago'] : null;
    $idCadete = !empty($d['id_cadete']) ? (int) $d['id_cadete'] : null;
    $pdo->prepare('INSERT INTO pedidos(id_cliente,id_cadete,estado_pedido,id_usuario,id_metodo_pago,tipo_entrega,fecha_hora,direccion_entrega,referencia_entrega,observaciones,costo_envio,total,pagado) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([
            $idCliente,
            $idCadete,
            $estado,
            $idUsuario,
            $idPago,
            $tipo,
            $fecha,
            mb_substr($dir, 0, 150),
            ($d['referencia_entrega'] ?? '') === '' ? null : mb_substr((string) $d['referencia_entrega'], 0, 200),
            ($d['observaciones'] ?? '') === '' ? null : (string) $d['observaciones'],
            $envio,
            $total,
            $pagado,
        ]);
    $id = (int) $pdo->lastInsertId();
    $ins = $pdo->prepare('INSERT INTO detalles_pedidos(id_pedido,id_plato,cantidad,precio_unitario,subtotal,observaciones) VALUES(?,?,?,?,?,?)');
    foreach ($lineas as $l) {
        $ins->execute([$id, $l[0], $l[1], $l[2], $l[3], $l[4]]);
    }
    if ($idPago) {
        $pdo->prepare('INSERT INTO ventas(id_pedido,id_metodo_pago,id_usuario,fecha_hora,subtotal,descuento,total,estado) VALUES(?,?,?,?,?,0,?,?)')
            ->execute([$id, $idPago, $idUsuario, $fecha, $total, $total, $pagado ? 'Pagado' : 'Pendiente']);
    }
    return $id;
}
function cambiar_estado(PDO $pdo, int $idPedido, string $estadoNuevo): void
{
    $nombre = validar_estado_pedido($estadoNuevo);
    $q = $pdo->prepare('SELECT id_pedido FROM pedidos WHERE id_pedido = ?');
    $q->execute([$idPedido]);
    if (!$q->fetchColumn()) {
        throw new NegocioError('El pedido no existe.', 404);
    }
    $ahora = date('Y-m-d H:i:s');
    if ($nombre === 'Entregado') {
        $pdo->prepare('UPDATE pedidos SET estado_pedido = ?, fecha_entrega = ?, pagado = 1 WHERE id_pedido = ?')->execute([$nombre, $ahora, $idPedido]);
        $pdo->prepare("UPDATE ventas SET estado = 'Pagado' WHERE id_pedido = ?")->execute([$idPedido]);
    } else {
        $pdo->prepare('UPDATE pedidos SET estado_pedido = ?, fecha_entrega = NULL WHERE id_pedido = ?')->execute([$nombre, $idPedido]);
        if ($nombre === 'Cancelado') {
            $pdo->prepare("UPDATE ventas SET estado = 'Anulada' WHERE id_pedido = ?")->execute([$idPedido]);
        }
    }
}
function sync_venta(PDO $pdo, int $idPedido, ?int $idUsuario): void
{
    $q = $pdo->prepare('SELECT id_metodo_pago, total, pagado, fecha_hora, estado_pedido AS estado FROM pedidos WHERE id_pedido = ?');
    $q->execute([$idPedido]);
    $p = $q->fetch();
    if (!$p || !$p['id_metodo_pago']) {
        return;
    }
    $v = $pdo->prepare('SELECT id_venta, estado FROM ventas WHERE id_pedido = ?');
    $v->execute([$idPedido]);
    $ventaActual = $v->fetch();
    if ($ventaActual) {
        $estado = $p['estado'] === 'Cancelado' ? 'Anulada' : ((int) $p['pagado'] === 1 ? 'Pagado' : ($ventaActual['estado'] === 'Anulada' ? 'Anulada' : 'Pendiente'));
        $pdo->prepare('UPDATE ventas SET id_metodo_pago = ?, estado = ? WHERE id_pedido = ?')->execute([$p['id_metodo_pago'], $estado, $idPedido]);
    } else {
        $estado = $p['estado'] === 'Cancelado' ? 'Anulada' : ((int) $p['pagado'] === 1 ? 'Pagado' : 'Pendiente');
        $pdo->prepare('INSERT INTO ventas(id_pedido,id_metodo_pago,id_usuario,fecha_hora,subtotal,descuento,total,estado) VALUES(?,?,?,?,?,0,?,?)')
            ->execute([$idPedido, $p['id_metodo_pago'], $idUsuario, $p['fecha_hora'], $p['total'], $p['total'], $estado]);
    }
}
