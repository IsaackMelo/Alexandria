<?php

// Tabelas resultado_prova e resposta.
class Resultado {

    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Salvar resultado após entregar o simulado
    public function salvar($acertos, $total, $id_conta, $id_prova) {
        $stmt = $this->pdo->prepare("
            INSERT INTO resultado_prova (fk_conta_id_conta, fk_prova_id_prova, acertos, total_questoes)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$id_conta, $id_prova, $acertos, $total]);
        return (int) $this->pdo->lastInsertId();
    }

    // Buscar um resultado específico pelo ID
    public function buscarPorId($id_resultado) {
        $stmt = $this->pdo->prepare("SELECT * FROM resultado_prova WHERE id_resultado = ?");
        $stmt->execute([$id_resultado]);
        return $stmt->fetch();
    }

    // Buscar todos os resultados de uma conta
    public function buscarPorUsuario($id_conta) {
        $stmt = $this->pdo->prepare("
            SELECT r.*, p.titulo_prova FROM resultado_prova r JOIN prova p ON p.id_prova = r.fk_prova_id_prova
            WHERE r.fk_conta_id_conta = ? ORDER BY r.realizado_em DESC
        ");
        $stmt->execute([$id_conta]);
        return $stmt->fetchAll();
    }

    // Buscar resultado por conta e prova
    public function buscarPorUsuarioESimulado($id_conta, $id_prova) {
        $stmt = $this->pdo->prepare("SELECT * FROM resultado_prova WHERE fk_conta_id_conta = ? AND fk_prova_id_prova = ?");
        $stmt->execute([$id_conta, $id_prova]);
        return $stmt->fetch();
    }

    // Salvar resposta individual
    public function salvarResposta($id_resultado, $id_questao, $letra, $texto, $acertou) {
        $stmt = $this->pdo->prepare("
            INSERT INTO resposta (fk_resultado_id_resultado, fk_questao_id_questao, letra_marcada, resposta_texto, acertou)
            VALUES (?, ?, ?, ?, ?)
        ");
        return $stmt->execute([$id_resultado, $id_questao, $letra, $texto, $acertou ? 1 : 0]);
    }

    // Buscar respostas de um resultado
    public function buscarRespostas($id_resultado) {
        $stmt = $this->pdo->prepare("SELECT * FROM resposta WHERE fk_resultado_id_resultado = ? ORDER BY id_resposta");
        $stmt->execute([$id_resultado]);
        return $stmt->fetchAll();
    }

    public function salvarFeedback($id_resultado, $texto) {
        $stmt = $this->pdo->prepare("UPDATE resultado_prova SET feedback_ia = ? WHERE id_resultado = ?");
        return $stmt->execute([$texto, $id_resultado]);
    }
}
