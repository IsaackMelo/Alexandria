<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/../includes/sessao.php';
}

require_once __DIR__ . '/../includes/mercadopago.php';

$conta_logada = $_SESSION['conta'] ?? null;
if (!$conta_logada) {
    header('Location: ../auth/login.php');
    exit;
}

$nivel_atual = nivel_do_plano($conta_logada['plano'] ?? null);

$slug_plano = $_GET['plano'] ?? '';
if (!isset($planos_alexandria[$slug_plano]) || $planos_alexandria[$slug_plano]['nivel'] <= $nivel_atual) {
    header('Location: descricao.php');
    exit;
}

$plano  = $planos_alexandria[$slug_plano];
$metodo = isset($metodos_pagamento[$_GET['metodo'] ?? '']) ? $_GET['metodo'] : 'cartao';
$dados_metodo = $metodos_pagamento[$metodo];
$e = fn($valor) => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');

$troca = calculo_troca_de_plano($conta_logada['plano'] ?? null, $slug_plano, $conta_logada['plano_desde'] ?? null);

$data_cobranca    = proxima_cobranca($troca);
if (empty($_SESSION['token_checkout'])) {
    $_SESSION['token_checkout'] = bin2hex(random_bytes(16));
}
$config_mp       = mp_config();
$nome_pagador    = $conta_logada['nome'] ?? '';
$partes_nome     = preg_split('/\s+/', trim($nome_pagador), 2);
$primeiro_nome   = $partes_nome[0] ?? '';
$sobrenome       = $partes_nome[1] ?? '';
$email_pagador   = $conta_logada['email'];
$ufs = ['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'];

$erro_finalizar   = [
    'aceite' => 'Para finalizar, confirme que leu e aceita os Termos de Uso.',
][$_GET['erro'] ?? ''] ?? '';
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Alexandria - Confirmação do Pagamento</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <link rel="stylesheet" href="../estilo/alexandria.css?v=<?= filemtime(__DIR__ . '/../estilo/alexandria.css') ?>">
    <link rel="stylesheet" href="../estilo/paginas/checkout-pagamento.css?v=<?= filemtime(__DIR__ . '/../estilo/paginas/checkout-pagamento.css') ?>">
<link rel="stylesheet" href="../estilo/responsivo.css?v=<?= filemtime(__DIR__ . '/../estilo/responsivo.css') ?>">
<link rel="stylesheet" href="../estilo/site.css?v=<?= filemtime(__DIR__ . '/../estilo/site.css') ?>">
</head>

<body class="pagina-site">

<?php
        include __DIR__ . '/../includes/navbar.html';
    ?>

    <header class="banner-verificacao">

        <div class="banner-conteudo">

            <h1>Planos</h1>

            <p>
                Quer ter acesso aos nossos conteúdos?
                Acompanhe nossas tabelas de planos!
            </p>

            <div class="banner-botoes">

                <a href="../web/plano.php" class="btn-garantir-vaga">
                    Garantir Minha Vaga
                </a>

                <a href="../web/missao.php" class="btn-conhecer-plataforma">
                    Conhecer a Missão
                </a>

            </div>

        </div>

    </header>

    <section class="secao-checkout" id="checkoutMp"
             data-public-key="<?= $e($config_mp['public_key']) ?>"
             data-metodo="<?= $e($metodo) ?>"
             data-plano="<?= $e($slug_plano) ?>"
             data-valor="<?= $e(number_format((float) $troca['valor'], 2, '.', '')) ?>"
             data-token="<?= $e($_SESSION['token_checkout']) ?>">

        <div class="checkout-grid">

            <div class="checkout-conteudo">

                <h2 class="titulo-secao-simples">
                    Confirmação do pagamento
                </h2>

                <div class="metodo-escolhido">
                    <i class="<?= $e($dados_metodo['icone']) ?>"></i>
                    <div>
                        <strong><?= $e($dados_metodo['nome']) ?></strong>
                        <span>Método escolhido na etapa anterior</span>
                    </div>
                    <a href="descricao.php?plano=<?= $e($slug_plano) ?>&amp;metodo=<?= $e($metodo) ?>" class="link-voltar-metodo">Alterar</a>
                </div>

                <?php if (!mp_configurado()): ?>
                <p class="erro-finalizar" role="alert">O pagamento está indisponível: faltam as credenciais do Mercado Pago em config/credenciais.php.</p>
                <?php endif; ?>

                <?php if ($metodo === 'cartao'): ?>
                <form class="cartao-form" id="form-checkout" novalidate>
                    <div class="form-grupo">
                        <label for="form-checkout__cardholderName">Nome do titular</label>
                        <input type="text" id="form-checkout__cardholderName" class="input-cartao" placeholder="Como está escrito no cartão" autocomplete="cc-name">
                    </div>

                    <div class="form-grupo">
                        <label for="form-checkout__cardNumber">Número do cartão</label>
                        <div id="form-checkout__cardNumber" class="input-cartao campo-seguro"></div>
                    </div>

                    <div class="form-grupo-dupla">
                        <div class="form-grupo">
                            <label for="form-checkout__expirationDate">Validade</label>
                            <div id="form-checkout__expirationDate" class="input-cartao campo-seguro"></div>
                        </div>
                        <div class="form-grupo">
                            <label for="form-checkout__securityCode">Código de segurança</label>
                            <div id="form-checkout__securityCode" class="input-cartao campo-seguro"></div>
                        </div>
                    </div>

                    <div class="form-grupo-dupla">
                        <div class="form-grupo">
                            <label for="form-checkout__identificationType">Documento do titular</label>
                            <select id="form-checkout__identificationType" class="input-cartao"></select>
                        </div>
                        <div class="form-grupo">
                            <label for="form-checkout__identificationNumber">Número do documento</label>
                            <input type="text" id="form-checkout__identificationNumber" class="input-cartao" inputmode="numeric" placeholder="Somente números">
                        </div>
                    </div>

                    <div class="form-grupo-dupla">
                        <div class="form-grupo">
                            <label for="form-checkout__issuer">Banco emissor</label>
                            <select id="form-checkout__issuer" class="input-cartao" disabled aria-describedby="ajudaParcelas"><option value="">Digite o número do cartão</option></select>
                        </div>
                        <div class="form-grupo">
                            <label for="form-checkout__installments">Parcelas</label>
                            <select id="form-checkout__installments" class="input-cartao" disabled aria-describedby="ajudaParcelas"><option value="">Digite o número do cartão</option></select>
                        </div>
                    </div>

                    <input type="hidden" id="form-checkout__cardholderEmail" value="<?= $e($email_pagador) ?>">
                    <p class="ajuda-parcelas" id="ajudaParcelas" role="status">O banco emissor e as parcelas aparecem assim que você digitar o número do cartão.</p>
                    <p class="carregando-cartao" id="carregandoCartao" role="status">Carregando o formulário seguro do Mercado Pago...</p>
                </form>

                <?php else: ?>
                <form class="cartao-form" id="form-pagador" novalidate>
                    <p class="instrucao-pagamento">
                        <?= $metodo === 'pix'
                            ? 'Depois de confirmar, mostramos o QR Code e o código copia e cola. Eles valem por 30 minutos, e o acesso é liberado assim que o banco confirmar.'
                            : 'Depois de confirmar, você recebe o boleto para pagar até 3 dias. A compensação pode levar até 2 dias úteis.' ?>
                    </p>

                    <div class="form-grupo-dupla">
                        <div class="form-grupo">
                            <label for="pagadorNome">Nome de quem paga</label>
                            <input type="text" id="pagadorNome" class="input-cartao" value="<?= $e($primeiro_nome) ?>" autocomplete="given-name" required>
                        </div>
                        <div class="form-grupo">
                            <label for="pagadorSobrenome">Sobrenome</label>
                            <input type="text" id="pagadorSobrenome" class="input-cartao" value="<?= $e($sobrenome) ?>" autocomplete="family-name" required>
                        </div>
                    </div>

                    <div class="form-grupo">
                        <label for="pagadorCpf">CPF de quem paga</label>
                        <input type="text" id="pagadorCpf" class="input-cartao" inputmode="numeric" placeholder="000.000.000-00" maxlength="14" required>
                    </div>

                    <?php if ($metodo === 'boleto'): ?>
                    <div class="form-grupo-dupla">
                        <div class="form-grupo">
                            <label for="enderecoCep">CEP</label>
                            <input type="text" id="enderecoCep" class="input-cartao" inputmode="numeric" placeholder="00000-000" maxlength="9" autocomplete="postal-code" required>
                        </div>
                        <div class="form-grupo">
                            <label for="enderecoNumero">Número</label>
                            <input type="text" id="enderecoNumero" class="input-cartao" required>
                        </div>
                    </div>
                    <div class="form-grupo">
                        <label for="enderecoRua">Rua</label>
                        <input type="text" id="enderecoRua" class="input-cartao" autocomplete="address-line1" required>
                    </div>
                    <div class="form-grupo-dupla">
                        <div class="form-grupo">
                            <label for="enderecoBairro">Bairro</label>
                            <input type="text" id="enderecoBairro" class="input-cartao" required>
                        </div>
                        <div class="form-grupo">
                            <label for="enderecoCidade">Cidade</label>
                            <input type="text" id="enderecoCidade" class="input-cartao" autocomplete="address-level2" required>
                        </div>
                    </div>
                    <div class="form-grupo">
                        <label for="enderecoUf">Estado</label>
                        <select id="enderecoUf" class="input-cartao" required>
                            <option value="">Selecione</option>
                            <?php foreach ($ufs as $uf): ?>
                            <option value="<?= $uf ?>"><?= $uf ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                </form>
                <?php endif; ?>

                <div class="privacidade-box">

                    <i class="fa-solid fa-lock"></i>

                    <div>

                        <h3>Privacidade</h3>

                        <p>
                            O pagamento é processado pelo Mercado Pago. Os dados do cartão são digitados em campos
                            seguros do próprio Mercado Pago e nunca passam pelos servidores da Alexandria.
                        </p>

                    </div>

                </div>

            </div>

            <aside class="resumo-wrapper">

                <div class="resumo-compra">

                    <h2>
                        Descrição da compra
                    </h2>

                    <div class="resumo-plano">
                        <span><?= $e($plano['nome']) ?></span>
                        <span><?= $e(preco_formatado($plano['preco'])) ?></span>
                    </div>

                    <ul class="resumo-itens">
                        <?php foreach ($plano['itens'] as $item): ?>
                        <li><?= $e($item) ?></li>
                        <?php endforeach; ?>
                    </ul>

                    <div class="resumo-pagamento-metodo">
                        <span>Pagamento:</span>
                        <span><?= $e($dados_metodo['nome']) ?></span>
                    </div>

                    <?php if ($troca['tipo'] === 'diferenca'): ?>
                    <div class="resumo-regra">
                        <p><i class="fa-solid fa-circle-info"></i> Troca dentro de 7 dias: você paga apenas a diferença e o novo plano vale na hora.</p>
                    </div>
                    <?php elseif ($troca['tipo'] === 'agendado'): ?>
                    <div class="resumo-regra">
                        <p><i class="fa-solid fa-circle-info"></i> Valor cheio: o novo plano começa em <?= $e(data_br($troca['inicio_acesso'])) ?>, ao fim do período atual.</p>
                    </div>
                    <?php endif; ?>

                    <div class="resumo-total">
                        <span>Total:</span>
                        <span><?= $e(preco_formatado($troca['valor'])) ?></span>
                    </div>

                </div>

                <form class="form-finalizar" id="formFinalizar" novalidate>

                    <div class="contrato-resumo">
                        <h3>Resumo do contrato</h3>
                        <ul>
                            <li><strong>Fornecedor:</strong> <?= $e($empresa['razao_social']) ?>, CNPJ <?= $e($empresa['cnpj']) ?>.</li>
                            <li><strong>Hoje:</strong> <?= $e(preco_formatado($troca['valor'])) ?> no <?= $e($dados_metodo['nome']) ?>.</li>
                            <li><strong>Renovação automática:</strong> <?= $e(preco_formatado($plano['preco'])) ?> por mês, a partir de <?= $e(data_br($data_cobranca)) ?>, até você cancelar.</li>
                            <li><strong>Cancelamento:</strong> quando quiser, pelo Perfil, sem multa. O acesso continua até o fim do período pago.</li>
                            <li><strong>Arrependimento:</strong> 7 dias para desistir, com devolução integral em até <?= (int) $empresa['prazo_reembolso_dias'] ?> dias.</li>
                        </ul>
                        <a href="../web/termos.php" target="_blank" rel="noopener">Ler os Termos de Uso completos</a>
                    </div>

                    <p class="erro-finalizar" id="erroPagamento" role="alert"<?= $erro_finalizar === '' ? ' hidden' : '' ?>><?= $e($erro_finalizar) ?></p>

                    <label class="aceite-checkout">
                        <input type="checkbox" name="aceite_termos" value="1" required>
                        <span>Li e aceito os <a href="../web/termos.php" target="_blank" rel="noopener">Termos de Uso</a>, incluindo a renovação automática mensal.</span>
                    </label>

                    <button type="submit" class="btn-confirmar" id="botaoPagar"<?= mp_configurado() ? '' : ' disabled' ?>>
                        <span id="textoBotaoPagar"><?= $metodo === 'cartao' ? 'Pagar ' . $e(preco_formatado($troca['valor'])) : ($metodo === 'pix' ? 'Gerar PIX' : 'Gerar boleto') ?></span> &nbsp;
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </button>
                </form>

            </aside>

        </div>

    </section>

    <?php
        include __DIR__ . '/../includes/footer.php';
    ?>

    <?php if ($metodo === 'cartao'): ?>
    <script src="https://sdk.mercadopago.com/js/v2"></script>
    <?php endif; ?>
    <script src="../js/paginas/checkout-pagamento.js?v=<?= filemtime(__DIR__ . '/../js/paginas/checkout-pagamento.js') ?>"></script>

</body>

</html>