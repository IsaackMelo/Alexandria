<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/../includes/sessao.php';
}
require_once __DIR__ . '/../includes/mercadopago.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$numero_pedido = (string) ($_GET['pedido'] ?? '');
$pedido        = $_SESSION['pedidos'][$numero_pedido] ?? null;

if (empty($_SESSION['conta']) || $pedido === null) {
    http_response_code(404);
    echo json_encode(['erro' => 'Pedido não encontrado.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (in_array($pedido['status'], ['pending', 'in_process', 'authorized'], true) && !empty($pedido['mp_id'])) {
    $resposta = mp_consultar_order($pedido['mp_id']);
    if ($resposta['ok']) {
        $pedido = atualizar_pedido_com_order($numero_pedido, $resposta['dados']);
    }
}

echo json_encode([
    'status'   => $pedido['status'],
    'mensagem' => mp_mensagem_status($pedido['status'], $pedido['status_detail']),
], JSON_UNESCAPED_UNICODE);
