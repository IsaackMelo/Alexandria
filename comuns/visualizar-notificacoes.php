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

require_once __DIR__ . '/../includes/dados.php';

$visual_tipos = [
    'modulo'      => ['icone' => 'fa-solid fa-book-open',        'botao' => 'Ver módulo',        'rotulo' => 'Módulo'],
    'simulado'    => ['icone' => 'fa-regular fa-clipboard',      'botao' => 'Fazer simulado',    'rotulo' => 'Simulado'],
    'atualizacao' => ['icone' => 'fa-solid fa-building-columns', 'botao' => 'Explorar conteúdo', 'rotulo' => 'Atualização'],
    'conquista'   => ['icone' => 'fa-regular fa-circle-check',   'botao' => 'Conquista',         'rotulo' => 'Conquista'],
    'chat'        => ['icone' => 'fa-solid fa-comments',         'botao' => 'Ver mensagem',      'rotulo' => 'Chat AI'],
];

$classe_ponto = ['urgente' => '', 'nao_lida' => 'amarelo', 'lida' => 'cinza'];
?>
<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="../imagens/alex.png">
    <title>Notificações</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../estilo/alexandria.css?v=<?= filemtime(__DIR__ . '/../estilo/alexandria.css') ?>">
    <link rel="stylesheet" href="../estilo/paginas/comuns-visualizar-notificacoes.css?v=<?= filemtime(__DIR__ . '/../estilo/paginas/comuns-visualizar-notificacoes.css') ?>">
    <link rel="stylesheet" href="../estilo/responsivo.css?v=<?= filemtime(__DIR__ . '/../estilo/responsivo.css') ?>">
</head>
<body>

    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="container-principal">
        <?php include __DIR__ . '/../includes/topbar.php'; ?>

        <main class="conteudo-principal">
            <section class="area-notificacoes">

                <div class="filtros-notificacoes">
                    <button type="button" class="botao-filtro ativo" data-status="todas"><i class="fa-regular fa-bell"></i> Todas</button>
                    <button type="button" class="botao-filtro" data-status="nao_lidas"><i class="fa-regular fa-envelope"></i> Não lidas</button>
                    <button type="button" class="botao-filtro" data-status="importantes"><i class="fa-regular fa-bookmark"></i> Importantes</button>

                    <div class="grupo-menu">
                        <button type="button" class="botao-filtro botao-tipo" id="botaoTipo" aria-haspopup="true" aria-expanded="false">
                            <i class="fa-solid fa-filter"></i> <span id="rotuloTipo">Todos os tipos</span> <i class="fa-solid fa-chevron-down"></i>
                        </button>
                        <ul class="menu-suspenso" id="menuTipos" hidden>
                            <li><button type="button" data-tipo="todos" class="selecionado">Todos os tipos</button></li>
                            <?php foreach ($visual_tipos as $chave => $v): ?>
                            <li><button type="button" data-tipo="<?= $chave ?>"><?= htmlspecialchars($v['rotulo']) ?></button></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <button type="button" class="botao-filtro botao-marcar" id="botaoMarcarTodas"><i class="fa-regular fa-circle-check"></i> Marcar todas como lidas</button>

                    <div class="grupo-menu ordenar">
                        <button type="button" class="botao-ordenar" id="botaoOrdenar" aria-haspopup="true" aria-expanded="false">
                            <span id="rotuloOrdenar">Ordenar por</span> <i class="fa-solid fa-chevron-down"></i>
                        </button>
                        <ul class="menu-suspenso" id="menuOrdenar" hidden>
                            <li><button type="button" data-ordem="recentes" class="selecionado">Mais recentes</button></li>
                            <li><button type="button" data-ordem="antigas">Mais antigas</button></li>
                            <li><button type="button" data-ordem="nao_lidas_primeiro">Não lidas primeiro</button></li>
                        </ul>
                    </div>

                    <?php if ($isAdm): ?>
                    <a href="../adm/adicionar-notificacao.php" class="botao-nova-notificacao">
                        <i class="fa-solid fa-plus"></i> Nova notificação
                    </a>
                    <?php endif; ?>
                </div>

                <p class="resumo-filtro" id="resumoFiltro"></p>

                <div class="lista-notificacoes" id="listaNotificacoes">
                    <?php foreach ($notificacoes as $posicao => $n):
                        $v = $visual_tipos[$n['tipo']] ?? ['icone' => 'fa-regular fa-bell', 'botao' => 'Ver notificação', 'rotulo' => ''];
                        $ponto = $classe_ponto[$n['status']] ?? '';
                        if ($n['status'] === 'lida' && $n['tipo'] === 'conquista') $ponto = 'verde';
                        $link = 'visualizar-notificacao.php?id=' . (int) $n['id'];
                    ?>
                    <article class="item-notificacao<?= $n['status'] === 'lida' ? ' lida' : '' ?>"
                             data-id="<?= (int) $n['id'] ?>"
                             data-tipo="<?= htmlspecialchars($n['tipo']) ?>"
                             data-status="<?= htmlspecialchars($n['status']) ?>"
                             data-ordem="<?= (int) $posicao ?>">

                        <span class="ponto-status <?= $ponto ?>"></span>

                        <div class="icone-notificacao tipo-<?= htmlspecialchars($n['tipo']) ?>"><i class="<?= $v['icone'] ?>"></i></div>

                        <div class="texto-notificacao">
                            <h2><?= htmlspecialchars($n['titulo']) ?></h2>
                            <p><?= htmlspecialchars($n['descricao']) ?></p>
                            <time><?= htmlspecialchars($n['tempo']) ?></time>
                        </div>

                        <a class="acao-notificacao<?= $n['tipo'] === 'conquista' ? ' sucesso' : '' ?> d-inline-flex align-items-center justify-content-center text-decoration-none"
                           href="<?= htmlspecialchars($link) ?>"><?= htmlspecialchars($v['botao']) ?></a>

                        <?php if ($isAdm): ?>
                        <div class="acoes-adm">
                            <a class="botao-acao-adm editar" title="Editar notificação" href="../adm/editar-notificacao.php?id=<?= (int) $n['id'] ?>">
                                <i class="fa-solid fa-pen"></i>
                            </a>
                            <button type="button" class="botao-acao-adm excluir" title="Excluir notificação">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </div>
                        <?php endif; ?>

                    </article>
                    <?php endforeach; ?>
                </div>

                <div class="estado-vazio" id="estadoVazio" hidden>Nenhuma notificação encontrada para este filtro.</div>

            </section>
        </main>
    </div>

    <?php if ($isAdm): require_once __DIR__ . '/../includes/adm.php'; echo adm_script_salvar(); endif; ?>
    <script src="../js/paginas/comuns-visualizar-notificacoes.js?v=<?= filemtime(__DIR__ . '/../js/paginas/comuns-visualizar-notificacoes.js') ?>"></script>
</body>
</html>
