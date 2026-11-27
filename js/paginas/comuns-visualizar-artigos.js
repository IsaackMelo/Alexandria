(() => {
    const listaArtigos = document.getElementById('listaArtigos');
    if (!listaArtigos) return;

    const campoBusca = document.getElementById('campoBusca');
    const avisoSemResultados = document.getElementById('avisoSemResultados');

    function normalizar(texto) {
        return texto.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
    }

    function aplicarBusca() {
        const termo = normalizar(campoBusca.value);
        const cards = [...listaArtigos.querySelectorAll('.artigo-card')];
        let algumVisivel = false;

        cards.forEach(card => {
            const visivel = termo === ''
                || normalizar(card.dataset.titulo).includes(termo)
                || normalizar(card.dataset.categoria).includes(termo);
            card.hidden = !visivel;
            if (visivel) algumVisivel = true;
        });

        avisoSemResultados.hidden = algumVisivel;
    }

    campoBusca.addEventListener('input', aplicarBusca);

    // Remoção (só ADM, que carrega js/modal.js e js/adm-salvar.js): confirma no modal padrão e apaga do banco.
    if (window.Modal && window.admEnviar) {
        listaArtigos.addEventListener('click', (event) => {
            const botao = event.target.closest('.btn-remover-item');
            if (!botao) return;
            const card = botao.closest('.artigo-card');
            Modal.confirmar('O artigo "' + (botao.dataset.titulo || '') + '" deixará de aparecer no site e para os alunos. Essa ação não pode ser desfeita.',
                { titulo: 'Remover artigo?', textoConfirmar: 'Remover artigo', perigo: true })
                .then(ok => {
                    if (!ok) return;
                    admEnviar([botao], 'artigo.excluir', { id: botao.dataset.id })
                        .then(() => {
                            card.dataset.removendo = 'true';
                            setTimeout(() => { card.remove(); aplicarBusca(); }, 200);
                        })
                        .catch(() => {});
                });
        });
    }
})();
