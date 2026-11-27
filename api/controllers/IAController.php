<?php

// Ponte entre a API e o serviço de IA (pasta ia/, Flask). Endereço em config/database.php (ia_url).
class IAController {

    private $resultado;
    private $simulado;
    private $pdo;

    public function __construct($pdo) {
        $this->pdo       = $pdo;
        $this->resultado = new Resultado($pdo);
        $this->simulado  = new Simulado($pdo);
    }

    private function iaUrl($caminho) {
        return rtrim((string) (alexandria_config()['ia_url'] ?? 'http://localhost:5000'), '/') . $caminho;
    }

    // POST /ia/feedback  body: { "id_resultado": 1 }
    public function feedback($body) {
        $usuario = PlanoMiddleware::verificar($this->pdo, ['premium']);

        if (empty($body['id_resultado'])) {
            http_response_code(400);
            echo json_encode(["erro" => "ID do resultado é obrigatório"]);
            return;
        }

        $resultado = $this->resultado->buscarPorId($body['id_resultado']);

        if (!$resultado) {
            http_response_code(404);
            echo json_encode(["erro" => "Resultado não encontrado"]);
            return;
        }

        if ((int) $resultado['fk_conta_id_conta'] !== (int) $usuario['id']) {
            http_response_code(403);
            echo json_encode(["erro" => "Acesso negado"]);
            return;
        }

        $respostas = $this->resultado->buscarRespostas($resultado['id_resultado']);

        if (empty($respostas)) {
            http_response_code(404);
            echo json_encode(["erro" => "Nenhuma resposta encontrada para esse resultado"]);
            return;
        }

        // Junta cada resposta com o enunciado, o assunto e o gabarito, para a IA explicar o erro.
        $gabarito = array_column($this->simulado->buscarQuestoesComGabarito($resultado['fk_prova_id_prova']), null, 'id_questao');
        $itens = [];
        foreach ($respostas as $resposta) {
            $q = $gabarito[$resposta['fk_questao_id_questao']] ?? [];
            $itens[] = [
                'id_questao'    => (int) $resposta['fk_questao_id_questao'],
                'enunciado'     => $q['enunciado_questao'] ?? '',
                'assunto'       => $q['assunto_questao'] ?? '',
                'letra_marcada' => $resposta['letra_marcada'],
                'letra_correta' => $q['letra_correta'] ?? null,
                'texto_correto' => $q['texto_correto'] ?? null,
                'acertou'       => (bool) $resposta['acertou'],
            ];
        }

        $dados = [
            "id_resultado" => (int) $resultado['id_resultado'],
            "id_prova"     => (int) $resultado['fk_prova_id_prova'],
            "acertos"      => (int) $resultado['acertos'],
            "total"        => (int) $resultado['total_questoes'],
            "respostas"    => $itens,
        ];

        $resposta = $this->chamarIa('/feedback', $dados);

        if (!$resposta || empty($resposta['feedback'])) {
            http_response_code(502);
            echo json_encode(["erro" => "Erro ao conectar com a IA"]);
            return;
        }

        $this->resultado->salvarFeedback($resultado['id_resultado'], $resposta['feedback']);

        echo json_encode([
            "mensagem" => "Feedback gerado com sucesso!",
            "feedback" => $resposta
        ]);
    }

    // POST /ia/chat  body: { "mensagem": "...", "historico": [ {"autor": "usuario|ia", "texto": "..."} ] }
    public function chat($body) {
        PlanoMiddleware::verificar($this->pdo, ['premium']);

        $mensagem = trim((string) ($body['mensagem'] ?? ''));
        if ($mensagem === '') {
            http_response_code(400);
            echo json_encode(["erro" => "Mensagem vazia"]);
            return;
        }

        $resposta = $this->chamarIa('/chat', [
            'mensagem'  => mb_substr($mensagem, 0, 4000),
            'historico' => array_slice((array) ($body['historico'] ?? []), -10),
        ]);

        if (!$resposta || empty($resposta['resposta'])) {
            http_response_code(502);
            echo json_encode(["erro" => "Erro ao conectar com a IA"]);
            return;
        }

        echo json_encode($resposta);
    }

    // GET /ia/conteudos — texto das aulas para o índice de busca da IA (só pela própria máquina).
    public function conteudos() {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        if (!in_array($ip, ['127.0.0.1', '::1'], true)) {
            http_response_code(403);
            echo json_encode(["erro" => "Acesso negado"]);
            return;
        }

        echo json_encode((new Conteudo($this->pdo))->listarParaIndice(), JSON_UNESCAPED_UNICODE);
    }

    private function chamarIa($caminho, $dados) {
        if (!function_exists('curl_init')) {
            return null;
        }

        $ch = curl_init($this->iaUrl($caminho));

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($dados, JSON_UNESCAPED_UNICODE));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);

        $resposta = curl_exec($ch);
        $erro     = curl_error($ch);
        $status   = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        if ($erro || $status >= 400) {
            error_log("Alexandria API - IA $caminho: " . ($erro ?: "HTTP $status"));
            return null;
        }

        return json_decode($resposta, true);
    }
}
