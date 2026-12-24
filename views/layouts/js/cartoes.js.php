(() => {
  // No celular as grades viram cartões; cada célula leva o nome da coluna.
  const rotular = () => {
    document.querySelectorAll('table.tabela-cartoes').forEach((tabela) => {
      const titulos = [...tabela.querySelectorAll('thead tr:first-child th')].map((th) => th.textContent.trim());
      tabela.querySelectorAll('tbody tr').forEach((linha) => {
        [...linha.children].forEach((celula, i) => {
          if (!celula.hasAttribute('data-label') && celula.colSpan === 1) {
            celula.setAttribute('data-label', titulos[i] || '');
          }
        });
      });
    });
  };

  // Só na largura de cartão (mesmo corte do CSS). Botões e links seguem fazendo o que já fazem.
  document.addEventListener('click', (event) => {
    const linha = event.target.closest('table.tabela-cartoes tr[data-editar]');
    if (!linha || event.target.closest('a, button, input, select, label')) return;
    if (window.matchMedia('(max-width: 767.98px)').matches) {
      window.location.href = linha.dataset.editar;
    }
  });

  // Filtro rápido: esconde as linhas que não têm o texto digitado.
  document.addEventListener('input', (event) => {
    const campo = event.target.closest('input[data-filtra]');
    if (!campo) return;
    const { chave } = window.Doce;
    const termo = chave(campo.value);
    document.querySelectorAll(`${campo.dataset.filtra} tbody tr`).forEach((linha) => {
      linha.style.display = chave(linha.innerText).includes(termo) ? '' : 'none';
    });
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', rotular);
  } else {
    rotular();
  }
})();
