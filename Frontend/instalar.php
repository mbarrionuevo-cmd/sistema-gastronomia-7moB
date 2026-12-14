<?php

require __DIR__ . '/../app/bootstrap.php';
$c = db_params();
$log = [];
$error = null;
$hecho = false;
$yaInstalado = false;
try {
    $yaInstalado = ((int) db()->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchColumn()) > 0;
} catch (Throwable $e) {
    $yaInstalado = false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $c['name'])) {
            throw new RuntimeException('DB_DATABASE solo puede tener letras, números y guion bajo.');
        }
        if ($yaInstalado) {
            throw new RuntimeException('La base ya contiene tablas. El instalador solo se usa con una base vacía; cambiá DB_DATABASE en .env para crear otra sin borrar estos datos.');
        }
        $srv = new PDO(sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $c['host'], $c['port']), $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $srv->exec('CREATE DATABASE IF NOT EXISTS `' . $c['name'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $srv->exec('USE `' . $c['name'] . '`');
        $log[] = 'Base «' . $c['name'] . '» lista.';
        foreach (['schema', 'seed'] as $etapa) {
            $archivos = glob(ROOT . '/database/' . $etapa . '/*.sql') ?: [];
            sort($archivos, SORT_STRING);
            if (!$archivos) {
                throw new RuntimeException("No hay archivos SQL en database/$etapa");
            }
            foreach ($archivos as $ruta) {
                $sql = file_get_contents($ruta);
                if ($sql === false) {
                    throw new RuntimeException('No se pudo leer ' . basename($ruta));
                }
                $sql = preg_replace('/^\s*--.*$/m', '', str_replace("\r", '', $sql));
                $n = 0;
                foreach (preg_split('/;\s*\n/', $sql) as $st) {
                    $st = trim($st);
                    if ($st === '' || preg_match('/^(CREATE DATABASE|USE)\b/i', $st)) {
                        continue;
                    }
                    $srv->exec($st);
                    $n++;
                }
                $log[] = basename($ruta) . ": $n sentencias ejecutadas ($etapa).";
            }
        }
        // Cifrar documentos / CUIT que vinieron en texto plano desde los datos de ejemplo
        $cif = 0;
        foreach ([['clientes', 'id_cliente', ['documento']], ['usuarios', 'id_usuario', ['documento', 'id_fiscal']]] as [$t, $pk, $cols]) {
            foreach ($cols as $col) {
                $rows = $srv->query("SELECT `$pk` AS id, `$col` AS v FROM `$t` WHERE `$col` IS NOT NULL AND `$col` <> '' AND `$col` NOT LIKE 'enc:v1:%'")->fetchAll(PDO::FETCH_ASSOC);
                $up = $srv->prepare("UPDATE `$t` SET `$col` = ? WHERE `$pk` = ?");
                foreach ($rows as $r) {
                    $up->execute([cifrar($r['v']), $r['id']]);
                    $cif++;
                }
            }
        }
        $log[] = "Datos sensibles cifrados con AES-256-GCM: $cif.";
        $tot = $srv->query('SELECT (SELECT COUNT(*) FROM platos), (SELECT COUNT(*) FROM categorias), (SELECT COUNT(*) FROM usuarios), (SELECT COUNT(*) FROM pedidos)')->fetch(PDO::FETCH_NUM);
        $log[] = "Cargados: {$tot[0]} platos, {$tot[1]} categorías, {$tot[2]} usuarios, {$tot[3]} pedidos de hoy.";
        $hecho = true;
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Instalar — L'Outreblanc</title>
    <style>
        body {
            font: 14px/1.6 system-ui, sans-serif;
            background: #0b1119;
            color: #e6e7e9;
            margin: 0;
            padding: 30px
        }

        main {
            max-width: 760px;
            margin: auto
        }

        h1 {
            font-weight: 500
        }

        .box {
            padding: 18px;
            border: 1px solid #33455b;
            background: #101b28;
            margin: 14px 0
        }

        button {
            padding: 13px 22px;
            background: #b8a079;
            border: 0;
            font-weight: 700;
            cursor: pointer
        }

        input {
            padding: 10px;
            background: #0d1621;
            border: 1px solid #33455b;
            color: #fff
        }

        .err {
            border-color: #8a4a44;
            background: #2a1311
        }

        .ok {
            border-color: #3c7c58;
            background: #10231a
        }

        a {
            color: #e6d6b0
        }

        code {
            background: #0d1621;
            padding: 2px 6px
        }

        table {
            border-collapse: collapse
        }

        td,
        th {
            padding: 6px 14px;
            border-bottom: 1px solid #243449;
            text-align: left
        }
    </style>
</head>

<body>
    <main>
        <h1>Instalación de la base de datos</h1>
        <div class="box">Conexión configurada en <code>.env</code>: <b><?= e($c['user']) ?></b>@<?= e($c['host']) ?>:<?= e($c['port']) ?> → base <b><?= e($c['name']) ?></b>.<br>Este instalador crea las tablas del sitio y carga el menú y los datos de ejemplo. Primero ejecuta schema y luego seed.</div>
        <?php if ($error): ?><div class="box err"><b>No se pudo instalar:</b> <?= e($error) ?><br><small>Revisá que MySQL esté iniciado y los datos de <code>.env</code>. <a href="diagnostico.php">Abrir diagnóstico</a></small></div><?php endif; ?>
        <?php if ($hecho): ?><div class="box ok"><b>✔ Instalación completa.</b>
                <ul><?php foreach ($log as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul>
                <p>Usuarios de prueba (contraseña <code>clave_prueba</code>):</p>
                <table>
                    <tr>
                        <th>Usuario</th>
                        <th>Rol</th>
                    </tr>
                    <tr>
                        <td>admin</td>
                        <td>Dueño (acceso total)</td>
                    </tr>
                    <tr>
                        <td>gerente1</td>
                        <td>Administrador</td>
                    </tr>
                    <tr>
                        <td>cajero1</td>
                        <td>Cajero</td>
                    </tr>
                    <tr>
                        <td>cocina1</td>
                        <td>Cocina</td>
                    </tr>
                    <tr>
                        <td>cadete1 / cadete2 / cadete3</td>
                        <td>Cadete</td>
                    </tr>
                    <tr>
                        <td>cliente1</td>
                        <td>Cliente</td>
                    </tr>
                </table>
                <p><a href="gestion.php">Entrar al panel →</a> · <a href="menu.php">Ver la carta →</a> · <a href="diagnostico.php">Diagnóstico</a></p>
            </div>
        <?php elseif ($yaInstalado): ?><div class="box"><b>La base ya está instalada.</b> Para proteger tus pedidos y clientes, esta página no borra ni reemplaza tablas. Si necesitás una instalación vacía, configurá otro nombre en <code>DB_DATABASE</code> dentro de <code>.env</code>.</div>
        <?php else: ?><form method="post" class="box"><button>Instalar ahora</button></form><?php endif; ?>
        <p><a href="index.php">← Volver al sitio</a></p>
    </main>
</body>

</html>