        (() => {
            const RESPOSTA_PADRAO = [
                'A Alexandr.IA está indisponível agora.',
                'Tente de novo em instantes. Enquanto isso, aproveite os cursos, os artigos e o banco de questões da plataforma.'
            ];
            const PERGUNTA_SO_ARQUIVO = 'Explique o conteúdo do arquivo anexado.';
            const LIMITE_MB = { pdf: 10, imagem: 3 };

            const conteudo = document.getElementById('conteudoChat');
            const lista = document.getElementById('listaMensagens');
            const entrada = document.getElementById('entradaChat');
            const botao = document.getElementById('botaoEnviar');
            const cartoes = document.querySelectorAll('.cartao-tema');
            const botaoAdicionar = document.getElementById('botaoAdicionar');
            const campoArquivo = document.getElementById('arquivoChat');
            const caixaArquivo = document.getElementById('arquivoSelecionado');
            const nomeArquivo = document.getElementById('nomeArquivo');
            const removerArquivo = document.getElementById('removerArquivo');
            const botaoModelo = document.getElementById('botaoModelo');
            const menuModelos = document.getElementById('menuModelos');
            const nomeModelo = document.getElementById('nomeModelo');
            const opcoesModelo = Array.from(document.querySelectorAll('.opcao-modelo'));
            let respondendo = false;
            let anexo = null; // { arquivo, nome, imagem, url }
            const historico = [];

            /* ---------- Seletor de modelo ---------- */

            let modeloAtual = (opcoesModelo.find(o => o.getAttribute('aria-selected') === 'true') || opcoesModelo[0] || {}).dataset?.modelo || '';
            try {
                const salvo = localStorage.getItem('alexandria-modelo-ia');
                if (salvo && opcoesModelo.some(o => o.dataset.modelo === salvo)) modeloAtual = salvo;
            } catch (e) { /* armazenamento indisponível: fica o padrão */ }

            function nomeDoModelo(id) {
                const opcao = opcoesModelo.find(o => o.dataset.modelo === id);
                return opcao ? opcao.dataset.nome : id;
            }

            function aplicarModelo(id) {
                modeloAtual = id;
                const opcao = opcoesModelo.find(o => o.dataset.modelo === id);
                nomeModelo.querySelector('.nome-longo').textContent = nomeDoModelo(id);
                nomeModelo.querySelector('.nome-curto').textContent = opcao ? opcao.dataset.curto : id;
                opcoesModelo.forEach(o => o.setAttribute('aria-selected', o.dataset.modelo === id ? 'true' : 'false'));
                try { localStorage.setItem('alexandria-modelo-ia', id); } catch (e) { /* ignora */ }
            }

            function abrirMenu(abrir) {
                menuModelos.hidden = !abrir;
                botaoModelo.setAttribute('aria-expanded', abrir ? 'true' : 'false');
                if (abrir) (opcoesModelo.find(o => o.dataset.modelo === modeloAtual) || opcoesModelo[0]).focus();
            }

            if (botaoModelo && menuModelos) {
                aplicarModelo(modeloAtual);
                botaoModelo.addEventListener('click', (e) => {
                    e.stopPropagation();
                    abrirMenu(menuModelos.hidden);
                });
                opcoesModelo.forEach((opcao, indice) => {
                    opcao.addEventListener('click', () => {
                        aplicarModelo(opcao.dataset.modelo);
                        abrirMenu(false);
                        botaoModelo.focus();
                    });
                    opcao.addEventListener('keydown', (e) => {
                        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); opcao.click(); }
                        if (e.key === 'ArrowDown') { e.preventDefault(); (opcoesModelo[indice + 1] || opcoesModelo[0]).focus(); }
                        if (e.key === 'ArrowUp') { e.preventDefault(); (opcoesModelo[indice - 1] || opcoesModelo[opcoesModelo.length - 1]).focus(); }
                        if (e.key === 'Escape') { abrirMenu(false); botaoModelo.focus(); }
                    });
                });
                document.addEventListener('click', (e) => {
                    if (!menuModelos.hidden && !menuModelos.contains(e.target)) abrirMenu(false);
                });
            }

            /* ---------- Anexo ---------- */

            function limparAnexo() {
                anexo = null;
                campoArquivo.value = '';
                caixaArquivo.classList.remove('visivel');
                atualizarBotao();
            }

            function atualizarBotao() {
                botao.disabled = respondendo || (entrada.value.trim() === '' && !anexo);
            }

            botaoAdicionar.addEventListener('click', () => campoArquivo.click());

            campoArquivo.addEventListener('change', () => {
                const arquivo = campoArquivo.files[0];
                if (!arquivo) return;

                const ehImagem = arquivo.type.startsWith('image/');
                const ehPdf = arquivo.type === 'application/pdf';
                if (!ehImagem && !ehPdf) {
                    Modal.aviso('Envie uma imagem ou um arquivo PDF.');
                    limparAnexo();
                    return;
                }
                const limite = ehPdf ? LIMITE_MB.pdf : LIMITE_MB.imagem;
                if (arquivo.size > limite * 1024 * 1024) {
                    Modal.aviso((ehPdf ? 'O PDF' : 'A imagem') + ' pode ter no máximo ' + limite + ' MB.');
                    limparAnexo();
                    return;
                }

                anexo = { arquivo, nome: arquivo.name, imagem: ehImagem, url: ehImagem ? URL.createObjectURL(arquivo) : null };
                nomeArquivo.textContent = anexo.nome;
                caixaArquivo.classList.add('visivel');
                atualizarBotao();
                entrada.focus();
            });

            removerArquivo.addEventListener('click', limparAnexo);

            /* ---------- Mensagens ---------- */

            function criarMensagem(texto, autor) {
                const item = document.createElement('div');
                item.className = 'mensagem' + (autor === 'usuario' ? ' do-usuario' : '');

                const avatar = document.createElement('div');
                avatar.className = 'avatar-mensagem';
                avatar.innerHTML = autor === 'usuario'
                    ? '<i class="fas fa-user"></i>'
                    : '<i class="fas fa-robot"></i>';

                const balao = document.createElement('div');
                balao.className = 'balao-mensagem';
                (Array.isArray(texto) ? texto : [texto]).forEach(paragrafo => {
                    const p = document.createElement('p');
                    p.textContent = paragrafo;
                    balao.appendChild(p);
                });

                item.append(avatar, balao);
                lista.appendChild(item);
                lista.scrollTop = lista.scrollHeight;
                return item;
            }

            function mostrarDigitando() {
                const item = criarMensagem('', 'ia');
                const balao = item.querySelector('.balao-mensagem');
                balao.innerHTML = '<span class="digitando"><span></span><span></span><span></span></span>';
                return item;
            }

            function enviar(texto) {
                const mensagem = (texto ?? entrada.value).trim();
                if ((!mensagem && !anexo) || respondendo) return;

                conteudo.classList.add('conversando');
                lista.hidden = false;

                const pergunta = mensagem || PERGUNTA_SO_ARQUIVO;
                const anexoEnviado = anexo; // guarda antes de limpar a caixa do anexo
                const item = criarMensagem(pergunta, 'usuario');
                if (anexoEnviado) {
                    const balao = item.querySelector('.balao-mensagem');
                    const bloco = document.createElement('div');
                    bloco.className = 'anexo-mensagem';
                    if (anexoEnviado.imagem) {
                        const imagem = document.createElement('img');
                        imagem.src = anexoEnviado.url;
                        imagem.alt = anexoEnviado.nome;
                        bloco.appendChild(imagem);
                    } else {
                        bloco.innerHTML = '<i class="fas fa-file-pdf"></i>';
                        const nome = document.createElement('span');
                        nome.textContent = anexoEnviado.nome;
                        bloco.appendChild(nome);
                    }
                    balao.prepend(bloco);
                    limparAnexo();
                    lista.scrollTop = lista.scrollHeight;
                }

                entrada.value = '';
                botao.disabled = true;
                respondendo = true;

                const digitando = mostrarDigitando();

                // Pergunta à Alexandr.IA (comuns/chat-ia.php -> serviço ia/), com o arquivo e o modelo escolhido.
                const corpo = new FormData();
                corpo.append('mensagem', pergunta);
                corpo.append('historico', JSON.stringify(historico.slice(-10)));
                corpo.append('modelo', modeloAtual);
                if (anexoEnviado) corpo.append('arquivo', anexoEnviado.arquivo, anexoEnviado.nome);

                fetch('chat-ia.php', { method: 'POST', body: corpo, credentials: 'same-origin' })
                    .then(async resposta => {
                        const dados = await resposta.json().catch(() => ({}));
                        if (resposta.ok && dados.resposta) return dados;
                        // Erro no arquivo (PDF protegido, tipo não aceito...): mostra o motivo; o resto vira a mensagem padrão.
                        return { erro: resposta.status === 422 || resposta.status === 413 ? dados.erro : null };
                    })
                    .catch(() => ({ erro: null }))
                    .then(dados => {
                        digitando.remove();
                        const paragrafos = dados.resposta
                            ? dados.resposta.split(/\n{2,}/).filter(Boolean)
                            : (dados.erro ? [dados.erro] : RESPOSTA_PADRAO);
                        const resposta = criarMensagem(paragrafos, 'ia');

                        if (dados.resposta && dados.modelo && dados.modelo !== modeloAtual) {
                            const aviso = document.createElement('p');
                            aviso.className = 'aviso-modelo';
                            aviso.textContent = 'Respondido pelo ' + (dados.nome_modelo || nomeDoModelo(dados.modelo))
                                + ', porque o ' + nomeDoModelo(modeloAtual) + ' não lê imagens.';
                            resposta.querySelector('.balao-mensagem').appendChild(aviso);
                        }

                        if (dados.resposta) {
                            // O texto do PDF fica no histórico para a conversa poder continuar sobre o arquivo.
                            let textoUsuario = pergunta;
                            if (anexoEnviado && dados.texto_anexo) {
                                textoUsuario += '\n\n[Arquivo anexado "' + anexoEnviado.nome + '"]:\n' + dados.texto_anexo;
                            } else if (anexoEnviado) {
                                textoUsuario += '\n\n[O aluno anexou "' + anexoEnviado.nome + '".]';
                            }
                            historico.push({ autor: 'usuario', texto: textoUsuario }, { autor: 'ia', texto: paragrafos.join('\n\n') });
                        }
                        respondendo = false;
                        atualizarBotao();
                        entrada.focus();
                    });
            }

            entrada.addEventListener('input', atualizarBotao);

            entrada.addEventListener('keydown', (evento) => {
                if (evento.key === 'Enter') {
                    evento.preventDefault();
                    enviar();
                }
            });

            botao.addEventListener('click', () => enviar());

            cartoes.forEach(cartao => {
                cartao.addEventListener('click', () => {
                    const tema = cartao.querySelector('.titulo-tema').textContent.trim();
                    enviar('Me explique sobre ' + tema + '.');
                });
            });
        })();
