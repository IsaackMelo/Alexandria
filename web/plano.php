<?php
require_once __DIR__ . '/../includes/sessao.php';
require_once __DIR__ . '/../includes/dados.php';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alexandria - Planos</title> 
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <link rel="stylesheet" href="../estilo/alexandria.css?v=<?= filemtime(__DIR__ . '/../estilo/alexandria.css') ?>">
    <link rel="stylesheet" href="../estilo/paginas/web-plano.css?v=<?= filemtime(__DIR__ . '/../estilo/paginas/web-plano.css') ?>">
<link rel="stylesheet" href="../estilo/responsivo.css?v=<?= filemtime(__DIR__ . '/../estilo/responsivo.css') ?>">
<link rel="stylesheet" href="../estilo/site.css?v=<?= filemtime(__DIR__ . '/../estilo/site.css') ?>">
</head>
<body class="pagina-site">

    <?php
        include __DIR__ . '/../includes/navbar.html';
    ?>

    <header class="banner-verificacao">
        <div class="banner-conteudo">

            <h1>Planos</h1>

            <p>Quer ter acesso aos nossos conteúdos? Acompanhe nossas tabelas de planos!</p>

            <div class="banner-botoes">
                
                <a href="plano.php" class="btn-garantir-vaga">Garantir Minha Vaga</a>

                <a href="missao.php" class="btn-conhecer-plataforma">Conhecer a Missão</a>
            </div>

        </div>
    </header>

    <?php if (($_GET['devolucao'] ?? '') === 'ok' && !empty($_SESSION['devolucao'])): ?>
    <p class="aviso-devolucao" role="status">
        Pronto: sua devolução foi pedida e o plano foi encerrado. O valor de
        <strong><?= htmlspecialchars(preco_formatado((float) $_SESSION['devolucao']['valor'])) ?></strong>
        volta pela mesma forma de pagamento em até <?= (int) ($empresa['prazo_reembolso_dias'] ?? 10) ?> dias.
    </p>
    <?php endif; ?>

    <section class="secao-planos">
        <div class="planos-grid">

<?php foreach (array_values($planos_alexandria) as $posicao_plano => $plano_card):
                $destaque = $posicao_plano === 1;
                $cor_numero = $destaque ? 'numero-dourado' : 'numero-vinho';
            ?>
            <div class="plano-card<?= $destaque ? ' plano-destaque' : '' ?>">
                <h2 class="plano-titulo"><?= htmlspecialchars($plano_card['curto']) ?></h2>

                <p class="plano-preco"><?= htmlspecialchars(preco_formatado($plano_card['preco'])) ?></p>
                <p class="plano-periodo">/Mês</p>

                <hr class="plano-divisor">

                <ul class="plano-lista">
                    <?php foreach ($plano_card['itens'] as $numero_item => $item_plano): ?>
                    <li><span class="plano-numero <?= $cor_numero ?>"><?= str_pad((string) ($numero_item + 1), 2, '0', STR_PAD_LEFT) ?></span> <?= htmlspecialchars($item_plano) ?></li>
                    <?php endforeach; ?>
                </ul>

                <a href="../checkout/descricao.php?plano=<?= urlencode($plano_card['slug']) ?>" class="<?= $destaque ? 'plano-btn-vinho' : 'plano-btn-dourado' ?>">Garantir Minha Vaga</a>
            </div>
            <?php endforeach; ?>

        </div>

        <p class="aviso-renovacao">
            Planos mensais com <strong>renovação automática</strong>. Cancele quando quiser pelo seu perfil, sem multa.
            Você tem 7 dias para desistir e receber o valor de volta. Preços com tributos incluídos.
            <a href="termos.php">Leia os Termos de Uso</a>.
        </p>
    </section>

    <?php
        include __DIR__ . '/../includes/footer.php';
    ?>

</body>
</html>

