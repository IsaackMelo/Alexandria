(() => {
    const bloco = document.getElementById('statusPagamento');
    if (!bloco) return;

    document.querySelectorAll('.btn-copiar').forEach((botao) => {
        botao.addEventListener('click', async () => {
            const alvo = document.getElementById(botao.dataset.copiar);
            if (!alvo) return;
            const original = botao.innerHTML;
            try {
                await navigator.clipboard.writeText(alvo.value.trim());
            } catch (erro) {
                alvo.select();
                document.execCommand('copy');
            }
            botao.innerHTML = '<i class="fa-solid fa-check" aria-hidden="true"></i> Copiado';
            setTimeout(() => { botao.innerHTML = original; }, 2000);
        });
    });

    const PENDENTES = ['pending', 'in_process', 'authorized'];
    if (!PENDENTES.includes(bloco.dataset.status)) return;

    const pedido = bloco.dataset.pedido;
    const texto = document.getElementById('textoStatus');
    const botaoVerificar = document.getElementById('botaoVerificar');
    let tentativas = 0;
    let timer = null;

    async function verificar(manual) {
        try {
            const resposta = await fetch('status-pagamento.php?pedido=' + encodeURIComponent(pedido), { credentials: 'same-origin', cache: 'no-store' });
            const corpo = await resposta.json();
            if (!PENDENTES.includes(corpo.status)) {
                window.location.reload();
                return;
            }
            if (manual) texto.textContent = 'Ainda não recebemos a confirmação. ' + (corpo.mensagem || '');
        } catch (erro) {
            if (manual) texto.textContent = 'Não foi possível verificar agora. Tente de novo em instantes.';
        }
    }

    function agendar() {
        tentativas++;
        if (tentativas > 120) return;
        timer = setTimeout(async () => { await verificar(false); agendar(); }, 5000);
    }

    if (botaoVerificar) {
        botaoVerificar.addEventListener('click', () => verificar(true));
    }

    agendar();
    window.addEventListener('beforeunload', () => clearTimeout(timer));
})();
