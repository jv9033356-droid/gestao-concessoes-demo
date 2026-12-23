/**
 * INTERAÇÕES DA TELA NOVO PROCESSO
 * -----------------------------------------------------------------------------
 * Mostra o nome/quantidade dos arquivos selecionados sem misturar esta lógica
 * com o JavaScript global do sistema.
 */
(() => {
    const inputs = document.querySelectorAll('.upload-box input[type="file"]');

    inputs.forEach((input) => {
        input.addEventListener('change', () => {
            const feedback = input.closest('.upload-box')?.querySelector('[data-file-feedback]');
            if (!feedback) return;

            const quantidade = input.files?.length ?? 0;
            if (quantidade === 0) {
                feedback.textContent = 'Nenhum arquivo selecionado';
            } else if (quantidade === 1) {
                feedback.textContent = input.files[0].name;
            } else {
                feedback.textContent = `${quantidade} arquivos selecionados`;
            }
        });
    });
})();
