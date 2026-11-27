<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/../includes/sessao.php';
}

require_once __DIR__ . '/../includes/dados.php';
require_once __DIR__ . '/../includes/email.php';

// Só acessa quem veio do cadastro, da recuperação de senha ou do pedido de exclusão da conta (web/conta.php).
exige_etapa_auth(['cadastro', 'recuperacao', 'exclusao'], null);
$motivo = ['cadastro' => 'cadastro', 'exclusao' => 'exclusao'][$_SESSION['fluxo_auth'] ?? ''] ?? 'recuperacao';
$novo_cadastro = false;

$redirecionar = destino_redirecionamento();
$qs_redirecionar = $redirecionar !== '' ? '?redirecionar=' . urlencode($redirecionar) : '';

// Exclusão da conta: o e-mail é sempre o da conta logada que pediu a exclusão, nunca outro.
if ($motivo === 'exclusao') {
    $pedido_exclusao = $_SESSION['exclusao'] ?? null;
    if (!$pedido_exclusao || empty($_SESSION['conta']['id']) || (int) $pedido_exclusao['id'] !== (int) $_SESSION['conta']['id']) {
        unset($_SESSION['exclusao'], $_SESSION['fluxo_auth']);
        header('Location: ../web/conta.php');
        exit;
    }
    $redirecionar = $qs_redirecionar = '';
}

if ($motivo !== 'exclusao' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nome']) && !isset($_POST['codigo'])) {
    $dados_cadastro = [
        'nome'              => trim((string) ($_POST['nome'] ?? '')),
        'email'             => trim((string) ($_POST['email'] ?? '')),
        'data_nascimento'   => trim((string) ($_POST['data_nascimento'] ?? '')),
        'telefone'          => trim((string) ($_POST['telefone'] ?? '')),
    ];
    $idade = idade_em_anos($dados_cadastro['data_nascimento']);
    $erro  = '';

    if ($dados_cadastro['nome'] === '' || !filter_var($dados_cadastro['email'], FILTER_VALIDATE_EMAIL) || $dados_cadastro['telefone'] === '') {
        $erro = 'Preencha nome, e-mail válido e telefone.';
    } elseif ($idade === null) {
        $erro = 'Informe uma data de nascimento válida.';
    } elseif ($idade < (int) $empresa['idade_minima']) {
        $erro = 'A Alexandria é só para maiores de 18 anos.';
    } elseif (($_POST['declaracao_maioridade'] ?? '') !== '1') {
        $erro = 'A Alexandria é só para maiores de 18 anos. Confirme que você tem 18 anos ou mais.';
    } elseif (($_POST['aceite_termos'] ?? '') !== '1') {
        $erro = 'Para criar a conta, aceite os Termos de Uso.';
    } elseif (conta_por_email($dados_cadastro['email']) !== null) {
        // Sem isto, o fluxo seguia e trocava a senha da conta existente, descartando os dados digitados.
        $erro = 'Já existe uma conta com esse e-mail. Entre com ela ou use "Esqueci minha senha" na tela de login.';
    }

    if ($erro !== '') {
        $_SESSION['erro_cadastro']   = $erro;
        $_SESSION['cadastro_antigo'] = $dados_cadastro + ['aceita_promocoes' => ($_POST['aceita_promocoes'] ?? '') === '1'];
        header('Location: cadastro.php' . $qs_redirecionar);
        exit;
    }

    $_SESSION['cadastro'] = $dados_cadastro + [
        'aceita_promocoes_em'   => (($_POST['aceita_promocoes'] ?? '') === '1') ? date('c') : null,
        'maioridade_declarada_em' => date('c'),
        'aceite_termos'           => ['em' => date('c'), 'versao' => '2026-11-21'],
    ];
    $_SESSION['recuperacao'] = ['email' => $dados_cadastro['email'], 'etapa' => 'codigo'];
    $novo_cadastro = true;
}

// O e-mail vem só da sessão (gravado pelo cadastro, pela recuperação de senha ou pelo pedido de exclusão),
// nunca da URL: assim ninguém manda código para um endereço qualquer.
if ($motivo === 'exclusao') {
    $email_recuperacao = (string) $pedido_exclusao['email'];
} else {
    $email_recuperacao = trim((string) ($_SESSION['recuperacao']['email'] ?? ''));
    if ($email_recuperacao === '') {
        header('Location: verificacao-email.php' . $qs_redirecionar);
        exit;
    }
    $_SESSION['recuperacao'] = ['email' => $email_recuperacao, 'etapa' => 'codigo'];
}

$nome_destinatario = '';
if ($motivo === 'exclusao') {
    $nome_destinatario = (string) ($_SESSION['conta']['nome'] ?? '');
} elseif ($motivo === 'cadastro') {
    $nome_destinatario = (string) ($_SESSION['cadastro']['nome'] ?? '');
} else {
    $nome_destinatario = (string) (conta_por_email($email_recuperacao)['nome'] ?? '');
}

$erro_codigo = '';
$erro_envio  = '';
$aviso_envio = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reenviar'])) {
    // "Reenviar código"
    $envio = codigo_enviar($email_recuperacao, $nome_destinatario, $motivo);
    if ($envio['ok']) {
        $aviso_envio = 'Enviamos um novo código.';
    } else {
        $erro_envio = $envio['mensagem'];
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['codigo'])) {
    // Conferência do código digitado
    $codigo = preg_replace('/\D/', '', implode('', (array) ($_POST['codigo'] ?? [])));
    $conferencia = codigo_conferir($email_recuperacao, $codigo, $motivo);

    if ($conferencia['ok'] && $motivo === 'exclusao') {
        // Código certo: volta para a "Minha conta", que pede a confirmação final antes de apagar.
        $_SESSION['fluxo_auth'] = 'exclusao-verificada';
        $_SESSION['exclusao']['verificado_em'] = time();
        header('Location: ../web/conta.php?excluir=confirmar');
        exit;
    }
    if ($conferencia['ok']) {
        $_SESSION['fluxo_auth']      = 'codigo-verificado';
        $_SESSION['email_verificado'] = $email_recuperacao;
        $_SESSION['recuperacao']      = ['email' => $email_recuperacao, 'etapa' => 'senha'];
        header('Location: confirmacao-senha.php' . $qs_redirecionar);
        exit;
    }
    $erro_codigo = $conferencia['mensagem'];
} elseif ($novo_cadastro || !codigo_valido(codigo_atual($email_recuperacao, $motivo))) {
    // Chegada na tela: manda o código, a menos que já exista um válido para este e-mail e este fluxo
    // (assim, recarregar a página não dispara outro e-mail).
    $atual = codigo_atual($email_recuperacao, $motivo);
    if (!codigo_valido($atual) || ($novo_cadastro && codigo_espera_reenvio($atual) === 0)) {
        $envio = codigo_enviar($email_recuperacao, $nome_destinatario, $motivo);
        if (!$envio['ok']) {
            $erro_envio = $envio['mensagem'];
        }
    }
}

$codigo_enviado  = codigo_atual($email_recuperacao, $motivo);
$espera_reenvio  = codigo_espera_reenvio(codigo_atual($email_recuperacao));
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

// Textos da tela conforme o fluxo.
$titulo_tela = $motivo === 'exclusao' ? 'Confirmar exclusão da conta' : 'Confirmação de Email';
$texto_tela  = $motivo === 'exclusao'
    ? 'Para sua segurança, a exclusão só continua depois de confirmar o código enviado ao e-mail da conta.'
    : 'Para prosseguir com o seu acesso à conta, por favor, coloque o código de seu email.';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alexandria - Confirmação de código</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <link rel="stylesheet" href="../estilo/alexandria.css?v=<?= filemtime(__DIR__ . '/../estilo/alexandria.css') ?>">
    <link rel="stylesheet" href="../estilo/paginas/auth-verificacao-mensagem.css?v=<?= filemtime(__DIR__ . '/../estilo/paginas/auth-verificacao-mensagem.css') ?>">
<link rel="stylesheet" href="../estilo/responsivo.css?v=<?= filemtime(__DIR__ . '/../estilo/responsivo.css') ?>">
<link rel="stylesheet" href="../estilo/site.css?v=<?= filemtime(__DIR__ . '/../estilo/site.css') ?>">
</head>

<body class="pagina-site">

    <?php
        include __DIR__ . '/../includes/navbar.html';
    ?>

    <header class="banner-verificacao">

        <div class="banner-conteudo">

            <h1><?= $e($titulo_tela) ?></h1>

            <p>
                <?= $e($texto_tela) ?>
            </p>

            <div class="banner-botoes">

                <a href="../web/plano.php" class="btn-garantir-vaga">
                    Garantir Minha Vaga
                </a>

                <a href="../web/missao.php" class="btn-conhecer-plataforma">
                    Conhecer a Missão
                </a>

            </div>

        </div>

    </header>

    <section class="secao-confirmacao">

        <h2><?= $e($titulo_tela) ?></h2>

        <h3>Informe o código de confirmação</h3>

        <?php if ($codigo_enviado): ?>
        <p class="dica-codigo">
            Enviamos um código de <?= CODIGO_DIGITOS ?> números para <strong><?= $e($email_recuperacao) ?></strong>.
            Ele vale por <?= CODIGO_VALIDADE_MIN ?> minutos. Se não encontrar, olhe também a caixa de spam.
        </p>
        <?php endif; ?>

        <?php if ($aviso_envio !== ''): ?>
        <p class="aviso-envio" role="status"><i class="fa-solid fa-circle-check"></i> <?= $e($aviso_envio) ?></p>
        <?php endif; ?>

        <?php if ($erro_envio !== ''): ?>
        <p class="aviso-erro" role="alert"><i class="fa-solid fa-circle-exclamation"></i> <?= $e($erro_envio) ?></p>
        <?php endif; ?>

        <form method="post" action="verificacao-mensagem.php<?= $e($qs_redirecionar) ?>">

            <div class="codigo-caixinhas">
                <input type="text" name="codigo[]" class="input-codigo" maxlength="1" inputmode="numeric" required>
                <input type="text" name="codigo[]" class="input-codigo" maxlength="1" inputmode="numeric" required>
                <input type="text" name="codigo[]" class="input-codigo" maxlength="1" inputmode="numeric" required>
                <input type="text" name="codigo[]" class="input-codigo" maxlength="1" inputmode="numeric" required>
                <input type="text" name="codigo[]" class="input-codigo" maxlength="1" inputmode="numeric" required>
            </div>

            <?php if ($erro_codigo !== ''): ?>
            <p class="aviso-erro" role="alert"><i class="fa-solid fa-circle-exclamation"></i> <?= $e($erro_codigo) ?></p>
            <?php endif; ?>

            <button type="submit" class="btn-verificar">
                Verificar
            </button>

        </form>

        <form method="post" action="verificacao-mensagem.php<?= $e($qs_redirecionar) ?>" class="form-reenviar">
            <input type="hidden" name="reenviar" value="1">
            <span>Não recebeu?</span>
            <button type="submit" class="btn-reenviar" id="botaoReenviar" data-espera="<?= (int) $espera_reenvio ?>"<?= $espera_reenvio > 0 ? ' disabled' : '' ?>>
                <?= $espera_reenvio > 0 ? 'Reenviar código em ' . (int) $espera_reenvio . 's' : 'Reenviar código' ?>
            </button>
        </form>

        <?php if ($motivo === 'exclusao'): ?>
        <p class="cancelar-exclusao"><a href="../web/conta.php?excluir=cancelar">Desistir e manter minha conta</a></p>
        <?php endif; ?>

    </section>

    <?php
        include __DIR__ . '/../includes/footer.php';
    ?>

    <script src="../js/paginas/auth-verificacao-mensagem.js?v=<?= filemtime(__DIR__ . '/../js/paginas/auth-verificacao-mensagem.js') ?>"></script>

</body>
</html>