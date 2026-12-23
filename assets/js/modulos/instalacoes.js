/* Extraido de modulos/instalacoes/index.php em 14/12/2026 (antes ficava dentro da pagina). */
/* Abre a pré-visualização somente ao selecionar Observar. */
(function () {
    const modal = document.getElementById('cePdfModal');
    const frame = document.getElementById('ceModalFrame');
    const titulo = document.getElementById('ceModalTitulo');
    const fechar = document.getElementById('cePdfFechar');
    if (!modal || !frame || !titulo || !fechar) return;
    let focoAnterior = null;
    let overflowAnterior = '';
    function fecharModal() {
        if (modal.hidden) return;
        modal.hidden = true;
        frame.removeAttribute('src');
        document.body.style.overflow = overflowAnterior;
        if (focoAnterior && typeof focoAnterior.focus === 'function') focoAnterior.focus();
    }
    document.querySelectorAll('.ce-pdf-observar').forEach(function (botao) {
        botao.addEventListener('click', function () {
            const id = botao.dataset.pdfId;
            if (!/^\d+$/.test(id)) return;
            focoAnterior = document.activeElement;
            overflowAnterior = document.body.style.overflow;
            titulo.textContent = botao.dataset.pdfTitulo || 'Visualizar documento';
            frame.src = window.APP_BASE + 'modulos/instalacoes/index.php?visualizar_documento=' + encodeURIComponent(id);
            modal.hidden = false;
            document.body.style.overflow = 'hidden';
            fechar.focus();
        });
    });
    fechar.addEventListener('click', fecharModal);
    modal.addEventListener('click', function (evento) { if (evento.target === modal) fecharModal(); });
    document.addEventListener('keydown', function (evento) {
        if (modal.hidden) return;
        if (evento.key === 'Escape') fecharModal();
        if (evento.key === 'Tab') {
            evento.preventDefault();
            fechar.focus();
        }
    });
})();

/* Busca local dos cards de empresas. Sem AJAX e sem alterar dados. */
(function () {
    'use strict';
    const search = document.getElementById('ceSearch');
    if (!search) return;
    const cards = Array.from(document.querySelectorAll('.ce-company'));
    const empty = document.getElementById('ceSearchEmpty');
    search.addEventListener('input', function () {
        const term = search.value.trim().toLocaleLowerCase('pt-BR');
        let visible = 0;
        cards.forEach(function (card) {
            const matches = (card.dataset.companyName || '').includes(term);
            card.hidden = !matches;
            if (matches) visible++;
        });
        if (empty) empty.hidden = visible > 0;
    });
})();
