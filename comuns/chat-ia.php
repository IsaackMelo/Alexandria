<?php
/**
 * Ponte entre a tela do Chat (comuns/chatai.php) e o serviço de IA (pasta ia/, Flask).
 * Só para quem tem acesso à Alexandr.IA (plano Premium ou ADM).
 */
if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/../includes/sessao.php';
}
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responder_chat(int $status, array $dados): void {
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder_chat(405, ['erro' => 'Método não permitido.']);
}
if (empty($_SESSION['conta']['id'])) {
    responder_chat(401, ['erro' => 'Entre na sua conta para usar a Alexandr.IA.']);
}

// Mesma regra de acesso das páginas (includes/dados.php), sem carregar o catálogo inteiro.
$tipo  = $_SESSION['conta']['tipo'] ?? '';
$plano = $_SESSION['conta']['plano'] ?? '';
if ($tipo !== 'ADM' && $plano !== 'premium') {
    responder_chat(403, ['erro' => 'A Alexandr.IA faz parte do plano Premium.']);
}

// O site envia multipart/form-data (mensagem, historico em JSON, modelo e o arquivo opcional).
// JSON puro também é aceito, para chamadas sem anexo.
if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0
    && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data') !== false) {
    responder_chat(413, ['erro' => 'O arquivo é grande demais para o servidor.']);
}
$entrada = $_POST ?: (json_decode(file_get_contents('php://input'), true) ?: []);
$historico_entrada = is_string($entrada['historico'] ?? null) ? json_decode($entrada['historico'], true) : ($entrada['historico'] ?? []);

$mensagem = trim((string) ($entrada['mensagem'] ?? ''));
if ($mensagem === '') {
    responder_chat(400, ['erro' => 'Escreva uma pergunta.']);
}

$historico = [];
foreach (array_slice((array) $historico_entrada, -10) as $item) {
    $historico[] = [
        'autor' => ($item['autor'] ?? '') === 'ia' ? 'ia' : 'usuario',
        'texto' => mb_substr((string) ($item['texto'] ?? ''), 0, 8000),
    ];
}

// Anexo: PDF (o texto é extraído pela IA) ou imagem (lida pelo modelo que aceita imagens).
$tipos_anexo = [
    'application/pdf' => ['tipo' => 'pdf',    'mb' => 10],
    'image/jpeg'      => ['tipo' => 'imagem', 'mb' => 3],
    'image/png'       => ['tipo' => 'imagem', 'mb' => 3],
    'image/webp'      => ['tipo' => 'imagem', 'mb' => 3],
    'image/gif'       => ['tipo' => 'imagem', 'mb' => 3],
];
$anexo   = null;
$arquivo = $_FILES['arquivo'] ?? null;
if ($arquivo && ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    if ($arquivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($arquivo['tmp_name'])) {
        responder_chat(422, ['erro' => 'Não foi possível receber o arquivo. Ele pode ser grande demais.']);
    }
    $mime  = (new finfo(FILEINFO_MIME_TYPE))->file($arquivo['tmp_name']);
    $regra = $tipos_anexo[$mime] ?? null;
    if (!$regra) {
        responder_chat(422, ['erro' => 'Envie uma imagem (JPG, PNG, WEBP ou GIF) ou um PDF.']);
    }
    if ($arquivo['size'] > $regra['mb'] * 1024 * 1024) {
        responder_chat(422, ['erro' => ($regra['tipo'] === 'pdf' ? 'O PDF' : 'A imagem') . ' pode ter no máximo ' . $regra['mb'] . ' MB.']);
    }
    $anexo = [
        'tipo'   => $regra['tipo'],
        'nome'   => mb_substr(basename((string) $arquivo['name']), 0, 120),
        'mime'   => $mime,
        'base64' => base64_encode((string) file_get_contents($arquivo['tmp_name'])),
    ];
}

$url = rtrim((string) (alexandria_config()['ia_url'] ?? 'http://localhost:5000'), '/') . '/chat';
$ch  = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => json_encode([
        'mensagem'  => mb_substr($mensagem, 0, 4000),
        'historico' => $historico,
        'modelo'    => mb_substr((string) ($entrada['modelo'] ?? ''), 0, 80), // a IA só aceita modelos da lista dela
        'anexo'     => $anexo,
    ], JSON_UNESCAPED_UNICODE),
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT        => 120,
]);
$corpo  = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$erro   = curl_error($ch);
curl_close($ch);

$dados = $erro === '' ? json_decode((string) $corpo, true) : null;
if ($status === 422 && !empty($dados['erro_do_arquivo'])) {
    responder_chat(422, ['erro' => $dados['erro']]); // problema no arquivo: mostra o motivo ao aluno
}
if ($status !== 200 || empty($dados['resposta'])) {
    error_log('Alexandria chat - IA indisponível: ' . ($erro ?: "HTTP $status " . ($dados['erro'] ?? '')));
    responder_chat(502, ['erro' => 'A Alexandr.IA está indisponível agora.']);
}

responder_chat(200, [
    'resposta'               => $dados['resposta'],
    'modelo'                 => $dados['modelo'] ?? '',
    'nome_modelo'            => $dados['nome_modelo'] ?? '',
    'texto_anexo'            => mb_substr((string) ($dados['texto_anexo'] ?? ''), 0, 6000),
    'conteudos_recomendados' => $dados['conteudos_recomendados'] ?? [],
]);
