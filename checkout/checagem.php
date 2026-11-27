<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/../includes/sessao.php';
}

require_once __DIR__ . '/../includes/mercadopago.php';

$conta_logada = $_SESSION['conta'] ?? null;
if (!$conta_logada) {
    header('Location: ../auth/login.php');
    exit;
}

$e = fn($valor) => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');

$numero_pedido = (string) ($_GET['pedido'] ?? '');
$pedido        = $_SESSION['pedidos'][$numero_pedido] ?? null;

if ($pedido !== null && in_array($pedido['status'], ['pending', 'in_process', 'authorized'], true) && !empty($pedido['mp_id'])) {
    $consulta = mp_consultar_order($pedido['mp_id']);
    if ($consulta['ok']) {
        $pedido = atualizar_pedido_com_order($numero_pedido, $consulta['dados']);
    }
}

$status   = $pedido['status'] ?? 'invalido';
$aprovado = $status === 'approved';
$pendente = in_array($status, ['pending', 'in_process', 'authorized'], true);
$recusado = !$aprovado && !$pendente;
$mensagem = $pedido ? mp_mensagem_status($status, $pedido['status_detail'] ?? '') : 'Não encontramos este pedido.';

$url_tentar = $pedido
    ? 'pagamento.php?' . http_build_query(['plano' => $pedido['slug_plano'], 'metodo' => $pedido['metodo_slug']])
    : 'descricao.php';

if ($aprovado) {
    $titulo = 'Pagamento confirmado';
    $texto  = $pedido['tipo'] === 'agendado'
        ? 'Tudo certo! O pagamento foi aprovado.'
        : 'Tudo certo! Seu plano já está ativo e o acesso foi liberado.';
} elseif ($pendente && ($pedido['metodo_slug'] ?? '') === 'pix') {
    $titulo = 'Pague com PIX para liberar o acesso';
    $texto  = 'Use o QR Code ou o código copia e cola no app do seu banco. Esta página atualiza sozinha quando o pagamento for confirmado.';
} elseif ($pendente && ($pedido['metodo_slug'] ?? '') === 'boleto') {
    $titulo = 'Boleto gerado';
    $texto  = 'Pague até a data de vencimento. A compensação leva até 2 dias úteis, e o acesso é liberado em seguida.';
} elseif ($pendente) {
    $titulo = 'Pagamento em análise';
    $texto  = $mensagem;
} else {
    $titulo = 'Não foi possível confirmar';
    $texto  = $mensagem;
}

$simbolo = $aprovado ? 'sucesso' : ($pendente ? 'pendente' : 'erro');
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Alexandria - <?= $e($titulo) ?></title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <link rel="stylesheet" href="../estilo/alexandria.css?v=<?= filemtime(__DIR__ . '/../estilo/alexandria.css') ?>">
    <link rel="stylesheet" href="../estilo/paginas/checkout-checagem.css?v=<?= filemtime(__DIR__ . '/../estilo/paginas/checkout-checagem.css') ?>">
    <link rel="stylesheet" href="../estilo/responsivo.css?v=<?= filemtime(__DIR__ . '/../estilo/responsivo.css') ?>">
    <link rel="stylesheet" href="../estilo/site.css?v=<?= filemtime(__DIR__ . '/../estilo/site.css') ?>">
</head>

<body class="pagina-site">

    <?php include __DIR__ . '/../includes/navbar.html'; ?>

    <header class="banner-verificacao">
        <div class="banner-conteudo">
            <h1>Planos</h1>
            <p>Quer ter acesso aos nossos conteúdos? Acompanhe nossas tabelas de planos!</p>
            <div class="banner-botoes">
                <a href="../web/plano.php" class="btn-garantir-vaga">Garantir Minha Vaga</a>
                <a href="../web/missao.php" class="btn-conhecer-plataforma">Conhecer a Missão</a>
            </div>
        </div>
    </header>

    <main class="conteudo-principal">
        <div class="status-pagamento" id="statusPagamento"
             data-status="<?= $e($status) ?>"
             data-pedido="<?= $e($numero_pedido) ?>">

            <div class="simbolo-status <?= $simbolo ?>" id="simboloStatus" role="status" aria-live="polite">
                <span class="anel"></span>
                <i class="fa-solid fa-check icone-status" aria-hidden="true"></i>
                <i class="fa-solid fa-xmark icone-status" aria-hidden="true"></i>
                <i class="fa-regular fa-clock icone-status" aria-hidden="true"></i>
            </div>

            <h2 id="tituloStatus"><?= $e($titulo) ?></h2>
            <p id="textoStatus"><?= $e($texto) ?></p>
            <?php if (!empty($pedido['mp_id'])): ?>
            <p class="id-order">Pedido <?= $e($pedido['numero']) ?> · Order ID no Mercado Pago: <strong><?= $e($pedido['mp_id']) ?></strong></p>
            <?php endif; ?>

            <?php if ($aprovado && $pedido['tipo'] === 'agendado'): ?>
            <p class="aviso-agendado">
                <i class="fa-regular fa-calendar-check" aria-hidden="true"></i>
                O <?= $e($pedido['plano']) ?> começa em <?= $e(data_br($pedido['inicio_acesso'])) ?>. Até lá, seu acesso segue no plano atual.
            </p>
            <?php endif; ?>

            <?php if ($pendente && !empty($pedido['pix'])): ?>
            <section class="bloco-pix" aria-label="Pagamento por PIX">
                <?php if (!empty($pedido['pix']['qr_base64'])): ?>
                <img class="qr-pix" src="data:image/png;base64,<?= $e($pedido['pix']['qr_base64']) ?>" alt="QR Code do PIX no valor de <?= $e(preco_formatado($pedido['valor_pago'])) ?>">
                <?php endif; ?>
                <p class="valor-pix">Valor: <strong><?= $e(preco_formatado($pedido['valor_pago'])) ?></strong></p>
                <label for="codigoPix" class="rotulo-copia">PIX copia e cola</label>
                <textarea id="codigoPix" class="codigo-copia" rows="3" readonly><?= $e($pedido['pix']['copia_e_cola']) ?></textarea>
                <button type="button" class="btn-copiar" data-copiar="codigoPix">
                    <i class="fa-regular fa-copy" aria-hidden="true"></i> Copiar código
                </button>
                <?php if (!empty($pedido['pix']['expira_em'])): ?>
                <p class="nota-pix">O código vale até <?= $e(date('d/m/Y \à\s H:i', strtotime($pedido['pix']['expira_em']))) ?>.</p>
                <?php endif; ?>
                <p class="nota-pix" id="aguardandoPix"><i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i> Aguardando a confirmação do banco...</p>
            </section>
            <?php endif; ?>

            <?php if ($pendente && !empty($pedido['boleto'])): ?>
            <section class="bloco-pix" aria-label="Pagamento por boleto">
                <p class="valor-pix">Valor: <strong><?= $e(preco_formatado($pedido['valor_pago'])) ?></strong></p>
                <?php if (!empty($pedido['boleto']['linha'])): ?>
                <label for="linhaBoleto" class="rotulo-copia">Linha digitável</label>
                <textarea id="linhaBoleto" class="codigo-copia" rows="2" readonly><?= $e($pedido['boleto']['linha']) ?></textarea>
                <button type="button" class="btn-copiar" data-copiar="linhaBoleto">
                    <i class="fa-regular fa-copy" aria-hidden="true"></i> Copiar linha digitável
                </button>
                <?php endif; ?>
                <a href="<?= $e($pedido['boleto']['url']) ?>" class="btn-plataforma" target="_blank" rel="noopener">
                    Abrir boleto <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                </a>
                <?php if (!empty($pedido['boleto']['vence_em'])): ?>
                <p class="nota-pix">Vencimento: <?= $e(date('d/m/Y', strtotime($pedido['boleto']['vence_em']))) ?>.</p>
                <?php endif; ?>
            </section>
            <?php endif; ?>

            <?php if ($aprovado): ?>
            <section class="comprovante" id="comprovante" aria-labelledby="tituloComprovante">
                <div class="comprovante-topo">
                    <h3 id="tituloComprovante">Comprovante de contratação</h3>
                    <span>Nº <?= $e($pedido['numero']) ?></span>
                </div>
                <dl class="comprovante-dados">
                    <dt>Data</dt><dd><?= $e($pedido['aprovado_em'] ?? $pedido['data_hora']) ?></dd>
                    <dt>Fornecedor</dt><dd><?= $e($empresa['razao_social']) ?> &middot; CNPJ <?= $e($empresa['cnpj']) ?></dd>
                    <dt>Cliente</dt><dd><?= $e($pedido['cliente']) ?> (<?= $e($pedido['email']) ?>)</dd>
                    <dt>Plano</dt><dd><?= $e($pedido['plano']) ?></dd>
                    <dt>Valor pago</dt>
                    <dd>
                        <?= $e(preco_formatado($pedido['valor_pago'])) ?> via <?= $e($pedido['metodo']) ?>
                        <?php if (($pedido['metodo_slug'] ?? '') === 'cartao'): ?>
                        (<?= !empty($pedido['cartao_final']) ? 'final ' . $e($pedido['cartao_final']) . ', ' : '' ?><?= (int) ($pedido['parcelas'] ?? 1) ?>x)
                        <?php endif; ?>
                    </dd>
                    <dt>Order ID</dt><dd>Mercado Pago <?= $e($pedido['mp_id']) ?></dd>
                    <?php if (!empty($pedido['mp_pagamento_id'])): ?>
                    <dt>Pagamento</dt><dd><?= $e($pedido['mp_pagamento_id']) ?></dd>
                    <?php endif; ?>
                    <dt>Acesso a partir de</dt><dd><?= $e(data_br($pedido['inicio_acesso'])) ?></dd>
                    <dt>Renovação</dt><dd>Automática: <?= $e(preco_formatado($pedido['valor_mensal'])) ?>/mês, próxima cobrança em <?= $e(data_br($pedido['proxima_cobranca'])) ?>. Cancele quando quiser no seu Perfil.</dd>
                    <dt>Arrependimento</dt><dd>Até <?= $e(data_br($pedido['arrependimento_ate'])) ?>, com devolução integral em até <?= (int) $empresa['prazo_reembolso_dias'] ?> dias.</dd>
                </dl>
                <p class="comprovante-nota">Enviamos uma cópia deste comprovante para <?= $e($pedido['email']) ?>. A nota fiscal chega no mesmo e-mail.</p>
                <button type="button" class="btn-imprimir" onclick="window.print()">
                    <i class="fa-solid fa-print" aria-hidden="true"></i> Imprimir ou salvar comprovante
                </button>
            </section>
            <?php endif; ?>

            <div class="acoes-status">
                <?php if ($aprovado): ?>
                <a href="../comuns/visualizar-curso.php" class="btn-plataforma">
                    Ir para a plataforma <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
                <?php elseif ($pendente): ?>
                <button type="button" class="btn-tentar-novamente" id="botaoVerificar">Já paguei, verificar agora</button>
                <a href="<?= $e($url_tentar) ?>" class="btn-tentar-novamente">Escolher outra forma de pagamento</a>
                <?php else: ?>
                <a href="<?= $e($url_tentar) ?>" class="btn-tentar-novamente">Tentar novamente</a>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <script src="../js/paginas/checkout-checagem.js?v=<?= filemtime(__DIR__ . '/../js/paginas/checkout-checagem.js') ?>"></script>
</body>
</html>
