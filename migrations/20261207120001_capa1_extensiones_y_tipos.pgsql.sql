-- Capa 1: Extensiones y tipos personalizados
-- +migrate Up
CREATE EXTENSION IF NOT EXISTS plpgsql;

-- +migrate Down
-- La extensión plpgsql es parte del núcleo estándar de PostgreSQL; no se elimina en rollback.
SELECT 1;
