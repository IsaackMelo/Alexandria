<?php

$controller = new IAController($pdo);

// Pega os dados enviados em JSON
$body = json_decode(file_get_contents('php://input'), true);

// gera feedback personalizado do simulado
if ($uri === '/ia/feedback' && $method === 'POST') {
    $controller->feedback($body);

// conversa com a Alexandr.IA
} elseif ($uri === '/ia/chat' && $method === 'POST') {
    $controller->chat($body);

// conteúdos para o índice de busca da IA (chamado pelo ia/indexar.py)
} elseif ($uri === '/ia/conteudos' && $method === 'GET') {
    $controller->conteudos();

// Método não permitido
} else {
    http_response_code(405);
    echo json_encode(["erro" => "Método não permitido"]);
}
