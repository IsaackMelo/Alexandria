<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/../includes/sessao.php';
}

if (empty($_SESSION['conta']['tipo'])) {
    header('Location: ../auth/login.php');
    exit;
}

require_once __DIR__ . '/../includes/dados.php';

// Dados atuais do banco (inclui a preferência de ofertas: aceita_promocoes_em), completados pela sessão.
$conta = array_merge($_SESSION['conta'], conta_por_id((int) ($_SESSION['conta']['id'] ?? 0)) ?? []);
unset($conta['senha'], $conta['tipo_original'], $conta['plano_temporario']);

$exportacao = [
    'documento'    => 'Cópia dos dados pessoais (LGPD, art. 18, II e V)',
    'gerado_em'    => date('c'),
    'controlador'  => [
        'razao_social'        => $empresa['razao_social'],
        'cnpj'                => $empresa['cnpj'],
        'encarregado'         => $empresa['encarregado'],
        'contato_privacidade' => $empresa['email_privacidade'],
    ],
    'conta'        => $conta,
    'cursos'       => cursos_iniciados_da_conta((int) ($conta['id'] ?? 0)),
    'devolucao'    => $_SESSION['devolucao'] ?? null,
    'observacao'   => 'O andamento das questões e as notificações lidas ficam guardados só no seu navegador '
                    . 'e não aparecem neste arquivo. Para corrigir algum dado, use "Fazer alteração" no Perfil.',
];

$nome_arquivo = 'meus-dados-alexandria-' . date('Y-m-d') . '.json';

header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $nome_arquivo . '"');
header('Cache-Control: no-store');

echo json_encode($exportacao, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
