<?php

class QuestaoController {

    private $questao;
    private $pdo;

    public function __construct($pdo) {
        $this->pdo     = $pdo;
        $this->questao = new Questao($pdo);
    }

    public function listar() {
        AdminMiddleware::verificar($this->pdo);

        $questoes = $this->questao->listarTodos();

        echo json_encode($questoes);
    }

    public function criar($body) {
        AdminMiddleware::verificar($this->pdo);

        $tipo = $body['tipo'] ?? 'alternativa';
        $body['correta'] = $body['correta'] ?? ($body['alt_correta'] ?? null);
        if (empty($body['enunciado']) || ($tipo === 'alternativa' && (empty($body['alternativas']) || $body['correta'] === null))) {
            http_response_code(400);
            echo json_encode(["erro" => "Enunciado, alternativas e alternativa correta são obrigatórios"]);
            return;
        }

        $id = $this->questao->criar($body);

        http_response_code(201);
        echo json_encode([
            "mensagem"   => "Questão criada com sucesso!",
            "id_questao" => $id
        ]);
    }//testado

    public function atualizar($id, $body) {
        AdminMiddleware::verificar($this->pdo);

        $questao = $this->questao->buscarPorId($id);

        if (!$questao) {
            http_response_code(404);
            echo json_encode(["erro" => "Questão não encontrada"]);
            return;
        }

        if (isset($body['alt_correta']) && !isset($body['correta'])) {
            $body['correta'] = $body['alt_correta'];
        }
        $this->questao->atualizar($id, (array) $body);

        echo json_encode(["mensagem" => "Questão atualizada com sucesso!"]);
    }

    public function deletar($id) {
        AdminMiddleware::verificar($this->pdo);

        $questao = $this->questao->buscarPorId($id);

        if (!$questao) {
            http_response_code(404);
            echo json_encode(["erro" => "Questão não encontrada"]);
            return;
        }

        $this->questao->deletar($id);

        echo json_encode(["mensagem" => "Questão deletada com sucesso!"]);
    }
}