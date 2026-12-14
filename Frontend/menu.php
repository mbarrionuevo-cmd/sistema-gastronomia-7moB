<?php
require __DIR__ . '/../app/bootstrap.php';
$estado = db_listo();
?>
<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="La carta completa de L'Outreblanc: pedí online, retirá o recibí en tu casa.">
  <title>La carta — L'Outreblanc</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;500;600&family=Manrope:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/root.css">
  <link rel="stylesheet" href="css/header.css">
  <link rel="stylesheet" href="css/main.css">
  <link rel="stylesheet" href="css/footer.css">
  <link rel="stylesheet" href="css/responsive.css">
  <link rel="stylesheet" href="css/site-effects.css">
  <link rel="stylesheet" href="css/menu.css">
</head>

<body>
  <div class="top-note">Cocina francesa · Buenos Aires</div>
  <header class="site-header"><a class="brand" href="index.php"><span class="brand-mark">LO</span><span>L'Outreblanc<small>cocina francesa</small></span></a>
    <button class="nav-toggle" type="button" aria-label="Abrir menú" aria-expanded="false" aria-controls="main-navigation"><span></span><span></span><span></span></button>
    <nav class="main-nav" id="main-navigation" aria-label="Navegación principal"><a href="index.php">Inicio</a><a class="active" href="menu.php">La carta</a><a href="registro.php">Crear perfil</a><a href="seguimiento.php">Seguir pedido</a><a href="nosotros.php">La casa</a><a href="contacto.php">Contacto</a><a href="gestion.php">Gestión</a></nav>
    <a class="header-order" href="#carrito" id="open-cart-top">Mi pedido <span id="cart-count-top">0</span></a>
  </header>
  <main class="carta">
    <section class="page-hero">
      <p class="eyebrow">NUESTRA CARTA</p>
      <h1>Pedí <em>online.</em></h1>
      <p>Elegí tus platos, armá el pedido y seguilo en tiempo real. Todo se guarda en nuestra base de datos.</p>
    </section>

    <?php if (!$estado['ok']): ?>
      <section class="carta-wrap">
        <div class="carta-error"><strong>La carta no puede mostrarse todavía.</strong><br><?= e($estado['mensaje']) ?><br><a href="diagnostico.php">Abrir diagnóstico</a> · <a href="instalar.php">Instalar la base de datos</a></div>
      </section>
    <?php else: ?>
      <section class="carta-wrap">
        <div class="carta-bar" id="carta-bar">
          <label class="carta-search"><span>⌕</span><input id="q" type="search" placeholder="Buscar plato, ingrediente o categoría…" autocomplete="off"></label>
          <div class="carta-filters">
            <label class="chk"><input type="checkbox" id="f-celiaco"> Sin TACC</label>
            <label class="chk"><input type="checkbox" id="f-veg"> Vegetariano</label>
            <select id="orden" aria-label="Ordenar">
              <option value="def">Destacados primero</option>
              <option value="asc">Precio: menor a mayor</option>
              <option value="desc">Precio: mayor a menor</option>
              <option value="az">Nombre A–Z</option>
            </select>
          </div>
          <nav class="carta-tabs" id="tabs" aria-label="Categorías"></nav>
        </div>
        <p class="carta-count" id="count" aria-live="polite">Cargando la carta…</p>
        <div id="carta" class="carta-grid"></div>
      </section>

      <section class="carta-wrap reviews" id="resenas">
        <p class="eyebrow">RESEÑAS DE EJEMPLO</p>
        <h2>Lo que dicen quienes ya pidieron</h2>
        <p id="reviews-summary" class="carta-count"></p>
        <div id="reviews" class="reviews-grid"></div>
      </section>
    <?php endif; ?>
  </main>

  <button class="cart-fab" id="cart-fab" type="button" aria-label="Ver mi pedido">🛒 <span id="fab-count">0</span> · <b id="fab-total">$ 0</b></button>

  <aside class="cart" id="cart" aria-hidden="true" aria-label="Mi pedido">
    <div class="cart-head">
      <h2>Mi pedido</h2><button type="button" id="cart-close" aria-label="Cerrar">×</button>
    </div>
    <div class="cart-body" id="cart-body"></div>
    <form class="cart-form" id="order-form" novalidate>
      <div class="seg" role="radiogroup" aria-label="Tipo de entrega">
        <label><input type="radio" name="tipo_entrega" value="Envio" checked> Envío a domicilio</label>
        <label><input type="radio" name="tipo_entrega" value="Retiro"> Retiro en el local</label>
      </div>
      <div class="two">
        <label>Nombre<input name="nombre" required maxlength="60" autocomplete="given-name"></label>
        <label>Apellido<input name="apellido" maxlength="60" autocomplete="family-name"></label>
      </div>
      <label>Teléfono<div class="phone-fields" data-phone-group><select name="telefono_prefijo" data-phone-prefix aria-label="Prefijo telefónico"><?= opciones_prefijo_telefono() ?></select><input name="telefono" type="tel" inputmode="numeric" pattern="[0-9]{10}" minlength="10" maxlength="10" data-phone-digits required autocomplete="tel-national" placeholder="10 dígitos"></div></label>
      <div id="envio-fields">
        <label>Dirección de entrega<input name="direccion" maxlength="150" autocomplete="street-address"></label>
        <label>Referencia (piso, timbre, color de casa)<input name="referencia" maxlength="200"></label>
      </div>
      <label>Correo (opcional)<input name="email" type="email" maxlength="120" autocomplete="email"></label>
      <label>Método de pago<select name="id_metodo_pago" id="pago" required></select></label>
      <label>Aclaraciones para la cocina<textarea name="observaciones" rows="2" maxlength="300" placeholder="Sin cebolla, bien cocido…"></textarea></label>
      <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
      <div class="totals"><span>Subtotal <b id="t-sub">$ 0</b></span><span id="t-envio-row">Envío <b id="t-envio"></b></span><span class="grand">Total <b id="t-total">$ 0</b></span></div>
      <p class="form-msg" id="form-msg" role="alert"></p>
      <button class="send" id="send" type="submit">Confirmar pedido →</button>
    </form>
    <div class="cart-done" id="cart-done" hidden></div>
  </aside>
  <div class="cart-overlay" id="overlay" hidden></div>

  <footer class="site-footer"><a class="brand brand-footer" href="index.php"><span class="brand-mark">LO</span><span>L'Outreblanc<small>cocina francesa</small></span></a>
    <p>Cocina francesa · Buenos Aires</p>
    <div><a href="menu.php">Carta</a><a href="seguimiento.php">Seguir pedido</a><a href="contacto.php">Contacto</a><span>© L’Outreblanc 2026</span></div>
  </footer>
  <script>
    window.COSTO_ENVIO = <?= json_encode((float) config_val('costo_envio', '0')) ?>;
  </script>
  <script src="js/nav.js"></script>
  <script src="js/telefonos.js"></script>
  <script src="js/menu.js"></script>
  <script src="js/site-effects.js"></script>
</body>

</html>
