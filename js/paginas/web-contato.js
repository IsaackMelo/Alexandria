(() => {
    const form = document.getElementById('contactForm');
    if (!form) return;

    const campoNome = document.getElementById('nome');
    const campoEmail = document.getElementById('email');
    const campoAssunto = document.getElementById('assunto');
    const campoMensagem = document.getElementById('mensagem');
    const contador = document.getElementById('counter');
    const alerta = document.getElementById('formAlert');

    const DESTINO = form.dataset.destino;
    const DESTINO_PRIVACIDADE = form.dataset.destinoPrivacidade || DESTINO;
    const LIMITE = Number(campoMensagem.getAttribute('maxlength')) || 1000;

    // Contador de caracteres da mensagem
    function atualizarContador() {
        contador.textContent = campoMensagem.value.length + ' / ' + LIMITE;
    }
    campoMensagem.addEventListener('input', atualizarContador);
    atualizarContador();

    function mostrarAlerta(tipo, html) {
        alerta.className = 'alert alert-' + tipo + ' mb-0';
        alerta.innerHTML = html;
        alerta.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function escapar(texto) {
        const div = document.createElement('div');
        div.textContent = texto;
        return div.innerHTML;
    }

    function validar() {
        const campos = [campoNome, campoEmail, campoAssunto, campoMensagem];
        let primeiroInvalido = null;
        campos.forEach((campo) => {
            const valor = campo.value.trim();
            let valido = valor !== '';
            if (campo === campoEmail) valido = valido && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(valor);
            campo.classList.toggle('is-invalid', !valido);
            campo.setAttribute('aria-invalid', valido ? 'false' : 'true');
            if (!valido && !primeiroInvalido) primeiroInvalido = campo;
        });
        if (primeiroInvalido) primeiroInvalido.focus();
        return !primeiroInvalido;
    }

    [campoNome, campoEmail, campoAssunto, campoMensagem].forEach((campo) => {
        campo.addEventListener('input', () => campo.classList.remove('is-invalid'));
        campo.addEventListener('change', () => campo.classList.remove('is-invalid'));
    });

    // Monta destinatário, assunto ("Nome - Assunto") e corpo a partir do formulário.
    function montarEmail() {
        const nome = campoNome.value.trim();
        const email = campoEmail.value.trim();
        const opcao = campoAssunto.options[campoAssunto.selectedIndex];
        const assunto = opcao ? opcao.textContent.trim() : '';
        const destino = campoAssunto.value === 'privacidade' ? DESTINO_PRIVACIDADE : DESTINO;

        const corpo = campoMensagem.value.trim().replace(/\r?\n/g, '\r\n')
            + '\r\n\r\n--\r\n'
            + 'Nome: ' + nome + '\r\n'
            + 'E-mail para resposta: ' + email;

        return { destino, email, assunto: nome + ' - ' + assunto, corpo };
    }

    function linkMailto(m) {
        return 'mailto:' + m.destino
            + '?subject=' + encodeURIComponent(m.assunto)
            + '&body=' + encodeURIComponent(m.corpo);
    }

    // Gmail abre já na conta do e-mail informado (authuser), se a pessoa estiver logada nela.
    function linkGmail(m) {
        return 'https://mail.google.com/mail/?view=cm&fs=1'
            + '&authuser=' + encodeURIComponent(m.email)
            + '&to=' + encodeURIComponent(m.destino)
            + '&su=' + encodeURIComponent(m.assunto)
            + '&body=' + encodeURIComponent(m.corpo);
    }

    function linkOutlook(m) {
        return 'https://outlook.live.com/mail/0/deeplink/compose'
            + '?to=' + encodeURIComponent(m.destino)
            + '&subject=' + encodeURIComponent(m.assunto)
            + '&body=' + encodeURIComponent(m.corpo);
    }

    function provedor(email) {
        const dominio = (email.split('@')[1] || '').toLowerCase();
        if (['gmail.com', 'googlemail.com'].includes(dominio)) return 'gmail';
        if (/^(outlook|hotmail|live|msn)\.[a-z.]+$/.test(dominio)) return 'outlook';
        return 'programa';
    }

    form.addEventListener('submit', (evento) => {
        evento.preventDefault();
        if (!validar()) {
            mostrarAlerta('danger', 'Preencha nome, um e-mail válido, o assunto e a mensagem.');
            return;
        }

        const m = montarEmail();
        const qual = provedor(m.email);
        const links = { gmail: linkGmail(m), outlook: linkOutlook(m), programa: linkMailto(m) };

        if (qual === 'programa') {
            window.location.href = links.programa;
        } else {
            window.open(links[qual], '_blank', 'noopener');
        }

        const nomes = { gmail: 'o Gmail', outlook: 'o Outlook', programa: 'o seu programa de e-mail' };
        mostrarAlerta('success',
            '<strong>Abrimos ' + nomes[qual] + ' com a mensagem pronta.</strong> Confira e clique em enviar por lá.'
            + '<div class="opcoes-email">Não abriu? Use o '
            + '<a href="' + escapar(links.gmail) + '" target="_blank" rel="noopener">Gmail</a>, o '
            + '<a href="' + escapar(links.outlook) + '" target="_blank" rel="noopener">Outlook</a> ou o '
            + '<a href="' + escapar(links.programa) + '">programa de e-mail do computador</a>, '
            + 'ou escreva para <a href="mailto:' + escapar(m.destino) + '">' + escapar(m.destino) + '</a>.</div>');
    });
})();
