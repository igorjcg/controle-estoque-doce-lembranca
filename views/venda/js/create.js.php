(() => {
  const form = document.getElementById('form-vender');
  if (!form) return;

  const { ler, moeda } = window.Doce;
  const total = form.querySelector('.js-total');
  const sugestao = form.querySelector('.js-sugestao');
  if (!total) return;

  const atualizar = () => {
    const preco = Number(form.querySelector('.js-receita').selectedOptions[0]?.dataset.preco) || 0;
    const quantas = ler(form.querySelector('.js-quantidade').value, true);
    const valor = preco * quantas;
    total.placeholder = valor > 0 ? moeda(valor).replace(/^R\$\s*/, '') : '';
    sugestao.hidden = !(valor > 0) || total.value !== '';
    sugestao.textContent = `${quantas} × ${moeda(preco)} = ${moeda(valor)}. Se recebeu outro valor, escreva acima.`;
  };

  form.addEventListener('input', atualizar);
  form.addEventListener('change', atualizar);
  atualizar();
})();
