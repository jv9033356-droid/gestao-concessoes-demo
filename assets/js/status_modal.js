/**
 * MODAL DE ALTERAÇÃO DE STATUS
 * --------------------------------------------------------------------------
 * Responsável por abrir e fechar o modal de alteração de status.
 * O salvamento será feito pelo backend em api/alterar_status.php.
 */

const modalStatus = document.querySelector('#statusModal');
const botaoAbrirStatus = document.querySelector('[data-status-open]');
const botoesFecharStatus = document.querySelectorAll('[data-status-close]');

/**
 * Abre o modal.
 */
if (botaoAbrirStatus && modalStatus) {

    botaoAbrirStatus.addEventListener('click', () => {

        modalStatus.showModal();

    });

}

/**
 * Fecha o modal pelos botões:
 * - X
 * - Cancelar
 */
botoesFecharStatus.forEach((botao) => {

    botao.addEventListener('click', () => {

        modalStatus.close();

    });

});

/**
 * Fecha o modal ao clicar na área escura fora dele.
 */
if (modalStatus) {

    modalStatus.addEventListener('click', (event) => {

        if (event.target === modalStatus) {
            modalStatus.close();
        }

    });

}