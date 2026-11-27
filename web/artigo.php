<?php
// A sessão diz se a pessoa tem conta e plano (regras em leitura_artigo(), includes/dados.php).
require_once __DIR__ . '/../includes/sessao.php';
require_once __DIR__ . '/../includes/dados.php';

$id_artigo = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$artigo_atual = null;
if ($id_artigo !== null && $id_artigo !== false && isset($artigos[$id_artigo])) {
    $artigo_atual = $artigos[$id_artigo];
}

$pasta_imagens_artigos = '../imagens/';

$valor_titulo_artigo    = $artigo_atual['titulo'] ?? 'Artigo não encontrado';
$valor_categoria_artigo = $artigo_atual['categoria'] ?? '';
$valor_tempo_leitura    = $artigo_atual['tempo_leitura'] ?? '';
$valor_data_artigo      = $artigo_atual['data'] ?? '';
$valor_autor_artigo     = $artigo_atual['autor'] ?? '';
$valor_resumo_artigo    = $artigo_atual['resumo'] ?? '';
$leitura_artigo        = $artigo_atual ? leitura_artigo($artigo_atual) : null;
$conteudo_artigo_html  = $leitura_artigo['html'] ?? '';
$modo_leitura          = $leitura_artigo['modo'] ?? 'completo';
$tem_plano_artigos     = !empty($_SESSION['conta']['id']) && conta_pode_acessar('artigos');

// Depois de criar a conta ou entrar, a pessoa volta para este artigo.
$volta_artigo          = '../web/artigo.php?id=' . (int) $id_artigo;
$link_cadastro_artigo  = '../auth/cadastro.php?redirecionar=' . urlencode($volta_artigo);
$link_login_artigo     = '../auth/login.php?redirecionar=' . urlencode($volta_artigo);

$nome_arquivo_imagem_artigo = $artigo_atual['imagem'] ?? '';
$imagem_artigo_web    = $nome_arquivo_imagem_artigo !== '' ? $pasta_imagens_artigos . $nome_arquivo_imagem_artigo : '';
$imagem_artigo_existe = $imagem_artigo_web !== '' && file_exists(__DIR__ . '/' . $imagem_artigo_web);

?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../imagens/alex.png">
    <title><?= htmlspecialchars($valor_titulo_artigo) ?> - Alexandria</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../estilo/alexandria.css?v=<?= filemtime(__DIR__ . '/../estilo/alexandria.css') ?>">
    <link rel="stylesheet" href="../estilo/paginas/web-artigo.css?v=<?= filemtime(__DIR__ . '/../estilo/paginas/web-artigo.css') ?>">
    <link rel="stylesheet" href="../estilo/paginas/artigo-acesso.css?v=<?= filemtime(__DIR__ . '/../estilo/paginas/artigo-acesso.css') ?>">
<link rel="stylesheet" href="../estilo/responsivo.css?v=<?= filemtime(__DIR__ . '/../estilo/responsivo.css') ?>">
</head>
<body>

<?php
    include("../includes/navbar.html");
?>

    <section class="banner-artigo">
        <div class="banner-conteudo">
            <h1>Artigos</h1>
            <p>Quer ter acesso a artigos exclusivos? Se inscreva na nossa plataforma.</p>
            <div class="hero-btns">
                <a href="../web/plano.php" class="btn-hero-primary">Garantir minha vaga</a>
                <a href="../web/missao.php" class="btn-hero-secondary">Conhecer a Missão</a>
            </div>
        </div>
    </section>

    <main class="container-blog">
        
        <article class="conteudo-post">
            <?php if ($artigo_atual === null): ?>
                <div class="alert alert-warning" role="alert">
                    Artigo não encontrado.
                </div>
            <?php else: ?>
                <?php if ($imagem_artigo_existe): ?>
                    <img src="<?= htmlspecialchars($imagem_artigo_web) ?>" alt="<?= htmlspecialchars($valor_titulo_artigo) ?>" class="post-imagem-principal">
                    <br>
                <?php endif; ?>
                <div class="post-categoria">
                    <i class="fa-solid fa-square"></i> <?= htmlspecialchars($valor_categoria_artigo) ?>
                </div>

                <div class="post-meta">
                    <span><i class="fa-solid fa-circle" style="font-size: 6px;"></i> <?= htmlspecialchars($valor_tempo_leitura) ?></span>
                    <span><i class="fa-solid fa-circle" style="font-size: 6px;"></i> <?= htmlspecialchars($valor_data_artigo) ?></span>
                    <span><i class="fa-solid fa-circle" style="font-size: 6px;"></i> <?= htmlspecialchars($valor_autor_artigo) ?></span>
                </div>

                <h1 class="post-titulo"><?= htmlspecialchars($valor_titulo_artigo) ?></h1>

                <?php if (!empty($leitura_artigo['exclusivo'])): ?>
                <span class="selo-exclusivo"><i class="fa-solid fa-lock"></i> Exclusivo para assinantes</span>
                <?php endif; ?>

                <div class="post-texto leitura-<?= $modo_leitura ?>"<?= $modo_leitura === 'cadastro' ? ' aria-hidden="true"' : '' ?>>
                    <?= $conteudo_artigo_html ?>
                </div>

                <?php if ($modo_leitura === 'previa'): ?>
                <!-- Conta sem o plano dos artigos: só o primeiro parágrafo; o resto leva aos planos. -->
                <div class="paywall-artigo">
                    <div class="paywall-fade" aria-hidden="true"></div>
                    <div class="paywall-caixa">
                        <i class="fa-solid fa-lock paywall-icone"></i>
                        <h2>Este artigo é exclusivo para assinantes</h2>
                        <p>Continue lendo com o plano <strong>Avançado</strong> ou <strong>Premium</strong>, que liberam todos os artigos exclusivos da Alexandria.</p>
                        <a href="../web/plano.php" class="btn-hero-primary">Ver planos</a>
                    </div>
                </div>
                <?php elseif ($modo_leitura === 'cadastro'): ?>
                <!-- Visitante: nem os artigos gratuitos; o convite leva ao cadastro gratuito. -->
                <div class="paywall-artigo paywall-cadastro">
                    <div class="paywall-caixa">
                        <i class="fa-solid fa-user-plus paywall-icone"></i>
                        <h2>Crie sua conta gratuita para ler</h2>
                        <p>Os artigos da Alexandria são lidos com uma conta. É grátis e leva um minuto<?= !empty($leitura_artigo['exclusivo']) ? '; este artigo, em especial, é exclusivo para assinantes' : '' ?>.</p>
                        <a href="<?= htmlspecialchars($link_cadastro_artigo) ?>" class="btn-hero-primary">Criar conta grátis</a>
                        <p class="paywall-login">Já tem conta? <a href="<?= htmlspecialchars($link_login_artigo) ?>">Entrar</a></p>
                    </div>
                </div>

                <!-- Modal padrão (js/modal.js) -->
                <div class="alx-modal" id="modalCadastro" role="dialog" aria-modal="true" aria-labelledby="tituloModalCadastro" aria-describedby="textoModalCadastro" hidden>
                    <div class="alx-modal-caixa alx-modal--info">
                        <button type="button" class="alx-modal-fechar" data-modal-fechar aria-label="Fechar"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                        <div class="alx-modal-icone"><i class="fa-solid fa-book-open" aria-hidden="true"></i></div>
                        <h2 class="alx-modal-titulo" id="tituloModalCadastro">Leia este artigo de graça</h2>
                        <p class="alx-modal-texto" id="textoModalCadastro">Crie sua conta gratuita na Alexandria para ler os artigos. Você também pode conhecer nossos cursos e planos.</p>
                        <div class="alx-modal-acoes">
                            <a href="<?= htmlspecialchars($link_cadastro_artigo) ?>" class="alx-botao alx-botao-primario" data-modal-foco>Criar conta grátis</a>
                        </div>
                        <p class="alx-modal-rodape">Já tem conta? <a href="<?= htmlspecialchars($link_login_artigo) ?>">Entrar</a></p>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($modo_leitura === 'completo' && !empty($artigo_atual['tags'])): ?>
                <div class="tags-artigo" style="display:flex; flex-wrap:wrap; gap:8px; margin-top:24px;">
                    <?php foreach ($artigo_atual['tags'] as $tag_artigo): ?>
                    <span style="padding:4px 12px; border-radius:999px; background:#f5efe6; border:1px solid #eadfce; font-size:12px; color:#4a4a4a;">#<?= htmlspecialchars($tag_artigo) ?></span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </article>

        <aside class="sidebar">
            <input type="text" class="input-busca" placeholder="Buscar artigos...">

            <div class="widget">
                <h3 class="widget-titulo">Mais Lidos</h3>
                <ul class="lista-mais-lidos">
                    <?php $posicao_lista = 0; foreach ($artigos as $indice_lista => $item_lista): $posicao_lista++; ?>
                        <li class="item-mais-lido">
                            <span class="badge-numero<?= $indice_lista === $id_artigo ? '2' : '' ?>"><?= str_pad((string) $posicao_lista, 2, '0', STR_PAD_LEFT) ?></span>
                            <?php if ($indice_lista === $id_artigo): ?>
                                <?= htmlspecialchars($item_lista['titulo']) ?>
                            <?php else: ?>
                                <a href="artigo.php?id=<?= $indice_lista ?>"><?= htmlspecialchars($item_lista['titulo']) ?></a>
                            <?php endif; ?>
                            <?php if (!empty($item_lista['exclusivo'])): ?><i class="fa-solid fa-lock cadeado-lista" title="Exclusivo para assinantes"></i><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <?php if (!$tem_plano_artigos): ?>
            <div class="widget widget-destaque">
                <h3 class="widget-titulo">Aprofunde-se ainda mais</h3>
                <p>Entre na plataforma para ter acesso a conteúdo exclusivo.</p>
                <a href="../web/plano.php" class="btn-widget">Garantir minha vaga</a>
            </div>
            <?php endif; ?>
        </aside>

    </main>

    <?php if ($modo_leitura === 'cadastro'): ?>
    <?= script_modal() ?>
    <script>
        // Modal de cadastro (modelo padrão): abre ao entrar; fechar deixa o texto borrado com o convite embaixo.
        Modal.abrir('modalCadastro');
    </script>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" integrity="sha384-I7E8VVD/ismYTF4hNIPjVp/Zjvgyol6VFvRkX/vR+Vc4jQkC+hVqc2pM8ODewa9r" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js" integrity="sha384-G/EV+4j2dNv+tEPo3++6LCgdCROaejBqfUeNjuKAiuXbjrxilcCdDz6ZAVfHWe1Y" crossorigin="anonymous"></script>

</body>
</html>