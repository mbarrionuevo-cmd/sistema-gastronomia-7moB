/* Panel de gestión L'Outreblanc — todo se lee y escribe en MySQL a través de api.php */
(() => {
  'use strict';
  const $ = id => document.getElementById(id);
  const API = 'api.php?r=';
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const money = n => '$ ' + Math.round(Number(n || 0)).toLocaleString('es-AR');
  const toDate = v => v ? new Date(String(v).replace(' ', 'T')) : null;
  const fdate = v => v ? toDate(v).toLocaleDateString('es-AR') : '—';
  const ftime = v => v ? toDate(v).toLocaleTimeString('es-AR', { hour: '2-digit', minute: '2-digit' }) : '—';
  const fdt = v => v ? `${fdate(v)} ${ftime(v)}` : '—';
  const today = () => { const d = new Date(); return new Date(d - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10); };
  const mins = v => Math.max(0, Math.round((Date.now() - toDate(v).getTime()) / 60000));
  const num = v => String(Number(v)).replace('.', ',');

  let me = null, csrf = '', view = '', toastTimer = null, pollTimer = null, lastVersion = null, busy = false;
  const OPT = {};
  const roles = () => me?.roles || [];
  const owner = () => roles().includes('Dueño');
  const has = list => owner() || list.some(r => roles().includes(r));
  const CAJA = ['Administrador', 'Cajero'], GEST = ['Administrador'], STAFF = ['Administrador', 'Cajero', 'Cocina'];
  const isStaff = () => has(STAFF);
  const soloCadete = () => roles().includes('Cadete') && !isStaff();

  /* ---------------------------- comunicación ---------------------------- */
  async function api(name, { method = 'GET', body, query } = {}) {
    const qs = query ? '&' + new URLSearchParams(Object.entries(query).filter(([, v]) => v !== undefined && v !== null)).toString() : '';
    const res = await fetch(API + name + qs, {
      method, credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', ...(method !== 'GET' ? { 'X-CSRF-Token': csrf } : {}) },
      body: body !== undefined ? JSON.stringify(body) : undefined,
    });
    const json = await res.json().catch(() => ({ ok: false, message: 'El servidor devolvió una respuesta inválida (¿PHP o MySQL caídos?).' }));
    if (!res.ok || !json.ok) { const e = new Error(json.message || 'No se pudo completar la acción.'); e.status = res.status; throw e; }
    return json;
  }
  const get = async (name, query) => (await api(name, { query })).data;
  async function opts(...tipos) {
    await Promise.all(tipos.map(async t => { try { OPT[t] = await get('opciones', { tipo: t }); } catch { OPT[t] = []; } }));
  }
  function notify(msg, error = false) {
    const t = $('toast'); t.textContent = msg; t.classList.toggle('error', error); t.classList.add('show');
    clearTimeout(toastTimer); toastTimer = setTimeout(() => t.classList.remove('show'), 3200);
  }
  function setConn(ok) {
    const s = $('connection-status'); s.classList.toggle('offline', !ok);
    s.innerHTML = ok ? '<i></i> MySQL conectado' : '<i></i> Sin conexión';
  }
  const tag = (txt, kind) => `<span class="status-tag ${kind}">${esc(txt || '—')}</span>`;
  const act = v => Number(v) ? tag('Activo', 'active') : tag('Inactivo', 'cancelled');
  const ESTADO_CLS = { 'Recibido': 'paused', 'En preparación': 'paused', 'Listo': 'paused', 'En camino': 'paused', 'Entregado': 'active', 'Cancelado': 'cancelled' };
  const estadoTag = n => tag(n, ESTADO_CLS[n] || 'paused');

  /* ------------------------------- diálogo ------------------------------- */
  const dlg = $('record-dialog');
  let dlgSubmit = null;
  function openDialog({ kicker, title, html, submit, saveLabel = 'Guardar' }) {
    $('dialog-kicker').textContent = kicker; $('dialog-title').textContent = title;
    $('dialog-fields').innerHTML = html; $('dialog-error').textContent = ''; $('save-record').textContent = saveLabel;
    dlgSubmit = submit; dlg.showModal();
  }
  const closeDialog = () => { if (dlg.open) dlg.close(); };
  $('close-dialog').onclick = closeDialog; $('cancel-dialog').onclick = closeDialog;
  dlg.addEventListener('click', e => { if (e.target === dlg) closeDialog(); });
  $('record-form').addEventListener('submit', async e => {
    e.preventDefault(); if (!dlgSubmit) return;
    const btn = $('save-record'); btn.disabled = true;
    try { await dlgSubmit(e.currentTarget); closeDialog(); }
    catch (err) { $('dialog-error').textContent = err.message; }
    finally { btn.disabled = false; }
  });
  $('record-form').addEventListener('change', e => {
    const input = e.target.closest('[data-image-upload]'), file = input?.files?.[0];
    if (!file) return;
    const preview = input.closest('.image-upload')?.querySelector('[data-image-preview]');
    if (preview) { preview.src = URL.createObjectURL(file); preview.hidden = false; }
  });

  /* ------------------------------- formularios ------------------------------- */
  // campo = [clave, etiqueta, tipo, obligatorio, extra, valorPorDefecto]
  function fieldHTML([key, label, type, req, extra, def], row) {
    const raw = row ? row[key] : def;
    const v = type === 'date' && raw ? String(raw).slice(0, 10) : raw;
    const r = req ? ' required' : '';
    const full = ['textarea', 'image'].includes(type) ? ' full' : '';
    let ctl = '';
    if (type === 'bool') ctl = `<select name="${key}"><option value="1" ${Number(v ?? 1) ? 'selected' : ''}>Sí</option><option value="0" ${!Number(v ?? 1) ? 'selected' : ''}>No</option></select>`;
    else if (type === 'select') ctl = `<select name="${key}"${r}>${extra.map(o => { const [val, lab] = Array.isArray(o) ? o : [o, o]; return `<option value="${esc(val)}" ${String(v ?? extra[0]) === String(val) ? 'selected' : ''}>${esc(lab)}</option>`; }).join('')}</select>`;
    else if (type === 'opt') ctl = `<select name="${key}"${r}><option value="">${req ? 'Seleccionar…' : '— ninguno —'}</option>${(OPT[extra] || []).map(o => `<option value="${o.id}" ${String(v) === String(o.id) ? 'selected' : ''}>${esc(o.nombre)}</option>`).join('')}</select>`;
    else if (type === 'textarea') ctl = `<textarea name="${key}" rows="3"${r}>${esc(v ?? '')}</textarea>`;
    else if (type === 'tel') {
      const phone = window.TelefonoUI.split(v);
      const lengths = window.TelefonoUI.rule(phone.prefix).lengths;
      ctl = `<div class="phone-fields" data-phone-group><select name="${key}_prefijo" data-phone-prefix required>${window.TelefonoUI.optionsHTML(phone.prefix)}</select><input name="${key}" type="tel" inputmode="numeric" autocomplete="tel-national" value="${esc(phone.local)}" pattern="${window.TelefonoUI.pattern(phone.prefix)}" minlength="${Math.min(...lengths)}" maxlength="${Math.max(...lengths)}" data-phone-digits${r}></div>`;
    }
    else if (type === 'image') ctl = `<div class="image-upload"><img data-image-preview src="${esc(v ?? '')}" alt="Vista previa del plato" ${v ? '' : 'hidden'}><input type="hidden" name="${key}" value="${esc(v ?? '')}"><input type="file" name="imagen_archivo" accept="image/jpeg,image/png,image/webp" data-image-upload><small>JPG, PNG o WEBP · hasta 2 MB</small></div>`;
    else ctl = `<input name="${key}" type="${type}" value="${esc(v ?? '')}"${r}${type === 'number' ? ` min="${['cantidad', 'calificacion'].includes(key) ? 1 : 0}"${key === 'calificacion' ? ' max="5" step="1"' : ' step="any"'}` : ''}${type === 'password' ? ' autocomplete="new-password"' : ''}>`;
    return `<label class="field${full}">${esc(label)}${req ? ' *' : ''}${ctl}</label>`;
  }
  function readForm(form, fields) {
    const out = {};
    for (const [key, , type] of fields) {
      const el = form.elements[key]; if (!el) continue;
      let v = el.value;
      if (type === 'bool') v = v === '1' ? 1 : 0;
      else if (type === 'number') v = v === '' ? '' : Number(v);
      else if (type === 'opt') v = v === '' ? null : Number(v);
      else if (type === 'select' && /^\d+$/.test(v) && key.startsWith('id_')) v = Number(v);
      out[key] = v;
      if (type === 'tel') out[`${key}_prefijo`] = form.elements[`${key}_prefijo`]?.value || '+54';
    }
    return out;
  }

  /* ------------------------------- tablas genéricas ------------------------------- */
  const cell = (main, sub) => `<strong>${esc(main)}</strong>${sub ? `<small class="secondary-line">${esc(sub)}</small>` : ''}`;
  const ENT = {
    clientes: {
      t: 'Clientes', s: 'cliente', sub: 'Registro de clientes: contacto y dirección de entrega.', read: CAJA, write: CAJA, del: GEST, api: 'clientes',
      cols: [['CLIENTE', r => cell(`${r.nombre} ${r.apellido}`, r.email || 'Sin correo')], ['DOCUMENTO', r => esc(r.documento || '—')], ['TELÉFONO', r => esc(r.telefono)], ['DIRECCIÓN', r => cell(r.direccion || '—', r.referencia)], ['ESTADO', r => act(r.activo)]],
      fields: [['nombre', 'Nombre', 'text', 1], ['apellido', 'Apellido', 'text'], ['telefono', 'Teléfono', 'tel', 1], ['documento', 'Documento (se guarda cifrado)', 'text'], ['email', 'Correo electrónico', 'email'], ['direccion', 'Dirección', 'text'], ['localidad', 'Localidad', 'text'], ['referencia', 'Referencia', 'text'], ['activo', 'Activo', 'bool']]
    },
    platos: {
      t: 'Platos de la carta', s: 'plato', sub: 'Alta, baja y modificación del menú. Lo que cargues acá aparece en la carta pública.', read: STAFF, write: ['Administrador', 'Cocina'], del: GEST, api: 'platos', load: ['categorias'],
      cols: [['PLATO', r => cell(r.nombre, r.descripcion)], ['CATEGORÍA', r => `<span class="category-tag">${esc(r.categoria)}</span>`], ['PRECIO', r => `<strong>${money(r.precio)}</strong>`], ['DISPONIBLE', r => act(r.activo)], ['ETIQUETAS', r => [Number(r.apto_celiaco) ? 'Sin TACC' : '', Number(r.vegetariano) ? 'Vegetariano' : '', Number(r.destacado) ? '★ Destacado' : ''].filter(Boolean).join(' · ') || '—']],
      fields: [['nombre', 'Nombre', 'text', 1], ['id_categoria', 'Categoría', 'opt', 1, 'categorias'], ['descripcion', 'Descripción', 'textarea'], ['precio', 'Precio ($)', 'number', 1], ['tiempo_preparacion', 'Minutos de preparación', 'number', 0, null, 20], ['activo', 'Disponible', 'bool'], ['apto_celiaco', 'Apto celíacos', 'bool', 0, null, 0], ['vegetariano', 'Vegetariano', 'bool', 0, null, 0], ['destacado', 'Destacado en inicio', 'bool', 0, null, 0], ['imagen_url', 'Foto del plato', 'image']]
    },
    categorias: {
      t: 'Categorías', s: 'categoría', sub: 'Agrupan los platos de la carta.', read: STAFF, write: GEST, del: GEST, api: 'categorias',
      cols: [['CATEGORÍA', r => cell(r.nombre, r.descripcion)], ['ORDEN', r => r.orden], ['PLATOS', r => r.platos], ['ESTADO', r => act(r.activo)]],
      fields: [['nombre', 'Nombre', 'text', 1], ['descripcion', 'Descripción', 'text'], ['orden', 'Orden en la carta', 'number', 0, null, 0], ['activo', 'Activa', 'bool']]
    },
    cadetes: {
      t: 'Cadetes', s: 'cadete', sub: 'Equipo de reparto. Vinculá la cuenta del sistema para que el cadete vea su hoja de ruta.', read: STAFF, write: GEST, del: GEST, api: 'cadetes', load: ['cadete_usuarios'],
      cols: [['CADETE', r => cell(`${r.nombre} ${r.apellido}`, 'Ingreso: ' + fdate(r.fecha_ingreso))], ['TELÉFONO', r => esc(r.telefono)], ['VEHÍCULO', r => esc(r.vehiculo)], ['PATENTE', r => esc(r.patente || '—')], ['CUENTA', r => esc(r.usuario || 'Sin cuenta')], ['ESTADO', r => act(r.activo)]],
      fields: [['nombre', 'Nombre', 'text', 1], ['apellido', 'Apellido', 'text', 1], ['telefono', 'Teléfono', 'tel', 1], ['vehiculo', 'Vehículo', 'select', 1, ['Moto', 'Bicicleta', 'Auto', 'A pie', 'Otro']], ['patente', 'Patente', 'text'], ['fecha_ingreso', 'Fecha de ingreso', 'date'], ['id_usuario', 'Cuenta del sistema', 'opt', 0, 'cadete_usuarios'], ['activo', 'Activo', 'bool']]
    },
    metodos_pago: {
      t: 'Métodos de pago', s: 'método de pago', sub: 'Medios habilitados para cobrar pedidos.', read: CAJA, write: GEST, del: GEST, api: 'metodos_pago',
      cols: [['MÉTODO', r => `<strong>${esc(r.nombre)}</strong>`], ['DESCRIPCIÓN', r => esc(r.descripcion || '—')], ['ESTADO', r => act(r.activo)]],
      fields: [['nombre', 'Nombre', 'text', 1], ['descripcion', 'Descripción', 'text'], ['activo', 'Activo', 'bool']]
    },
    resenas: {
      t: 'Reseñas', s: 'reseña', sub: 'Opiniones de clientes sobre pedidos entregados. Ocultá las que no quieras mostrar en la web.', read: CAJA, write: CAJA, del: GEST, api: 'resenas', load: ['clientes', 'pedidos_sin_resena'],
      cols: [['CLIENTE', r => `<strong>${esc(r.cliente)}</strong>`], ['PEDIDO', r => '#' + r.id_pedido], ['PUNTAJE', r => '<span style="color:#c9a227">' + '★'.repeat(Number(r.calificacion)) + '</span>'], ['COMENTARIO', r => esc(r.comentario || '—')], ['FECHA', r => fdate(r.fecha_hora)], ['VISIBLE', r => act(r.visible)]],
      fields: [['id_pedido', 'Pedido entregado', 'opt', 1, 'pedidos_sin_resena'], ['id_cliente', 'Cliente (titular del pedido)', 'opt', 1, 'clientes'], ['calificacion', 'Calificación (1 a 5)', 'number', 1, null, 5], ['comentario', 'Comentario', 'textarea'], ['visible', 'Visible en la web', 'bool']],
      editFields: [['calificacion', 'Calificación (1 a 5)', 'number', 1], ['comentario', 'Comentario', 'textarea'], ['visible', 'Visible en la web', 'bool']]
    },
    ventas: {
      t: 'Ventas', s: 'venta', sub: 'Comprobantes vinculados a pedidos. El total se calcula desde el pedido y el descuento que ingreses.', read: CAJA, write: CAJA, del: GEST, api: 'ventas', hook: 'ventas', load: ['pedidos_todos', 'metodos'],
      cols: [['COMPROBANTE', r => `<strong>#${r.id_venta}</strong>`], ['PEDIDO / CLIENTE', r => cell('#' + r.id_pedido, r.cliente)], ['FECHA', r => fdate(r.fecha_hora)], ['MÉTODO', r => esc(r.metodo_pago)], ['SUBTOTAL', r => money(r.subtotal)], ['DESCUENTO', r => money(r.descuento)], ['TOTAL', r => `<strong>${money(r.total)}</strong>`], ['ESTADO', r => tag(r.estado, r.estado === 'Pagado' ? 'active' : r.estado === 'Anulada' ? 'cancelled' : 'paused')]],
      fields: [['id_pedido', 'Pedido', 'opt', 1, 'pedidos_todos'], ['id_metodo_pago', 'Método de pago', 'opt', 1, 'metodos'], ['descuento', 'Descuento ($)', 'number', 0, null, 0], ['estado', 'Estado', 'select', 1, ['Pagado', 'Pendiente', 'Anulada']], ['observaciones', 'Observaciones', 'textarea']],
      editFields: [['id_metodo_pago', 'Método de pago', 'opt', 1, 'metodos'], ['fecha_hora', 'Fecha', 'date', 1], ['descuento', 'Descuento ($)', 'number', 0, null, 0], ['estado', 'Estado', 'select', 1, ['Pagado', 'Pendiente', 'Anulada']], ['observaciones', 'Observaciones', 'textarea']]
    },
    detalles_pedidos: {
      t: 'Detalle de pedido', s: 'detalle', sub: 'Líneas de productos de cada pedido. El precio se toma del plato y el total del pedido se recalcula automáticamente.', read: CAJA, write: CAJA, del: GEST, api: 'detalles_pedidos', hook: 'detalle_pedido', load: ['pedidos_todos', 'platos_todos'],
      cols: [['PEDIDO / CLIENTE', r => cell('#' + r.id_pedido, r.cliente)], ['PLATO', r => esc(r.plato)], ['CANTIDAD', r => r.cantidad], ['PRECIO UNITARIO', r => money(r.precio_unitario)], ['SUBTOTAL', r => `<strong>${money(r.subtotal)}</strong>`], ['OBSERVACIONES', r => esc(r.observaciones || '—')]],
      fields: [['id_pedido', 'Pedido', 'opt', 1, 'pedidos_todos'], ['id_plato', 'Plato', 'opt', 1, 'platos_todos'], ['cantidad', 'Cantidad', 'number', 1, null, 1], ['observaciones', 'Observaciones', 'text']],
      editFields: [['cantidad', 'Cantidad', 'number', 1], ['observaciones', 'Observaciones', 'text']]
    },
    usuarios: {
      t: 'Usuarios del sistema', s: 'usuario', sub: 'Administrá cuentas y roles. Las contraseñas se guardan con hash seguro y 5 intentos fallidos bloquean la cuenta 15 minutos.', read: [], write: [], del: [], api: 'usuarios', load: ['roles'],
      cols: [['PERSONA', r => cell(`${r.nombre} ${r.apellido}`, r.email || 'Sin correo')], ['USUARIO', r => esc(r.nombre_usuario)], ['ROL', r => `<span class="category-tag">${esc(r.rol || 'Sin rol')}</span>`], ['TELÉFONO', r => esc(r.telefono || '—')], ['ÚLTIMO INGRESO', r => fdt(r.ultimo_login)], ['ESTADO', r => tag(r.estado, r.estado === 'Activo' ? 'active' : 'cancelled')]],
      fields: [['nombre_usuario', 'Usuario', 'text', 1], ['nombre', 'Nombre', 'text', 1], ['apellido', 'Apellido', 'text', 1], ['id_rol', 'Rol', 'opt', 1, 'roles'], ['email', 'Correo', 'email'], ['telefono', 'Teléfono', 'tel'], ['documento', 'Documento (cifrado)', 'text'], ['id_fiscal', 'CUIT / identificación fiscal (cifrado)', 'text'], ['direccion', 'Dirección', 'text'], ['razon_social', 'Razón social', 'text'], ['estado', 'Estado', 'select', 1, ['Activo', 'Inactivo']], ['password', 'Contraseña (mín. 8; al editar, vacío = no cambiar)', 'password']]
    },
  };
  const rowsCache = {};
  const canDo = list => has(list);

  async function tableView(key) {
    const E = ENT[key];
    if (E.load) await opts(...E.load);
    const rows = await get(E.api); rowsCache[key] = rows;
    const canWrite = canDo(E.write) && !E.readOnly, canEdit = canWrite && !E.noEdit, canDel = canDo(E.del) && !E.noDelete && !E.readOnly;
    const addBtn = canWrite ? `<button class="primary-button" id="add-btn">＋ Nuevo ${esc(E.s)}</button>` : '';
    $('content').innerHTML = `<section class="view active"><div class="page-heading"><div><p class="eyebrow">ABM · ALTA, BAJA Y MODIFICACIÓN</p><h1>${esc(E.t)}</h1><p class="subheading">${esc(E.sub)}</p></div>${addBtn}</div>
      ${E.top ? E.top() : ''}
      <div class="toolbar"><label class="search-box"><span>⌕</span><input id="tsearch" type="search" placeholder="Buscar…"></label><span class="result-count" id="tcount"></span></div>
      <div class="table-wrap"><table><thead><tr>${E.cols.map(c => `<th>${c[0]}</th>`).join('')}<th class="actions-head">ACCIONES</th></tr></thead><tbody id="tbody"></tbody></table><div class="empty-state" id="tempty" hidden>No hay registros para mostrar.</div></div></section>`;
    const draw = () => {
      const q = $('tsearch').value.toLocaleLowerCase('es');
      const list = rows.filter(r => !q || Object.values(r).join(' ').toLocaleLowerCase('es').includes(q));
      $('tcount').textContent = `${list.length} ${list.length === 1 ? E.s : E.s + 's'}`; $('tempty').hidden = list.length > 0;
      $('tbody').innerHTML = list.map(r => `<tr>${E.cols.map(c => `<td>${c[1](r)}</td>`).join('')}<td class="row-actions">${E.rowActions ? E.rowActions(r) : ''}${canEdit ? `<button class="icon-button" data-edit="${r.id}" title="Editar">✎</button>` : ''}${canDel ? `<button class="icon-button delete" data-del="${r.id}" title="Eliminar">⌫</button>` : ''}</td></tr>`).join('');
    };
    $('tsearch').oninput = draw; draw(); E.after && E.after();
    if ($('add-btn')) $('add-btn').onclick = () => (E.onAdd ? E.onAdd() : openEntity(key, null));
    $('tbody').onclick = async e => {
      const b = e.target.closest('button'); if (!b) return;
      const id = Number(b.dataset.edit || b.dataset.del || 0);
      if (b.dataset.edit) { E.onEdit ? E.onEdit(rows.find(r => Number(r.id) === id)) : openEntity(key, rows.find(r => Number(r.id) === id)); }
      else if (b.dataset.del) {
        if (!confirm(`¿Eliminar este ${E.s}? Si tiene datos relacionados, se desactivará para conservar el historial.`)) return;
        try { const result = await api(`${E.api}&id=${id}`, { method: 'DELETE' }); notify(result.desactivado ? 'Tiene datos relacionados; se desactivó y se conservó el historial.' : 'Registro eliminado.'); tableView(key); } catch (err) { notify(err.message, true); }
      } else if (b.dataset.act && E.actions) { E.actions[b.dataset.act](Number(b.dataset.id)); }
    };
  }
  function openEntity(key, row) {
    const E = ENT[key];
    const fields = row && E.editFields ? E.editFields : E.fields;
    openDialog({
      kicker: row ? 'MODIFICAR REGISTRO' : 'ALTA · NUEVO REGISTRO', title: row ? `Editar ${E.s}` : `Nuevo ${E.s}`,
      html: fields.map(f => fieldHTML(f, row)).join(''), saveLabel: row ? 'Guardar cambios' : 'Guardar registro',
      submit: async form => {
        const body = readForm(form, fields);
        const file = form.elements.imagen_archivo?.files?.[0];
        if (file) {
          const data = new FormData(); data.append('imagen', file);
          const response = await fetch(API + 'subir_imagen', { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-Token': csrf }, body: data });
          const uploaded = await response.json().catch(() => ({ ok: false, message: 'No se pudo leer la respuesta al subir la imagen.' }));
          if (!response.ok || !uploaded.ok) throw new Error(uploaded.message || 'No se pudo subir la imagen.');
          body.imagen_url = uploaded.url;
        }
        await api(row ? `${E.api}&id=${row.id}` : E.api, { method: row ? 'PUT' : 'POST', body });
        notify(row ? 'Cambios guardados.' : 'Registro agregado.'); tableView(key);
      },
    });
  }

  /* ----------------------------------- Resumen ----------------------------------- */
  async function viewInicio() {
    const [d, orders] = await Promise.all([api('resumen').then(r => r.data), get('pedidos', { hoy: '1' })]);
    const m = (l, v, s) => `<article class="metric-card"><span>${l}</span><strong>${v}</strong><small class="neutral">${s}</small></article>`;
    $('content').innerHTML = `<section class="view active">
      <div class="welcome-row"><div><p class="eyebrow">${new Intl.DateTimeFormat('es-AR', { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' }).format(new Date()).toUpperCase()}</p><h1>Buen día, ${esc(me.name.split(' ')[0])}.</h1><p class="subheading">Así se mueve la casa en este momento.</p></div><span class="today-pill"><i></i> En vivo</span></div>
      <div class="metric-grid">
        ${m('PEDIDOS DE HOY', d.pedidos_hoy, 'Cargados hoy')}${m('EN CURSO', d.pedidos_activos, 'Sin entregar ni cancelar')}${m('ENTREGADOS HOY', d.entregados_hoy, 'Finalizados')}
        ${d.ventas_hoy !== undefined ? m('VENTAS DE HOY', money(d.ventas_hoy), 'Cobradas') + m('VENTAS DEL MES', money(d.ventas_mes), 'Cobradas') : ''}
        ${m('CLIENTES', d.clientes, 'Activos')}${m('PLATOS EN CARTA', d.platos, 'Disponibles')}${m('CADETES', d.cadetes, 'Activos')}
      </div>
      <div class="chips">${d.por_estado.map(e => `<span class="chip">${esc(e.nombre)}<b>${e.n}</b></span>`).join('')}</div>
      <article class="panel"><div class="panel-heading"><div><p class="eyebrow">ACTIVIDAD</p><h2>Pedidos de hoy</h2></div><button class="text-button" data-go="pedidos">Abrir tablero ↗</button></div><div class="activity-list">${orders.slice(0, 8).map(o => `<div class="activity-row"><span class="activity-number">#${o.id}</span><span><strong>${esc(o.cliente)}</strong><small>${ftime(o.fecha_hora)} · ${estadoTag(o.estado)}</small></span><b>${money(o.total)}</b></div>`).join('') || '<p class="demo-note">Todavía no hay pedidos hoy.</p>'}</div></article></section>`;
    document.querySelector('[data-go]')?.addEventListener('click', e => go(e.currentTarget.dataset.go));
  }

  /* ------------------------------ Tablero de pedidos ------------------------------ */
  let board = [];
  const COLS = ['Recibido', 'En preparación', 'Listo', 'En camino', 'Entregado'];
  const estadoId = n => OPT.estados.find(e => e.nombre === n)?.id;
  function nextState(o) {
    const idx = COLS.indexOf(o.estado); if (idx < 0 || idx >= COLS.length - 1) return null;
    let n = COLS[idx + 1];
    if (o.tipo_entrega === 'Retiro' && n === 'En camino') n = 'Entregado';
    return n;
  }
  async function loadBoard() {
    const [a, b] = await Promise.all([get('pedidos', { activos: '1' }), get('pedidos', { hoy: '1' })]);
    const map = new Map();[...a, ...b].forEach(o => map.set(o.id, o)); board = [...map.values()];
  }
  async function viewPedidos() {
    await opts('estados', 'cadetes', 'metodos');
    if (soloCadete()) return viewCadete();
    await loadBoard();
    $('content').innerHTML = `<section class="view active"><div class="page-heading"><div><p class="eyebrow"><span class="live-dot"></span>EN VIVO · SE ACTUALIZA EN MENOS DE 1 SEGUNDO</p><h1>Pedidos</h1><p class="subheading">Cocina, cajero y cadetes ven el mismo tablero. Los cambios aparecen solos.</p></div>${has(CAJA) ? '<button class="primary-button" data-go="nuevo">＋ Nuevo pedido</button>' : ''}</div><div class="board" id="board"></div></section>`;
    document.querySelector('[data-go]')?.addEventListener('click', e => go(e.currentTarget.dataset.go));
    $('board').onclick = boardClick; $('board').onchange = boardChange; drawBoard();
  }
  function drawBoard() {
    const host = $('board'); if (!host) return;
    host.innerHTML = COLS.map(c => {
      const list = board.filter(o => o.estado === c).sort((a, b) => (c === 'Entregado' ? b.fecha_hora.localeCompare(a.fecha_hora) : a.fecha_hora.localeCompare(b.fecha_hora)));
      return `<div class="col"><h3>${c.toUpperCase()}<b>${list.length}</b></h3>${list.map(orderCard).join('') || '<p class="meta">—</p>'}</div>`;
    }).join('');
  }
  function orderCard(o) {
    const m = mins(o.fecha_hora), late = !Number(o.es_final) && m > 30;
    const nx = nextState(o), caja = has(CAJA), cocina = has(['Cocina']);
    let acts = '';
    if (nx && (caja || (cocina && ['En preparación', 'Listo'].includes(nx)))) acts += `<button class="btn go" data-adv="${o.id}" data-to="${nx}">→ ${nx}</button>`;
    if (caja && !Number(o.es_final)) acts += `<button class="btn red" data-cancel="${o.id}">Cancelar</button>`;
    acts += `<button class="btn alt" data-detail="${o.id}">Detalle</button>`;
    if (caja) acts += `<button class="btn alt" data-editord="${o.id}">Editar</button>`;
    const cls = '';
    const who = (caja && !Number(o.es_final) && o.tipo_entrega !== 'Retiro') ? `<div class="who">🛵<select data-cad="${o.id}"><option value="">Sin cadete</option>${(OPT.cadetes || []).map(c => `<option value="${c.id}" ${String(o.id_cadete) === String(c.id) ? 'selected' : ''}>${esc(c.nombre)}</option>`).join('')}</select></div>` : (o.cadete ? `<div class="meta">🛵 ${esc(o.cadete)}</div>` : '');
    return `<div class="ocard ${late ? 'late' : ''} ${cls}"><div class="top"><strong>#${o.id}</strong><span class="badge">${o.tipo_entrega === 'Retiro' ? 'RETIRO' : 'ENVÍO'}</span></div>
      <div class="meta">${ftime(o.fecha_hora)} · hace ${m} min</div><div><b>${esc(o.cliente)}</b> <span class="meta">${esc(o.telefono_cliente || '')}</span></div>
      <div class="items">${esc(o.items || '')}</div>${o.observaciones ? `<div class="meta">📝 ${esc(o.observaciones)}</div>` : ''}${o.tipo_entrega !== 'Retiro' ? `<div class="meta">📍 ${esc(o.direccion_entrega)}</div>` : ''}
      <div class="meta"><b style="color:#1b2e45">${money(o.total)}</b> · ${Number(o.pagado) ? 'Pagado' : 'A cobrar'}${o.metodo_pago ? ' · ' + esc(o.metodo_pago) : ''}</div>${who}<div class="acts">${acts}</div></div>`;
  }
  async function setEstado(id, nombre, obs) {
    
    await api('pedido_estado', { method: 'POST', body: { id, id_estado: estadoId(nombre), observaciones: obs } });
  }
  async function boardClick(e) {
    const b = e.target.closest('button'); if (!b) return;
    try {
      if (b.dataset.adv) { b.disabled = true; await setEstado(Number(b.dataset.adv), b.dataset.to); await refreshNow(); }
      else if (b.dataset.cancel) { if (!confirm('¿Cancelar el pedido #' + b.dataset.cancel + '?')) return; await setEstado(Number(b.dataset.cancel), 'Cancelado', 'Cancelado desde el tablero'); await refreshNow(); }
      else if (b.dataset.detail) await showDetail(Number(b.dataset.detail));
      else if (b.dataset.editord) await editOrder(Number(b.dataset.editord));
    } catch (err) { notify(err.message, true); await refreshNow(); }
  }
  async function boardChange(e) {
    const s = e.target.closest('[data-cad]'); if (!s) return;
    try { await api(`pedidos&id=${s.dataset.cad}`, { method: 'PUT', body: { id_cadete: s.value ? Number(s.value) : null } }); notify('Cadete asignado.'); await refreshNow(); } catch (err) { notify(err.message, true); }
  }
  async function showDetail(id) {
    const j = await api('pedido', { query: { id } }); const o = j.data;
    openDialog({
      kicker: 'PEDIDO', title: `Pedido #${o.id} · ${o.estado}`, saveLabel: 'Cerrar', submit: async () => { },
      html: `<div class="field full"><b>${esc(o.cliente)}</b> · ${esc(o.telefono_cliente)}<br>${o.tipo_entrega === 'Retiro' ? 'Retiro en el local' : esc(o.direccion_entrega) + (o.referencia_entrega ? ' (' + esc(o.referencia_entrega) + ')' : '')}<br>Pago: ${esc(o.metodo_pago || 'sin definir')} · ${Number(o.pagado) ? 'Pagado' : 'A cobrar'}<br>Cadete: ${esc(o.cadete || 'sin asignar')}</div>
        <div class="field full"><table style="width:100%"><tbody>${j.items.map(i => `<tr><td>${i.cantidad}× ${esc(i.nombre)}</td><td class="numeric">${money(i.subtotal)}</td></tr>`).join('')}<tr><td>Envío</td><td class="numeric">${money(o.costo_envio)}</td></tr><tr><td><b>Total</b></td><td class="numeric"><b>${money(o.total)}</b></td></tr></tbody></table></div>
        <div class="field full"><b>Historial</b>${j.historial.map(h => `<div class="meta">${fdt(h.fecha_hora)} · ${esc(h.estado)}${h.usuario.trim() ? ' · ' + esc(h.usuario.trim()) : ''}${h.observaciones ? ' · ' + esc(h.observaciones) : ''}</div>`).join('')}</div>`
    });
  }
  async function editOrder(id) {
    const j = await api('pedido', { query: { id } }); const o = j.data; await opts('cadetes_todos', 'metodos');
    const fields = [['id_cadete', 'Cadete', 'opt', 0, 'cadetes_todos'], ['id_metodo_pago', 'Método de pago', 'opt', 0, 'metodos'], ['pagado', 'Ya está pagado', 'bool', 0, null, 0], ['direccion_entrega', 'Dirección de entrega', 'text'], ['referencia_entrega', 'Referencia', 'text'], ['observaciones', 'Observaciones', 'textarea']];
    openDialog({
      kicker: 'MODIFICAR', title: `Pedido #${o.id}`, html: fields.map(f => fieldHTML(f, o)).join(''), saveLabel: 'Guardar cambios',
      submit: async form => { await api(`pedidos&id=${id}`, { method: 'PUT', body: readForm(form, fields) }); notify('Pedido actualizado.'); await refreshNow(); }
    });
  }

  /* ------------------------------ Hoja de ruta del cadete ------------------------------ */
  async function viewCadete() {
    const [rows, rep] = await Promise.all([get('pedidos'), api('reporte_cadete', { query: { desde: today() } })]);
    const mine = rows.filter(o => !Number(o.es_final)).sort((a, b) => a.fecha_hora.localeCompare(b.fecha_hora));
    const r = rep.resumen[0] || { entregas: 0 };
    $('content').innerHTML = `<section class="view active cad-wrap"><div class="page-heading"><div><p class="eyebrow"><span class="live-dot"></span>MI HOJA DE RUTA</p><h1>Hola, ${esc(me.name.split(' ')[0])}</h1></div></div>
      <div class="cad-summary"><article><span>ENTREGAS DE HOY</span><strong>${r.entregas}</strong></article></div>
      ${mine.map(o => {
      const nx = nextState(o); const mapUrl = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(o.direccion_entrega);
      const btn = o.estado === 'Listo' ? '<button class="btn go big" data-adv="' + o.id + '" data-to="En camino">🛵 SALÍ A ENTREGAR</button>' : o.estado === 'En camino' ? '<button class="btn go big" data-adv="' + o.id + '" data-to="Entregado">✅ ENTREGUÉ EL PEDIDO</button>' : '<p class="meta">En cocina — te avisamos cuando esté listo.</p>';
      return `<div class="route"><h3><span>Pedido #${o.id}</span>${estadoTag(o.estado)}</h3><div class="addr">📍 ${esc(o.direccion_entrega)}${o.referencia_entrega ? '<br><small>' + esc(o.referencia_entrega) + '</small>' : ''}</div><div class="meta">${esc(o.cliente)} · ${esc(o.items || '')}</div>${o.observaciones ? `<div class="meta">📝 ${esc(o.observaciones)}</div>` : ''}
        <div class="row2"><a href="${mapUrl}" target="_blank" rel="noopener">🗺 Abrir mapa</a><a href="tel:${esc(o.telefono_cliente)}">📞 Llamar</a></div>${Number(o.pagado) ? '' : `<div class="cobrar">💵 COBRAR ${money(o.total)}${o.metodo_pago ? ' · ' + esc(o.metodo_pago) : ''}</div>`}${btn.replace('class="btn go big"', 'class="btn go big" style="margin-top:10px"')}</div>`;
    }).join('') || '<div class="empty-state">No tenés pedidos asignados por ahora. 🎉</div>'}</section>`;
    $('content').onclick = async e => { const b = e.target.closest('[data-adv]'); if (!b) return; b.disabled = true; try { await setEstado(Number(b.dataset.adv), b.dataset.to); notify('Estado actualizado.'); await refreshNow(); } catch (err) { notify(err.message, true); b.disabled = false; } };
  }

  /* -------------------------- Carga rápida de pedidos (POS) -------------------------- */
  const DRAFT_KEY = 'outreblanc-borrador-pedido';
  let pos = null, posTimer = null, draftTimer = null;
  const blankPos = () => ({ cli: { id: null, nombre: '', apellido: '', telefono: '', telefono_prefijo: '+54', direccion: '', referencia: '' }, tipo: 'Envio', id_metodo_pago: '', pagado: false, id_cadete: '', observaciones: '', items: {}, started: null, cat: 'all', q: '' });
  async function viewNuevo() {
    await opts('platos', 'categorias', 'metodos', 'cadetes');
    let saved = null;
    try { saved = JSON.parse(localStorage.getItem(DRAFT_KEY) || 'null'); } catch { }
    if (!saved) { try { const r = await api('borrador'); saved = r.data; } catch { } }
    pos = Object.assign(blankPos(), saved || {});
    const restored = saved && (Object.keys(pos.items).length || pos.cli.telefono || pos.cli.nombre);
    $('content').innerHTML = `<section class="view active"><div class="page-heading"><div><p class="eyebrow">PEDIDO TELEFÓNICO / WHATSAPP / MOSTRADOR</p><h1>Nuevo pedido</h1><p class="subheading">Objetivo: cargarlo en menos de 45 segundos. El borrador se guarda solo, aunque se corte la luz.</p></div><span class="timer" id="timer">⏱ 0:00</span></div>
      ${restored ? '<div class="alert">Recuperamos el pedido que estabas cargando. Podés seguir o <a href="#" id="discard">descartarlo</a>.</div>' : ''}
      <div class="pos"><div class="panel"><h2>Cliente y entrega</h2>
        <label>Buscar cliente por teléfono o nombre<div class="phone-fields"><select id="p-prefix" aria-label="Prefijo telefónico">${window.TelefonoUI.optionsHTML(pos.cli.telefono_prefijo || '+54')}</select><input id="p-tel" value="${esc(pos.cli.telefono)}" autocomplete="off" placeholder="Teléfono o nombre"></div></label><div class="sugg" id="sugg" hidden></div>
        <div class="two"><label>Nombre *<input id="p-nom" value="${esc(pos.cli.nombre)}"></label><label>Apellido<input id="p-ape" value="${esc(pos.cli.apellido)}"></label></div>
        <div class="two"><label>Entrega<select id="p-tipo"><option value="Envio" ${pos.tipo === 'Envio' ? 'selected' : ''}>Envío</option><option value="Retiro" ${pos.tipo === 'Retiro' ? 'selected' : ''}>Retiro</option></select></label></div>
        <div id="p-envio"><label>Dirección *<input id="p-dir" value="${esc(pos.cli.direccion)}"></label><label>Referencia<input id="p-ref" value="${esc(pos.cli.referencia)}"></label><label>Cadete (opcional)<select id="p-cad"><option value="">Asignar después</option>${OPT.cadetes.map(c => `<option value="${c.id}" ${String(c.id) === String(pos.id_cadete) ? 'selected' : ''}>${esc(c.nombre)}</option>`).join('')}</select></label></div>
        <div class="two"><label>Pago<select id="p-pago"><option value="">Definir después</option>${OPT.metodos.map(c => `<option value="${c.id}" ${String(c.id) === String(pos.id_metodo_pago) ? 'selected' : ''}>${esc(c.nombre)}</option>`).join('')}</select></label><label>¿Ya pagó?<select id="p-pagado"><option value="0" ${!pos.pagado ? 'selected' : ''}>No, cobra el cadete / caja</option><option value="1" ${pos.pagado ? 'selected' : ''}>Sí, ya pagó</option></select></label></div>
        <label>Observaciones para cocina<textarea id="p-obs">${esc(pos.observaciones)}</textarea></label></div>
      <div class="panel"><h2>Platos</h2><div class="dish-tabs" id="p-tabs"></div><label style="margin-bottom:10px">Buscar<input id="p-q" value="${esc(pos.q)}" placeholder="Escribí para filtrar…"></label><div class="dish-grid" id="p-dishes"></div>
        <div class="cartbox"><div id="p-lines"></div><div class="cl"><span><b>Envío</b></span><b id="p-env">$ 0</b></div><div class="cl" style="font-size:15px"><span><b>TOTAL</b></span><b id="p-total">$ 0</b></div><button class="primary-button" id="p-send" style="width:100%;margin-top:10px;height:44px">Registrar pedido</button><p class="form-error" id="p-err" role="alert"></p></div></div></div></section>`;
    bindPos(); drawPosTabs(); drawPosDishes(); drawPosLines(); tickTimer();
    $('discard')?.addEventListener('click', ev => { ev.preventDefault(); clearDraft(); viewNuevo(); });
  }
  const touch = () => { if (!pos.started) pos.started = Date.now(); persistDraft(); };
  function persistDraft() {
    try { localStorage.setItem(DRAFT_KEY, JSON.stringify(pos)); } catch { }
    clearTimeout(draftTimer); draftTimer = setTimeout(() => api('borrador', { method: 'POST', body: { datos: pos } }).catch(() => { }), 1500);
  }
  function clearDraft() { try { localStorage.removeItem(DRAFT_KEY); } catch { } clearTimeout(draftTimer); api('borrador', { method: 'DELETE' }).catch(() => { }); }
  function tickTimer() {
    clearInterval(posTimer);
    posTimer = setInterval(() => { const t = $('timer'); if (!t) { clearInterval(posTimer); return; } if (!pos.started) return; const s = Math.floor((Date.now() - pos.started) / 1000); t.textContent = `⏱ ${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`; t.className = 'timer ' + (s <= 45 ? 'ok' : 'slow'); }, 500);
  }
  function posTotals() {
    const lines = Object.values(pos.items); const sub = lines.reduce((s, l) => s + l.precio * l.cantidad, 0);
    return { sub, envio: pos.tipo === 'Envio' && lines.length ? Number(window.COSTO_ENVIO ?? 0) : 0 };
  }
  function drawPosTabs() {
    $('p-tabs').innerHTML = `<button data-c="all" class="${pos.cat === 'all' ? 'on' : ''}">Todo</button>` + OPT.categorias.map(c => `<button data-c="${c.id}" class="${String(pos.cat) === String(c.id) ? 'on' : ''}">${esc(c.nombre)}</button>`).join('');
  }
  function drawPosDishes() {
    const q = pos.q.toLocaleLowerCase('es');
    $('p-dishes').innerHTML = OPT.platos.filter(p => (pos.cat === 'all' || String(p.id_categoria) === String(pos.cat)) && (!q || p.nombre.toLocaleLowerCase('es').includes(q))).map(p => `<button type="button" class="dish ${pos.items[p.id] ? 'has' : ''}" data-d="${p.id}"><strong>${esc(p.nombre)}</strong><span>${money(p.precio)}${pos.items[p.id] ? ' · ×' + pos.items[p.id].cantidad : ''}</span></button>`).join('') || '<p class="meta">Sin resultados.</p>';
  }
  function drawPosLines() {
    const lines = Object.values(pos.items), t = posTotals();
    $('p-lines').innerHTML = lines.map(l => `<div class="cl"><span>${esc(l.nombre)}</span><span class="q"><button type="button" data-m="${l.id}">−</button><b>${l.cantidad}</b><button type="button" data-p="${l.id}">+</button></span><b>${money(l.precio * l.cantidad)}</b></div>`).join('') || '<p class="meta">Tocá un plato para agregarlo.</p>';
    $('p-env').textContent = money(t.envio); $('p-total').textContent = money(t.sub + t.envio);
  }
  function bindPos() {
    const bind = (id, fn) => $(id).addEventListener('input', () => { fn($(id).value); touch(); });
    bind('p-nom', v => pos.cli.nombre = v); bind('p-ape', v => pos.cli.apellido = v); bind('p-dir', v => pos.cli.direccion = v); bind('p-ref', v => pos.cli.referencia = v);
    bind('p-cad', v => pos.id_cadete = v); bind('p-pago', v => pos.id_metodo_pago = v); bind('p-pagado', v => pos.pagado = v === '1'); bind('p-obs', v => pos.observaciones = v);
    $('p-prefix').addEventListener('change', () => { pos.cli.telefono_prefijo = $('p-prefix').value; touch(); });
    $('p-tipo').addEventListener('input', () => { pos.tipo = $('p-tipo').value; $('p-envio').hidden = pos.tipo === 'Retiro'; drawPosLines(); touch(); }); $('p-envio').hidden = pos.tipo === 'Retiro';
    $('p-q').addEventListener('input', () => { pos.q = $('p-q').value; drawPosDishes(); });
    let st = null;
    $('p-tel').addEventListener('input', () => {
      pos.cli.telefono = $('p-tel').value; pos.cli.telefono_prefijo = $('p-prefix').value; pos.cli.id = null; touch(); clearTimeout(st);
      const q = $('p-tel').value.trim(); if (q.length < 3) { $('sugg').hidden = true; return; }
      st = setTimeout(async () => { try { const r = await get('cliente_buscar', { q }); $('sugg').hidden = !r.length; $('sugg').innerHTML = r.map(c => `<button type="button" data-cli='${esc(JSON.stringify(c))}'>${esc(c.nombre)} ${esc(c.apellido)} <small>· ${esc(c.telefono)} · ${esc(c.direccion || 'sin dirección')} · ${c.pedidos} pedidos</small></button>`).join(''); } catch { } }, 250);
    });
    $('sugg').addEventListener('click', e => {
      const b = e.target.closest('[data-cli]'); if (!b) return; const c = JSON.parse(b.dataset.cli);
      const phone = window.TelefonoUI.split(c.telefono);
      pos.cli = { id: c.id, nombre: c.nombre, apellido: c.apellido, telefono: c.telefono, telefono_prefijo: phone.prefix, direccion: c.direccion || '', referencia: c.referencia || '' };
      $('p-tel').value = c.telefono; $('p-prefix').value = phone.prefix; $('p-nom').value = c.nombre; $('p-ape').value = c.apellido; $('p-dir').value = pos.cli.direccion; $('p-ref').value = pos.cli.referencia; $('sugg').hidden = true; touch();
    });
    $('p-tabs').addEventListener('click', e => { const b = e.target.closest('[data-c]'); if (!b) return; pos.cat = b.dataset.c; drawPosTabs(); drawPosDishes(); });
    $('p-dishes').addEventListener('click', e => { const b = e.target.closest('[data-d]'); if (!b) return; const p = OPT.platos.find(x => String(x.id) === b.dataset.d); const cur = pos.items[p.id]; pos.items[p.id] = { id: p.id, nombre: p.nombre, precio: Number(p.precio), cantidad: (cur?.cantidad || 0) + 1 }; touch(); drawPosDishes(); drawPosLines(); });
    $('p-lines').addEventListener('click', e => { const b = e.target.closest('[data-m],[data-p]'); if (!b) return; const id = b.dataset.m || b.dataset.p, it = pos.items[id]; it.cantidad += b.dataset.p ? 1 : -1; if (it.cantidad <= 0) delete pos.items[id]; touch(); drawPosDishes(); drawPosLines(); });
    $('p-send').addEventListener('click', sendPos);
  }
  async function sendPos() {
    const err = $('p-err'); err.textContent = '';
    const items = Object.values(pos.items).map(l => ({ id_plato: l.id, cantidad: l.cantidad }));
    if (!pos.cli.nombre.trim()) { err.textContent = 'Completá el nombre del cliente.'; return; }
    if (!pos.cli.id && !window.TelefonoUI.valid($('p-prefix').value, pos.cli.telefono)) { err.textContent = 'Revisá el prefijo y la cantidad de dígitos del teléfono.'; return; }
    if (pos.tipo === 'Envio' && !pos.cli.direccion.trim()) { err.textContent = 'Falta la dirección de entrega.'; return; }
    if (!items.length) { err.textContent = 'Agregá al menos un plato.'; return; }
    const secs = pos.started ? Math.round((Date.now() - pos.started) / 1000) : 0;
    $('p-send').disabled = true;
    try {
      const body = { tipo_entrega: pos.tipo, direccion_entrega: pos.cli.direccion, referencia_entrega: pos.cli.referencia, id_metodo_pago: pos.id_metodo_pago ? Number(pos.id_metodo_pago) : null, pagado: pos.pagado, id_cadete: pos.id_cadete ? Number(pos.id_cadete) : null, observaciones: pos.observaciones, items };
      if (pos.cli.id) body.id_cliente = pos.cli.id; else body.cliente = { nombre: pos.cli.nombre, apellido: pos.cli.apellido, telefono: pos.cli.telefono, telefono_prefijo: $('p-prefix').value, direccion: pos.cli.direccion, referencia: pos.cli.referencia };
      const r = await api('pedidos', { method: 'POST', body });
      try { localStorage.removeItem(DRAFT_KEY); } catch { }
      notify(`Pedido #${r.id} cargado en ${secs} s ${secs <= 45 ? '✔' : ''}`); pos = null; viewNuevo();
    } catch (e) { err.textContent = e.message; } finally { if ($('p-send')) $('p-send').disabled = false; }
  }

  async function viewRepCadete() {
    await opts('cadetes_todos');
    const desde = today(), hasta = today();
    const render = async (d = desde, h = hasta, cadete = '', estado = 'Entregado') => {
      const q = await api('reporte_cadete', { query: { desde: d, hasta: h, id_cadete: cadete || undefined, estado } });
      const resumen = q.resumen.reduce((a, r) => ({ entregas: a.entregas + Number(r.entregas), vendido: a.vendido + Number(r.total_vendido) }), { entregas: 0, vendido: 0 });
      $('content').innerHTML = `<section class="view active"><div class="page-heading"><div><p class="eyebrow">REPARTO · ${esc(q.desde)} — ${esc(q.hasta)}</p><h1>Reporte por cadete</h1><p class="subheading">Entregas realizadas y ventas por período.</p></div></div>
        <form class="filter-panel" id="cad-filter"><label>Desde<input type="date" name="desde" value="${esc(d)}"></label><label>Hasta<input type="date" name="hasta" value="${esc(h)}"></label><label>Cadete<select name="id_cadete"><option value="">Todos</option>${(OPT.cadetes_todos || []).map(c => `<option value="${c.id}" ${String(c.id) === String(cadete) ? 'selected' : ''}>${esc(c.nombre)}</option>`).join('')}</select></label><label>Estado<select name="estado">${['Entregado', 'En camino', 'Listo', 'En preparación', 'Recibido', 'Cancelado', ''].map(x => `<option value="${x}" ${x === estado ? 'selected' : ''}>${x || 'Todos'}</option>`).join('')}</select></label><button class="primary-button">Filtrar</button></form>
        <div class="report-summary"><article><span>ENTREGAS</span><strong>${resumen.entregas}</strong></article><article><span>VENDIDO</span><strong>${money(resumen.vendido)}</strong></article></div>
        <div class="table-wrap report-table-wrap"><table><thead><tr><th>FECHA</th><th>PEDIDO / CLIENTE</th><th>CADETE</th><th>ESTADO</th><th>DIRECCIÓN</th><th class="numeric">TOTAL</th></tr></thead><tbody>${q.data.map(r => `<tr><td>${fdt(r.fecha_hora)}</td><td><strong>#${r.id}</strong><small class="secondary-line">${esc(r.cliente)}</small></td><td>${esc(r.cadete)}</td><td>${estadoTag(r.estado)}</td><td>${esc(r.direccion_entrega || 'Retiro')}</td><td class="numeric">${money(r.total)}</td></tr>`).join('')}</tbody></table>${q.data.length ? '' : '<div class="empty-state">No hay entregas para ese período.</div>'}</div></section>`;
      $('cad-filter').onsubmit = e => { e.preventDefault(); const f = new FormData(e.currentTarget); render(f.get('desde'), f.get('hasta'), f.get('id_cadete'), f.get('estado')); };
    };
    await render();
  }
  async function viewVentas() {
    const desde = new Date().toISOString().slice(0, 8) + '01', hasta = today();
    const render = async (d = desde, h = hasta) => {
      const q = await api('reporte_ventas', { query: { desde: d, hasta: h } });
      const bars = values => { const entries = Object.entries(values || {}), max = Math.max(1, ...entries.map(([, v]) => Number(v))); return `<div class="report-chart">${entries.map(([k, v]) => `<div class="report-bar-wrap" title="${esc(k)} · ${money(v)}"><span class="report-bar" style="height:${Math.max(2, Number(v) / max * 100)}%"></span><small>${esc(k)}</small></div>`).join('') || '<span class="empty-state">Sin datos</span>'}</div>`; };
      $('content').innerHTML = `<section class="view active"><div class="page-heading"><div><p class="eyebrow">CAJA · ${esc(q.desde)} — ${esc(q.hasta)}</p><h1>Reporte de ventas</h1><p class="subheading">Cobros, pendientes y distribución de ventas.</p></div></div>
        <form class="filter-panel" id="sales-filter"><label>Desde<input type="date" name="desde" value="${esc(d)}"></label><label>Hasta<input type="date" name="hasta" value="${esc(h)}"></label><button class="primary-button">Filtrar</button></form>
        <div class="report-summary"><article><span>COBRADO</span><strong>${money(q.resumen.cobrado)}</strong></article><article><span>PENDIENTE</span><strong>${money(q.resumen.pendiente)}</strong></article><article><span>COMPROBANTES</span><strong>${q.resumen.comprobantes}</strong></article></div>
        <article class="panel"><div class="panel-heading"><h2>Por método de pago</h2></div>${bars(q.por_metodo)}</article>
        <article class="panel report-chart-panel"><div class="panel-heading"><h2>Por día</h2></div>${bars(Object.fromEntries(Object.entries(q.por_dia).map(([k, v]) => [fdate(k + ' 00:00:00'), v])))}</article>
        <div class="table-wrap report-table-wrap"><table><thead><tr><th>FECHA</th><th>COMPROBANTE</th><th>PEDIDO</th><th>MÉTODO</th><th>ESTADO</th><th class="numeric">TOTAL</th></tr></thead><tbody>${q.data.map(r => `<tr><td>${fdt(r.fecha_hora)}</td><td>#${r.id}</td><td>#${r.id_pedido}</td><td>${esc(r.metodo_pago)}</td><td>${tag(r.estado, r.estado === 'Pagado' ? 'active' : r.estado === 'Anulada' ? 'cancelled' : 'paused')}</td><td class="numeric">${money(r.total)}</td></tr>`).join('')}</tbody></table>${q.data.length ? '' : '<div class="empty-state">No hay ventas en ese período.</div>'}</div></section>`;
      $('sales-filter').onsubmit = e => { e.preventDefault(); const f = new FormData(e.currentTarget); render(f.get('desde'), f.get('hasta')); };
    };
    await render();
  }
  /* ------------------------------ Navegación y tiempo real ------------------------------ */
  const NAV = [
    ['inicio', 'Resumen', '⌂', () => !soloCadete(), viewInicio], ['pedidos', 'Pedidos en vivo', '▣', () => true, viewPedidos], ['nuevo', 'Nuevo pedido', '＋', () => has(CAJA), viewNuevo],
    ['rep_cadete', 'Reporte por cadete', '▦', () => has(CAJA) || soloCadete(), viewRepCadete], ['reporte_ventas', 'Reporte de ventas', '$', () => has(CAJA), viewVentas],
    ['clientes', 'Clientes', '♙'], ['platos', 'Platos', '♨'], ['categorias', 'Categorías', '▤'], ['cadetes', 'Cadetes', '⌁'],
    ['ventas', 'ABM de ventas', '$'], ['detalles_pedidos', 'Detalle de pedido', '☷'],
    ['metodos_pago', 'Métodos de pago', '$'], ['resenas', 'Reseñas', '★'],
    ['usuarios', 'Usuarios', '♧'],
  ].map(([id, label, icon, ok, fn]) => ({ id, label, icon, ok: ok || (() => !soloCadete() && has(ENT[id].read)), fn: fn || (() => tableView(id)) }));

  async function go(name) {
    const item = NAV.find(n => n.id === name && n.ok()); if (!item) return go(soloCadete() ? 'pedidos' : 'inicio');
    view = name; lastVersion = null; clearInterval(posTimer);
    document.querySelectorAll('.nav-item').forEach(b => b.classList.toggle('active', b.dataset.view === name));
    $('crumb').textContent = item.label.toUpperCase(); history.replaceState(null, '', '#' + name); $('content').onclick = null;
    try { await item.fn(); setConn(true); }
    catch (e) { if (e.status === 401) return showLogin('Tu sesión venció. Ingresá de nuevo.'); setConn(e.status !== undefined); $('content').innerHTML = `<div class="empty-state">${esc(e.message)}</div>`; }
  }
  async function refreshNow() {
    if (busy) return; busy = true;
    try {
      if (view === 'pedidos') { if (soloCadete()) await viewCadete(); else { await loadBoard(); drawBoard(); } }
      else if (view === 'inicio') await viewInicio();
      const v = await api('pedidos_version'); lastVersion = v.v;
    } catch (e) { if (e.status === 401) showLogin('Tu sesión venció.'); } finally { busy = false; }
  }
  let tick = 0;
  function startPolling() {
    clearInterval(pollTimer);
    pollTimer = setInterval(async () => {
      if (!me || busy || (document.hidden && ++tick % 5)) return;
      try {
        const r = await api('pedidos_version'); setConn(true);
        const live = ['pedidos', 'inicio'].includes(view);
        if (lastVersion !== null && r.v !== lastVersion && live && !dlg.open) await refreshNow(); else lastVersion = r.v;
        if (live && view === 'pedidos' && !soloCadete() && ++tick % 30 === 0 && !dlg.open) drawBoard();
      } catch (e) { if (e.status === 401) showLogin('Tu sesión venció.'); else setConn(false); }
    }, 1000);
  }

  /* ---------------------------------- Sesión ---------------------------------- */
  function showLogin(msg) {
    me = null; clearInterval(pollTimer); clearInterval(posTimer);
    $('app-shell').hidden = true; $('customer-gate').hidden = true; $('auth-gate').hidden = false; $('auth-message').textContent = msg || '';
  }
  function enter() {
    $('auth-gate').hidden = true;
    if (!has([...STAFF, 'Cadete'])) { $('customer-gate').hidden = false; $('app-shell').hidden = true; return; }
    $('customer-gate').hidden = true; $('app-shell').hidden = false;
    $('side-nav').innerHTML = NAV.filter(n => n.ok()).map(n => `<button class="nav-item" data-view="${n.id}"><span>${n.icon}</span> ${esc(n.label)}</button>`).join('');
    $('user-avatar').textContent = me.name.split(' ').map(p => p[0]).join('').slice(0, 2).toUpperCase();
    $('user-label').innerHTML = `${esc(me.name)}<small>${esc(roles().join(' · '))}</small>`;
    const h = location.hash.slice(1); go(NAV.some(n => n.id === h && n.ok()) ? h : (soloCadete() ? 'pedidos' : 'inicio')); startPolling();
  }
  $('side-nav').addEventListener('click', e => { const b = e.target.closest('[data-view]'); if (b) go(b.dataset.view); });
  $('login-form').addEventListener('submit', async e => {
    e.preventDefault(); $('auth-message').textContent = 'Conectando…';
    try { const r = await api('login', { method: 'POST', body: Object.fromEntries(new FormData(e.currentTarget).entries()) }); me = r.user; csrf = r.csrf; $('login-form').reset(); $('auth-message').textContent = ''; enter(); }
    catch (err) { $('auth-message').textContent = err.message; }
  });
  async function logout() { try { await api('logout', { method: 'POST' }); } catch { } showLogin(''); history.replaceState(null, '', location.pathname); }
  $('logout-button').onclick = logout; $('client-logout').onclick = logout;
  (async () => {
    try { const r = await api('me'); if (r.user) { me = r.user; csrf = r.csrf; enter(); } else showLogin(''); }
    catch (e) { showLogin(e.message); }
  })();
})();




