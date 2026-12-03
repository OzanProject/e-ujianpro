@extends('layouts.admin.app')

@section('title', 'Panduan Sistem Lengkap')
@section('page_title', 'Buku Panduan Penggunaan Sistem')

@push('styles')
<style>
    .doc-sidebar {
        position: sticky;
        top: 76px;
        max-height: calc(100vh - 96px);
        overflow-y: auto;
        border-radius: 12px;
    }

    .doc-sidebar .list-group-item {
        border: none;
        padding: 0.65rem 1rem;
        border-radius: 8px;
        margin-bottom: 3px;
        color: #475569;
        font-size: 0.92rem;
        transition: all 0.15s ease;
        display: flex;
        align-items: center;
    }

    .doc-sidebar .list-group-item i {
        width: 22px;
        text-align: center;
        margin-right: 0.55rem;
        flex-shrink: 0;
    }

    .doc-sidebar .list-group-item:hover {
        background-color: #f1f5f9;
        color: #1d4ed8;
    }

    .doc-sidebar .list-group-item.active {
        background-color: #eff6ff;
        color: #1d4ed8;
        font-weight: 700;
        border-left: 4px solid #2563eb;
    }

    .doc-content h2 {
        font-size: 1.55rem;
        font-weight: 800;
        color: #1e293b;
        margin-top: 2.5rem;
        margin-bottom: 1rem;
        padding-bottom: 0.55rem;
        border-bottom: 2px solid #e2e8f0;
    }

    .doc-content section:first-child h2 {
        margin-top: 0;
    }

    .doc-content h4 {
        font-size: 1.12rem;
        font-weight: 700;
        color: #1e293b;
        margin-top: 1.25rem;
        margin-bottom: 0.6rem;
    }

    .doc-content p, .doc-content li {
        font-size: 0.96rem;
        line-height: 1.7;
        color: #475569;
    }

    .doc-alert {
        border-left: 4px solid;
        border-radius: 10px;
    }

    .doc-alert-info {
        background-color: #eff6ff;
        border-color: #3b82f6;
        color: #1e3a8a;
    }

    .doc-alert-warning {
        background-color: #fffbeb;
        border-color: #f59e0b;
        color: #92400e;
    }

    .doc-alert-success {
        background-color: #ecfdf5;
        border-color: #10b981;
        color: #065f46;
    }

    .doc-step-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 1.25rem;
        margin-bottom: 1rem;
        transition: box-shadow 0.2s ease, transform 0.2s ease;
    }

    .doc-step-box:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(15, 23, 42, 0.06);
    }

    .step-number {
        background: #2563eb;
        color: #ffffff;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.85rem;
        margin-right: 0.5rem;
        flex-shrink: 0;
    }

    .workflow-strip {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        align-items: center;
    }

    .workflow-pill {
        background: #ffffff;
        border: 1px solid #bfdbfe;
        color: #1e40af;
        padding: 0.35rem 0.75rem;
        border-radius: 999px;
        font-size: 0.84rem;
        font-weight: 700;
    }

    .doc-mobile-toc {
        display: flex;
        flex-wrap: wrap;
        gap: 0.4rem;
    }
</style>
@endpush

@section('content')
@php
    $user = auth()->user();
    $role = $user->role;
    $baseRoute = $role === 'pengajar' ? 'pengajar' : 'admin';
    $isAdminLembaga = $role === 'admin_lembaga';
    $isAdminOrOperator = in_array($role, ['admin_lembaga', 'operator'], true);
    $isAdminOrPengajar = in_array($role, ['admin_lembaga', 'pengajar'], true);
    $isStaff = in_array($role, ['admin_lembaga', 'operator', 'pengajar'], true);
@endphp

<div class="row">
    <!-- Mobile Quick Jump TOC -->
    <div class="col-12 d-md-none mb-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-3">
                <div class="font-weight-bold text-uppercase text-muted small mb-2">Daftar Isi Cepat</div>
                <div class="doc-mobile-toc">
                    <a href="#pengenalan" class="btn btn-xs btn-outline-primary">Pengenalan</a>
                    <a href="#profil-lembaga" class="btn btn-xs btn-outline-primary">Lembaga &amp; Motivasi</a>
                    <a href="#data-master" class="btn btn-xs btn-outline-primary">Data Master</a>
                    <a href="#bank-soal" class="btn btn-xs btn-outline-primary">Bank &amp; Paket Soal</a>
                    <a href="#jadwal-ujian" class="btn btn-xs btn-outline-primary">Jadwal Ujian</a>
                    <a href="#pelaksanaan" class="btn btn-xs btn-outline-primary">Ujian Siswa &amp; Monitor</a>
                    <a href="#evaluasi" class="btn btn-xs btn-outline-primary">Koreksi &amp; Analisis CTT</a>
                    <a href="#cetak" class="btn btn-xs btn-outline-primary">Cetak Administrasi</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Sidebar Navigation (Desktop/Tablet) -->
    <div class="col-lg-3 col-md-4 d-none d-md-block">
        <div class="card border-0 shadow-sm doc-sidebar">
            <div class="card-body p-3">
                <div class="px-3 mb-2">
                    <h6 class="font-weight-bold text-uppercase text-muted mb-1" style="font-size: 0.78rem; letter-spacing: 1px;">Daftar Isi</h6>
                    <small class="text-muted">Peran aktif: <strong>{{ \Illuminate\Support\Str::title(str_replace('_', ' ', $role)) }}</strong></small>
                </div>
                <div class="list-group list-group-flush" id="guide-nav">
                    <a class="list-group-item list-group-item-action active" href="#pengenalan">
                        <i class="fas fa-home"></i> Pengenalan &amp; Peran
                    </a>
                    <a class="list-group-item list-group-item-action" href="#profil-lembaga">
                        <i class="fas fa-school"></i> Lembaga &amp; Motivasi
                    </a>
                    <a class="list-group-item list-group-item-action" href="#data-master">
                        <i class="fas fa-database"></i> Data Master &amp; Guru
                    </a>
                    <a class="list-group-item list-group-item-action" href="#bank-soal">
                        <i class="fas fa-archive"></i> Bank &amp; Paket Soal
                    </a>
                    <a class="list-group-item list-group-item-action" href="#jadwal-ujian">
                        <i class="fas fa-calendar-alt"></i> Penjadwalan Sesi
                    </a>
                    <a class="list-group-item list-group-item-action" href="#pelaksanaan">
                        <i class="fas fa-desktop"></i> Ujian Siswa &amp; Monitor
                    </a>
                    <a class="list-group-item list-group-item-action" href="#evaluasi">
                        <i class="fas fa-chart-line"></i> Koreksi &amp; Analisis Butir
                    </a>
                    <a class="list-group-item list-group-item-action" href="#cetak">
                        <i class="fas fa-print"></i> Cetak Administrasi
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="col-lg-9 col-md-8">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4 p-lg-5 doc-content">

                <!-- 1. Pengenalan & Pembagian Peran -->
                <section id="pengenalan">
                    <h2><i class="fas fa-home text-primary mr-2"></i> Pengenalan Sistem &amp; Pembagian Peran</h2>
                    <p class="lead text-dark font-weight-normal">
                        Selamat datang di Buku Panduan Lengkap <strong>E-Ujian PRO</strong>. Platform Computer Based Test (CBT) ini dirancang untuk mendukung pengelolaan ujian sekolah secara terstruktur, multi-tingkat, aman di perangkat desktop maupun HP siswa, serta dilengkapi analisis butir soal standar evaluasi pendidikan.
                    </p>

                    <div class="alert doc-alert doc-alert-info p-4 mt-3 mb-4">
                        <div class="d-flex align-items-start">
                            <i class="fas fa-lightbulb fa-2x mr-3 mt-1"></i>
                            <div>
                                <h5 class="font-weight-bold mb-2">Alur Kerja (Workflow) 5 Tahap</h5>
                                <div class="workflow-strip">
                                    <span class="workflow-pill">1. Profil Lembaga</span>
                                    <i class="fas fa-arrow-right text-primary"></i>
                                    <span class="workflow-pill">2. Data Master &amp; Guru</span>
                                    <i class="fas fa-arrow-right text-primary"></i>
                                    <span class="workflow-pill">3. Bank &amp; Paket Soal</span>
                                    <i class="fas fa-arrow-right text-primary"></i>
                                    <span class="workflow-pill">4. Jadwal &amp; Monitoring</span>
                                    <i class="fas fa-arrow-right text-primary"></i>
                                    <span class="workflow-pill">5. Koreksi, Rekap &amp; Analisis</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <h4>Hak Akses Tiap Peran</h4>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered bg-white mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th style="width: 170px;">Peran</th>
                                    <th>Tugas Utama &amp; Akses Menu</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="font-weight-bold text-primary">Admin Lembaga</td>
                                    <td>Akses penuh untuk satu sekolah: Data Lembaga, Konversi Skor, Data Guru, Operator, Mata Pelajaran, Ruangan, Peserta, Bank &amp; Paket Soal, Jadwal Ujian, Monitoring, Koreksi, Rekap, Analisis Butir, dan Cetak Administrasi.</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold text-info">Operator</td>
                                    <td>Membantu administrasi operasional sekolah: Mata Pelajaran, Jenis Ujian, Kelompok &amp; Data Peserta, Ruangan, Jadwal Ujian, Monitoring, Koreksi, Rekap/Reset Ujian, dan Cetak Administrasi lengkap.</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold text-success">Pengajar (Guru)</td>
                                    <td>Mengelola Bank Soal, Bacaan, Grup Soal, Modul Materi, Paket Soal, Jadwal Ujian, Monitoring, Koreksi, dan Analisis Butir <strong>khusus sesuai Mata Pelajaran &amp; Tag Mengajar yang ditugaskan</strong>, serta Jadwal Mengawas jika ditunjuk sebagai pengawas.</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold text-warning">Pengawas (Proktor)</td>
                                    <td>Memantau peserta di ruang ujian yang ditugaskan melalui portal proktor (<code>/{subdomain}/proctor/dashboard</code>), melihat pelanggaran, melakukan reset login peserta, atau menghentikan ujian peserta bermasalah.</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold text-secondary">Peserta Ujian</td>
                                    <td>Login memakai NIS melalui <code>/siswa/login</code> atau URL sekolah <code>/{subdomain}/siswa/login</code>, melihat motivasi sekolah, jadwal ujian aktif/mendatang, mengerjakan soal dengan auto-save, dan melihat riwayat hasil (bila diaktifkan).</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- 2. Profil Lembaga & Motivasi -->
                <section id="profil-lembaga">
                    <h2><i class="fas fa-school text-primary mr-2"></i> 1. Profil Lembaga, Subdomain &amp; Motivasi Siswa</h2>
                    <p>Sebelum data master digunakan, pastikan profil sekolah sudah dilengkapi oleh <strong>Admin Lembaga</strong> agar kop surat cetak, portal khusus sekolah, dan tampilan dashboard siswa berjalan optimal.</p>

                    <div class="doc-step-box">
                        <h4 class="mt-0"><span class="step-number">A</span> Identitas, Subdomain &amp; Kop Cetak</h4>
                        <ul class="mb-3">
                            <li><strong>URL / Subdomain Sekolah:</strong> Menentukan alamat khusus login siswa &amp; admin lembaga (misal <code>https://domain.sch.id/smpn4kdp/siswa/login</code>). Hindari mengubah subdomain setelah dibagikan ke siswa.</li>
                            <li><strong>Kop Surat &amp; Aset Cetak:</strong> Isi Nama Dinas/Yayasan, NPSN, Kota (titimangsa), Kepala Sekolah &amp; NIP, Tahun Pelajaran aktif, serta unggah Logo Utama, Logo Kiri/Kanan, Tanda Tangan (PNG transparan), dan Stempel.</li>
                            <li><strong>Konversi Skor (Opsional):</strong> Tersedia menu <em>Konversi Skor</em> untuk memetakan jumlah jawaban benar per Grup Soal ke nilai berskala khusus (misalnya standar penilaian literasi/AKM).</li>
                        </ul>

                        <h4 class="mt-3"><span class="step-number">B</span> Kata-Kata Motivasi Dashboard Siswa</h4>
                        <p class="mb-2">Admin sekolah dapat menyemangati siswa sebelum ujian melalui blok <strong>Kata-Kata Motivasi Dashboard Siswa</strong> di halaman Data Lembaga:</p>
                        <ul class="mb-3">
                            <li><strong>Tampilkan di Dashboard Siswa:</strong> Aktifkan atau nonaktifkan banner motivasi kapan saja dengan satu switch.</li>
                            <li><strong>Pesan / Kutipan Motivasi &amp; Penulis:</strong> Tulis pesan khusus sekolah (hingga 1000 karakter) dan nama penulis/jabatan (misal <em>Kepala Sekolah</em>). Jika pesan dikosongkan dalam keadaan aktif, sistem menampilkan pesan motivasi bawaan secara otomatis.</li>
                            <li><strong>Live Preview:</strong> Kotak preview di bawah form langsung menampilkan pratinjau banner seperti yang akan dilihat siswa di dashboard mereka.</li>
                        </ul>

                        @if($isAdminLembaga)
                            <div class="d-flex flex-wrap" style="gap: 8px;">
                                <a href="{{ route('admin.institution.index') }}" class="btn btn-sm btn-primary">
                                    <i class="fas fa-cog mr-1"></i> Kelola Data Lembaga &amp; Motivasi
                                </a>
                                <a href="{{ route('admin.score-scales.index') }}" class="btn btn-sm btn-light border">
                                    <i class="fas fa-sliders-h mr-1"></i> Konversi Skor
                                </a>
                            </div>
                        @endif
                    </div>
                </section>

                <!-- 3. Data Master & Guru -->
                <section id="data-master">
                    <h2><i class="fas fa-database text-primary mr-2"></i> 2. Persiapan Data Master, Guru &amp; Peserta</h2>
                    <p>Data master menjadi fondasi pengelompokan tingkat kelas, penugasan guru, penempatan ruang, serta pencetakan administrasi ujian.</p>

                    <div class="row mt-3">
                        <div class="col-md-6 mb-3">
                            <div class="doc-step-box h-100 mb-0">
                                <h4 class="mt-0"><i class="fas fa-book text-success mr-2"></i> Mata Pelajaran &amp; Mapel Per Tingkat</h4>
                                <p>Input mata pelajaran beserta nilai <strong>KKM default</strong>. Untuk membedakan pengampu antar tingkat (misal Matematika Kelas 7 diampu Guru A, Kelas 9 diampu Guru B), buat mapel terpisah per tingkat dengan kode unik (contoh: <code>MTK7</code>, <code>MTK9</code>).</p>
                                <p class="small text-muted mb-2">Mendukung tampilan daftar guru pengampu langsung di tabel, Import Excel, dan Export PDF F4.</p>
                                @if($isAdminOrOperator)
                                    <a href="{{ route('admin.subject.index') }}" class="btn btn-sm btn-light border">Kelola Mapel <i class="fas fa-external-link-alt ml-1"></i></a>
                                @endif
                            </div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <div class="doc-step-box h-100 mb-0">
                                <h4 class="mt-0"><i class="fas fa-chalkboard-teacher text-primary mr-2"></i> Data Guru, Mapel &amp; Tag Mengajar</h4>
                                <p>Di menu <strong>Data Guru</strong>, petakan setiap guru ke <strong>Mata Pelajaran Diampu</strong> dan opsional <strong>Tag / Tingkat Mengajar</strong> (misal <code>Kelas 7</code> atau <code>Kelas 9</code>). Kombinasi mapel + tag ini otomatis memfilter soal &amp; paket soal di akun guru tersebut.</p>
                                <p class="small text-muted mb-2">Tersedia filter mapel, urut A–Z, Reset Password default (<code>12345678</code>), aksi massal (checkbox), Import Excel, dan Export PDF F4 1 halaman.</p>
                                @if($isAdminLembaga)
                                    <a href="{{ route('admin.teacher.index') }}" class="btn btn-sm btn-primary">Kelola Data Guru <i class="fas fa-external-link-alt ml-1"></i></a>
                                @endif
                            </div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <div class="doc-step-box h-100 mb-0">
                                <h4 class="mt-0"><i class="fas fa-users text-info mr-2"></i> Kelompok Peserta (Rombel)</h4>
                                <p>Mengelompokkan siswa berdasarkan kelas/rombel (misal <code>VII-A</code>, <code>IX-B</code>). Kelompok otomatis disinkronkan dari kolom <em>Kelas</em> siswa (termasuk normalisasi tanda hubung/spasi) dan menampilkan rekap jumlah siswa <strong>L / P / Total</strong> serta cetak PDF F4.</p>
                                @if($isAdminOrOperator)
                                    <a href="{{ route('admin.student_group.index') }}" class="btn btn-sm btn-light border">Kelola Kelompok <i class="fas fa-external-link-alt ml-1"></i></a>
                                @endif
                            </div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <div class="doc-step-box h-100 mb-0">
                                <h4 class="mt-0"><i class="fas fa-door-open text-warning mr-2"></i> Ruangan &amp; Jenis Ujian</h4>
                                <p>Daftarkan <strong>Jenis Ujian</strong> (PTS, PAS, Tryout, dll.) dan <strong>Ruangan Ujian</strong> (Lab 1, Ruang 01) beserta kapasitasnya. Dari halaman Ruangan tersedia alat penempatan acak maupun seimbang gender untuk keperluan cetak Kartu Meja, Denah, dan Daftar Hadir.</p>
                                @if($isAdminOrOperator)
                                    <a href="{{ route('admin.exam_room.index') }}" class="btn btn-sm btn-light border mr-1">Ruangan</a>
                                    <a href="{{ route('admin.exam_type.index') }}" class="btn btn-sm btn-light border">Jenis Ujian</a>
                                @endif
                            </div>
                        </div>

                        <div class="col-md-12">
                            <div class="doc-step-box mb-0" style="background-color: #f0f7ff; border-color: #bfdbfe;">
                                <h4 class="mt-0"><i class="fas fa-user-graduate text-primary mr-2"></i> Data Peserta (Siswa) &amp; Operator</h4>
                                <p class="mb-2">Pastikan <strong>NIS</strong> unik untuk login siswa. Gunakan tombol <strong>Import Excel</strong> (unduh template terlebih dahulu) untuk memasukkan ratusan data siswa sekaligus; kelas siswa otomatis ditautkan ke Kelompok Peserta. Tersedia juga pengurutan A–Z per kelas/nama, reset password massal, hapus massal, serta cetak PDF F4 laporan data peserta &amp; operator.</p>
                                @if($isAdminOrOperator)
                                    <a href="{{ route('admin.student.index') }}" class="btn btn-sm btn-primary mr-1">Kelola Peserta</a>
                                @endif
                                @if($isAdminLembaga)
                                    <a href="{{ route('admin.operator.index') }}" class="btn btn-sm btn-light border">Kelola Operator</a>
                                @endif
                            </div>
                        </div>
                    </div>
                </section>

                <!-- 4. Bank Soal & Paket Soal -->
                <section id="bank-soal">
                    <h2><i class="fas fa-archive text-primary mr-2"></i> 3. Bank Soal, Tag Soal &amp; Paket Soal</h2>
                    <p>Soal dikelola di Bank Soal, dapat diberi stimulus Bacaan dan Tag/Tingkat, lalu dirakit ke dalam Paket Soal sebelum dijadwalkan.</p>

                    <div class="doc-step-box">
                        <h4 class="mt-0"><span class="step-number">A</span> 5 Tipe Soal &amp; Metode Input</h4>
                        <ul>
                            <li><strong>Tipe Soal yang Didukung:</strong> Pilihan Ganda Tunggal (<code>PG</code>), PG Kompleks (banyak jawaban benar), Benar/Salah Grid (tabel pernyataan), Menjodohkan (<code>Matching</code> + opsi pengecoh), dan Uraian/Esai.</li>
                            <li><strong>Input Manual:</strong> Editor mendukung format teks kaya, gambar, tabel, dan rumus, serta opsi <strong>Data Bacaan</strong> (stimulus bersama untuk beberapa soal) dan <strong>Grup Soal</strong> (untuk pengelompokan skor/skala).</li>
                            <li><strong>Import Excel / Word / ZIP:</strong> Gunakan fitur import untuk memasukkan banyak soal sekaligus. <strong>Import ZIP</strong> sangat disarankan jika soal Word (<code>.docx</code>) berisi banyak gambar maupun campuran 5 tipe soal (termasuk soal <strong>Esai/Uraian</strong> lewat bagian <code>BAGIAN ESSAY/URAIAN</code>, baris <code>Tipe: Essay</code>/<code>Kunci: ESSAY</code>, atau kolom kunci tabel bernilai <code>ESSAY</code>).</li>
                            <li><strong>Aksi Massal di Bank Soal:</strong> Centang beberapa soal sekaligus untuk <em>Beri Tag</em>, <em>Pindah Mata Pelajaran</em> (misal memindahkan soal lama ke mapel per tingkat baru), atau <em>Hapus Massal</em>. Tersedia juga cetak <strong>Kartu Soal</strong> dan Export Word.</li>
                        </ul>

                        <div class="alert doc-alert doc-alert-info py-2 px-3 mb-0 small">
                            <i class="fas fa-tags mr-1"></i>
                            <strong>Best Practice Tag Mengajar Guru:</strong> Jika satu mata pelajaran masih dipakai bersama oleh beberapa tingkat, beri Tag pada soal (misal <code>Kelas 7</code>, <code>Kelas 9</code>) lalu pasang Tag Mengajar yang sama pada akun guru. Guru otomatis hanya melihat soal bertag miliknya (soal tanpa tag pada mapel tersebut tetap dapat diakses agar aman saat masa transisi).
                        </div>
                    </div>

                    <div class="doc-step-box">
                        <h4 class="mt-0"><span class="step-number">B</span> Merakit Paket Soal &amp; Modul Materi</h4>
                        <p class="mb-2">Buat <strong>Paket Soal</strong> per mata pelajaran, lalu masukkan butir soal dengan cara memilih manual dari daftar soal, mengambil acak (<em>Random Generator</em>), atau <em>Sinkron Semua</em> soal yang lolos filter mapel/tag. Tersedia tombol <strong>Preview Paket</strong> untuk memeriksa tampilan soal sebelum diujikan.</p>
                        @if($isAdminOrPengajar)
                            <div class="d-flex flex-wrap" style="gap: 8px;">
                                <a href="{{ route($baseRoute . '.question.index') }}" class="btn btn-sm btn-primary">Bank Soal</a>
                                <a href="{{ route($baseRoute . '.reading_text.index') }}" class="btn btn-sm btn-light border">Data Bacaan</a>
                                <a href="{{ route($baseRoute . '.question_group.index') }}" class="btn btn-sm btn-light border">Grup Soal</a>
                                <a href="{{ route($baseRoute . '.exam_package.index') }}" class="btn btn-sm btn-light border">Paket Soal</a>
                                <a href="{{ route($baseRoute . '.learning_material.index') }}" class="btn btn-sm btn-light border">Modul Materi</a>
                            </div>
                        @endif
                    </div>
                </section>

                <!-- 5. Penjadwalan Ujian -->
                <section id="jadwal-ujian">
                    <h2><i class="fas fa-calendar-alt text-primary mr-2"></i> 4. Penjadwalan Sesi Ujian</h2>
                    <p>Paket soal yang sudah siap wajib dibuatkan <strong>Sesi / Jadwal Ujian</strong> agar tampil di dashboard siswa pada rentang waktu yang ditentukan.</p>

                    <div class="p-4 bg-light rounded border">
                        <h5 class="font-weight-bold mb-3">Parameter Penting Sesi Ujian</h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <h6 class="font-weight-bold text-dark"><i class="far fa-clock text-primary mr-2"></i>Waktu Buka–Tutup &amp; Durasi</h6>
                                <p class="small text-muted mb-0">Siswa hanya dapat memulai ujian di antara Waktu Mulai dan Waktu Selesai. Durasi (menit) menghitung mundur waktu kerja sejak siswa masuk ujian.</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <h6 class="font-weight-bold text-dark"><i class="fas fa-key text-primary mr-2"></i>Token Sesi &amp; Regenerasi</h6>
                                <p class="small text-muted mb-0">Token 5 karakter acak otomatis dibuat untuk mencegah siswa memulai ujian sebelum pengawas membagikan token di ruang kelas. Token bisa di-generate ulang kapan saja.</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <h6 class="font-weight-bold text-dark"><i class="fas fa-layer-group text-primary mr-2"></i>Target Tingkat Kelas &amp; KKM Sesi</h6>
                                <p class="small text-muted mb-0">Tentukan <em>Target Kelas</em> (misal tingkat <code>7</code> atau kosong untuk semua tingkat) agar jadwal hanya muncul di siswa yang sesuai. Anda juga bisa mengisi KKM khusus sesi jika berbeda dari KKM default mapel.</p>
                            </div>
                            <div class="col-md-6 mb-3 mb-md-0">
                                <h6 class="font-weight-bold text-dark"><i class="fas fa-eye text-primary mr-2"></i>Tampilkan Nilai &amp; Penugasan Pengawas</h6>
                                <p class="small text-muted mb-0">Atur apakah nilai langsung muncul di riwayat siswa setelah klik Selesai. Admin/Operator dapat menugaskan guru sebagai pengawas per sesi &amp; ruang ujian.</p>
                            </div>
                        </div>
                        @if($isStaff)
                            <div class="mt-3 pt-3 border-top">
                                <a href="{{ route($baseRoute . '.exam_session.index') }}" class="btn btn-sm btn-primary">Kelola Jadwal Ujian <i class="fas fa-arrow-right ml-1"></i></a>
                            </div>
                        @endif
                    </div>
                </section>

                <!-- 6. Pelaksanaan, Ujian Siswa & Monitoring -->
                <section id="pelaksanaan">
                    <h2><i class="fas fa-desktop text-primary mr-2"></i> 5. Pengalaman Ujian Siswa, Keamanan &amp; Live Monitoring</h2>
                    <p>Selama ujian berlangsung, sisi siswa dan sisi pengawas/admin saling terhubung secara real-time.</p>

                    <div class="doc-step-box">
                        <h4 class="mt-0"><i class="fas fa-mobile-alt text-primary mr-2"></i> Fitur Halaman Pengerjaan Siswa (Mobile &amp; Desktop)</h4>
                        <ul class="mb-0">
                            <li><strong>Anti Auto-Translate &amp; Mode Fokus:</strong> Halaman login memakai ikon vektor inline + penanda <code>lang="id" translate="no"</code> agar teks ikon tidak berubah acak saat browser HP mendeteksi bahasa Indonesia. Saat ujian berlangsung, header/footer umum dan navigasi bawah HP disembunyikan agar siswa fokus penuh pada soal.</li>
                            <li><strong>Auto-Save Real-Time:</strong> Setiap jawaban PG, PG Kompleks, Benar/Salah, Menjodohkan, Esai, maupun tanda <em>Ragu-ragu</em> langsung tersimpan ke server dengan indikator status di bilah atas.</li>
                            <li><strong>Blokir Pengiriman Jika Belum Lengkap:</strong> Jika siswa menekan <strong>Selesai &amp; Kumpulkan</strong> padahal masih ada soal kosong (atau pernyataan Grid / pasangan Menjodohkan belum lengkap seluruh baris), sistem <strong>menolak pengiriman</strong> dan memunculkan daftar tombol nomor soal yang belum diisi agar siswa dapat langsung melompat ke nomor tersebut.</li>
                            <li><strong>Deteksi Pelanggaran (Anti-Cheat):</strong> Perpindahan tab/aplikasi dicatat server: peringatan 1–3 mengurangi sisa waktu 2 menit; pelanggaran ke-4 dan seterusnya memicu diskualifikasi dan pengumpulan otomatis.</li>
                        </ul>
                    </div>

                    <div class="doc-step-box">
                        <h4 class="mt-0"><i class="fas fa-shield-alt text-warning mr-2"></i> Tindakan Darurat di Monitoring &amp; Reset Ujian</h4>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered bg-white mb-3">
                                <thead class="bg-light">
                                    <tr>
                                        <th style="width: 190px;">Aksi</th>
                                        <th>Fungsi &amp; Kapan Digunakan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td class="font-weight-bold text-warning"><i class="fas fa-undo mr-1"></i> Reset Status (Monitoring)</td>
                                        <td>Mengizinkan siswa yang sempat terputus koneksi/kehabisan perangkat masuk ulang dan melanjutkan sisa waktu ujiannya.</td>
                                    </tr>
                                    <tr>
                                        <td class="font-weight-bold text-danger"><i class="fas fa-stop-circle mr-1"></i> Stop / Force Submit</td>
                                        <td>Menghentikan sesi peserta dari server dan otomatis menghitung skor jawaban yang sudah masuk.</td>
                                    </tr>
                                    <tr>
                                        <td class="font-weight-bold text-primary"><i class="fas fa-calculator mr-1"></i> Hitung Ulang Nilai</td>
                                        <td>Di halaman Hasil/Reset Ujian, menghitung ulang nilai seluruh peserta pada sesi tersebut (berguna jika ada koreksi kunci jawaban) tanpa menimpa skor esai manual.</td>
                                    </tr>
                                    <tr>
                                        <td class="font-weight-bold text-danger"><i class="fas fa-trash-alt mr-1"></i> Hapus Attempt / Reset Sesi</td>
                                        <td>Menghapus riwayat pengerjaan satu siswa atau seluruh sesi agar dapat mengulang ujian; bila waktu sesi sudah lewat, sistem otomatis mengaktifkan &amp; memperpanjang sesi.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        @if($isStaff)
                            <div class="d-flex flex-wrap" style="gap: 8px;">
                                <a href="{{ route($baseRoute . '.monitoring.index') }}" class="btn btn-sm btn-primary">Buka Monitoring Ujian</a>
                                <a href="{{ route($baseRoute . '.recap.exam_result') }}" class="btn btn-sm btn-outline-danger">Hasil &amp; Reset Ujian</a>
                            </div>
                        @endif
                    </div>
                </section>

                <!-- 7. Evaluasi, Koreksi & Analisis Butir Soal -->
                <section id="evaluasi">
                    <h2><i class="fas fa-chart-line text-primary mr-2"></i> 6. Koreksi Esai, Rekap Nilai &amp; Analisis Butir Soal (CTT)</h2>
                    <p>Setelah peserta menyelesaikan ujian, guru dan admin dapat melakukan penilaian esai, memverifikasi ketuntasan KKM, serta mengaudit kualitas tiap butir soal.</p>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <div class="card h-100 border-success shadow-sm">
                                <div class="card-body d-flex flex-column">
                                    <h5 class="font-weight-bold text-success"><i class="fas fa-check-double mr-1"></i> Koreksi Esai</h5>
                                    <p class="small flex-grow-1">Skor soal objektif (PG, PG Kompleks, Grid, Menjodohkan) dihitung otomatis. Gunakan fitur <strong>Fokus Esai Saja</strong>, lihat bobot maksimal tiap soal, lalu klik <strong>Simpan &amp; Lanjut</strong> untuk menilai seluruh peserta dengan cepat tanpa mengubah skor objektif.</p>
                                    @if($isStaff)
                                        <a href="{{ route($baseRoute . '.correction.index') }}" class="btn btn-sm btn-outline-success btn-block mt-2">Mulai Koreksi</a>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4 mb-3">
                            <div class="card h-100 border-info shadow-sm">
                                <div class="card-body d-flex flex-column">
                                    <h5 class="font-weight-bold text-info"><i class="fas fa-list-ol mr-1"></i> Rekap Hasil Ujian</h5>
                                    <p class="small flex-grow-1">Menampilkan ringkasan nilai rata-rata, tertinggi, terendah, persentase kelulusan KKM, serta daftar nilai per peserta. Dilengkapi fitur <strong>Cetak Laporan</strong>, <strong>Hitung Ulang Skor</strong>, serta detail lembar jawab tiap siswa.</p>
                                    @if($isStaff)
                                        <a href="{{ route($baseRoute . '.recap.exam_result') }}" class="btn btn-sm btn-outline-info btn-block mt-2">Lihat Rekap Nilai</a>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4 mb-3">
                            <div class="card h-100 border-primary shadow-sm">
                                <div class="card-body d-flex flex-column">
                                    <h5 class="font-weight-bold text-primary"><i class="fas fa-chart-pie mr-1"></i> Analisis Butir Soal (CTT)</h5>
                                    <p class="small flex-grow-1">Menganalisis kualitas butir secara ilmiah berdasarkan peserta selesai (<code>completed</code>), mendukung filter per <strong>Kelas/Rombel</strong>, tab <strong>Kualitas Butir &amp; Pengecoh</strong>, tab <strong>Matriks Jawaban Siswa</strong>, <strong>Cetak Laporan</strong>, dan <strong>Export Excel 2 Sheet</strong>.</p>
                                    @if($isStaff)
                                        <a href="{{ route($baseRoute . '.recap.item_analysis') }}" class="btn btn-sm btn-outline-primary btn-block mt-2">Buka Analisis Butir</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="alert doc-alert doc-alert-success p-3 mb-0">
                        <h6 class="font-weight-bold mb-1"><i class="fas fa-graduation-cap mr-1"></i> Cara Membaca Indikator Analisis Butir Soal</h6>
                        <ul class="mb-0 small pl-3">
                            <li><strong>Tingkat Kesukaran (<em>P</em>):</strong> Proporsi jawaban benar (atau rata-rata skor dibagi bobot maks untuk esai). <code>&gt;0.70</code> = Mudah, <code>0.30–0.70</code> = Sedang (Ideal), <code>&lt;0.30</code> = Sukar.</li>
                            <li><strong>Daya Pembeda (<em>D</em>):</strong> Selisih proporsi benar kelompok atas (27% skor tertinggi) dikurangi kelompok bawah (27% skor terendah). Nilai <code>&ge;0.30</code> = Baik/Sangat Baik, <code>0.20–0.29</code> = Cukup, <code>&lt;0.20</code> = Jelek, dan nilai negatif (<code>&lt;0.00</code>) menandakan soal terbalik / perlu cek kunci.</li>
                            <li><strong>Analisis Pengecoh (PG):</strong> Menampilkan persentase pemilih tiap opsi A–E serta perbandingan kelompok atas vs bawah untuk mendeteksi pengecoh pasif (tidak dipilih) atau pengecoh ambigu.</li>
                        </ul>
                    </div>
                </section>

                <!-- 8. Cetak Kelengkapan Administrasi -->
                <section id="cetak">
                    <h2><i class="fas fa-print text-primary mr-2"></i> 7. Cetak Kelengkapan Administrasi Ujian</h2>
                    <p>Menu <strong>Cetak Administrasi</strong> menyediakan seluruh dokumen fisik ujian siap cetak dengan kop surat lembaga yang telah diatur di Data Lembaga.</p>

                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <ul class="list-group shadow-sm">
                                <li class="list-group-item">
                                    <strong><i class="fas fa-calendar text-primary mr-1"></i> Jadwal Ujian</strong>
                                    <div class="small text-muted">Rekap jadwal pelaksanaan per sesi untuk ditempel di papan pengumuman.</div>
                                </li>
                                <li class="list-group-item">
                                    <strong><i class="fas fa-door-closed text-primary mr-1"></i> Peserta per Ruang &amp; Kartu Meja</strong>
                                    <div class="small text-muted">Daftar pembagian ruang serta kartu meja/peserta lengkap dengan QR/foto/NIS.</div>
                                </li>
                                <li class="list-group-item">
                                    <strong><i class="fas fa-clipboard-list text-primary mr-1"></i> Daftar Hadir Peserta</strong>
                                    <div class="small text-muted">Form tanda tangan peserta per ruangan ujian.</div>
                                </li>
                            </ul>
                        </div>
                        <div class="col-md-6 mb-2">
                            <ul class="list-group shadow-sm">
                                <li class="list-group-item">
                                    <strong><i class="fas fa-user-check text-primary mr-1"></i> Absen Pengawas &amp; Berita Acara</strong>
                                    <div class="small text-muted">Presensi pengawas ruang dan berita acara resmi pelaksanaan per mata pelajaran (khusus Admin/Operator).</div>
                                </li>
                                <li class="list-group-item">
                                    <strong><i class="fas fa-book-open text-primary mr-1"></i> Catatan Kejadian &amp; Denah Ruang</strong>
                                    <div class="small text-muted">Buku catatan kejadian harian ujian dan visualisasi denah tempat duduk peserta per ruang (khusus Admin/Operator).</div>
                                </li>
                                <li class="list-group-item">
                                    <strong><i class="fas fa-gavel text-primary mr-1"></i> Tata Tertib Peserta &amp; Pengawas</strong>
                                    <div class="small text-muted">Lembar tata tertib resmi siap cetak untuk peserta dan pengawas ruang (khusus Admin/Operator).</div>
                                </li>
                            </ul>
                        </div>
                    </div>

                    @if($isStaff)
                        <div class="mt-3 d-flex flex-wrap" style="gap: 8px;">
                            <a href="{{ route($baseRoute . '.report.exam_schedule') }}" class="btn btn-sm btn-light border">Cetak Jadwal</a>
                            <a href="{{ route($baseRoute . '.report.student_room.index') }}" class="btn btn-sm btn-light border">Peserta per Ruang</a>
                            <a href="{{ route($baseRoute . '.report.attendance.index') }}" class="btn btn-sm btn-light border">Daftar Hadir</a>
                            @if($isAdminOrOperator)
                                <a href="{{ route('admin.report.desk_card.index') }}" class="btn btn-sm btn-light border">Kartu Meja</a>
                                <a href="{{ route('admin.report.berita_acara.index') }}" class="btn btn-sm btn-light border">Berita Acara</a>
                            @endif
                        </div>
                    @endif
                </section>

                <hr class="my-5">
                <div class="text-center text-muted small pb-2">
                    <i class="fas fa-code mr-1"></i> E-Ujian PRO &copy; {{ date('Y') }} &mdash; Panduan Penggunaan Sistem
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        var sections = $('.doc-content section[id]');

        $(window).on('scroll', function() {
            var scrollPos = $(window).scrollTop() + 140;
            sections.each(function() {
                var top = $(this).offset().top;
                var height = $(this).outerHeight();
                var id = $(this).attr('id');
                if (scrollPos >= top && scrollPos < top + height) {
                    $('#guide-nav a').removeClass('active');
                    $('#guide-nav a[href="#' + id + '"]').addClass('active');
                }
            });
        });

        $('#guide-nav a, .doc-mobile-toc a').on('click', function(event) {
            if (this.hash !== '') {
                event.preventDefault();
                var hash = this.hash;
                var target = $(hash);
                if (target.length) {
                    $('html, body').animate({
                        scrollTop: target.offset().top - 72
                    }, 450);
                }
            }
        });
    });
</script>
@endpush
