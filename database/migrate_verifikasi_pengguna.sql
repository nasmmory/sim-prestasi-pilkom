-- Run this once on an existing database before deploying the updated PHP code.
-- Check that every current verifier has a linked Pengguna row before continuing.
SELECT vp.id_verifikasi, vp.id_verifikator
FROM Verifikasi_Prestasi vp
INNER JOIN Dosen d ON d.id_dosen = vp.id_verifikator
WHERE d.id_pengguna IS NULL;

ALTER TABLE Verifikasi_Prestasi
    ADD COLUMN id_pengguna_verifikator INT NULL AFTER id_prestasi;

UPDATE Verifikasi_Prestasi vp
INNER JOIN Dosen d ON d.id_dosen = vp.id_verifikator
SET vp.id_pengguna_verifikator = d.id_pengguna;

ALTER TABLE Verifikasi_Prestasi
    MODIFY id_pengguna_verifikator INT NOT NULL,
    DROP FOREIGN KEY fk_verif_dsn,
    DROP COLUMN id_verifikator,
    ADD CONSTRAINT fk_verif_pengguna
        FOREIGN KEY (id_pengguna_verifikator)
        REFERENCES Pengguna(id_pengguna)
        ON DELETE RESTRICT
        ON UPDATE CASCADE;
