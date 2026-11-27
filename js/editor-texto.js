/**
 * Editor de texto rico padrão da Alexandria (o mesmo visual e as mesmas funções do editor de artigos).
 *
 *   <div class="rte-box" data-editor-texto data-campo="idDoCampoOculto"> ...barra...
 *       <div class="rte-conteudo" contenteditable="true" data-placeholder="..."></div>
 *       <div class="rte-rodape"><span class="rte-contador">0 palavras</span></div>
 *   </div>
 *
 * O HTML do texto vai para o campo oculto indicado em data-campo a cada mudança.
 */
(function () {
    function iniciar(caixa) {
        const conteudo = caixa.querySelector('.rte-conteudo');
        const campoOculto = caixa.dataset.campo ? document.getElementById(caixa.dataset.campo) : null;
        const contador = caixa.querySelector('.rte-contador');
        const painelMais = caixa.querySelector('.rte-mais-painel');
        const botaoMais = caixa.querySelector('[data-acao="mais"]');
        if (!conteudo) return;

        let intervaloSelecao = null;
        let historico = [conteudo.innerHTML];
        let indiceHistorico = 0;
        let temporizador = null;

        function salvarSelecao() {
            const sel = window.getSelection();
            if (sel.rangeCount > 0 && conteudo.contains(sel.anchorNode)) intervaloSelecao = sel.getRangeAt(0);
        }
        function restaurarSelecao() {
            const sel = window.getSelection();
            sel.removeAllRanges();
            if (intervaloSelecao) sel.addRange(intervaloSelecao);
        }
        function empilharHistorico() {
            if (conteudo.innerHTML === historico[indiceHistorico]) return;
            historico = historico.slice(0, indiceHistorico + 1);
            historico.push(conteudo.innerHTML);
            indiceHistorico = historico.length - 1;
        }
        function dentroDeCitacao() {
            let no = window.getSelection() && window.getSelection().anchorNode;
            while (no && no !== conteudo) {
                if (no.nodeName === 'BLOCKQUOTE') return true;
                no = no.parentNode;
            }
            return false;
        }
        function corParaHex(cor) {
            if (!cor) return null;
            cor = String(cor).trim();
            if (cor[0] === '#') {
                return cor.length === 4 ? '#' + cor[1] + cor[1] + cor[2] + cor[2] + cor[3] + cor[3] : cor.toLowerCase();
            }
            const m = cor.match(/rgba?\((\d+)[,\s]+(\d+)[,\s]+(\d+)/i);
            return m ? '#' + [m[1], m[2], m[3]].map(n => Number(n).toString(16).padStart(2, '0')).join('') : null;
        }
        function sincronizarSeletores() {
            const fonte = caixa.querySelector('.rte-fonte');
            const tamanho = caixa.querySelector('.rte-tamanho');
            const corTexto = caixa.querySelector('.rte-cor-texto');
            const corDestaque = caixa.querySelector('.rte-cor-destaque');
            try {
                const atual = (document.queryCommandValue('fontName') || '').replace(/["']/g, '').split(',')[0].trim().toLowerCase();
                const opcao = fonte && [...fonte.options].find(o => o.value.replace(/["']/g, '').split(',')[0].trim().toLowerCase() === atual);
                if (opcao) fonte.value = opcao.value;
            } catch (e) {}
            try {
                const valor = String(document.queryCommandValue('fontSize') || '');
                if (tamanho && [...tamanho.options].some(o => o.value === valor)) tamanho.value = valor;
            } catch (e) {}
            try {
                const hex = corParaHex(document.queryCommandValue('foreColor'));
                if (hex && corTexto) corTexto.value = hex;
            } catch (e) {}
            try {
                const fundo = corParaHex(document.queryCommandValue('hiliteColor') || document.queryCommandValue('backColor'));
                if (fundo && fundo !== '#000000' && corDestaque) corDestaque.value = fundo;
            } catch (e) {}
            const botaoCitacao = caixa.querySelector('[data-acao="citacao"]');
            if (botaoCitacao) botaoCitacao.classList.toggle('ativo', dentroDeCitacao());
        }
        function atualizarEstadoBotoes() {
            caixa.querySelectorAll('[data-cmd]').forEach(btn => {
                try { btn.classList.toggle('ativo', document.queryCommandState(btn.dataset.cmd)); } catch (e) {}
            });
            sincronizarSeletores();
        }
        function sincronizar() {
            const texto = conteudo.innerText.trim();
            const palavras = texto.length ? texto.split(/\s+/).length : 0;
            if (contador) contador.textContent = palavras + (palavras === 1 ? ' palavra' : ' palavras');
            if (campoOculto) campoOculto.value = conteudo.innerHTML;
            caixa.dispatchEvent(new CustomEvent('editor-texto:mudou', { bubbles: true }));
        }
        function executar(cmd, valor = null) {
            conteudo.focus();
            restaurarSelecao();
            document.execCommand(cmd, false, valor);
            empilharHistorico();
            atualizarEstadoBotoes();
            sincronizar();
        }
        function desfazer() {
            if (indiceHistorico > 0) { indiceHistorico--; conteudo.innerHTML = historico[indiceHistorico]; sincronizar(); }
        }
        function refazer() {
            if (indiceHistorico < historico.length - 1) { indiceHistorico++; conteudo.innerHTML = historico[indiceHistorico]; sincronizar(); }
        }
        const ao = (seletor, evento, fn) => { const el = caixa.querySelector(seletor); if (el) el.addEventListener(evento, fn); };

        document.addEventListener('selectionchange', () => {
            if (conteudo.contains(document.getSelection().anchorNode)) atualizarEstadoBotoes();
        });
        conteudo.addEventListener('focus', () => caixa.classList.add('focado'));
        conteudo.addEventListener('blur', () => caixa.classList.remove('focado'));
        conteudo.addEventListener('mouseup', salvarSelecao);
        conteudo.addEventListener('keyup', () => { salvarSelecao(); atualizarEstadoBotoes(); });
        conteudo.addEventListener('input', () => {
            sincronizar();
            clearTimeout(temporizador);
            temporizador = setTimeout(empilharHistorico, 500);
        });

        caixa.querySelectorAll('[data-cmd]').forEach(btn => btn.addEventListener('click', () => executar(btn.dataset.cmd)));
        ao('[data-acao="limpar"]', 'click', () => executar('removeFormat'));
        ao('[data-acao="citacao"]', 'click', () => {
            conteudo.focus();
            restaurarSelecao();
            executar('formatBlock', dentroDeCitacao() ? 'p' : 'blockquote');
        });
        ao('[data-acao="desfazer"]', 'click', desfazer);
        ao('[data-acao="refazer"]', 'click', refazer);
        ao('[data-acao="link"]', 'click', () => {
            salvarSelecao();
            const url = prompt('Cole o link:');
            if (!url) return;
            executar('createLink', /^https?:\/\//i.test(url) ? url : 'https://' + url);
        });
        ao('[data-acao="imagem"]', 'click', () => {
            const input = document.createElement('input');
            input.type = 'file';
            input.accept = 'image/*';
            input.onchange = e => {
                const arquivo = e.target.files[0];
                if (!arquivo) return;
                const leitor = new FileReader();
                leitor.onload = ev => executar('insertImage', ev.target.result);
                leitor.readAsDataURL(arquivo);
            };
            input.click();
        });
        ao('.rte-fonte', 'change', function () { executar('fontName', this.value); });
        ao('.rte-tamanho', 'change', function () { executar('fontSize', this.value); });
        ao('.rte-cor-texto', 'input', function () { executar('foreColor', this.value); });
        ao('.rte-cor-destaque', 'input', function () { executar('hiliteColor', this.value); });

        if (botaoMais && painelMais) {
            botaoMais.addEventListener('click', e => { e.stopPropagation(); painelMais.classList.toggle('mostrar'); });
            document.addEventListener('click', e => { if (!caixa.contains(e.target)) painelMais.classList.remove('mostrar'); });
        }

        caixa.sincronizarEditor = sincronizar;
        sincronizar();
    }

    document.querySelectorAll('.rte-box[data-editor-texto]').forEach(iniciar);
})();
