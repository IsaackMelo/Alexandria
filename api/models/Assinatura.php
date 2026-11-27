<?php

// Assinatura = pagamento_plano aprovado. Mesma regra do site (includes/repositorio.php, conta_planos).
class Assinatura {

    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function buscarAtiva($id_conta) {
        $stmt = $this->pdo->prepare("
            SELECT pp.*, pp.id_pagamento AS id_assinatura
            FROM pagamento_plano pp
            WHERE pp.fk_conta_id_conta = ?
              AND pp.status_pagamento = 'aprovado'
              AND pp.data_inicio <= CURDATE()
              AND (pp.renovacao_automatica = 1 OR pp.data_fim IS NULL OR pp.data_fim >= CURDATE())
            ORDER BY pp.data_inicio DESC, pp.id_pagamento DESC
            LIMIT 1
        ");
        $stmt->execute([$id_conta]);
        return $stmt->fetch();
    }

    // Registra um pagamento aprovado de 30 dias
    public function criar($id_conta, $plano, $metodo, $numero_pedido = null) {
        $stmt = $this->pdo->prepare("
            INSERT INTO pagamento_plano
                (metodo_pagamento, valor, data_inicio, data_fim, status_pagamento, plano_pago, fk_conta_id_conta,
                 id_plano, slug, preco, nome_plano, descricao_plano, nivel, numero_pedido, renovacao_automatica)
            VALUES (?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'aprovado', ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
        ");
        $stmt->execute([
            $metodo, $plano['preco'], $plano['nome_plano'], $id_conta, $plano['id_plano'], $plano['slug'],
            $plano['preco'], $plano['nome_plano'], $plano['descricao_plano'], $plano['nivel'], $numero_pedido,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    // Cancela: o plano deixa de renovar e termina hoje
    public function cancelar($id_pagamento) {
        $stmt = $this->pdo->prepare("
            UPDATE pagamento_plano SET status_pagamento = 'cancelado', renovacao_automatica = 0, data_fim = CURDATE()
            WHERE id_pagamento = ?
        ");
        return $stmt->execute([$id_pagamento]);
    }

    public function buscarPorId($id_pagamento) {
        $stmt = $this->pdo->prepare("SELECT * FROM pagamento_plano WHERE id_pagamento = ?");
        $stmt->execute([$id_pagamento]);
        return $stmt->fetch();
    }

    public function deletarPorUsuario($id_conta) {
        $stmt = $this->pdo->prepare("DELETE FROM pagamento_plano WHERE fk_conta_id_conta = ?");
        return $stmt->execute([$id_conta]);
    }
}
