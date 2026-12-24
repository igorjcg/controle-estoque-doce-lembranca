(() => {
  const campo = document.querySelector('.js-cliente');
  const aviso = document.querySelector('.js-cliente-novo');
  if (!campo || !aviso) return;

  const { chave } = window.Doce;
  const nomes = new Set([...campo.list.options].map((o) => chave(o.value)));

  const atualizar = () => {
    const nome = chave(campo.value);
    aviso.hidden = nome === '' || nomes.has(nome) || document.getElementById(campo.id.replace(/cliente$/, 'mesma_pessoa')) !== null;
  };

  campo.addEventListener('input', atualizar);
  atualizar();
})();
