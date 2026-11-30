CREATE TABLE IF NOT EXISTS usuarios (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  login TEXT NOT NULL UNIQUE COLLATE NOCASE,
  nome TEXT NOT NULL,
  senha_hash TEXT NOT NULL,
  admin INTEGER NOT NULL DEFAULT 0,
  ativo INTEGER NOT NULL DEFAULT 1,
  versao_sessao INTEGER NOT NULL DEFAULT 1,
  criado_em TEXT NOT NULL,
  ultimo_acesso TEXT
);
CREATE TABLE IF NOT EXISTS tentativas (chave TEXT NOT NULL, quando INTEGER NOT NULL);
CREATE INDEX IF NOT EXISTS ix_tentativas ON tentativas (chave, quando);
CREATE TABLE IF NOT EXISTS tokens (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  nome TEXT NOT NULL,
  hash TEXT NOT NULL UNIQUE,
  criado_em TEXT NOT NULL,
  ultimo_uso TEXT
);
CREATE TABLE IF NOT EXISTS posts (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  chave TEXT NOT NULL,
  lang TEXT NOT NULL,
  slug TEXT NOT NULL,
  titulo TEXT NOT NULL,
  seo_titulo TEXT NOT NULL DEFAULT '',
  resumo TEXT NOT NULL DEFAULT '',
  html TEXT NOT NULL DEFAULT '',
  categoria TEXT NOT NULL,
  imagem TEXT NOT NULL DEFAULT '',
  imagem_alt TEXT NOT NULL DEFAULT '',
  status TEXT NOT NULL DEFAULT 'rascunho',
  publicado_em TEXT,
  criado_em TEXT NOT NULL,
  atualizado_em TEXT NOT NULL,
  editado_por INTEGER REFERENCES usuarios(id) ON DELETE SET NULL,
  UNIQUE (lang, slug),
  UNIQUE (chave, lang)
);
CREATE INDEX IF NOT EXISTS ix_posts_lista ON posts (lang, status, publicado_em);
CREATE TABLE IF NOT EXISTS linkedin (
  post_id INTEGER PRIMARY KEY REFERENCES posts(id) ON DELETE CASCADE,
  texto TEXT NOT NULL,
  texto_manual INTEGER NOT NULL DEFAULT 0,
  imagem TEXT NOT NULL DEFAULT '',
  imagem_manual INTEGER NOT NULL DEFAULT 0,
  origem TEXT NOT NULL DEFAULT '',
  urn TEXT NOT NULL DEFAULT '',
  publicado_em TEXT,
  publicado_por INTEGER REFERENCES usuarios(id) ON DELETE SET NULL,
  enviando_desde INTEGER NOT NULL DEFAULT 0,
  selo TEXT NOT NULL DEFAULT '',
  chamada TEXT NOT NULL DEFAULT '',
  arte_manual INTEGER NOT NULL DEFAULT 0,
  foto TEXT NOT NULL DEFAULT ''
);
CREATE TABLE IF NOT EXISTS linkedin_contas (
  usuario_id INTEGER PRIMARY KEY REFERENCES usuarios(id) ON DELETE CASCADE,
  sub TEXT NOT NULL,
  nome TEXT NOT NULL,
  token_cifrado TEXT NOT NULL,
  expira_em INTEGER NOT NULL
);
CREATE TABLE IF NOT EXISTS aceites (
  usuario_id INTEGER NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
  versao TEXT NOT NULL,
  quando TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS linkedin_publicacoes (
  post_id INTEGER NOT NULL REFERENCES posts(id) ON DELETE CASCADE,
  usuario_id INTEGER NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
  urn TEXT NOT NULL DEFAULT '',
  publicado_em TEXT NOT NULL,
  PRIMARY KEY (post_id, usuario_id)
);
CREATE TABLE IF NOT EXISTS curtidas (
  post_id INTEGER NOT NULL REFERENCES posts(id) ON DELETE CASCADE,
  quem TEXT NOT NULL,
  PRIMARY KEY (post_id, quem)
);
CREATE TABLE IF NOT EXISTS visitas (
  post_id INTEGER PRIMARY KEY REFERENCES posts(id) ON DELETE CASCADE,
  total INTEGER NOT NULL DEFAULT 0
);
CREATE TABLE IF NOT EXISTS assinantes (
  email TEXT PRIMARY KEY COLLATE NOCASE,
  lang TEXT NOT NULL,
  consentiu_em TEXT NOT NULL
);
