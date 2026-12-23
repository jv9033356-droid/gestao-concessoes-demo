document.addEventListener('DOMContentLoaded', function () {

    const filtroInstalacoes =
        document.getElementById('filtroEmpresaInstalacoes');

    const gruposInstalacoes =
        document.querySelectorAll('.instalacao-grupo[data-empresa-id]');

    if (filtroInstalacoes) {
        filtroInstalacoes.addEventListener('change', function () {
            const empresaId = this.value;

            gruposInstalacoes.forEach(function (grupo) {
                grupo.hidden = empresaId !== '' &&
                    grupo.dataset.empresaId !== empresaId;
            });
        });
    }

    const buscaProcessos =
        document.getElementById('buscarProcessoInstalacao');

    const filtroEmpresa =
        document.getElementById('filtroEmpresaProcessos');

    const linhas =
        document.querySelectorAll('.linha-processo-instalacao');

    function normalizar(valor) {
        return String(valor || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .trim();
    }

    function filtrarProcessos() {
        const busca = normalizar(buscaProcessos?.value);
        const empresa = normalizar(filtroEmpresa?.value);

        linhas.forEach(function (linha) {
            const conteudo = normalizar(linha.dataset.busca);
            const nomeEmpresa = normalizar(linha.dataset.empresaNome);

            const correspondeBusca = conteudo.includes(busca);
            const correspondeEmpresa =
                !empresa || nomeEmpresa === empresa;

            linha.hidden = !(correspondeBusca && correspondeEmpresa);
        });
    }

    if (filtroEmpresa) {
        Array.from(filtroEmpresa.options).forEach(function (opcao) {
            if (opcao.value !== '') {
                opcao.value = opcao.textContent.trim();
            }
        });

        filtroEmpresa.addEventListener('change', filtrarProcessos);
    }

    if (buscaProcessos) {
        buscaProcessos.addEventListener('input', filtrarProcessos);
    }

});