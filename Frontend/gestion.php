<?php
require __DIR__ . '/../app/bootstrap.php';
$estado = db_listo();
?>
<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Gestión — L’Outreblanc</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/gestion.css">
  <link rel="stylesheet" href="css/admin.css">
</head>

<body>
  <?php if (!$estado['ok']): ?>
    <section class="auth-gate">
      <div class="auth-card"><a class="login-brand" href="index.php">L’OUTREBLANC<small>GESTIÓN DE LA CASA</small></a>
        <h1>Sin conexión a la base</h1>
        <p class="subheading"><?= e($estado['mensaje']) ?></p>
        <p class="demo-login">1) Iniciá MySQL (XAMPP/WAMP)<br>2) Revisá los datos del archivo <b>.env</b><br>3) Abrí <a href="instalar.php">instalar.php</a> para crear las tablas<br>4) Verificá en <a href="diagnostico.php">diagnostico.php</a></p>
      </div>
    </section>
  <?php else: ?>
    <section class="auth-gate" id="auth-gate" hidden>
      <form class="auth-card" id="login-form"><a class="login-brand" href="index.php">L’OUTREBLANC<small>GESTIÓN DE LA CASA</small></a>
        <p class="eyebrow">BIENVENIDO/A</p>
        <h1>Entrar al panel</h1>
        <p class="subheading">Ingresá con el usuario asignado a tu rol.</p>
        <label class="field">Usuario<input name="usuario" autocomplete="username" required autofocus></label>
        <label class="field">Contraseña<input name="password" type="password" autocomplete="current-password" required></label>
        <button class="primary-button login-button">Ingresar al sistema <span>→</span></button>
        <p class="auth-message" id="auth-message" role="status"></p>
        <p class="demo-login">Solo si instalaste los datos de ejemplo: <b>admin</b>, <b>gerente1</b>, <b>cajero1</b>, <b>cocina1</b> o <b>cadete1</b><br>Contraseña inicial: <b>clave_prueba</b></p>
        <a class="auth-back" href="index.php">← Volver al restaurante</a>
      </form>
    </section>
    <section class="customer-gate" id="customer-gate" hidden><span class="brand-mark">LO</span>
      <p class="eyebrow">PERFIL CLIENTE</p>
      <h1>Qué bueno tenerte acá.</h1>
      <p>Tu perfil es para recorrer la carta y hacer pedidos.</p>
      <div class="customer-links"><a href="menu.php">Pedir de la carta</a><a href="seguimiento.php">Seguir mi pedido</a><a href="index.php">Inicio</a></div><button class="secondary-button" id="client-logout">Cerrar sesión</button>
    </section>
    <div class="app-shell" id="app-shell" hidden>
      <aside class="sidebar">
        <a class="brand" href="index.php"><span class="brand-mark">LO</span><span>L’Outreblanc<small>Panel de gestión</small></span></a>
        <p class="nav-label">MENÚ PRINCIPAL</p>
        <nav class="side-nav" id="side-nav" aria-label="Navegación de gestión"></nav>
        <div class="sidebar-bottom"><span class="status-dot"></span><span>Acceso por rol<small>Registros guardados en MySQL</small></span></div>
        <button class="back-link" id="logout-button">↪ Cerrar sesión</button><a class="back-link" href="index.php">← Volver al sitio</a>
      </aside>
      <main class="workspace">
        <header class="topbar">
          <div class="breadcrumb">L’OUTREBLANC <span>/</span> <strong id="crumb">RESUMEN</strong></div>
          <div class="topbar-right"><span class="connection-pill" id="connection-status"><i></i> Conectando…</span>
            <div class="user-chip"><span class="avatar" id="user-avatar">LO</span><span id="user-label">Equipo<small id="role-label"></small></span></div>
          </div>
        </header>
        <div class="content" id="content"></div>
      </main>
    </div>
    <dialog id="record-dialog">
      <form method="dialog" id="record-form">
        <div class="dialog-heading">
          <div>
            <p class="eyebrow" id="dialog-kicker"></p>
            <h2 id="dialog-title"></h2>
          </div><button type="button" class="close-button" id="close-dialog" aria-label="Cerrar">×</button>
        </div>
        <div id="dialog-fields" class="dialog-fields"></div>
        <p class="form-error" id="dialog-error" role="alert"></p>
        <div class="dialog-actions"><button type="button" class="reset-button" id="cancel-dialog">Cancelar</button><button class="primary-button" id="save-record">Guardar</button></div>
      </form>
    </dialog>
    <div class="toast" id="toast" role="status" aria-live="polite"></div>
    <script>
      window.COSTO_ENVIO = <?= json_encode((float) config_val('costo_envio', '0')) ?>;
    </script>
  <script src="js/telefonos.js"></script>
  <script src="js/gestion.js"></script>
  <?php endif; ?>
</body>

</html>
