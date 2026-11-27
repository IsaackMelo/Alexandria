<?php
/**
 * Endpoint único das gravações do administrador.
 *
 * POST multipart/form-data:
 *   acao   = "artigo.salvar", "curso.excluir", ... (ver $acoes)
 *   token  = token da página (includes/adm.php)
 *   dados  = JSON com os campos da tela
 *   + arquivos enviados (capa, logo, video, material, imagem, imagem_<n>...)
 * Resposta JSON: { ok: true, id, redirecionar? } ou { ok: false, erro }.
 */
if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/../includes/sessao.php';
}
require_once __DIR__ . '/../includes/dados.php';
require_once __DIR__ . '/../includes/adm.php';
require_once __DIR__ . '/../includes/adm-repositorio.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responder_adm(int $status, array $dados): void {
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder_adm(405, ['ok' => false, 'erro' => 'Método não permitido.']);
}
if (($_SESSION['conta']['tipo'] ?? '') !== 'ADM') {
    responder_adm(403, ['ok' => false, 'erro' => 'Acesso só para administradores. Entre de novo.']);
}
if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    responder_adm(413, ['ok' => false, 'erro' => 'Os arquivos enviados passam do limite do servidor (post_max_size no php.ini).']);
}
if (!adm_token_valido((string) ($_POST['token'] ?? ''))) {
    responder_adm(403, ['ok' => false, 'erro' => 'A página expirou. Recarregue e tente de novo.']);
}

$acoes = [
    'artigo.salvar'      => 'adm_salvar_artigo',
    'artigo.excluir'     => 'adm_excluir_artigo',
    'notificacao.salvar' => 'adm_salvar_notificacao',
    'notificacao.excluir'=> 'adm_excluir_notificacao',
    'acervo.salvar'      => 'adm_salvar_acervo',
    'acervo.excluir'     => 'adm_excluir_acervo',
    'prova.salvar'       => 'adm_salvar_prova',
    'prova.excluir'      => 'adm_excluir_prova',
    'questao.salvar'     => 'adm_salvar_questao',
    'questao.excluir'    => 'adm_excluir_questao',
    'curso.salvar'       => 'adm_salvar_curso',
    'curso.excluir'      => 'adm_excluir_curso',
    'aula.salvar'        => 'adm_salvar_aula',
    'exercicio.salvar'   => 'adm_salvar_exercicio',
    'material.salvar'    => 'adm_salvar_material',
    'material.excluir'   => 'adm_excluir_material',
];

$acao = (string) ($_POST['acao'] ?? '');
if (!isset($acoes[$acao])) {
    responder_adm(400, ['ok' => false, 'erro' => 'Ação desconhecida.']);
}
$dados = json_decode((string) ($_POST['dados'] ?? '{}'), true);
if (!is_array($dados)) {
    responder_adm(400, ['ok' => false, 'erro' => 'Dados inválidos.']);
}

try {
    $resultado = $acoes[$acao]($dados);
    responder_adm(200, ['ok' => true] + $resultado);
} catch (ErroAdm $e) {
    responder_adm(422, ['ok' => false, 'erro' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log("Alexandria adm/salvar.php ($acao): " . $e->getMessage());
    responder_adm(500, ['ok' => false, 'erro' => 'Não foi possível salvar agora. Tente de novo.']);
}
