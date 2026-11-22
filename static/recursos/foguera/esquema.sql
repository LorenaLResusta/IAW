-- FogueraAlacant · base de datos de la aplicación de socis (UD03)
-- MariaDB 11.8 · utf8mb4
-- Uso: mariadb -u root -p < esquema.sql

CREATE DATABASE IF NOT EXISTS foguera
  CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci;
USE foguera;

-- Usuarios que entran en la aplicación (secretaría, tesorería, consulta)
CREATE TABLE usuaris (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  login       VARCHAR(30)  NOT NULL UNIQUE,
  hash        VARCHAR(255) NOT NULL,             -- password_hash() de PHP
  rol         ENUM('admin','tresoreria','consulta') NOT NULL DEFAULT 'consulta',
  actiu       BOOLEAN NOT NULL DEFAULT TRUE,
  creat       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Socios y socias de la comisión
CREATE TABLE socis (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom         VARCHAR(60)  NOT NULL,
  cognoms     VARCHAR(90)  NOT NULL,
  email       VARCHAR(120) UNIQUE,
  telefon     VARCHAR(15),
  data_naix   DATE,
  categoria   ENUM('adult','infantil','jubilat') NOT NULL DEFAULT 'adult',
  alta        DATE NOT NULL DEFAULT (CURRENT_DATE),
  baixa       DATE NULL,
  INDEX idx_cognoms (cognoms)
) ENGINE=InnoDB;

-- Cuotas: una fila por socio, ejercicio y plazo
CREATE TABLE quotes (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  soci_id     INT UNSIGNED NOT NULL,
  exercici    SMALLINT NOT NULL,                 -- 2027 = fogueres de 2027
  termini     TINYINT  NOT NULL,                 -- 1..10
  import      DECIMAL(7,2) NOT NULL,
  pagada      DATE NULL,
  CONSTRAINT fk_quota_soci FOREIGN KEY (soci_id) REFERENCES socis(id) ON DELETE CASCADE,
  UNIQUE KEY uk_quota (soci_id, exercici, termini)
) ENGINE=InnoDB;

-- Actos del calendario festero
CREATE TABLE actes (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titol       VARCHAR(120) NOT NULL,
  lloc        VARCHAR(120),
  inici       DATETIME NOT NULL,
  descripcio  TEXT
) ENGINE=InnoDB;

-- Datos de ejemplo
INSERT INTO socis (nom, cognoms, email, telefon, data_naix, categoria, alta) VALUES
 ('Maria',   'Pastor Ivorra',    'maria.pastor@example.com',  '600111222', '1984-03-12', 'adult',    '2015-09-01'),
 ('Pere',    'Llorca Sempere',   'pere.llorca@example.com',   '600333444', '1951-07-30', 'jubilat',  '1990-09-01'),
 ('Laia',    'Pastor Llorca',    NULL,                        NULL,        '2016-11-02', 'infantil', '2017-01-15'),
 ('Hugo',    'Navarro Gil',      'hugo.navarro@example.com',  '611222333', '1999-01-25', 'adult',    '2022-10-01'),
 ('Carmen',  'Bernabeu Soler',   'carmen.b@example.com',      '622444555', '1978-05-19', 'adult',    '2010-09-01');

INSERT INTO quotes (soci_id, exercici, termini, import, pagada) VALUES
 (1, 2027, 1, 30.00, '2026-09-05'), (1, 2027, 2, 30.00, '2026-10-03'), (1, 2027, 3, 30.00, NULL),
 (2, 2027, 1, 15.00, '2026-09-05'), (2, 2027, 2, 15.00, NULL),
 (3, 2027, 1, 10.00, '2026-09-05'),
 (4, 2027, 1, 30.00, NULL),
 (5, 2027, 1, 30.00, '2026-09-12'), (5, 2027, 2, 30.00, '2026-10-10');

INSERT INTO actes (titol, lloc, inici, descripcio) VALUES
 ('Presentació de la Bellea',        'Casal',                 '2027-03-13 20:30:00', 'Acte de presentació i sopar de germanor.'),
 ('Plantà',                         'Plaça de la foguera',   '2027-06-20 08:00:00', 'Muntatge del monument.'),
 ('Ofrena de flors',                'Concatedral de Sant Nicolau', '2027-06-21 18:00:00', 'Eixida des del casal a les 17:15.'),
 ('Cremà',                          'Plaça de la foguera',   '2027-06-24 01:00:00', 'Després de la palmera del Benacantil.');
