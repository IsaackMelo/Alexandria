<?php
/**
 * Correção de questão dissertativa pela Alexandr.IA (tela de resultado: comuns/questao-certo.php).
 *
 * O navegador manda só a resposta do aluno e os parâmetros da página (curso/lista, prova ou questão do banco).
 * O enunciado e a resposta esperada vêm do banco, pela mesma regra de acesso da página.
 * A IA (ia/, rota /corrigir-dissertativa) devolve o veredito e a explicação.
 */
if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/../includes/sessao.php';
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responder_correcao(int $status, array $dados): void {
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder_correcao(405, ['erro' => 'Método não permitido.']);
}
if (empty($_SESSION['conta']['id'])) {
    responder_correcao(401, ['erro' => 'Entre na sua conta para ver a correção.']);
}
require_once __DIR__ . '/../includes/dados.php';

// Só para planos com acesso à Alexandr.IA (mesma regra do Chat).
if (!conta_pode_acessar('chatai')) {
    responder_correcao(403, ['erro' => 'A correção da Alexandr.IA faz parte do plano Premium.']);
}

$entrada  = json_decode(file_get_contents('php://input'), true) ?: [];
$resposta = trim((string) ($entrada['resposta'] ?? ''));
parse_str((string) ($entrada['contexto'] ?? ''), $parametros);

if (mb_strlen($resposta) < 3) {
    responder_correcao(422, ['erro' => 'Não encontramos a sua resposta para corrigir.']);
}
$resposta = mb_substr($resposta, 0, 6000);

$contexto = contexto_questoes($parametros);
if ($contexto['origem'] === 'prova' && !conta_pode_acessar('simulados')) {
    responder_correcao(403, ['erro' => 'Os simulados fazem parte dos planos Avançado e Premium.']);
}
$pergunta = $contexto['pergunta'];
if ($pergunta === null || ($pergunta['tipo'] ?? '') !== 'dissertativo' || trim((string) ($pergunta['resposta_esperada'] ?? '')) === '') {
    responder_correcao(404, ['erro' => 'Esta questão não tem correção automática.']);
}

// A mesma resposta para a mesma questão não é corrigida duas vezes (recarregar a página não gasta a IA).
$chave = (int) ($pergunta['id'] ?? 0) . ':' . sha1($resposta);
if (isset($_SESSION['correcoes_dissertativas'][$chave])) {
    responder_correcao(200, $_SESSION['correcoes_dissertativas'][$chave]);
}

// Limite simples por sessão: 30 correções por hora.
$agora   = time();
$pedidos = array_filter($_SESSION['correcoes_pedidas'] ?? [], fn($t) => $t > $agora - 3600);
if (count($pedidos) >= 30) {
    responder_correcao(429, ['erro' => 'Você pediu muitas correções seguidas. Tente de novo daqui a pouco.']);
}
$pedidos[] = $agora;
$_SESSION['correcoes_pedidas'] = array_values($pedidos);

$url = rtrim((string) (alexandria_config()['ia_url'] ?? 'http://localhost:5000'), '/') . '/corrigir-dissertativa';
$ch  = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => json_encode([
        'enunciado'         => (string) $pergunta['enunciado'],
        'resposta_esperada' => (string) $pergunta['resposta_esperada'],
        'resposta_aluno'    => $resposta,
    ], JSON_UNESCAPED_UNICODE),
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT        => 60,
]);
$corpo  = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$erro   = curl_error($ch);
curl_close($ch);

$dados = $erro === '' ? json_decode((string) $corpo, true) : null;
if ($status !== 200 || empty($dados['veredito'])) {
    error_log('Alexandria correção - IA indisponível: ' . ($erro ?: "HTTP $status " . ($dados['erro'] ?? '')));
    responder_correcao(502, ['erro' => 'A correção da Alexandr.IA está indisponível agora. Compare com a resposta esperada abaixo.']);
}

$resultado = ['veredito' => $dados['veredito'], 'explicacao' => (string) ($dados['explicacao'] ?? '')];
$_SESSION['correcoes_dissertativas'][$chave] = $resultado;
responder_correcao(200, $resultado);
