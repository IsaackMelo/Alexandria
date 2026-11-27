<?php
require_once __DIR__ . '/../includes/dados.php';

$t = fn($valor) => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');

$titulo_documento      = 'Termos de Uso';
$css_documento         = 'web-termos.css';
$atualizacao_documento = '21 de novembro de 2026';

$linhas_planos = '';
foreach ($planos_alexandria as $plano) {
    $linhas_planos .= '<tr><td><strong>' . $t($plano['nome']) . '</strong></td><td>'
        . $t(preco_formatado($plano['preco'])) . ' por mês</td><td>'
        . $t(implode(' ', $plano['itens'])) . '</td></tr>';
}

$secoes_documento = [
    [
        'icone'  => 'bi-building',
        'titulo' => 'Quem somos',
        'html'   => '
            <p>A plataforma Alexandria é oferecida por <strong>' . $t($empresa['razao_social']) . '</strong>,
            CNPJ <strong>' . $t($empresa['cnpj']) . '</strong>, com sede em ' . $t($empresa['endereco']) . '.</p>
            <p>Atendimento: <a href="mailto:' . $t($empresa['email']) . '">' . $t($empresa['email']) . '</a>,
            telefone ' . $t($empresa['telefone']) . ' e <a href="contato.php">formulário de contato</a>,
            ' . $t($empresa['horario_atendimento']) . '.</p>',
    ],
    [
        'icone'  => 'bi-journal-check',
        'titulo' => 'Aceitação e alterações destes termos',
        'html'   => '
            <p>Você aceita estes termos ao criar sua conta e, novamente, ao contratar um plano. Ficam disponíveis
            nesta página, a qualquer momento, para leitura, impressão e download.</p>
            <p>Se precisarmos alterá-los, avisaremos por e-mail com pelo menos <strong>30 dias</strong> de
            antecedência. Mudanças que piorem as condições do plano que você já pagou não valem para o período em
            curso. Se não concordar com a mudança, você pode cancelar sem nenhuma multa.</p>',
    ],
    [
        'icone'  => 'bi-laptop',
        'titulo' => 'O que é o serviço',
        'html'   => '
            <p>A Alexandria é uma plataforma online de estudo de História do Brasil e História Geral para
            vestibulares e concursos. Ela reúne cursos com aulas em texto e vídeo, listas de exercícios, banco de
            questões, simulados, artigos e um assistente de inteligência artificial (a Alexandr.IA).</p>
            <p>Não há aulas ao vivo nem tutoria individual. O conteúdo disponível depende do plano:</p>
            <table class="tabela-legal">
                <thead><tr><th>Plano</th><th>Preço</th><th>Inclui</th></tr></thead>
                <tbody>' . $linhas_planos . '</tbody>
            </table>
            <p>Buscamos manter a plataforma disponível o tempo todo. Manutenções programadas são avisadas com
            antecedência na plataforma.</p>',
    ],
    [
        'icone'  => 'bi-person-badge',
        'titulo' => 'Sua conta',
        'html'   => '
            <ul>
                <li>Informe dados verdadeiros e mantenha-os atualizados no seu Perfil.</li>
                <li>A conta é pessoal e intransferível. Guarde sua senha e avise-nos se suspeitar de uso indevido.</li>
                <li>A plataforma é destinada somente a maiores de 18 anos. Ao criar a conta, você declara que tem 18 anos
                    ou mais. Se a declaração for falsa, a conta pode ser encerrada e os dados apagados.</li>
                <li>A conta é <strong>gratuita</strong>. Criá-la não obriga você a contratar nenhum plano.</li>
            </ul>',
    ],
    [
        'icone'  => 'bi-newspaper',
        'titulo' => 'Artigos: conta gratuita e artigos exclusivos',
        'html'   => '
            <p>Os artigos da Alexandria aparecem no site para todos, mas <strong>para lê-los é preciso ter uma
            conta</strong>, mesmo que gratuita e sem nenhum plano. Sem conta, o texto aparece borrado, com o convite
            para o cadastro.</p>
            <ul>
                <li><strong>Artigos gratuitos:</strong> quem tem conta lê o texto completo, sem pagar nada.</li>
                <li><strong>Artigos exclusivos</strong> (marcados com um cadeado): quem tem conta, mas não tem o plano
                    Avançado ou Premium, lê apenas o primeiro parágrafo. O texto completo é liberado para os
                    assinantes desses planos.</li>
            </ul>
            <p>Pedimos a conta também para os artigos gratuitos porque o cadastro (nome, e-mail e telefone) nos
            permite manter contato com você. Como usamos esses dados para enviar ofertas está explicado em
            <strong>Comunicações e ofertas</strong>, logo abaixo.</p>',
    ],
    [
        'icone'  => 'bi-megaphone',
        'titulo' => 'Comunicações e ofertas',
        'html'   => '
            <ul>
                <li><strong>Mensagens sobre a sua conta</strong> (código de verificação, confirmação de pagamento,
                    aviso de renovação, mudanças nestes termos) são enviadas sempre que necessário, porque fazem
                    parte do serviço.</li>
                <li><strong>Ofertas, planos promocionais e novidades</strong> por e-mail, SMS ou WhatsApp, usando o
                    e-mail e o telefone do cadastro, só são enviados se você marcar a opção &ldquo;Quero receber
                    ofertas, planos promocionais e novidades&rdquo; ao criar a conta, ou se ativar essa opção depois,
                    no seu Perfil (área Privacidade). A opção vem desmarcada e não muda nada do que você pode acessar.</li>
                <li>Você pode deixar de receber ofertas quando quiser: pelo link &ldquo;parar de receber ofertas&rdquo;
                    que vai em toda mensagem de oferta, pelo seu Perfil (área Privacidade) ou pelo e-mail
                    <a href="mailto:' . $t($empresa['email_privacidade']) . '">' . $t($empresa['email_privacidade']) . '</a>.
                    Isso não afeta sua conta nem seus planos.</li>
                <li>Não vendemos nem cedemos seu e-mail ou telefone a terceiros para que eles façam ofertas.</li>
            </ul>
            <p>Os detalhes de como tratamos esses dados estão na <a href="politicas.php">Política de Privacidade</a>.</p>',
    ],
    [
        'icone'  => 'bi-credit-card',
        'titulo' => 'Preços, pagamento e renovação automática',
        'html'   => '
            <ul>
                <li>Os preços estão em reais e já incluem todos os tributos. Não há taxa de adesão nem cobrança extra.</li>
                <li>Formas de pagamento: cartão de crédito, PIX ou boleto, processados pelo Mercado Pago. O acesso é
                    liberado assim que o pagamento é aprovado: na hora para cartão e PIX, e em até 2 dias úteis para boleto.</li>
                <li><strong>Os planos são mensais e se renovam automaticamente</strong> na mesma data, pelo mesmo valor
                    e pela mesma forma de pagamento, até você cancelar. Avisamos por e-mail alguns dias antes de cada
                    cobrança.</li>
                <li>Reajustes de preço só valem depois de aviso com 30 dias de antecedência. Você pode cancelar antes
                    de o novo preço valer.</li>
                <li><strong>Troca para um plano superior:</strong> nos 7 primeiros dias do plano atual, você paga só a
                    diferença e o novo plano vale na hora. Depois disso, paga o valor do novo plano, que começa quando
                    termina o período já pago.</li>
            </ul>',
    ],
    [
        'icone'  => 'bi-arrow-counterclockwise',
        'titulo' => 'Direito de arrependimento',
        'html'   => '
            <p>Você pode desistir da compra em até <strong>7 dias</strong> corridos a partir da contratação, sem
            precisar explicar o motivo e <strong>independentemente de ter usado a plataforma</strong>
            (CDC, art. 49).</p>
            <ul>
                <li>Peça pelo botão "Pedir devolução" no seu Perfil ou pelos canais de atendimento.</li>
                <li>Você recebe a confirmação do pedido na hora.</li>
                <li>Devolvemos o valor integral, pela mesma forma de pagamento, em até
                    <strong>' . (int) $empresa['prazo_reembolso_dias'] . ' dias</strong>. No cartão de crédito, o
                    estorno é comunicado imediatamente à operadora e aparece em uma ou duas faturas.</li>
            </ul>',
    ],
    [
        'icone'  => 'bi-x-circle',
        'titulo' => 'Cancelamento e reembolso',
        'html'   => '
            <ul>
                <li>Você pode cancelar a renovação a qualquer momento, pelo botão "Cancelar renovação" no seu
                    Perfil, sem multa e sem prazo de fidelidade.</li>
                <li>Depois de cancelar, você continua com acesso até o fim do período já pago, e nenhuma nova
                    cobrança é feita.</li>
                <li>Fora do prazo de arrependimento, não há reembolso do mês em andamento, porque o acesso continua
                    garantido até o fim dele.</li>
                <li>Se a plataforma ficar indisponível por falha nossa, devolvemos o valor proporcional ao período
                    sem acesso, ou estendemos o seu plano, à sua escolha.</li>
            </ul>',
    ],
    [
        'icone'  => 'bi-receipt',
        'titulo' => 'Comprovante e nota fiscal',
        'html'   => '
            <p>Assim que o pagamento é confirmado, mostramos o comprovante da contratação, que pode ser impresso ou
            salvo, e enviamos uma cópia por e-mail. A nota fiscal é emitida e enviada para o seu e-mail.</p>',
    ],
    [
        'icone'  => 'bi-c-circle',
        'titulo' => 'Conteúdo e direitos autorais',
        'html'   => '
            <ul>
                <li>Aulas, textos, vídeos, questões inéditas e materiais são da Alexandria ou usados com autorização
                    dos autores (Lei 9.610/1998). Você recebe uma licença pessoal e intransferível para estudar
                    durante a vigência do plano.</li>
                <li>Não é permitido copiar, revender, distribuir ou publicar o conteúdo sem autorização.</li>
                <li>Questões de provas oficiais aparecem com a indicação da banca e do ano. As questões elaboradas
                    pela equipe no estilo de uma banca são identificadas como <strong>inéditas</strong>.</li>
                <li>O que você envia (mensagens e arquivos) continua sendo seu. Você nos autoriza a usá-lo apenas
                    para responder ao seu pedido.</li>
            </ul>',
    ],
    [
        'icone'  => 'bi-robot',
        'titulo' => 'Alexandr.IA',
        'html'   => '
            <ul>
                <li>A Alexandr.IA é um sistema de <strong>inteligência artificial</strong>, não uma pessoa.</li>
                <li>As respostas são geradas automaticamente e <strong>podem conter erros</strong> ou informações
                    desatualizadas. Confira nas aulas, nos materiais indicados ou com um professor.</li>
                <li>Ela não substitui o acompanhamento de um professor e não deve ser usada para decisões
                    importantes sem verificação.</li>
                <li>Não envie dados pessoais sensíveis nem dados de outras pessoas nas conversas.</li>
            </ul>',
    ],
    [
        'icone'  => 'bi-hand-thumbs-up',
        'titulo' => 'Regras de uso',
        'html'   => '
            <p>Não é permitido: compartilhar a conta; tentar acessar áreas ou conteúdos não incluídos no seu plano;
            interferir no funcionamento da plataforma; ou usá-la para atividades ilegais. Em caso de violação grave,
            a conta pode ser suspensa após aviso, com direito de resposta, e com devolução proporcional do período
            pago, quando cabível.</p>',
    ],
    [
        'icone'  => 'bi-shield-check',
        'titulo' => 'Responsabilidades',
        'html'   => '
            <p>A Alexandria responde pelo serviço nos termos do Código de Defesa do Consumidor. Não respondemos por
            problemas causados exclusivamente pela sua conexão, pelo seu aparelho, pelo uso indevido da senha por
            você ou por terceiros a quem você a forneceu, ou por eventos de força maior.</p>
            <p>A aprovação em vestibulares e concursos depende do seu estudo e de fatores fora do nosso controle,
            por isso não é garantida.</p>',
    ],
    [
        'icone'  => 'bi-headset',
        'titulo' => 'Atendimento e reclamações',
        'html'   => '
            <p>Respondemos em até 5 dias úteis pelos canais indicados no início destes termos. Você também pode
            registrar reclamações no <a href="https://www.consumidor.gov.br" target="_blank" rel="noopener">consumidor.gov.br</a>
            ou no Procon da sua cidade.</p>
            <p>Questões sobre dados pessoais seguem a nossa <a href="politicas.php">Política de Privacidade</a>.</p>',
    ],
    [
        'icone'  => 'bi-bank',
        'titulo' => 'Lei aplicável e foro',
        'html'   => '
            <p>Estes termos seguem as leis brasileiras. Eventuais disputas podem ser levadas ao foro do seu
            domicílio (CDC, art. 101, I).</p>',
    ],
];

include __DIR__ . '/../includes/documento-legal.php';
