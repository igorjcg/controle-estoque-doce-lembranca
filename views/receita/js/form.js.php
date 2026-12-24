(() => {
  const form = document.getElementById('form-receita');
  if (!form) return;

  const { ler, moeda, numero, chave, quantidade: comUnidade } = window.Doce;
  const itens = document.getElementById('itens');
  const COLHERES = { colher: 1, xicara: 16 };
  let proximo = 1000; // índices das linhas novas, sem repetir os do servidor

  const conhecidos = new Map(JSON.parse(form.dataset.ingredientes).map((i) => [chave(i.nome), i]));

  const lerQtd = (texto) => {
    const fracao = texto.trim().match(/^(?:(\d+)\s+)?(\d+)\s*\/\s*([1-9]\d*)$/);
    return fracao ? Number(fracao[1] || 0) + fracao[2] / fracao[3] : ler(texto, true);
  };

  const atualizar = () => {
    let total = 0;
    let usados = 0;
    const faltam = [];

    itens.querySelectorAll('.item-receita').forEach((linha) => {
      const escolhido = linha.querySelector('.js-nome').value;
      const campoNovo = linha.querySelector('.js-nome-novo');
      const digitando = escolhido === '__novo__';
      campoNovo.hidden = !digitando;
      const nome = (digitando ? campoNovo.value : escolhido).trim();
      const conhecido = conhecidos.get(chave(nome));
      const sigla = conhecido?.sigla || linha.querySelector('.js-unidade-nova').value;
      const medida = linha.querySelector('.js-medida');
      const campoQtd = linha.querySelector('.js-qtd');
      const gramas = linha.querySelector('.js-gramas');

      linha.querySelector('.js-novo').hidden = !nome || Boolean(conhecido);

      // Contado por unidade não tem colher nem xícara.
      medida.options[0].textContent = sigla;
      [...medida.options].forEach((o) => { o.hidden = o.disabled = sigla === 'un' && o.value in COLHERES; });
      if (medida.selectedOptions[0].disabled) medida.value = '';

      const emColher = medida.value in COLHERES;
      linha.querySelector('.js-colher').hidden = !emColher;
      linha.querySelector('.js-sigla-colher').textContent = sigla;
      if (gramas.dataset.de !== chave(nome) && !gramas.dataset.manual) {
        gramas.value = numero(conhecido?.colher || 15);
        gramas.dataset.de = chave(nome);
      }

      campoQtd.disabled = medida.value === 'gosto';
      if (campoQtd.disabled) campoQtd.value = '';

      let quantidade = lerQtd(campoQtd.value);
      if (emColher) quantidade *= ler(gramas.value) * COLHERES[medida.value];

      const conversao = linha.querySelector('.js-conversao');
      conversao.hidden = !(quantidade > 0 && (emColher || (quantidade >= 1000 && sigla !== 'un')));
      conversao.textContent = `= ${numero(quantidade)} ${sigla}`
        + (quantidade >= 1000 && sigla !== 'un' ? ` (${comUnidade(quantidade, sigla)})` : '');

      if (!nome || !(quantidade > 0)) return;
      usados += 1;
      if (conhecido?.custo > 0) total += quantidade * conhecido.custo;
      else faltam.push(nome);
    });

    const caixa = document.getElementById('custo-receita');
    const saem = ler(document.getElementById('receita-rendimento').value, true);
    caixa.hidden = usados === 0;
    caixa.textContent = '';
    const frase = (texto, classe) => {
      const p = document.createElement('p');
      p.textContent = texto;
      if (classe) p.className = classe;
      caixa.append(p);
    };
    if (total > 0 && !faltam.length) {
      frase(`Custa ${moeda(total)}${saem > 0 ? ` · ${moeda(total / saem)} cada` : ''}`, 'custo-total');
    }
    if (faltam.length) {
      const resto = total > 0 ? ` O resto soma ${moeda(total)}.` : '';
      frase(`Custo incompleto: falta o preço de ${faltam.join(', ')}.${resto}`, 'custo-falta');
    }
  };

  const adicionar = () => {
    const molde = document.createElement('template');
    molde.innerHTML = document.getElementById('modelo-item').innerHTML.trim().replaceAll('__N__', proximo++);
    const linha = molde.content.firstElementChild;
    itens.append(linha);
    atualizar();
    linha.querySelector('.js-nome').focus();
  };

  form.addEventListener('click', (event) => {
    if (event.target.closest('#add-item')) {
      adicionar();
      return;
    }
    const tirar = event.target.closest('.js-tirar');
    if (!tirar) return;
    const linha = tirar.closest('.item-receita');
    if (itens.children.length > 1) linha.remove();
    else linha.querySelectorAll('input, .js-nome').forEach((campo) => { campo.value = ''; });
    atualizar();
  });

  // Enter no teclado do celular avança, em vez de salvar a receita pela metade.
  form.addEventListener('keydown', (event) => {
    if (event.key !== 'Enter' || event.target.tagName !== 'INPUT') return;
    event.preventDefault();
    const linha = event.target.closest('.item-receita');
    if (!linha) return;
    if (event.target.classList.contains('js-nome-novo')) linha.querySelector('.js-qtd').focus();
    else if (linha === itens.lastElementChild) adicionar();
    else linha.nextElementSibling.querySelector('.js-nome').focus();
  });

  form.addEventListener('input', (event) => {
    if (event.target.classList.contains('js-gramas')) event.target.dataset.manual = '1';
    atualizar();
  });
  form.addEventListener('change', atualizar);
  atualizar();
})();
