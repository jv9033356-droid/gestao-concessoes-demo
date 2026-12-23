/**
 * LINKS DE INTERNET — janelas (historico do chamado, atualizar, abrir chamado)
 * Botao com data-abrir-janela="id" abre o <dialog id="id">; data-fechar-janela fecha.
 * Uma janela com data-abrir ja abre sozinha (ex.: depois de um erro no envio).
 */
(function () {
    document.querySelectorAll('[data-abrir-janela]').forEach(function (botao) {
        botao.addEventListener('click', function () {
            var janela = document.getElementById(botao.dataset.abrirJanela);
            if (janela && typeof janela.showModal === 'function') {
                janela.showModal();
            }
        });
    });

    document.querySelectorAll('.lk-janela').forEach(function (janela) {
        janela.querySelectorAll('[data-fechar-janela]').forEach(function (botao) {
            botao.addEventListener('click', function () { janela.close(); });
        });
        // Clique fora da janela fecha.
        janela.addEventListener('click', function (evento) {
            if (evento.target === janela) {
                janela.close();
            }
        });
        if (janela.hasAttribute('data-abrir') && typeof janela.showModal === 'function') {
            janela.showModal();
        }
    });
})();

// Valor da fatura: formata enquanto digita (19990 -> 199,90; 129990 -> 1.299,90).
(function () {
    document.querySelectorAll('input[name="valor_mensal"]').forEach(function (campo) {
        function formatar() {
            var numeros = campo.value.replace(/\D/g, '').replace(/^0+/, '').slice(0, 10);
            if (numeros === '') { campo.value = ''; return; }
            numeros = numeros.padStart(3, '0');
            var reais = numeros.slice(0, -2).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            campo.value = reais + ',' + numeros.slice(-2);
        }
        campo.addEventListener('input', formatar);
        if (campo.value !== '') { formatar(); }
    });
})();

