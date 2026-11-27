<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/../includes/sessao.php';
}

if (empty($_SESSION['conta']['tipo'])) {
    header('Location: ../auth/login.php');
    exit;
}

if ($_SESSION['conta']['tipo'] !== 'ADM' && empty($_SESSION['conta']['plano'])) {
    header('Location: ../web/plano.php');
    exit;
}

require_once __DIR__ . '/../includes/dados.php';

exige_recurso_do_plano('chatai');

$nome_chat = explode(' ', trim($_SESSION['conta']['nome'] ?? 'Estudante'))[0];
$e = fn($valor) => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');

// Modelos do Groq oferecidos no seletor (mesma lista de ia/config/settings.py, MODELOS).
$modelos_ia = [
    'openai/gpt-oss-120b' => ['nome' => 'GPT-OSS 120B', 'curto' => 'GPT-OSS', 'descricao' => 'Respostas mais completas. Lê PDFs.', 'imagem' => false],
    'qwen/qwen3.8-27b'    => ['nome' => 'Qwen 3.8 27B', 'curto' => 'Qwen', 'descricao' => 'Mais rápido. Lê PDFs e imagens.',   'imagem' => true],
];
$modelo_padrao_ia = 'openai/gpt-oss-120b';
?>
<?php include __DIR__ . '/../includes/topbar.php'; ?>

<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="../imagens/alex.png">
    <title>Alexandria – Chat AI</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../estilo/alexandria.css?v=<?= filemtime(__DIR__ . '/../estilo/alexandria.css') ?>">
    <link rel="stylesheet" href="../estilo/paginas/comuns-chatai.css?v=<?= filemtime(__DIR__ . '/../estilo/paginas/comuns-chatai.css') ?>">
<link rel="stylesheet" href="../estilo/responsivo.css?v=<?= filemtime(__DIR__ . '/../estilo/responsivo.css') ?>">
</head>
<body class="pagina-chat">
    
    <?php
        include __DIR__ . '/../includes/sidebar.php';
    ?>

    <div class="container-principal">

        <div class="conteudo-chat" id="conteudoChat">
            <h1 class="saudacao-principal">Olá, <?= $e($nome_chat) ?>.</h1>
            <h2 class="subtitulo-saudacao">Por onde começamos?</h2>
            <p class="descricao-saudacao">Sou a Alexandr.IA, uma inteligência artificial de estudos. Pergunte sobre qualquer assunto e vamos aprender juntos!</p>
            <p class="aviso-ia" role="note">
                <i class="fas fa-circle-info" aria-hidden="true"></i>
                Você está conversando com uma inteligência artificial, não com um professor. As respostas podem conter erros:
                confira nas aulas e nos materiais. Não envie dados pessoais sensíveis.
                <a href="../web/termos.php">Saiba mais</a>
            </p>

            <div class="boas-vindas" id="boasVindas">
            <div class="grade-cartoes">
                <div class="cartao-tema">
                    <div class="icone-tema"><img src="../imagens/partenon 2.png" alt=""></div>
                    <div class="titulo-tema">Grécia Antiga</div>
                    <div class="texto-tema">Democracia ateniense, filosofia e principais acontecimentos.</div>
                    <div class="seta-tema"><i class="fas fa-arrow-right"></i></div>
                </div>
                <div class="cartao-tema">
                    <div class="icone-tema"><img src="../imagens/coliseu 2.png" alt=""></div>
                    <div class="titulo-tema">Roma Antiga</div>
                    <div class="texto-tema">República, império, direito romano e expansão territorial.</div>
                    <div class="seta-tema"><i class="fas fa-arrow-right"></i></div>
                </div>
                <div class="cartao-tema">
                    <div class="icone-tema"><img src="../imagens/naufragio 2.png" alt=""></div>
                    <div class="titulo-tema">Grandes Navegações</div>
                    <div class="texto-tema">Descobrimentos, rotas marítimas e impactos históricos.</div>
                    <div class="seta-tema"><i class="fas fa-arrow-right"></i></div>
                </div>
                <div class="cartao-tema">
                    <div class="icone-tema"><img src="../imagens/guilhotina 1.png" alt=""></div>
                    <div class="titulo-tema">Revoluções</div>
                    <div class="texto-tema">Revolução Francesa, Independência dos EUA e seus efeitos.</div>
                    <div class="seta-tema"><i class="fas fa-arrow-right"></i></div>
                </div>
            </div>
            </div>

            <div class="lista-mensagens" id="listaMensagens" hidden aria-live="polite"></div>

            <div class="envoltorio-entrada">
                <div class="arquivo-selecionado" id="arquivoSelecionado">
                    <i class="fas fa-paperclip"></i>
                    <span id="nomeArquivo"></span>
                    <button type="button" id="removerArquivo" aria-label="Remover arquivo"><i class="fas fa-xmark"></i></button>
                </div>
                <div class="container-entrada">
                    <button class="botao-adicionar" id="botaoAdicionar" type="button" title="Anexar imagem ou PDF" aria-label="Anexar imagem ou PDF">+</button>
                    <input type="file" id="arquivoChat" accept="image/*,application/pdf" hidden>
                    <input type="text" class="entrada-chat" id="entradaChat" placeholder="Pergunte o que quiser" autocomplete="off" aria-label="Mensagem para a Alexandr.IA">
                    <div class="seletor-modelo" id="seletorModelo">
                        <button type="button" class="distintivo-pro" id="botaoModelo" aria-haspopup="listbox" aria-expanded="false" title="Escolher o modelo de IA">
                            <span id="nomeModelo"><span class="nome-longo"><?= $e($modelos_ia[$modelo_padrao_ia]['nome']) ?></span><span class="nome-curto"><?= $e($modelos_ia[$modelo_padrao_ia]['curto']) ?></span></span> <i class="fas fa-chevron-down"></i>
                        </button>
                        <ul class="menu-modelos" id="menuModelos" role="listbox" aria-label="Modelo de IA" hidden>
                            <?php foreach ($modelos_ia as $id_modelo => $modelo): ?>
                            <li role="option" tabindex="-1" class="opcao-modelo"
                                data-modelo="<?= $e($id_modelo) ?>" data-nome="<?= $e($modelo['nome']) ?>" data-curto="<?= $e($modelo['curto']) ?>" data-imagem="<?= $modelo['imagem'] ? '1' : '0' ?>"
                                aria-selected="<?= $id_modelo === $modelo_padrao_ia ? 'true' : 'false' ?>">
                                <span class="nome-opcao-modelo"><?= $e($modelo['nome']) ?> <i class="fas fa-check"></i></span>
                                <span class="descricao-opcao-modelo"><?= $e($modelo['descricao']) ?></span>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <button class="botao-enviar" id="botaoEnviar" type="button" aria-label="Enviar mensagem" disabled>
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
            </div>

            <div class="informacoes-footer">
                <div class="item-informacao">
                    <i class="fas fa-robot" aria-hidden="true"></i>
                    <span>Respostas geradas por IA</span>
                </div>
                <div class="separador-ponto"></div>
                <div class="item-informacao">
                    <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
                    <span>Confira nas aulas</span>
                </div>
                <div class="separador-ponto"></div>
                <div class="item-informacao">
                    <i class="fas fa-lock" aria-hidden="true"></i>
                    <span>Conversas guardadas por até 90 dias</span>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <?= script_modal() ?>
    <script src="../js/paginas/comuns-chatai.js?v=<?= filemtime(__DIR__ . '/../js/paginas/comuns-chatai.js') ?>"></script>
</body>
</html>