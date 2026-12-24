(() => {
  const enviar = (url, modo) => {
    const form = document.createElement('form');
    form.method = 'post';
    form.action = url;
    const campos = { [yii.getCsrfParam()]: yii.getCsrfToken(), modo };
    Object.entries(campos).forEach(([nome, valor]) => {
      form.append(Object.assign(document.createElement('input'), { type: 'hidden', name: nome, value: valor }));
    });
    document.body.append(form);
    form.submit();
  };

  document.addEventListener('click', async (event) => {
    const botao = event.target.closest('.js-excluir-ingrediente');
    if (!botao) return;

    const { url, nome, forma, lancamentos, compras } = botao.dataset;
    const titulo = `Excluir "${nome}"?`;
    const base = { titleText: titulo, icon: 'warning', showCancelButton: true, cancelButtonText: 'Cancelar', confirmButtonColor: '#b0325c' };

    if (forma === 'bloqueado') {
      Swal.fire({ title: 'Não dá para excluir', text: `"${nome}" está em uma receita. Tire-o da receita antes.`, icon: 'info', confirmButtonColor: '#b0325c' });
      return;
    }

    if (forma === 'apagar') {
      const r = await Swal.fire({ ...base, text: 'Não há nada lançado nele.', confirmButtonText: 'Excluir' });
      if (r.isConfirmed) enviar(url, 'engano');
      return;
    }

    // Quem já saiu em receita feita só pode ser escondido.
    if (forma === 'arquivar') {
      const r = await Swal.fire({
        ...base,
        text: 'Ele já foi usado em receitas feitas, então só dá para escondê-lo. O histórico continua.',
        confirmButtonText: 'Não uso mais',
      });
      if (r.isConfirmed) enviar(url, 'arquivar');
      return;
    }

    const quantos = Number(lancamentos) === 1 ? '1 lançamento' : `${lancamentos} lançamentos`;
    const gasto = compras ? ` (${compras} em compras)` : '';

    const r = await Swal.fire({
      ...base,
      html: `<p>Ele tem ${quantos}${gasto}.</p>
        <p class="text-start mb-1"><strong>Cadastrei por engano:</strong> apaga o ingrediente e os lançamentos; o valor sai do caixa.</p>
        <p class="text-start mb-0"><strong>Não uso mais:</strong> esconde o ingrediente; histórico e gasto continuam.</p>`,
      confirmButtonText: 'Cadastrei por engano',
      showDenyButton: true,
      denyButtonText: 'Não uso mais',
      denyButtonColor: '#8f6a50',
    });
    if (r.isConfirmed) enviar(url, 'engano');
    else if (r.isDenied) enviar(url, 'arquivar');
  });
})();
