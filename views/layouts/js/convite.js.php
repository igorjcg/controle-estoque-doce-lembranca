// "Chamar outra pessoa": gera o link de cadastro e deixa copiar.
(() => {
    const botoesConvite = document.querySelectorAll('.js-gerar-convite');
    const modalConvite = document.getElementById('convite-usuario-modal');
    const campoConvite = document.getElementById('convite-usuario-link');
    const botaoCopiarConvite = document.getElementById('copiar-convite-usuario');

    if (botoesConvite.length && modalConvite && campoConvite && botaoCopiarConvite) {
        botoesConvite.forEach((botao) => botao.addEventListener('click', async (event) => {
            event.preventDefault();

            try {
                const response = await fetch(botao.dataset.url, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-Token': yii.getCsrfToken(),
                    },
                });
                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'Não foi possível gerar o convite.');
                }

                campoConvite.value = data.link;
                // Só agora: o Yii cria a janela depois que este script roda, e vale a última.
                bootstrap.Modal.getOrCreateInstance(modalConvite).show();
            } catch (error) {
                window.alert(error.message);
            }
        }));

        botaoCopiarConvite.addEventListener('click', async () => {
            if (!campoConvite.value) {
                return;
            }

            campoConvite.focus();
            campoConvite.select();

            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(campoConvite.value);
                } else {
                    const copiou = document.execCommand('copy');
                    if (!copiou) {
                        throw new Error('Falha ao copiar o link.');
                    }
                }
            } catch (error) {
                const copiou = document.execCommand('copy');
                if (!copiou) {
                    window.alert('Não foi possível copiar o link automaticamente. Use Ctrl+C.');
                }
            }
        });

        modalConvite.addEventListener('shown.bs.modal', () => {
            campoConvite.focus();
            campoConvite.select();
        });
    }
})();
