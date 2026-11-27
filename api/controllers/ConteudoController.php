<?php

class ConteudoController {

    private $conteudo;
    private $pdo;

    public function __construct($pdo) {
        $this->pdo      = $pdo;
        $this->conteudo = new Conteudo($pdo);
    }

    public function listar() {
        PlanoMiddleware::verificar($this->pdo, ['basico', 'avancado', 'premium']);

        echo json_encode($this->conteudo->listar());
    }

    public function buscar($id) {
        PlanoMiddleware::verificar($this->pdo, ['basico', 'avancado', 'premium']);

        $conteudo = $this->conteudo->buscarPorId($id);

        if (!$conteudo) {
            http_response_code(404);
            echo json_encode(["erro" => "Conteúdo não encontrado"]);
            return;
        }

        echo json_encode($conteudo);
    }

    public function pesquisar($titulo) {
        PlanoMiddleware::verificar($this->pdo, ['basico', 'avancado', 'premium']);

        $conteudos = $this->conteudo->pesquisar($titulo);

        if (empty($conteudos)) {
            http_response_code(404);
            echo json_encode(["erro" => "Nenhum conteúdo encontrado"]);
            return;
        }

        echo json_encode($conteudos);
    }

    // GET /conteudos/curso/{id}  (antiga rota /conteudos/materia/{id})
    public function buscarPorCurso($id_curso) {
        PlanoMiddleware::verificar($this->pdo, ['basico', 'avancado', 'premium']);

        $conteudos = $this->conteudo->buscarPorCurso($id_curso);

        if (empty($conteudos)) {
            http_response_code(404);
            echo json_encode(["erro" => "Nenhum conteúdo encontrado para esse curso"]);
            return;
        }

        echo json_encode($conteudos);
    }

    // body: titulo, tipo (texto|video), resumo, assunto, duracao, imagem, alt_imagem, video_url, ordem, id_curso,
    //       secoes [{titulo, texto}]
    public function criar($body) {
        AdminMiddleware::verificar($this->pdo);

        if (empty($body['titulo'])) {
            http_response_code(400);
            echo json_encode(["erro" => "O título é obrigatório"]);
            return;
        }
        if (isset($body['tipo']) && !in_array($body['tipo'], ['texto', 'video'], true)) {
            http_response_code(400);
            echo json_encode(["erro" => "Tipo inválido: use texto ou video"]);
            return;
        }

        $id = $this->conteudo->criar($body);

        http_response_code(201);
        echo json_encode([
            "mensagem"    => "Conteúdo criado com sucesso!",
            "id_conteudo" => $id
        ]);
    }

    public function atualizar($id, $body) {
        AdminMiddleware::verificar($this->pdo);

        if (!$this->conteudo->buscarPorId($id)) {
            http_response_code(404);
            echo json_encode(["erro" => "Conteúdo não encontrado"]);
            return;
        }

        $this->conteudo->atualizar($id, (array) $body);

        echo json_encode(["mensagem" => "Conteúdo atualizado com sucesso!"]);
    }

    public function deletar($id) {
        AdminMiddleware::verificar($this->pdo);

        if (!$this->conteudo->buscarPorId($id)) {
            http_response_code(404);
            echo json_encode(["erro" => "Conteúdo não encontrado"]);
            return;
        }

        $this->conteudo->deletar($id);

        echo json_encode(["mensagem" => "Conteúdo deletado com sucesso!"]);
    }
}
