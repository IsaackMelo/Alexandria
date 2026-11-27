<?php
require_once __DIR__ . '/dados.php';

function mp_config(): array {
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $arquivo = __DIR__ . '/../config/credenciais.php';
    $config  = is_file($arquivo) ? (array) require $arquivo : [];

    $config['public_key']   = getenv('MP_PUBLIC_KEY') ?: ($config['public_key'] ?? '');
    $config['access_token'] = getenv('MP_ACCESS_TOKEN') ?: ($config['access_token'] ?? '');
    $config['api_base']     = rtrim(getenv('MP_API_BASE') ?: ($config['api_base'] ?? 'https://api.mercadopago.com'), '/');
    $config['ca_bundle']    = $config['ca_bundle'] ?? '';

    return $config;
}

function mp_configurado(): bool {
    $config = mp_config();
    return $config['public_key'] !== '' && $config['access_token'] !== '';
}

/**
 * Chamada à API REST do Mercado Pago.
 * Devolve ['ok' => bool, 'status' => int, 'dados' => array, 'erro' => string].
 */
function mp_requisicao(string $metodo, string $caminho, ?array $corpo = null, ?string $idempotencia = null): array {
    $config = mp_config();

    if (!function_exists('curl_init')) {
        return ['ok' => false, 'status' => 0, 'dados' => [], 'erro' => 'A extensão cURL do PHP não está ativada. No XAMPP, habilite extension=curl no php.ini.'];
    }
    if (!mp_configurado()) {
        return ['ok' => false, 'status' => 0, 'dados' => [], 'erro' => 'Credenciais do Mercado Pago não configuradas em config/credenciais.php.'];
    }

    $cabecalhos = [
        'Authorization: Bearer ' . $config['access_token'],
        'Content-Type: application/json',
        'Accept: application/json',
    ];
    if ($idempotencia !== null) {
        $cabecalhos[] = 'X-Idempotency-Key: ' . $idempotencia;
    }

    $curl = curl_init($config['api_base'] . $caminho);
    curl_setopt_array($curl, [
        CURLOPT_CUSTOMREQUEST  => $metodo,
        CURLOPT_HTTPHEADER     => $cabecalhos,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    if ($config['ca_bundle'] !== '') {
        curl_setopt($curl, CURLOPT_CAINFO, $config['ca_bundle']);
    }
    if ($corpo !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($corpo, JSON_UNESCAPED_UNICODE));
    } elseif ($metodo === 'POST' || $metodo === 'PUT') {
        curl_setopt($curl, CURLOPT_POSTFIELDS, '');
    }

    $resposta = curl_exec($curl);
    $status   = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $erro_rede = curl_error($curl);
    curl_close($curl);

    if ($resposta === false) {
        $mensagem = 'Não foi possível falar com o Mercado Pago: ' . $erro_rede;
        if (stripos($erro_rede, 'SSL') !== false || stripos($erro_rede, 'certificate') !== false) {
            $mensagem .= ' Baixe o arquivo cacert.pem e informe o caminho em "ca_bundle" no config/credenciais.php.';
        }
        return ['ok' => false, 'status' => 0, 'dados' => [], 'erro' => $mensagem];
    }

    $dados = json_decode($resposta, true) ?: [];
    if ($status >= 200 && $status < 300) {
        return ['ok' => true, 'status' => $status, 'dados' => $dados, 'erro' => ''];
    }

    $detalhe = mp_texto_do_erro($dados);
    return ['ok' => false, 'status' => $status, 'dados' => $dados, 'erro' => "O Mercado Pago recusou a requisição ({$status}): {$detalhe}"];
}

/** Junta as mensagens de erro da Orders API ({"errors":[{code,message,details}]}). */
function mp_texto_do_erro(array $dados): string {
    $partes = [];
    foreach ((array) ($dados['errors'] ?? []) as $erro) {
        $texto = trim((string) ($erro['message'] ?? $erro['code'] ?? ''));
        $detalhes = array_filter(array_map(fn($d) => is_scalar($d) ? (string) $d : json_encode($d), (array) ($erro['details'] ?? [])));
        if ($detalhes) {
            $texto .= ' (' . implode('; ', $detalhes) . ')';
        }
        if ($texto !== '') {
            $partes[] = $texto;
        }
    }
    if (!$partes) {
        $partes[] = $dados['cause'][0]['description'] ?? ($dados['message'] ?? 'erro desconhecido');
    }
    return implode(' ', $partes);
}

function mp_idempotencia(): string {
    return bin2hex(random_bytes(16));
}

/** Valor no formato que a Orders API espera: texto com duas casas ("29.90"). */
function mp_valor(float $valor): string {
    return number_format($valor, 2, '.', '');
}

/**
 * Cria a order (Checkout Transparente via Orders API, modo automático).
 * Pagamento recusado volta com HTTP 402. Nesse caso devolvemos uma order com
 * status "failed" para a tela mostrar o motivo, e não um erro técnico.
 */
function mp_criar_order(array $order, string $idempotencia): array {
    $resposta = mp_requisicao('POST', '/v1/orders', $order, $idempotencia);
    if ($resposta['ok'] || $resposta['status'] !== 402) {
        return $resposta;
    }

    $dados    = $resposta['dados'];
    $recusada = is_array($dados['data'] ?? null) ? $dados['data'] : [];
    $recusada['status'] = 'failed';
    if (empty($recusada['status_detail'])) {
        $recusada['status_detail'] = mp_detalhe_da_recusa(mp_texto_do_erro($dados));
    }
    return ['ok' => true, 'status' => 402, 'dados' => $recusada, 'erro' => ''];
}

/** Procura no texto do erro um dos motivos de recusa conhecidos. */
function mp_detalhe_da_recusa(string $texto): string {
    $motivos = ['bad_filled_card_data', 'invalid_card_token', 'high_risk', 'rejected_by_issuer', 'required_call_for_authorize',
                'max_attempts_exceeded', 'card_disabled', 'insufficient_amount', 'amount_limit_exceeded', 'invalid_installments',
                'processing_error'];
    foreach ($motivos as $motivo) {
        if (stripos($texto, $motivo) !== false) {
            return $motivo;
        }
    }
    return 'rejected_by_issuer';
}

function mp_consultar_order(string $id): array {
    return mp_requisicao('GET', '/v1/orders/' . rawurlencode($id));
}

/** Reembolso total: corpo vazio. */
function mp_reembolsar_order(string $id, string $idempotencia): array {
    return mp_requisicao('POST', '/v1/orders/' . rawurlencode($id) . '/refund', null, $idempotencia);
}

/** Cancela uma order que ainda aguarda pagamento (PIX ou boleto em aberto). */
function mp_cancelar_order(string $id, string $idempotencia): array {
    return mp_requisicao('POST', '/v1/orders/' . rawurlencode($id) . '/cancel', null, $idempotencia);
}

/**
 * Traduz o status da order para os estados usados nas telas:
 * approved, pending, in_process, rejected, cancelled, refunded, charged_back.
 */
function mp_status_interno(string $status_order, string $detalhe): string {
    switch ($status_order) {
        case 'processed':
            return 'approved';
        case 'action_required':
            return $detalhe === 'waiting_capture' ? 'in_process' : 'pending';
        case 'processing':
        case 'created':
            return 'in_process';
        case 'canceled':
        case 'cancelled':
        case 'expired':
            return 'cancelled';
        case 'refunded':
            return 'refunded';
        case 'charged_back':
            return 'charged_back';
        default:
            return 'rejected';
    }
}

function mp_mensagem_status(string $status, string $detalhe): string {
    $mensagens = [
        'accredited'                  => 'Pagamento aprovado.',
        'partially_refunded'          => 'Pagamento aprovado, com devolução parcial.',
        'in_process'                  => 'Estamos processando o pagamento. Em até 2 dias úteis avisamos o resultado.',
        'pending_review_manual'       => 'O pagamento está em análise. Em até 2 dias úteis avisamos o resultado.',
        'waiting_payment'             => 'Aguardando o pagamento.',
        'waiting_transfer'            => 'Aguardando o pagamento.',
        'waiting_capture'             => 'Pagamento autorizado, aguardando confirmação.',
        'bad_filled_card_data'        => 'Confira os dados do cartão.',
        'invalid_card_token'          => 'Os dados do cartão expiraram. Digite-os de novo.',
        'high_risk'                   => 'O pagamento foi recusado. Use outra forma de pagamento.',
        'rejected_by_issuer'          => 'O banco do cartão não aprovou o pagamento.',
        'required_call_for_authorize' => 'Ligue para o banco do cartão para autorizar o pagamento.',
        'max_attempts_exceeded'       => 'Você atingiu o limite de tentativas. Use outro cartão.',
        'card_disabled'               => 'Ligue para o banco para ativar o cartão.',
        'insufficient_amount'         => 'O cartão não tem limite suficiente.',
        'amount_limit_exceeded'       => 'O valor passa do limite do cartão.',
        'invalid_installments'        => 'O cartão não aceita esse número de parcelas.',
        'processing_error'            => 'Não foi possível processar o pagamento. Tente de novo.',
        'expired'                     => 'O prazo para pagar terminou.',
    ];

    if (isset($mensagens[$detalhe])) {
        return $mensagens[$detalhe];
    }

    return [
        'approved'     => 'Pagamento aprovado.',
        'pending'      => 'Aguardando o pagamento.',
        'in_process'   => 'O pagamento está em análise.',
        'rejected'     => 'O pagamento não foi aprovado.',
        'cancelled'    => 'O pagamento foi cancelado ou expirou.',
        'refunded'     => 'O pagamento foi devolvido.',
        'charged_back' => 'O pagamento foi contestado no cartão.',
    ][$status] ?? 'Não foi possível confirmar o pagamento.';
}

function so_digitos(string $valor): string {
    return preg_replace('/\D/', '', $valor);
}

function cpf_valido(string $cpf): bool {
    $cpf = so_digitos($cpf);
    if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
        return false;
    }
    for ($t = 9; $t < 11; $t++) {
        $soma = 0;
        for ($i = 0; $i < $t; $i++) {
            $soma += (int) $cpf[$i] * (($t + 1) - $i);
        }
        $digito = ((10 * $soma) % 11) % 10;
        if ((int) $cpf[$t] !== $digito) {
            return false;
        }
    }
    return true;
}

/**
 * Atualiza o pedido guardado na sessão com a order devolvida pelo Mercado Pago
 * e libera o plano quando ela é processada (só uma vez).
 */
function atualizar_pedido_com_order(string $numero_pedido, array $order): ?array {
    if (!isset($_SESSION['pedidos'][$numero_pedido])) {
        return null;
    }
    $pedido = &$_SESSION['pedidos'][$numero_pedido];

    $pagamento = $order['transactions']['payments'][0] ?? [];
    $metodo    = $pagamento['payment_method'] ?? [];

    $pedido['mp_id']           = (string) ($order['id'] ?? $pedido['mp_id'] ?? '');
    $pedido['mp_pagamento_id'] = (string) ($pagamento['id'] ?? $pedido['mp_pagamento_id'] ?? '');
    $pedido['mp_status']       = (string) ($order['status'] ?? 'failed');
    $pedido['status_detail']   = (string) ($pagamento['status_detail'] ?? $order['status_detail'] ?? '');
    $pedido['status']          = mp_status_interno($pedido['mp_status'], (string) ($order['status_detail'] ?? $pedido['status_detail']));

    if (!empty($metodo['qr_code'])) {
        $pedido['pix'] = [
            'copia_e_cola' => $metodo['qr_code'],
            'qr_base64'    => $metodo['qr_code_base64'] ?? '',
            'ticket_url'   => $metodo['ticket_url'] ?? '',
            'expira_em'    => $pedido['pix']['expira_em'] ?? ($pedido['expira_em'] ?? ''),
        ];
    } elseif (!empty($metodo['ticket_url']) && ($pedido['metodo_slug'] ?? '') === 'boleto') {
        $pedido['boleto'] = [
            'url'      => $metodo['ticket_url'],
            'linha'    => $metodo['digitable_line'] ?? ($metodo['barcode_content'] ?? ''),
            'vence_em' => $pedido['boleto']['vence_em'] ?? ($pedido['expira_em'] ?? ''),
        ];
    }
    if (($pedido['metodo_slug'] ?? '') === 'cartao') {
        $pedido['parcelas'] = (int) ($metodo['installments'] ?? $pedido['parcelas'] ?? 1);
        $final = $metodo['last_four_digits'] ?? ($metodo['card']['last_four_digits'] ?? ($pedido['cartao_final'] ?? ''));
        if ($final !== '') {
            $pedido['cartao_final'] = (string) $final;
        }
    }

    if ($pedido['status'] === 'approved' && empty($pedido['plano_aplicado'])) {
        // Grava a compra em pagamento_plano (o plano da conta passa a vir do banco).
        if (!empty($_SESSION['conta']['id'])) {
            pagamento_registrar_aprovado((int) $_SESSION['conta']['id'], $pedido);
        }
        if ($pedido['tipo'] === 'agendado') {
            $_SESSION['conta']['plano_agendado']    = $pedido['slug_plano'];
            $_SESSION['conta']['plano_agendado_em'] = $pedido['inicio_acesso'];
        } else {
            $_SESSION['conta']['plano']       = $pedido['slug_plano'];
            $_SESSION['conta']['plano_desde'] = date('Y-m-d');
            unset($_SESSION['conta']['plano_agendado'], $_SESSION['conta']['plano_agendado_em']);
        }
        $pedido['plano_aplicado']     = true;
        $pedido['aprovado_em']        = date('d/m/Y \à\s H:i');
        $pedido['arrependimento_ate'] = (new DateTime('today'))->modify('+7 days')->format('Y-m-d');

        $_SESSION['conta']['compras'][]            = $pedido;
        $_SESSION['conta']['renovacao_automatica'] = true;
        $_SESSION['conta']['proxima_cobranca']     = $pedido['proxima_cobranca'];
    }

    $copia = $pedido;
    unset($pedido);
    return $copia;
}
