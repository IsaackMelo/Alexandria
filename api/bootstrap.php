<?php

// Mesma conexão e configuração do site (config/database.php).
require_once BASE_PATH . '/../includes/db.php';

try {
    $pdo = alexandria_pdo();
} catch (PDOException $e) {
    error_log('Alexandria API - banco indisponível: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(["erro" => "Falha na conexão com o banco de dados"]);
    exit;
}

require_once BASE_PATH . '/utils/JWT.php';

require_once BASE_PATH . '/middlewares/AuthMiddleware.php';
require_once BASE_PATH . '/middlewares/AdminMiddleware.php';
require_once BASE_PATH . '/middlewares/PlanoMiddleware.php';

require_once BASE_PATH . '/models/Usuario.php';
require_once BASE_PATH . '/models/Conteudo.php';
require_once BASE_PATH . '/models/Simulado.php';
require_once BASE_PATH . '/models/Resultado.php';
require_once BASE_PATH . '/models/Questao.php';
require_once BASE_PATH . '/models/Plano.php';
require_once BASE_PATH . '/models/Assinatura.php';
require_once BASE_PATH . '/models/Contato.php';

require_once BASE_PATH . '/controllers/AuthController.php';
require_once BASE_PATH . '/controllers/UsuarioController.php';
require_once BASE_PATH . '/controllers/ConteudoController.php';
require_once BASE_PATH . '/controllers/SimuladoController.php';
require_once BASE_PATH . '/controllers/QuestaoController.php';
require_once BASE_PATH . '/controllers/IAController.php';
require_once BASE_PATH . '/controllers/PlanoController.php';
require_once BASE_PATH . '/controllers/AssinaturaController.php';
require_once BASE_PATH . '/controllers/PagamentoController.php';
require_once BASE_PATH . '/controllers/ContatoController.php';
