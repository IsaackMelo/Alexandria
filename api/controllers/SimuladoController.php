<?php

class SimuladoController {

    private $simulado;
    private $resultado;
    private $pdo;

    public function __construct($pdo) {
        $this->pdo       = $pdo;
        $this->simulado  = new Simulado($pdo);
        $this->resultado = new Resultado($pdo);
    }

    public function listar() {
        PlanoMiddleware::verificar($this->pdo, ['avancado', 'premium']);

        echo json_encode($this->simulado->listarTodos());
    }

    public function buscar($id) {
        PlanoMiddleware::verificar($this->pdo, ['avancado', 'premium']);

        $simulado = $this->simulado->buscarPorId($id);

        if (!$simulado) {
            http_response_code(404);
            echo json_encode(["erro" => "Simulado não encontrado"]);
            return;
        }

        $simulado['questoes'] = $this->simulado->buscarQuestoes($id);

        echo json_encode($simulado);
    }

    /**
     * POST /simulados/{id}/entregar
     * body: { "respostas": [ { "id_questao": 3, "alternativa": "B" }, { "id_questao": 4, "texto": "..." } ] }
     * (também aceita os nomes antigos id_quest e alt_escolhida)
     */
    public function entregar($id) {
        $usuario = PlanoMiddleware::verificar($this->pdo, ['avancado', 'premium']);

        $body = json_decode(file_get_contents('php://input'), true);

        if (empty($body['respostas']) || !is_array($body['respostas'])) {
            http_response_code(400);
            echo json_encode(["erro" => "Respostas não enviadas"]);
            return;
        }

        if (!$this->simulado->buscarPorId($id)) {
            http_response_code(404);
            echo json_encode(["erro" => "Simulado não encontrado"]);
            return;
        }

        $gabarito = $this->simulado->buscarQuestoesComGabarito($id);

        if (empty($gabarito)) {
            http_response_code(400);
            echo json_encode(["erro" => "Este simulado não possui questões"]);
            return;
        }

        if ($this->resultado->buscarPorUsuarioESimulado($usuario['id'], $id)) {
            http_response_code(400);
            echo json_encode(["erro" => "Você já entregou esse simulado"]);
            return;
        }

        $gabaritoIndexado = array_column($gabarito, null, 'id_questao');

        $corrigidas = [];
        foreach ($body['respostas'] as $resposta) {
            $id_questao = (int) ($resposta['id_questao'] ?? ($resposta['id_quest'] ?? 0));
            if (!isset($gabaritoIndexado[$id_questao])) {
                continue; // questão que não é deste simulado
            }
            $letra = strtoupper(trim((string) ($resposta['alternativa'] ?? ($resposta['alt_escolhida'] ?? ''))));
            $letra = preg_match('/^[A-Z]$/', $letra) ? $letra : null;
            $correta = $gabaritoIndexado[$id_questao]['letra_correta'];
            $corrigidas[$id_questao] = [
                'letra'   => $letra,
                'texto'   => isset($resposta['texto']) ? (string) $resposta['texto'] : null,
                'acertou' => $letra !== null && $correta !== null && $letra === $correta,
            ];
        }

        $acertos = count(array_filter($corrigidas, fn($r) => $r['acertou']));

        $this->pdo->beginTransaction();
        try {
            $id_resultado = $this->resultado->salvar($acertos, count($gabarito), $usuario['id'], $id);
            foreach ($corrigidas as $id_questao => $r) {
                $this->resultado->salvarResposta($id_resultado, $id_questao, $r['letra'], $r['texto'], $r['acertou']);
            }
            (new Usuario($this->pdo))->somarAtividade($usuario['id'], count($corrigidas), 1);
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            http_response_code(500);
            echo json_encode(["erro" => "Não foi possível salvar o resultado"]);
            return;
        }

        echo json_encode([
            "mensagem"     => "Simulado entregue com sucesso!",
            "id_resultado" => $id_resultado,
            "acertos"      => $acertos,
            "total"        => count($gabarito)
        ]);
    }
}
