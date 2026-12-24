(() => {
  const form = document.getElementById('form-movimento');
  if (!form) return;

  const { ler, numero, chave, quantidade: comUnidade } = window.Doce;
  const conhecidos = new Map(JSON.parse(form.dataset.ingredientes).map((i) => [chave(i.nome), i]));
  const VALE = { g: ['g', 1], kg: ['g', 1000], ml: ['ml', 1], L: ['ml', 1000], un: ['un', 1] };
  const $ = (seletor) => form.querySelector(seletor);
  const nome = $('.js-nome');
  const unidade = $('.js-unidade');
  const medidaInicial = unidade.value;
  let medidaEscolhida = Boolean($('.js-quantidade')?.value || $('.js-cada')?.value);

  const lerNaMedida = (texto) => ler(texto, ['g', 'ml', 'un'].includes(unidade.value));
  const emPacotes = () => Boolean($('.js-cada')) && !$('.js-pacotes').hidden;

  const atualizar = () => {
    const conhecido = conhecidos.get(chave(nome.value));

    // Só as medidas que servem para o ingrediente.
    [...unidade.options].forEach((o) => {
      o.hidden = o.disabled = Boolean(conhecido) && VALE[o.value][0] !== conhecido.sigla;
    });
    const padrao = conhecido?.medida || { g: 'kg', ml: 'L', un: 'un' }[conhecido?.sigla];
    if (padrao && (!medidaEscolhida || unidade.selectedOptions[0].disabled)) unidade.value = padrao;
    // Ingrediente novo não herda a medida do que estava escrito antes.
    else if (!conhecido && !medidaEscolhida) unidade.value = medidaInicial;

    const ultima = $('.js-ultima');
    if (ultima) {
      ultima.hidden = !conhecido?.quanto;
      if (conhecido?.quanto) {
        const texto = conhecido.pacotes > 1
          ? `${conhecido.pacotes} pacotes de ${conhecido.quanto} ${conhecido.medida}`
          : `${conhecido.quanto} ${conhecido.medida}`;
        $('.js-repetir').textContent = `Igual à última vez: ${texto}`;
      }
    }

    const quantidade = emPacotes()
      ? ler($('.js-n').value, true) * lerNaMedida($('.js-cada').value)
      : lerNaMedida($('.js-quantidade').value);
    const [base, fator] = VALE[unidade.value];
    const total = quantidade * fator;
    const conversao = $('.js-conversao');
    conversao.hidden = !(total > 0);
    const grande = base === 'un' || total < 1000 ? '' : ` (${comUnidade(total, base)})`;
    conversao.textContent = `= ${numero(total)} ${base === 'un' ? 'unidades' : base}${grande}`;
  };

  const mostrarPacotes = (sim) => {
    form.querySelectorAll('.js-pacotes').forEach((el) => { el.hidden = !sim; });
    $('.js-direto').hidden = sim;
    if (sim) {
      $('.js-quantidade').value = '';
      $('.js-n').value ||= '1';
    }
    else { $('.js-n').value = ''; $('.js-cada').value = ''; }
    $('.js-alternar').textContent = sim ? 'Digitar o total de uma vez' : 'Comprei em pacotes';
  };

  form.addEventListener('click', (event) => {
    if (event.target.closest('.js-alternar')) {
      mostrarPacotes($('.js-pacotes').hidden);
      atualizar();
      return;
    }
    if (!event.target.closest('.js-repetir')) return;
    const u = conhecidos.get(chave(nome.value));
    unidade.value = u.medida;
    medidaEscolhida = true;
    // "Estragou" não tem pacotes.
    if ($('.js-cada')) {
      mostrarPacotes(true);
      $('.js-n').value = u.pacotes > 1 ? u.pacotes : 1;
      $('.js-cada').value = u.quanto;
    } else {
      $('.js-quantidade').value = u.quanto;
    }
    atualizar();
  });

  // 'input' chega antes do ajuste automático do formulário; em 'change' a escolha seria desfeita.
  unidade.addEventListener('input', () => { medidaEscolhida = true; });
  form.addEventListener('input', atualizar);
  form.addEventListener('change', atualizar);
  atualizar();
})();
