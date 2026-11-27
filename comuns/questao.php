<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/../includes/sessao.php';
}

if (empty($_SESSION['conta']['tipo'])) {
    header('Location: ../auth/login.php');
    exit;
}

$isAdm  = $_SESSION['conta']['tipo'] === 'ADM';
$isUser = !$isAdm;

if ($isUser && empty($_SESSION['conta']['plano'])) {
    header('Location: ../web/plano.php');
    exit;
}
?>
<?php
require_once __DIR__ . '/../includes/dados.php';

$contexto = contexto_questoes($_GET);
if ($contexto['origem'] === 'prova') {
    exige_recurso_do_plano('simulados');
}
$pergunta = $contexto['pergunta'];
$indice   = $contexto['indice'];
$total    = $contexto['total'];

$e = fn($valor) => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');

$eh_dissertativa = ($pergunta['tipo'] ?? 'alternativa') === 'dissertativo';
$alternativas    = array_values($pergunta['alternativas'] ?? []);
$letra_correta   = isset($pergunta['correta']) ? chr(65 + (int) $pergunta['correta']) : '';
$numero_exibido  = str_pad((string) ($indice + 1), 2, '0', STR_PAD_LEFT);

$url_certo    = url_questao($contexto, $indice, 'questao-certo.php');
$url_errado   = url_questao($contexto, $indice, 'questao-errado.php');
$url_anterior = $indice > 0 ? url_questao($contexto, $indice - 1) : '';
$url_proxima  = $indice < $total - 1 ? url_questao($contexto, $indice + 1) : '';

$rotulo_dificuldade = $textos_dificuldade[strtolower($pergunta['dificuldade'] ?? '')] ?? '';

$modo_prova    = $contexto['origem'] === 'prova';
$eh_ultima     = $indice === $total - 1;
$url_resultado = url_questao($contexto, 0, 'questao-certo.php');

$urls_prova = [];
for ($i = 0; $i < $total; $i++) {
    $urls_prova[] = url_questao($contexto, $i);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Alexandria - Questão <?= $e($numero_exibido) ?> · <?= $e($contexto['titulo']) ?></title>

    <link rel="icon" type="image/png" href="../imagens/alex.png">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../estilo/quest.css?v=<?= filemtime(__DIR__ . '/../estilo/quest.css') ?>">

    <link rel="stylesheet" href="../estilo/alexandria.css?v=<?= filemtime(__DIR__ . '/../estilo/alexandria.css') ?>">
    <link rel="stylesheet" href="../estilo/paginas/comuns-questao.css?v=<?= filemtime(__DIR__ . '/../estilo/paginas/comuns-questao.css') ?>">
<link rel="stylesheet" href="../estilo/responsivo.css?v=<?= filemtime(__DIR__ . '/../estilo/responsivo.css') ?>">
</head>

<body>

    <?php
        include __DIR__ . '/../includes/sidebar.php';
        include __DIR__ . '/../includes/topbar.php';
    ?>

    <main class="conteudo">

        <a href="<?= $e($contexto['link_voltar']) ?>" class="voltar">&lsaquo; <?= $e($contexto['rotulo_voltar']) ?></a>

        <?php if ($pergunta === null): ?>

        <div class="card-questao questao-vazia">
            <p class="mb-2"><strong>Nenhuma questão disponível.</strong></p>
            <p class="mb-0">Esta <?= $contexto['origem'] === 'lista' ? 'lista de exercícios' : 'prova' ?> ainda não possui perguntas cadastradas.</p>
        </div>

        <?php else: ?>

        <div class="cabecalho-resolucao">
            <h1 class="titulo-resolucao"><?= $e($contexto['titulo']) ?></h1>
            <div class="selos-questao">
                <span class="selo-questao destaque">Questão <?= $indice + 1 ?> de <?= $total ?></span>
                <?php if (!empty($pergunta['assunto'])): ?>
                <span class="selo-questao"><?= $e($pergunta['assunto']) ?></span>
                <?php endif; ?>
                <?php if ($rotulo_dificuldade !== ''): ?>
                <span class="selo-questao"><?= $e($rotulo_dificuldade) ?></span>
                <?php endif; ?>
                <span class="selo-questao"><?= $eh_dissertativa ? 'Dissertativa' : 'Alternativa' ?></span>
            </div>
        </div>

        <div class="card-questao">

            <div class="d-flex gap-3 mb-3">

                <div class="num-questao"><?= $e($numero_exibido) ?></div>

                <div>
                    <div class="fonte-questao"><?= $e(rotulo_fonte_questao($pergunta)) ?></div>

                    <div class="enunciado">
                        <?= nl2br($e($pergunta['enunciado'] ?? '')) ?>
                    </div>
                </div>

            </div>

            <hr>

            <?php if ($eh_dissertativa): ?>

            <label class="fw-bold mb-3" for="respostaDissertativa">Sua resposta:</label>
            <textarea id="respostaDissertativa" class="resposta-dissertativa" placeholder="Escreva sua resposta aqui. Depois de enviar, você poderá compará-la com a resposta esperada."></textarea>
            <div class="contador-dissertativa"><span id="contadorCaracteres">0</span> caracteres</div>

            <?php else: ?>

            <p class="fw-bold mb-3">Alternativas:</p>

            <div id="lista-alternativas">
                <?php foreach ($alternativas as $indice_alternativa => $texto_alternativa): ?>
                <div class="alternativa" data-letra="<?= chr(65 + $indice_alternativa) ?>" tabindex="0" role="button">
                    <div class="letra"><?= chr(65 + $indice_alternativa) ?></div>
                    <div><?= $e($texto_alternativa) ?></div>
                </div>
                <?php endforeach; ?>
            </div>

            <?php endif; ?>

        </div>

        <div class="navegacao-questao">
            <a href="<?= $e($url_anterior ?: '#') ?>" class="link-navegacao<?= $url_anterior === '' ? ' desabilitado' : '' ?>">
                <i class="fa-solid fa-chevron-left"></i> Anterior
            </a>

            <div class="d-flex gap-3 align-items-center">
                <a href="<?= $e($url_proxima ?: '#') ?>" class="link-navegacao<?= $url_proxima === '' ? ' desabilitado' : '' ?>" id="linkPular">
                    Pular <i class="fa-solid fa-chevron-right"></i>
                </a>
                <button class="btn btn-enviar" id="btnEnviar" disabled>Enviar resposta</button>
            </div>
        </div>

        <?php endif; ?>

    </main>

    <?php if ($pergunta !== null && $modo_prova): ?>
    <!-- Modal padrão (js/modal.js) -->
    <div class="alx-modal" id="modalFinalizar" role="dialog" aria-modal="true" aria-labelledby="tituloFinalizar" hidden>
        <div class="alx-modal-caixa alx-modal--info">
            <button type="button" class="alx-modal-fechar" data-modal-fechar aria-label="Fechar"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            <div class="alx-modal-icone"><i class="fa-solid fa-flag-checkered" aria-hidden="true"></i></div>
            <h2 class="alx-modal-titulo" id="tituloFinalizar">Finalizar prova?</h2>

            <div class="alx-modal-texto">
                <div id="blocoPendentes" hidden>
                    <p>Para ver o resultado, responda todas as questões. Ainda faltam:</p>
                    <div class="pendentes-prova" id="listaPendentes"></div>
                </div>

                <p id="textoConfirmar" hidden>
                    Você respondeu as <strong><?= (int) $total ?></strong> questões desta prova.
                    Depois de confirmar, as respostas não poderão mais ser alteradas.
                </p>
            </div>

            <div class="alx-modal-acoes">
                <button type="button" class="alx-botao alx-botao-secundario" id="btnRevisar" data-modal-fechar>Revisar respostas</button>
                <button type="button" class="alx-botao alx-botao-primario" id="btnConfirmarProva" hidden>Confirmar e ver resultado</button>
            </div>
        </div>
    </div>
    <?= script_modal() ?>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

    <?php if ($pergunta !== null): ?>
    <script>
        (() => {
            const CHAVE         = <?= json_encode('alexandria_resolucao_' . $contexto['chave']) ?>;
            const INDICE        = <?= (int) $indice ?>;
            const TOTAL         = <?= (int) $total ?>;
            const DISSERTATIVA  = <?= $eh_dissertativa ? 'true' : 'false' ?>;
            const CORRETA       = <?= json_encode($letra_correta) ?>;
            const URL_CERTO     = <?= json_encode($url_certo) ?>;
            const URL_ERRADO    = <?= json_encode($url_errado) ?>;
            const MODO_PROVA    = <?= $modo_prova ? 'true' : 'false' ?>;
            const EH_ULTIMA     = <?= $eh_ultima ? 'true' : 'false' ?>;
            const URL_PROXIMA   = <?= json_encode($url_proxima) ?>;
            const URL_RESULTADO = <?= json_encode($url_resultado) ?>;
            const URLS_PROVA    = <?= json_encode($urls_prova) ?>;

            const botao = document.getElementById('btnEnviar');
            let resposta = '';

            function lerProgresso() {
                try { return JSON.parse(sessionStorage.getItem(CHAVE) || '{}'); } catch (e) { return {}; }
            }
            function salvarProgresso(progresso) {
                try { sessionStorage.setItem(CHAVE, JSON.stringify(progresso)); } catch (e) {}
            }

            let progresso = lerProgresso();
            if (MODO_PROVA && progresso.finalizada) {
                progresso = {};
            }
            progresso.inicio = progresso.inicio || {};
            progresso.respostas = progresso.respostas || {};
            if (!progresso.inicio[INDICE]) {
                progresso.inicio[INDICE] = Date.now();
            }
            salvarProgresso(progresso);

            const salva = MODO_PROVA ? progresso.respostas[INDICE] : null;

            if (DISSERTATIVA) {
                const campo = document.getElementById('respostaDissertativa');
                const contador = document.getElementById('contadorCaracteres');
                const atualizar = () => {
                    contador.textContent = campo.value.length;
                    botao.disabled = campo.value.trim() === '';
                };
                if (salva && salva.texto) campo.value = salva.texto;
                campo.addEventListener('input', atualizar);
                atualizar();
            } else {
                const alternativas = document.querySelectorAll('.alternativa');
                alternativas.forEach((alternativa) => {
                    const selecionar = () => {
                        alternativas.forEach((item) => item.classList.remove('selecionada'));
                        alternativa.classList.add('selecionada');
                        resposta = alternativa.dataset.letra;
                        botao.disabled = false;
                    };
                    if (salva && salva.letra === alternativa.dataset.letra) selecionar();
                    alternativa.addEventListener('click', selecionar);
                    alternativa.addEventListener('keydown', (evento) => {
                        if (evento.key === 'Enter' || evento.key === ' ') {
                            evento.preventDefault();
                            selecionar();
                        }
                    });
                });
            }

            function registrarResposta() {
                const atual = lerProgresso();
                atual.inicio = atual.inicio || {};
                atual.respostas = atual.respostas || {};
                const inicio = atual.inicio[INDICE] || Date.now();
                const anterior = atual.respostas[INDICE];
                const tempo = Math.max(1, Math.round((Date.now() - inicio) / 1000)) + (anterior && anterior.tempo ? anterior.tempo : 0);
                delete atual.inicio[INDICE];

                if (DISSERTATIVA) {
                    atual.respostas[INDICE] = { status: 'enviada', texto: document.getElementById('respostaDissertativa').value, tempo };
                } else {
                    atual.respostas[INDICE] = { status: resposta === CORRETA ? 'acerto' : 'erro', letra: resposta, tempo };
                }
                salvarProgresso(atual);
                return atual;
            }

            if (!MODO_PROVA) {
                botao.addEventListener('click', () => {
                    if (botao.disabled) return;
                    registrarResposta();
                    if (DISSERTATIVA) {
                        window.location.href = URL_CERTO;
                        return;
                    }
                    const destino = resposta === CORRETA ? URL_CERTO : URL_ERRADO;
                    window.location.href = destino + (destino.includes('?') ? '&' : '?') + 'letra=' + encodeURIComponent(resposta);
                });
                return;
            }

            const modal = document.getElementById('modalFinalizar');
            const blocoPendentes = document.getElementById('blocoPendentes');
            const listaPendentes = document.getElementById('listaPendentes');
            const textoConfirmar = document.getElementById('textoConfirmar');
            const btnConfirmar = document.getElementById('btnConfirmarProva');
            const btnRevisar = document.getElementById('btnRevisar');

            function abrirModal(atual) {
                const pendentes = [];
                for (let i = 0; i < TOTAL; i++) {
                    if (!atual.respostas[i]) pendentes.push(i);
                }

                listaPendentes.innerHTML = '';
                pendentes.forEach((i) => {
                    const link = document.createElement('a');
                    link.href = URLS_PROVA[i];
                    link.className = 'pendente-prova';
                    link.textContent = 'Questão ' + (i + 1);
                    listaPendentes.appendChild(link);
                });

                blocoPendentes.hidden = pendentes.length === 0;
                textoConfirmar.hidden = pendentes.length > 0;
                btnConfirmar.hidden = pendentes.length > 0;
                (pendentes.length ? btnRevisar : btnConfirmar).toggleAttribute('data-modal-foco', true);
                (pendentes.length ? btnConfirmar : btnRevisar).removeAttribute('data-modal-foco');
                Modal.abrir(modal); // modal padrão: Revisar, X, Esc ou clique fora fecham
            }

            botao.addEventListener('click', () => {
                if (botao.disabled) return;
                const atual = registrarResposta();
                if (EH_ULTIMA) {
                    abrirModal(atual);
                } else {
                    window.location.href = URL_PROXIMA;
                }
            });

            btnConfirmar.addEventListener('click', () => {
                const atual = lerProgresso();
                let codigo = '';
                for (let i = 0; i < TOTAL; i++) {
                    const r = (atual.respostas || {})[i];
                    codigo += r ? (r.letra || '*') : '-';
                }
                atual.finalizada = true;
                salvarProgresso(atual);
                window.location.href = URL_RESULTADO + (URL_RESULTADO.includes('?') ? '&' : '?') + 'respostas=' + encodeURIComponent(codigo);
            });

        })();
    </script>
    <?php endif; ?>

</body>

</html>
