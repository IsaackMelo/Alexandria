<?php
require_once __DIR__ . '/../includes/sessao.php';
/**
 * Descadastro de ofertas (link que vai em toda mensagem de oferta: link_descadastro() em includes/repositorio.php).
 *
 * GET  ?c=<id da conta>&t=<assinatura>  -> mostra a confirmação (abrir o link não descadastra: leitores de
 *                                         e-mail e antivírus costumam abrir links sozinhos)
 * POST c, t                             -> descadastra (aceita_promocoes_em = NULL)
 */
require_once __DIR__ . '/../includes/dados.php';

$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$id_conta = $_POST['c'] ?? $_GET['c'] ?? '';
$token    = $_POST['t'] ?? $_GET['t'] ?? '';
$conta    = conta_do_link_descadastro($id_conta, $token);

$situacao = 'invalido';
if ($conta) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        conta_definir_ofertas((int) $conta['id_conta'], false);
        $situacao = 'feito';
    } else {
        $situacao = $conta['aceita_promocoes_em'] === null ? 'ja-descadastrado' : 'confirmar';
    }
}

// Mostra o e-mail parcialmente (quem abre o link vê de qual conta se trata, sem expor o endereço inteiro).
$email_mascarado = '';
if ($conta) {
    [$usuario_email, $dominio_email] = array_pad(explode('@', $conta['email'], 2), 2, '');
    $email_mascarado = mb_substr($usuario_email, 0, 2) . str_repeat('•', max(1, mb_strlen($usuario_email) - 2)) . '@' . $dominio_email;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Alexandria — Parar de receber ofertas</title>
    <link rel="icon" type="image/png" href="../imagens/alex.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../estilo/alexandria.css?v=<?= filemtime(__DIR__ . '/../estilo/alexandria.css') ?>">
    <link rel="stylesheet" href="../estilo/paginas/web-descadastro.css?v=<?= filemtime(__DIR__ . '/../estilo/paginas/web-descadastro.css') ?>">
    <link rel="stylesheet" href="../estilo/responsivo.css?v=<?= filemtime(__DIR__ . '/../estilo/responsivo.css') ?>">
    <link rel="stylesheet" href="../estilo/site.css?v=<?= filemtime(__DIR__ . '/../estilo/site.css') ?>">
</head>
<body class="pagina-site">
    <?php include __DIR__ . '/../includes/navbar.html'; ?>

    <main class="pagina-descadastro">
        <section class="caixa-descadastro" aria-live="polite">
            <?php if ($situacao === 'confirmar'): ?>
                <i class="fa-regular fa-envelope icone-descadastro"></i>
                <h1>Parar de receber ofertas?</h1>
                <p>A conta <strong><?= $e($email_mascarado) ?></strong> deixará de receber ofertas, planos promocionais
                e novidades da Alexandria por e-mail, SMS e WhatsApp.</p>
                <p class="nota-descadastro">Sua conta, seus planos e as mensagens sobre a conta (como confirmações de
                pagamento e códigos de verificação) continuam iguais.</p>
                <form method="post" action="descadastro.php">
                    <input type="hidden" name="c" value="<?= (int) $conta['id_conta'] ?>">
                    <input type="hidden" name="t" value="<?= $e($token) ?>">
                    <button type="submit" class="btn-hero-primary">Parar de receber ofertas</button>
                </form>

            <?php elseif ($situacao === 'feito' || $situacao === 'ja-descadastrado'): ?>
                <i class="fa-solid fa-circle-check icone-descadastro icone-ok"></i>
                <h1><?= $situacao === 'feito' ? 'Pronto, você não receberá mais ofertas' : 'Você já não recebe ofertas' ?></h1>
                <p>A conta <strong><?= $e($email_mascarado) ?></strong> está fora da lista de ofertas da Alexandria.
                Mensagens enviadas antes desta mudança ainda podem chegar nas próximas horas.</p>
                <p class="nota-descadastro">Mudou de ideia? Você pode voltar a receber ofertas quando quiser pelo seu
                <a href="../comuns/perfil.php#privacidade">Perfil</a>, na área de Privacidade.</p>

            <?php else: ?>
                <i class="fa-solid fa-link-slash icone-descadastro"></i>
                <h1>Link de descadastro inválido</h1>
                <p>Este link está incompleto ou foi alterado. Use o link que veio na mensagem, entre no seu
                <a href="../comuns/perfil.php#privacidade">Perfil</a> para mudar a preferência ou escreva para
                <a href="mailto:<?= $e($empresa['email_privacidade']) ?>"><?= $e($empresa['email_privacidade']) ?></a>.</p>
            <?php endif; ?>
        </section>
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
