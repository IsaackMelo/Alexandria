(() => {
    const raiz = document.getElementById('checkoutMp');
    const formFinalizar = document.getElementById('formFinalizar');
    if (!raiz || !formFinalizar) return;

    const METODO = raiz.dataset.metodo;
    const PLANO = raiz.dataset.plano;
    const VALOR = raiz.dataset.valor;
    const TOKEN = raiz.dataset.token;
    const PUBLIC_KEY = raiz.dataset.publicKey;

    const botao = document.getElementById('botaoPagar');
    const textoBotao = document.getElementById('textoBotaoPagar');
    const textoOriginal = textoBotao ? textoBotao.textContent : '';
    const caixaErro = document.getElementById('erroPagamento');

    function mostrarErro(mensagem) {
        caixaErro.textContent = mensagem;
        caixaErro.hidden = false;
        caixaErro.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function limparErro() {
        caixaErro.hidden = true;
        caixaErro.textContent = '';
    }

    function ocupado(sim) {
        botao.disabled = sim;
        textoBotao.textContent = sim ? 'Processando...' : textoOriginal;
    }

    function aceites() {
        const termos = formFinalizar.querySelector('input[name=aceite_termos]');
        return {
            valido: formFinalizar.reportValidity(),
            aceite_termos: !!(termos && termos.checked),
        };
    }

    async function enviar(dados) {
        ocupado(true);
        limparErro();
        try {
            const resposta = await fetch('processar-pagamento.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify({ ...dados, plano: PLANO, metodo: METODO, token_checkout: TOKEN }),
            });
            const corpo = await resposta.json().catch(() => ({}));

            if (!resposta.ok) {
                mostrarErro(corpo.erro || 'Não foi possível concluir o pagamento. Tente de novo.');
                ocupado(false);
                return false;
            }
            if (!corpo.destino) {
                mostrarErro(corpo.mensagem || 'O pagamento não foi aprovado.');
                ocupado(false);
                return false;
            }
            window.location.href = corpo.destino;
            return true;
        } catch (erro) {
            mostrarErro('Sem conexão com o servidor. Confira sua internet e tente de novo.');
            ocupado(false);
            return false;
        }
    }

    function mascaraCpf(campo) {
        campo.addEventListener('input', () => {
            const d = campo.value.replace(/\D/g, '').slice(0, 11);
            campo.value = d.replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d{1,2})$/, '$1-$2');
        });
    }

    function mascaraCep(campo) {
        campo.addEventListener('input', () => {
            const d = campo.value.replace(/\D/g, '').slice(0, 8);
            campo.value = d.length > 5 ? d.slice(0, 5) + '-' + d.slice(5) : d;
        });
    }

    if (METODO === 'cartao') {
        const carregando = document.getElementById('carregandoCartao');

        if (typeof window.MercadoPago !== 'function') {
            carregando.textContent = 'Não foi possível carregar o formulário seguro do Mercado Pago. Confira sua conexão e recarregue a página.';
            carregando.classList.add('erro');
            botao.disabled = true;
            return;
        }

        const mp = new window.MercadoPago(PUBLIC_KEY, { locale: 'pt-BR' });
        let formularioPronto = false;
        let enviando = false;
        let tipoCartao = 'credit_card';
        const ajudaParcelas = document.getElementById('ajudaParcelas');
        const selectEmissor = document.getElementById('form-checkout__issuer');
        const selectParcelas = document.getElementById('form-checkout__installments');
        const AJUDA_INICIAL = ajudaParcelas.textContent;

        function ajuda(texto, erro) {
            ajudaParcelas.textContent = texto;
            ajudaParcelas.classList.toggle('erro', !!erro);
        }

        function liberarSelects(liberar) {
            selectEmissor.disabled = !liberar;
            selectParcelas.disabled = !liberar;
        }

        function textoDoErro(erro) {
            const lista = Array.isArray(erro) ? erro : [erro];
            return lista.map((e) => (e && (e.message || e.description)) || '').filter(Boolean).join(' ');
        }

        const cardForm = mp.cardForm({
            amount: VALOR,
            iframe: true,
            form: {
                id: 'form-checkout',
                cardNumber: { id: 'form-checkout__cardNumber', placeholder: '0000 0000 0000 0000' },
                expirationDate: { id: 'form-checkout__expirationDate', placeholder: 'MM/AA' },
                securityCode: { id: 'form-checkout__securityCode', placeholder: 'CVV' },
                cardholderName: { id: 'form-checkout__cardholderName' },
                issuer: { id: 'form-checkout__issuer', placeholder: 'Banco emissor' },
                installments: { id: 'form-checkout__installments', placeholder: 'Parcelas' },
                identificationType: { id: 'form-checkout__identificationType' },
                identificationNumber: { id: 'form-checkout__identificationNumber' },
                cardholderEmail: { id: 'form-checkout__cardholderEmail' },
            },
            callbacks: {
                onFormMounted: (erro) => {
                    if (erro) {
                        carregando.textContent = 'Não foi possível montar o formulário do cartão. Recarregue a página.';
                        carregando.classList.add('erro');
                        return;
                    }
                    formularioPronto = true;
                    carregando.hidden = true;
                },
                onBinChange: (bin) => {
                    if (!bin) {
                        liberarSelects(false);
                        ajuda(AJUDA_INICIAL);
                    }
                },
                onFetching: (recurso) => {
                    if (recurso === 'paymentMethods' || recurso === 'issuers' || recurso === 'installments') {
                        ajuda('Buscando o banco emissor e as parcelas...');
                    }
                },
                onPaymentMethodsReceived: (erro, metodos) => {
                    if (erro || !metodos || !metodos.length) {
                        console.warn('[Mercado Pago] bandeira não reconhecida', erro);
                        liberarSelects(false);
                        ajuda('Não reconhecemos este cartão. Confira o número digitado.', true);
                        return;
                    }
                    // A Orders API pede o tipo do cartão: crédito ou débito.
                    tipoCartao = metodos[0].payment_type_id === 'debit_card' ? 'debit_card' : 'credit_card';
                },
                onIssuersReceived: (erro) => {
                    if (erro) {
                        console.warn('[Mercado Pago] erro ao buscar emissores', erro);
                        ajuda('Não foi possível carregar o banco emissor: ' + (textoDoErro(erro) || 'tente de novo.'), true);
                    }
                },
                onInstallmentsReceived: (erro, dados) => {
                    if (erro || !dados || !dados.payer_costs || !dados.payer_costs.length) {
                        console.warn('[Mercado Pago] erro ao buscar parcelas', erro, dados);
                        liberarSelects(false);
                        ajuda('Não foi possível carregar as parcelas: ' + (textoDoErro(erro) || 'nenhuma opção disponível para este cartão.'), true);
                        return;
                    }
                    liberarSelects(true);
                    ajuda('Escolha o banco emissor e o número de parcelas.');
                },
                onSubmit: async (evento) => {
                    evento.preventDefault();
                    enviando = false;
                    const a = aceites();
                    const dados = cardForm.getCardFormData();
                    await enviar({
                        aceite_termos: a.aceite_termos,
                        token: dados.token,
                        payment_method_id: dados.paymentMethodId,
                        payment_type: tipoCartao,
                        installments: Number(dados.installments || 1),
                        identification_type: dados.identificationType,
                        identification_number: dados.identificationNumber,
                    });
                },
                onError: (erros) => {
                    const mensagem = textoDoErro(erros);
                    console.warn('[Mercado Pago]', erros);
                    if (!enviando) {
                        ajuda(mensagem || 'Confira os dados do cartão.', true);
                        return;
                    }
                    enviando = false;
                    mostrarErro(mensagem ? 'Confira os dados do cartão: ' + mensagem : 'Confira os dados do cartão.');
                    ocupado(false);
                },
            },
        });

        formFinalizar.addEventListener('submit', (evento) => {
            evento.preventDefault();
            limparErro();
            if (!aceites().valido) return;
            if (!formularioPronto) {
                mostrarErro('Aguarde o formulário do cartão terminar de carregar.');
                return;
            }
            if (selectParcelas.disabled || !selectParcelas.value) {
                mostrarErro('Digite o número do cartão e escolha as parcelas antes de pagar.');
                return;
            }
            enviando = true;
            ocupado(true);
            cardForm.submit();
        });
        return;
    }

    const cpf = document.getElementById('pagadorCpf');
    if (cpf) mascaraCpf(cpf);
    const cep = document.getElementById('enderecoCep');
    if (cep) mascaraCep(cep);

    formFinalizar.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        limparErro();
        const formPagador = document.getElementById('form-pagador');
        if (!formPagador.reportValidity()) return;
        const a = aceites();
        if (!a.valido) return;

        const dados = {
            aceite_termos: a.aceite_termos,
            nome: document.getElementById('pagadorNome').value,
            sobrenome: document.getElementById('pagadorSobrenome').value,
            cpf: cpf.value,
        };
        if (METODO === 'boleto') {
            dados.endereco = {
                cep: document.getElementById('enderecoCep').value,
                rua: document.getElementById('enderecoRua').value,
                numero: document.getElementById('enderecoNumero').value,
                bairro: document.getElementById('enderecoBairro').value,
                cidade: document.getElementById('enderecoCidade').value,
                uf: document.getElementById('enderecoUf').value,
            };
        }
        await enviar(dados);
    });
})();
