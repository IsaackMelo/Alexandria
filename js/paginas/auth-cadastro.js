function voltarPagina() {
    if (window.history.length > 1) {
        window.history.back();
    } else {
        window.location.href = "../web/index.php";
    }
}

(() => {
    const campoData = document.getElementById('dataNascimento');
    const aviso = document.getElementById('avisoIdade');
    if (!campoData) return;

    function idade(valor) {
        if (!valor) return null;
        const [ano, mes, dia] = valor.split('-').map(Number);
        const hoje = new Date();
        let anos = hoje.getFullYear() - ano;
        if (hoje.getMonth() + 1 < mes || (hoje.getMonth() + 1 === mes && hoje.getDate() < dia)) anos--;
        return anos;
    }

    function conferir() {
        const anos = idade(campoData.value);
        const menor = anos !== null && anos < 18;
        aviso.hidden = !menor;
        campoData.setCustomValidity(menor ? 'A Alexandria é só para maiores de 18 anos.' : '');
    }

    campoData.addEventListener('input', conferir);
    campoData.addEventListener('change', conferir);
    conferir();
})();
