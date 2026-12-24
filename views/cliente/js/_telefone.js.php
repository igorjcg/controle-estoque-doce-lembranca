(() => {
  const campo = document.querySelector('.js-telefone');
  if (!campo) return;

  // (11) 98888-7777 ou (11) 3333-4444; o que não é número não entra.
  const mascarar = () => {
    const n = campo.value.replace(/\D/g, '').slice(0, 11);
    const corte = n.length > 10 ? 7 : 6;
    let texto = n.length > 2 ? `(${n.slice(0, 2)}) ${n.slice(2, corte)}` : n;
    if (n.length > corte) texto += `-${n.slice(corte)}`;
    campo.value = texto;
  };

  campo.addEventListener('input', mascarar);
})();
