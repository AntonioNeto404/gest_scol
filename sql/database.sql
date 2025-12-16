-- =====================================================
-- SISTEMA DE GESTÃO ESCOLAR - BANCO DE DADOS
-- =====================================================

-- Criar banco de dados
CREATE DATABASE IF NOT EXISTS gest_escolar 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE gest_escolar;

-- =====================================================
-- TABELA: USUÁRIOS
-- =====================================================
CREATE TABLE IF NOT EXISTS usuarios (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    senha VARCHAR(255) NOT NULL,
    tipo ENUM('admin', 'secretaria', 'professor', 'responsavel') NOT NULL DEFAULT 'responsavel',
    ativo TINYINT(1) DEFAULT 1,
    ultimo_acesso DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- TABELA: SÉRIES/ANOS
-- =====================================================
CREATE TABLE IF NOT EXISTS series (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(50) NOT NULL,
    nivel ENUM('infantil', 'fundamental1', 'fundamental2', 'medio') NOT NULL,
    ordem INT NOT NULL,
    ativo TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- TABELA: TURMAS
-- =====================================================
CREATE TABLE IF NOT EXISTS turmas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(50) NOT NULL,
    serie_id INT NOT NULL,
    ano_letivo YEAR NOT NULL,
    turno ENUM('manha', 'tarde', 'noite', 'integral') NOT NULL,
    sala VARCHAR(20),
    capacidade INT DEFAULT 30,
    ativo TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (serie_id) REFERENCES series(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =====================================================
-- TABELA: DISCIPLINAS
-- =====================================================
CREATE TABLE IF NOT EXISTS disciplinas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(100) NOT NULL,
    codigo VARCHAR(20) UNIQUE,
    carga_horaria INT DEFAULT 0,
    ativo TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- TABELA: PROFESSORES
-- =====================================================
CREATE TABLE IF NOT EXISTS professores (
    id INT PRIMARY KEY AUTO_INCREMENT,
    usuario_id INT NULL,
    nome VARCHAR(100) NOT NULL,
    cpf VARCHAR(14) UNIQUE NOT NULL,
    rg VARCHAR(20),
    data_nascimento DATE,
    telefone VARCHAR(20),
    email VARCHAR(100),
    endereco TEXT,
    formacao TEXT,
    data_admissao DATE,
    ativo TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================
-- TABELA: RESPONSÁVEIS
-- =====================================================
CREATE TABLE IF NOT EXISTS responsaveis (
    id INT PRIMARY KEY AUTO_INCREMENT,
    usuario_id INT NULL,
    nome VARCHAR(100) NOT NULL,
    cpf VARCHAR(14) UNIQUE NOT NULL,
    rg VARCHAR(20),
    telefone VARCHAR(20),
    celular VARCHAR(20),
    email VARCHAR(100),
    endereco TEXT,
    profissao VARCHAR(100),
    parentesco ENUM('pai', 'mae', 'avo', 'tio', 'outro') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================
-- TABELA: ALUNOS
-- =====================================================
CREATE TABLE IF NOT EXISTS alunos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    matricula VARCHAR(20) UNIQUE NOT NULL,
    nome VARCHAR(100) NOT NULL,
    cpf VARCHAR(14) UNIQUE,
    rg VARCHAR(20),
    data_nascimento DATE NOT NULL,
    sexo ENUM('M', 'F') NOT NULL,
    naturalidade VARCHAR(100),
    nacionalidade VARCHAR(50) DEFAULT 'Brasileira',
    telefone VARCHAR(20),
    email VARCHAR(100),
    endereco TEXT,
    foto VARCHAR(255),
    responsavel_id INT,
    observacoes TEXT,
    ativo TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (responsavel_id) REFERENCES responsaveis(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================
-- TABELA: MATRÍCULAS
-- =====================================================
CREATE TABLE IF NOT EXISTS matriculas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    aluno_id INT NOT NULL,
    turma_id INT NOT NULL,
    ano_letivo YEAR NOT NULL,
    data_matricula DATE NOT NULL,
    status ENUM('ativa', 'cancelada', 'transferida', 'concluida') DEFAULT 'ativa',
    observacoes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (aluno_id) REFERENCES alunos(id) ON DELETE RESTRICT,
    FOREIGN KEY (turma_id) REFERENCES turmas(id) ON DELETE RESTRICT,
    UNIQUE KEY unique_matricula (aluno_id, turma_id, ano_letivo)
) ENGINE=InnoDB;

-- =====================================================
-- TABELA: TURMA_DISCIPLINAS (Vínculo Professor-Turma-Disciplina)
-- =====================================================
CREATE TABLE IF NOT EXISTS turma_disciplinas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    turma_id INT NOT NULL,
    disciplina_id INT NOT NULL,
    professor_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (turma_id) REFERENCES turmas(id) ON DELETE CASCADE,
    FOREIGN KEY (disciplina_id) REFERENCES disciplinas(id) ON DELETE CASCADE,
    FOREIGN KEY (professor_id) REFERENCES professores(id) ON DELETE SET NULL,
    UNIQUE KEY unique_turma_disciplina (turma_id, disciplina_id)
) ENGINE=InnoDB;

-- =====================================================
-- TABELA: DIÁRIO DE CLASSE
-- =====================================================
CREATE TABLE IF NOT EXISTS diario_classe (
    id INT PRIMARY KEY AUTO_INCREMENT,
    turma_id INT NOT NULL,
    disciplina_id INT NOT NULL,
    professor_id INT NOT NULL,
    data_aula DATE NOT NULL,
    conteudo TEXT,
    observacoes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (turma_id) REFERENCES turmas(id) ON DELETE RESTRICT,
    FOREIGN KEY (disciplina_id) REFERENCES disciplinas(id) ON DELETE RESTRICT,
    FOREIGN KEY (professor_id) REFERENCES professores(id) ON DELETE RESTRICT,
    UNIQUE KEY unique_diario (turma_id, disciplina_id, data_aula)
) ENGINE=InnoDB;

-- =====================================================
-- TABELA: PRESENÇAS
-- =====================================================
CREATE TABLE IF NOT EXISTS presencas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    diario_id INT NOT NULL,
    aluno_id INT NOT NULL,
    presente TINYINT(1) DEFAULT 1,
    justificativa TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (diario_id) REFERENCES diario_classe(id) ON DELETE CASCADE,
    FOREIGN KEY (aluno_id) REFERENCES alunos(id) ON DELETE CASCADE,
    UNIQUE KEY unique_presenca (diario_id, aluno_id)
) ENGINE=InnoDB;

-- =====================================================
-- TABELA: MENSALIDADES
-- =====================================================
CREATE TABLE IF NOT EXISTS mensalidades (
    id INT PRIMARY KEY AUTO_INCREMENT,
    aluno_id INT NOT NULL,
    matricula_id INT NOT NULL,
    mes_referencia TINYINT NOT NULL,
    ano_referencia YEAR NOT NULL,
    valor DECIMAL(10,2) NOT NULL,
    desconto DECIMAL(10,2) DEFAULT 0,
    valor_final DECIMAL(10,2) NOT NULL,
    vencimento DATE NOT NULL,
    status ENUM('pendente', 'pago', 'atrasado', 'cancelado') DEFAULT 'pendente',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (aluno_id) REFERENCES alunos(id) ON DELETE RESTRICT,
    FOREIGN KEY (matricula_id) REFERENCES matriculas(id) ON DELETE RESTRICT,
    UNIQUE KEY unique_mensalidade (aluno_id, mes_referencia, ano_referencia)
) ENGINE=InnoDB;

-- =====================================================
-- TABELA: PAGAMENTOS
-- =====================================================
CREATE TABLE IF NOT EXISTS pagamentos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    mensalidade_id INT NOT NULL,
    valor_pago DECIMAL(10,2) NOT NULL,
    data_pagamento DATE NOT NULL,
    forma_pagamento ENUM('dinheiro', 'pix', 'cartao_credito', 'cartao_debito', 'boleto', 'transferencia') NOT NULL,
    comprovante VARCHAR(255),
    observacoes TEXT,
    usuario_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (mensalidade_id) REFERENCES mensalidades(id) ON DELETE RESTRICT,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================
-- TABELA: CONFIGURAÇÕES DO SISTEMA
-- =====================================================
CREATE TABLE IF NOT EXISTS configuracoes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    chave VARCHAR(50) UNIQUE NOT NULL,
    valor TEXT,
    descricao VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- ÍNDICES ADICIONAIS
-- =====================================================
CREATE INDEX idx_alunos_nome ON alunos(nome);
CREATE INDEX idx_alunos_matricula ON alunos(matricula);
CREATE INDEX idx_mensalidades_status ON mensalidades(status);
CREATE INDEX idx_mensalidades_vencimento ON mensalidades(vencimento);
CREATE INDEX idx_diario_data ON diario_classe(data_aula);

-- =====================================================
-- DADOS INICIAIS
-- =====================================================

-- Usuário Admin (senha: admin123)
INSERT INTO usuarios (nome, email, senha, tipo) VALUES 
('Administrador', 'admin@escola.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Séries
INSERT INTO series (nome, nivel, ordem) VALUES
('Maternal', 'infantil', 1),
('Jardim I', 'infantil', 2),
('Jardim II', 'infantil', 3),
('1º Ano', 'fundamental1', 4),
('2º Ano', 'fundamental1', 5),
('3º Ano', 'fundamental1', 6),
('4º Ano', 'fundamental1', 7),
('5º Ano', 'fundamental1', 8),
('6º Ano', 'fundamental2', 9),
('7º Ano', 'fundamental2', 10),
('8º Ano', 'fundamental2', 11),
('9º Ano', 'fundamental2', 12),
('1ª Série EM', 'medio', 13),
('2ª Série EM', 'medio', 14),
('3ª Série EM', 'medio', 15);

-- Disciplinas
INSERT INTO disciplinas (nome, codigo, carga_horaria) VALUES
('Língua Portuguesa', 'PORT', 160),
('Matemática', 'MAT', 160),
('História', 'HIST', 80),
('Geografia', 'GEO', 80),
('Ciências', 'CIEN', 80),
('Educação Física', 'EDFIS', 80),
('Artes', 'ART', 40),
('Inglês', 'ING', 80),
('Física', 'FIS', 80),
('Química', 'QUI', 80),
('Biologia', 'BIO', 80),
('Filosofia', 'FIL', 40),
('Sociologia', 'SOC', 40);

-- Configurações iniciais
INSERT INTO configuracoes (chave, valor, descricao) VALUES
('nome_escola', 'Escola Modelo', 'Nome da instituição'),
('endereco_escola', 'Rua Principal, 123 - Centro', 'Endereço da escola'),
('telefone_escola', '(11) 1234-5678', 'Telefone de contato'),
('email_escola', 'contato@escola.com', 'E-mail de contato'),
('valor_mensalidade', '800.00', 'Valor padrão da mensalidade'),
('dia_vencimento', '10', 'Dia de vencimento das mensalidades'),
('multa_atraso', '2.00', 'Percentual de multa por atraso'),
('juros_dia', '0.033', 'Percentual de juros ao dia');
