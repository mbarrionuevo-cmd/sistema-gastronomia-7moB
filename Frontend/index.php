<?php
require __DIR__ . '/../app/bootstrap.php';
$estado = db_listo();
$destacados = [];
$resumen = ['n' => 0, 'prom' => 0];
$webPath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/.');
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$siteImage = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $webPath . '/assets/icon/logo.jpg';
if ($estado['ok']) {
  $destacados = db()->query("SELECT p.nombre, p.descripcion, p.precio, c.nombre AS categoria FROM platos p JOIN categorias c ON c.id_categoria = p.id_categoria WHERE p.activo = 1 AND p.destacado = 1 ORDER BY p.nombre LIMIT 6")->fetchAll();
  $resumen = db()->query('SELECT COUNT(*) AS n, COALESCE(AVG(calificacion),0) AS prom FROM resenas WHERE visible = 1')->fetch();
}
?>
<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="L’Outreblanc: cocina francesa de temporada en Buenos Aires.">
  <meta property="og:type" content="website">
  <meta property="og:title" content="L’Outreblanc — Cocina francesa">
  <meta property="og:description" content="Cocina francesa de temporada en Buenos Aires.">
  <meta property="og:image" content="<?= htmlspecialchars($siteImage, ENT_QUOTES, 'UTF-8') ?>">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:image" content="<?= htmlspecialchars($siteImage, ENT_QUOTES, 'UTF-8') ?>">
  <title>L’Outreblanc — Cocina francesa</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link
    href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;500;600&family=Manrope:wght@300;400;500;600&display=swap"
    rel="stylesheet">
  <link rel="stylesheet" href="css/root.css">
  <link rel="stylesheet" href="css/header.css">
  <link rel="stylesheet" href="css/main.css">
  <link rel="stylesheet" href="css/footer.css">
  <link rel="stylesheet" href="css/responsive.css">
  <link rel="stylesheet" href="css/site-effects.css">
  <link rel="stylesheet" href="css/live.css">
  <link rel="icon" href="assets/icon/logo.jpg" type="image/jpeg">
</head>

<body class="home-page">
  <header class="home-header">
    <details class="home-menu">
      <summary><i></i><i></i><span>Menú</span></summary>
      <nav aria-label="Menú principal"><a href="index.php">Inicio</a><a href="menu.php">La carta</a><a
          href="nosotros.php">La casa</a><a href="seguimiento.php">Seguir pedido</a><a href="registro.php">Crear perfil de cliente</a><a href="contacto.php">Contacto</a><a href="gestion.php">Gestión del
          restaurante</a></nav>
    </details>
    <a class="home-wordmark" href="index.php">L’OUTREBLANC<small>COCINA FRANCESA · BUENOS AIRES</small></a>
    <a class="home-map-link" href="registro.php">Crear perfil <span>↗</span></a>
  </header>
  <main>
    <section class="home-opening">
      <div class="hero-grain"></div>
      <svg class="hero-ribbon" viewBox="0 0 1920 1080" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        <defs>
          <linearGradient id="metal" x1="0" y1="0" x2="1" y2=".18">
            <stop offset="0" stop-color="#08090b" />
            <stop offset=".16" stop-color="#25272a" />
            <stop offset=".31" stop-color="#a5a6a6" />
            <stop offset=".39" stop-color="#343638" />
            <stop offset=".56" stop-color="#090a0c" />
            <stop offset=".72" stop-color="#777a7e" />
            <stop offset=".84" stop-color="#242629" />
            <stop offset="1" stop-color="#050608" />
          </linearGradient>
          <linearGradient id="edge" x1="0" y1="0" x2="0" y2="1">
            <stop stop-color="#e0e1e1" stop-opacity=".55" />
            <stop offset=".18" stop-color="#fff" stop-opacity=".05" />
            <stop offset=".8" stop-color="#000" stop-opacity=".8" />
            <stop offset="1" stop-color="#c7c9ca" stop-opacity=".22" />
          </linearGradient>
          <filter id="ribbon-shadow" x="-30%" y="-30%" width="160%" height="160%">
            <feGaussianBlur stdDeviation="18" />
          </filter>
        </defs>
        <path d="M-160 940C110 755 193 454 493 426c272-25 477 265 690 133 227-141 30-417 263-511 148-60 340-9 585 125"
          fill="none" stroke="#000" stroke-width="186" opacity=".85" filter="url(#ribbon-shadow)" />
        <path d="M-110 880C145 711 218 412 513 394c286-18 465 269 678 127 218-146 13-391 246-497 146-66 333-14 548 113"
          fill="none" stroke="url(#metal)" stroke-width="144" />
        <path d="M-110 808C145 639 218 340 513 322c286-18 465 269 678 127 218-146 13-391 246-497 146-66 333-14 548 113"
          fill="none" stroke="url(#edge)" stroke-width="2" opacity=".75" />
        <path d="M-110 952C145 783 218 484 513 466c286-18 465 269 678 127 218-146 13-391 246-497 146-66 333-14 548 113"
          fill="none" stroke="#000" stroke-width="3" opacity=".8" />
      </svg>
      <div class="opening-title"><span>El arte de</span>
        <h1>LA BUENA MESA</h1>
      </div>
      <p class="opening-subtitle">Cocina francesa · Producto de temporada · Buenos Aires</p>
      <a class="opening-down" href="#seleccion" aria-label="Bajar a la selección"><span>↓</span></a>
      <a class="opening-location" href="contacto.php"><span
          class="location-mini-map"><i></i><i></i><i></i><b>✳</b></span><span><small>ENCONTRANOS
            EN</small><strong>Frente al Obelisco</strong><small>VER UBICACIÓN ↗</small></span></a>
    </section>
    <section class="light-collection" id="seleccion">
      <div class="collection-topmark">L’O</div>
      <p class="eyebrow">UNA CARTA HECHA PARA DISFRUTAR</p>
      <h2>DE LOS SABORES<br>QUE NOS REÚNEN.</h2>
      <div class="collection-images">
        <figure class="collection-side side-left"><img
            src="https://images.unsplash.com/photo-1414235077428-338989a2e8c0?auto=format&fit=crop&w=1000&q=85"
            alt="Salón íntimo preparado para una cena">
          <figcaption>UNA CASA PARA QUEDARSE</figcaption>
        </figure>
        <figure class="collection-main"><img
            src="https://theworldonaplate.co.uk/img/dishes/french/boeuf_bourguignon.webp"
            alt="Bœuf bourguignon, clásico francés">
          <figcaption><span>01 — CLÁSICO DE LA CASA</span><strong>Bœuf bourguignon</strong></figcaption>
        </figure>
        <figure class="collection-side side-right"><img
            src="https://static.spotapps.co/website_images/ab_websites/190869_website_v1/about/slide_3.jpg"
            alt="Crème brûlée de vainilla">
          <figcaption>EL MOMENTO DULCE</figcaption>
        </figure>
      </div>
      <a class="editorial-link" href="menu.php">Descubrí la carta <span>↗</span></a>
    </section>
    <section class="editorial-story">
      <div class="story-small-image"><img
          src="https://images.unsplash.com/photo-1556911220-e15b29be8c8f?auto=format&fit=crop&w=900&q=85"
          alt="Una cocina cálida y luminosa"></div>
      <div class="story-copy">
        <p class="eyebrow">L’OUTREBLANC · PALERMO</p>
        <h2>COCINA FRANCESA<br>EN BUENOS AIRES.<br><span>PARA DISFRUTAR<br>CADA DETALLE.</span></h2>
        <p>Una mesa tranquila, buenos ingredientes y recetas que respetan el tiempo. Así entendemos una salida especial:
          simple, cuidada y hecha para compartir.</p><a class="editorial-link" href="nosotros.php">Conocé nuestra
          historia <span>↗</span></a>
      </div>
      <div class="story-main-image"><img
          src="https://static.wixstatic.com/media/df5853_2457bf6203cf4a94832f574dd698afb2~mv2.jpeg/v1/fill/w_2500,h_1666,al_c/df5853_2457bf6203cf4a94832f574dd698afb2~mv2.jpeg"
          alt="Coq au vin con hierbas, cebolla y vegetales"><span>EL PLACER ESTÁ EN LOS DETALLES</span></div>
    </section>
    <section class="section-wrap home-live" id="destacados">
      <p class="eyebrow">DIRECTO DE LA BASE DE DATOS</p>
      <h2>Platos destacados de hoy</h2>
      <?php if (!$estado['ok']): ?>
        <p class="live-error">No hay conexión con la base de datos (<?= e($estado['mensaje']) ?>). <a href="diagnostico.php">Ver diagnóstico</a> · <a href="instalar.php">Instalar</a></p>
      <?php else: ?>
        <div class="live-grid">
          <?php foreach ($destacados as $d): ?>
            <a class="live-card" href="menu.php"><small><?= e($d['categoria']) ?></small><strong><?= e($d['nombre']) ?></strong><span><?= e($d['descripcion']) ?></span><b><?= money($d['precio']) ?></b></a>
          <?php endforeach; ?>
        </div>
        <p class="live-note"><?= (int) $resumen['n'] ?> reseñas · promedio <?= number_format((float) $resumen['prom'], 1, ',', '') ?> ★ · <a href="menu.php">Pedir ahora →</a> · <a href="seguimiento.php">Seguir mi pedido</a></p>
      <?php endif; ?>
    </section>
    <section class="worlds-section">
      <p class="eyebrow">UNA EXPERIENCIA · MUCHAS FORMAS DE COMPARTIR</p>
      <h2>TRES MOMENTOS<br><em>EN LA MISMA MESA.</em></h2>
      <div class="moments-gallery">
        <a class="moment-card" href="menu.php"><img
            src="https://theworldonaplate.co.uk/img/dishes/french/boeuf_bourguignon.webp"
            alt="Bœuf bourguignon"><span>01 / LA CARTA</span><strong>Los clásicos</strong></a>
        <a class="moment-card" href="nosotros.php"><img
            src="https://images.unsplash.com/photo-1414235077428-338989a2e8c0?auto=format&fit=crop&w=1200&q=85"
            alt="Mesa de restaurante elegante"><span>02 / LA CASA</span><strong>El encuentro</strong></a>
        <a class="moment-card" href="menu.php"><img
            src="https://static.spotapps.co/website_images/ab_websites/190869_website_v1/about/slide_3.jpg"
            alt="Postre francés con caramelo"><span>03 / EL FINAL</span><strong>Algo dulce</strong></a>
      </div>
      <div class="gallery-note"><span>DESLIZÁ PARA RECORRER</span><i></i><span>01 — 03</span></div>
    </section>
    <section class="blue-ending">
      <div class="ending-tile"></div>
      <p class="eyebrow">L’OUTREBLANC · BUENOS AIRES</p>
      <h2>Tu próxima<br><em>mesa está acá.</em></h2><a class="ending-button" href="contacto.php">Reservar o
        encontrarnos <span>↗</span></a><span class="ending-coordinate">FRENTE AL OBELISCO · ARGENTINA</span>
    </section>
  </main>
  <footer class="home-footer"><a class="home-wordmark" href="index.php">L’OUTREBLANC<small>COCINA FRANCESA · BUENOS
        AIRES</small></a>
    <div><a href="menu.php">La carta</a><a href="nosotros.php">La casa</a><a href="contacto.php">Contacto</a><a
        href="gestion.php">Gestión</a></div><span>© L’OUTREBLANC 2026</span>
  </footer>
  <script src="js/site-effects.js"></script>
</body>

</html>
