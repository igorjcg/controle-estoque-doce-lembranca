(() => {
  const form = document.getElementById('form-encomenda');
  if (!form) return;

  const marca = form.querySelector('.js-tem-sinal');
  const campos = form.querySelector('.js-sinal');
  const atualizar = () => { campos.hidden = !marca.checked; };

  marca.addEventListener('change', atualizar);
  atualizar();
})();
