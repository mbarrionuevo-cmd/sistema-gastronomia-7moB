<?php

/* públicas : health, carta, metodos_pago_publicos, resenas_publicas, pedido_web, seguimiento, resena_publica, login
   con sesión: todo lo demás, según el rol del usuario */
declare(strict_types=1); //activa el modo tipado estricto

ini_set('display_errors', '0');//que no muestre errores tecnicos

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/negocio.php';
require __DIR__ . '/../app/entidades.php';
require __DIR__ . '/../app/abm.php';
require __DIR__ . '/../app/api.php';

header('X-Content-Type-Options: nosniff');//seguridad contra MIME sniffing
 
$DEBUG  = env('APP_DEBUG', 'false') === 'true';
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'); //ita errores de coincidencia en el enrutador
$r      = (string) ($_GET['r'] ?? '');
$id     = (int) ($_GET['id'] ?? 0);

try { //conecta con la base de datos 
    $pdo = db(); //intento de conexion
} catch (Throwable $e) {
    out([
        'ok' => false, 'etapa' => 'conexion',
        'message' => 'No hay conexión con MySQL. Iniciá MySQL y revisá los datos del archivo .env (abrí diagnostico.php para ver el detalle).',
    ] + ($DEBUG ? ['detalle' => $e->getMessage()] : []), 503); //da el mensaje tecnico del error 
}

try {
    route($pdo, $r, $method, $id);
    fail('Recurso no encontrado: ' . $r, 404);
} catch (NegocioError $e) {
    $c = $e->getCode();
    fail($e->getMessage(), ($c >= 400 && $c < 600) ? $c : 422);
} catch (PDOException $e) {
    $sqlstate = (string) $e->getCode();
    $msg = $e->getMessage();
    if ($method === 'DELETE' && $sqlstate === '23000') {
        $actual = user();
        if ($r === 'pedidos' && $actual) {
            tx($pdo, function () use ($pdo, $id, $actual) {
                cambiar_estado($pdo, $id, 'Cancelado');
            });
            out(['ok' => true, 'cancelado' => true]);
        }
        if ($r === 'ventas' && $actual) {
            $q = $pdo->prepare('SELECT id_pedido FROM ventas WHERE id_venta = ?');
            $q->execute([$id]);
            $idPedido = $q->fetchColumn();
            if ($idPedido !== false) {
                $pdo->prepare("UPDATE ventas SET estado = 'Anulada' WHERE id_venta = ?")->execute([$id]);
                $pdo->prepare('UPDATE pedidos SET pagado = 0 WHERE id_pedido = ?')->execute([(int) $idPedido]);
                out(['ok' => true, 'desactivado' => true]);
            }
        }
        if ($actual && $r === 'usuarios' && $id !== (int) $actual['id'] && desactivar_registro_relacionado($pdo, $r, $id)) {
            out(['ok' => true, 'desactivado' => true]);
        }
        if ($actual && desactivar_registro_relacionado($pdo, $r, $id)) {
            out(['ok' => true, 'desactivado' => true]);
        }
    }
    if ($sqlstate === '42S02') {
        fail('Faltan tablas en la base de datos. Abrí instalar.php para crearlas.', 503, ['etapa' => 'tablas']);
    }
    if ($sqlstate === '23000' && str_contains($msg, '1062')) {
        fail('Ya existe un registro con ese valor (dato duplicado).', 409);
    }
    if ($sqlstate === '23000') {
        fail($method === 'DELETE'
            ? 'No se puede eliminar porque hay datos relacionados.'
            : 'No se pudo guardar porque una referencia del pedido ya no está disponible. Actualizá la página y volvé a intentarlo.', 409);
    }
    fail('Error de base de datos.' . ($DEBUG ? ' ' . $msg : ''), 500);
} catch (Throwable $e) {
    fail('Error interno del servidor.' . ($DEBUG ? ' ' . $e->getMessage() : ''), 500);
}
