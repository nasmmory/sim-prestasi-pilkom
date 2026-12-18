-- Automation & Privilege Script
-- SIM-PRESTASI PILKOM (db_sim_prestasi_pilkom)

USE db_sim_prestasi_pilkom;

-- 1. User MySQL Khusus Non-Root untuk Koneksi Aplikasi
CREATE USER IF NOT EXISTS 'admin_prestasi'@'localhost' IDENTIFIED BY 'Pr3stasi_Pilkom2026!';
CREATE USER IF NOT EXISTS 'admin_prestasi'@'127.0.0.1' IDENTIFIED BY 'Pr3stasi_Pilkom2026!';

GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE, SHOW VIEW
ON db_sim_prestasi_pilkom.* TO 'admin_prestasi'@'localhost';

GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE, SHOW VIEW
ON db_sim_prestasi_pilkom.* TO 'admin_prestasi'@'127.0.0.1';

FLUSH PRIVILEGES;

-- 2. View Rekap Prestasi Mahasiswa
DROP VIEW IF EXISTS v_rekap_prestasi_mahasiswa;
CREATE VIEW v_rekap_prestasi_mahasiswa AS
SELECT
    p.id_prestasi,
    m.id_mahasiswa,
    m.NIM,
    m.nama_lengkap AS nama_mahasiswa,
    m.angkatan,
    ps.kode_prodi,
    ps.nama_prodi,
    pa.id_periode,
    pa.tahun_akademik,
    pa.semester,
    k.id_kompetisi,
    k.nama_kompetisi,
    tk.id_tingkat,
    tk.nama_tingkat,
    py.nama_penyelenggara,
    t.nama_tim,
    hk.peringkat,
    jp.nama_jenis AS jenis_prestasi,
    p.nama_prestasi,
    p.tanggal_perolehan,
    p.status_verifikasi
FROM Prestasi p
INNER JOIN Mahasiswa m ON p.id_mahasiswa = m.id_mahasiswa
INNER JOIN Program_Studi ps ON m.id_prodi = ps.id_prodi
INNER JOIN Hasil_Kompetisi hk ON p.id_hasil = hk.id_hasil
INNER JOIN Kompetisi k ON hk.id_kompetisi = k.id_kompetisi
INNER JOIN Periode_Akademik pa ON k.id_periode = pa.id_periode
INNER JOIN Tingkat_Kompetisi tk ON k.id_tingkat = tk.id_tingkat
INNER JOIN Penyelenggara py ON k.id_penyelenggara = py.id_penyelenggara
INNER JOIN Jenis_Prestasi jp ON p.id_jenis_prestasi = jp.id_jenis_prestasi
LEFT JOIN Tim t ON hk.id_tim = t.id_tim;

-- 3. Trigger 1: Otomatis catat perubahan status ke Riwayat_Status_Pendaftaran
DROP TRIGGER IF EXISTS trg_after_update_status_pendaftaran;
DELIMITER $$
CREATE TRIGGER trg_after_update_status_pendaftaran
AFTER UPDATE ON Kompetisi_Mahasiswa
FOR EACH ROW
BEGIN
    DECLARE v_status_lama VARCHAR(50);
    DECLARE v_status_baru VARCHAR(50);

    IF OLD.id_status <> NEW.id_status THEN
        SELECT nama_status INTO v_status_lama
        FROM Status_Pendaftaran
        WHERE id_status = OLD.id_status
        LIMIT 1;

        SELECT nama_status INTO v_status_baru
        FROM Status_Pendaftaran
        WHERE id_status = NEW.id_status
        LIMIT 1;

        INSERT INTO Riwayat_Status_Pendaftaran (id_kompetisi_mahasiswa, waktu_perubahan, catatan_perubahan)
        VALUES (
            NEW.id_kompetisi_mahasiswa,
            NOW(),
            CONCAT('Perubahan status pendaftaran dari "', COALESCE(v_status_lama, '-'), '" menjadi "', COALESCE(v_status_baru, '-'), '"')
        );
    END IF;
END$$
DELIMITER ;

-- 4. Trigger 2: Sinkronisasi status_verifikasi di Prestasi saat Verifikasi_Prestasi ditambahkan
DROP TRIGGER IF EXISTS trg_after_insert_verifikasi_prestasi;
DELIMITER $$
CREATE TRIGGER trg_after_insert_verifikasi_prestasi
AFTER INSERT ON Verifikasi_Prestasi
FOR EACH ROW
BEGIN
    DECLARE v_nama_status VARCHAR(50);

    SELECT nama_status INTO v_nama_status
    FROM Status_Verifikasi
    WHERE id_status_verif = NEW.id_status_verif
    LIMIT 1;

    IF v_nama_status IS NOT NULL THEN
        UPDATE Prestasi
        SET status_verifikasi = v_nama_status
        WHERE id_prestasi = NEW.id_prestasi;
    END IF;
END$$
DELIMITER ;

-- 5. Stored Procedure: Rekap Capaian Prestasi per Tingkat & Periode Akademik
DROP PROCEDURE IF EXISTS sp_rekap_capaian_periode;
DELIMITER $$
CREATE PROCEDURE sp_rekap_capaian_periode(IN p_id_periode INT)
BEGIN
    SELECT
        tk.id_tingkat,
        tk.nama_tingkat,
        COUNT(DISTINCT k.id_kompetisi) AS total_kompetisi,
        COUNT(DISTINCT p.id_prestasi) AS total_prestasi,
        SUM(CASE WHEN p.status_verifikasi = 'Terverifikasi' THEN 1 ELSE 0 END) AS total_terverifikasi,
        SUM(CASE WHEN p.status_verifikasi IN ('Pending', 'Dalam Peninjauan') THEN 1 ELSE 0 END) AS total_menunggu,
        SUM(CASE WHEN p.status_verifikasi IN ('Perlu Revisi', 'Ditolak') THEN 1 ELSE 0 END) AS total_revisi_ditolak,
        COALESCE(
            ROUND(
                (SUM(CASE WHEN p.status_verifikasi = 'Terverifikasi' THEN 1 ELSE 0 END) * 100.0)
                / NULLIF(COUNT(DISTINCT p.id_prestasi), 0),
                1
            ),
            0.0
        ) AS persentase_terverifikasi
    FROM Tingkat_Kompetisi tk
    LEFT JOIN Kompetisi k
        ON k.id_tingkat = tk.id_tingkat
        AND (p_id_periode IS NULL OR p_id_periode = 0 OR k.id_periode = p_id_periode)
    LEFT JOIN Hasil_Kompetisi hk ON hk.id_kompetisi = k.id_kompetisi
    LEFT JOIN Prestasi p ON p.id_hasil = hk.id_hasil
    GROUP BY tk.id_tingkat, tk.nama_tingkat
    ORDER BY tk.id_tingkat ASC;
END$$
DELIMITER ;
