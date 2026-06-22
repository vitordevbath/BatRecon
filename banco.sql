DROP DATABASE IF EXISTS redscope_db;
CREATE DATABASE redscope_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE redscope_db;

CREATE TABLE clientes (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nome        VARCHAR(100) NOT NULL,
    empresa     VARCHAR(100) NOT NULL,
    email       VARCHAR(100) NOT NULL,
    telefone    VARCHAR(20),
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE servicos (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    nome          VARCHAR(100) NOT NULL,
    categoria     ENUM('Rede','Web','Mobile','Social Engineering','Cloud') NOT NULL,
    descricao     TEXT,
    preco         DECIMAL(10,2) NOT NULL,
    duracao_dias  INT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE contratos (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id    INT NOT NULL,
    data_inicio   DATE NOT NULL,
    status        ENUM('Ativo','Concluído','Cancelado') NOT NULL DEFAULT 'Ativo',
    desconto_pct  DECIMAL(5,2) NOT NULL DEFAULT 0,
    observacoes   TEXT,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_contratos_cliente
        FOREIGN KEY (cliente_id) REFERENCES clientes(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE contrato_servicos (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    contrato_id   INT NOT NULL,
    servico_id    INT NOT NULL,
    quantidade    INT NOT NULL DEFAULT 1,
    CONSTRAINT fk_cs_contrato
        FOREIGN KEY (contrato_id) REFERENCES contratos(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_cs_servico
        FOREIGN KEY (servico_id) REFERENCES servicos(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    UNIQUE KEY uq_contrato_servico (contrato_id, servico_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO clientes (nome, empresa, email, telefone) VALUES
('Ricardo Almeida',  'Banco Meridian',      'ricardo.almeida@meridian.com.br', '(11) 3344-5566'),
('Fernanda Costa',   'TechVarejo SA',       'fernanda.costa@techvarejo.com.br', '(21) 2233-4455'),
('Marcos Oliveira',  'LogiBrasil Transportes','marcos.oliveira@logibrasil.com.br','(31) 4455-6677'),
('Patricia Souza',   'SaudeMais Operadora', 'patricia.souza@saudemais.com.br',  '(41) 5566-7788'),
('Bruno Carvalho',   'EnergiaSul Distribuidora','bruno.carvalho@energiasul.com.br','(51) 6677-8899');

INSERT INTO servicos (nome, categoria, descricao, preco, duracao_dias) VALUES
('Pentest Web App',            'Web',                'Teste de invasão completo em aplicações web (OWASP Top 10, lógica de negócio e autenticação).', 3500.00, 10),
('Pentest de Rede Interna',    'Rede',               'Avaliação de segurança da rede corporativa interna, movimentação lateral e escalonamento de privilégios.', 5000.00, 14),
('Pentest de Rede Externa',    'Rede',               'Análise do perímetro exposto à internet: serviços públicos, VPNs e superfície de ataque.', 4200.00, 9),
('Phishing Simulation',        'Social Engineering', 'Campanha controlada de phishing para medir a maturidade e conscientização dos colaboradores.', 1200.00, 5),
('Pentest Mobile (Android/iOS)','Mobile',            'Análise estática e dinâmica de aplicativos móveis, armazenamento inseguro e comunicação com APIs.', 3800.00, 12),
('Auditoria de Cloud (AWS/Azure)','Cloud',           'Revisão de configurações de nuvem, IAM, buckets, redes e conformidade com benchmarks CIS.', 4500.00, 8),
('Red Team Operation',         'Social Engineering', 'Operação adversária realista combinando engenharia social, intrusão física e exploração técnica.', 9800.00, 30),
('Revisão de Código Seguro',   'Web',                'Análise de código-fonte em busca de vulnerabilidades (SAST) e más práticas de segurança.', 2800.00, 7);

INSERT INTO contratos (cliente_id, data_inicio, status, desconto_pct, observacoes) VALUES
(1, '2026-01-15', 'Ativo',     10.00, 'Contrato anual com renovação automática. Janela de testes fora do horário comercial.'),
(2, '2025-11-03', 'Concluído',  5.00, 'Relatório entregue e validado pela equipe de TI do cliente.'),
(3, '2026-03-20', 'Ativo',      0.00, 'Foco em logística e sistemas de rastreamento de frota.'),
(4, '2025-09-10', 'Cancelado', 15.00, 'Cancelado a pedido do cliente por reestruturação interna.');

INSERT INTO contrato_servicos (contrato_id, servico_id, quantidade) VALUES
(1, 1, 1),
(1, 2, 1),
(1, 4, 2);

INSERT INTO contrato_servicos (contrato_id, servico_id, quantidade) VALUES
(2, 1, 1),
(2, 5, 1);

INSERT INTO contrato_servicos (contrato_id, servico_id, quantidade) VALUES
(3, 3, 1),
(3, 6, 1),
(3, 8, 1);

INSERT INTO contrato_servicos (contrato_id, servico_id, quantidade) VALUES
(4, 7, 1),
(4, 4, 3);

CREATE TABLE usuarios (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nome        VARCHAR(100) NOT NULL,
    email       VARCHAR(100) NOT NULL UNIQUE,
    senha       VARCHAR(255) NOT NULL,
    perfil      ENUM('admin','cliente_ativo','visitante') NOT NULL,
    cliente_id  INT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_usuarios_cliente
        FOREIGN KEY (cliente_id) REFERENCES clientes(id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE chamados (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id  INT NOT NULL,
    assunto     VARCHAR(200) NOT NULL,
    mensagem    TEXT NOT NULL,
    status      ENUM('Aberto','Em andamento','Fechado') NOT NULL DEFAULT 'Aberto',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_chamados_cliente
        FOREIGN KEY (cliente_id) REFERENCES clientes(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE demandas (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    nome          VARCHAR(100) NOT NULL,
    empresa       VARCHAR(100),
    email         VARCHAR(100) NOT NULL,
    tipo_servico  VARCHAR(100) NOT NULL,
    descricao     TEXT NOT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO usuarios (nome, email, senha, perfil, cliente_id) VALUES
('Admin BatRecon',  'admin@batrecon.local',
    '$2y$10$pPlbi3Vk1La78ORKf9XeiuwoGex9Pbxlxi.xiVTNZ9A3taoLXpcSe', 'admin',         NULL),
('Cliente Ativo',   'cliente@batrecon.local',
    '$2y$10$/OagRlKyuDnHIxXkKOl.VuI0Kaa5FEEnnISvHK.xAdXCf8aMeT7gC', 'cliente_ativo', 1),
('Visitante',       'visitante@batrecon.local',
    '$2y$10$6B6Yvmut3ZgUx2cRAQ6rr.yOZsjw7aCzxM1kUPT9yL1IxuuGnU/KC', 'visitante',     NULL);
