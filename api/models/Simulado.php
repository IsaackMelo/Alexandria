<?php

// Simulado = prova do acervo (tabelas prova, prova_questao, questao, alternativa).
class Simulado {

    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Listar todos os simulados
    public function listarTodos() {
        $stmt = $this->pdo->query("
            SELECT p.*, a.sigla_acervo, a.slug_acervo,
                   (SELECT COUNT(*) FROM prova_questao pq WHERE pq.fk_prova_id_prova = p.id_prova) AS total_questoes
            FROM prova p JOIN acervo a ON a.id_acervo = p.fk_acervo_id_acervo
            ORDER BY a.id_acervo, p.ano_prova DESC, p.id_prova
        ");
        return $stmt->fetchAll();
    }

    // Buscar um simulado pelo ID
    public function buscarPorId($id) {
        $stmt = $this->pdo->prepare("
            SELECT p.*, a.sigla_acervo, a.slug_acervo
            FROM prova p JOIN acervo a ON a.id_acervo = p.fk_acervo_id_acervo
            WHERE p.id_prova = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    // Questões do simulado SEM o gabarito (para exibir ao aluno)
    public function buscarQuestoes($id_prova) {
        $stmt = $this->pdo->prepare("
            SELECT q.id_questao, q.tipo_questao, q.enunciado_questao, q.fonte_questao, q.dificuldade_questao,
                   q.imagem_questao, pq.ordem
            FROM prova_questao pq JOIN questao q ON q.id_questao = pq.fk_questao_id_questao
            WHERE pq.fk_prova_id_prova = ?
            ORDER BY pq.ordem
        ");
        $stmt->execute([$id_prova]);
        $questoes = $stmt->fetchAll();

        $alt = $this->pdo->prepare("
            SELECT letra, texto_alternativa FROM alternativa WHERE fk_questao_id_questao = ? ORDER BY letra
        ");
        foreach ($questoes as &$questao) {
            $alt->execute([$questao['id_questao']]);
            $questao['alternativas'] = $alt->fetchAll();
        }
        return $questoes;
    }

    // Questões COM gabarito (para corrigir o simulado e para o feedback da IA)
    public function buscarQuestoesComGabarito($id_prova) {
        $stmt = $this->pdo->prepare("
            SELECT q.id_questao, q.tipo_questao, q.enunciado_questao, q.assunto_questao, q.explicacao,
                   a.letra AS letra_correta, a.texto_alternativa AS texto_correto
            FROM prova_questao pq
            JOIN questao q ON q.id_questao = pq.fk_questao_id_questao
            LEFT JOIN alternativa a ON a.fk_questao_id_questao = q.id_questao AND a.correta = 1
            WHERE pq.fk_prova_id_prova = ?
            ORDER BY pq.ordem
        ");
        $stmt->execute([$id_prova]);
        return $stmt->fetchAll();
    }
}
