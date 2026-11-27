<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/../includes/sessao.php';
}
require_once __DIR__ . '/../includes/dados.php';

// A pessoa está no cadastro: libera a etapa de verificação de código.
$_SESSION['fluxo_auth'] = 'cadastro';

$redirecionar = destino_redirecionamento();
$qs_redirecionar = $redirecionar !== '' ? '?redirecionar=' . urlencode($redirecionar) : '';

$erro_cadastro = $_SESSION['erro_cadastro'] ?? '';
$antigo        = $_SESSION['cadastro_antigo'] ?? [];
unset($_SESSION['erro_cadastro'], $_SESSION['cadastro_antigo']);

$data_limite = (new DateTime('today'))->modify('-18 years')->format('Y-m-d');
$ec = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>

<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Meu Site</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
    >

    <link rel="stylesheet" href="../estilo/alexandria.css?v=<?= filemtime(__DIR__ . '/../estilo/alexandria.css') ?>">
    <link rel="stylesheet" href="../estilo/paginas/auth-cadastro.css?v=<?= filemtime(__DIR__ . '/../estilo/paginas/auth-cadastro.css') ?>">

<link rel="stylesheet" href="../estilo/responsivo.css?v=<?= filemtime(__DIR__ . '/../estilo/responsivo.css') ?>">
</head>

<body>

    <div class="layout">

        <div class="left rounded-start-4 p-3">

            <div class="fundo-site w-100 h-100">

                <section class="hero-section">

                    <button
                        type="button"
                        onclick="history.back()"
                        class="back-button" aria-label="Voltar"
                    >
                        <i class="bi bi-arrow-left"></i>
                    </button>

                    <div class="d-flex flex-column">

                        <div class="d-flex flex-row">

                            <div class="text-center">

                                <span class="hero-eyebrow">
                                    Prepare-se. Compreenda. Conquiste sua vaga.
                                </span>

                                <h1 class="hero-title">

                                    Domine a História.<br>

                                    <span>Conquiste</span> seu próximo objetivo.

                                </h1>

                                <p class="hero-subtitle">

                                    Na Alexandria, você encontra uma preparação completa
                                    em História do Brasil e Geral, organizada para
                                    vestibulares e concursos.

                                </p>

                            </div>

                        </div>

                    </div>

                </section>

            </div>

        </div>

        <div class="right rounded-end-4">

            <div class="login-card">

                <h1>Cadastre-se</h1>

                <div class="divider">

                    <div class="diamond"></div>

                </div>

                <p class="aviso-dados">
                    Usamos seus dados para criar a conta e falar com você sobre ela.
                    <a href="../web/politicas.php" target="_blank" rel="noopener">Veja como tratamos seus dados</a>.
                </p>

                <?php if ($erro_cadastro !== ''): ?>
                <div class="erro-cadastro" role="alert"><?= $ec($erro_cadastro) ?></div>
                <?php endif; ?>

                <form class="formulario" id="formCadastro" method="post" action="verificacao-mensagem.php<?= $qs_redirecionar ?>">

    <div>

        <label
            for="nome"
            class="form-label"
        >
            Nome
        </label>

        <div class="grupo-input">

            <div class="icone-input">
                <i class="bi bi-person"></i>
            </div>

            <input
                type="text"
                id="nome"
                name="nome"
                class="campo-input"
                placeholder="Digite seu nome completo"
                autocomplete="name"
                value="<?= $ec($antigo['nome'] ?? '') ?>"
                required
            >

        </div>

    </div>

    <div>

        <label
            for="email"
            class="form-label"
        >
            Email
        </label>

        <div class="grupo-input">

            <div class="icone-input">
                <i class="bi bi-envelope"></i>
            </div>

            <input
                type="email"
                id="email"
                name="email"
                class="campo-input"
                placeholder="seuemail@exemplo.com"
                autocomplete="email"
                value="<?= $ec($antigo['email'] ?? '') ?>"
                required
            >

        </div>

    </div>

    <div>

        <label
            for="dataNascimento"
            class="form-label"
        >
            Data de Nascimento
        </label>

        <div class="grupo-input">

            <div class="icone-input">
                <i class="bi bi-calendar3"></i>
            </div>

            <input
                type="date"
                id="dataNascimento"
                name="data_nascimento"
                class="campo-input"
                min="1900-01-01"
                max="<?= $data_limite ?>"
                value="<?= $ec($antigo['data_nascimento'] ?? '') ?>"
                aria-describedby="avisoIdade"
                required
            >

        </div>

        <p class="aviso-idade" id="avisoIdade" role="status" hidden>A Alexandria é só para maiores de 18 anos.</p>

    </div>

    <div>

        <label
            for="telefone"
            class="form-label"
        >
            Telefone
        </label>

        <div class="grupo-telefone">

            <div class="codigo-pais">
                <i class="bi bi-telephone"></i>
            </div>

            <div class="icone-input">
                +55
            </div>

            <input
                type="tel"
                id="telefone"
                name="telefone"
                class="campo-input"
                placeholder="11 992409200"
                maxlength="12"
                autocomplete="tel"
                value="<?= $ec($antigo['telefone'] ?? '') ?>"
                required
            >

        </div>

    </div>

    <div class="termos">
        <input type="checkbox" id="maioridade" name="declaracao_maioridade" value="1" required>
        <label for="maioridade">
            Declaro que tenho <strong>18 anos ou mais</strong>. A Alexandria não aceita cadastro de menores de idade.
        </label>
    </div>

    <div class="termos">
        <input type="checkbox" id="termos" name="aceite_termos" value="1" required>
        <label for="termos">
            Li e aceito os <a href="../web/termos.php" target="_blank" rel="noopener">Termos de Uso</a>
            e estou ciente da <a href="../web/politicas.php" target="_blank" rel="noopener">Política de Privacidade</a>.
        </label>
    </div>

    <!-- Opcional e desmarcado (LGPD): autoriza o envio de ofertas por e-mail, SMS e WhatsApp. -->
    <div class="termos">
        <input type="checkbox" id="promocoes" name="aceita_promocoes" value="1"<?= !empty($antigo['aceita_promocoes']) ? ' checked' : '' ?>>
        <label for="promocoes">
            Quero receber ofertas, planos promocionais e novidades da Alexandria por e-mail, SMS ou WhatsApp
            (opcional; você pode cancelar quando quiser).
        </label>
    </div>

    <div class="button">
        <button type="submit" class="btn-login">
            Confirmar Email &nbsp;
            <i class="bi bi-arrow-right"></i>
        </button>
    </div>

    <p class="ja-tem-conta">

        Já tem uma conta?

        <a href="login.php<?= $qs_redirecionar ?>">
            Faça login
        </a>

    </p>

</form>

            </div>

        </div>

    </div>

    <script src="../js/paginas/auth-cadastro.js?v=<?= filemtime(__DIR__ . '/../js/paginas/auth-cadastro.js') ?>"></script>

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>