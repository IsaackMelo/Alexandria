<?php
/**
 * "Minha conta" na parte web do site: qualquer conta logada (com ou sem plano) vê e edita os próprios dados,
 * gerencia as ofertas, baixa os dados, sai da conta e exclui a conta.
 *
 * Exclusão em três passos, sem se misturar com cadastro e recuperação de senha:
 *   1. aqui, "Excluir conta" grava $_SESSION['exclusao'] e a etapa 'exclusao';
 *   2. auth/verificacao-mensagem.php manda o código (motivo 'exclusao') para o e-mail da conta logada
 *      e, com o código certo, muda a etapa para 'exclusao-verificada';
 *   3. de volta aqui (?excluir=confirmar), a pessoa confirma e a conta é apagada.
 */
require_once __DIR__ . '/../includes/sessao.php';
require_once __DIR__ . '/../includes/dados.php';

const EXCLUSAO_VALIDADE_SEG = 900; // a confirmação final vale por 15 minutos depois do código

if (empty($_SESSION['conta']['id'])) {
    header('Location: ../auth/login.php?redirecionar=' . urlencode('../web/conta.php'));
    exit;
}

$conta = conta_por_id((int) $_SESSION['conta']['id']);
if ($conta === null) {
    $_SESSION = [];
    session_destroy();
    header('Location: ../auth/login.php');
    exit;
}
// Mantém o modo "Ver como Estudante" do ADM e atualiza o resto da sessão com o banco.
$conta_sessao = $_SESSION['conta'];
$_SESSION['conta'] = $conta;
if (isset($conta_sessao['tipo_original'])) {
    $_SESSION['conta']['tipo_original'] = $conta_sessao['tipo_original'];
    $_SESSION['conta']['tipo']          = $conta_sessao['tipo'];
}

$isAdm   = $conta['tipo'] === 'ADM';
$id      = (int) $conta['id'];
$e       = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$acao    = $_POST['acao'] ?? '';
$erros   = [];

/** O pedido de exclusão desta conta, se o código já foi confirmado e ainda está no prazo. */
function exclusao_verificada(int $id): bool {
    $pedido = $_SESSION['exclusao'] ?? null;
    return ($_SESSION['fluxo_auth'] ?? '') === 'exclusao-verificada'
        && $pedido && (int) $pedido['id'] === $id
        && !empty($pedido['verificado_em']) && time() - (int) $pedido['verificado_em'] <= EXCLUSAO_VALIDADE_SEG;
}

function encerrar_pedido_exclusao(): void {
    unset($_SESSION['exclusao']);
    if (in_array($_SESSION['fluxo_auth'] ?? '', ['exclusao', 'exclusao-verificada'], true)) {
        unset($_SESSION['fluxo_auth']);
    }
}

// Desistir da exclusão (link na tela do código ou aqui).
if (($_GET['excluir'] ?? '') === 'cancelar') {
    encerrar_pedido_exclusao();
    header('Location: conta.php');
    exit;
}

// 1. Salvar dados pessoais.
if ($acao === 'salvar-dados') {
    $nome      = trim(preg_replace('/\s+/u', ' ', (string) ($_POST['nome'] ?? '')));
    $telefone  = trim((string) ($_POST['telefone'] ?? ''));
    $data_nasc = trim((string) ($_POST['data_nascimento'] ?? ''));

    if (mb_strlen($nome) < 2 || mb_strlen($nome) > 120) {
        $erros[] = 'Informe seu nome (de 2 a 120 caracteres).';
    }
    if ($telefone !== '' && (!preg_match('/^[\d\s()+\-]{8,20}$/', $telefone) || strlen(preg_replace('/\D/', '', $telefone)) < 10)) {
        $erros[] = 'Informe um telefone válido com DDD, por exemplo (11) 91234-5678.';
    }
    if ($data_nasc !== '') {
        $idade = idade_em_anos($data_nasc);
        if ($idade === null) {
            $erros[] = 'Informe uma data de nascimento válida.';
        } elseif ($idade < (int) $empresa['idade_minima']) {
            $erros[] = 'A Alexandria é só para maiores de ' . (int) $empresa['idade_minima'] . ' anos.';
        }
    }

    if (!$erros) {
        conta_atualizar_dados($id, $nome, $telefone !== '' ? $telefone : null, $data_nasc !== '' ? $data_nasc : null);
        $_SESSION['conta_lida_em'] = 0; // a navbar e o sistema releem a conta no próximo acesso
        header('Location: conta.php?salvo=1');
        exit;
    }
}

// 2. Ofertas (consentimento da LGPD).
if (!$isAdm && in_array($acao, ['aceitar-ofertas', 'recusar-ofertas'], true)) {
    conta_definir_ofertas($id, $acao === 'aceitar-ofertas');
    header('Location: conta.php?ofertas=' . ($acao === 'aceitar-ofertas' ? 'ativadas' : 'desativadas') . '#privacidade');
    exit;
}

// 3a. Pedir a exclusão: manda para a confirmação por código no e-mail da conta.
if (!$isAdm && $acao === 'excluir-iniciar') {
    $_SESSION['exclusao'] = ['id' => $id, 'email' => $conta['email'], 'iniciado_em' => time()];
    $_SESSION['fluxo_auth'] = 'exclusao';
    header('Location: ../auth/verificacao-mensagem.php');
    exit;
}

// 3b. Confirmação final, só depois do código certo.
if (!$isAdm && $acao === 'excluir-confirmar') {
    if (!exclusao_verificada($id)) {
        encerrar_pedido_exclusao();
        $erros[] = 'O prazo para confirmar a exclusão acabou. Peça a exclusão de novo para receber outro código.';
    } elseif (($_POST['confirmar_exclusao'] ?? '') !== '1') {
        $erros[] = 'Marque a caixa confirmando que entende que a exclusão não pode ser desfeita.';
    } else {
        conta_excluir($id); // apaga também pagamentos, matrículas e resultados (ON DELETE CASCADE)
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $c = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $c['path'], $c['domain'], $c['secure'], $c['httponly']);
        }
        session_destroy();
        header('Location: ../auth/login.php?conta=excluida');
        exit;
    }
}

$mostrar_confirmacao = !$isAdm && exclusao_verificada($id);
if (($_GET['excluir'] ?? '') === 'confirmar' && !$mostrar_confirmacao) {
    encerrar_pedido_exclusao();
    $erros[] = 'O prazo para confirmar a exclusão acabou. Peça a exclusão de novo para receber outro código.';
}

// Valores do formulário (os digitados, se houve erro).
$valor_nome      = $acao === 'salvar-dados' ? (string) ($_POST['nome'] ?? '') : (string) $conta['nome'];
$valor_telefone  = $acao === 'salvar-dados' ? (string) ($_POST['telefone'] ?? '') : (string) ($conta['telefone'] ?? '');
$valor_data_nasc = $acao === 'salvar-dados' ? (string) ($_POST['data_nascimento'] ?? '') : (string) ($conta['data_nascimento'] ?? '');

$slug_plano     = $isAdm ? '' : (string) ($conta['plano'] ?? '');
$nome_plano     = $slug_plano !== '' ? ($planos_alexandria[$slug_plano]['nome'] ?? ucfirst($slug_plano)) : '';
$recebe_ofertas = !empty($conta['aceita_promocoes_em']);
$iniciais       = implode('', array_map(fn($p) => mb_strtoupper(mb_substr($p, 0, 1)), array_slice(preg_split('/\s+/u', trim((string) $conta['nome'])), 0, 2)));
$membro_desde   = !empty($conta['membro_desde']) ? DateTime::createFromFormat('Y-m-d', $conta['membro_desde']) : false;
$meses = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
$texto_membro   = $membro_desde ? $meses[(int) $membro_desde->format('n') - 1] . ' de ' . $membro_desde->format('Y') : '';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Minha conta - Alexandria</title>
    <link rel="icon" type="image/png" href="../imagens/alex.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../estilo/alexandria.css?v=<?= filemtime(__DIR__ . '/../estilo/alexandria.css') ?>">
    <link rel="stylesheet" href="../estilo/paginas/web-conta.css?v=<?= filemtime(__DIR__ . '/../estilo/paginas/web-conta.css') ?>">
    <link rel="stylesheet" href="../estilo/responsivo.css?v=<?= filemtime(__DIR__ . '/../estilo/responsivo.css') ?>">
    <link rel="stylesheet" href="../estilo/site.css?v=<?= filemtime(__DIR__ . '/../estilo/site.css') ?>">
</head>
<body class="pagina-site">
    <?php include __DIR__ . '/../includes/navbar.html'; ?>

    <main class="pagina-conta">
        <div class="conta-grade">

            <!-- Resumo da conta -->
            <aside class="cartao-conta cartao-resumo">
                <div class="avatar-conta" aria-hidden="true"><?= $e($iniciais !== '' ? $iniciais : '?') ?></div>
                <h1><?= $e($conta['nome']) ?></h1>
                <p class="email-resumo"><?= $e($conta['email']) ?></p>
                <?php if ($texto_membro !== ''): ?>
                <p class="membro-desde">Membro desde <?= $e($texto_membro) ?></p>
                <?php endif; ?>

                <div class="plano-resumo">
                    <?php if ($isAdm): ?>
                        <span class="selo-plano selo-adm"><i class="fa-solid fa-user-shield"></i> Administrador</span>
                        <a href="../comuns/visualizar-curso.php" class="botao-conta botao-primario">Abrir a plataforma</a>
                    <?php elseif ($nome_plano !== ''): ?>
                        <span class="selo-plano"><i class="fa-solid fa-crown"></i> <?= $e($nome_plano) ?></span>
                        <a href="../comuns/visualizar-curso.php" class="botao-conta botao-primario">Acessar a plataforma</a>
                        <a href="../comuns/perfil.php#assinatura" class="botao-conta botao-secundario">Gerenciar assinatura</a>
                    <?php else: ?>
                        <span class="selo-plano selo-sem-plano">Sem plano</span>
                        <p class="texto-sem-plano">Com um plano você libera cursos, questões, simulados e a Alexandr.IA.</p>
                        <a href="plano.php" class="botao-conta botao-primario">Ver planos</a>
                    <?php endif; ?>
                </div>

                <a href="../auth/logout.php" class="botao-conta botao-sair"><i class="fa-solid fa-arrow-right-from-bracket"></i> Sair da conta</a>
            </aside>

            <div class="coluna-conta">

                <?php if (isset($_GET['salvo'])): ?>
                <p class="aviso-conta aviso-ok" role="status"><i class="fa-solid fa-circle-check"></i> Seus dados foram salvos.</p>
                <?php endif; ?>
                <?php if (isset($_GET['ofertas'])): ?>
                <p class="aviso-conta aviso-ok" role="status"><i class="fa-solid fa-circle-check"></i>
                    <?= $_GET['ofertas'] === 'ativadas' ? 'Você voltará a receber ofertas e novidades.' : 'Pronto, você não receberá mais ofertas.' ?></p>
                <?php endif; ?>
                <?php if ($erros): ?>
                <div class="aviso-conta aviso-erro" role="alert">
                    <?php foreach ($erros as $erro): ?><p><i class="fa-solid fa-circle-exclamation"></i> <?= $e($erro) ?></p><?php endforeach; ?>
                </div>
                <?php endif; ?>

                <?php if ($mostrar_confirmacao): ?>
                <!-- Passo final da exclusão (o código do e-mail já foi confirmado). -->
                <section class="cartao-conta cartao-perigo" id="confirmar-exclusao">
                    <h2><i class="fa-solid fa-triangle-exclamation"></i> Confirme a exclusão da conta</h2>
                    <p>O código foi confirmado. Ao excluir, você perde o acesso e seu progresso. Os dados são apagados em até 30 dias,
                    exceto os que a lei manda guardar (registros de acesso por 6 meses e dados fiscais de compras por 5 anos).
                    <?php if ($nome_plano !== ''): ?>A renovação do plano <?= $e($nome_plano) ?> é cancelada junto.<?php endif; ?></p>
                    <form method="post" action="conta.php">
                        <input type="hidden" name="acao" value="excluir-confirmar">
                        <label class="caixa-confirmar">
                            <input type="checkbox" name="confirmar_exclusao" value="1" required>
                            Entendo que a exclusão não pode ser desfeita.
                        </label>
                        <div class="acoes-conta">
                            <a href="conta.php?excluir=cancelar" class="botao-conta botao-secundario">Manter minha conta</a>
                            <button type="submit" class="botao-conta botao-perigo">Excluir definitivamente</button>
                        </div>
                    </form>
                </section>
                <?php endif; ?>

                <!-- Dados pessoais -->
                <section class="cartao-conta">
                    <h2>Dados pessoais</h2>
                    <form method="post" action="conta.php" class="form-conta" novalidate>
                        <input type="hidden" name="acao" value="salvar-dados">
                        <div class="campo-conta campo-inteiro">
                            <label for="nome">Nome completo</label>
                            <input type="text" id="nome" name="nome" maxlength="120" required autocomplete="name" value="<?= $e($valor_nome) ?>">
                        </div>
                        <div class="campo-conta campo-inteiro">
                            <label for="email">E-mail</label>
                            <input type="email" id="email" value="<?= $e($conta['email']) ?>" readonly aria-describedby="dicaEmail">
                            <small id="dicaEmail">Para trocar o e-mail, fale com a gente pela página de <a href="contato.php">Contato</a>.</small>
                        </div>
                        <div class="campo-conta">
                            <label for="telefone">Telefone</label>
                            <input type="tel" id="telefone" name="telefone" maxlength="20" autocomplete="tel" placeholder="(11) 91234-5678" value="<?= $e($valor_telefone) ?>">
                        </div>
                        <div class="campo-conta">
                            <label for="data_nascimento">Data de nascimento</label>
                            <input type="date" id="data_nascimento" name="data_nascimento" max="<?= date('Y-m-d') ?>" value="<?= $e($valor_data_nasc) ?>">
                        </div>
                        <div class="acoes-conta campo-inteiro">
                            <a href="../auth/verificacao-email.php" class="link-conta"><i class="fa-solid fa-key"></i> Trocar senha</a>
                            <button type="submit" class="botao-conta botao-primario">Salvar alterações</button>
                        </div>
                    </form>
                </section>

                <?php if (!$isAdm): ?>
                <!-- Privacidade (LGPD) -->
                <section class="cartao-conta" id="privacidade">
                    <h2>Privacidade</h2>
                    <div class="linha-privacidade">
                        <div>
                            <strong>Ofertas e novidades</strong>
                            <p><?= $recebe_ofertas
                                ? 'Você recebe planos promocionais e novidades por e-mail, SMS e WhatsApp.'
                                : 'Você não recebe ofertas. Mensagens sobre a conta (códigos e pagamentos) continuam chegando.' ?></p>
                        </div>
                        <form method="post" action="conta.php">
                            <input type="hidden" name="acao" value="<?= $recebe_ofertas ? 'recusar-ofertas' : 'aceitar-ofertas' ?>">
                            <button type="submit" class="botao-conta botao-secundario"><?= $recebe_ofertas ? 'Parar de receber' : 'Quero receber' ?></button>
                        </form>
                    </div>
                    <div class="linha-privacidade">
                        <div>
                            <strong>Seus dados</strong>
                            <p>Baixe uma cópia de tudo o que a Alexandria guarda sobre você.</p>
                        </div>
                        <a href="../comuns/exportar-dados.php" class="botao-conta botao-secundario"><i class="fa-solid fa-download"></i> Baixar meus dados</a>
                    </div>
                </section>

                <?php if (!$mostrar_confirmacao): ?>
                <!-- Exclusão -->
                <section class="cartao-conta cartao-perigo">
                    <h2>Excluir conta</h2>
                    <p>Para sua segurança, enviaremos um código para <strong><?= $e($conta['email']) ?></strong>.
                    A conta só é apagada depois que você confirmar o código e a exclusão.</p>
                    <form method="post" action="conta.php">
                        <input type="hidden" name="acao" value="excluir-iniciar">
                        <button type="submit" class="botao-conta botao-perigo"><i class="fa-solid fa-user-xmark"></i> Excluir minha conta</button>
                    </form>
                </section>
                <?php endif; ?>
                <?php else: ?>
                <p class="nota-adm">Contas de administrador não podem ser excluídas por aqui.</p>
                <?php endif; ?>

            </div>
        </div>
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
