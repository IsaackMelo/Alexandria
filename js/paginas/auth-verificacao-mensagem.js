        const caixinhas = document.querySelectorAll('.input-codigo');

        caixinhas.forEach((caixinha, indice) => {

            caixinha.addEventListener('input', () => {

                if (
                    caixinha.value.length === 1 &&
                    indice < caixinhas.length - 1
                ) {
                    caixinhas[indice + 1].focus();
                }

            });

        });
    

// Colar o código inteiro na primeira caixinha preenche todas.
(() => {
    const caixinhas = document.querySelectorAll('.input-codigo');
    if (!caixinhas.length) return;
    caixinhas[0].addEventListener('paste', (evento) => {
        const digitos = (evento.clipboardData.getData('text') || '').replace(/\D/g, '');
        if (digitos.length < 2) return;
        evento.preventDefault();
        caixinhas.forEach((caixinha, i) => { caixinha.value = digitos[i] || ''; });
        caixinhas[Math.min(digitos.length, caixinhas.length) - 1].focus();
    });
})();

// Contagem regressiva do "Reenviar código".
(() => {
    const botao = document.getElementById('botaoReenviar');
    if (!botao) return;
    let restante = Number(botao.dataset.espera || 0);
    if (restante <= 0) return;

    const timer = setInterval(() => {
        restante -= 1;
        if (restante <= 0) {
            clearInterval(timer);
            botao.disabled = false;
            botao.textContent = 'Reenviar código';
            return;
        }
        botao.textContent = 'Reenviar código em ' + restante + 's';
    }, 1000);
})();
