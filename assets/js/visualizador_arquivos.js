/**
 * VISUALIZADOR INTERNO DE ARQUIVOS
 * --------------------------------------------------------------------------
 * PDF, JPG, JPEG e PNG abrem dentro de um modal.
 * Word e Excel continuam seguindo o comportamento normal do navegador.
 */

document.querySelectorAll('.arquivo-preview').forEach((link) => {

    link.addEventListener('click', function (event) {

        // Impede o navegador de abrir o arquivo diretamente.
        event.preventDefault();

        const arquivo = this.dataset.preview;
        const nome = this.dataset.nome || 'Visualizar arquivo';

        // Descobre a extensão do arquivo.
        const extensao = arquivo.split('.').pop().toLowerCase();

        // Cria o modal.
        const modal = document.createElement('dialog');

        modal.style.width = '95%';
        modal.style.maxWidth = '1100px';
        modal.style.height = '90%';
        modal.style.padding = '0';
        modal.style.border = '0';
        modal.style.borderRadius = '14px';
        modal.style.overflow = 'hidden';

        // Cabeçalho do modal.
        const cabecalho = document.createElement('div');

        cabecalho.style.display = 'flex';
        cabecalho.style.justifyContent = 'space-between';
        cabecalho.style.alignItems = 'center';
        cabecalho.style.padding = '14px 18px';
        cabecalho.style.borderBottom = '1px solid #ddd';
        cabecalho.style.background = '#fff';

        cabecalho.innerHTML = `
            <strong data-nome-arquivo></strong>
            <button type="button" data-fechar-modal
                style="
                    border:0;
                    background:#eee;
                    width:36px;
                    height:36px;
                    border-radius:8px;
                    cursor:pointer;
                    font-size:20px;
                ">
                ×
            </button>
        `;

        cabecalho.querySelector('[data-nome-arquivo]').textContent = nome;

        // Área onde o arquivo será exibido.
        const conteudo = document.createElement('div');

        conteudo.style.width = '100%';
        conteudo.style.height = 'calc(100% - 65px)';
        conteudo.style.background = '#f3f4f6';

        // PDF abre em iframe.
        if (extensao === 'pdf') {

            conteudo.innerHTML = `
                <iframe
                    src="${arquivo}"
                    style="
                        width:100%;
                        height:100%;
                        border:0;
                    ">
                </iframe>
            `;

        } else {

            // Imagens abrem centralizadas.
            conteudo.innerHTML = `
                <div style="
                    width:100%;
                    height:100%;
                    display:flex;
                    align-items:center;
                    justify-content:center;
                    overflow:auto;
                    padding:20px;
                ">
                    <img
                        src="${arquivo}"
                        alt="${nome}"
                        style="
                            max-width:100%;
                            max-height:100%;
                            object-fit:contain;
                        ">
                </div>
            `;
        }

        modal.appendChild(cabecalho);
        modal.appendChild(conteudo);

        document.body.appendChild(modal);

        // Abre o modal.
        modal.showModal();

        // Botão fechar.
        modal.querySelector('[data-fechar-modal]').addEventListener('click', () => {
            modal.close();
        });

        // Remove o modal depois que fechar.
        modal.addEventListener('close', () => {
            modal.remove();
        });

        // Clique fora do modal também fecha.
        modal.addEventListener('click', (event) => {

            if (event.target === modal) {
                modal.close();
            }

        });

    });

});