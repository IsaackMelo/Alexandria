<?php

// Mesmas funções do checkout do site (Mercado Pago, planos e regra de troca).
// Carregado aqui, no escopo global, para que $planos_alexandria e $metodos_pagamento fiquem visíveis.
require_once __DIR__ . '/../../includes/mercadopago.php';

$controller = new PagamentoController($pdo);

$partes = explode('/', $uri);
$body   = json_decode(file_get_contents('php://input'), true);

if ($method === 'POST' && isset($partes[2]) && $partes[2] === 'processar' && !isset($partes[3])) {
    $controller->processar($body);

} elseif ($method === 'GET' && isset($partes[2]) && $partes[2] !== '' && !isset($partes[3])) {
    $controller->consultar($partes[2]);

} else {
    http_response_code(405);
    echo json_encode(["erro" => "Método não permitido"]);
}
