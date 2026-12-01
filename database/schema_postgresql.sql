-- =====================================================================
--  Multiplex – Script de création PostgreSQL
-- =====================================================================

-- =====================================================================
--  Schéma dédié
-- =====================================================================

-- Relançable : supprime le schéma et tout son contenu (tables, triggers, fonctions)
DROP SCHEMA IF EXISTS multiplex CASCADE;
CREATE SCHEMA multiplex;

-- Toutes les créations suivantes (tables, index, fonctions, triggers) iront dans multiplex
SET search_path TO multiplex, public;

-- =====================================================================
--  Story map 1 – Gestion des comptes
-- =====================================================================

CREATE TABLE role (
    id_role  INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    libelle  VARCHAR(30) NOT NULL UNIQUE
);

-- ATTRIBUER : utilisateur (1,1) — role (0,n)  →  FK id_role dans utilisateur
CREATE TABLE utilisateur (
    id_utilisateur    INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    pseudo            VARCHAR(50)  NOT NULL UNIQUE,
    email             VARCHAR(255) NOT NULL UNIQUE,
    mot_de_passe      VARCHAR(255) NOT NULL,          -- hash, jamais en clair
    avatar            VARCHAR(500),
    bio               TEXT,
    date_inscription  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    profil_prive      BOOLEAN      NOT NULL DEFAULT FALSE,
    est_suspendu      BOOLEAN      NOT NULL DEFAULT FALSE,
    id_role           INT          NOT NULL REFERENCES role(id_role),
    CONSTRAINT chk_email CHECK (email LIKE '%_@_%._%')
);

-- ABONNER : utilisateur (0,n suiveur) — utilisateur (0,n suivi)
CREATE TABLE abonnement (
    id_suiveur    INT NOT NULL REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
    id_suivi      INT NOT NULL REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
    statut        VARCHAR(20) NOT NULL DEFAULT 'en_attente'
                  CHECK (statut IN ('en_attente', 'accepte', 'refuse')),
    date_demande  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_suiveur, id_suivi),
    CONSTRAINT chk_pas_soi_meme CHECK (id_suiveur <> id_suivi)
);


-- =====================================================================
--  Story map 2 – Découverte des films et séries
-- =====================================================================

CREATE TABLE oeuvre (
    id_oeuvre      INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_tmdb        INT UNIQUE,
    type           VARCHAR(10)  NOT NULL CHECK (type IN ('film', 'serie')),
    titre          VARCHAR(255) NOT NULL,
    synopsis       TEXT,
    annee_sortie   SMALLINT CHECK (annee_sortie BETWEEN 1880 AND 2100),
    duree_minutes  INT      CHECK (duree_minutes > 0),
    affiche_url    VARCHAR(500)
);

CREATE TABLE genre (
    id_genre  INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    libelle   VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE plateforme (
    id_plateforme  INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nom            VARCHAR(100) NOT NULL UNIQUE,
    logo_url       VARCHAR(500)
);

-- CLASSER : oeuvre (0,n) — genre (0,n)
CREATE TABLE oeuvre_genre (
    id_oeuvre  INT NOT NULL REFERENCES oeuvre(id_oeuvre) ON DELETE CASCADE,
    id_genre   INT NOT NULL REFERENCES genre(id_genre)   ON DELETE CASCADE,
    PRIMARY KEY (id_oeuvre, id_genre)
);

-- DIFFUSER : oeuvre (0,n) — plateforme (0,n)
CREATE TABLE oeuvre_plateforme (
    id_oeuvre      INT NOT NULL REFERENCES oeuvre(id_oeuvre)         ON DELETE CASCADE,
    id_plateforme  INT NOT NULL REFERENCES plateforme(id_plateforme) ON DELETE CASCADE,
    PRIMARY KEY (id_oeuvre, id_plateforme)
);

-- COMPOSER : saison (1,1) — oeuvre (0,n)  →  FK id_oeuvre dans saison
CREATE TABLE saison (
    id_saison        INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    num_saison       INT NOT NULL CHECK (num_saison > 0),
    nombre_episodes  INT CHECK (nombre_episodes >= 0),
    id_oeuvre        INT NOT NULL REFERENCES oeuvre(id_oeuvre) ON DELETE CASCADE,
    UNIQUE (id_oeuvre, num_saison)
);

-- CONTENIR : episode (1,1) — saison (1,n)  →  FK id_saison dans episode
CREATE TABLE episode (
    id_episode   INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    num_episode  INT NOT NULL CHECK (num_episode > 0),
    titre        VARCHAR(255),
    date_sortie  DATE,
    duree        INT CHECK (duree > 0),                -- en minutes
    id_saison    INT NOT NULL REFERENCES saison(id_saison) ON DELETE CASCADE,
    UNIQUE (id_saison, num_episode)
);


-- =====================================================================
--  Story map 3 – Bibliothèque personnelle
-- =====================================================================

-- SUIVRE : utilisateur (0,n) — oeuvre (0,n)
CREATE TABLE suivi (
    id_utilisateur  INT NOT NULL REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
    id_oeuvre       INT NOT NULL REFERENCES oeuvre(id_oeuvre)           ON DELETE CASCADE,
    statut          VARCHAR(20) NOT NULL DEFAULT 'a_voir'
                    CHECK (statut IN ('a_voir', 'en_cours', 'termine', 'abandonne')),
    date_ajout      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_maj        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_utilisateur, id_oeuvre)
);

-- VISIONNER : utilisateur (0,n) — episode
CREATE TABLE visionnage (
    id_utilisateur   INT NOT NULL REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
    id_episode       INT NOT NULL REFERENCES episode(id_episode)         ON DELETE CASCADE,
    date_visionnage  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_utilisateur, id_episode)
);


-- =====================================================================
--  Story map 4 – Communauté et interactions
-- =====================================================================

-- NOTER_EPISODE : utilisateur (0,n) — episode
CREATE TABLE note_episode (
    id_utilisateur  INT NOT NULL REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
    id_episode      INT NOT NULL REFERENCES episode(id_episode)         ON DELETE CASCADE,
    note_episode    SMALLINT NOT NULL CHECK (note_episode BETWEEN 0 AND 5),
    PRIMARY KEY (id_utilisateur, id_episode)
);

-- REDIGER  : avis (1,1) — utilisateur (0,n)  →  FK id_utilisateur
-- CONCERNER: avis (1,1) — oeuvre (0,n)       →  FK id_oeuvre
CREATE TABLE avis (
    id_avis            INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    note               SMALLINT NOT NULL CHECK (note BETWEEN 0 AND 5),
    commentaire        TEXT,
    date_publication   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification  TIMESTAMP,
    id_utilisateur     INT NOT NULL REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
    id_oeuvre          INT NOT NULL REFERENCES oeuvre(id_oeuvre)           ON DELETE CASCADE,
    UNIQUE (id_utilisateur, id_oeuvre)               -- un seul avis par œuvre et par utilisateur
);

-- EFFECTUER : signalement (1,1) — utilisateur (0,n)       →  FK id_auteur
-- VISER     : signalement (1,1) — avis (0,n)              →  FK id_avis
-- TRAITER   : signalement (0,1) — utilisateur modérateur  →  FK id_moderateur (nullable)
CREATE TABLE signalement (
    id_signalement    INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    motif             TEXT NOT NULL,
    statut            VARCHAR(20) NOT NULL DEFAULT 'en_attente'
                      CHECK (statut IN ('en_attente', 'traite')),
    date_signalement  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_traitement   TIMESTAMP,
    est_favorable     BOOLEAN,                        -- attribut de TRAITER
    id_auteur         INT NOT NULL REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
    id_avis           INT NOT NULL REFERENCES avis(id_avis)               ON DELETE CASCADE,
    id_moderateur     INT          REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL,
    -- cohérence : un signalement traité a un modérateur, une date et une décision
    CONSTRAINT chk_traitement CHECK (
        (statut = 'en_attente' AND id_moderateur IS NULL AND date_traitement IS NULL AND est_favorable IS NULL)
     OR (statut = 'traite'     AND id_moderateur IS NOT NULL AND date_traitement IS NOT NULL AND est_favorable IS NOT NULL)
    )
);

-- NOTIFIER : notification reçue par un utilisateur, liée éventuellement à un épisode
CREATE TABLE notification (
    id_notification  INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    type             VARCHAR(30) NOT NULL,            -- ex. 'nouvel_episode', 'abonnement'
    message          TEXT NOT NULL,
    date_envoi       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    est_lue          BOOLEAN   NOT NULL DEFAULT FALSE,
    id_utilisateur   INT NOT NULL REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
    id_episode       INT          REFERENCES episode(id_episode)         ON DELETE CASCADE
);


-- =====================================================================
--  Index sur les clés étrangères (PostgreSQL ne les crée pas tout seul)
-- =====================================================================
CREATE INDEX idx_utilisateur_role     ON utilisateur(id_role);
CREATE INDEX idx_abonnement_suivi     ON abonnement(id_suivi);
CREATE INDEX idx_oeuvre_genre_genre   ON oeuvre_genre(id_genre);
CREATE INDEX idx_oeuvre_plat_plat     ON oeuvre_plateforme(id_plateforme);
CREATE INDEX idx_suivi_oeuvre         ON suivi(id_oeuvre);
CREATE INDEX idx_visionnage_episode   ON visionnage(id_episode);
CREATE INDEX idx_note_episode_episode ON note_episode(id_episode);
CREATE INDEX idx_avis_oeuvre          ON avis(id_oeuvre);
CREATE INDEX idx_signalement_avis     ON signalement(id_avis);
CREATE INDEX idx_notification_uti     ON notification(id_utilisateur, est_lue);
