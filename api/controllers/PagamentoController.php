<?php

/**
 * Pagamento de plano pela API, processado no Mercado Pago (credenciais de config/credenciais.php).
 *
 * O plano só é gravado em pagamento_plano quando o Mercado Pago devolve a order como processada
 * (aprovada). Cartão costuma aprovar na hora; PIX e boleto ficam pendentes até o pagamento, e o
 * cliente consulta GET /pagamentos/{order_id} para saber o resultado (e liberar o plano).
 *
 * Usa as mesmas funções do checkout do site (includes/mercadopago.php), carregadas em routes/pagamento.php.
 */
class PagamentoController {

    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    private function responder(int $status, array $dados): void {
        http_response_code($status);
        echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    }

    /** POST /pagamentos/processar */
    public function processar($body) {
        global $planos_alexandria, $metodos_pagamento;

        $usuario = AuthMiddleware::verificar($this->pdo);
        $body    = is_array($body) ? $body : [];

        if (!mp_configurado()) {
            $this->responder(503, ["erro" => "Pagamento indisponível: faltam as credenciais do Mercado Pago em config/credenciais.php"]);
            return;
        }

        $conta = conta_por_id((int) $usuario['id']);
        if (!$conta || $conta['tipo'] === 'ADM') {
            $this->responder(422, ["erro" => "Contas de administrador já têm acesso a tudo"]);
            return;
        }

        // Plano pelo slug ("premium") ou pelo id_plano.
        $slug = (string) ($body['plano'] ?? '');
        if ($slug === '' && !empty($body['id_plano'])) {
            foreach ($planos_alexandria as $chave => $p) {
                if ((int) $p['id'] === (int) $body['id_plano']) {
                    $slug = $chave;
                }
            }
        }
        $metodo = (string) ($body['metodo'] ?? '');

        if ($slug === '' || $metodo === '') {
            $this->responder(400, ["erro" => "Plano e método de pagamento são obrigatórios"]);
            return;
        }
        if (!isset($planos_alexandria[$slug])) {
            $this->responder(404, ["erro" => "Plano não encontrado"]);
            return;
        }
        if (!isset($metodos_pagamento[$metodo])) {
            $this->responder(400, ["erro" => "Método de pagamento inválido (use cartao, pix ou boleto)"]);
            return;
        }
        if ($planos_alexandria[$slug]['nivel'] <= nivel_do_plano($conta['plano'] ?? null)) {
            $this->responder(422, ["erro" => "Você já tem este plano ou um plano superior"]);
            return;
        }
        if (($body['aceite_termos'] ?? false) !== true) {
            $this->responder(422, ["erro" => "Para pagar, envie aceite_termos: true (Termos de Uso)"]);
            return;
        }

        // O valor é sempre calculado no servidor (mesma regra de troca de plano do site).
        $troca = calculo_troca_de_plano($conta['plano'] ?? null, $slug, $conta['plano_desde'] ?? null);
        $valor = round((float) $troca['valor'], 2);
        if ($valor <= 0) {
            $this->responder(422, ["erro" => "Não há valor a pagar nesta troca de plano"]);
            return;
        }

        // O número do pedido identifica a conta e o plano; volta do Mercado Pago como external_reference.
        $numero = 'ALX-API-' . (int) $conta['id'] . '-' . $slug . '-' . strtoupper(bin2hex(random_bytes(3)));
        $plano  = $planos_alexandria[$slug];

        $transacao = ['amount' => mp_valor($valor)];
        $order = [
            'type'               => 'online',
            'processing_mode'    => 'automatic',
            'total_amount'       => mp_valor($valor),
            'external_reference' => $numero,
            'description'        => $plano['nome'] . ' - Alexandria',
            'payer'              => ['email' => $conta['email']],
        ];

        if ($metodo === 'cartao') {
            // O token do cartão é gerado no cliente com a public_key (SDK do Mercado Pago ou POST /v1/card_tokens).
            $token       = (string) ($body['token'] ?? '');
            $bandeira    = (string) ($body['payment_method_id'] ?? '');
            $tipo_cartao = in_array($body['payment_type'] ?? '', ['credit_card', 'debit_card'], true) ? $body['payment_type'] : 'credit_card';
            if ($token === '' || $bandeira === '') {
                $this->responder(422, ["erro" => "Para cartão, envie token e payment_method_id (ex.: master)"]);
                return;
            }
            $transacao['payment_method'] = [
                'id'           => $bandeira,
                'type'         => $tipo_cartao,
                'token'        => $token,
                'installments' => $tipo_cartao === 'debit_card' ? 1 : min(12, max(1, (int) ($body['installments'] ?? 1))),
            ];
            $documento = so_digitos((string) ($body['identification_number'] ?? $body['cpf'] ?? ''));
            if ($documento !== '') {
                $order['payer']['identification'] = ['type' => (string) ($body['identification_type'] ?? 'CPF'), 'number' => $documento];
            }
        } else {
            $nome      = trim((string) ($body['nome'] ?? ''));
            $sobrenome = trim((string) ($body['sobrenome'] ?? ''));
            $cpf       = so_digitos((string) ($body['cpf'] ?? ''));
            if ($nome === '' || $sobrenome === '') {
                $this->responder(422, ["erro" => "Informe nome e sobrenome de quem vai pagar"]);
                return;
            }
            if (!cpf_valido($cpf)) {
                $this->responder(422, ["erro" => "Informe um CPF válido"]);
                return;
            }
            $order['payer']['first_name']     = $nome;
            $order['payer']['last_name']      = $sobrenome;
            $order['payer']['identification'] = ['type' => 'CPF', 'number' => $cpf];

            if ($metodo === 'pix') {
                $transacao['payment_method']  = ['id' => 'pix', 'type' => 'bank_transfer'];
                $transacao['expiration_time'] = 'PT30M';
            } else {
                $endereco = (array) ($body['endereco'] ?? []);
                foreach (['cep', 'rua', 'numero', 'bairro', 'cidade', 'uf'] as $campo) {
                    if (trim((string) ($endereco[$campo] ?? '')) === '') {
                        $this->responder(422, ["erro" => "Para boleto, envie endereco com cep, rua, numero, bairro, cidade e uf"]);
                        return;
                    }
                }
                $transacao['payment_method']  = ['id' => 'boleto', 'type' => 'ticket'];
                $transacao['expiration_time'] = 'P3D';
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

        // O número do pedido é a chave de idempotência: repetir a chamada não cria duas cobranças.
        $resposta = mp_criar_order($order, $numero);
        if (!$resposta['ok']) {
            error_log('[Alexandria][API][Mercado Pago] ' . $resposta['erro']);
            $this->responder(502, ["erro" => "O Mercado Pago não processou o pagamento: " . $resposta['erro']]);
            return;
        }

        $this->responderOrder($conta, $resposta['dados'], $numero, $slug, $metodo, $troca);
    }

    /** GET /pagamentos/{order_id}: consulta a order no Mercado Pago e libera o plano se ela foi aprovada. */
    public function consultar($id_order) {
        $usuario = AuthMiddleware::verificar($this->pdo);

        if (!mp_configurado()) {
            $this->responder(503, ["erro" => "Pagamento indisponível: faltam as credenciais do Mercado Pago"]);
            return;
        }

        $resposta = mp_consultar_order((string) $id_order);
        $order    = $resposta['dados'] ?? [];
        // Só vale pedido criado por esta API para esta conta (a referência vem do próprio Mercado Pago).
        $referencia = (string) ($order['external_reference'] ?? '');
        if (!$resposta['ok'] || !preg_match('/^ALX-API-(\d+)-([a-z0-9_-]+)-[A-F0-9]{6}$/', $referencia, $m)
            || (int) $m[1] !== (int) $usuario['id']) {
            $this->responder(404, ["erro" => "Pagamento não encontrado"]);
            return;
        }

        $conta = conta_por_id((int) $usuario['id']);
        $tipo_pagamento = (string) ($order['transactions']['payments'][0]['payment_method']['type'] ?? '');
        $metodo = $tipo_pagamento === 'bank_transfer' ? 'pix' : ($tipo_pagamento === 'ticket' ? 'boleto' : 'cartao');
        $troca  = calculo_troca_de_plano($conta['plano'] ?? null, $m[2], $conta['plano_desde'] ?? null);

        $this->responderOrder($conta, $order, $referencia, $m[2], $metodo, $troca);
    }

    /** Lê o status da order, grava o plano se aprovado (uma vez só) e devolve o resumo. */
    private function responderOrder(array $conta, array $order, string $numero, string $slug, string $metodo, array $troca): void {
        global $planos_alexandria;

        $pagamento = $order['transactions']['payments'][0] ?? [];
        $forma     = $pagamento['payment_method'] ?? [];
        $detalhe   = (string) ($pagamento['status_detail'] ?? $order['status_detail'] ?? '');
        $status    = mp_status_interno((string) ($order['status'] ?? 'failed'), (string) ($order['status_detail'] ?? $detalhe));

        $plano_liberado = false;
        if ($status === 'approved') {
            pagamento_registrar_aprovado((int) $conta['id'], [
                'numero'        => $numero,
                'slug_plano'    => $slug,
                'metodo_slug'   => $metodo,
                'valor_pago'    => (float) ($order['total_amount'] ?? $planos_alexandria[$slug]['preco']),
                'tipo'          => $troca['tipo'],
                'inicio_acesso' => $troca['imediato'] ? date('Y-m-d') : $troca['inicio_acesso'],
                'mp_id'         => (string) ($order['id'] ?? ''),
            ]);
            $plano_liberado = true;
        }

        $saida = [
            "pedido"         => $numero,
            "order_id"       => (string) ($order['id'] ?? ''),
            "status"         => $status,
            "mensagem"       => mp_mensagem_status($status, $detalhe),
            "plano"          => $planos_alexandria[$slug]['nome'] ?? $slug,
            "valor"          => (float) ($order['total_amount'] ?? 0),
            "metodo"         => $metodo,
            "plano_liberado" => $plano_liberado,
        ];
        if (!empty($forma['qr_code'])) {
            $saida['pix'] = ['copia_e_cola' => $forma['qr_code'], 'qr_base64' => $forma['qr_code_base64'] ?? '', 'ticket_url' => $forma['ticket_url'] ?? ''];
        } elseif ($metodo === 'boleto' && !empty($forma['ticket_url'])) {
            $saida['boleto'] = ['url' => $forma['ticket_url'], 'linha' => $forma['digitable_line'] ?? ($forma['barcode_content'] ?? '')];
        }
        if (in_array($status, ['pending', 'in_process'], true)) {
            $saida['consultar'] = 'GET /pagamentos/' . $saida['order_id'];
        }

        $this->responder($status === 'rejected' || $status === 'cancelled' ? 402 : 200, $saida);
    }
}
