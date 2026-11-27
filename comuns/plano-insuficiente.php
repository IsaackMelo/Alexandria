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

$chave_recurso = (string) ($_GET['recurso'] ?? '');
$recurso       = $recursos_plano[$chave_recurso] ?? null;

if ($recurso === null || conta_pode_acessar($chave_recurso)) {
    header('Location: visualizar-curso.php');
    exit;
}

$plano_atual     = $planos_alexandria[$_SESSION['conta']['plano']] ?? null;
$plano_necessario = $planos_alexandria[$recurso['plano']];

$liberados = array_filter(
    $recursos_plano,
    fn($item) => nivel_do_plano($item['plano']) > nivel_do_plano($_SESSION['conta']['plano'])
              && nivel_do_plano($item['plano']) <= $plano_necessario['nivel']
);

$url_upgrade = '../checkout/descricao.php?' . http_build_query(['plano' => $plano_necessario['slug']]);

$plano_agendado = $planos_alexandria[$_SESSION['conta']['plano_agendado'] ?? ''] ?? null;
$upgrade_agendado = $plano_agendado !== null && $plano_agendado['nivel'] >= $plano_necessario['nivel'];
$data_agendada = '';
if ($upgrade_agendado && !empty($_SESSION['conta']['plano_agendado_em'])) {
    $data_agendada = date('d/m/Y', strtotime($_SESSION['conta']['plano_agendado_em']));
}
$e = fn($valor) => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="../imagens/alex.png">
    <title>Recurso do <?= $e($plano_necessario['nome']) ?> - Alexandria</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../estilo/alexandria.css?v=<?= filemtime(__DIR__ . '/../estilo/alexandria.css') ?>">
    <link rel="stylesheet" href="../estilo/paginas/comuns-plano-insuficiente.css?v=<?= filemtime(__DIR__ . '/../estilo/paginas/comuns-plano-insuficiente.css') ?>">
    <link rel="stylesheet" href="../estilo/responsivo.css?v=<?= filemtime(__DIR__ . '/../estilo/responsivo.css') ?>">
</head>
<body>

    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="container-principal">
        <?php include __DIR__ . '/../includes/topbar.php'; ?>

        <main class="area-bloqueio">
            <section class="cartao-bloqueio">

                <div class="selo-cadeado"><i class="fa-solid fa-lock"></i></div>

                <span class="rotulo-plano">Disponível a partir do <?= $e($plano_necessario['nome']) ?></span>

                <h1>Seu plano não inclui <?= $e($recurso['chamada']) ?></h1>

                <p class="texto-bloqueio">
                    Você está no <strong><?= $e($plano_atual['nome'] ?? 'plano atual') ?></strong>.
                    Para usar <?= $e($recurso['chamada']) ?>, faça o upgrade para o
                    <strong><?= $e($plano_necessario['nome']) ?></strong>.
                </p>

                <div class="lista-liberados">
                    <span class="titulo-liberados">Com o <?= $e($plano_necessario['curto']) ?> você libera:</span>
                    <ul>
                        <?php foreach ($liberados as $item): ?>
                        <li>
                            <i class="<?= $e($item['icone']) ?>"></i>
                            <div>
                                <strong><?= $e($item['nome']) ?></strong>
                                <span><?= $e($item['descricao']) ?></span>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="acoes-bloqueio">
                    <a href="visualizar-curso.php" class="botao-bloqueio secundario">Voltar aos cursos</a>
                    <?php if ($upgrade_agendado): ?>
                    <span class="aviso-agendado">
                        <i class="fa-regular fa-calendar-check"></i>
                        Seu <?= $e($plano_agendado['nome']) ?> começa<?= $data_agendada !== '' ? ' em ' . $e($data_agendada) : ' no próximo ciclo' ?>
                    </span>
                    <?php else: ?>
                    <a href="<?= $e($url_upgrade) ?>" class="botao-bloqueio principal">
                        Fazer upgrade por <?= $e(preco_formatado($plano_necessario['preco'])) ?>/mês
                    </a>
                    <?php endif; ?>
                </div>

            </section>
        </main>
    </div>

</body>
</html>
