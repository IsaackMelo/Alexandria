<?php

define('BASE_PATH', __DIR__);
chdir(__DIR__);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Caminho da rota sem a pasta da API: /Alexandria-main/api/auth/login -> /auth/login
$uri  = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
if ($base !== '' && str_starts_with($uri, $base)) {
    $uri = substr($uri, strlen($base));
}
$uri    = preg_replace('#^/index\.php#', '', $uri);
$method = $_SERVER['REQUEST_METHOD'];

require_once 'bootstrap.php';

if (str_starts_with($uri, '/auth/') && $method === 'POST') {
    require_once 'routes/auth.php';

} elseif (str_starts_with($uri, '/me') && in_array($method, ['GET', 'PUT', 'DELETE'])) {
    require_once 'routes/usuario.php';

} elseif (str_starts_with($uri, '/conteudos') && in_array($method, ['GET', 'POST', 'PUT', 'DELETE'])) {
    require_once 'routes/conteudo.php';

} elseif (str_starts_with($uri, '/simulados') && in_array($method, ['GET', 'POST'])) {
    require_once 'routes/simulado.php';

} elseif (str_starts_with($uri, '/questoes') && in_array($method, ['GET', 'POST', 'PUT', 'DELETE'])) {
    require_once 'routes/questao.php';

} elseif ($uri === '/contato' && $method === 'POST') {
    require_once 'routes/contato.php';

} elseif (str_starts_with($uri, '/ia/')) {
    require_once 'routes/ia.php';

} elseif (str_starts_with($uri, '/planos') && $method === 'GET') {
    require_once 'routes/plano.php';

} elseif (str_starts_with($uri, '/assinaturas') && in_array($method, ['GET', 'DELETE'])) {
    require_once 'routes/assinatura.php';

} elseif (str_starts_with($uri, '/pagamentos') && in_array($method, ['GET', 'POST'])) {
    require_once 'routes/pagamento.php';

} else {
    http_response_code(404);
    echo json_encode(["erro" => "Rota não encontrada"]);
}
