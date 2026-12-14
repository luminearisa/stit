<?php
declare(strict_types=1);

/**
 * Definisi form test per menu Presensi.
 * - Tambah/ubah soal di sini (berlaku untuk semua event).
 * - Per event bisa dioverride lewat key "tests" pada data event (events.json),
 *   formatnya sama: ['pre_test' => ['title' => ..., 'questions' => [...]]].
 */
$test_forms = [
    'pre_test' => [
        'title'       => 'Pretest Pelatihan Auditor AMI Desember 2026',
        'description' => 'Tujuan Pretest ini adalah mengidentifikasi sejauh mana peserta sudah memahami topik yang akan dipelajari.',
        'identity'    => [
            ['key' => 'name',     'label' => 'Nama',  'placeholder' => 'Nama lengkap', 'max' => 200],
            ['key' => 'whatsapp', 'label' => 'No WA', 'placeholder' => '08xxxxxxxxxx', 'max' => 30],
        ],
        'questions'   => [
            [
                'id' => 'q1',
                'text' => 'Dalam siklus Sistem Penjaminan Mutu Internal (PPEPP) di perguruan tinggi, Audit Mutu Internal (AMI) menempati posisi strategis pada tahap Evaluasi (E) yang berfungsi untuk...',
                'options' => [
                    'A' => 'Menjatuhkan sanksi administratif kepada program studi yang tidak mencapai target akreditasi',
                    'B' => 'Menggantikan peran audit keuangan internal dalam memeriksa penggunaan dana hibah penelitian',
                    'C' => 'Memotret ketercapaian standar mutu secara objektif sebagai dasar tindakan pengendalian dan peningkatan',
                    'D' => 'Menyusun ulang dokumen kebijakan mutu dan SOP unit kerja yang belum lengkap saat visitasi',
                ],
            ],
            [
                'id' => 'q2',
                'text' => "Seorang auditor ditugaskan mengaudit unit kerja yang dipimpin oleh sahabat dekatnya. Dokumen evaluasi kinerja tidak ditemukan karena staf penyimpannya cuti, lalu pimpinan unit meminta auditor mencatat status 'Sesuai' dengan janji file dikirim besok. Jika disetujui, prinsip audit yang dilanggar adalah...",
                'options' => [
                    'A' => 'Kerahasiaan dan pendekatan berbasis risiko',
                    'B' => 'Independensi dan pendekatan berbasis bukti',
                    'C' => 'Penyajian yang adil dan kerahasiaan',
                    'D' => 'Profesionalisme dan keterbukaan pikiran',
                ],
            ],
            [
                'id' => 'q3',
                'text' => 'Setelah menemukan banyak tabung APAR laboratorium kedaluwarsa, auditor memfotonya dan membagikannya ke grup WhatsApp umum dosen agar unit lain lebih teliti. Tindakan tersebut melanggar prinsip...',
                'options' => [
                    'A' => 'Independensi (Independence)',
                    'B' => 'Pendekatan berbasis bukti (Evidence-Based Approach)',
                    'C' => 'Pendekatan berbasis risiko (Risk-Based Approach)',
                    'D' => 'Kerahasiaan (Confidentiality)',
                ],
            ],
            [
                'id' => 'q4',
                'text' => 'Saat mengaudit prodi yang belum memiliki SOP Validasi RPS, Kaprodi meminta bantuan auditor untuk langsung membuatkan draf SOP tersebut di sela waktu audit. Sikap paling tepat bagi auditor adalah...',
                'options' => [
                    'A' => 'Membantu membuatkan draf SOP agar temuan dapat langsung ditutup hari itu juga',
                    'B' => 'Menolak secara santun karena auditor berperan sebagai mitra evaluasi, bukan konsultan pembuat dokumen unit kerja',
                    'C' => 'Meminta anggota tim auditor lain menyusun SOP sementara ketua tim melanjutkan wawancara',
                    'D' => "Mencatat status 'Sesuai' asalkan Kaprodi berjanji menyusun SOP dalam satu minggu",
                ],
            ],
            [
                'id' => 'q5',
                'text' => 'Data awal menunjukkan 35% dosen terlambat mengunggah nilai akhir ke SIAKAD melewati batas H+14 UAS. Kalimat pertanyaan wawancara auditor yang paling objektif adalah...',
                'options' => [
                    'A' => "'Kenapa bagian akademik membiarkan 35% dosen terlambat menginput nilai dan tidak memberi sanksi tegas?'",
                    'B' => "'Apakah Bapak tidak tahu bahwa standar penilaian mewajibkan nilai masuk maksimal 14 hari setelah UAS?'",
                    'C' => "'Berdasarkan rekap SIAKAD, terdapat 35% nilai masuk melewati H+14 UAS. Bagaimana mekanisme pemantauan dan pengingat dari fakultas kepada dosen pengampu?'",
                    'D' => "'Saya dengar dari mahasiswa bahwa pengumuman nilai di fakultas ini memang selalu terlambat, betul begitu ya Pak?'",
                ],
            ],
            [
                'id' => 'q6',
                'text' => 'Seorang dosen muda mengaudit prodi yang dipimpin Guru Besar senior yang menolak menunjukkan bukti Tracer Study dengan nada tinggi. Respons auditor yang paling diplomatis adalah...',
                'options' => [
                    'A' => 'Menghormati wibawa beliau secara personal, lalu menjelaskan bahwa pendokumentasian bukti diperlukan untuk membantu rekam jejak akreditasi prodi sebelum meminta staf admin menunjukkan rekap datanya',
                    'B' => "Langsung mencatat status 'Sesuai' pada daftar tilik demi menjaga etika kolegialitas",
                    'C' => 'Menegur Guru Besar tersebut dengan tegas bahwa dalam ruang audit tidak ada jabatan akademik',
                    'D' => 'Melewati butir standar Tracer Study tersebut dan memindahkannya ke laporan tahun depan',
                ],
            ],
            [
                'id' => 'q7',
                'text' => 'Pada tahap Desk Evaluation, laporan kinerja prodi mengklaim 100% mata kuliah memiliki RPS, namun portal SIAKAD hanya mencatat 75% unggahan. Langkah auditor adalah...',
                'options' => [
                    'A' => 'Langsung menerbitkan formulir Ketidaksesuaian (KTS) Mayor sebelum hari visitasi',
                    'B' => 'Mengubah angka pada laporan kinerja program studi agar sama dengan data SIAKAD',
                    'C' => 'Menandai perbedaan data tersebut sebagai red flag pada Audit Checklist untuk diklarifikasi dan diverifikasi buktinya saat visitasi lapangan',
                    'D' => 'Mengabaikan data SIAKAD karena laporan kinerja memiliki kekuatan hukum lebih tinggi',
                ],
            ],
            [
                'id' => 'q8',
                'text' => "Standar SPMI menetapkan mahasiswa pendaftar sidang skripsi wajib bimbingan minimal 8 kali. Penulisan target 'Bukti Objektif' yang paling spesifik pada Audit Checklist adalah...",
                'options' => [
                    'A' => 'Cek kelengkapan berkas skripsi dan wawancara Kaprodi',
                    'B' => 'Dokumen administrasi akademik program studi yang relevan',
                    'C' => 'Pernyataan lisan Koordinator Skripsi bahwa mahasiswa telah dibimbing rutin',
                    'D' => 'SK Pembimbing Skripsi, sampling 10 logbook bimbingan lulusan terakhir, dan lembar verifikasi syarat pendaftaran sidang',
                ],
            ],
            [
                'id' => 'q9',
                'text' => 'Tujuan utama sesi internal tim auditor (Caucus) selama 15–20 menit tepat sebelum Closing Meeting adalah...',
                'options' => [
                    'A' => 'Memberikan kesempatan auditee mencetak dokumen yang belum sempat disiapkan',
                    'B' => 'Menyamakan persepsi antar-anggota tim auditor dan menyepakati klasifikasi temuan (KS, OB, KTS) berdasarkan bukti objektif sebelum disampaikan kepada auditee',
                    'C' => 'Menyusun jadwal audit tahun berikutnya bersama pimpinan fakultas',
                    'D' => 'Melakukan pengisian kuesioner kepuasan layanan auditee terhadap kinerja auditor',
                ],
            ],
            [
                'id' => 'q10',
                'text' => 'Saat Opening Meeting dimulai, Kaprodi memutar video profil dan presentasi selama 25 menit dari total durasi audit 2 jam. Tindakan tepat Ketua Tim Auditor adalah...',
                'options' => [
                    'A' => 'Mengintervensi secara sopan pada jeda presentasi, mengapresiasi capaian prodi, lalu mengingatkan kesepakatan alokasi waktu pada Audit Plan agar seluruh standar sempat terverifikasi',
                    'B' => 'Membiarkan Kaprodi menyelesaikan presentasinya hingga waktu wawancara utama habis',
                    'C' => 'Menghentikan presentasi secara tiba-tiba dengan nada keras dan menyatakan prodi tidak siap diaudit',
                    'D' => 'Langsung menutup rapat pembukaan dan membawa pulang seluruh berkas',
                ],
            ],
            [
                'id' => 'q11',
                'text' => "Buku log inspeksi K3 laboratorium terisi centang 'Baik' bulan berjalan, tetapi fisik tabung APAR di dinding ruangan kedaluwarsa 4 bulan lalu. Kesimpulan audit yang benar adalah...",
                'options' => [
                    'A' => "Mencatat status 'Sesuai' karena buku log inspeksi telah diisi dan ditandatangani laboran",
                    'B' => 'Mencatat status Observasi karena kesalahan hanya pada penulisan label tabung',
                    'C' => 'Mencatat sebagai ketidaksesuaian karena bukti fisik observasi lapangan mengalahkan catatan administratif pada buku log',
                    'D' => 'Meminta laboran memperbaiki catatan buku log agar sesuai tanggal tabung',
                ],
            ],
            [
                'id' => 'q12',
                'text' => 'Kaprodi menyodorkan 3 map tebal berisi RPS dan BAP yang sangat lengkap di atas meja saat audit dimulai. Agar terhindar dari jebakan golden sample, auditor sebaiknya...',
                'options' => [
                    'A' => 'Menolak memeriksa 3 map di atas meja karena pasti berkas rekayasa',
                    'B' => 'Menerima dan memeriksa berkas tersebut sebagai sampel awal, lalu meminta Admin membuka SIAKAD untuk memilih 5–8 mata kuliah lain secara acak dari berbagai semester',
                    'C' => 'Hanya memeriksa 3 map yang telah disiapkan Kaprodi karena sudah mewakili populasi',
                    'D' => 'Meminta Kaprodi memilihkan 5 map tambahan lagi dari lemari arsip prodi',
                ],
            ],
            [
                'id' => 'q13',
                'text' => 'Dari sampling acak 5 berkas lulusan sidang skripsi, ditemukan 2 mahasiswa yang logbook bimbingannya hanya terisi 4 kali (standar min. 8 kali) karena prodi belum memiliki mekanisme verifikasi syarat sidang. Klasifikasi temuan yang tepat adalah...',
                'options' => [
                    'A' => 'Sesuai (KS), karena 3 dari 5 sampel mahasiswa lainnya memenuhi batas minimal',
                    'B' => 'Observasi (OB), karena mahasiswa tersebut sudah dinyatakan lulus ujian',
                    'C' => 'Ketidaksesuaian Minor (KTS Minor), karena hanya melibatkan 2 orang mahasiswa',
                    'D' => 'Ketidaksesuaian Mayor (KTS Mayor), karena terjadi kegagalan pengendalian sistemik pada pemenuhan syarat kelulusan akademik',
                ],
            ],
            [
                'id' => 'q14',
                'text' => 'Rumusan temuan PTK yang paling memenuhi kaidah P – L – O – R secara objektif adalah...',
                'options' => [
                    'A' => "'Dosen di Prodi Informatika kurang disiplin dalam memenuhi kewajiban tatap muka perkuliahan.'",
                    'B' => "'Ditemukan ketidaksesuaian pelaksanaan perkuliahan pada semester lalu di Prodi Informatika karena dosen tidak masuk mengajar.'",
                    'C' => "'Ditemukan pelaksanaan tatap muka perkuliahan kurang dari 14 kali pertemuan tanpa kelas pengganti pada Program Studi S1 Teknik Informatika. Berdasarkan rekap BAP di SIAKAD Semester Genap 2025/2026, mata kuliah Sistem Operasi Kelas B hanya terlaksana 10 kali pertemuan hingga nilai UAS terbit, tidak sesuai Standar Proses Pembelajaran (STD-PD-03).'",
                    'D' => "'Kaprodi Teknik Informatika lalai memantau kehadiran dosen praktisi pada mata kuliah Sistem Operasi Kelas B.'",
                ],
            ],
            [
                'id' => 'q15',
                'text' => 'Kepala Lab mengganti tabung APAR kedaluwarsa dengan tabung baru, lalu menerbitkan SOP Inspeksi K3 Bulanan beserta kartu kendali pengingat masa berlaku pada setiap tabung. Penerbitan SOP Inspeksi K3 Bulanan tersebut merupakan bentuk dari...',
                'options' => [
                    'A' => 'Koreksi (Correction)',
                    'B' => 'Tindakan Korektif (Corrective Action)',
                    'C' => 'Eskalasi Rapat Tinjauan Manajemen (RTM)',
                    'D' => 'Observasi Peningkatan (Opportunity for Improvement)',
                ],
            ],
        ],
    ],
];

// POST TEST memakai bank soal yang sama dengan PRE TEST, dengan urutan diacak
// mengikuti formulir aslinya. Cukup ubah daftar angka di bawah untuk mengatur ulang.
$amiQuestions = $test_forms['pre_test']['questions'];
$test_forms['post_test'] = [
    'title'       => 'Posttest Pelatihan Auditor AMI Desember 2026',
    'description' => 'Tujuan utama post test adalah mengukur tingkat pemahaman dan penguasaan peserta terhadap materi setelah proses pembelajaran, pelatihan, atau tindakan berlangsung.',
    'identity'    => $test_forms['pre_test']['identity'],
    'questions'   => array_map(
        static fn(int $number): array => $amiQuestions[$number - 1],
        [7, 2, 8, 4, 11, 12, 1, 3, 14, 13, 9, 6, 15, 5, 10]
    ),
];

$test_forms['evaluasi'] = [
    'title'       => 'Lembar Evaluasi Kegiatan Pelatihan AMI',
    'description' => "Assalamu'alaikum Warahmatullahi Wabarakatuh. Terima kasih atas partisipasi Bapak/Ibu dalam kegiatan Pelatihan Audit Mutu Internal (AMI). Kami memohon kesediaan Bapak/Ibu memberikan penilaian dan masukan secara objektif melalui lembar evaluasi ini.",
    'identity'    => $test_forms['pre_test']['identity'],
    'questions'   => [
        [
            'id' => 'institution', 'type' => 'text', 'section' => 'Identitas Peserta',
            'text' => 'Instansi', 'placeholder' => 'Nama instansi / perguruan tinggi', 'max' => 200,
        ],

        [
            'id' => 's1', 'type' => 'radio', 'layout' => 'scale', 'section' => 'B. Penilaian Peserta',
            'aspect' => 'Sarana dan Prasarana',
            'text' => 'Ketersediaan dan kelayakan fasilitas pelatihan, seperti ruang kegiatan, tempat duduk, pencahayaan, pendingin ruangan, dan kebersihan tempat.',
            'options' => [1 => 'Sangat Kurang', 2 => 'Kurang', 3 => 'Cukup', 4 => 'Baik', 5 => 'Sangat Baik'],
        ],
        [
            'id' => 's2', 'type' => 'radio', 'layout' => 'scale', 'aspect' => 'Sarana dan Prasarana',
            'text' => 'Kualitas fasilitas pendukung, seperti LCD/proyektor, sound system, jaringan internet, serta perlengkapan pelatihan lainnya.',
            'options' => [1 => 'Sangat Kurang', 2 => 'Kurang', 3 => 'Cukup', 4 => 'Baik', 5 => 'Sangat Baik'],
        ],
        [
            'id' => 's3', 'type' => 'radio', 'layout' => 'scale', 'aspect' => 'Panitia dan Pelayanan',
            'text' => 'Keramahan, responsivitas, kedisiplinan, serta kesiapan panitia dalam memberikan pelayanan dan membantu kebutuhan peserta selama kegiatan.',
            'options' => [1 => 'Sangat Kurang', 2 => 'Kurang', 3 => 'Cukup', 4 => 'Baik', 5 => 'Sangat Baik'],
        ],
        [
            'id' => 's4', 'type' => 'radio', 'layout' => 'scale', 'aspect' => 'Panitia dan Pelayanan',
            'text' => 'Ketepatan waktu pelaksanaan, keteraturan registrasi, pengelolaan acara, serta kesesuaian pelaksanaan kegiatan dengan rundown.',
            'options' => [1 => 'Sangat Kurang', 2 => 'Kurang', 3 => 'Cukup', 4 => 'Baik', 5 => 'Sangat Baik'],
        ],
        [
            'id' => 's5', 'type' => 'radio', 'layout' => 'scale', 'aspect' => 'Narasumber',
            'text' => 'Penguasaan materi, kompetensi, dan kemampuan narasumber dalam menyampaikan materi secara jelas, sistematis, dan mudah dipahami.',
            'options' => [1 => 'Sangat Kurang', 2 => 'Kurang', 3 => 'Cukup', 4 => 'Baik', 5 => 'Sangat Baik'],
        ],
        [
            'id' => 's6', 'type' => 'radio', 'layout' => 'scale', 'aspect' => 'Materi Pelatihan',
            'text' => 'Kesesuaian materi dengan kebutuhan peserta, khususnya terkait SPMI, siklus PPEPP, kompetensi auditor, audit checklist, verifikasi bukti, dan penyusunan laporan AMI.',
            'options' => [1 => 'Sangat Kurang', 2 => 'Kurang', 3 => 'Cukup', 4 => 'Baik', 5 => 'Sangat Baik'],
        ],
        [
            'id' => 's7', 'type' => 'radio', 'layout' => 'scale', 'aspect' => 'Metode Pelatihan',
            'text' => 'Efektivitas metode penyampaian materi, diskusi, praktik, studi kasus, dan simulasi dalam meningkatkan pemahaman serta keterampilan peserta.',
            'options' => [1 => 'Sangat Kurang', 2 => 'Kurang', 3 => 'Cukup', 4 => 'Baik', 5 => 'Sangat Baik'],
        ],
        [
            'id' => 's8', 'type' => 'radio', 'layout' => 'scale', 'aspect' => 'Manfaat Pelatihan',
            'text' => 'Tingkat manfaat pelatihan dalam meningkatkan pengetahuan, kesiapan, dan kepercayaan diri Bapak/Ibu untuk melaksanakan Audit Mutu Internal di institusi masing-masing.',
            'options' => [1 => 'Sangat Kurang', 2 => 'Kurang', 3 => 'Cukup', 4 => 'Baik', 5 => 'Sangat Baik'],
        ],
        [
            'id' => 's9', 'type' => 'radio', 'layout' => 'scale', 'aspect' => 'Konsumsi dan Fasilitas Peserta',
            'text' => 'Kualitas dan kecukupan konsumsi, seminar kit, sertifikat, serta fasilitas pendukung lainnya yang diberikan kepada peserta.',
            'options' => [1 => 'Sangat Kurang', 2 => 'Kurang', 3 => 'Cukup', 4 => 'Baik', 5 => 'Sangat Baik'],
        ],
        [
            'id' => 's10', 'type' => 'radio', 'layout' => 'scale', 'aspect' => 'Penyelenggaraan Secara Umum',
            'text' => 'Kepuasan Bapak/Ibu secara keseluruhan terhadap penyelenggaraan Pelatihan Audit Mutu Internal (AMI) dan kesediaan merekomendasikan kegiatan serupa kepada rekan atau institusi lain.',
            'options' => [1 => 'Sangat Kurang', 2 => 'Kurang', 3 => 'Cukup', 4 => 'Baik', 5 => 'Sangat Baik'],
        ],

        [
            'id' => 'c1', 'type' => 'textarea', 'section' => 'C. Saran dan Masukan Peserta', 'required' => false,
            'text' => 'Materi apa yang paling bermanfaat bagi Bapak/Ibu dari kegiatan pelatihan ini?', 'max' => 1000,
        ],
        [
            'id' => 'c2', 'type' => 'textarea', 'required' => false,
            'text' => 'Aspek apa yang menurut Bapak/Ibu masih perlu diperbaiki dalam penyelenggaraan kegiatan ini?', 'max' => 1000,
        ],
        [
            'id' => 'c3', 'type' => 'textarea', 'required' => false,
            'text' => 'Materi atau topik apa yang Bapak/Ibu harapkan untuk pelatihan berikutnya?', 'max' => 1000,
        ],
        [
            'id' => 'c4', 'type' => 'checkbox', 'required' => false,
            'text' => 'Metode pelatihan apa yang lebih diharapkan untuk kegiatan berikutnya?',
            'options' => [
                'teori'     => 'Pendalaman materi/teori',
                'praktik'   => 'Praktik penyusunan dokumen AMI',
                'simulasi'  => 'Simulasi pelaksanaan audit lapangan',
                'kasus'     => 'Studi kasus temuan audit dan penyusunan NCR',
                'pendampingan' => 'Pendampingan implementasi SPMI',
                'lainnya'   => 'Lainnya',
            ],
        ],
        [
            'id' => 'c4_other', 'type' => 'text', 'required' => false,
            'text' => 'Lainnya (sebutkan bila memilih opsi Lainnya)', 'placeholder' => 'Tulis metode lain...', 'max' => 200,
        ],
        [
            'id' => 'c5', 'type' => 'textarea', 'required' => false,
            'text' => 'Saran dan masukan lainnya untuk STIT Al Wafi Bogor sebagai penyelenggara:', 'max' => 1000,
        ],

        [
            'id' => 'd1', 'type' => 'radio', 'section' => 'D. Penilaian Umum',
            'text' => 'Apakah Bapak/Ibu berminat mengikuti pelatihan lanjutan yang diselenggarakan STIT Al Wafi Bogor?',
            'options' => [
                'sangat' => 'Sangat berminat',
                'berminat' => 'Berminat',
                'cukup' => 'Cukup berminat',
                'tidak' => 'Tidak berminat',
            ],
        ],
    ],
];

/** Daftar key test yang tersedia. */
function test_form_keys(): array
{
    global $test_forms;
    return array_keys($test_forms);
}

/**
 * Ambil konfigurasi test, digabung dengan override milik event.
 * Override bisa mengganti title/description atau seluruh daftar questions.
 */
function test_form_config(string $key, array $override = []): ?array
{
    global $test_forms;
    if (!isset($test_forms[$key])) {
        return null;
    }

    $config = $test_forms[$key];
    foreach (['title', 'description'] as $field) {
        $value = $override[$field] ?? null;
        if (is_string($value) && trim($value) !== '') {
            $config[$field] = trim($value);
        }
    }

    if (!empty($override['questions']) && is_array($override['questions'])) {
        $questions = array_values(array_filter($override['questions'], 'is_array'));
        if ($questions) {
            $config['questions'] = $questions;
        }
    }

    return $config;
}
