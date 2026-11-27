<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/../includes/sessao.php';
}
require_once __DIR__ . '/../includes/mercadopago.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responder(int $status, array $dados): void {
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(405, ['erro' => 'Método não permitido.']);
}

$conta = $_SESSION['conta'] ?? null;
if (!$conta) {
    responder(401, ['erro' => 'Sua sessão expirou. Entre de novo para continuar.']);
}

$entrada = json_decode(file_get_contents('php://input'), true);
if (!is_array($entrada)) {
    responder(400, ['erro' => 'Requisição inválida.']);
}

$token_sessao = (string) ($_SESSION['token_checkout'] ?? '');
if ($token_sessao === '' || !hash_equals($token_sessao, (string) ($entrada['token_checkout'] ?? ''))) {
    responder(403, ['erro' => 'A página expirou. Recarregue e tente de novo.']);
}

$slug_plano = (string) ($entrada['plano'] ?? '');
$metodo     = (string) ($entrada['metodo'] ?? '');
$nivel_atual = nivel_do_plano($conta['plano'] ?? null);

if (!isset($planos_alexandria[$slug_plano]) || !isset($metodos_pagamento[$metodo]) || $planos_alexandria[$slug_plano]['nivel'] <= $nivel_atual) {
    responder(422, ['erro' => 'Plano ou forma de pagamento inválidos.']);
}

if (($entrada['aceite_termos'] ?? false) !== true) {
    responder(422, ['erro' => 'Para finalizar, confirme que leu e aceita os Termos de Uso.']);
}

// O valor é sempre calculado aqui no servidor, nunca aceito do navegador.
$troca = calculo_troca_de_plano($conta['plano'] ?? null, $slug_plano, $conta['plano_desde'] ?? null);
$valor = round((float) $troca['valor'], 2);
if ($valor <= 0) {
    responder(422, ['erro' => 'Não há valor a pagar nesta troca de plano.']);
}

$numero_pedido = 'ALX-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
$plano         = $planos_alexandria[$slug_plano];
$email_pagador = $conta['email'];

// Checkout Transparente via Orders API: uma order com um pagamento, processada na hora.
$transacao = ['amount' => mp_valor($valor)];
$order = [
    'type'               => 'online',
    'processing_mode'    => 'automatic',
    'total_amount'       => mp_valor($valor),
    'external_reference' => $numero_pedido,
    'description'        => $plano['nome'] . ' - Alexandria',
    'payer'              => ['email' => $email_pagador],
];

$nome_pagador = trim((string) ($entrada['nome'] ?? ''));
$sobrenome    = trim((string) ($entrada['sobrenome'] ?? ''));
$cpf          = so_digitos((string) ($entrada['cpf'] ?? ''));
$expira_em    = '';

if ($metodo === 'cartao') {
    $token        = (string) ($entrada['token'] ?? '');
    $bandeira     = (string) ($entrada['payment_method_id'] ?? '');
    $tipo_cartao  = (string) ($entrada['payment_type'] ?? 'credit_card');
    if ($token === '' || $bandeira === '') {
        responder(422, ['erro' => 'Não recebemos os dados do cartão. Confira o formulário.']);
    }
    if (!in_array($tipo_cartao, ['credit_card', 'debit_card'], true)) {
        $tipo_cartao = 'credit_card';
    }
    $parcelas = $tipo_cartao === 'debit_card' ? 1 : min(12, max(1, (int) ($entrada['installments'] ?? 1)));

    $transacao['payment_method'] = [
        'id'           => $bandeira,
        'type'         => $tipo_cartao,
        'token'        => $token,
        'installments' => $parcelas,
    ];
    $documento = so_digitos((string) ($entrada['identification_number'] ?? ''));
    if ($documento !== '') {
        $order['payer']['identification'] = [
            'type'   => (string) ($entrada['identification_type'] ?? 'CPF'),
            'number' => $documento,
        ];
    }
} else {
    if ($nome_pagador === '' || $sobrenome === '') {
        responder(422, ['erro' => 'Informe nome e sobrenome de quem vai pagar.']);
    }
    if (!cpf_valido($cpf)) {
        responder(422, ['erro' => 'Informe um CPF válido.']);
    }
    $order['payer']['first_name']     = $nome_pagador;
    $order['payer']['last_name']      = $sobrenome;
    $order['payer']['identification'] = ['type' => 'CPF', 'number' => $cpf];

    if ($metodo === 'pix') {
        $transacao['payment_method']  = ['id' => 'pix', 'type' => 'bank_transfer'];
        $transacao['expiration_time'] = 'PT30M';
        $expira_em = (new DateTime('+30 minutes'))->format('c');
    } else {
        $endereco = (array) ($entrada['endereco'] ?? []);
        foreach (['cep', 'rua', 'numero', 'bairro', 'cidade', 'uf'] as $campo) {
            if (trim((string) ($endereco[$campo] ?? '')) === '') {
                responder(422, ['erro' => 'Preencha o endereço completo para emitir o boleto.']);
            }
        }
        $transacao['payment_method']  = ['id' => 'boleto', 'type' => 'ticket'];
        $transacao['expiration_time'] = 'P3D';
        $expira_em = (new DateTime('+3 days'))->setTime(23, 59, 59)->format('c');
        $order['payer']['address'] = [
            'zip_code'      => so_digitos((string) $endereco['cep']),
            'street_name'   => trim((string) $endereco['rua']),
            'street_number' => trim((string) $endereco['numero']),
            'neighborhood'  => trim((string) $endereco['bairro']),
            'city'          => trim((string) $endereco['cidade']),
            'state'         => strtoupper(substr(trim((string) $endereco['uf']), 0, 2)),
        ];
    }
}

$order['transactions'] = ['payments' => [$transacao]];

$_SESSION['pedidos'][$numero_pedido] = [
    'numero'             => $numero_pedido,
    'data_hora'          => date('d/m/Y \à\s H:i'),
    'cliente'            => $conta['nome'],
    'email'              => $conta['email'],
    'slug_plano'         => $slug_plano,
    'plano'              => $plano['nome'],
    'valor_pago'         => $valor,
    'valor_mensal'       => $plano['preco'],
    'metodo'             => $metodos_pagamento[$metodo]['nome'],
    'metodo_slug'        => $metodo,
    'tipo'               => $troca['tipo'],
    'inicio_acesso'      => $troca['imediato'] ? date('Y-m-d') : $troca['inicio_acesso'],
    'proxima_cobranca'   => proxima_cobranca($troca),
    'arrependimento_ate' => (new DateTime('today'))->modify('+7 days')->format('Y-m-d'),
    'aceite_termos'      => ['em' => date('c'), 'versao' => '2026-11-21'],
    'expira_em'          => $expira_em,
    'status'             => 'criando',
    'status_detail'      => '',
    'plano_aplicado'     => false,
];

// O número do pedido é a chave de idempotência: um clique duplo não cria duas cobranças.
$resposta = mp_criar_order($order, $numero_pedido);

if (!$resposta['ok']) {
    unset($_SESSION['pedidos'][$numero_pedido]);
    error_log('[Alexandria][Mercado Pago] ' . $resposta['erro']);
    responder(502, ['erro' => $resposta['erro']]);
}

$pedido = atualizar_pedido_com_order($numero_pedido, $resposta['dados']);
$recusado = in_array($pedido['status'], ['rejected', 'cancelled'], true);

responder(200, [
    'pedido'   => $numero_pedido,
    'order_id' => $pedido['mp_id'],
    'status'   => $pedido['status'],
    'mensagem' => mp_mensagem_status($pedido['status'], $pedido['status_detail']),
    'destino'  => $recusado ? null : 'checagem.php?pedido=' . rawurlencode($numero_pedido),
]);
