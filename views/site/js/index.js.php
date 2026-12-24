(() => {
  const quadro = document.querySelector('.js-chegando');
  if (!quadro) return;

  // Fechada só por hoje, neste aparelho: amanhã a data guardada já não bate.
  const { hoje } = quadro.dataset;
  const chave = (linha) => `encomenda-fechada-${linha.dataset.id}`;
  const esconder = (linha) => {
    linha.hidden = true;
    linha.classList.remove('js-encomenda');
    quadro.hidden = !quadro.querySelector('.js-encomenda');
  };

  quadro.querySelectorAll('.js-encomenda').forEach((linha) => {
    if (localStorage.getItem(chave(linha)) === hoje) esconder(linha);
  });

  quadro.addEventListener('click', (event) => {
    const linha = event.target.closest('.js-fechar')?.closest('li');
    if (!linha) return;
    localStorage.setItem(chave(linha), hoje);
    esconder(linha);
  });
})();
