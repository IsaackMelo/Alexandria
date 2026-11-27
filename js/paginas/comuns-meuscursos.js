        (() => {
            const modal = document.getElementById('modalValidacao');
            const titulo = document.getElementById('tituloValidacao');
            const texto = document.getElementById('textoValidacao');
            const cursoSelecionado = document.getElementById('cursoSelecionado');
            const botaoIniciar = document.getElementById('botaoIniciar');
            let linkAtual = '';

            function abrirModal(card) {
                const nomeCurso = card.querySelector('.titulo-curso')?.textContent.trim() || 'este curso';
                const progresso = Number(card.dataset.progresso || 0);
                const comecar = progresso === 0;

                linkAtual = card.dataset.link || '';
                titulo.textContent = comecar ? 'Quer começar esse curso?' : 'Quer continuar esse curso?';
                texto.textContent = comecar ? 'Você está prestes a começar o curso' : 'Você está prestes a continuar o curso';
                botaoIniciar.textContent = comecar ? 'Começar curso' : 'Continuar curso';
                cursoSelecionado.textContent = `${nomeCurso}.`;

                Modal.abrir(modal); // modal padrão: fecha pelo X, Cancelar, Esc ou clicando fora
            }

            document.querySelectorAll('.cartao-curso').forEach((card) => {
                card.setAttribute('tabindex', '0');
                card.setAttribute('role', 'button');
                card.addEventListener('click', () => abrirModal(card));
                card.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        abrirModal(card);
                    }
                });
            });

            botaoIniciar.addEventListener('click', () => {
                if (linkAtual) window.location.href = linkAtual;
            });
        })();
    
