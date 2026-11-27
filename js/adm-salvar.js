/**
 * Envia as gravações das telas de administração para adm/salvar.php.
 *
 *   admSalvar('artigo.salvar', { titulo: '...' }, { capa: arquivo })
 *     .then(r => location.href = r.redirecionar)
 *
 * Resolve com a resposta ({ ok, id, redirecionar }) ou rejeita com Error(mensagem para o usuário).
 */
(function () {
    const token = document.currentScript ? document.currentScript.dataset.token : '';

    window.admSalvar = async function (acao, dados, arquivos = {}) {
        const corpo = new FormData();
        corpo.append('acao', acao);
        corpo.append('token', token);
        corpo.append('dados', JSON.stringify(dados || {}));
        Object.entries(arquivos).forEach(([campo, arquivo]) => {
            if (arquivo) corpo.append(campo, arquivo);
        });

        let resposta;
        try {
            resposta = await fetch('../adm/salvar.php', { method: 'POST', body: corpo, credentials: 'same-origin' });
        } catch (e) {
            throw new Error('Sem conexão com o servidor. Tente de novo.');
        }
        let json = null;
        try { json = await resposta.json(); } catch (e) { /* resposta não é JSON */ }
        if (!resposta.ok || !json || !json.ok) {
            throw new Error((json && json.erro) || 'Não foi possível salvar agora. Tente de novo.');
        }
        return json;
    };

    /**
     * Converte as perguntas do editor (exercício e prova) para o formato de adm/salvar.php.
     * Imagens novas vão como arquivos "imagem_0", "imagem_1"...; as já salvas, pelo caminho.
     */
    window.admPerguntasParaEnvio = function (perguntas) {
        const arquivos = {};
        const lista = perguntas.map((p, i) => {
            const item = {
                id_questao: p.id_questao || null,
                fonte: p.fonte || '',
                enunciado: p.enunciado || '',
                alternativas: p.alternativas.map(a => a.texto),
                correta: p.alternativas.findIndex(a => a.id === p.corretaId),
                explicacao: p.explicacao || '',
                referencia: p.referencia || '',
                imagem: p.imagem && !p.imagem.arquivo ? p.imagem.url : null
            };
            if (p.imagem && p.imagem.arquivo) {
                item.arquivo = 'imagem_' + i;
                arquivos[item.arquivo] = p.imagem.arquivo;
            }
            return item;
        });
        return { lista, arquivos };
    };

    /** Desabilita os botões do formulário enquanto salva e mostra o erro, se houver. */
    window.admEnviar = async function (botoes, acao, dados, arquivos) {
        const lista = Array.from(botoes || []).filter(Boolean);
        lista.forEach(b => { b.disabled = true; b.dataset.textoOriginal ??= b.innerHTML; });
        try {
            return await window.admSalvar(acao, dados, arquivos);
        } catch (erro) {
            Modal.erro(erro.message, { titulo: 'Não foi possível concluir' });
            throw erro;
        } finally {
            lista.forEach(b => { b.disabled = false; });
        }
    };
})();
