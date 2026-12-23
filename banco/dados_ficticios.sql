-- Dados 100% fictícios. As datas são relativas ao dia em que o arquivo é carregado.
SET NAMES utf8mb4;
SET time_zone = '-03:00';
USE concessoes_demo;

-- Senha de demonstração: demo1234
INSERT INTO usuarios (usuario, senha) VALUES ('demo', '$2y$10$hM2P.udVQy1nrAzb6FLv/uYaZL29Z.JBfoxnjQy8wicUzzyWpqDgG');

INSERT INTO empresas (id, nome, logo) VALUES
(1, 'EMPRESA A', 'assets/img/empresas/empresa-a.svg'), (2, 'EMPRESA B', 'assets/img/empresas/empresa-b.svg'),
(3, 'EMPRESA C', 'assets/img/empresas/empresa-c.svg'), (4, 'EMPRESA D', 'assets/img/empresas/empresa-d.svg');
INSERT INTO unidades (id, nome) VALUES (1, 'Rua Exemplo, 100'), (2, 'Rua Exemplo, 200'), (3, 'Avenida Modelo, 50'), (4, 'Avenida Modelo, 80 - Loja 2'), (5, 'Rodovia Demo, km 10'), (6, 'Travessa Teste, 7');
INSERT INTO concessionarias (id, nome) VALUES (1, 'ENERGIA'), (2, 'SANEAMENTO');

INSERT INTO instalacoes (id, empresa_id, unidade_id, concessionaria, numero_instalacao, identificacao, endereco) VALUES
(1, 1, 1, 'ENERGIA', '000000001', 'Relógio principal', 'Rua Exemplo, 100'), (2, 1, 1, 'SANEAMENTO', '000000002', 'Hidrômetro 1', 'Rua Exemplo, 100'),
(3, 1, 4, 'ENERGIA', '000000003', 'Loja 2', 'Avenida Modelo, 80 - Loja 2'), (4, 2, 2, 'ENERGIA', '000000004', 'Galpão', 'Rua Exemplo, 200'),
(5, 2, 3, 'SANEAMENTO', '000000005', 'Hidrômetro do pátio', 'Avenida Modelo, 50'), (6, 3, 5, 'ENERGIA', '000000006', 'Depósito', 'Rodovia Demo, km 10'),
(7, 4, 6, 'ENERGIA', '000000007', 'Escritório', 'Travessa Teste, 7');

INSERT INTO processos (id, codigo, empresa_id, concessionaria_id, unidade_id, instalacao_id, numero_instalacao, titulo, tipo, data_abertura, prazo, status, responsavel, motivo, criado_em) VALUES
(1, 'PROC-000001', 1, 1, 1, 1, '000000001', 'Aumento de carga', 'Aumento de carga', CURDATE() - INTERVAL 40 DAY, CURDATE() + INTERVAL 3 DAY, 'EM_ANDAMENTO', 'Responsável 1', 'Ampliação da rede interna.', NOW() - INTERVAL 40 DAY),
(2, 'PROC-000002', 1, 2, 1, 2, '000000002', 'Revisão de fatura', 'Contestação', CURDATE() - INTERVAL 32 DAY, CURDATE() - INTERVAL 5 DAY, 'CONCLUIDO', 'Responsável 2', 'Consumo acima da média.', NOW() - INTERVAL 32 DAY),
(3, 'PROC-000003', 1, 1, 4, 3, '000000003', 'Troca de titularidade', 'Titularidade', CURDATE() - INTERVAL 21 DAY, CURDATE() + INTERVAL 9 DAY, 'AGUARDANDO_CONCESSIONARIA', 'Responsável 1', 'Mudança de empresa no endereço.', NOW() - INTERVAL 21 DAY),
(4, 'PROC-000004', 2, 1, 2, 4, '000000004', 'Substituição de medidor', 'Manutenção', CURDATE() - INTERVAL 18 DAY, CURDATE() + INTERVAL 1 DAY, 'PENDENTE', 'Responsável 3', 'Medidor com falha de leitura.', NOW() - INTERVAL 18 DAY),
(5, 'PROC-000005', 2, 2, 3, 5, '000000005', 'Vazamento na entrada', 'Manutenção', CURDATE() - INTERVAL 12 DAY, NULL, 'PARADO', 'Responsável 2', 'Vazamento antes do hidrômetro.', NOW() - INTERVAL 12 DAY),
(6, 'PROC-000006', 3, 1, 5, 6, '000000006', 'Ligação nova', 'Ligação nova', CURDATE() - INTERVAL 8 DAY, CURDATE() + INTERVAL 14 DAY, 'ABERTO', 'Responsável 1', 'Novo depósito.', NOW() - INTERVAL 8 DAY),
(7, 'PROC-000007', 4, 1, 6, 7, '000000007', 'Segunda via de contrato', 'Documentação', CURDATE() - INTERVAL 5 DAY, CURDATE() + INTERVAL 6 DAY, 'EM_ANDAMENTO', 'Responsável 3', 'Documento para auditoria.', NOW() - INTERVAL 5 DAY),
(8, 'PROC-000008', 3, 1, 5, 6, '000000006', 'Laudo técnico', 'Documentação', CURDATE() - INTERVAL 28 DAY, NULL, 'CONCLUIDO', 'Responsável 2', 'Exigência da concessionária.', NOW() - INTERVAL 28 DAY);
INSERT INTO processo_protocolos (processo_id, numero, observacao) SELECT id, CONCAT('DEMO-', LPAD(id, 5, '0')), 'Protocolo de exemplo.' FROM processos;
INSERT INTO processo_movimentacoes (processo_id, tipo, descricao, usuario, status_novo, criado_em) SELECT id, 'CRIACAO', 'Processo criado. Status inicial: Aberto.', responsavel, 'ABERTO', criado_em FROM processos;
INSERT INTO processo_movimentacoes (processo_id, tipo, descricao, usuario, status_anterior, status_novo, data_retorno, criado_em) VALUES
(1, 'CONTATO_CONCESSIONARIA', 'Projeto enviado para análise.', 'demo', NULL, NULL, CURDATE() + INTERVAL 2 DAY, NOW() - INTERVAL 3 DAY),
(3, 'ALTERACAO_STATUS', 'Status alterado de Aberto para Aguardando concessionária. Motivo: documentos entregues.', 'demo', 'ABERTO', 'AGUARDANDO_CONCESSIONARIA', NULL, NOW() - INTERVAL 2 DAY),
(4, 'ATENDIMENTO_PRESENCIAL', 'Visita técnica agendada.', 'demo', NULL, NULL, CURDATE() + INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY),
(7, 'DOCUMENTO', 'Solicitação registrada no atendimento.', 'demo', NULL, NULL, NULL, NOW() - INTERVAL 4 HOUR);
INSERT INTO agenda_compromissos (data_compromisso, descricao) VALUES (CURDATE(), 'Conferir faturas do mês'), (CURDATE() + INTERVAL 4 DAY, 'Reunião sobre renovação de contratos');

INSERT INTO links_internet (id, empresa_id, unidade_id, endereco, operadora, situacao, velocidade_mega, valor_mensal, inicio_contrato, carencia_meses, suporte_telefone) VALUES
(1, 1, 1, 'Rua Exemplo, 100', 'Operadora Alfa', 'ATIVO', 700, 120.00, CURDATE() - INTERVAL 14 MONTH, 12, '(00) 0000-0001'),
(2, 1, 1, 'Rua Exemplo, 100', 'Delta Fibra', 'ATIVO', 1000, 890.00, CURDATE() - INTERVAL 5 MONTH, 24, '(00) 0000-0002'),
(3, 1, 4, 'Avenida Modelo, 80 - Loja 2', 'Operadora Beta', 'ATIVO', 500, 450.00, CURDATE() - INTERVAL 11 MONTH, 12, '(00) 0000-0003'),
(4, 2, 2, 'Rua Exemplo, 200', 'Operadora Gama', 'ATIVO', 600, 110.00, CURDATE() - INTERVAL 8 MONTH, 12, '(00) 0000-0004'),
(5, 2, 3, 'Avenida Modelo, 50', 'Delta Rádio', 'SUSPENSO', 50, 200.00, NULL, NULL, '(00) 0000-0002'),
(6, 3, 5, 'Rodovia Demo, km 10', 'Órbita Satélite', 'ATIVO', 220, 520.00, CURDATE() - INTERVAL 2 MONTH, 12, '(00) 0000-0005'),
(7, 4, 6, 'Travessa Teste, 7', 'Operadora Alfa', 'EM_INSTALACAO', 500, 99.00, NULL, NULL, '(00) 0000-0001');
INSERT INTO links_chamados (id, link_id, protocolo, motivo, descricao, aberto_em, prazo, status, responsavel, resolvido_em) VALUES
(1, 2, 'DEMO-L001', 'INSTABILIDADE', 'Quedas rápidas durante a tarde.', NOW() - INTERVAL 1 DAY, CURDATE() + INTERVAL 1 DAY, 'EM_ATENDIMENTO', 'Responsável 1', NULL),
(2, 3, 'DEMO-L002', 'SEM_CONEXAO', 'Link fora do ar.', NOW() - INTERVAL 20 DAY, NULL, 'RESOLVIDO', 'Responsável 3', NOW() - INTERVAL 19 DAY);
INSERT INTO links_chamado_movimentacoes (chamado_id, descricao, status_anterior, status_novo, usuario, criado_em) VALUES
(1, 'Chamado aberto.', NULL, 'ABERTO', 'demo', NOW() - INTERVAL 1 DAY), (1, 'Operadora fez teste remoto.', 'ABERTO', 'EM_ATENDIMENTO', 'demo', NOW() - INTERVAL 6 HOUR),
(2, 'Chamado aberto.', NULL, 'ABERTO', 'demo', NOW() - INTERVAL 20 DAY), (2, 'Cabo trocado, link normalizado.', 'ABERTO', 'RESOLVIDO', 'demo', NOW() - INTERVAL 19 DAY);
