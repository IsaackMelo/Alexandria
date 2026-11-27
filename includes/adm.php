<?php
/**
 * Token das telas de administração (protege adm/salvar.php contra envios de outros sites).
 * Nas páginas: <?= adm_script_salvar() ?> antes do </body>.
 */

function adm_token(): string {
    if (empty($_SESSION['token_adm'])) {
        $_SESSION['token_adm'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['token_adm'];
}

function adm_token_valido(string $token): bool {
    return $token !== '' && !empty($_SESSION['token_adm']) && hash_equals($_SESSION['token_adm'], $token);
}

/** Carrega js/adm-salvar.js com o token da sessão. Use só em páginas vistas por ADM. */
function adm_script_salvar(): string {
    $arquivo = __DIR__ . '/../js/adm-salvar.js';
    // As mensagens de sucesso, erro e confirmação usam o modal padrão (js/modal.js).
    return script_modal() . "\n" . '<script src="../js/adm-salvar.js?v=' . filemtime($arquivo) . '" data-token="'
        . htmlspecialchars(adm_token(), ENT_QUOTES, 'UTF-8') . '"></script>';
}
