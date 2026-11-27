<?php

class PlanoMiddleware {

    // $planos_permitidos: slugs da tabela plano (basico, avancado, premium). Contas ADM passam sempre.
    public static function verificar($pdo, $planos_permitidos) {

        $usuario = AuthMiddleware::verificar($pdo);

        $conta = (new Usuario($pdo))->buscarPorId($usuario['id']);
        if (($conta['tipo_conta'] ?? '') === 'ADM') {
            return $usuario;
        }

        $assinaturaModel = new Assinatura($pdo);
        $assinatura = $assinaturaModel->buscarAtiva($usuario['id']);

        if (!$assinatura) {
            http_response_code(403);
            echo json_encode(["erro" => "Você precisa de uma assinatura para acessar esse conteúdo"]);
            exit;
        }

        if (!in_array($assinatura['slug'], $planos_permitidos)) {
            http_response_code(403);
            echo json_encode(["erro" => "Seu plano não permite acesso a esse conteúdo"]);
            exit;
        }

        return $usuario;
    }
}
