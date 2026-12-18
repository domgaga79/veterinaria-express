CREATE TABLE IF NOT EXISTS empresas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(160) NOT NULL,
  telefone VARCHAR(40) NULL,
  whatsapp VARCHAR(40) NULL,
  email VARCHAR(160) NULL,
  endereco TEXT NULL,
  logo VARCHAR(255) NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  empresa_id INT NOT NULL,
  nome VARCHAR(160) NOT NULL,
  email VARCHAR(160) NOT NULL,
  senha_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','gestor','veterinario','recepcao','banho_tosa','caixa') NOT NULL DEFAULT 'recepcao',
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_usuario_email (email),
  KEY idx_usuarios_empresa (empresa_id),
  CONSTRAINT fk_usuarios_empresa FOREIGN KEY (empresa_id) REFERENCES empresas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tutores (
  id INT AUTO_INCREMENT PRIMARY KEY,
  empresa_id INT NOT NULL,
  nome VARCHAR(180) NOT NULL,
  documento VARCHAR(40) NULL,
  whatsapp VARCHAR(40) NULL,
  email VARCHAR(160) NULL,
  endereco TEXT NULL,
  observacoes TEXT NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  KEY idx_tutores_empresa_nome (empresa_id,nome),
  CONSTRAINT fk_tutores_empresa FOREIGN KEY (empresa_id) REFERENCES empresas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  empresa_id INT NOT NULL,
  tutor_id INT NOT NULL,
  nome VARCHAR(140) NOT NULL,
  especie VARCHAR(80) NULL,
  raca VARCHAR(120) NULL,
  sexo VARCHAR(20) NULL,
  nascimento DATE NULL,
  peso DECIMAL(10,3) NULL,
  cor VARCHAR(80) NULL,
  castrado TINYINT(1) NOT NULL DEFAULT 0,
  microchip VARCHAR(120) NULL,
  alergias TEXT NULL,
  observacoes TEXT NULL,
  foto VARCHAR(255) NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  KEY idx_pets_empresa (empresa_id),
  KEY idx_pets_tutor (tutor_id),
  CONSTRAINT fk_pets_empresa FOREIGN KEY (empresa_id) REFERENCES empresas(id),
  CONSTRAINT fk_pets_tutor FOREIGN KEY (tutor_id) REFERENCES tutores(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS agenda (
  id INT AUTO_INCREMENT PRIMARY KEY,
  empresa_id INT NOT NULL,
  tutor_id INT NOT NULL,
  pet_id INT NOT NULL,
  profissional_id INT NULL,
  tipo ENUM('consulta','retorno','vacina','exame','banho_tosa','cirurgia','internacao','coleta') NOT NULL DEFAULT 'consulta',
  data_hora DATETIME NOT NULL,
  duracao_min INT NOT NULL DEFAULT 30,
  status ENUM('agendado','confirmado','em_atendimento','concluido','cancelado') NOT NULL DEFAULT 'agendado',
  observacoes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  KEY idx_agenda_empresa_data (empresa_id,data_hora),
  CONSTRAINT fk_agenda_empresa FOREIGN KEY (empresa_id) REFERENCES empresas(id),
  CONSTRAINT fk_agenda_tutor FOREIGN KEY (tutor_id) REFERENCES tutores(id),
  CONSTRAINT fk_agenda_pet FOREIGN KEY (pet_id) REFERENCES pets(id),
  CONSTRAINT fk_agenda_profissional FOREIGN KEY (profissional_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS atendimentos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  empresa_id INT NOT NULL,
  agenda_id INT NULL,
  tutor_id INT NOT NULL,
  pet_id INT NOT NULL,
  veterinario_id INT NULL,
  data_atendimento DATETIME NOT NULL,
  peso DECIMAL(10,3) NULL,
  temperatura DECIMAL(5,2) NULL,
  fc VARCHAR(40) NULL,
  fr VARCHAR(40) NULL,
  queixa TEXT NULL,
  anamnese TEXT NULL,
  exame_fisico TEXT NULL,
  diagnostico TEXT NULL,
  conduta TEXT NULL,
  receita TEXT NULL,
  retorno_em DATE NULL,
  valor DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  status ENUM('em_atendimento','concluido','cancelado') NOT NULL DEFAULT 'concluido',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  KEY idx_atendimentos_empresa_data (empresa_id,data_atendimento),
  CONSTRAINT fk_at_empresa FOREIGN KEY (empresa_id) REFERENCES empresas(id),
  CONSTRAINT fk_at_agenda FOREIGN KEY (agenda_id) REFERENCES agenda(id),
  CONSTRAINT fk_at_tutor FOREIGN KEY (tutor_id) REFERENCES tutores(id),
  CONSTRAINT fk_at_pet FOREIGN KEY (pet_id) REFERENCES pets(id),
  CONSTRAINT fk_at_vet FOREIGN KEY (veterinario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vacinas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  empresa_id INT NOT NULL,
  nome VARCHAR(150) NOT NULL,
  fabricante VARCHAR(150) NULL,
  intervalo_dias INT NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_vacina_empresa_nome (empresa_id,nome),
  KEY idx_vacinas_empresa (empresa_id),
  CONSTRAINT fk_vacinas_empresa FOREIGN KEY (empresa_id) REFERENCES empresas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vacina_aplicacoes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  empresa_id INT NOT NULL,
  pet_id INT NOT NULL,
  vacina_id INT NOT NULL,
  data_aplicacao DATE NOT NULL,
  lote VARCHAR(80) NULL,
  validade_lote DATE NULL,
  proxima_dose DATE NULL,
  veterinario_id INT NULL,
  observacoes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_vac_app_empresa_proxima (empresa_id,proxima_dose),
  CONSTRAINT fk_va_empresa FOREIGN KEY (empresa_id) REFERENCES empresas(id),
  CONSTRAINT fk_va_pet FOREIGN KEY (pet_id) REFERENCES pets(id),
  CONSTRAINT fk_va_vacina FOREIGN KEY (vacina_id) REFERENCES vacinas(id),
  CONSTRAINT fk_va_vet FOREIGN KEY (veterinario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS servicos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  empresa_id INT NOT NULL,
  nome VARCHAR(160) NOT NULL,
  categoria VARCHAR(100) NULL,
  preco DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  duracao_min INT NOT NULL DEFAULT 30,
  observacoes TEXT NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  UNIQUE KEY uniq_servico_empresa_nome (empresa_id,nome),
  KEY idx_servicos_empresa (empresa_id),
  CONSTRAINT fk_servicos_empresa FOREIGN KEY (empresa_id) REFERENCES empresas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS produtos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  empresa_id INT NOT NULL,
  nome VARCHAR(180) NOT NULL,
  categoria VARCHAR(120) NULL,
  tipo VARCHAR(60) NOT NULL DEFAULT 'produto',
  sku VARCHAR(80) NULL,
  unidade VARCHAR(20) NOT NULL DEFAULT 'un',
  custo DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  preco DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  estoque_atual DECIMAL(10,3) NOT NULL DEFAULT 0.000,
  estoque_minimo DECIMAL(10,3) NOT NULL DEFAULT 0.000,
  validade DATE NULL,
  lote VARCHAR(80) NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  UNIQUE KEY uniq_produto_empresa_nome (empresa_id,nome),
  KEY idx_produtos_empresa_nome (empresa_id,nome),
  CONSTRAINT fk_produtos_empresa FOREIGN KEY (empresa_id) REFERENCES empresas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS estoque_movimentos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  empresa_id INT NOT NULL,
  produto_id INT NOT NULL,
  tipo ENUM('entrada','saida','perda','ajuste_entrada','ajuste_saida') NOT NULL,
  quantidade DECIMAL(10,3) NOT NULL,
  valor_unitario DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  motivo TEXT NULL,
  usuario_id INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_estoque_empresa_data (empresa_id,created_at),
  CONSTRAINT fk_est_empresa FOREIGN KEY (empresa_id) REFERENCES empresas(id),
  CONSTRAINT fk_est_produto FOREIGN KEY (produto_id) REFERENCES produtos(id),
  CONSTRAINT fk_est_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS caixas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  empresa_id INT NOT NULL,
  usuario_id INT NOT NULL,
  data_abertura DATETIME NOT NULL,
  valor_abertura DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  data_fechamento DATETIME NULL,
  valor_fechamento DECIMAL(10,2) NULL,
  status ENUM('aberto','fechado') NOT NULL DEFAULT 'aberto',
  observacoes TEXT NULL,
  KEY idx_caixas_empresa_status (empresa_id,status),
  CONSTRAINT fk_caixa_empresa FOREIGN KEY (empresa_id) REFERENCES empresas(id),
  CONSTRAINT fk_caixa_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vendas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  empresa_id INT NOT NULL,
  caixa_id INT NOT NULL,
  tutor_id INT NULL,
  pet_id INT NULL,
  usuario_id INT NOT NULL,
  data_venda DATETIME NOT NULL,
  subtotal DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  desconto DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  forma_pagamento VARCHAR(40) NOT NULL DEFAULT 'dinheiro',
  status ENUM('pago','cancelado') NOT NULL DEFAULT 'pago',
  observacoes TEXT NULL,
  KEY idx_vendas_empresa_data (empresa_id,data_venda),
  CONSTRAINT fk_vendas_empresa FOREIGN KEY (empresa_id) REFERENCES empresas(id),
  CONSTRAINT fk_vendas_caixa FOREIGN KEY (caixa_id) REFERENCES caixas(id),
  CONSTRAINT fk_vendas_tutor FOREIGN KEY (tutor_id) REFERENCES tutores(id),
  CONSTRAINT fk_vendas_pet FOREIGN KEY (pet_id) REFERENCES pets(id),
  CONSTRAINT fk_vendas_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS venda_itens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  venda_id INT NOT NULL,
  tipo ENUM('produto','servico') NOT NULL,
  item_id INT NULL,
  descricao VARCHAR(180) NOT NULL,
  quantidade DECIMAL(10,3) NOT NULL,
  valor_unitario DECIMAL(10,2) NOT NULL,
  total DECIMAL(10,2) NOT NULL,
  KEY idx_venda_itens_venda (venda_id),
  CONSTRAINT fk_venda_itens_venda FOREIGN KEY (venda_id) REFERENCES vendas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  empresa_id INT NOT NULL,
  usuario_id INT NULL,
  acao VARCHAR(180) NOT NULL,
  detalhe TEXT NULL,
  ip VARCHAR(60) NULL,
  user_agent VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_logs_empresa (empresa_id,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

