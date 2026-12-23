/**
 * JAVASCRIPT GLOBAL DO SISTEMA
 * -----------------------------------------------------------------------------
 * Responsável apenas por comportamentos compartilhados entre todas as telas.
 * Hoje: abre/fecha o menu lateral no celular e fecha o menu com ESC.
 */
(() => {
    const body = document.body;
    const openButton = document.querySelector('[data-sidebar-open]');
    const closeTargets = document.querySelectorAll('[data-sidebar-close]');

    const openSidebar = () => body.classList.add('sidebar-open');
    const closeSidebar = () => body.classList.remove('sidebar-open');

    openButton?.addEventListener('click', openSidebar);
    closeTargets.forEach((element) => element.addEventListener('click', closeSidebar));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closeSidebar();
    });

})();

/* ==========================================================================
   AGENDA - CALENDÁRIO INTERATIVO
   ========================================================================== */

(() => {

    const grid = document.querySelector('[data-calendar-grid]');
    const monthLabel = document.querySelector('[data-calendar-month]');
    const prevButton = document.querySelector('[data-calendar-prev]');
    const nextButton = document.querySelector('[data-calendar-next]');

    const selectedTitle = document.querySelector('[data-calendar-selected-title]');
    const selectedCount = document.querySelector('[data-calendar-selected-count]');
    const eventsContainer = document.querySelector('[data-calendar-events]');

    const dataElement = document.getElementById('agendaCalendarData');
    const initialDateElement = document.getElementById('agendaCalendarInitialDate');


    /* Se não estiver no dashboard, não executa nada */
    if (
        !grid ||
        !monthLabel ||
        !dataElement ||
        !initialDateElement
    ) {
        return;
    }


    /* ----------------------------------------------------------------------
       LÊ OS DADOS GERADOS PELO PHP
       ---------------------------------------------------------------------- */

    let agenda = [];

    try {
        agenda = JSON.parse(dataElement.textContent || '[]');
    } catch (erro) {
        console.error('Erro ao carregar agenda:', erro);
        agenda = [];
    }


    /* ----------------------------------------------------------------------
       FUNÇÕES AUXILIARES
       ---------------------------------------------------------------------- */

    const meses = [
        'Janeiro',
        'Fevereiro',
        'Março',
        'Abril',
        'Maio',
        'Junho',
        'Julho',
        'Agosto',
        'Setembro',
        'Outubro',
        'Novembro',
        'Dezembro'
    ];


    /*
     * Converte YYYY-MM-DD sem utilizar new Date("YYYY-MM-DD"),
     * evitando mudança de dia por causa de fuso horário.
     */
    const parseDate = (valor) => {

        if (!valor) return null;

        const partes = String(valor).split('-');

        if (partes.length !== 3) return null;

        const ano = Number(partes[0]);
        const mes = Number(partes[1]);
        const dia = Number(partes[2]);

        if (!ano || !mes || !dia) {
            return null;
        }

        return {
            ano,
            mes,
            dia
        };
    };


    const pad = (numero) => {
        return String(numero).padStart(2, '0');
    };


    const chaveData = (ano, mes, dia) => {
        return `${ano}-${pad(mes)}-${pad(dia)}`;
    };

   /*
    * Calcula quantos dias faltam para uma data.
    * 0 = hoje
    * 1 = amanhã
    * 2 = daqui a dois dias
    */
    const diasAteData = (ano, mes, dia) => {

        const dataHoje = Date.UTC(
            hoje.ano,
            hoje.mes - 1,
            hoje.dia
        );

        const dataCompromisso = Date.UTC(
            ano,
            mes - 1,
            dia
        );

        return Math.round(
            (dataCompromisso - dataHoje) / 86400000
        );
    };


    const formatarDataCompleta = (ano, mes, dia) => {

        return `${pad(dia)} de ${meses[mes - 1]} de ${ano}`;
    };


    /* ----------------------------------------------------------------------
       DATA INICIAL
       ---------------------------------------------------------------------- */

    const dataInicial = parseDate(initialDateElement.value);

    const hoje = dataInicial ?? {
        ano: new Date().getFullYear(),
        mes: new Date().getMonth() + 1,
        dia: new Date().getDate()
    };


    let anoAtual = hoje.ano;
    let mesAtual = hoje.mes;

    let dataSelecionada = null;

    
/* MODAL DE COMPROMISSO MANUAL */
const modalCompromisso = document.createElement('dialog');

modalCompromisso.style.cssText = `
    border: 0;
    border-radius: 14px;
    padding: 24px;
    width: min(420px, 92vw);
    max-height: 90vh;
    box-shadow: 0 20px 60px rgba(0,0,0,.3);
    color: #172b4d;
`;

modalCompromisso.innerHTML = `
    <form method="dialog" id="formCompromissoManual">
        <h3 style="margin:0 0 8px">Novo compromisso</h3>
        <p id="modalCompromissoData" style="margin:0 0 18px;color:#64748b"></p>
        <textarea
            id="descricaoCompromisso"
            placeholder="Descreva seu compromisso..."
            required
            maxlength="2000"
            style="width:100%;min-height:110px;padding:12px;
                   border:1px solid #cbd5e1;border-radius:8px;
                   resize:vertical;box-sizing:border-box;
                   font:inherit;"
        ></textarea>
        <div style="display:flex;justify-content:flex-end;
                    gap:10px;margin-top:18px">
            <button type="button" id="cancelarCompromisso"
                style="padding:10px 16px;border:1px solid #cbd5e1;
                       border-radius:8px;cursor:pointer">
                Cancelar
            </button>
            <button type="submit"
                style="padding:10px 18px;background:#2563eb;
                       color:white;border:0;border-radius:8px;
                       cursor:pointer">
                Salvar
            </button>
        </div>
    </form>
`;

document.body.appendChild(modalCompromisso);

modalCompromisso.style.margin = 'auto';

const descricaoCompromisso =
    document.getElementById('descricaoCompromisso');

document.getElementById('cancelarCompromisso')
    .addEventListener('click', () => modalCompromisso.close());


document.getElementById('formCompromissoManual')
    .addEventListener('submit', async (event) => {
        event.preventDefault();

        const descricao = descricaoCompromisso.value.trim();

        if (!descricao || !dataSelecionada) {
            alert('Informe a descrição do compromisso.');
            return;
        }

        const botaoSalvar = event.currentTarget.querySelector(
            'button[type="submit"]'
        );

        botaoSalvar.disabled = true;
        botaoSalvar.textContent = 'Salvando...';

        try {
            const dados = new URLSearchParams();
            dados.append('data', dataSelecionada);
            dados.append('descricao', descricao);
            dados.append('csrf', window.APP_CSRF);

            const resposta = await fetch(window.APP_BASE + 'modulos/agenda/api/salvar_compromisso.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: dados.toString()
            });

            const resultado = await resposta.json();

            if (!resposta.ok || !resultado.sucesso) {
                throw new Error(
                    resultado.mensagem || 'Erro ao salvar compromisso.'
                );
            }

            modalCompromisso.close();

            // Recarrega o calendário com o compromisso salvo.
            window.location.reload();

        } catch (erro) {
            console.error('Erro ao salvar compromisso:', erro);
            alert(erro.message || 'Não foi possível salvar.');
        } finally {
            botaoSalvar.disabled = false;
            botaoSalvar.textContent = 'Salvar';
        }
    });


    const abrirModalCompromisso = (ano, mes, dia) => {
        descricaoCompromisso.value = '';

        document.getElementById('modalCompromissoData').textContent =
            formatarDataCompleta(ano, mes, dia);

        modalCompromisso.showModal();
        descricaoCompromisso.focus();
    };

    document.getElementById('btnNovoCompromisso')
    ?.addEventListener('click', () => {

        if (!dataSelecionada) {
            alert('Selecione primeiro uma data no calendário.');
            return;
        }

        const data = parseDate(dataSelecionada);

        if (!data) return;

        abrirModalCompromisso(data.ano, data.mes, data.dia);
    });



    /* ----------------------------------------------------------------------
       ORGANIZA OS EVENTOS POR DATA
       ---------------------------------------------------------------------- */

    const eventosPorData = {};

    agenda.forEach((evento) => {

        const data = parseDate(evento.data_agenda);

        if (!data) {
            return;
        }

        const chave = chaveData(
            data.ano,
            data.mes,
            data.dia
        );

        if (!eventosPorData[chave]) {
            eventosPorData[chave] = [];
        }

        eventosPorData[chave].push(evento);
    });


    /* ----------------------------------------------------------------------
       MOSTRA OS COMPROMISSOS DO DIA
       ---------------------------------------------------------------------- */

    const mostrarEventos = (ano, mes, dia) => {

        const chave = chaveData(ano, mes, dia);
        const eventos = eventosPorData[chave] ?? [];

        dataSelecionada = chave;

        selectedTitle.textContent = formatarDataCompleta(
            ano,
            mes,
            dia
        );

        selectedCount.textContent = eventos.length;

        eventsContainer.innerHTML = '';


        if (eventos.length === 0) {

            const vazio = document.createElement('p');

            vazio.className = 'calendar-no-events';
            vazio.textContent = 'Nenhum compromisso registrado para esta data.';

            eventsContainer.appendChild(vazio);

            atualizarSelecaoDias();

            return;
        }


        eventos.forEach((evento) => {

            const manual = evento.tipo_agenda === 'MANUAL';

            const link = document.createElement(manual ? 'div' : 'a');

            link.className = 'calendar-event';

            if (!manual) {
                link.href = `${window.APP_BASE}modulos/processos/ver.php?id=${encodeURIComponent(evento.id)}`;
            }


            /* BOLINHA */

            const dot = document.createElement('span');

            dot.className = 'calendar-event-dot';


            /* TEXTO */

            const copy = document.createElement('div');

            copy.className = 'calendar-event-copy';


            const titulo = document.createElement('strong');

            titulo.textContent =
                evento.titulo ||
                evento.id ||
                'Processo';


            const detalhes = document.createElement('span');

            const partesDetalhes = [];

            if (evento.unidade) {
                partesDetalhes.push(evento.unidade);
            }

            if (evento.concessionaria) {
                partesDetalhes.push(evento.concessionaria);
            }

            detalhes.textContent = partesDetalhes.join(' • ');


            copy.appendChild(titulo);
            copy.appendChild(detalhes);


            /* TIPO */

            const tipo = document.createElement('span');

            tipo.className = 'calendar-event-type';

            tipo.textContent =
                evento.tipo_agenda === 'MANUAL'
                    ? 'Compromisso'
                    : evento.tipo_agenda === 'RETORNO'
                        ? 'Retorno'
                        : 'Prazo';


            link.appendChild(dot);
            link.appendChild(copy);
            link.appendChild(tipo);

            eventsContainer.appendChild(link);
        });


        atualizarSelecaoDias();
    };


    /* ----------------------------------------------------------------------
       MARCA VISUALMENTE O DIA SELECIONADO
       ---------------------------------------------------------------------- */

    const atualizarSelecaoDias = () => {

        grid
            .querySelectorAll('.calendar-day')
            .forEach((botao) => {

                botao.classList.toggle(
                    'is-selected',
                    botao.dataset.date === dataSelecionada
                );
            });
    };


    /* ----------------------------------------------------------------------
       PROCURA O PRIMEIRO EVENTO DO MÊS
       ---------------------------------------------------------------------- */

    const primeiroEventoDoMes = (ano, mes) => {

        const prefixo = `${ano}-${pad(mes)}-`;

        const datas = Object.keys(eventosPorData)
            .filter((data) => data.startsWith(prefixo))
            .sort();

        return datas.length
            ? parseDate(datas[0])
            : null;
    };


    /* ----------------------------------------------------------------------
       RENDERIZA O CALENDÁRIO
       ---------------------------------------------------------------------- */

    const renderizarCalendario = () => {

        grid.innerHTML = '';

        monthLabel.textContent =
            `${meses[mesAtual - 1]} ${anoAtual}`;


        /*
         * JS:
         * 0 = domingo
         * 1 = segunda
         *
         * Transformamos para:
         * 0 = segunda
         * ...
         * 6 = domingo
         */
        const primeiroDiaSemana =
            new Date(
                anoAtual,
                mesAtual - 1,
                1
            ).getDay();

        const offset =
            primeiroDiaSemana === 0
                ? 6
                : primeiroDiaSemana - 1;


        const totalDias =
            new Date(
                anoAtual,
                mesAtual,
                0
            ).getDate();


        /* ESPAÇOS ANTES DO DIA 1 */

        for (let i = 0; i < offset; i++) {

            const vazio = document.createElement('span');

            vazio.className = 'calendar-day is-outside';

            grid.appendChild(vazio);
        }


        /* DIAS DO MÊS */

        for (let dia = 1; dia <= totalDias; dia++) {

            const chave = chaveData(
                anoAtual,
                mesAtual,
                dia
            );

            const eventos = eventosPorData[chave] ?? [];


            const botao = document.createElement('button');

            botao.type = 'button';
            botao.className = 'calendar-day';
            botao.dataset.date = chave;

            botao.setAttribute(
                'aria-label',
                formatarDataCompleta(
                    anoAtual,
                    mesAtual,
                    dia
                )
            );


            const numero = document.createElement('span');

            numero.textContent = dia;

            botao.appendChild(numero);


            /* HOJE */

            if (
                anoAtual === hoje.ano &&
                mesAtual === hoje.mes &&
                dia === hoje.dia
            ) {
                botao.classList.add('is-today');
            }


        /* POSSUI EVENTOS */

        if (eventos.length > 0) {

            botao.classList.add('has-event');

            /*
            * ALERTA DE PRAZO
            *
            * 2 dias = alerta vermelho
            * 1 dia  = alerta vermelho crítico
            * hoje   = alerta vermelho crítico
            *
            * Datas futuras com mais de 2 dias continuam
            * exatamente com o amarelo atual.
            */
            const diasRestantes = diasAteData(
                anoAtual,
                mesAtual,
                dia
            );

    if (diasRestantes >= 0 && diasRestantes <= 2) {

        botao.classList.add('is-deadline-alert');

        if (diasRestantes <= 1) {
            botao.classList.add('is-deadline-critical');
        }
    }

    const contador = document.createElement('span');

    contador.className = 'calendar-day-count';
    contador.textContent = eventos.length;

    botao.appendChild(contador);
}


            botao.addEventListener('click', () => {
                mostrarEventos(anoAtual, mesAtual, dia);
            });


            grid.appendChild(botao);
        }


       /* --------------------------------------------------------------
        ESTADO INICIAL DO MÊS
        -------------------------------------------------------------- */

        dataSelecionada = null;

        /*
        * No mês atual mostramos o dia de hoje.
        * Nos outros meses, nenhum dia começa selecionado.
        */
        if (
            anoAtual === hoje.ano &&
            mesAtual === hoje.mes
        ) {

            mostrarEventos(
                hoje.ano,
                hoje.mes,
                hoje.dia
            );

        } else {

            selectedTitle.textContent =
                `Selecione um dia de ${meses[mesAtual - 1]}`;

            selectedCount.textContent = '0';

            eventsContainer.innerHTML = '';

            const vazio = document.createElement('p');

            vazio.className = 'calendar-no-events';
            vazio.textContent =
                'Clique em uma data para visualizar os compromissos.';

            eventsContainer.appendChild(vazio);

            atualizarSelecaoDias();
        }
    };


    /* ----------------------------------------------------------------------
       TROCA DE MÊS
       ---------------------------------------------------------------------- */

    const mudarMes = (direcao) => {

        mesAtual += direcao;

        if (mesAtual < 1) {
            mesAtual = 12;
            anoAtual--;
        }

        if (mesAtual > 12) {
            mesAtual = 1;
            anoAtual++;
        }

        dataSelecionada = null;

        renderizarCalendario();
    };


    prevButton?.addEventListener(
        'click',
        () => mudarMes(-1)
    );

    nextButton?.addEventListener(
        'click',
        () => mudarMes(1)
    );


    /* ----------------------------------------------------------------------
       INICIALIZA
       ---------------------------------------------------------------------- */

    renderizarCalendario();

})();