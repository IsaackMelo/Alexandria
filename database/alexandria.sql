-- =====================================================================
--  Alexandria — banco de dados (MySQL 8 / MariaDB 10.4+)
--
--  Parte 1: as 15 tabelas do MER (MER.jpeg), com o atributo `email`
--           acrescentado em `conta`.
--  Parte 2: tabelas novas que o site precisa e o MER não tem
--           (marcadas com [EXTRA]).
--  Os dados iniciais ficam em database/dados_iniciais.sql.
--
--  Como usar (XAMPP):
--    mysql -u root < database/alexandria.sql
--    mysql -u root alexandria_db < database/dados_iniciais.sql
--  ou importe os dois arquivos, nessa ordem, pelo phpMyAdmin.
-- =====================================================================

DROP DATABASE IF EXISTS alexandria_db;
CREATE DATABASE alexandria_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE alexandria_db;

-- =====================================================================
--  PARTE 1 — ENTIDADES DO MER
-- =====================================================================

-- ---------------------------------------------------------------------
-- conta (aluno ou administrador) — `email` acrescentado ao MER
-- ---------------------------------------------------------------------
CREATE TABLE conta (
    id_conta              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    nome                  VARCHAR(120)  NOT NULL,
    email                 VARCHAR(160)  NOT NULL,
    tipo_conta            ENUM('USER','ADM') NOT NULL DEFAULT 'USER',
    questoes_respondidas  INT UNSIGNED  NOT NULL DEFAULT 0,
    membro_desde          DATE          NOT NULL DEFAULT (CURRENT_DATE),
    senha                 VARCHAR(255)  NOT NULL,              -- hash bcrypt (password_hash)
    data_nasc             DATE              NULL,
    telefone              VARCHAR(20)       NULL,
    -- [EXTRA] campos usados pelo site e pela API
    simulados_realizados  INT UNSIGNED  NOT NULL DEFAULT 0,
    aceite_termos_em      DATETIME          NULL,
    versao_termos         VARCHAR(20)       NULL,
    maioridade_declarada_em DATETIME        NULL,
    aceita_promocoes_em   DATETIME          NULL,              -- consentimento (LGPD) para receber ofertas; NULL = não aceitou
    reset_token           VARCHAR(64)       NULL,
    reset_expira          DATETIME          NULL,
    PRIMARY KEY (id_conta),
    UNIQUE KEY uq_conta_email (email)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- acervo (instituição que aplica as provas: FGV, FUVEST, ENEM…)
-- ---------------------------------------------------------------------
CREATE TABLE acervo (
    id_acervo         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    logo_acervo       VARCHAR(255)      NULL,
    site_acervo       VARCHAR(255)      NULL,
    nome_acervo       VARCHAR(160)  NOT NULL,                  -- nome completo
    sigla_acervo      VARCHAR(30)   NOT NULL,
    descricao_acervo  TEXT              NULL,
    -- [EXTRA]
    slug_acervo       VARCHAR(40)   NOT NULL,
    tipo_acervo       ENUM('vestibular','concurso') NOT NULL DEFAULT 'vestibular',
    PRIMARY KEY (id_acervo),
    UNIQUE KEY uq_acervo_slug (slug_acervo)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- banca (organizadora citada nas questões)
-- ---------------------------------------------------------------------
CREATE TABLE banca (
    id_banca         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    nome_banca       VARCHAR(160)  NOT NULL,
    sigla_banca      VARCHAR(30)   NOT NULL,
    tipo_banca       ENUM('vestibular','concurso') NOT NULL DEFAULT 'vestibular',
    descricao_banca  TEXT              NULL,
    PRIMARY KEY (id_banca),
    UNIQUE KEY uq_banca_sigla (sigla_banca)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- curso (criado por uma conta ADM: fk_conta_id_conta)
-- ---------------------------------------------------------------------
CREATE TABLE curso (
    id_curso          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    titulo_curso      VARCHAR(160)  NOT NULL,
    aula_curso        INT UNSIGNED  NOT NULL DEFAULT 0,        -- quantidade de aulas
    imagem_curso      VARCHAR(255)      NULL,
    categoria_curso   VARCHAR(80)       NULL,
    carga_horaria     VARCHAR(20)       NULL,
    nivel_curso       ENUM('basico','intermediario','avancado') NOT NULL DEFAULT 'basico',
    status_curso      ENUM('rascunho','publicado','arquivado')  NOT NULL DEFAULT 'publicado',
    professor_curso   VARCHAR(120)      NULL,
    descricao_curso   TEXT              NULL,
    fk_conta_id_conta INT UNSIGNED      NULL,
    -- [EXTRA]
    slug_curso        VARCHAR(80)   NOT NULL,
    tags_curso        TEXT              NULL,                  -- JSON: ["Getúlio Vargas", ...]
    PRIMARY KEY (id_curso),
    UNIQUE KEY uq_curso_slug (slug_curso),
    CONSTRAINT fk_curso_conta FOREIGN KEY (fk_conta_id_conta)
        REFERENCES conta (id_conta) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- modulo (um curso tem 1..n módulos)
-- ---------------------------------------------------------------------
CREATE TABLE modulo (
    id_modulo         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    titulo_modulo     VARCHAR(160)  NOT NULL,
    descricao_modulo  TEXT              NULL,
    ordem_modulo      INT UNSIGNED  NOT NULL DEFAULT 1,
    fk_curso_id_curso INT UNSIGNED  NOT NULL,
    -- [EXTRA]
    subtitulo_modulo  VARCHAR(80)       NULL,                  -- ex.: "(1930 - 1945)"
    PRIMARY KEY (id_modulo),
    CONSTRAINT fk_modulo_curso FOREIGN KEY (fk_curso_id_curso)
        REFERENCES curso (id_curso) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- conteudo (aula em texto ou em vídeo)
-- ---------------------------------------------------------------------
CREATE TABLE conteudo (
    id_conteudo        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    resumo_conteudo    TEXT              NULL,
    assunto_conteudo   VARCHAR(160)      NULL,
    titulo_conteudo    VARCHAR(160)  NOT NULL,
    tipo_conteudo      ENUM('texto','video') NOT NULL DEFAULT 'texto',
    duracao_conteudo   VARCHAR(20)       NULL,                 -- ex.: "11 min"
    alt_imagem         VARCHAR(255)      NULL,
    ordem_conteudo     INT UNSIGNED  NOT NULL DEFAULT 1,
    -- [EXTRA]
    subtitulo_conteudo VARCHAR(80)       NULL,
    imagem_conteudo    VARCHAR(255)      NULL,
    video_url          VARCHAR(255)      NULL,
    status_conteudo    ENUM('publicado','rascunho') NOT NULL DEFAULT 'publicado',
    PRIMARY KEY (id_conteudo)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- contam (curso N:N conteudo)
-- ---------------------------------------------------------------------
CREATE TABLE contam (
    fk_conteudo_id_conteudo INT UNSIGNED NOT NULL,
    fk_curso_id_curso       INT UNSIGNED NOT NULL,
    PRIMARY KEY (fk_conteudo_id_conteudo, fk_curso_id_curso),
    CONSTRAINT fk_contam_conteudo FOREIGN KEY (fk_conteudo_id_conteudo)
        REFERENCES conteudo (id_conteudo) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_contam_curso FOREIGN KEY (fk_curso_id_curso)
        REFERENCES curso (id_curso) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- material_apoio (PDF, Word… oferecidos no curso)
-- ---------------------------------------------------------------------
CREATE TABLE material_apoio (
    id_material       INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    nome_material     VARCHAR(160)  NOT NULL,
    tipo_material     VARCHAR(20)       NULL,                  -- PDF, Word…
    tamanho_ficheiro  VARCHAR(20)       NULL,                  -- ex.: "120 KB"
    arquivo_material  VARCHAR(255)      NULL,                  -- caminho do arquivo
    PRIMARY KEY (id_material)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- disponibiliza (curso N:N material_apoio)
-- ---------------------------------------------------------------------
CREATE TABLE disponibiliza (
    fk_material_apoio_id_material INT UNSIGNED NOT NULL,
    fk_curso_id_curso             INT UNSIGNED NOT NULL,
    PRIMARY KEY (fk_material_apoio_id_material, fk_curso_id_curso),
    CONSTRAINT fk_disp_material FOREIGN KEY (fk_material_apoio_id_material)
        REFERENCES material_apoio (id_material) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_disp_curso FOREIGN KEY (fk_curso_id_curso)
        REFERENCES curso (id_curso) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- lista_exercicios
-- ---------------------------------------------------------------------
CREATE TABLE lista_exercicios (
    id_lista        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    ordem_lista     INT UNSIGNED  NOT NULL DEFAULT 1,
    titulo_lista    VARCHAR(160)  NOT NULL,
    -- [EXTRA]
    descricao_lista VARCHAR(255)      NULL,
    status_lista    ENUM('publicado','rascunho') NOT NULL DEFAULT 'publicado',
    PRIMARY KEY (id_lista)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- inclui (curso N:N lista_exercicios)
-- ---------------------------------------------------------------------
CREATE TABLE inclui (
    fk_curso_id_curso          INT UNSIGNED NOT NULL,
    fk_lista_exercicios_id_lista INT UNSIGNED NOT NULL,
    PRIMARY KEY (fk_curso_id_curso, fk_lista_exercicios_id_lista),
    CONSTRAINT fk_inclui_curso FOREIGN KEY (fk_curso_id_curso)
        REFERENCES curso (id_curso) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_inclui_lista FOREIGN KEY (fk_lista_exercicios_id_lista)
        REFERENCES lista_exercicios (id_lista) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- prova (simulado do acervo)
--   No MER o atributo aparece como "frase_prova" e "versao_prova" aparece
--   duas vezes; aqui ficaram fase_prova (Fase 1, Fase 2, Única) e versao_prova.
-- ---------------------------------------------------------------------
CREATE TABLE prova (
    id_prova            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    link_prova          VARCHAR(255)      NULL,
    fase_prova          VARCHAR(40)       NULL,
    dificuldade_prova   ENUM('Facil','Medio','Dificil') NOT NULL DEFAULT 'Medio',
    titulo_prova        VARCHAR(200)  NOT NULL,
    versao_prova        VARCHAR(40)       NULL,
    ano_prova           SMALLINT UNSIGNED NULL,
    status_prova        ENUM('publicado','rascunho') NOT NULL DEFAULT 'publicado',   -- [EXTRA]
    fk_acervo_id_acervo INT UNSIGNED  NOT NULL,
    PRIMARY KEY (id_prova),
    CONSTRAINT fk_prova_acervo FOREIGN KEY (fk_acervo_id_acervo)
        REFERENCES acervo (id_acervo) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- questao
--   fk_lista_exercicios_id_lista / fk_prova_id_prova (do MER) guardam a
--   lista ou prova de ORIGEM da questão. Como uma mesma questão aparece em
--   várias listas e provas, a participação completa (com ordem) fica nas
--   tabelas [EXTRA] lista_questao e prova_questao.
-- ---------------------------------------------------------------------
CREATE TABLE questao (
    id_questao           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    tipo_questao         ENUM('alternativa','dissertativo') NOT NULL DEFAULT 'alternativa',
    dificuldade_questao  ENUM('facil','medio','dificil')    NOT NULL DEFAULT 'medio',
    referencia           VARCHAR(255)      NULL,
    enunciado_questao    TEXT          NOT NULL,
    explicacao           TEXT              NULL,
    assunto_questao      VARCHAR(120)      NULL,
    ano_questao          SMALLINT UNSIGNED NULL,
    numero_questao       INT UNSIGNED      NULL,
    fk_lista_exercicios_id_lista INT UNSIGNED NULL,
    fk_prova_id_prova    INT UNSIGNED      NULL,
    fk_banca_id_banca    INT UNSIGNED      NULL,
    -- [EXTRA]
    fonte_questao        VARCHAR(120)      NULL,               -- ex.: "FUVEST 2021"
    inedita              TINYINT(1)    NOT NULL DEFAULT 1,
    resposta_esperada    TEXT              NULL,               -- só dissertativas
    imagem_questao       VARCHAR(255)      NULL,
    no_banco             TINYINT(1)    NOT NULL DEFAULT 1,     -- aparece no Banco de questões
    fk_curso_id_curso    INT UNSIGNED      NULL,
    status_questao       ENUM('publicado','rascunho') NOT NULL DEFAULT 'publicado',
    PRIMARY KEY (id_questao),
    CONSTRAINT fk_questao_lista FOREIGN KEY (fk_lista_exercicios_id_lista)
        REFERENCES lista_exercicios (id_lista) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_questao_prova FOREIGN KEY (fk_prova_id_prova)
        REFERENCES prova (id_prova) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_questao_banca FOREIGN KEY (fk_banca_id_banca)
        REFERENCES banca (id_banca) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_questao_curso FOREIGN KEY (fk_curso_id_curso)
        REFERENCES curso (id_curso) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- artigo
-- ---------------------------------------------------------------------
CREATE TABLE artigo (
    id_artigo        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    resumo_artigo    TEXT              NULL,
    titulo_artigo    VARCHAR(200)  NOT NULL,
    imagem_capa      VARCHAR(255)      NULL,
    conteudo_artigo  MEDIUMTEXT        NULL,                   -- HTML (sanitizado na exibição)
    autor_artigo     VARCHAR(120)      NULL,
    tempo_leitura    VARCHAR(20)       NULL,
    data_publicacao  DATE              NULL,
    -- [EXTRA]
    categoria_artigo VARCHAR(80)       NULL,
    tags_artigo      TEXT              NULL,                   -- JSON
    status_artigo    ENUM('publicado','rascunho') NOT NULL DEFAULT 'publicado',
    exclusivo_artigo TINYINT(1)    NOT NULL DEFAULT 0,        -- 1 = texto completo só para assinantes (Avançado ou Premium)
    PRIMARY KEY (id_artigo)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- conta_artigo (conta N:N artigo — artigos lidos/salvos pela conta)
--   No MER esta associação não tem nome.
-- ---------------------------------------------------------------------
CREATE TABLE conta_artigo (
    fk_artigo_id_artigo INT UNSIGNED NOT NULL,
    fk_conta_id_conta   INT UNSIGNED NOT NULL,
    lido_em             DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,   -- [EXTRA]
    PRIMARY KEY (fk_artigo_id_artigo, fk_conta_id_conta),
    CONSTRAINT fk_ca_artigo FOREIGN KEY (fk_artigo_id_artigo)
        REFERENCES artigo (id_artigo) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_ca_conta FOREIGN KEY (fk_conta_id_conta)
        REFERENCES conta (id_conta) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
--  PARTE 2 — TABELAS EXTRAS
-- =====================================================================

-- [EXTRA] plano — catálogo de planos (Básico, Avançado, Premium)
CREATE TABLE plano (
    id_plano         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    slug             VARCHAR(30)   NOT NULL,
    nome_plano       VARCHAR(60)   NOT NULL,
    nome_curto       VARCHAR(30)   NOT NULL,
    preco            DECIMAL(8,2)  NOT NULL,
    nivel            TINYINT UNSIGNED NOT NULL,
    descricao_plano  TEXT              NULL,                   -- JSON: lista de benefícios
    PRIMARY KEY (id_plano),
    UNIQUE KEY uq_plano_slug (slug)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- pagamento_plano (do MER) — cada compra de plano de uma conta.
--   As colunas slug/preco/nome_plano/descricao_plano/nivel do MER ficam
--   como "foto" do plano no momento da compra; id_plano aponta para o
--   catálogo (tabela plano). O plano ativo da conta é o pagamento
--   aprovado mais recente que já começou.
-- ---------------------------------------------------------------------
CREATE TABLE pagamento_plano (
    id_pagamento      INT UNSIGNED  NOT NULL AUTO_INCREMENT,   -- "fk_pagamento" no MER
    metodo_pagamento  ENUM('cartao','pix','boleto') NOT NULL,
    valor             DECIMAL(8,2)  NOT NULL,
    data_inicio       DATE          NOT NULL,
    data_fim          DATE              NULL,
    status_pagamento  ENUM('pendente','aprovado','recusado','cancelado','reembolsado') NOT NULL DEFAULT 'pendente',
    plano_pago        VARCHAR(60)       NULL,
    fk_conta_id_conta INT UNSIGNED  NOT NULL,
    id_plano          INT UNSIGNED  NOT NULL,
    slug              VARCHAR(30)   NOT NULL,
    preco             DECIMAL(8,2)  NOT NULL,
    nome_plano        VARCHAR(60)   NOT NULL,
    descricao_plano   TEXT              NULL,
    nivel             TINYINT UNSIGNED NOT NULL,
    -- [EXTRA]
    numero_pedido     VARCHAR(40)       NULL,
    mp_order_id       VARCHAR(60)       NULL,                  -- id da order no Mercado Pago
    renovacao_automatica TINYINT(1) NOT NULL DEFAULT 1,
    criado_em         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_pagamento),
    UNIQUE KEY uq_pagamento_pedido (numero_pedido),
    KEY ix_pagamento_conta (fk_conta_id_conta, status_pagamento, data_inicio),
    CONSTRAINT fk_pag_conta FOREIGN KEY (fk_conta_id_conta)
        REFERENCES conta (id_conta) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_pag_plano FOREIGN KEY (id_plano)
        REFERENCES plano (id_plano) ON UPDATE CASCADE
) ENGINE=InnoDB;

-- [EXTRA] alternativa — alternativas de cada questão objetiva
CREATE TABLE alternativa (
    id_alternativa        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    fk_questao_id_questao INT UNSIGNED NOT NULL,
    letra                 CHAR(1)      NOT NULL,               -- A, B, C…
    texto_alternativa     TEXT         NOT NULL,
    correta               TINYINT(1)   NOT NULL DEFAULT 0,
    PRIMARY KEY (id_alternativa),
    UNIQUE KEY uq_alternativa_letra (fk_questao_id_questao, letra),
    CONSTRAINT fk_alt_questao FOREIGN KEY (fk_questao_id_questao)
        REFERENCES questao (id_questao) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- [EXTRA] lista_questao — questões de cada lista, em ordem
CREATE TABLE lista_questao (
    fk_lista_exercicios_id_lista INT UNSIGNED NOT NULL,
    fk_questao_id_questao        INT UNSIGNED NOT NULL,
    ordem                        INT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (fk_lista_exercicios_id_lista, fk_questao_id_questao),
    CONSTRAINT fk_lq_lista FOREIGN KEY (fk_lista_exercicios_id_lista)
        REFERENCES lista_exercicios (id_lista) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_lq_questao FOREIGN KEY (fk_questao_id_questao)
        REFERENCES questao (id_questao) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- [EXTRA] prova_questao — questões de cada prova, em ordem
CREATE TABLE prova_questao (
    fk_prova_id_prova     INT UNSIGNED NOT NULL,
    fk_questao_id_questao INT UNSIGNED NOT NULL,
    ordem                 INT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (fk_prova_id_prova, fk_questao_id_questao),
    CONSTRAINT fk_pq_prova FOREIGN KEY (fk_prova_id_prova)
        REFERENCES prova (id_prova) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_pq_questao FOREIGN KEY (fk_questao_id_questao)
        REFERENCES questao (id_questao) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- [EXTRA] secao_conteudo — seções (título + parágrafos) das aulas em texto
CREATE TABLE secao_conteudo (
    id_secao                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    fk_conteudo_id_conteudo INT UNSIGNED NOT NULL,
    titulo_secao            VARCHAR(200) NOT NULL,
    texto_secao             MEDIUMTEXT   NOT NULL,             -- parágrafos separados por linha em branco
    ordem_secao             INT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (id_secao),
    CONSTRAINT fk_secao_conteudo FOREIGN KEY (fk_conteudo_id_conteudo)
        REFERENCES conteudo (id_conteudo) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- [EXTRA] matricula — cursos iniciados por uma conta e o progresso (0–100)
CREATE TABLE matricula (
    fk_conta_id_conta INT UNSIGNED NOT NULL,
    fk_curso_id_curso INT UNSIGNED NOT NULL,
    progresso         TINYINT UNSIGNED NOT NULL DEFAULT 0,
    iniciado_em       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (fk_conta_id_conta, fk_curso_id_curso),
    CONSTRAINT ck_matricula_progresso CHECK (progresso <= 100),
    CONSTRAINT fk_mat_conta FOREIGN KEY (fk_conta_id_conta)
        REFERENCES conta (id_conta) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_mat_curso FOREIGN KEY (fk_curso_id_curso)
        REFERENCES curso (id_curso) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- [EXTRA] resultado_prova — cada simulado entregue por uma conta
CREATE TABLE resultado_prova (
    id_resultado      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    fk_conta_id_conta INT UNSIGNED NOT NULL,
    fk_prova_id_prova INT UNSIGNED NOT NULL,
    acertos           INT UNSIGNED NOT NULL DEFAULT 0,
    total_questoes    INT UNSIGNED NOT NULL DEFAULT 0,
    realizado_em      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    feedback_ia       TEXT             NULL,                   -- última resposta da Alexandr.IA
    PRIMARY KEY (id_resultado),
    KEY ix_resultado_conta (fk_conta_id_conta),
    CONSTRAINT fk_res_conta FOREIGN KEY (fk_conta_id_conta)
        REFERENCES conta (id_conta) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_res_prova FOREIGN KEY (fk_prova_id_prova)
        REFERENCES prova (id_prova) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- [EXTRA] resposta — cada resposta dada num simulado
CREATE TABLE resposta (
    id_resposta               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    fk_resultado_id_resultado INT UNSIGNED NOT NULL,
    fk_questao_id_questao     INT UNSIGNED NOT NULL,
    letra_marcada             CHAR(1)          NULL,           -- NULL = em branco
    resposta_texto            TEXT             NULL,           -- dissertativas
    acertou                   TINYINT(1)   NOT NULL DEFAULT 0,
    PRIMARY KEY (id_resposta),
    CONSTRAINT fk_resp_resultado FOREIGN KEY (fk_resultado_id_resultado)
        REFERENCES resultado_prova (id_resultado) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_resp_questao FOREIGN KEY (fk_questao_id_questao)
        REFERENCES questao (id_questao) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- [EXTRA] notificacao — avisos publicados pela equipe
CREATE TABLE notificacao (
    id_notificacao  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    tipo            ENUM('modulo','simulado','atualizacao','conquista','chat') NOT NULL,
    titulo          VARCHAR(200) NOT NULL,
    descricao       TEXT             NULL,
    texto_html      MEDIUMTEXT       NULL,         -- texto completo formatado (editor de texto rico, já filtrado)
    status          ENUM('urgente','nao_lida','lida') NOT NULL DEFAULT 'nao_lida',
    autor           VARCHAR(120)     NULL,
    categoria       VARCHAR(80)      NULL,
    tempo_leitura   VARCHAR(20)      NULL,
    acao_rotulo     VARCHAR(80)      NULL,
    acao_link       VARCHAR(255)     NULL,
    banner_imagem   VARCHAR(255)     NULL,
    criado_em       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em   DATE             NULL,
    PRIMARY KEY (id_notificacao)
) ENGINE=InnoDB;

-- [EXTRA] secao_notificacao — blocos de texto de cada notificação
CREATE TABLE secao_notificacao (
    id_secao                      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    fk_notificacao_id_notificacao INT UNSIGNED NOT NULL,
    titulo_secao                  VARCHAR(200) NOT NULL,
    icone                         VARCHAR(60)      NULL,
    texto_secao                   TEXT         NOT NULL,       -- parágrafos separados por linha em branco
    ordem_secao                   INT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (id_secao),
    CONSTRAINT fk_secao_notificacao FOREIGN KEY (fk_notificacao_id_notificacao)
        REFERENCES notificacao (id_notificacao) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- [EXTRA] contato — mensagens do formulário "Fale conosco" (rota POST /api/contato)
CREATE TABLE contato (
    id_contato  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome        VARCHAR(120) NOT NULL,
    email       VARCHAR(160) NOT NULL,
    assunto     VARCHAR(160) NOT NULL,
    mensagem    TEXT         NOT NULL,
    enviado_em  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_contato)
) ENGINE=InnoDB;
