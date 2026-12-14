(() => {
  const rules = [
    { prefix: '+54', country: 'Argentina', lengths: [10] },
    { prefix: '+55', country: 'Brasil', lengths: [10, 11] },
    { prefix: '+56', country: 'Chile', lengths: [9] },
    { prefix: '+57', country: 'Colombia', lengths: [10] },
    { prefix: '+51', country: 'Perú', lengths: [9] },
    { prefix: '+591', country: 'Bolivia', lengths: [8] },
    { prefix: '+595', country: 'Paraguay', lengths: [9] },
    { prefix: '+598', country: 'Uruguay', lengths: [8, 9] },
    { prefix: '+1', country: 'EE. UU. / Canadá', lengths: [10] },
    { prefix: '+34', country: 'España', lengths: [9] },
  ];
  const digits = value => String(value ?? '').replace(/\D/g, '');
  const rule = prefix => rules.find(item => item.prefix === prefix) || rules[0];
  const pattern = prefix => {
    const lengths = rule(prefix).lengths;
    return lengths.length === 1 ? `[0-9]{${lengths[0]}}` : `[0-9]{${Math.min(...lengths)},${Math.max(...lengths)}}`;
  };
  const valid = (prefix, value) => /^\d+$/.test(String(value ?? '')) && rule(prefix).lengths.includes(String(value).length);
  const optionsHTML = selected => rules.map(item =>
    `<option value="${item.prefix}" ${item.prefix === selected ? 'selected' : ''}>${item.country} ${item.prefix}</option>`
  ).join('');
  const split = value => {
    const text = String(value ?? '').trim();
    const found = text.startsWith('+')
      ? [...rules].sort((a, b) => b.prefix.length - a.prefix.length).find(item => text.startsWith(item.prefix))
      : null;
    return found
      ? { prefix: found.prefix, local: digits(text).slice(digits(found.prefix).length) }
      : { prefix: '+54', local: digits(text) };
  };
  const sync = group => {
    const select = group.querySelector('[data-phone-prefix]');
    const input = group.querySelector('[data-phone-digits]');
    if (!select || !input) return;
    const lengths = rule(select.value).lengths;
    const max = Math.max(...lengths);
    input.minLength = Math.min(...lengths);
    input.maxLength = max;
    input.pattern = pattern(select.value);
    input.value = digits(input.value).slice(0, max);
  };
  const setup = group => {
    const select = group.querySelector('[data-phone-prefix]');
    if (select) sync(group);
  };

  document.addEventListener('input', event => {
    const input = event.target.closest('[data-phone-digits]');
    if (input) input.value = digits(input.value).slice(0, input.maxLength || 15);
  });
  document.addEventListener('change', event => {
    const select = event.target.closest('[data-phone-prefix]');
    if (select) sync(select.closest('[data-phone-group]'));
  });
  document.querySelectorAll('[data-phone-group]').forEach(setup);
  window.TelefonoUI = { rule, pattern, optionsHTML, split, setup, digits, valid };
})();
