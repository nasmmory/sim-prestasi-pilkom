<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth_check.php';

cek_role(['Admin', 'Mahasiswa', 'Dosen Koordinator', 'Verifikator', 'Pimpinan Prodi']);

$page_title = 'Katalog Kompetisi';
$activeRole = $_SESSION['active_role'];
$idMahasiswa = $_SESSION['id_mahasiswa'] ?? null;

// Filter query params
$search = trim((string)($_GET['q'] ?? ''));
$filterTingkat = (int)($_GET['tingkat'] ?? 0);
$filterKategori = (int)($_GET['kategori'] ?? 0);
$filterPeriode = (int)($_GET['periode'] ?? 0);

// Data filter dropdown
$tingkatList = $pdo->query('SELECT id_tingkat, nama_tingkat FROM tingkat_kompetisi ORDER BY id_tingkat ASC')->fetchAll();
$kategoriList = $pdo->query('SELECT id_kategori, nama_kategori FROM kategori_kompetisi ORDER BY nama_kategori ASC')->fetchAll();
$periodeList = $pdo->query('SELECT id_periode, tahun_akademik, semester FROM periode_akademik ORDER BY tanggal_mulai DESC')->fetchAll();

// Query katalog kompetisi
$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(k.nama_kompetisi LIKE :q1 OR py.nama_penyelenggara LIKE :q2 OR k.deskripsi LIKE :q3)';
    $like = '%' . $search . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
}
if ($filterTingkat > 0) {
    $where[] = 'k.id_tingkat = :id_tingkat';
    $params[':id_tingkat'] = $filterTingkat;
}
if ($filterPeriode > 0) {
    $where[] = 'k.id_periode = :id_periode';
    $params[':id_periode'] = $filterPeriode;
}
if ($filterKategori > 0) {
    $where[] = 'EXISTS (SELECT 1 FROM kompetisi_kategori kk2 WHERE kk2.id_kompetisi = k.id_kompetisi AND kk2.id_kategori = :id_kategori)';
    $params[':id_kategori'] = $filterKategori;
}

$sql = "SELECT
            k.id_kompetisi,
            k.nama_kompetisi,
            k.deskripsi,
            k.tanggal_mulai,
            k.tanggal_selesai,
            k.tautan_informasi,
            tk.nama_tingkat,
            py.nama_penyelenggara,
            py.jenis_penyelenggara,
            pa.tahun_akademik,
            pa.semester,
            GROUP_CONCAT(DISTINCT kk_kat.nama_kategori ORDER BY kk_kat.nama_kategori SEPARATOR '|') AS kategori_list,
            GROUP_CONCAT(DISTINCT d.nama_lengkap ORDER BY d.nama_lengkap SEPARATOR ', ') AS koordinator_list
        FROM kompetisi k
        INNER JOIN tingkat_kompetisi tk ON k.id_tingkat = tk.id_tingkat
        INNER JOIN penyelenggara py ON k.id_penyelenggara = py.id_penyelenggara
        INNER JOIN periode_akademik pa ON k.id_periode = pa.id_periode
        LEFT JOIN kompetisi_kategori kk ON k.id_kompetisi = kk.id_kompetisi
        LEFT JOIN kategori_kompetisi kk_kat ON kk.id_kategori = kk_kat.id_kategori
        LEFT JOIN kompetisi_dosen kd ON k.id_kompetisi = kd.id_kompetisi
        LEFT JOIN dosen d ON kd.id_dosen = d.id_dosen";

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' GROUP BY k.id_kompetisi, k.nama_kompetisi, k.deskripsi, k.tanggal_mulai, k.tanggal_selesai, k.tautan_informasi,
                   tk.nama_tingkat, py.nama_penyelenggara, py.jenis_penyelenggara, pa.tahun_akademik, pa.semester
          ORDER BY k.tanggal_mulai DESC, k.id_kompetisi DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$kompetisiList = $stmt->fetchAll();

// Ambil jadwal, persyaratan, dan status pendaftaran mahasiswa untuk kompetisi yang tampil
$jadwalByKompetisi = [];
$syaratByKompetisi = [];
$statusSayaByKompetisi = [];

if (!empty($kompetisiList)) {
    $ids = array_map(static fn(array $row): int => (int)$row['id_kompetisi'], $kompetisiList);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $stmtJadwal = $pdo->prepare(
        "SELECT id_kompetisi, tanggal_kegiatan, waktu_mulai, waktu_selesai, keterangan
         FROM jadwal_kompetisi
         WHERE id_kompetisi IN ({$placeholders})
         ORDER BY tanggal_kegiatan ASC, waktu_mulai ASC"
    );
    $stmtJadwal->execute($ids);
    foreach ($stmtJadwal->fetchAll() as $j) {
        $jadwalByKompetisi[(int)$j['id_kompetisi']][] = $j;
    }

    $stmtSyarat = $pdo->prepare(
        "SELECT kp.id_kompetisi, p.nama_persyaratan, p.deskripsi_persyaratan
         FROM kompetisi_persyaratan kp
         INNER JOIN persyaratan p ON kp.id_persyaratan = p.id_persyaratan
         WHERE kp.id_kompetisi IN ({$placeholders})
         ORDER BY p.id_persyaratan ASC"
    );
    $stmtSyarat->execute($ids);
    foreach ($stmtSyarat->fetchAll() as $s) {
        $syaratByKompetisi[(int)$s['id_kompetisi']][] = $s;
    }

    if ($idMahasiswa !== null) {
        $stmtSaya = $pdo->prepare(
            "SELECT km.id_kompetisi, sp.nama_status
             FROM kompetisi_mahasiswa km
             INNER JOIN status_pendaftaran sp ON km.id_status = sp.id_status
             WHERE km.id_mahasiswa = ? AND km.id_kompetisi IN ({$placeholders})"
        );
        $stmtSaya->execute(array_merge([$idMahasiswa], $ids));
        foreach ($stmtSaya->fetchAll() as $st) {
            $statusSayaByKompetisi[(int)$st['id_kompetisi']] = $st['nama_status'];
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<!-- Header Aksi & Filter -->
<div class="mb-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-base font-semibold text-slate-900">Informasi &amp; Katalog Kompetisi</h2>
            <p class="mt-0.5 text-sm text-slate-500">
                Jelajahi jadwal, tingkat, kategori, serta persyaratan kompetisi mahasiswa Pilkom.
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <?php if ($activeRole === 'Admin'): ?>
                <a href="<?= e(BASE_URL) ?>/modules/kompetisi/kelola.php"
                   class="inline-flex items-center gap-2 rounded-lg bg-blue-900 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-blue-800">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    Kelola Kompetisi
                </a>
            <?php elseif ($activeRole === 'Mahasiswa'): ?>
                <a href="<?= e(BASE_URL) ?>/modules/kompetisi/pendaftaran.php"
                   class="inline-flex items-center gap-2 rounded-lg bg-blue-900 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-blue-800">
                    <i data-lucide="clipboard-check" class="h-4 w-4"></i>
                    Pendaftaran Saya
                </a>
            <?php endif; ?>
        </div>
    </div>

    <form action="" method="GET" class="mt-5 grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="lg:col-span-2">
            <label for="q" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Cari Kompetisi</label>
            <input type="text" id="q" name="q" value="<?= e($search) ?>" placeholder="Nama lomba atau penyelenggara..."
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-900 focus:outline-none">
        </div>

        <div>
            <label for="tingkat" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Tingkat</label>
            <select id="tingkat" name="tingkat" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-900 focus:outline-none">
                <option value="0">Semua Tingkat</option>
                <?php foreach ($tingkatList as $t): ?>
                    <option value="<?= (int)$t['id_tingkat'] ?>" <?= $filterTingkat === (int)$t['id_tingkat'] ? 'selected' : '' ?>>
                        <?= e($t['nama_tingkat']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label for="kategori" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Kategori</label>
            <select id="kategori" name="kategori" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-900 focus:outline-none">
                <option value="0">Semua Kategori</option>
                <?php foreach ($kategoriList as $kat): ?>
                    <option value="<?= (int)$kat['id_kategori'] ?>" <?= $filterKategori === (int)$kat['id_kategori'] ? 'selected' : '' ?>>
                        <?= e($kat['nama_kategori']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="flex items-end gap-2">
            <div class="flex-1">
                <label for="periode" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Periode</label>
                <select id="periode" name="periode" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-900 focus:outline-none">
                    <option value="0">Semua</option>
                    <?php foreach ($periodeList as $p): ?>
                        <option value="<?= (int)$p['id_periode'] ?>" <?= $filterPeriode === (int)$p['id_periode'] ? 'selected' : '' ?>>
                            <?= e($p['tahun_akademik'] . ' ' . $p['semester']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="rounded-lg bg-blue-900 px-3.5 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                Filter
            </button>
            <?php if ($search !== '' || $filterTingkat > 0 || $filterKategori > 0 || $filterPeriode > 0): ?>
                <a href="<?= e(BASE_URL) ?>/modules/kompetisi/index.php"
                   class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Reset
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Grid Card Katalog Kompetisi -->
<?php if (empty($kompetisiList)): ?>
    <div class="rounded-xl border border-slate-200 bg-white p-10 text-center shadow-sm">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
            <i data-lucide="trophy" class="h-6 w-6"></i>
        </div>
        <h3 class="mt-3 text-sm font-semibold text-slate-900">Kompetisi tidak ditemukan</h3>
        <p class="mt-1 text-sm text-slate-500">Coba ubah filter pencarian atau reset filter untuk melihat semua kompetisi.</p>
        <a href="<?= e(BASE_URL) ?>/modules/kompetisi/index.php"
           class="mt-4 inline-flex items-center gap-2 rounded-lg bg-blue-900 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-800">
            Tampilkan Semua
        </a>
    </div>
<?php else: ?>
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($kompetisiList as $k): ?>
            <?php
            $kid = (int)$k['id_kompetisi'];
            $kategories = !empty($k['kategori_list']) ? explode('|', $k['kategori_list']) : [];
            $jadwals = $jadwalByKompetisi[$kid] ?? [];
            $syarats = $syaratByKompetisi[$kid] ?? [];
            $statusSaya = $statusSayaByKompetisi[$kid] ?? null;

            $detailPayload = [
                'nama_kompetisi'     => $k['nama_kompetisi'],
                'nama_tingkat'       => $k['nama_tingkat'],
                'nama_penyelenggara' => $k['nama_penyelenggara'],
                'periode'            => $k['tahun_akademik'] . ' ' . $k['semester'],
                'tanggal'            => format_tanggal_id($k['tanggal_mulai']) . ' – ' . format_tanggal_id($k['tanggal_selesai']),
                'deskripsi'          => $k['deskripsi'] ?: '-',
                'tautan'             => $k['tautan_informasi'] ?: '',
                'koordinator'        => $k['koordinator_list'] ?: 'Belum ditugaskan',
                'kategori'           => $kategories,
                'jadwal'             => array_map(static function (array $j): array {
                    return [
                        'tanggal' => format_tanggal_id($j['tanggal_kegiatan']),
                        'waktu'   => trim(($j['waktu_mulai'] ? substr($j['waktu_mulai'], 0, 5) : '') . ($j['waktu_selesai'] ? ' - ' . substr($j['waktu_selesai'], 0, 5) : '')),
                        'ket'     => $j['keterangan'] ?? '',
                    ];
                }, $jadwals),
                'syarat'             => $syarats,
            ];
            ?>
            <article class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-blue-200">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <span class="inline-flex rounded-full bg-blue-50 px-2.5 py-0.5 font-mono text-[11px] font-medium text-blue-800">
                            <?= e($k['nama_tingkat']) ?>
                        </span>
                        <?php if ($statusSaya !== null): ?>
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold <?= status_badge_class($statusSaya) ?>">
                                <?= e($statusSaya) ?>
                            </span>
                        <?php else: ?>
                            <span class="font-mono text-[11px] text-slate-400">
                                <?= e($k['tahun_akademik'] . ' ' . $k['semester']) ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <h3 class="mt-3 text-base font-semibold leading-snug text-slate-900">
                        <?= e($k['nama_kompetisi']) ?>
                    </h3>
                    <p class="mt-1 text-xs font-medium text-slate-600">
                        <?= e($k['nama_penyelenggara']) ?>
                    </p>

                    <p class="mt-2.5 line-clamp-3 text-sm text-slate-600">
                        <?= e($k['deskripsi'] ?: 'Informasi detail mengenai pelaksanaan kompetisi mahasiswa.') ?>
                    </p>

                    <?php if (!empty($kategories)): ?>
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            <?php foreach ($kategories as $katName): ?>
                                <span class="rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] text-slate-700">
                                    <?= e($katName) ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="mt-4 space-y-1.5 border-t border-slate-100 pt-3 text-xs text-slate-600">
                        <div class="flex items-center gap-2">
                            <i data-lucide="calendar" class="h-3.5 w-3.5 text-slate-400"></i>
                            <span><?= e(format_tanggal_id($k['tanggal_mulai'])) ?> – <?= e(format_tanggal_id($k['tanggal_selesai'])) ?></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i data-lucide="user-check" class="h-3.5 w-3.5 text-slate-400"></i>
                            <span class="truncate">Koordinator: <?= e($k['koordinator_list'] ?: 'Belum ditugaskan') ?></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i data-lucide="list-checks" class="h-3.5 w-3.5 text-slate-400"></i>
                            <span><?= count($jadwals) ?> Agenda • <?= count($syarats) ?> Persyaratan</span>
                        </div>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
                    <button type="button"
                            data-detail="<?= e(json_encode($detailPayload, JSON_UNESCAPED_UNICODE)) ?>"
                            onclick="openKompetisiModal(this)"
                            class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                        Detail Jadwal &amp; Syarat
                    </button>

                    <?php if ($activeRole === 'Mahasiswa' && $statusSaya === null): ?>
                        <a href="<?= e(BASE_URL) ?>/modules/kompetisi/pendaftaran.php?id_kompetisi=<?= $kid ?>"
                           class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-blue-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-blue-800">
                            <i data-lucide="plus-circle" class="h-3.5 w-3.5"></i>
                            Daftar
                        </a>
                    <?php elseif (!empty($k['tautan_informasi'])): ?>
                        <a href="<?= e($k['tautan_informasi']) ?>" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center justify-center gap-1 rounded-lg bg-blue-900 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-800"
                           title="Tautan Resmi">
                            <i data-lucide="external-link" class="h-3.5 w-3.5"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Modal Detail Jadwal & Persyaratan -->
<div id="kompetisi-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
    <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl">
        <div class="flex items-start justify-between border-b border-slate-200 bg-blue-950 px-5 py-4 text-white">
            <div>
                <span id="modal-tingkat" class="inline-flex rounded-full bg-blue-900 px-2.5 py-0.5 font-mono text-[11px] text-blue-100"></span>
                <h3 id="modal-nama" class="mt-1.5 text-base font-bold"></h3>
                <p id="modal-penyelenggara" class="text-xs text-blue-200"></p>
            </div>
            <button type="button" onclick="closeKompetisiModal()" class="rounded-lg p-1 text-blue-200 hover:bg-blue-900 hover:text-white">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>

        <div class="space-y-5 p-5 text-sm">
            <div class="grid grid-cols-1 gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs sm:grid-cols-3">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Periode</p>
                    <p id="modal-periode" class="mt-0.5 font-semibold text-slate-800"></p>
                </div>
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Pelaksanaan</p>
                    <p id="modal-tanggal" class="mt-0.5 font-semibold text-slate-800"></p>
                </div>
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Dosen Koordinator</p>
                    <p id="modal-koordinator" class="mt-0.5 font-semibold text-slate-800"></p>
                </div>
            </div>

            <div>
                <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Deskripsi</h4>
                <p id="modal-deskripsi" class="mt-1 text-sm leading-relaxed text-slate-700"></p>
            </div>

            <div>
                <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Jadwal Kegiatan</h4>
                <div id="modal-jadwal" class="mt-2 space-y-2"></div>
            </div>

            <div>
                <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Persyaratan Pendaftaran</h4>
                <div id="modal-syarat" class="mt-2 space-y-2"></div>
            </div>
        </div>

        <div class="flex items-center justify-between border-t border-slate-200 bg-slate-50 px-5 py-3">
            <a id="modal-tautan" href="#" target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-900 hover:underline">
                <i data-lucide="external-link" class="h-3.5 w-3.5"></i>
                Kunjungi Situs Resmi
            </a>
            <button type="button" onclick="closeKompetisiModal()"
                    class="rounded-lg bg-blue-900 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-800">
                Tutup
            </button>
        </div>
    </div>
</div>

<script>
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text ?? '';
        return div.innerHTML;
    }

    function openKompetisiModal(btn) {
        const raw = btn.getAttribute('data-detail');
        if (!raw) return;
        const data = JSON.parse(raw);

        document.getElementById('modal-tingkat').textContent = data.nama_tingkat || '';
        document.getElementById('modal-nama').textContent = data.nama_kompetisi || '';
        document.getElementById('modal-penyelenggara').textContent = data.nama_penyelenggara || '';
        document.getElementById('modal-periode').textContent = data.periode || '-';
        document.getElementById('modal-tanggal').textContent = data.tanggal || '-';
        document.getElementById('modal-koordinator').textContent = data.koordinator || '-';
        document.getElementById('modal-deskripsi').textContent = data.deskripsi || '-';

        const linkEl = document.getElementById('modal-tautan');
        if (data.tautan) {
            linkEl.href = data.tautan;
            linkEl.classList.remove('hidden');
        } else {
            linkEl.classList.add('hidden');
        }

        const jadwalEl = document.getElementById('modal-jadwal');
        if (data.jadwal && data.jadwal.length > 0) {
            jadwalEl.innerHTML = data.jadwal.map(j => `
                <div class="flex flex-col justify-between gap-1 rounded-lg border border-slate-200 px-3 py-2 text-xs sm:flex-row sm:items-center">
                    <span class="font-medium text-slate-800">${escapeHtml(j.ket)}</span>
                    <span class="shrink-0 font-mono text-[11px] text-blue-800">${escapeHtml(j.tanggal)} ${j.waktu ? '• ' + escapeHtml(j.waktu) : ''}</span>
                </div>
            `).join('');
        } else {
            jadwalEl.innerHTML = '<p class="text-xs text-slate-500">Belum ada rincian jadwal kegiatan.</p>';
        }

        const syaratEl = document.getElementById('modal-syarat');
        if (data.syarat && data.syarat.length > 0) {
            syaratEl.innerHTML = data.syarat.map(s => `
                <div class="rounded-lg border border-slate-200 px-3 py-2 text-xs">
                    <p class="font-semibold text-slate-800">${escapeHtml(s.nama_persyaratan)}</p>
                    ${s.deskripsi_persyaratan ? `<p class="mt-0.5 text-slate-500">${escapeHtml(s.deskripsi_persyaratan)}</p>` : ''}
                </div>
            `).join('');
        } else {
            syaratEl.innerHTML = '<p class="text-xs text-slate-500">Belum ada persyaratan khusus yang ditambahkan.</p>';
        }

        const modal = document.getElementById('kompetisi-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeKompetisiModal() {
        const modal = document.getElementById('kompetisi-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.getElementById('kompetisi-modal')?.addEventListener('click', function (e) {
        if (e.target === this) closeKompetisiModal();
    });
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
