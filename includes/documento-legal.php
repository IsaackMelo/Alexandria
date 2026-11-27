<?php
require_once __DIR__ . '/sessao.php';
require_once __DIR__ . '/dados.php';

$ed = fn($valor) => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
$classes_icone = ['icon-profile', 'icon-platform', 'icon-security', 'icon-edit', 'icon-cancel', 'icon-law', 'icon-ban', 'icon-cash'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= $ed($titulo_documento) ?> | Alexandria</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../estilo/alexandria.css?v=<?= filemtime(__DIR__ . '/../estilo/alexandria.css') ?>">
    <link rel="stylesheet" href="../estilo/paginas/<?= $ed($css_documento) ?>?v=<?= filemtime(__DIR__ . '/../estilo/paginas/' . $css_documento) ?>">
    <link rel="stylesheet" href="../estilo/responsivo.css?v=<?= filemtime(__DIR__ . '/../estilo/responsivo.css') ?>">
    <link rel="stylesheet" href="../estilo/site.css?v=<?= filemtime(__DIR__ . '/../estilo/site.css') ?>">
</head>

<body class="pagina-site">

    <?php include __DIR__ . '/navbar.html'; ?>

    <main class="terms-page">
        <div class="terms-container">

            <div class="header-area">
                <button type="button" class="back-button" onclick="window.history.back()" aria-label="Voltar">
                    <i class="bi bi-chevron-left" aria-hidden="true"></i>
                </button>

                <div class="cabecalho-documento">
                    <h1 class="page-title"><?= $ed($titulo_documento) ?></h1>

                    <div class="update-info">
                        <i class="bi bi-calendar3" aria-hidden="true"></i>
                        <span>Última atualização: <strong><?= $ed($atualizacao_documento) ?></strong></span>
                    </div>
                </div>

                <div class="acoes-documento">
                    <button type="button" class="botao-documento" id="abrirTudo">
                        <i class="bi bi-arrows-expand" aria-hidden="true"></i> Abrir todas as seções
                    </button>
                    <button type="button" class="botao-documento" onclick="window.print()">
                        <i class="bi bi-printer" aria-hidden="true"></i> Imprimir ou salvar em PDF
                    </button>
                </div>
            </div>

            <hr class="main-divider">

            <?php if (!empty($introducao_documento)): ?>
            <div class="introducao-documento"><?= $introducao_documento ?></div>
            <?php endif; ?>

            <div class="accordion" id="termsAccordion">
                <?php foreach ($secoes_documento as $posicao => $secao):
                    $id_secao = 'secao' . ($posicao + 1);
                    $aberta   = $posicao === 0;
                ?>
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button<?= $aberta ? '' : ' collapsed' ?>" type="button"
                                data-bs-toggle="collapse" data-bs-target="#<?= $id_secao ?>"
                                aria-expanded="<?= $aberta ? 'true' : 'false' ?>" aria-controls="<?= $id_secao ?>">
                            <span class="accordion-header-content">
                                <span class="section-icon <?= $classes_icone[$posicao % count($classes_icone)] ?>">
                                    <i class="bi <?= $ed($secao['icone']) ?>" aria-hidden="true"></i>
                                </span>
                                <span class="section-number"><?= str_pad((string) ($posicao + 1), 2, '0', STR_PAD_LEFT) ?>.</span>
                                <span class="section-title"><?= $ed($secao['titulo']) ?></span>
                            </span>
                        </button>
                    </h2>

                    <div id="<?= $id_secao ?>" class="accordion-collapse collapse<?= $aberta ? ' show' : '' ?>" data-bs-parent="#termsAccordion">
                        <div class="accordion-body">
                            <div class="accordion-body-content conteudo-legal">
                                <?= $secao['html'] ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

        </div>
    </main>

    <?php include __DIR__ . '/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (() => {
            const botao = document.getElementById('abrirTudo');
            const acordeao = document.getElementById('termsAccordion');
            let aberto = false;

            botao.addEventListener('click', () => {
                aberto = !aberto;
                acordeao.querySelectorAll('.accordion-collapse').forEach((painel) => {
                    if (aberto) {
                        painel.removeAttribute('data-bs-parent');
                        painel.classList.add('show');
                    } else {
                        painel.classList.remove('show');
                        painel.setAttribute('data-bs-parent', '#termsAccordion');
                    }
                });
                acordeao.querySelectorAll('.accordion-button').forEach((b) => {
                    b.classList.toggle('collapsed', !aberto);
                    b.setAttribute('aria-expanded', String(aberto));
                });
                botao.innerHTML = aberto
                    ? '<i class="bi bi-arrows-collapse" aria-hidden="true"></i> Fechar todas as seções'
                    : '<i class="bi bi-arrows-expand" aria-hidden="true"></i> Abrir todas as seções';
            });

            window.addEventListener('beforeprint', () => {
                acordeao.querySelectorAll('.accordion-collapse').forEach((p) => p.classList.add('show'));
            });
        })();
    </script>
</body>
</html>
