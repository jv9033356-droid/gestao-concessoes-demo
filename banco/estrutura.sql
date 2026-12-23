SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS concessoes_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE concessoes_demo;

CREATE TABLE usuarios (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, usuario VARCHAR(100) NOT NULL UNIQUE, senha VARCHAR(255) NOT NULL);

-- ========== Comuns ==========
CREATE TABLE empresas (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, nome VARCHAR(150) NOT NULL, logo VARCHAR(255) NULL, ativo TINYINT NOT NULL DEFAULT 1);
CREATE TABLE unidades (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, nome VARCHAR(120) NOT NULL UNIQUE, ativo TINYINT NOT NULL DEFAULT 1);
CREATE TABLE concessionarias (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, nome VARCHAR(50) NOT NULL UNIQUE);

-- ========== Instalações ==========
CREATE TABLE instalacoes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, empresa_id INT UNSIGNED NOT NULL, unidade_id INT UNSIGNED NOT NULL,
    concessionaria VARCHAR(50) NOT NULL, numero_instalacao VARCHAR(60) NULL, identificacao VARCHAR(150) NULL,
    endereco VARCHAR(255) NULL, observacoes TEXT NULL, ativo TINYINT NOT NULL DEFAULT 1,
    UNIQUE KEY numero_unico (concessionaria, numero_instalacao),
    FOREIGN KEY (empresa_id) REFERENCES empresas(id), FOREIGN KEY (unidade_id) REFERENCES unidades(id)
);
CREATE TABLE central_empresa_documentos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, empresa_id INT UNSIGNED NOT NULL, instalacao_id INT UNSIGNED NULL,
    area VARCHAR(30) NOT NULL, titulo VARCHAR(180) NOT NULL, competencia CHAR(7) NULL, observacao VARCHAR(1000) NULL,
    nome_original VARCHAR(255) NOT NULL, nome_armazenado VARCHAR(100) NOT NULL, mime_tipo VARCHAR(80) NOT NULL,
    tamanho_bytes INT UNSIGNED NOT NULL, criado_por VARCHAR(100) NULL, criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (empresa_id) REFERENCES empresas(id), FOREIGN KEY (instalacao_id) REFERENCES instalacoes(id)
);

-- ========== Processos ==========
CREATE TABLE processos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(20) NOT NULL UNIQUE, empresa_id INT UNSIGNED NOT NULL,
    concessionaria_id INT UNSIGNED NOT NULL, unidade_id INT UNSIGNED NOT NULL, instalacao_id INT UNSIGNED NULL,
    numero_instalacao VARCHAR(60) NULL, titulo VARCHAR(160) NOT NULL, tipo VARCHAR(100) NOT NULL,
    data_abertura DATE NOT NULL, prazo DATE NULL, status VARCHAR(40) NOT NULL DEFAULT 'ABERTO',
    responsavel VARCHAR(120) NOT NULL, motivo TEXT NOT NULL, observacoes TEXT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (empresa_id) REFERENCES empresas(id), FOREIGN KEY (concessionaria_id) REFERENCES concessionarias(id),
    FOREIGN KEY (unidade_id) REFERENCES unidades(id), FOREIGN KEY (instalacao_id) REFERENCES instalacoes(id)
);
CREATE TABLE processo_protocolos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, processo_id INT UNSIGNED NOT NULL, numero VARCHAR(100) NULL, observacao TEXT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (processo_id) REFERENCES processos(id)
);
CREATE TABLE processo_documentos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, processo_id INT UNSIGNED NOT NULL, protocolo_id INT UNSIGNED NULL,
    categoria VARCHAR(20) NOT NULL, nome_original VARCHAR(255) NOT NULL, arquivo VARCHAR(255) NOT NULL, tamanho INT UNSIGNED NOT NULL,
    enviado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (processo_id) REFERENCES processos(id)
);
CREATE TABLE processo_movimentacoes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, processo_id INT UNSIGNED NOT NULL, tipo VARCHAR(40) NOT NULL, descricao TEXT NOT NULL,
    usuario VARCHAR(120) NULL, status_anterior VARCHAR(40) NULL, status_novo VARCHAR(40) NULL, data_retorno DATE NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (processo_id) REFERENCES processos(id)
);
CREATE TABLE google_calendar_eventos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, processo_id INT UNSIGNED NOT NULL, movimentacao_id INT UNSIGNED NULL,
    origem VARCHAR(20) NOT NULL, google_event_id VARCHAR(255) NOT NULL, data_evento DATE NOT NULL,
    sync_status VARCHAR(20) NOT NULL, sincronizado_em DATETIME NULL, FOREIGN KEY (processo_id) REFERENCES processos(id)
);
CREATE TABLE agenda_compromissos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, data_compromisso DATE NOT NULL, descricao TEXT NOT NULL, criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ========== Links de internet ==========
CREATE TABLE links_internet (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, empresa_id INT UNSIGNED NOT NULL, unidade_id INT UNSIGNED NULL,
    endereco VARCHAR(200) NULL, operadora VARCHAR(80) NOT NULL, situacao VARCHAR(20) NOT NULL DEFAULT 'ATIVO',
    velocidade_mega INT UNSIGNED NULL, valor_mensal DECIMAL(10,2) NULL, inicio_contrato DATE NULL, carencia_meses INT UNSIGNED NULL,
    suporte_telefone VARCHAR(40) NULL, observacoes TEXT NULL, criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (empresa_id) REFERENCES empresas(id), FOREIGN KEY (unidade_id) REFERENCES unidades(id)
);
CREATE TABLE links_chamados (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, link_id INT UNSIGNED NOT NULL, protocolo VARCHAR(100) NULL, motivo VARCHAR(30) NOT NULL,
    descricao TEXT NOT NULL, aberto_em DATETIME NOT NULL, prazo DATE NULL, status VARCHAR(30) NOT NULL DEFAULT 'ABERTO',
    responsavel VARCHAR(120) NULL, resolvido_em DATETIME NULL, atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (link_id) REFERENCES links_internet(id)
);
CREATE TABLE links_chamado_movimentacoes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, chamado_id INT UNSIGNED NOT NULL, descricao TEXT NOT NULL, status_anterior VARCHAR(30) NULL,
    status_novo VARCHAR(30) NOT NULL, usuario VARCHAR(120) NULL, criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (chamado_id) REFERENCES links_chamados(id)
);
