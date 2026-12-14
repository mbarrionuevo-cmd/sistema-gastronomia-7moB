<?php
require __DIR__ . '/../app/bootstrap.php';
$checks = [];
$add = function (string $nombre, bool $ok, string $detalle = '') use (&$checks) {
    $checks[] = [$nombre, $ok, $detalle];
};
$add('Versión de PHP (8.0 o superior)', version_compare(PHP_VERSION, '8.0.0', '>='), PHP_VERSION);
foreach (['pdo_mysql', 'openssl', 'mbstring', 'json'] as $x) {
    $add("Extensión $x", extension_loaded($x), extension_loaded($x) ? 'activa' : 'FALTA: activala en php.ini');
}
$add('Archivo .env legible', is_readable(ROOT . '/.env'), ROOT . '/.env');
$add('APP_KEY personalizada', env('APP_KEY', '') !== '' && env('APP_KEY') !== 'outreblanc-cambiar-esta-clave', 'Se usa para cifrar documentos / CUIT');
$c = db_params();
$server = null;
$dbOk = false;
$tablas = [];
try {
    $server = new PDO(sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $c['host'], $c['port']), $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $add('Servidor MySQL alcanzable', true, $c['host'] . ':' . $c['port'] . ' (usuario ' . $c['user'] . ')');
} catch (Throwable $e) {
    $add('Servidor MySQL alcanzable', false, $e->getMessage() . ' → Iniciá MySQL desde XAMPP/WAMP y revisá DB_HOST, DB_PORT, DB_USERNAME y DB_PASSWORD en .env');
}
if ($server) {
    $q = $server->prepare('SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name = ?');
    $q->execute([$c['name']]);
    $dbOk = (bool) $q->fetchColumn();
    $add('Base de datos «' . $c['name'] . '» existe', $dbOk, $dbOk ? '' : 'Todavía no se creó → abrí instalar.php');
}
if ($dbOk) {
    try {
        $pdo = db();
        foreach (['roles', 'usuarios', 'usuarios_roles', 'clientes', 'cadetes', 'categorias', 'platos', 'metodos_pago', 'pedidos', 'detalles_pedidos', 'resenas', 'ventas'] as $t) {
            try {
                $n = (int) $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
                $tablas[$t] = $n;
                $add("Tabla $t", true, "$n registros");
            } catch (Throwable $e) {
                $tablas[$t] = null;
                $add("Tabla $t", false, 'No existe → abrí instalar.php');
            }
        }
        foreach (['recetas', 'proveedores', 'compras', 'detalles_compras', 'ingredientes', 'ubicaciones', 'stock', 'movimiento_stock', 'movimientos_de_stock', 'insumos', 'integraciones', 'parametros', 'configuracion', 'presupuestos', 'detalles_presupuestos', 'canales', 'liquidaciones_cadetes', 'auditoria'] as $extra) {
            $existe = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = " . $pdo->quote($extra))->fetchColumn() > 0;
            if ($existe) {
                $n = (int) $pdo->query("SELECT COUNT(*) FROM `$extra`")->fetchColumn();
                $add("Tabla extra $extra", false, "$n registros; quedó de una versión anterior");
            }
        }
        $add('La carta tiene platos cargados en MySQL', ($tablas['platos'] ?? 0) > 0, 'Los platos del sitio salen de la tabla platos, no del HTML');
    } catch (Throwable $e) {
        $add('Conexión a la base', false, $e->getMessage());
    }
}
$todoOk = !in_array(false, array_column($checks, 1), true);
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Diagnóstico — L'Outreblanc</title>
    <style>
        body {
            font: 14px/1.6 system-ui, sans-serif;
            background: #0b1119;
            color: #e6e7e9;
            margin: 0;
            padding: 30px
        }

        main {
            max-width: 820px;
            margin: auto
        }

        h1 {
            font-weight: 500
        }

        table {
            width: 100%;
            border-collapse: collapse
        }

        td {
            padding: 9px 12px;
            border-bottom: 1px solid #243449;
            vertical-align: top
        }

        .ok {
            color: #7fd6a0
        }

        .no {
            color: #f08a80;
            font-weight: 700
        }

        .banner {
            padding: 16px;
            margin: 16px 0;
            border: 1px solid
        }

        .banner.ok {
            border-color: #3c7c58;
            background: #10231a
        }

        .banner.no {
            border-color: #8a4a44;
            background: #2a1311
        }

        a {
            color: #e6d6b0
        }

        small {
            color: #8ea0b6
        }
    </style>
</head>

<body>
    <main>
        <h1>Diagnóstico de conexión</h1>
        <div class="banner <?= $todoOk ? 'ok' : 'no' ?>"><?= $todoOk ? '✔ Todo en orden: la página está conectada a la base de datos.' : '✖ Hay problemas. Resolvé los puntos en rojo (empezá por el primero).' ?></div>
        <table><?php foreach ($checks as [$n, $ok, $d]): ?><tr>
                    <td class="<?= $ok ? 'ok' : 'no' ?>"><?= $ok ? '✔' : '✖' ?></td>
                    <td><?= e($n) ?></td>
                    <td><small><?= e($d) ?></small></td>
                </tr><?php endforeach; ?></table>
        <p><a href="instalar.php">Instalar / reinstalar la base</a> · <a href="menu.php">Ver la carta</a> · <a href="gestion.php">Panel de gestión</a> · <a href="index.php">Inicio</a></p>
    </main>
</body>

</html>