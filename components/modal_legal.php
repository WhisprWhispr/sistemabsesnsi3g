<?php
// Komponen Modal Kebijakan Privasi & Syarat Ketentuan yang Tegas
?>
<!-- Modal Kebijakan Privasi -->
<div class="modal fade" id="modalKebijakanPrivasi" tabindex="-1" aria-labelledby="modalKebijakanPrivasiLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-light border-bottom py-3 px-4">
                <div class="d-flex align-items-center gap-2">
                    <div class="bg-primary bg-opacity-10 text-primary p-2 rounded-3">
                        <i class="bi bi-shield-lock-fill fs-5"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="modalKebijakanPrivasiLabel">Kebijakan Privasi</h5>
                        <small class="text-muted">Sistem Absensi Karyawan &bull; Berlaku Efektif <?= date('Y'); ?></small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4" style="font-size: 0.9rem; line-height: 1.6; color: #334155;">
                <div class="alert alert-info border-0 rounded-3 mb-3 small d-flex align-items-start gap-2">
                    <i class="bi bi-info-circle-fill fs-5 text-info flex-shrink-0 mt-1"></i>
                    <div>
                        Kebijakan Privasi ini menjelaskan bagaimana Sistem Absensi Karyawan mengumpulkan, memproses, menyimpan, dan melindungi data pribadi karyawan demi transparansi dan akuntabilitas operasional kerja.
                    </div>
                </div>

                <h6 class="fw-bold text-dark mt-3"><i class="bi bi-1-circle-fill text-primary me-1"></i> Data yang Dikumpulkan</h6>
                <p>Dalam menjalankan operasional presensi, sistem ini mengumpulkan beberapa data spesifik:</p>
                <ul class="mb-3 ps-3">
                    <li><strong>Data Identitas Diri:</strong> Nama Lengkap, Nomor Induk Kependudukan (NIK), Alamat Email, Nomor WhatsApp aktif, Jabatan, Departemen, dan Jadwal Shift Kerja.</li>
                    <li><strong>Data Geolocation (GPS Presisi):</strong> Titik koordinat garis lintang (latitude) dan garis bujur (longitude) perangkat pada saat karyawan menekan tombol Masuk atau Pulang.</li>
                    <li><strong>Data Biometrik & Visual:</strong> Foto profil diri dan swafoto wajah (selfie) real-time yang diambil langsung melalui kamera saat melakukan absensi atau mengunggah surat izin/cuti.</li>
                    <li><strong>Data Teknis Perangkat:</strong> Alamat IP (Internet Protocol), tipe peramban (browser), dan sistem operasi perangkat untuk mendeteksi anomali akses.</li>
                </ul>

                <h6 class="fw-bold text-dark mt-3"><i class="bi bi-2-circle-fill text-primary me-1"></i> Tujuan Penggunaan Data</h6>
                <ul class="mb-3 ps-3">
                    <li>Memverifikasi keabsahan kehadiran kerja (tepat waktu, terlambat, izin, cuti, atau dinas luar).</li>
                    <li>Menghitung rekapitulasi jam kerja, lembur, dan hak tunjangan kehadiran secara adil dan terukur.</li>
                    <li>Menjaga kedisiplinan dan kepatuhan terhadap aturan kerja yang telah ditetapkan perusahaan.</li>
                    <li>Mencegah kecurangan, duplikasi data, dan manipulasi absensi fiktif.</li>
                </ul>

                <h6 class="fw-bold text-dark mt-3"><i class="bi bi-3-circle-fill text-primary me-1"></i> Keamanan & Kerahasiaan Data</h6>
                <p class="mb-3">
                    Semua kata sandi akun dienkripsi menggunakan algoritma *hashing* aman satu arah (Bcrypt). Akses ke data kehadiran dan profil hanya diberikan kepada manajemen dan administrator HRD yang berwenang. Sistem menjamin tidak akan memperjualbelikan, menyewakan, atau menyebarluaskan data pribadi Anda kepada pihak ketiga yang tidak berkepentingan tanpa dasar hukum yang sah.
                </p>

                <h6 class="fw-bold text-dark mt-3"><i class="bi bi-4-circle-fill text-primary me-1"></i> Hak Pengguna</h6>
                <p class="mb-0">
                    Setiap karyawan berhak meninjau seluruh riwayat absensinya secara mandiri, mengajukan koreksi izin apabila terjadi kendala teknis melalui atasan/admin, serta meminta pembaruan data profil yang sah sesuai prosedur internal.
                </p>
            </div>
            <div class="modal-footer bg-light border-top py-2 px-4 justify-content-between">
                <a href="<?= base_url('auth/legal.php?tab=privasi'); ?>" target="_blank" class="small text-primary text-decoration-none fw-semibold">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Buka Halaman Lengkap
                </a>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-3 px-3 py-1" data-bs-dismiss="modal">
                        <i class="bi bi-arrow-left me-1"></i> Kembali
                    </button>
                    <button type="button" class="btn btn-primary btn-sm rounded-3 px-3 py-1" data-bs-dismiss="modal">
                        <i class="bi bi-check2 me-1"></i> Saya Mengerti
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Syarat & Ketentuan Tegas -->
<div class="modal fade" id="modalSyaratKetentuan" tabindex="-1" aria-labelledby="modalSyaratKetentuanLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-danger text-white border-bottom py-3 px-4">
                <div class="d-flex align-items-center gap-2">
                    <div class="bg-white bg-opacity-25 p-2 rounded-3 text-white">
                        <i class="bi bi-exclamation-octagon-fill fs-5"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-0" id="modalSyaratKetentuanLabel">Syarat & Ketentuan Tegas</h5>
                        <small class="text-white-50">Peraturan Kedisiplinan & Larangan Sistem Absensi Karyawan</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4" style="font-size: 0.9rem; line-height: 1.6; color: #334155;">
                <div class="alert alert-danger border-0 rounded-3 mb-3 small d-flex align-items-start gap-2">
                    <i class="bi bi-shield-slash-fill fs-5 text-danger flex-shrink-0 mt-1"></i>
                    <div>
                        <strong>PERINGATAN DISIPLIN KERJA:</strong> Penggunaan Sistem Absensi Karyawan tunduk pada integritas mutlak. Segala bentuk rekayasa atau pemalsuan data kehadiran akan ditindak tegas tanpa kompromi!
                    </div>
                </div>

                <h6 class="fw-bold text-dark mt-2"><i class="bi bi-check-circle-fill text-success me-1"></i> 1. Kewajiban Pengguna</h6>
                <ul class="mb-3 ps-3">
                    <li>Setiap akun karyawan bersifat <strong>pribadi dan rahasia</strong>. Karyawan dilarang membagikan username dan kata sandi kepada orang lain.</li>
                    <li>Wajib melakukan absensi secara <strong>mandiri</strong> pada jam kerja yang ditentukan melalui perangkat masing-masing.</li>
                    <li>Wajib mengaktifkan fitur <strong>GPS/Lokasi Akurasi Tinggi</strong> dan memberikan izin akses <strong>Kamera</strong> pada peramban saat melakukan absensi.</li>
                    <li>Absensi WFO hanya dapat dilakukan jika karyawan berada dalam radius kantor terdaftar. Absensi WFH dan Dinas Luar hanya berlaku bagi penugasan yang telah disetujui.</li>
                </ul>

                <h6 class="fw-bold text-danger mt-3"><i class="bi bi-x-circle-fill text-danger me-1"></i> 2. Larangan Keras (Zero Tolerance Policy)</h6>
                <p class="mb-2">Tindakan-tindakan berikut dikategorikan sebagai pelanggaran integritas berat:</p>
                <div class="border-start border-danger border-3 ps-3 mb-3 bg-danger bg-opacity-10 py-2 rounded-end">
                    <ul class="mb-0 ps-3 text-dark">
                        <li><strong>Dilarang Keras Menggunakan Fake GPS:</strong> Memakai aplikasi pihak ketiga, mock location, GPS spoofer, emulator, atau VPN untuk memalsukan titik keberadaan.</li>
                        <li><strong>Dilarang Keras Praktik Joki / Titip Absen:</strong> Meminta rekan kerja atau pihak lain melakukan absensi untuk akun Anda, atau mengabsenkan karyawan lain.</li>
                        <li><strong>Dilarang Keras Memanipulasi Kamera:</strong> Mengunggah foto cetakan, foto dari layar gawai lain, foto orang lain, atau menggunakan kamera virtual.</li>
                        <li><strong>Dilarang Keras Meretas Sistem:</strong> Mencoba membobol kode sistem, bypass validasi jarak radius, atau memanipulasi database server.</li>
                    </ul>
                </div>

                <h6 class="fw-bold text-danger mt-3"><i class="bi bi-hammer text-danger me-1"></i> 3. Sanksi Disipliner yang Tegas</h6>
                <p>Karyawan yang terbukti melakukan salah satu dari larangan di atas akan dikenakan sanksi berjenjang yang berlaku efektif seketika:</p>
                <ol class="mb-3 ps-3">
                    <li><strong>Pembatalan Absensi (Alpha/Mangkir):</strong> Catatan absensi fiktif langsung digugurkan dan dihitung alpa tanpa kompensasi gaji hari tersebut.</li>
                    <li><strong>Penerbitan Surat Peringatan (SP 1, SP 2, hingga SP 3):</strong> Serta pemotongan tunjangan kinerja bulanan.</li>
                    <li><strong>Pemutusan Hubungan Kerja (PHK) Secara Tidak Hormat:</strong> Diberhentikan dari perusahaan atas dasar pelanggaran etika dan kejujuran berat.</li>
                    <li><strong>Tuntutan Hukum:</strong> Tindakan pemalsuan identitas atau kerugian materiil akan diteruskan ke jalur hukum pidana sesuai ketentuan perundang-undangan RI (UU ITE & KUHP).</li>
                </ol>

                <h6 class="fw-bold text-dark mt-3"><i class="bi bi-shield-check text-primary me-1"></i> 4. Persetujuan</h6>
                <p class="mb-0">
                    Dengan membuat akun, masuk, dan menggunakan sistem ini, Anda menyatakan telah membaca, memahami, dan berjanji mematuhi seluruh Syarat & Ketentuan di atas dengan penuh tanggung jawab.
                </p>
            </div>
            <div class="modal-footer bg-light border-top py-2 px-4 justify-content-between">
                <a href="<?= base_url('auth/legal.php?tab=syarat'); ?>" target="_blank" class="small text-danger text-decoration-none fw-semibold">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Buka Halaman Lengkap
                </a>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-3 px-3 py-1" data-bs-dismiss="modal">
                        <i class="bi bi-arrow-left me-1"></i> Kembali
                    </button>
                    <button type="button" class="btn btn-danger btn-sm rounded-3 px-3 py-1" data-bs-dismiss="modal">
                        <i class="bi bi-shield-check me-1"></i> Saya Setuju & Siap Patuh
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

