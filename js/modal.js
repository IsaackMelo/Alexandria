/**
 * Modal padrão da Alexandria (substitui alert() e confirm() e é a base de todos os modais do site).
 *
 * Mensagens prontas (devolvem uma Promise que resolve quando a pessoa fecha):
 *   Modal.sucesso('Curso salvo com sucesso.').then(() => location.href = '...');
 *   Modal.aviso('Preencha o título.');
 *   Modal.erro('Não foi possível salvar agora.');
 *   Modal.confirmar('Excluir o curso?', { titulo: 'Excluir curso', textoConfirmar: 'Excluir', perigo: true })
 *       .then(ok => { if (ok) ... });
 *
 * Modal escrito no HTML (mesma aparência), com a estrutura:
 *   <div class="alx-modal" id="meuModal" role="dialog" aria-modal="true" aria-labelledby="meuModalTitulo" hidden>
 *     <div class="alx-modal-caixa">
 *       <button type="button" class="alx-modal-fechar" data-modal-fechar aria-label="Fechar"><i class="fa-solid fa-xmark"></i></button>
 *       <div class="alx-modal-icone"><i class="fa-solid fa-trash"></i></div>
 *       <h2 class="alx-modal-titulo" id="meuModalTitulo">Título</h2>
 *       <div class="alx-modal-texto">Texto</div>
 *       <div class="alx-modal-acoes">
 *         <button type="button" class="alx-botao alx-botao-secundario" data-modal-fechar>Cancelar</button>
 *         <button type="button" class="alx-botao alx-botao-perigo">Excluir</button>
 *       </div>
 *     </div>
 *   </div>
 *   Modal.abrir('meuModal');  Modal.fechar('meuModal');
 *   Variações da caixa: alx-modal--sucesso, --aviso, --erro, --perigo, --info (cor do ícone).
 *   Fecha pelo X, por botões com data-modal-fechar, pela tecla Esc e clicando fora
 *   (data-modal-fixo no .alx-modal impede fechar clicando fora e com Esc).
 */
(function () {
    'use strict';

    // O CSS vem junto: carrega estilo/modal.css a partir do endereço deste script.
    const script = document.currentScript;
    if (script && !document.querySelector('link[data-alx-modal]')) {
        const link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = new URL('../estilo/modal.css', script.src).href + (script.src.includes('?v=') ? '?v=' + script.src.split('?v=')[1] : '');
        link.dataset.alxModal = '';
        document.head.appendChild(link);
    }

    const ICONES = {
        sucesso: 'fa-solid fa-circle-check',
        aviso:   'fa-solid fa-triangle-exclamation',
        erro:    'fa-solid fa-circle-xmark',
        perigo:  'fa-solid fa-trash-can',
        info:    'fa-solid fa-circle-info',
    };
    const TITULOS = { sucesso: 'Tudo certo', aviso: 'Atenção', erro: 'Algo deu errado', perigo: 'Tem certeza?', info: 'Aviso' };

    const pilha = []; // modais abertos (o último recebe Esc e o foco)
    let contador = 0;

    function elementoDe(alvo) {
        return typeof alvo === 'string' ? document.getElementById(alvo) : alvo;
    }

    function focaveis(caixa) {
        return Array.from(caixa.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'))
            .filter(el => el.offsetParent !== null);
    }

    function abrir(alvo, opcoes = {}) {
        const modal = elementoDe(alvo);
        if (!modal || modal.classList.contains('aberto')) return modal;
        modal._alxRetornoFoco = document.activeElement;
        modal._alxAoFechar = opcoes.aoFechar || null;
        modal.hidden = false;
        // força o navegador a aplicar o estado inicial antes da animação
        void modal.offsetWidth;
        modal.classList.add('aberto');
        pilha.push(modal);
        document.body.classList.add('alx-modal-aberto');

        if (!modal._alxPreparado) {
            modal._alxPreparado = true;
            modal.addEventListener('click', (e) => {
                if (e.target.closest('[data-modal-fechar]')) {
                    fechar(modal, null);
                } else if (e.target === modal && !modal.hasAttribute('data-modal-fixo')) {
                    fechar(modal, null);
                }
            });
        }

        const caixa = modal.querySelector('.alx-modal-caixa') || modal;
        const alvoFoco = caixa.querySelector('[data-modal-foco]') || focaveis(caixa).find(el => !el.classList.contains('alx-modal-fechar')) || caixa;
        if (alvoFoco === caixa) caixa.setAttribute('tabindex', '-1');
        setTimeout(() => alvoFoco.focus(), 30);
        return modal;
    }

    function fechar(alvo, valor) {
        const modal = elementoDe(alvo);
        if (!modal || !modal.classList.contains('aberto')) return;
        modal.classList.remove('aberto');
        const indice = pilha.indexOf(modal);
        if (indice !== -1) pilha.splice(indice, 1);
        if (!pilha.length) document.body.classList.remove('alx-modal-aberto');

        const terminar = () => {
            modal.hidden = true;
            if (modal._alxTemporario) modal.remove();
        };
        // espera a animação de saída (com limite, para não depender do evento)
        let terminou = false;
        const uma = () => { if (!terminou) { terminou = true; terminar(); } };
        modal.addEventListener('transitionend', uma, { once: true });
        setTimeout(uma, 250);

        const retorno = modal._alxRetornoFoco;
        if (retorno && typeof retorno.focus === 'function' && document.contains(retorno)) retorno.focus();
        if (typeof modal._alxAoFechar === 'function') {
            const callback = modal._alxAoFechar;
            modal._alxAoFechar = null;
            callback(valor);
        }
    }

    document.addEventListener('keydown', (e) => {
        const modal = pilha[pilha.length - 1];
        if (!modal) return;
        if (e.key === 'Escape' && !modal.hasAttribute('data-modal-fixo')) {
            e.preventDefault();
            fechar(modal, null);
        } else if (e.key === 'Tab') {
            // mantém o foco dentro do modal
            const lista = focaveis(modal.querySelector('.alx-modal-caixa') || modal);
            if (!lista.length) return;
            const primeiro = lista[0];
            const ultimo = lista[lista.length - 1];
            if (e.shiftKey && document.activeElement === primeiro) { e.preventDefault(); ultimo.focus(); }
            else if (!e.shiftKey && document.activeElement === ultimo) { e.preventDefault(); primeiro.focus(); }
        }
    });

    /**
     * Cria e abre um modal temporário. Devolve uma Promise com o "valor" do botão clicado
     * (ou null se a pessoa fechar pelo X, Esc ou clicando fora).
     * opcoes: { tipo, titulo, mensagem, html, botoes: [{ texto, valor, estilo, foco }], fixo }
     */
    function mostrar(opcoes) {
        const tipo = opcoes.tipo || 'info';
        const id = 'alxModal' + (++contador);
        const modal = document.createElement('div');
        modal.className = 'alx-modal';
        modal.id = id;
        modal.hidden = true;
        modal.setAttribute('role', opcoes.botoes && opcoes.botoes.length > 1 ? 'alertdialog' : 'dialog');
        modal.setAttribute('aria-modal', 'true');
        modal.setAttribute('aria-labelledby', id + 'Titulo');
        modal.setAttribute('aria-describedby', id + 'Texto');
        if (opcoes.fixo) modal.setAttribute('data-modal-fixo', '');
        modal._alxTemporario = true;

        const caixa = document.createElement('div');
        caixa.className = 'alx-modal-caixa alx-modal--' + tipo;

        const botaoFechar = document.createElement('button');
        botaoFechar.type = 'button';
        botaoFechar.className = 'alx-modal-fechar';
        botaoFechar.setAttribute('data-modal-fechar', '');
        botaoFechar.setAttribute('aria-label', 'Fechar');
        botaoFechar.innerHTML = '<i class="fa-solid fa-xmark" aria-hidden="true"></i>';

        const icone = document.createElement('div');
        icone.className = 'alx-modal-icone';
        icone.innerHTML = '<i class="' + (opcoes.icone || ICONES[tipo] || ICONES.info) + '" aria-hidden="true"></i>';

        const titulo = document.createElement('h2');
        titulo.className = 'alx-modal-titulo';
        titulo.id = id + 'Titulo';
        titulo.textContent = opcoes.titulo || TITULOS[tipo] || 'Aviso';

        const texto = document.createElement('div');
        texto.className = 'alx-modal-texto';
        texto.id = id + 'Texto';
        if (opcoes.html) texto.innerHTML = opcoes.html; else texto.textContent = opcoes.mensagem || '';

        const acoes = document.createElement('div');
        acoes.className = 'alx-modal-acoes';
        const botoes = opcoes.botoes && opcoes.botoes.length ? opcoes.botoes : [{ texto: 'OK', valor: true, estilo: 'primario' }];
        botoes.forEach(b => {
            const botao = document.createElement('button');
            botao.type = 'button';
            botao.className = 'alx-botao alx-botao-' + (b.estilo || 'primario');
            botao.textContent = b.texto;
            if (b.foco) botao.setAttribute('data-modal-foco', '');
            botao.addEventListener('click', () => fechar(modal, b.valor));
            acoes.appendChild(botao);
        });

        caixa.append(botaoFechar, icone, titulo, texto, acoes);
        modal.appendChild(caixa);
        document.body.appendChild(modal);

        return new Promise(resolve => abrir(modal, { aoFechar: resolve }));
    }

    const mensagem = (tipo) => (texto, opcoes = {}) =>
        mostrar({ tipo, mensagem: texto, ...opcoes, botoes: [{ texto: opcoes.textoBotao || 'OK', valor: true, estilo: 'primario', foco: true }] });

    window.Modal = {
        abrir,
        fechar: (alvo) => fechar(alvo, null),
        mostrar,
        sucesso: mensagem('sucesso'),
        aviso:   mensagem('aviso'),
        erro:    mensagem('erro'),
        info:    mensagem('info'),
        /** Promise<boolean>: true só quando a pessoa clica no botão de confirmar. */
        confirmar(texto, opcoes = {}) {
            const perigo = !!opcoes.perigo;
            return mostrar({
                tipo: opcoes.tipo || (perigo ? 'perigo' : 'aviso'),
                titulo: opcoes.titulo || (perigo ? 'Tem certeza?' : 'Confirmar'),
                mensagem: texto,
                html: opcoes.html,
                botoes: [
                    { texto: opcoes.textoCancelar || 'Cancelar', valor: false, estilo: 'secundario', foco: perigo },
                    { texto: opcoes.textoConfirmar || 'Confirmar', valor: true, estilo: perigo ? 'perigo' : 'primario', foco: !perigo },
                ],
            }).then(valor => valor === true);
        },
    };
})();
