// Leitura e formatação de números usadas pelas telas.
window.Doce = (() => {
  const reais = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
  const decimal = new Intl.NumberFormat('pt-BR', { maximumFractionDigits: 3 });

  return {
    // Compara nomes como o banco: sem diferenciar maiúsculas nem acentos.
    chave: (texto) => texto.trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''),
    // Mesma leitura do servidor: "12,50", "12.50" e, com milhar, "1.000" é mil.
    ler(texto, milhar = false) {
      let t = String(texto ?? '').trim();
      if (t.includes(',')) t = t.replace(/\./g, '').replace(',', '.');
      else if (milhar && /^[1-9]\d{0,2}(\.\d{3})+$/.test(t)) t = t.replace(/\./g, '');
      return Number(t) || 0;
    },
    moeda: (valor) => reais.format(valor),
    numero: (valor) => decimal.format(valor),
    // A partir de mil, g vira kg e ml vira L.
    quantidade(valor, sigla) {
      return valor >= 1000 && (sigla === 'g' || sigla === 'ml')
        ? `${decimal.format(valor / 1000)} ${sigla === 'g' ? 'kg' : 'L'}`
        : `${decimal.format(valor)} ${sigla}`;
    },
  };
})();

// Depois do primeiro toque em Salvar, o botão para de responder (o servidor também recusa a repetição).
document.addEventListener('submit', (event) => {
  const form = event.target;
  if (!form.querySelector('input[name="envio"]')) return;
  // Depois do envio montado, para o botão tocado ainda ir junto.
  setTimeout(() => form.querySelectorAll('[type="submit"]').forEach((b) => { b.disabled = true; }), 0);
});
// Ao voltar pela seta do navegador, os botões valem de novo.
window.addEventListener('pageshow', () => {
  document.querySelectorAll('form [type="submit"]:disabled').forEach((b) => { b.disabled = false; });
});
