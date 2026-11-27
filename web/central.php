<?php
require_once __DIR__ . '/../includes/dados.php';

$t = fn($valor) => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');

$titulo_documento      = 'Central de Ajuda';
$css_documento         = 'web-central.css';
$atualizacao_documento = '11 de novembro de 2026';

$perguntas = fn(array $itens) => implode('', array_map(
    fn($item) => '<h4 class="pergunta-ajuda">' . $item[0] . '</h4><p>' . $item[1] . '</p>',
    $itens
));

$introducao_documento = '<p>Respostas rápidas para as dúvidas mais comuns. Não achou o que procurava? '
    . '<a href="contato.php">Fale com a gente</a>: respondemos em até 5 dias úteis.</p>';

$secoes_documento = [
    [
        'icone'  => 'bi-person',
        'titulo' => 'Conta e acesso',
        'html'   => $perguntas([
            ['Como crio minha conta?', 'Na página de cadastro, informe nome, e-mail, data de nascimento e telefone, declare que tem 18 anos ou mais, confirme o código enviado ao seu e-mail e crie uma senha. Depois, escolha um plano.'],
            ['Tenho menos de 18 anos. Posso usar?', 'Não. A Alexandria é só para maiores de 18 anos, e no cadastro você declara ter essa idade. Contas de menores são encerradas quando identificadas.'],
            ['Esqueci minha senha. Como recupero?', 'Clique em "Esqueci minha senha" na tela de login, informe seu e-mail e digite o código que enviamos. Em seguida, crie uma nova senha.'],
            ['Posso usar a conta em mais de um aparelho?', 'Sim, mas a conta é pessoal. Não é permitido compartilhá-la com outras pessoas.'],
        ]),
    ],
    [
        'icone'  => 'bi-book',
        'titulo' => 'Cursos e conteúdo',
        'html'   => $perguntas([
            ['Por quanto tempo tenho acesso?', 'Enquanto o seu plano estiver ativo. Os planos são mensais e se renovam automaticamente até você cancelar.'],
            ['O que cada plano inclui?', 'O Básico libera cursos, aulas em texto e vídeo e o banco de questões. O Avançado inclui também simulados e artigos. O Premium inclui ainda a Alexandr.IA. Veja os detalhes na <a href="plano.php">página de planos</a>.'],
            ['As questões são de provas oficiais?', 'As questões marcadas como "inédita" foram elaboradas pela nossa equipe no estilo de cada banca. Questões oficiais aparecem com a banca e o ano de origem.'],
            ['A Alexandr.IA sempre acerta?', 'Não. Ela é uma inteligência artificial e pode errar. Use as respostas como apoio e confira nas aulas e nos materiais.'],
        ]),
    ],
    [
        'icone'  => 'bi-credit-card',
        'titulo' => 'Pagamento, cancelamento e reembolso',
        'html'   => $perguntas([
            ['Quais formas de pagamento são aceitas?', 'Cartão de crédito, PIX e boleto. O acesso é liberado assim que o pagamento é confirmado.'],
            ['O plano renova sozinho?', 'Sim. A cobrança é mensal, na mesma data e pelo mesmo valor, até você cancelar. Avisamos por e-mail antes de cada cobrança.'],
            ['Como cancelo?', 'No seu Perfil, em "Assinatura e devolução", clique em "Cancelar renovação". Não há multa: você mantém o acesso até o fim do período já pago.'],
            ['Posso desistir da compra?', 'Sim. Em até 7 dias após a contratação, use "Pedir devolução" no Perfil, mesmo que já tenha usado a plataforma. Devolvemos o valor integral, pela mesma forma de pagamento, em até ' . (int) $empresa['prazo_reembolso_dias'] . ' dias.'],
            ['Onde está meu comprovante?', 'Ele aparece logo após o pagamento, com opção de imprimir ou salvar, e também é enviado ao seu e-mail com a nota fiscal.'],
        ]),
    ],
    [
        'icone'  => 'bi-shield-lock',
        'titulo' => 'Privacidade e dados pessoais',
        'html'   => $perguntas([
            ['Como baixo uma cópia dos meus dados?', 'No Perfil, clique em "Baixar meus dados".'],
            ['Como excluo minha conta?', 'No Perfil, clique em "Excluir conta" e confirme. Os dados são apagados em até 30 dias, exceto os que a lei manda guardar.'],
            ['Com quem falo sobre meus dados?', 'Com o nosso encarregado, ' . $t($empresa['encarregado']) . ', pelo e-mail <a href="mailto:' . $t($empresa['email_privacidade']) . '">' . $t($empresa['email_privacidade']) . '</a>. Respondemos em até 15 dias. Veja também a <a href="politicas.php">Política de Privacidade</a>.'],
        ]),
    ],
    [
        'icone'  => 'bi-laptop',
        'titulo' => 'Problemas técnicos',
        'html'   => $perguntas([
            ['Qual navegador devo usar?', 'A plataforma funciona nas versões atuais do Chrome, Firefox, Safari e Edge.'],
            ['A página não carrega direito. O que faço?', 'Verifique sua internet, recarregue a página com Ctrl + Shift + R e, se continuar, fale com a gente pelo <a href="contato.php">formulário de contato</a>, escolhendo "Suporte".'],
        ]),
    ],
];

include __DIR__ . '/../includes/documento-legal.php';
