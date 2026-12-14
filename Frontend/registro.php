<?php require __DIR__ . '/../app/bootstrap.php'; ?>
<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Crear perfil de cliente — L’Outreblanc</title>
  <link rel="stylesheet" href="css/root.css">
  <link rel="stylesheet" href="css/header.css">
  <link rel="stylesheet" href="css/main.css">
  <link rel="stylesheet" href="css/footer.css">
  <link rel="stylesheet" href="css/responsive.css">
  <style>
    .registro {
      min-height: 100vh;
      padding: 130px 22px 70px;
      background: #0b1119;
      color: #eee
    }

    .registro-card {
      max-width: 620px;
      margin: auto;
      padding: clamp(24px, 5vw, 52px);
      background: #f6f4ef;
      color: #182638
    }

    .registro-card h1 {
      font: 400 clamp(38px, 7vw, 58px)/1 var(--serif);
      margin: 0 0 12px
    }

    .registro-card p {
      color: #687384;
      line-height: 1.7
    }

    .registro-form {
      display: grid;
      gap: 14px;
      margin-top: 26px
    }

    .registro-form label {
      display: grid;
      gap: 7px;
      color: #35465a;
      font-size: 12px
    }

    .registro-form input,
    .registro-form textarea {
      width: 100%;
      padding: 12px;
      border: 1px solid #ccd2d8;
      background: #fff;
      color: #182638;
      font: inherit
    }

    .registro-form textarea {
      min-height: 80px;
      resize: vertical
    }

    .registro-form button {
      padding: 14px;
      border: 0;
      background: #18334d;
      color: white;
      font: inherit;
      cursor: pointer
    }

    .registro-msg {
      min-height: 24px;
      color: #18334d
    }

    .registro-links {
      display: flex;
      gap: 20px;
      flex-wrap: wrap;
      margin-top: 22px;
      font-size: 12px
    }

    .registro-links a {
      color: #18334d
    }

    .hp {
      position: absolute;
      left: -10000px;
      width: 1px;
      height: 1px;
      overflow: hidden
    }
  </style>
</head>

<body>
  <div class="top-note">Cocina francesa · Buenos Aires</div>
  <header class="site-header">
    <a class="brand" href="index.php"><span class="brand-mark">LO</span><span>L’Outreblanc<small>cocina francesa</small></span></a>
    <button class="nav-toggle" type="button" aria-label="Abrir menú" aria-expanded="false" aria-controls="main-navigation"><span></span><span></span><span></span></button>
    <nav class="main-nav" id="main-navigation" aria-label="Navegación principal"><a href="index.php">Inicio</a><a href="menu.php">La carta</a><a class="active" href="registro.php">Crear perfil</a><a href="seguimiento.php">Seguir pedido</a><a href="nosotros.php">La casa</a><a href="contacto.php">Contacto</a><a href="gestion.php">Gestión</a></nav>
  </header>
  <main class="registro">
    <section class="registro-card">
      <p class="eyebrow">PERFIL DE CLIENTE</p>
      <h1>Una mesa a tu nombre.</h1>
      <p>Guardamos tus datos para que puedas hacer pedidos con más facilidad. Este perfil no inicia sesión en el panel del restaurante.</p>
      <form class="registro-form" id="registro-form">
        <label>Nombre *<input name="nombre" required maxlength="60" autocomplete="given-name"></label>
        <label>Apellido<input name="apellido" maxlength="60" autocomplete="family-name"></label>
        <label>Documento<input name="documento" maxlength="20" autocomplete="off" placeholder="DNI u otro documento"></label>
        <label>Teléfono *<div class="phone-fields" data-phone-group><select name="telefono_prefijo" data-phone-prefix aria-label="Prefijo telefónico"><?= opciones_prefijo_telefono() ?></select><input name="telefono" required type="tel" inputmode="numeric" pattern="[0-9]{10}" minlength="10" maxlength="10" data-phone-digits autocomplete="tel-national" placeholder="10 dígitos"></div></label>
        <label>Correo electrónico<input name="email" type="email" maxlength="120" autocomplete="email"></label>
        <label>Dirección<input name="direccion" maxlength="150" autocomplete="street-address"></label>
        <label>Referencia<input name="referencia" maxlength="200" placeholder="Piso, timbre o indicación"></label>
        <label class="hp" aria-hidden="true">Sitio web<input name="website" tabindex="-1" autocomplete="off"></label>
        <button type="submit">Guardar perfil</button>
        <p class="registro-msg" id="registro-msg" role="status" aria-live="polite"></p>
      </form>
      <div class="registro-links"><a href="menu.php">Ir a la carta →</a><a href="index.php">Volver al inicio</a></div>
    </section>
  </main>
  <script src="js/nav.js"></script>
  <script src="js/telefonos.js"></script>
  <script>
    document.getElementById('registro-form').addEventListener('submit', async event => {
      event.preventDefault();
      const form = event.currentTarget,
        button = form.querySelector('button'),
        msg = document.getElementById('registro-msg');
      button.disabled = true;
      msg.textContent = 'Guardando…';
      try {
        const response = await fetch('api.php?r=registro_cliente', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify(Object.fromEntries(new FormData(form)))
        });
        const data = await response.json();
        if (!response.ok || !data.ok) throw new Error(data.message || 'No se pudo guardar el perfil.');
        form.reset();
        msg.textContent = data.message;
      } catch (error) {
        msg.textContent = error.message;
      } finally {
        button.disabled = false;
      }
    });
  </script>
</body>

</html>
