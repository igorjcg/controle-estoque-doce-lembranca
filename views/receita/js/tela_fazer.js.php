(() => {
  const form = document.getElementById('form-fazer');
  if (!form) return;

  const itens = JSON.parse(form.dataset.consumo || '[]');
  const porReceita = Number(form.dataset.porReceita) || 0;
  const { numero, quantidade: comUnidade } = window.Doce;
  const campo = form.querySelector('.js-vezes');
  const sairam = form.querySelector('.js-sairam');

  // Aceita "0,5", "1/2" e "1 1/2", como o servidor.
  const lerVezes = (texto) => texto.trim().replace(',', '.').split(/\s+/).reduce((soma, parte) => {
    const [a, b] = parte.split('/');
    return soma + (b === undefined ? Number(a) : Number(a) / Number(b));
  }, 0) || 0;

  const inicial = { vezes: lerVezes(campo.value), sairam: sairam.value };

  const atualizar = () => {
    const vezes = Math.max(0, lerVezes(campo.value));
    const previsto = porReceita * vezes;
    const texto = form.querySelector('.js-previsto');
    texto.hidden = !(previsto > 0);
    texto.textContent = `${numero(vezes)} ${vezes === 1 ? 'receita' : 'receitas'} = ${numero(previsto)} unidades. Se saiu outra quantidade, escreva acima.`;
    sairam.placeholder = previsto > 0 ? numero(previsto) : '';
    // Corrigindo, "saíram" acompanha as vezes enquanto não for escrito à mão.
    if (inicial.sairam && inicial.vezes > 0 && !sairam.dataset.mexido) {
      const feitas = Number(inicial.sairam.replace(',', '.'));
      sairam.value = vezes === inicial.vezes ? inicial.sairam : numero(feitas * vezes / inicial.vezes);
    }

    const linhas = itens.map((item) => {
      let precisa = item.qtd * vezes;
      if (item.contado && precisa > 0) precisa = Math.max(1, Math.round(precisa));
      const pouco = precisa > item.estoque + 1e-6;
      const li = document.createElement('li');
      li.classList.toggle('negativo', pouco);
      li.append(
        Object.assign(document.createElement('span'), { textContent: item.nome }),
        Object.assign(document.createElement('span'), {
          textContent: comUnidade(precisa, item.sigla) + (pouco ? ` (só há ${comUnidade(Math.max(0, item.estoque), item.sigla)})` : ''),
        }),
      );
      return li;
    });
    form.querySelector('.js-consumo').replaceChildren(...linhas);
  };

  sairam.addEventListener('input', () => { sairam.dataset.mexido = '1'; });
  form.addEventListener('input', atualizar);
  atualizar();
})();
