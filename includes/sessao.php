<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly'  => true,
        'cookie_samesite'  => 'Lax',
        'cookie_secure'    => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'use_strict_mode'  => true,
        'use_only_cookies' => true,
    ]);
}

// A conta guardada na sessão é relida do banco a cada minuto: um plano que venceu, foi cancelado
// ou reembolsado (ou uma conta apagada) deixa de valer sem esperar a pessoa sair e entrar de novo.
if (!empty($_SESSION['conta']['id']) && time() - (int) ($_SESSION['conta_lida_em'] ?? 0) >= 60) {
    require_once __DIR__ . '/repositorio.php';
    $conta_banco = conta_por_id((int) $_SESSION['conta']['id']);
    if ($conta_banco === null) {
        unset($_SESSION['conta'], $_SESSION['conta_lida_em']);
    } else {
        // Mantém o modo "Ver como Estudante" do ADM.
        if (isset($_SESSION['conta']['tipo_original'])) {
            $conta_banco['tipo_original'] = $_SESSION['conta']['tipo_original'];
            $conta_banco['tipo']          = $_SESSION['conta']['tipo'];
        }
        $_SESSION['conta']         = $conta_banco;
        $_SESSION['conta_lida_em'] = time();
    }
    unset($conta_banco);
}
