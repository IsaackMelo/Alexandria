<?php

// Tabela plano (catálogo). descricao_plano é uma lista JSON de benefícios.
class Plano {

    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    private function formatar($plano) {
        if ($plano) {
            $plano['preco'] = (float) $plano['preco'];
            $plano['itens'] = json_decode((string) $plano['descricao_plano'], true) ?: [];
        }
        return $plano;
    }

    public function listar() {
        $stmt = $this->pdo->query("SELECT * FROM plano ORDER BY nivel");
        return array_map([$this, 'formatar'], $stmt->fetchAll());
    }

    public function buscarPorId($id_plano) {
        $stmt = $this->pdo->prepare("SELECT * FROM plano WHERE id_plano = ?");
        $stmt->execute([$id_plano]);
        return $this->formatar($stmt->fetch());
    }

    public function buscarPorSlug($slug) {
        $stmt = $this->pdo->prepare("SELECT * FROM plano WHERE slug = ?");
        $stmt->execute([$slug]);
        return $this->formatar($stmt->fetch());
    }
}
