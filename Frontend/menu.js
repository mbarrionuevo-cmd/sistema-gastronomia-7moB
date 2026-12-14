(() => {
  const $ = id => document.getElementById(id);
  if (!document.getElementById('carta')) return;
  const API = 'api.php?r=';
  const fmt = n => '$ ' + Math.round(Number(n || 0)).toLocaleString('es-AR');
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const EMOJI = [['entrada','🥖'],['ensalada','🥗'],['principal','🍲'],['pasta','🥧'],['tarta','🥧'],['postre','🍮'],['bebida','🍷']];
  const emoji = name => (EMOJI.find(([k]) => name.toLowerCase().includes(k)) || [0,'🍽️'])[1];
  let cats = [], all = [], tab = 'all';
  let cart = {};
  try { cart = JSON.parse(localStorage.getItem('lo-cart') || '{}') || {}; } catch { cart = {}; }
  const save = () => { try { localStorage.setItem('lo-cart', JSON.stringify(cart)); } catch {} };
  const lines = () => Object.values(cart);
  const subtotal = () => lines().reduce((s, l) => s + l.precio * l.cantidad, 0);
  const count = () => lines().reduce((s, l) => s + l.cantidad, 0);
  const isEnvio = () => (document.querySelector('[name=tipo_entrega]:checked') || {}).value !== 'Retiro';
  function filtered() {
    const q = $('q').value.trim().toLocaleLowerCase('es');
    const cel = $('f-celiaco').checked, veg = $('f-veg').checked;
    let rows = all.filter(p =>
      (tab === 'all' || String(p.id_categoria) === tab) &&
      (!cel || Number(p.apto_celiaco)) && (!veg || Number(p.vegetariano)) &&
      (!q || `${p.nombre} ${p.descripcion || ''} ${p.categoria}`.toLocaleLowerCase('es').includes(q)));
    const o = $('orden').value;
    if (o === 'asc') rows.sort((a, b) => a.precio - b.precio);
    else if (o === 'desc') rows.sort((a, b) => b.precio - a.precio);
    else if (o === 'az') rows.sort((a, b) => a.nombre.localeCompare(b.nombre, 'es'));
    return rows;
  }
  function render() {
    const rows = filtered();
    $('count').textContent = rows.length ? `${rows.length} ${rows.length === 1 ? 'plato' : 'platos'}` : '';
    if (!rows.length) { $('carta').innerHTML = '<p class="empty">No hay platos que coincidan con tu búsqueda.</p>'; return; }
    const groups = [];
    if (tab === 'all' && $('orden').value === 'def') {
      cats.forEach(c => { const r = rows.filter(p => p.id_categoria === c.id); if (r.length) groups.push([c.nombre, r]); });
    } else groups.push([null, rows]);
    $('carta').innerHTML = groups.map(([title, items]) =>
      (title ? `<h2 class="cat-title">${esc(title)} <small>${items.length}</small></h2>` : '') +
      `<div class="cards">${items.map(card).join('')}</div>`).join('');
  }
  function card(p) {
    const q = cart[p.id]?.cantidad || 0;
    const tags = [Number(p.apto_celiaco) ? '<span class="tag">SIN TACC</span>' : '', Number(p.vegetariano) ? '<span class="tag">VEGETARIANO</span>' : '', `<span class="tag t">${p.tiempo_preparacion} min</span>`].join('');
    return `<article class="card" data-id="${p.id}"><div class="pic">${p.imagen_url ? `<img src="${esc(p.imagen_url)}" alt="" loading="lazy">` : emoji(p.categoria)}${Number(p.destacado) ? '<span class="badge">DESTACADO</span>' : ''}</div>
      <div class="info"><h3>${esc(p.nombre)}</h3><p>${esc(p.descripcion || 'Preparado en nuestra cocina.')}</p><div class="tags">${tags}</div></div>
      <div class="buy"><span class="price">${fmt(p.precio)}</span>${q ? `<span class="step"><button data-dec="${p.id}" aria-label="Quitar uno">−</button><span>${q}</span><button data-inc="${p.id}" aria-label="Agregar uno">+</button></span>` : `<button class="add" data-add="${p.id}">AGREGAR</button>`}</div></article>`;
  }
  function renderTabs() {
    const n = id => all.filter(p => String(p.id_categoria) === id).length;
    $('tabs').innerHTML = `<button class="tab ${tab === 'all' ? 'on' : ''}" data-tab="all">Todo<small>${all.length}</small></button>` +
      cats.map(c => `<button class="tab ${tab === String(c.id) ? 'on' : ''}" data-tab="${c.id}">${esc(c.nombre)}<small>${n(String(c.id))}</small></button>`).join('');
  }
  function change(id, d) {
    const p = all.find(x => x.id === id); if (!p) return;
    const cur = cart[id]?.cantidad || 0, n = Math.max(0, Math.min(99, cur + d));
    if (n === 0) delete cart[id]; else cart[id] = { id, nombre: p.nombre, precio: Number(p.precio), cantidad: n };
    save(); render(); paint();
    $('cart-fab').classList.remove('pulse'); void $('cart-fab').offsetWidth; $('cart-fab').classList.add('pulse');
  }
  function paint() {
    const c = count(), env = isEnvio() ? Number(window.COSTO_ENVIO || 0) : 0, sub = subtotal();
    $('fab-count').textContent = c; $('fab-total').textContent = fmt(sub + (c ? env : 0)); $('cart-count-top').textContent = c;
    $('cart-fab').hidden = c === 0 && !$('cart').classList.contains('open');
    $('cart-body').innerHTML = lines().length ? lines().map(l => `<div class="line"><b>${esc(l.nombre)}</b><b>${fmt(l.precio * l.cantidad)}</b><small>${fmt(l.precio)} c/u</small><button class="rm" data-rm="${l.id}">Quitar</button><span class="step"><button data-dec="${l.id}">−</button><span>${l.cantidad}</span><button data-inc="${l.id}">+</button></span></div>`).join('') : '<p class="empty">Todavía no agregaste platos. Elegí algo de la carta.</p>';
    $('t-sub').textContent = fmt(sub); $('t-envio').textContent = fmt(env); $('t-envio-row').hidden = !isEnvio(); $('t-total').textContent = fmt(sub + (c ? env : 0));
    $('envio-fields').hidden = !isEnvio();
  }
  const open = () => { $('cart').classList.add('open'); $('cart').setAttribute('aria-hidden', 'false'); $('overlay').hidden = false; paint(); };
  const close = () => { $('cart').classList.remove('open'); $('cart').setAttribute('aria-hidden', 'true'); $('overlay').hidden = true; paint(); };
  document.addEventListener('click', e => {
    const t = e.target.closest('[data-add],[data-inc],[data-dec],[data-rm],[data-tab]'); if (!t) return;
    if (t.dataset.add) change(Number(t.dataset.add), 1);
    else if (t.dataset.inc) change(Number(t.dataset.inc), 1);
    else if (t.dataset.dec) change(Number(t.dataset.dec), -1);
    else if (t.dataset.rm) { delete cart[t.dataset.rm]; save(); render(); paint(); }
    else if (t.dataset.tab) { tab = t.dataset.tab; renderTabs(); render(); }
  });
  $('cart-fab').onclick = open; $('cart-close').onclick = close; $('overlay').onclick = close;
  $('open-cart-top').addEventListener('click', e => { e.preventDefault(); open(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
  document.querySelectorAll('[name=tipo_entrega]').forEach(r => r.addEventListener('change', paint));
  ['q', 'f-celiaco', 'f-veg', 'orden'].forEach(id => $(id).addEventListener('input', render));
  $('order-form').addEventListener('submit', async e => {
    e.preventDefault();
    const f = e.currentTarget, v = Object.fromEntries(new FormData(f).entries()), msg = $('form-msg');
    msg.textContent = '';
    if (!lines().length) { msg.textContent = 'Agregá al menos un plato.'; return; }
    if (!v.nombre.trim()) { msg.textContent = 'Escribí tu nombre.'; return; }
    if (!window.TelefonoUI.valid(v.telefono_prefijo, v.telefono)) { msg.textContent = 'Revisá el prefijo y la cantidad de dígitos del teléfono.'; return; }
    if (v.tipo_entrega === 'Envio' && !v.direccion.trim()) { msg.textContent = 'Escribí la dirección de entrega.'; return; }
    if (!v.id_metodo_pago) { msg.textContent = 'Elegí un método de pago.'; return; }
    $('send').disabled = true; $('send').textContent = 'Enviando…';
    try {
      const r = await fetch(API + 'pedido_web', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ ...v, id_metodo_pago: Number(v.id_metodo_pago), items: lines().map(l => ({ id_plato: l.id, cantidad: l.cantidad })) }) });
      const j = await r.json().catch(() => ({ ok: false, message: 'Respuesta inválida del servidor.' }));
      if (!r.ok || !j.ok) throw new Error(j.message || 'No se pudo enviar el pedido.');
      const tel = encodeURIComponent(v.telefono_prefijo + v.telefono);
      cart = {}; save(); render();
      f.hidden = true; $('cart-body').innerHTML = '';
      $('cart-done').hidden = false;
      $('cart-done').innerHTML = `<h3>¡Pedido recibido!</h3><p>Tu número de pedido es</p><div class="num">#${j.id}</div><p>Total: <b>${fmt(j.total)}</b></p><p>Guardalo para seguir el estado en tiempo real.</p><a class="btn" href="seguimiento.php?id=${j.id}&tel=${tel}">Seguir mi pedido →</a>`;
      $('cart-fab').hidden = true;
    } catch (err) { msg.textContent = err.message; }
    finally { $('send').disabled = false; $('send').textContent = 'Confirmar pedido →'; }
  });
  async function load() {
    try {
      const [c, m, rv] = await Promise.all([fetch(API + 'carta'), fetch(API + 'metodos_pago_publicos'), fetch(API + 'resenas_publicas')]);
      const cj = await c.json(); if (!c.ok || !cj.ok) throw new Error(cj.message || 'No se pudo leer la carta.');
      cats = cj.categorias.map(x => ({ id: x.id, nombre: x.nombre }));
      all = cj.categorias.flatMap(x => x.platos.map(p => ({ ...p, categoria: x.nombre })));
      Object.keys(cart).forEach(id => { const p = all.find(x => String(x.id) === id); if (!p) delete cart[id]; else cart[id].precio = Number(p.precio); });
      save(); renderTabs(); render(); paint();
      const mj = await m.json(); $('pago').innerHTML = '<option value="">Seleccionar…</option>' + (mj.data || []).map(x => `<option value="${x.id}">${esc(x.nombre)}</option>`).join('');
      const rj = await rv.json();
      $('reviews-summary').textContent = rj.cantidad ? `${rj.promedio} ★ de promedio · ${rj.cantidad} opiniones` : 'Todavía no hay opiniones.';
      $('reviews').innerHTML = (rj.data || []).map(r => `<div class="rev"><div class="st">${'★'.repeat(r.calificacion)}${'☆'.repeat(5 - r.calificacion)}</div><p>${esc(r.comentario || '')}</p><small>${esc(r.nombre)} · ${new Date(String(r.fecha_hora).replace(' ', 'T')).toLocaleDateString('es-AR')}</small></div>`).join('');
    } catch (err) {
      $('count').textContent = ''; $('carta').innerHTML = `<div class="carta-error">${esc(err.message)}<br><a href="diagnostico.php">Abrir diagnóstico</a></div>`;
    }
  }
  if ($('carta')) load();
})();
