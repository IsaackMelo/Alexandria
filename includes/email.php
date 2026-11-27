<?php
/**
 * Envio de e-mails transacionais pela API da Brevo (POST /v3/smtp/email).
 * A chave fica só no servidor: config/credenciais.php ou a variável de ambiente BREVO_API_KEY.
 */

function email_config(): array {
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $arquivo = __DIR__ . '/../config/credenciais.php';
    $arquivo_config = is_file($arquivo) ? (array) require $arquivo : [];

    $config = [
        'api_key'         => getenv('BREVO_API_KEY') ?: ($arquivo_config['brevo_api_key'] ?? ''),
        'remetente_email' => getenv('BREVO_REMETENTE_EMAIL') ?: ($arquivo_config['brevo_remetente_email'] ?? ''),
        'remetente_nome'  => $arquivo_config['brevo_remetente_nome'] ?? 'Alexandria',
        'api_base'        => rtrim(getenv('BREVO_API_BASE') ?: ($arquivo_config['brevo_api_base'] ?? 'https://api.brevo.com'), '/'),
        'ca_bundle'       => $arquivo_config['ca_bundle'] ?? '',
    ];
    return $config;
}

/**
 * Envia um e-mail em HTML.
 * Devolve ['ok' => bool, 'id' => messageId, 'erro' => mensagem técnica para o log].
 */
function email_enviar(string $para_email, string $para_nome, string $assunto, string $html): array {
    $config = email_config();

    if (!function_exists('curl_init')) {
        return ['ok' => false, 'id' => '', 'erro' => 'A extensão cURL do PHP não está ativada.'];
    }
    if ($config['api_key'] === '' || $config['remetente_email'] === '') {
        return ['ok' => false, 'id' => '', 'erro' => $config['api_key'] === ''
            ? 'A chave da Brevo (brevo_api_key) está vazia em config/credenciais.php.'
            : 'Falta o remetente: preencha brevo_remetente_email em config/credenciais.php com um e-mail verificado na Brevo.'];
    }

    $destinatario = ['email' => $para_email];
    if ($para_nome !== '') {
        $destinatario['name'] = $para_nome;
    }

    $corpo = [
        'sender'      => ['name' => $config['remetente_nome'], 'email' => $config['remetente_email']],
        'to'          => [$destinatario],
        'subject'     => $assunto,
        'htmlContent' => $html,
        'tags'        => ['verificacao'],
    ];

    $curl = curl_init($config['api_base'] . '/v3/smtp/email');
    curl_setopt_array($curl, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($corpo, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER     => [
            'api-key: ' . $config['api_key'],
            'Content-Type: application/json',
            'Accept: application/json',
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    if ($config['ca_bundle'] !== '' && is_file($config['ca_bundle'])) {
        curl_setopt($curl, CURLOPT_CAINFO, $config['ca_bundle']);
    }

    $resposta = curl_exec($curl);
    $status   = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $erro_curl = curl_error($curl);
    curl_close($curl);

    if ($resposta === false) {
        $dica = stripos($erro_curl, 'SSL') !== false || stripos($erro_curl, 'certificate') !== false
            ? ' Baixe o cacert.pem (https://curl.se/docs/caextract.html) e informe o caminho em ca_bundle no config/credenciais.php.'
            : '';
        return ['ok' => false, 'id' => '', 'erro' => 'Sem conexão com a Brevo: ' . $erro_curl . $dica];
    }

    $dados = json_decode((string) $resposta, true) ?: [];
    if ($status >= 200 && $status < 300) {
        return ['ok' => true, 'id' => (string) ($dados['messageId'] ?? ''), 'erro' => ''];
    }

    $detalhe = trim(($dados['code'] ?? '') . ': ' . ($dados['message'] ?? 'erro desconhecido'), ': ');
    $dica = '';
    if (stripos($detalhe, 'IP') !== false) {
        $dica = ' Libere este IP no painel da Brevo (Segurança → IPs autorizados) ou desative o bloqueio de IPs.';
    } elseif (stripos($detalhe, 'sender') !== false) {
        $dica = ' O remetente em brevo_remetente_email precisa estar cadastrado e verificado na Brevo.';
    } elseif ($status === 401) {
        $dica = ' Confira a chave em brevo_api_key (ela começa com xkeysib-).';
    }
    return ['ok' => false, 'id' => '', 'erro' => "A Brevo recusou o envio ({$status}): {$detalhe}.{$dica}"];
}

/** O site está rodando no computador de desenvolvimento (XAMPP)? */
function ambiente_local(): bool {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $host = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]);
    return in_array($ip, ['127.0.0.1', '::1'], true) && in_array($host, ['localhost', '127.0.0.1', '[::1]'], true);
}

/* ---------- Código de verificação ---------- */

const CODIGO_DIGITOS        = 5;   // a tela tem 5 caixinhas
const CODIGO_VALIDADE_MIN   = 10;
const CODIGO_MAX_TENTATIVAS = 5;
const CODIGO_INTERVALO_SEG  = 60;  // espera mínima para reenviar
const CODIGO_MAX_ENVIOS     = 5;   // por e-mail, a cada hora

function codigo_hash(string $codigo): string {
    if (empty($_SESSION['segredo_codigo'])) {
        $_SESSION['segredo_codigo'] = bin2hex(random_bytes(16));
    }
    return hash_hmac('sha256', $codigo, $_SESSION['segredo_codigo']);
}

/**
 * Código guardado na sessão para este e-mail, ou null.
 * Com $motivo ('cadastro', 'recuperacao' ou 'exclusao'), só vale o código pedido para aquele fluxo:
 * um código de recuperação de senha não confirma a exclusão da conta, e vice-versa.
 */
function codigo_atual(string $email, ?string $motivo = null): ?array {
    $v = $_SESSION['verificacao'] ?? null;
    if (!$v || strcasecmp($v['email'], $email) !== 0) {
        return null;
    }
    if ($motivo !== null && ($v['motivo'] ?? '') !== $motivo) {
        return null;
    }
    return $v;
}

function codigo_valido(?array $v): bool {
    return $v !== null && $v['expira_em'] > time() && $v['tentativas'] < CODIGO_MAX_TENTATIVAS;
}

/** Segundos que faltam para poder reenviar (0 = já pode). */
function codigo_espera_reenvio(?array $v): int {
    if ($v === null) {
        return 0;
    }
    return max(0, ($v['enviado_em'] + CODIGO_INTERVALO_SEG) - time());
}

/**
 * Gera um código novo, guarda só o hash na sessão e manda por e-mail.
 * $motivo: 'cadastro' ou 'recuperacao'.
 * Devolve ['ok' => bool, 'mensagem' => texto para a tela].
 */
function codigo_enviar(string $email, string $nome, string $motivo): array {
    $agora  = time();
    $anterior = codigo_atual($email);

    if (codigo_espera_reenvio($anterior) > 0) {
        return ['ok' => false, 'mensagem' => 'Aguarde ' . codigo_espera_reenvio($anterior) . ' segundos para pedir outro código.'];
    }

    $envios = array_filter($anterior['envios'] ?? [], fn($t) => $t > $agora - 3600);
    if (count($envios) >= CODIGO_MAX_ENVIOS) {
        return ['ok' => false, 'mensagem' => 'Você pediu muitos códigos. Tente de novo daqui a uma hora.'];
    }

    $codigo = str_pad((string) random_int(0, 10 ** CODIGO_DIGITOS - 1), CODIGO_DIGITOS, '0', STR_PAD_LEFT);

    $titulo = ['recuperacao' => 'Recuperação de senha', 'exclusao' => 'Exclusão da conta'][$motivo] ?? 'Confirme seu e-mail';
    $assunto = [
        'recuperacao' => 'Seu código para redefinir a senha da Alexandria',
        'exclusao'    => 'Seu código para excluir a conta da Alexandria',
    ][$motivo] ?? 'Seu código de verificação da Alexandria';
    $resultado = email_enviar($email, $nome, $assunto, email_html_codigo($nome, $codigo, $titulo, $motivo));

    if (!$resultado['ok']) {
        error_log('[Alexandria][Brevo] ' . $resultado['erro']);
        $mensagem = 'Não conseguimos enviar o e-mail agora. Tente de novo em instantes.';
        if (ambiente_local()) {
            // Só no computador de desenvolvimento: mostra o motivo técnico para facilitar o ajuste.
            $mensagem .= ' [Detalhe técnico, visível só no localhost: ' . $resultado['erro'] . ']';
        }
        return ['ok' => false, 'mensagem' => $mensagem];
    }

    $envios[] = $agora;
    $_SESSION['verificacao'] = [
        'email'      => $email,
        'hash'       => codigo_hash($codigo),
        'expira_em'  => $agora + CODIGO_VALIDADE_MIN * 60,
        'enviado_em' => $agora,
        'tentativas' => 0,
        'envios'     => array_values($envios),
        'motivo'     => $motivo,
        'mensagem_id'=> $resultado['id'],
    ];
    return ['ok' => true, 'mensagem' => ''];
}

/**
 * Confere o código digitado.
 * Devolve ['ok' => bool, 'mensagem' => texto do erro].
 */
function codigo_conferir(string $email, string $digitado, ?string $motivo = null): array {
    $v = codigo_atual($email, $motivo);
    if ($v === null) {
        return ['ok' => false, 'mensagem' => 'Peça um código novo para continuar.'];
    }
    if ($v['expira_em'] <= time()) {
        return ['ok' => false, 'mensagem' => 'Este código venceu. Clique em "Reenviar código".'];
    }
    if ($v['tentativas'] >= CODIGO_MAX_TENTATIVAS) {
        return ['ok' => false, 'mensagem' => 'Você errou o código muitas vezes. Clique em "Reenviar código".'];
    }

    if (strlen($digitado) === CODIGO_DIGITOS && hash_equals($v['hash'], codigo_hash($digitado))) {
        unset($_SESSION['verificacao']);
        return ['ok' => true, 'mensagem' => ''];
    }

    $_SESSION['verificacao']['tentativas']++;
    $restantes = CODIGO_MAX_TENTATIVAS - $_SESSION['verificacao']['tentativas'];
    return ['ok' => false, 'mensagem' => $restantes > 0
        ? "Código incorreto. Você ainda tem {$restantes} " . ($restantes === 1 ? 'tentativa' : 'tentativas') . '.'
        : 'Você errou o código muitas vezes. Clique em "Reenviar código".'];
}

function email_html_codigo(string $nome, string $codigo, string $titulo, string $motivo): string {
    $e = fn($v) => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
    $saudacao = $nome !== '' ? 'Olá, ' . $e(explode(' ', trim($nome))[0]) . '!' : 'Olá!';
    $texto = [
        'recuperacao' => 'Recebemos um pedido para redefinir a senha da sua conta. Use o código abaixo para continuar:',
        'exclusao'    => 'Recebemos um pedido para <strong>excluir a sua conta</strong> da Alexandria. Use o código abaixo para confirmar. '
                       . 'Se não foi você, não informe o código a ninguém e troque sua senha.',
    ][$motivo] ?? 'Falta pouco para criar sua conta. Use o código abaixo para confirmar seu e-mail:';
    $minutos = CODIGO_VALIDADE_MIN;

    return <<<HTML
<!DOCTYPE html>
<html lang="pt-br">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>{$e($titulo)}</title></head>
<body style="margin:0;padding:0;background:#f5eee3;font-family:Arial,Helvetica,sans-serif;color:#2b2b2b;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5eee3;padding:32px 16px;">
    <tr><td align="center">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:12px;overflow:hidden;">
        <tr><td style="background:#8b1e2f;padding:20px 28px;color:#f1c75b;font-size:22px;font-weight:bold;">Alexandria</td></tr>
        <tr><td style="padding:28px;">
          <h1 style="margin:0 0 16px;font-size:20px;color:#6d1624;">{$e($titulo)}</h1>
          <p style="margin:0 0 12px;font-size:15px;line-height:1.5;">{$saudacao}</p>
          <p style="margin:0 0 20px;font-size:15px;line-height:1.5;">{$texto}</p>
          <p style="margin:0 0 20px;text-align:center;">
            <span style="display:inline-block;padding:14px 24px;background:#fdf6e3;border:2px solid #e6c36a;border-radius:10px;font-size:32px;font-weight:bold;letter-spacing:10px;color:#6d1624;">{$e($codigo)}</span>
          </p>
          <p style="margin:0 0 12px;font-size:14px;line-height:1.5;color:#555;">O código vale por {$minutos} minutos. Não compartilhe com ninguém: a equipe da Alexandria nunca pede esse código.</p>
          <p style="margin:0;font-size:14px;line-height:1.5;color:#555;">Se não foi você que pediu, ignore este e-mail.</p>
        </td></tr>
        <tr><td style="padding:16px 28px;background:#faf6ef;font-size:12px;color:#888;">Este é um e-mail automático. Não responda.</td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;
}
