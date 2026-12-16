-- ADD COLUMN IF NOT EXISTS permite ampliar una tabla con productos existentes y reanudar una
-- actualización parcial.
ALTER TABLE articles
    ADD COLUMN IF NOT EXISTS categoria VARCHAR(60) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS diametres VARCHAR(100) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS galeria TEXT NULL;
