<?php
require_once __DIR__ . '/../includes/dados.php';

$t = fn($valor) => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');

$titulo_documento      = 'Política de Privacidade';
$css_documento         = 'web-politicas.css';
$atualizacao_documento = '21 de novembro de 2026';

$secoes_documento = [
    [
        'icone'  => 'bi-building',
        'titulo' => 'Quem é responsável pelos seus dados',
        'html'   => '
            <p>O controlador dos seus dados é a <strong>' . $t($empresa['razao_social']) . '</strong>, inscrita no CNPJ
            <strong>' . $t($empresa['cnpj']) . '</strong>, com sede em ' . $t($empresa['endereco']) . '.</p>
            <p>Nosso <strong>encarregado de proteção de dados</strong> é ' . $t($empresa['encarregado']) . ', que atende
            pelo e-mail <a href="mailto:' . $t($empresa['email_privacidade']) . '">' . $t($empresa['email_privacidade']) . '</a>
            e pelo <a href="contato.php?assunto=privacidade">formulário de contato</a>, escolhendo o assunto
            "Privacidade e dados pessoais".</p>',
    ],
    [
        'icone'  => 'bi-person-vcard',
        'titulo' => 'Quais dados coletamos',
        'html'   => '
            <table class="tabela-legal">
                <thead><tr><th>Quando</th><th>Dados</th></tr></thead>
                <tbody>
                    <tr><td>Cadastro</td><td>Nome, e-mail, data de nascimento, telefone, senha (guardada apenas em formato de hash, que não permite recuperar a senha original) o registro, com data e hora, da sua declaração de que tem 18 anos ou mais e, se você marcar a opção de receber ofertas, a data e a hora desse consentimento. A conta é gratuita e é exigida para ler os artigos do site.</td></tr>
                    <tr><td>Compra de plano</td><td>Plano escolhido, valor, data, forma de pagamento e status, e nome, CPF e e-mail de quem paga (no boleto, também o endereço, exigido pelo banco emissor). Os dados do cartão são digitados em campos seguros do Mercado Pago e nunca passam pelos servidores da Alexandria: não armazenamos número do cartão nem código de segurança.</td></tr>
                    <tr><td>Uso da plataforma</td><td>Cursos iniciados, progresso nas aulas, respostas a questões e simulados, tempo de resolução e notificações lidas.</td></tr>
                    <tr><td>Formulário de contato</td><td>Nome, e-mail, assunto e mensagem. Eles são enviados por e-mail para a nossa equipe e não ficam guardados no site.</td></tr>
                    <tr><td>Chat AI</td><td>Mensagens enviadas à Alexandr.IA e arquivos anexados nessas conversas.</td></tr>
                    <tr><td>Acesso</td><td>Endereço IP, data e hora de cada acesso e tipo de navegador.</td></tr>
                </tbody>
            </table>
            <p>Não pedimos dados sensíveis (saúde, religião, origem racial, biometria etc.). Por favor, não os envie
            pelo Chat AI ou pelo formulário de contato.</p>',
    ],
    [
        'icone'  => 'bi-bullseye',
        'titulo' => 'Para que usamos e com qual base legal',
        'html'   => '
            <table class="tabela-legal">
                <thead><tr><th>Finalidade</th><th>Base legal (LGPD, art. 7º)</th></tr></thead>
                <tbody>
                    <tr><td>Criar e manter sua conta, liberar o conteúdo do seu plano e mostrar seu progresso</td><td>Execução de contrato (inciso V)</td></tr>
                    <tr><td>Processar pagamentos, emitir nota fiscal e comprovantes</td><td>Execução de contrato e cumprimento de obrigação legal (incisos V e II)</td></tr>
                    <tr><td>Guardar registros de acesso por 6 meses</td><td>Obrigação legal: Marco Civil da Internet, art. 15 (inciso II)</td></tr>
                    <tr><td>Confirmar que quem se cadastra tem 18 anos ou mais (data de nascimento e declaração de maioridade)</td><td>Execução de contrato (inciso V): a plataforma só contrata com maiores de 18 anos</td></tr>
                    <tr><td>Proteger a conta contra fraudes e acessos indevidos (como o limite de tentativas de login)</td><td>Legítimo interesse (inciso IX), sempre no limite do necessário</td></tr>
                    <tr><td>Responder solicitações de atendimento e de privacidade</td><td>Execução de contrato e exercício regular de direitos (incisos V e VI)</td></tr>
                    <tr><td>Enviar ofertas, planos promocionais e novidades por e-mail, SMS ou WhatsApp, usando o e-mail e o telefone do cadastro</td><td>Somente com o seu consentimento, dado na opção (desmarcada) do cadastro ou no Perfil, que pode ser retirado a qualquer momento pelo link de descadastro de cada mensagem, pelo Perfil (área Privacidade) ou pelo e-mail de privacidade (inciso I)</td></tr>
                </tbody>
            </table>
            <p>Não vendemos dados pessoais, não fazemos publicidade direcionada com base no seu comportamento e não
            tomamos decisões automatizadas que afetem seus direitos.</p>',
    ],
    [
        'icone'  => 'bi-share',
        'titulo' => 'Com quem compartilhamos',
        'html'   => '
            <p>Compartilhamos apenas o necessário, com empresas contratadas como <strong>operadoras</strong>, que só
            podem usar os dados para o serviço que nos prestam e assumem obrigações de segurança por contrato
            (LGPD, art. 39):</p>
            <ul>
                <li><strong>Mercado Pago</strong> (Mercado Pago Instituição de Pagamento Ltda.), intermediador que processa cartão, PIX e boleto;</li>
                <li><strong>Brevo</strong>, serviço de e-mail transacional que recebe seu nome e e-mail para enviar o código de verificação e outras confirmações;</li>
                <li><strong>Hospedagem</strong>, para manter a plataforma no ar;</li>
                <li><strong>Fornecedor de inteligência artificial</strong>, que processa as mensagens enviadas à Alexandr.IA;</li>
                <li><strong>Autoridades públicas</strong>, somente quando houver obrigação legal ou ordem judicial.</li>
            </ul>',
    ],
    [
        'icone'  => 'bi-globe2',
        'titulo' => 'Transferência internacional',
        'html'   => '
            <p>Para carregar as páginas, usamos redes de distribuição de conteúdo (jsDelivr, cdnjs e Google Fonts)
            que podem estar fora do Brasil e recebem o seu endereço IP no momento do acesso. Fornecedores de
            hospedagem e de inteligência artificial, e a Brevo (empresa francesa que envia nossos e-mails), também podem
            processar dados no exterior.</p>
            <p>Essas transferências seguem o art. 33 da LGPD e a Resolução CD/ANPD nº 19/2024, com cláusulas-padrão
            contratuais ou outro mecanismo reconhecido pela ANPD.</p>',
    ],
    [
        'icone'  => 'bi-cookie',
        'titulo' => 'Cookies e armazenamento no navegador',
        'html'   => '
            <p>Usamos apenas o que é <strong>essencial</strong> para a plataforma funcionar:</p>
            <ul>
                <li>um cookie de sessão, que mantém você conectado e é apagado ao sair ou fechar o navegador;</li>
                <li>o armazenamento da própria aba do navegador, para lembrar o andamento das questões e as notificações lidas.</li>
            </ul>
            <p>Não usamos cookies de publicidade nem ferramentas de análise de comportamento. Se isso mudar,
            pediremos seu consentimento antes.</p>',
    ],
    [
        'icone'  => 'bi-hourglass-split',
        'titulo' => 'Por quanto tempo guardamos',
        'html'   => '
            <table class="tabela-legal">
                <thead><tr><th>Dado</th><th>Prazo</th></tr></thead>
                <tbody>
                    <tr><td>Conta, progresso e respostas</td><td>Enquanto a conta existir. Ao excluir a conta, são apagados em até 30 dias.</td></tr>
                    <tr><td>Conversas com a Alexandr.IA e anexos</td><td>Até 90 dias, ou antes, se você excluir a conta.</td></tr>
                    <tr><td>Mensagens do formulário de contato</td><td>Não ficam no site. O e-mail recebido fica na caixa do atendimento só pelo tempo necessário para resolver o seu pedido.</td></tr>
                    <tr><td>Registros de acesso (IP, data e hora)</td><td>6 meses, por obrigação do Marco Civil da Internet (art. 15).</td></tr>
                    <tr><td>Dados de compras e notas fiscais</td><td>5 anos, por obrigação fiscal e para defesa em eventual reclamação de consumo.</td></tr>
                </tbody>
            </table>
            <p>Terminados esses prazos, os dados são eliminados ou anonimizados (LGPD, arts. 15 e 16).</p>',
    ],
    [
        'icone'  => 'bi-shield-lock',
        'titulo' => 'Como protegemos seus dados',
        'html'   => '
            <ul>
                <li>Conexão criptografada (HTTPS) em todas as páginas;</li>
                <li>Senhas guardadas somente em hash, com exigência de senha forte;</li>
                <li>Cookie de sessão protegido contra acesso por scripts e envio entre sites, com troca do identificador a cada login;</li>
                <li>Bloqueio temporário após tentativas de login seguidas sem sucesso;</li>
                <li>Área administrativa restrita a contas autorizadas, com acesso apenas ao necessário para a função;</li>
                <li>Cópias de segurança periódicas e criptografadas.</li>
            </ul>',
    ],
    [
        'icone'  => 'bi-exclamation-triangle',
        'titulo' => 'Incidentes de segurança',
        'html'   => '
            <p>Se ocorrer um incidente que possa trazer risco ou dano relevante a você, comunicaremos a Autoridade
            Nacional de Proteção de Dados (ANPD) e as pessoas afetadas em até <strong>3 dias úteis</strong> após
            tomarmos conhecimento, conforme a Resolução CD/ANPD nº 15/2024.</p>
            <p>O aviso dirá o que aconteceu, quais dados foram afetados, os riscos, o que já fizemos e o que você
            pode fazer para se proteger. Todos os incidentes ficam registrados por, no mínimo, 5 anos.</p>',
    ],
    [
        'icone'  => 'bi-people',
        'titulo' => 'Menores de idade',
        'html'   => '
            <ul>
                <li>A Alexandria é destinada somente a pessoas com <strong>18 anos ou mais</strong>. Não aceitamos
                    cadastro de crianças nem de adolescentes.</li>
                <li>No cadastro, você informa sua data de nascimento e declara que tem 18 anos ou mais. Guardamos essa
                    declaração com a data e a hora em que foi feita. Cadastros com data de nascimento abaixo de 18 anos
                    são recusados.</li>
                <li>Se soubermos que uma conta pertence a menor de 18 anos, ela será encerrada e os dados serão apagados.
                    Pais e responsáveis podem avisar pelo e-mail
                    <a href="mailto:' . $t($empresa['email_privacidade']) . '">' . $t($empresa['email_privacidade']) . '</a>.</li>
            </ul>',
    ],
    [
        'icone'  => 'bi-person-check',
        'titulo' => 'Seus direitos e como exercê-los',
        'html'   => '
            <p>Pelo art. 18 da LGPD, você pode pedir a qualquer momento:</p>
            <ul>
                <li>confirmação de que tratamos seus dados e acesso a eles;</li>
                <li>correção de dados incompletos ou desatualizados;</li>
                <li>anonimização, bloqueio ou eliminação de dados desnecessários;</li>
                <li>portabilidade dos dados;</li>
                <li>informação sobre com quem compartilhamos;</li>
                <li>retirada do consentimento, quando ele for a base legal;</li>
                <li>eliminação dos dados, ressalvados os prazos legais de guarda.</li>
            </ul>
            <p><strong>Como pedir:</strong> no seu <strong>Perfil</strong>, use "Baixar meus dados" ou "Excluir conta";
            ou escreva para <a href="mailto:' . $t($empresa['email_privacidade']) . '">' . $t($empresa['email_privacidade']) . '</a>.
            Respondemos de imediato quando o pedido é simples e em até <strong>15 dias</strong> para a declaração
            completa (LGPD, art. 19).</p>
            <p>Se não ficar satisfeito, você pode reclamar à ANPD em
            <a href="https://www.gov.br/anpd" target="_blank" rel="noopener">gov.br/anpd</a>.</p>',
    ],
    [
        'icone'  => 'bi-arrow-repeat',
        'titulo' => 'Mudanças nesta política',
        'html'   => '
            <p>Quando esta política mudar de forma relevante, avisaremos por e-mail e na plataforma antes da mudança
            valer. Se a mudança exigir novo consentimento, ele será pedido a você. Versões anteriores podem ser
            solicitadas ao encarregado.</p>',
    ],
];

include __DIR__ . '/../includes/documento-legal.php';
