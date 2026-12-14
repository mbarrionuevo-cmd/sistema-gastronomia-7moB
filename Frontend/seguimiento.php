<?php require __DIR__ . '/../app/bootstrap.php'; ?>
<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Seguir mi pedido — L'Outreblanc</title>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=Manrope:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/root.css">
  <link rel="stylesheet" href="css/header.css">
  <link rel="stylesheet" href="css/main.css">
  <link rel="stylesheet" href="css/footer.css">
  <link rel="stylesheet" href="css/responsive.css">
  <link rel="stylesheet" href="css/menu.css">
  <style>
    .track {
      width: min(720px, 92%);
      margin: 0 auto;
      padding-bottom: 80px
    }

    .track form.find {
      display: grid;
      grid-template-columns: 1fr 1fr auto;
      gap: 10px;
      margin: 10px 0 24px
    }

    .track input,
    .track select,
    .track textarea {
      padding: 12px;
      background: #0d1621;
      border: 1px solid #33455b;
      color: #fff;
      font: 14px var(--sans)
    }

    .track button {
      padding: 12px 20px;
      background: #b8a079;
      border: 0;
      color: #0a0d12;
      font: 700 12px var(--sans);
      cursor: pointer
    }

    .steps {
      display: grid;
      grid-template-columns: repeat(5, 1fr);
      gap: 6px;
      margin: 22px 0
    }

    .st {
      padding: 14px 6px;
      text-align: center;
      border: 1px solid #243449;
      color: #7f90a5;
      font-size: 11px
    }

    .st.done {
      border-color: #4f8a69;
      color: #9fe0bb
    }

    .st.now {
      background: #b8a079;
      border-color: #b8a079;
      color: #0a0d12;
      font-weight: 700
    }

    .st i {
      display: block;
      font-style: normal;
      font-size: 22px
    }

    .box {
      padding: 18px;
      border: 1px solid #243449;
      background: #0d1621;
      margin-bottom: 14px
    }

    .box h3 {
      margin: 0 0 8px;
      font: 500 24px var(--serif)
    }

    .row {
      display: flex;
      justify-content: space-between;
      padding: 6px 0;
      border-bottom: 1px dashed #243449;
      font-size: 13px
    }

    .msg {
      color: #e79b92;
      min-height: 18px
    }

    .ok {
      color: #9fe0bb
    }

    .stars {
      display: flex;
      gap: 6px;
      font-size: 30px;
      cursor: pointer;
      color: #e6c97a;
      margin: 6px 0
    }

    .stars span {
      opacity: .35
    }

    .stars span.on {
      opacity: 1
    }

    @media(max-width:560px) {
      .track form.find {
        grid-template-columns: 1fr
      }

      .steps {
        grid-template-columns: repeat(5, minmax(0, 1fr));
        font-size: 9px
      }
    }
  </style>
</head>

<body>
  <header class="site-header"><a class="brand" href="index.php"><span class="brand-mark">LO</span><span>L'Outreblanc<small>cocina francesa</small></span></a>
    <button class="nav-toggle" type="button" aria-label="Abrir menú" aria-expanded="false" aria-controls="main-navigation"><span></span><span></span><span></span></button>
    <nav class="main-nav" id="main-navigation" aria-label="Navegación principal"><a href="index.php">Inicio</a><a href="menu.php">La carta</a><a href="registro.php">Crear perfil</a><a class="active" href="seguimiento.php">Seguir pedido</a><a href="nosotros.php">La casa</a><a href="contacto.php">Contacto</a><a href="gestion.php">Gestión</a></nav>
    <a class="header-order" href="menu.php">Pedir <span>↗</span></a>
  </header>
  <main class="carta">
    <section class="page-hero">
      <p class="eyebrow">SEGUIMIENTO</p>
      <h1>¿Dónde está <em>mi pedido?</em></h1>
      <p>Ingresá tu número de pedido y el teléfono que usaste. Se actualiza solo.</p>
    </section>
    <section class="track">
      <form class="find" id="find"><input id="pid" type="number" min="1" placeholder="N.º de pedido" required><div class="phone-fields" data-phone-group><select id="phone-prefix" data-phone-prefix aria-label="Prefijo telefónico"><?= opciones_prefijo_telefono() ?></select><input id="ptel" type="tel" inputmode="numeric" pattern="[0-9]{10}" minlength="10" maxlength="10" data-phone-digits placeholder="Teléfono" required></div><button>Buscar</button></form>
      <p class="msg" id="msg" role="alert"></p>
      <div id="result" hidden>
        <div class="steps" id="steps"></div>
        <div class="box">
          <h3 id="r-title"></h3>
          <div id="r-items"></div>
          <div class="row"><span>Envío</span><b id="r-envio"></b></div>
          <div class="row"><b>Total</b><b id="r-total"></b></div>
          <p id="r-dir" style="color:#8ea0b6;font-size:12px"></p>
        </div>
        <div class="box" id="review" hidden>
          <h3>¿Qué te pareció?</h3>
          <div class="stars" id="stars"></div><textarea id="comment" rows="3" maxlength="500" placeholder="Contanos tu experiencia…" style="width:100%"></textarea>
          <p class="msg" id="rmsg"></p><button id="send-review" type="button">Enviar reseña</button>
        </div>
      </div>
    </section>
  </main>
  <script src="js/nav.js"></script>
  <script src="js/telefonos.js"></script>
  <script>
    (() => {
      const $ = id => document.getElementById(id),
        qs = new URLSearchParams(location.search);
      const fmt = n => '$ ' + Math.round(Number(n || 0)).toLocaleString('es-AR');
      const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
      } [c]));
      const ICON = {
        'Recibido': '📝',
        'En preparación': '👨‍🍳',
        'Listo': '✅',
        'En camino': '🛵',
        'Entregado': '🏠'
      };
      let timer = null,
        stars = 0,
        current = null;
      $('pid').value = qs.get('id') || '';
      const phone = window.TelefonoUI.split(qs.get('tel') || '');
      $('phone-prefix').value = phone.prefix;
      $('ptel').value = phone.local;
      window.TelefonoUI.setup(document.querySelector('[data-phone-group]'));
      async function fetchOrder(silent) {
        const id = $('pid').value,
          tel = $('phone-prefix').value + $('ptel').value;
        try {
          const r = await fetch(`api.php?r=seguimiento&id=${encodeURIComponent(id)}&tel=${encodeURIComponent(tel)}`);
          const j = await r.json();
          if (!r.ok || !j.ok) throw new Error(j.message);
          $('msg').textContent = '';
          show(j);
        } catch (e) {
          if (!silent) {
            $('msg').textContent = e.message;
            $('result').hidden = true;
          }
          clearInterval(timer);
        }
      }

      function show(j) {
        const p = j.pedido;
        current = p;
        $('result').hidden = false;
        const cancel = p.estado === 'Cancelado';
        $('steps').innerHTML = j.estados.map(s => `<div class="st ${cancel ? '' : s.orden < p.orden ? 'done' : s.orden === p.orden ? 'now' : ''}"><i>${ICON[s.nombre] || '•'}</i>${esc(s.nombre)}</div>`).join('');
        $('r-title').textContent = cancel ? `Pedido #${p.id} — CANCELADO` : `Pedido #${p.id} — ${p.estado}`;
        $('r-items').innerHTML = j.items.map(i => `<div class="row"><span>${i.cantidad}× ${esc(i.nombre)}</span><b>${fmt(i.subtotal)}</b></div>`).join('');
        $('r-envio').textContent = fmt(p.costo_envio);
        $('r-total').textContent = fmt(p.total);
        $('r-dir').textContent = p.tipo_entrega === 'Retiro' ? 'Retiro en el local.' : 'Entrega en: ' + p.direccion_entrega;
        $('review').hidden = !(p.estado === 'Entregado' && Number(p.tiene_resena) === 0);
      }

      function start() {
        clearInterval(timer);
        fetchOrder(false);
        timer = setInterval(() => fetchOrder(true), 2000);
      }
      $('find').addEventListener('submit', e => {
        e.preventDefault();
        if (!window.TelefonoUI.valid($('phone-prefix').value, $('ptel').value)) { $('msg').textContent = 'Revisá el prefijo y la cantidad de dígitos del teléfono.'; return; }
        start();
      });
      $('stars').innerHTML = [1, 2, 3, 4, 5].map(n => `<span data-n="${n}">★</span>`).join('');
      $('stars').addEventListener('click', e => {
        const s = e.target.closest('[data-n]');
        if (!s) return;
        stars = Number(s.dataset.n);
        [...$('stars').children].forEach((x, i) => x.classList.toggle('on', i < stars));
      });
      $('send-review').addEventListener('click', async () => {
        if (!stars) {
          $('rmsg').textContent = 'Elegí una cantidad de estrellas.';
          return;
        }
        const r = await fetch('api.php?r=resena_publica', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({
            id_pedido: Number($('pid').value),
            telefono: $('phone-prefix').value + $('ptel').value,
            calificacion: stars,
            comentario: $('comment').value
          })
        });
        const j = await r.json().catch(() => ({}));
        $('rmsg').className = 'msg ' + (r.ok ? 'ok' : '');
        $('rmsg').textContent = j.message || (r.ok ? '¡Gracias!' : 'No se pudo enviar.');
        if (r.ok) setTimeout(() => fetchOrder(true), 400);
      });
      if ($('pid').value && $('ptel').value) start();
    })();
  </script>
</body>

</html>
