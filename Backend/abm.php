<?php
declare(strict_types=1);

function subir_imagen_plato(): void
{
    require_role(['Administrador', 'Cocina']);
    $archivo = $_FILES['imagen'] ?? null;
    if (!$archivo || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($archivo['tmp_name'] ?? '')) {
        fail('Elegí una imagen válida (máximo 2 MB).', 422);
    }
    if ((int) $archivo['size'] > 2 * 1024 * 1024) {
        fail('La imagen no puede superar 2 MB.', 413);
    }
    $info = @getimagesize($archivo['tmp_name']);
    $extensiones = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = $info['mime'] ?? '';
    if (!$info || !isset($extensiones[$mime]) || $info[0] > 6000 || $info[1] > 6000) {
        fail('Usá una imagen JPG, PNG o WEBP de hasta 6000 × 6000 px.', 422);
    }
    $dir = ROOT . '/public/assets/img/platos';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        fail('No se pudo preparar la carpeta de imágenes.', 500);
    }
    $nombre = 'plato_' . bin2hex(random_bytes(12)) . '.' . $extensiones[$mime];
    if (!move_uploaded_file($archivo['tmp_name'], $dir . '/' . $nombre)) {
        fail('No se pudo guardar la imagen en el servidor.', 500);
    }
    out(['ok' => true, 'url' => 'assets/img/platos/' . $nombre], 201);
}

function abm(PDO $pdo, string $nombre, array $E, string $method, int $id, array $u): void
{
    $pk  = $E['pk'];
    $enc = $E['enc'];
    $dec = function (array $row) use ($enc, $pk) {
        foreach ($enc as $c) {
            if (array_key_exists($c, $row)) {
                $row[$c] = descifrar($row[$c]);
            }
        }
        $row['id'] = $row[$pk] ?? null;
        return $row;
    };
    if ($method === 'GET') {
        require_role($E['r']);
        if ($id) {
            $q = $pdo->prepare("SELECT * FROM `{$E['t']}` WHERE `$pk` = ?");
            $q->execute([$id]);
            $row = $q->fetch();
            if (!$row) {
                fail('Registro no encontrado.', 404);
            }
            unset($row['password_hash']);
            out(['ok' => true, 'data' => $dec($row)]);
        }
        out(['ok' => true, 'data' => array_map($dec, $pdo->query($E['sql'])->fetchAll())]);
    }
    if ($method === 'POST' || $method === 'PUT') {
        require_role($E['w']);
        if ($method === 'PUT' && !$id) {
            fail('Falta el identificador.', 422);
        }
        $in = json_in();
        if (isset($E['f']['telefono']) && array_key_exists('telefono', $in) && trim((string) $in['telefono']) !== '') {
            $in['telefono'] = telefono_canonico((string) $in['telefono'], (string) ($in['telefono_prefijo'] ?? '+54'));
        }
        $vals = [];
        foreach ($E['f'] as $campo => $spec) {
            if (array_key_exists($campo, $in)) {
                $v = limpiar_campo($campo, $spec, $in[$campo]);
                if ($v === null && preg_match('/^(int|dec)/', $spec)) {
                    continue; 
                }
                if ($v === null && $campo === 'apellido') {
                    $v = '';
                }
                $vals[$campo] = in_array($campo, $enc, true) ? cifrar($v === null ? null : (string) $v) : $v;
            } elseif ($method === 'POST' && str_ends_with($spec, '!')) {
                throw new NegocioError('El campo «' . str_replace('_', ' ', $campo) . '» es obligatorio.');
            }
        }
        if ($method === 'POST' && $E['t'] === 'platos') {
            $vals['fecha_creacion'] = date('Y-m-d H:i:s');
        }
        $hook = $E['hook'] ?? null;
        $newId = tx($pdo, function () use ($pdo, $E, $hook, $method, $id, $in, $vals, $u, $pk) {
            if ($hook === 'usuarios') {
                if (empty($in['id_rol']) && $method === 'POST') {
                    throw new NegocioError('Seleccioná un rol para el usuario.');
                }
                if (!empty($in['id_rol'])) {
                    $q = $pdo->prepare('SELECT COUNT(*) FROM roles WHERE id_rol = ? AND activo = 1');
                    $q->execute([(int) $in['id_rol']]);
                    if (!(int) $q->fetchColumn()) {
                        throw new NegocioError('El rol seleccionado no existe o está inactivo.');
                    }
                }
                $esYo = $method === 'PUT' && $id === (int) $u['id'];
                $pass = (string) ($in['password'] ?? '');
                if ($method === 'POST' && $pass === '') {
                    throw new NegocioError('La contraseña es obligatoria para crear un usuario.');
                }
                if ($pass !== '') {
                    if (mb_strlen($pass) < 8) {
                        throw new NegocioError('La contraseña debe tener al menos 8 caracteres.');
                    }
                    $vals['password_hash'] = password_hash($pass, PASSWORD_DEFAULT);
                    $vals['intentos_fallidos'] = 0;
                    $vals['bloqueado_hasta'] = null;
                }
                if ($method === 'POST') {
                    $vals['creado_por'] = (int) $u['id'];
                }
                if ($esYo) {
                    unset($vals['estado']); 
                }
            }
            if ($hook === 'resenas') {
                if ($method === 'POST') {
                    $q = $pdo->prepare('SELECT id_cliente, estado_pedido AS estado FROM pedidos WHERE id_pedido = ?');
                    $q->execute([(int) ($vals['id_pedido'] ?? 0)]);
                    $p = $q->fetch();
                    if (!$p || (int) $p['id_cliente'] !== (int) ($vals['id_cliente'] ?? 0)) {
                        throw new NegocioError('El cliente debe ser el titular del pedido.');
                    }
                    if ($p['estado'] !== 'Entregado') {
                        throw new NegocioError('Solo se puede reseñar un pedido entregado.');
                    }
                }
            }
            if ($hook === 'ventas') {
                $estadosVenta = ['Pagado', 'Pendiente', 'Anulada'];
                $estadoVenta = (string) ($vals['estado'] ?? '');
                if (!in_array($estadoVenta, $estadosVenta, true)) {
                    throw new NegocioError('El estado de la venta debe ser Pagado, Pendiente o Anulada.');
                }
                if ($method === 'POST') {
                    $q = $pdo->prepare('SELECT total FROM pedidos WHERE id_pedido = ?');
                    $q->execute([(int) ($vals['id_pedido'] ?? 0)]);
                    $subtotalVenta = $q->fetchColumn();
                    if ($subtotalVenta === false) {
                        throw new NegocioError('El pedido seleccionado no existe.');
                    }
                    $descuentoVenta = (float) ($vals['descuento'] ?? 0);
                    if ($descuentoVenta > (float) $subtotalVenta) {
                        throw new NegocioError('El descuento no puede superar el total del pedido.');
                    }
                    $vals['subtotal'] = round((float) $subtotalVenta, 2);
                    $vals['descuento'] = round($descuentoVenta, 2);
                    $vals['total'] = round((float) $subtotalVenta - $descuentoVenta, 2);
                    $vals['id_usuario'] = (int) $u['id'];
                } else {
                    $q = $pdo->prepare('SELECT id_pedido, subtotal, descuento FROM ventas WHERE id_venta = ?');
                    $q->execute([$id]);
                    $ventaActual = $q->fetch();
                    if (!$ventaActual) {
                        throw new NegocioError('Venta no encontrada.', 404);
                    }
                    unset($vals['id_pedido']); 
                    $descuentoVenta = (float) ($vals['descuento'] ?? $ventaActual['descuento']);
                    if ($descuentoVenta > (float) $ventaActual['subtotal']) {
                        throw new NegocioError('El descuento no puede superar el subtotal.');
                    }
                    $vals['descuento'] = round($descuentoVenta, 2);
                    $vals['total'] = round((float) $ventaActual['subtotal'] - $descuentoVenta, 2);
                }
                $idPedidoVenta = $method === 'POST' ? (int) $vals['id_pedido'] : (int) $ventaActual['id_pedido'];
                $pdo->prepare('UPDATE pedidos SET pagado = ? WHERE id_pedido = ?')
                    ->execute([$estadoVenta === 'Pagado' ? 1 : 0, $idPedidoVenta]);
            }
            if ($hook === 'detalle_pedido') {
                if ((int) ($vals['cantidad'] ?? 0) < 1) {
                    throw new NegocioError('La cantidad debe ser mayor que cero.');
                }
                if ($method === 'POST') {
                    $idPedidoDetalle = (int) ($vals['id_pedido'] ?? 0);
                    $q = $pdo->prepare('SELECT id_pedido FROM pedidos WHERE id_pedido = ?');
                    $q->execute([$idPedidoDetalle]);
                    if (!$q->fetchColumn()) {
                        throw new NegocioError('El pedido seleccionado no existe.');
                    }
                    bloquear_detalle_si_venta_pagada($pdo, $idPedidoDetalle);
                    $q = $pdo->prepare('SELECT precio FROM platos WHERE id_plato = ?');
                    $q->execute([(int) ($vals['id_plato'] ?? 0)]);
                    $precioDetalle = $q->fetchColumn();
                    if ($precioDetalle === false) {
                        throw new NegocioError('El plato seleccionado no existe.');
                    }
                } else {
                    $q = $pdo->prepare('SELECT id_pedido, precio_unitario FROM detalles_pedidos WHERE id_detalle = ?');
                    $q->execute([$id]);
                    $detalleActual = $q->fetch();
                    if (!$detalleActual) {
                        throw new NegocioError('Detalle de pedido no encontrado.', 404);
                    }
                    $idPedidoDetalle = (int) $detalleActual['id_pedido'];
                    bloquear_detalle_si_venta_pagada($pdo, $idPedidoDetalle);
                    $precioDetalle = (float) $detalleActual['precio_unitario'];
                    unset($vals['id_pedido'], $vals['id_plato']); 
                }
                $vals['precio_unitario'] = round((float) $precioDetalle, 2);
                $vals['subtotal'] = round((float) $precioDetalle * (int) $vals['cantidad'], 2);
            }
            if ($hook === 'resenas') {
                if (isset($vals['calificacion']) && ($vals['calificacion'] < 1 || $vals['calificacion'] > 5)) {
                    throw new NegocioError('La calificación va de 1 a 5.');
                }
                if ($method === 'PUT') {
                    unset($vals['id_cliente'], $vals['id_pedido']);
                }
            }
            if ($hook === 'platos' || $E['t'] === 'platos') {
            }
            if (!$vals) {
                throw new NegocioError('No hay datos para guardar.');
            }
            if ($method === 'POST') {
                $cols = array_keys($vals);
                $pdo->prepare('INSERT INTO `' . $E['t'] . '` (`' . implode('`,`', $cols) . '`) VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')')->execute(array_values($vals));
                $nid = (int) $pdo->lastInsertId();
            } else {
                $sets = array_map(fn($c) => "`$c` = ?", array_keys($vals));
                $pdo->prepare('UPDATE `' . $E['t'] . '` SET ' . implode(', ', $sets) . ' WHERE `' . $pk . '` = ?')->execute([...array_values($vals), $id]);
                $nid = $id;
            }
            if ($hook === 'usuarios' && !empty($in['id_rol'])) {
                if (!($method === 'PUT' && $id === (int) $u['id'])) { 
                    $pdo->prepare('DELETE FROM usuarios_roles WHERE id_usuario = ?')->execute([$nid]);
                    $pdo->prepare('INSERT INTO usuarios_roles(id_usuario,id_rol) VALUES(?,?)')->execute([$nid, (int) $in['id_rol']]);
                }
            }
            if ($hook === 'detalle_pedido') {
                recalcular_total_pedido($pdo, $method === 'POST' ? (int) $vals['id_pedido'] : (int) $detalleActual['id_pedido']);
            }
            return $nid;
        });
        out(['ok' => true, 'id' => $newId], $method === 'POST' ? 201 : 200);
    }
    if ($method === 'DELETE') {
        require_role($E['d']);
        if (!$id) {
            fail('Falta el identificador.', 422);
        }
        if (($E['hook'] ?? null) === 'usuarios' && $id === (int) $u['id']) {
            throw new NegocioError('No podés eliminar tu propio usuario.', 409);
        }
        if (($E['hook'] ?? null) === 'detalle_pedido') {
            $idPedido = tx($pdo, function () use ($pdo, $E, $id, $pk) {
                $q = $pdo->prepare("SELECT id_pedido FROM `{$E['t']}` WHERE `$pk` = ?");
                $q->execute([$id]);
                $idPedido = $q->fetchColumn();
                if ($idPedido === false) {
                    fail('Registro no encontrado.', 404);
                }
                bloquear_detalle_si_venta_pagada($pdo, (int) $idPedido);
                $pdo->prepare("DELETE FROM `{$E['t']}` WHERE `$pk` = ?")->execute([$id]);
                recalcular_total_pedido($pdo, (int) $idPedido);
                return (int) $idPedido;
            });
        } elseif (($E['hook'] ?? null) === 'ventas') {
            tx($pdo, function () use ($pdo, $E, $id, $pk) {
                $q = $pdo->prepare("SELECT id_pedido FROM `{$E['t']}` WHERE `$pk` = ?");
                $q->execute([$id]);
                $idPedido = $q->fetchColumn();
                if ($idPedido === false) {
                    fail('Registro no encontrado.', 404);
                }
                $pdo->prepare("DELETE FROM `{$E['t']}` WHERE `$pk` = ?")->execute([$id]);
                $pdo->prepare('UPDATE pedidos SET pagado = 0 WHERE id_pedido = ?')->execute([(int) $idPedido]);
            });
        } else {
            $desactivado = false;
            try {
                $pdo->prepare("DELETE FROM `{$E['t']}` WHERE `$pk` = ?")->execute([$id]);
            } catch (PDOException $e) {
                $codigo = (int) ($e->errorInfo[1] ?? 0);
                $campo  = array_key_exists('activo', $E['f'] ?? []) ? 'activo'
                    : (array_key_exists('visible', $E['f'] ?? []) ? 'visible'
                        : ((($E['hook'] ?? null) === 'usuarios') ? 'estado' : null));
                if (!in_array($codigo, [1217, 1451], true) || $campo === null) {
                    throw $e;
                }
                $valor = $campo === 'estado' ? 'Inactivo' : 0;
                $pdo->prepare("UPDATE `{$E['t']}` SET `$campo` = ? WHERE `$pk` = ?")->execute([$valor, $id]);
                $desactivado = true;
            }
        }
        out(['ok' => true, 'desactivado' => !empty($desactivado)]);
    }
    fail('Método no permitido.', 405);
}
