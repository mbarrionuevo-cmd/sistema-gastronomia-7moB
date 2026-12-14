(() => {
  const loader = document.createElement('div'); loader.className = 'site-loader'; loader.innerHTML =
    '<div class="site-loader-inner"><span class="site-loader-mark">L’O</span><small>L’OUTREBLANC · BUENOS AIRES</small></div>'; document.body.append(loader);
  requestAnimationFrame(() => setTimeout(() => loader.classList.add('hidden'), 420));
  document.addEventListener('click', event => {
    const link = event.target.closest('a[href]');
    if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || link.target || link.hasAttribute('download')) return; const url = new URL(link.href, location.href); if (url.origin !== location.origin || url.pathname === location.pathname) return; loader.classList.remove('hidden')
  });
  const button = document.createElement('button'); button.type = 'button'; button.className = 'ambient-button';
  button.setAttribute('aria-pressed', 'false'); button.innerHTML = '<span class="ambient-icon">♫</span><span>Jazz de fondo</span><small>OFF</small>'; document.body.append(button);
  let audio = null, master = null, filter = null, timer = null, step = 0;
  const notes = [55, 65.41, 73.42, 82.41, 98, 82.41, 73.42, 65.41];
  function pluck() {
    const now = audio.currentTime;
    const osc = audio.createOscillator();
    const envelope = audio.createGain(); osc.type = 'triangle'; osc.frequency.value = notes[step % notes.length]; envelope.gain.setValueAtTime(.0001, now); envelope.gain.exponentialRampToValueAtTime(step % 4 === 0 ? .17 : .105, now + .018); envelope.gain.exponentialRampToValueAtTime(.0001, now + .33); osc.connect(envelope); envelope.connect(filter); osc.start(now); osc.stop(now + .36); step++
  }
  button.addEventListener('click', async () => { if (timer) { clearInterval(timer); timer = null; master.gain.setTargetAtTime(.0001, audio.currentTime, .12); button.setAttribute('aria-pressed', 'false'); button.querySelector('small').textContent = 'OFF'; return } const Context = window.AudioContext || window.webkitAudioContext; if (!Context) { button.querySelector('small').textContent = 'NO DISPONIBLE'; return } audio = audio || new Context(); await audio.resume(); filter = audio.createBiquadFilter(); filter.type = 'lowpass'; filter.frequency.value = 260; master = audio.createGain(); master.gain.value = .0001; filter.connect(master); master.connect(audio.destination); master.gain.setTargetAtTime(.18, audio.currentTime, .35); step = 0; pluck(); timer = setInterval(pluck, 470); button.setAttribute('aria-pressed', 'true'); button.querySelector('small').textContent = 'ON' });
})();
