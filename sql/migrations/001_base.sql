-- Migração 001 · esquema base (o mesmo do protótipo). Não destrutiva: só cria o que não existe.
-- Casimiro Alerta · esquema do banco (MySQL 5.7+ / MariaDB 10.3+)
-- Sem funções espaciais: polígonos ficam em GeoJSON (texto) e o cálculo é feito em PHP.
SET NAMES utf8mb4;


CREATE TABLE IF NOT EXISTS meta (
  chave VARCHAR(60) NOT NULL PRIMARY KEY,
  valor TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  matricula VARCHAR(30) DEFAULT NULL,
  senha_hash VARCHAR(255) NOT NULL,
  perfil VARCHAR(20) NOT NULL,            -- coordenador | operador | agente
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  ultimo_acesso DATETIME DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bairros (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  slug VARCHAR(100) NOT NULL UNIQUE,
  geojson MEDIUMTEXT NOT NULL,            -- geometria Polygon
  lat DOUBLE NOT NULL,
  lng DOUBLE NOT NULL,
  ilustrativo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS areas_risco (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(140) NOT NULL,
  slug VARCHAR(100) NOT NULL UNIQUE,
  tipo VARCHAR(30) NOT NULL,              -- inundacao | deslizamento | erosao | alagamento
  nivel VARCHAR(10) NOT NULL,             -- alto | medio
  bairro_id INT UNSIGNED DEFAULT NULL,
  geojson MEDIUMTEXT NOT NULL,
  descricao VARCHAR(255) DEFAULT NULL,
  ilustrativo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categorias (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(50) NOT NULL UNIQUE,
  nome VARCHAR(100) NOT NULL,
  prioridade_padrao VARCHAR(12) NOT NULL, -- alta | media | monitorar
  icone VARCHAR(30) NOT NULL,
  orientacao VARCHAR(255) DEFAULT NULL,
  checklist TEXT,                         -- JSON: lista de itens da vistoria
  ordem INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS avisos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  protocolo VARCHAR(24) NOT NULL UNIQUE,
  token VARCHAR(40) NOT NULL UNIQUE,
  categoria_id INT UNSIGNED NOT NULL,
  bairro_id INT UNSIGNED DEFAULT NULL,
  area_risco_id INT UNSIGNED DEFAULT NULL,
  lat DOUBLE NOT NULL,
  lng DOUBLE NOT NULL,
  endereco VARCHAR(200) DEFAULT NULL,
  descricao TEXT,
  nome VARCHAR(120) DEFAULT NULL,
  telefone VARCHAR(30) DEFAULT NULL,
  email VARCHAR(160) DEFAULT NULL,
  prioridade VARCHAR(12) NOT NULL DEFAULT 'media',
  status VARCHAR(24) NOT NULL DEFAULT 'novo',
  origem VARCHAR(12) NOT NULL DEFAULT 'web',   -- web | telefone | crise | simulacao
  agente_id INT UNSIGNED DEFAULT NULL,
  operador_id INT UNSIGNED DEFAULT NULL,
  resposta_publica TEXT,
  caso_pai_id INT UNSIGNED DEFAULT NULL,
  secretaria VARCHAR(60) DEFAULT NULL,
  secretaria_token VARCHAR(40) DEFAULT NULL,
  secretaria_status VARCHAR(30) DEFAULT NULL,
  simulacao_id INT UNSIGNED DEFAULT NULL,
  criado_em DATETIME NOT NULL,
  atualizado_em DATETIME NOT NULL,
  primeira_resposta_em DATETIME DEFAULT NULL,
  encerrado_em DATETIME DEFAULT NULL,
  KEY k_status (status, prioridade),
  KEY k_pai (caso_pai_id),
  KEY k_criado (criado_em),
  KEY k_bairro (bairro_id),
  KEY k_agente (agente_id),
  KEY k_sim (simulacao_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS aviso_fotos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  aviso_id INT UNSIGNED NOT NULL,
  arquivo VARCHAR(120) NOT NULL,          -- "ilus:slug" (ilustração) ou nome do arquivo em uploads
  origem VARCHAR(12) NOT NULL DEFAULT 'morador',  -- morador | vistoria
  criado_em DATETIME NOT NULL,
  KEY k_aviso (aviso_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Só acréscimo: nunca é editado nem apagado (exceto ao limpar uma simulação).
CREATE TABLE IF NOT EXISTS aviso_historico (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  aviso_id INT UNSIGNED NOT NULL,
  usuario_id INT UNSIGNED DEFAULT NULL,
  autor VARCHAR(120) NOT NULL,
  acao VARCHAR(40) NOT NULL,
  detalhe VARCHAR(500) DEFAULT NULL,
  publico TINYINT(1) NOT NULL DEFAULT 0,
  criado_em DATETIME NOT NULL,
  KEY k_aviso (aviso_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vistorias (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  aviso_id INT UNSIGNED NOT NULL,
  agente_id INT UNSIGNED NOT NULL,
  checklist TEXT,                         -- JSON {item: true/false}
  laudo TEXT,
  decisao VARCHAR(24) NOT NULL,           -- interditado | monitorar | sem_risco | encaminhado
  assinatura_nome VARCHAR(120) NOT NULL,
  assinatura_matricula VARCHAR(30) DEFAULT NULL,
  criado_em DATETIME NOT NULL,
  KEY k_aviso (aviso_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inscritos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(160) NOT NULL UNIQUE,
  token VARCHAR(40) NOT NULL UNIQUE,
  confirmado TINYINT(1) NOT NULL DEFAULT 0,
  criado_em DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inscrito_bairros (
  inscrito_id INT UNSIGNED NOT NULL,
  bairro_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (inscrito_id, bairro_id),
  KEY k_bairro (bairro_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS modelos_alerta (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titulo VARCHAR(120) NOT NULL,
  tipo VARCHAR(30) NOT NULL,
  nivel VARCHAR(12) NOT NULL,             -- informativo | amarelo | laranja | vermelho
  assunto VARCHAR(160) NOT NULL,
  corpo TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS alertas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titulo VARCHAR(160) NOT NULL,
  nivel VARCHAR(12) NOT NULL,
  alcance VARCHAR(10) NOT NULL,           -- cidade | bairros
  assunto VARCHAR(160) NOT NULL,
  corpo TEXT NOT NULL,
  ponto_apoio_id INT UNSIGNED DEFAULT NULL,
  texto_idap VARCHAR(400) DEFAULT NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'enviado',   -- enviado | retificado | cancelado
  usuario_id INT UNSIGNED DEFAULT NULL,
  total INT NOT NULL DEFAULT 0,
  entregues INT NOT NULL DEFAULT 0,
  abertos INT NOT NULL DEFAULT 0,
  erros INT NOT NULL DEFAULT 0,
  retifica_id INT UNSIGNED DEFAULT NULL,
  simulacao_id INT UNSIGNED DEFAULT NULL,
  criado_em DATETIME NOT NULL,
  KEY k_criado (criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS alerta_bairros (
  alerta_id INT UNSIGNED NOT NULL,
  bairro_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (alerta_id, bairro_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS alerta_envios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  alerta_id INT UNSIGNED NOT NULL,
  inscrito_id INT UNSIGNED NOT NULL,
  email VARCHAR(160) NOT NULL,
  token VARCHAR(40) NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'fila',      -- fila | entregue | erro
  aberto TINYINT(1) NOT NULL DEFAULT 0,
  criado_em DATETIME NOT NULL,
  KEY k_alerta (alerta_id, status),
  KEY k_email (email),
  UNIQUE KEY u_token (token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS crise (
  id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
  ativo TINYINT(1) NOT NULL DEFAULT 0,
  nivel VARCHAR(12) NOT NULL DEFAULT 'laranja',
  titulo VARCHAR(160) NOT NULL,
  texto TEXT,
  doar TEXT,
  voluntario TEXT,
  por_simulacao TINYINT(1) NOT NULL DEFAULT 0,
  atualizado_em DATETIME NOT NULL,
  ativado_em DATETIME DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pontos_apoio (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(140) NOT NULL,
  tipo VARCHAR(12) NOT NULL DEFAULT 'abrigo',      -- abrigo | apoio | doacao
  endereco VARCHAR(200) DEFAULT NULL,
  bairro_id INT UNSIGNED DEFAULT NULL,
  lat DOUBLE NOT NULL,
  lng DOUBLE NOT NULL,
  capacidade INT NOT NULL DEFAULT 0,
  ocupacao INT NOT NULL DEFAULT 0,
  ocupacao_base INT NOT NULL DEFAULT 0,
  responsavel VARCHAR(120) DEFAULT NULL,
  telefone VARCHAR(30) DEFAULT NULL,
  token VARCHAR(40) NOT NULL UNIQUE,
  atualizado_em DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS interdicoes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tipo VARCHAR(12) NOT NULL,              -- interdicao | rota
  nome VARCHAR(140) NOT NULL,
  geojson TEXT NOT NULL,                  -- geometria LineString ou Point
  motivo VARCHAR(200) DEFAULT NULL,
  ativa TINYINT(1) NOT NULL DEFAULT 1,
  simulacao_id INT UNSIGNED DEFAULT NULL,
  criado_em DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- "Estou seguro" / "Preciso de ajuda" (entra na fila como aviso de prioridade alta).
CREATE TABLE IF NOT EXISTS pedidos_ajuda (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tipo VARCHAR(10) NOT NULL,              -- seguro | ajuda
  inscrito_id INT UNSIGNED DEFAULT NULL,
  aviso_id INT UNSIGNED DEFAULT NULL,
  lat DOUBLE DEFAULT NULL,
  lng DOUBLE DEFAULT NULL,
  criado_em DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS familias (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  responsavel VARCHAR(120) NOT NULL,
  endereco VARCHAR(200) DEFAULT NULL,
  bairro_id INT UNSIGNED DEFAULT NULL,
  pessoas INT NOT NULL DEFAULT 1,
  situacao VARCHAR(12) NOT NULL,          -- desalojada | desabrigada
  necessidades VARCHAR(300) DEFAULT NULL,
  telefone VARCHAR(30) DEFAULT NULL,
  evento VARCHAR(120) NOT NULL,
  criado_em DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS danos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tipo VARCHAR(20) NOT NULL,              -- residencia | via | ponte | equipamento
  descricao VARCHAR(300) DEFAULT NULL,
  bairro_id INT UNSIGNED DEFAULT NULL,
  lat DOUBLE DEFAULT NULL,
  lng DOUBLE DEFAULT NULL,
  gravidade VARCHAR(10) NOT NULL,         -- leve | grave | destruido
  evento VARCHAR(120) NOT NULL,
  criado_em DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vulneraveis (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(120) NOT NULL,
  endereco VARCHAR(200) DEFAULT NULL,
  bairro_id INT UNSIGNED DEFAULT NULL,
  lat DOUBLE DEFAULT NULL,
  lng DOUBLE DEFAULT NULL,
  necessidade VARCHAR(40) NOT NULL,       -- acamado | idoso_sozinho | deficiencia | outro
  contato VARCHAR(120) DEFAULT NULL,
  telefone VARCHAR(30) DEFAULT NULL,
  observacao VARCHAR(300) DEFAULT NULL,
  cadastrado_por VARCHAR(30) NOT NULL DEFAULT 'defesa_civil',
  criado_em DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS log_acesso (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  usuario_nome VARCHAR(120) NOT NULL,
  recurso VARCHAR(40) NOT NULL,
  registro_id INT UNSIGNED DEFAULT NULL,
  detalhe VARCHAR(200) DEFAULT NULL,
  ip VARCHAR(45) DEFAULT NULL,
  criado_em DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS simulacoes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cenario VARCHAR(30) NOT NULL,
  passo INT NOT NULL DEFAULT 0,
  total INT NOT NULL DEFAULT 0,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  criado_em DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chuva_estacoes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  bairro_id INT UNSIGNED DEFAULT NULL,
  mm_1h DOUBLE NOT NULL DEFAULT 0,
  mm_24h DOUBLE NOT NULL DEFAULT 0,
  mm_72h DOUBLE NOT NULL DEFAULT 0,
  base_1h DOUBLE NOT NULL DEFAULT 0,
  base_24h DOUBLE NOT NULL DEFAULT 0,
  base_72h DOUBLE NOT NULL DEFAULT 0,
  atualizado_em DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sugestoes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tipo VARCHAR(10) NOT NULL,              -- alerta | crise
  chave VARCHAR(80) NOT NULL UNIQUE,
  titulo VARCHAR(200) NOT NULL,
  texto VARCHAR(500) DEFAULT NULL,
  dados TEXT,                             -- JSON (bairros, nivel...)
  status VARCHAR(10) NOT NULL DEFAULT 'aberta',
  simulacao_id INT UNSIGNED DEFAULT NULL,
  criado_em DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS limite_uso (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  chave VARCHAR(80) NOT NULL,
  criado_em DATETIME NOT NULL,
  KEY k_chave (chave, criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
