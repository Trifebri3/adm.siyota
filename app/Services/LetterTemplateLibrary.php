<?php

namespace App\Services;

/**
 * Perpustakaan Template Surat Resmi YOTA Adiwidya Center.
 * Menyediakan 30 template surat profesional siap pakai untuk Word-like Editor.
 */
class LetterTemplateLibrary
{
    public static function all(): array
    {
        return [
            [
                'id'           => 'tanggapan-kolaborasi',
                'category'     => 'Kolaborasi & Kemitraan',
                'name'         => 'Tanggapan & Penerimaan Penawaran Kolaborasi',
                'doc_type'     => 'Surat Resmi',
                'code_segment' => 'B/ADM',
                'lampiran'     => '-',
                'perihal'      => 'Tanggapan dan Penerimaan Prinsip Penawaran Kolaborasi',
                'tujuan'       => "Pimpinan [Nama Instansi/Mitra]",
                'body_html'    => '<p>Menindaklanjuti surat penawaran kolaborasi dari [Nama Mitra] Nomor [Nomor Surat Mitra] tanggal [Tanggal Surat Mitra] perihal Penawaran Kolaborasi, kami menyampaikan apresiasi dan terima kasih atas inisiatif serta kepercayaan yang diberikan kepada Yota Ekosistem untuk menjajaki peluang kerja sama.</p>'
                    . '<p>Setelah mempelajari substansi dan ruang lingkup penawaran yang disampaikan, pada prinsipnya <strong>Yota Adiwidya Center, sebagai bagian dari Yayasan Yota Wujudkan Asa, menyambut baik dan menerima peluang kolaborasi tersebut.</strong> Kami memandang bahwa inisiatif ini memiliki potensi untuk membangun sinergi yang saling mendukung dalam pengembangan inovasi, teknologi, serta pemberdayaan masyarakat.</p>'
                    . '<p>Sebagai tindak lanjut dari penerimaan prinsip tersebut, kami memandang perlu adanya pembahasan dan penyelarasan lebih lanjut mengenai rincian pelaksanaan kerja sama, meliputi:</p>'
                    . '<ol>'
                    . '<li><strong>Ruang Lingkup dan Bentuk Kolaborasi</strong>, meliputi pembagian peran, kontribusi, tanggung jawab, serta bentuk implementasi kegiatan dari masing-masing pihak.</li>'
                    . '<li><strong>Dukungan Infrastruktur dan Sumber Daya</strong>, meliputi spesifikasi teknis, kebutuhan operasional, serta mekanisme pengelolaan bersama.</li>'
                    . '<li><strong>Jangka Waktu dan Mekanisme Kerja Sama</strong>, mencakup periode pelaksanaan, jadwal implementasi, evaluasi berkala, serta mekanisme perpanjangan.</li>'
                    . '<li><strong>Target dan Luaran Kolaborasi</strong>, mencakup hasil yang diharapkan, indikator keberhasilan, serta mekanisme pemantauan bersama.</li>'
                    . '</ol>'
                    . '<p>Demikian surat tanggapan ini kami sampaikan. Atas perhatian, inisiatif, dan kesempatan kolaborasi yang diberikan, kami mengucapkan terima kasih.</p>',
            ],
            [
                'id'           => 'penawaran-kerjasama',
                'category'     => 'Kolaborasi & Kemitraan',
                'name'         => 'Penawaran Kerja Sama / Kemitraan Strategis',
                'doc_type'     => 'MOU',
                'code_segment' => 'B/KMS',
                'lampiran'     => '1 (Satu) Berkas Proposal',
                'perihal'      => 'Penawaran Kerja Sama Program Inovasi dan Pengembangan Kapasitas',
                'tujuan'       => "Yth. Direktur / Pimpinan [Nama Instansi/Perusahaan]",
                'body_html'    => '<p>Dalam rangka memperluas dampak positif di bidang pendidikan, riset teknologi, dan pemberdayaan masyarakat, <strong>Yota Adiwidya Center</strong> bermaksud mengajukan penawaran kerja sama strategis kepada [Nama Instansi/Perusahaan].</p>'
                    . '<p>Adapun program yang kami tawarkan mencakup sinergi dalam bidang:</p>'
                    . '<ol>'
                    . '<li>Pengembangan riset terapan dan pelatihan teknologi tepat guna.</li>'
                    . '<li>Peningkatan kapasitas sumber daya manusia melalui workshop dan pendampingan.</li>'
                    . '<li>Publikasi bersama dan diseminasi pengetahuan bagi masyarakat luas.</li>'
                    . '</ol>'
                    . '<p>Sebagai bahan pertimbangan, bersama surat ini kami lampirkan ringkasan profil dan proposal kerja sama. Kami sangat terbuka untuk melaksanakan diskusi atau audiensi guna membahas detail implementasi lebih lanjut.</p>'
                    . '<p>Demikian surat penawaran ini kami sampaikan. Besar harapan kami agar kerja sama ini dapat terwujud dengan baik. Atas perhatian dan kesediaannya, kami ucapkan terima kasih.</p>',
            ],
            [
                'id'           => 'undangan-kegiatan',
                'category'     => 'Undangan & Acara',
                'name'         => 'Surat Undangan Rapat / Workshop / Seminar',
                'doc_type'     => 'Surat Undangan',
                'code_segment' => 'B/UND',
                'lampiran'     => '1 (Satu) Lembar Susunan Acara',
                'perihal'      => 'Undangan Kegiatan [Nama Kegiatan / Rapat]',
                'tujuan'       => "Bapak/Ibu [Nama Penerima]\n[Jabatan / Instansi]",
                'body_html'    => '<p>Sehubungan dengan akan dilaksanakannya kegiatan <strong>[Nama Kegiatan / Rapat Koordinasi]</strong> oleh Yota Adiwidya Center, dengan ini kami mengundang Bapak/Ibu untuk berkenan hadir pada kegiatan tersebut yang akan diselenggarakan pada:</p>'
                    . '<table style="width:100%;border-collapse:collapse;margin:10px 0;">'
                    . '<tr><td style="width:28%;padding:4px 0;">Hari / Tanggal</td><td style="width:4%;">:</td><td><strong>[Hari, Tanggal Bulan Tahun]</strong></td></tr>'
                    . '<tr><td style="padding:4px 0;">Waktu</td><td>:</td><td>[09.00 – 12.00 WIB]</td></tr>'
                    . '<tr><td style="padding:4px 0;">Tempat</td><td>:</td><td>[Lokasi / Link Zoom Meeting]</td></tr>'
                    . '<tr><td style="padding:4px 0;">Agenda</td><td>:</td><td>[Pembahasan Program &amp; Sinkronisasi Kegiatan]</td></tr>'
                    . '</table>'
                    . '<p>Mengingat pentingnya kegiatan ini, kami sangat mengharapkan kehadiran Bapak/Ibu tepat pada waktunya. Untuk konfirmasi kehadiran dapat menghubungi narahubung kami di nomor [Nomor WhatsApp].</p>'
                    . '<p>Demikian undangan ini kami sampaikan. Atas perhatian dan kehadirannya, kami mengucapkan terima kasih.</p>',
            ],
            [
                'id'           => 'permohonan-narasumber',
                'category'     => 'Undangan & Acara',
                'name'         => 'Permohonan Narasumber / Pembicara',
                'doc_type'     => 'Surat Permohonan',
                'code_segment' => 'B/PRM',
                'lampiran'     => '1 (Satu) Berkas Kerangka Acuan (TOR)',
                'perihal'      => 'Permohonan Kesediaan Menjadi Narasumber',
                'tujuan'       => "Yth. Bapak/Ibu [Nama Narasumber]\n[Jabatan / Instansi]",
                'body_html'    => '<p>Dalam rangka meningkatkan wawasan dan kompetensi peserta pada program <strong>[Nama Program/Seminar]</strong> yang diselenggarakan oleh Yota Adiwidya Center, kami bermaksud memohon kesediaan Bapak/Ibu untuk menjadi <strong>Narasumber</strong> dengan topik <em>"[Judul Materi]"</em>.</p>'
                    . '<p>Adapun pelaksanaan kegiatan tersebut dijadwalkan pada:</p>'
                    . '<table style="width:100%;border-collapse:collapse;margin:10px 0;">'
                    . '<tr><td style="width:28%;padding:4px 0;">Hari / Tanggal</td><td style="width:4%;">:</td><td>[Hari, Tanggal Bulan Tahun]</td></tr>'
                    . '<tr><td style="padding:4px 0;">Waktu Sesi</td><td>:</td><td>[10.00 – 11.30 WIB]</td></tr>'
                    . '<tr><td style="padding:4px 0;">Tempat / Media</td><td>:</td><td>[Lokasi / Daring via Zoom]</td></tr>'
                    . '</table>'
                    . '<p>Sebagai bahan acuan, bersama surat ini kami lampirkan Kerangka Acuan Kerja (TOR) kegiatan. Besar harapan kami Bapak/Ibu berkenan memenuhi permohonan ini.</p>'
                    . '<p>Demikian surat permohonan ini kami sampaikan. Atas perhatian, dukungan, dan kesediaannya, kami mengucapkan terima kasih.</p>',
            ],
            [
                'id'           => 'permohonan-audiensi',
                'category'     => 'Kolaborasi & Kemitraan',
                'name'         => 'Permohonan Audiensi / Kunjungan Resmi',
                'doc_type'     => 'Surat Permohonan',
                'code_segment' => 'B/AUD',
                'lampiran'     => '1 (Satu) Berkas Profil Lembaga',
                'perihal'      => 'Permohonan Audiensi dan Silaturahmi Lembaga',
                'tujuan'       => "Kepala / Pimpinan [Nama Instansi / Dinas]",
                'body_html'    => '<p>Dalam rangka memperkenalkan program kerja serta menjajaki potensi sinergi antara <strong>Yota Adiwidya Center</strong> dengan [Nama Instansi], kami bermaksud mengajukan permohonan audiensi dan silaturahmi bersama Bapak/Ibu beserta jajaran.</p>'
                    . '<p>Adapun agenda yang ingin kami sampaikan pada pertemuan audiensi tersebut antara lain:</p>'
                    . '<ol>'
                    . '<li>Pemaparan visi, misi, dan portofolio kegiatan Yota Adiwidya Center.</li>'
                    . '<li>Penyampaian rencana program kolaborasi di bidang inovasi dan pemberdayaan masyarakat.</li>'
                    . '<li>Diskusi peluang dukungan dan penyelarasan program daerah/instansi.</li>'
                    . '</ol>'
                    . '<p>Kami sangat fleksibel menyesuaikan jadwal audiensi sesuai dengan waktu luang Bapak/Ibu. Konfirmasi jadwal dapat disampaikan melalui kontak resmi kami di [Nomor Telepon/Email].</p>'
                    . '<p>Demikian permohonan ini kami sampaikan. Atas perhatian dan kesempatan yang diberikan, kami mengucapkan terima kasih.</p>',
            ],
            [
                'id'           => 'permohonan-sponsorship',
                'category'     => 'Kolaborasi & Kemitraan',
                'name'         => 'Permohonan Sponsorship / Dukungan Pendanaan',
                'doc_type'     => 'Surat Permohonan',
                'code_segment' => 'B/SPN',
                'lampiran'     => '1 (Satu) Berkas Proposal Sponsorship',
                'perihal'      => 'Permohonan Dukungan Sponsorship Kegiatan [Nama Kegiatan]',
                'tujuan'       => "Pimpinan / Head of CSR [Nama Perusahaan]",
                'body_html'    => '<p>Yota Adiwidya Center akan menyelenggarakan kegiatan <strong>[Nama Kegiatan]</strong> pada tanggal [Tanggal Pelaksanaan] di [Lokasi] dengan target peserta sebanyak [Jumlah] orang dari kalangan pelajar, mahasiswa, dan praktisi.</p>'
                    . '<p>Demi kelancaran dan keberhasilan acara tersebut, kami mengajak [Nama Perusahaan] untuk berpartisipasi sebagai <strong>Mitra Sponsor</strong>. Keterlibatan perusahaan Bapak/Ibu akan memberikan kontribusi nyata bagi pengembangan inovasi generasi muda sekaligus memperkuat citra positif perusahaan.</p>'
                    . '<p>Rincian paket kemitraan, manfaat publikasi, dan rencana anggaran biaya telah kami uraikan secara lengkap pada proposal terlampir.</p>'
                    . '<p>Demikian permohonan ini kami sampaikan. Atas perhatian dan kerja sama yang baik, kami mengucapkan terima kasih.</p>',
            ],
            [
                'id'           => 'surat-tugas',
                'category'     => 'Operasional & Internal',
                'name'         => 'Surat Tugas Resmi Personel',
                'doc_type'     => 'Surat Tugas',
                'code_segment' => 'A/STG',
                'lampiran'     => '-',
                'perihal'      => 'Penugasan Personel untuk [Nama Kegiatan / Misi]',
                'tujuan'       => "Seluruh Personel yang Tercantum di Bawah Ini",
                'body_html'    => '<p>Sehubungan dengan pelaksanaan kegiatan <strong>[Nama Kegiatan]</strong> yang diselenggarakan pada tanggal [Tanggal Mulai] s.d. [Tanggal Selesai] di [Lokasi], dengan ini Pimpinan Yota Adiwidya Center menugaskan nama-nama berikut:</p>'
                    . '<table style="width:100%;border-collapse:collapse;margin:12px 0;" border="1">'
                    . '<tr style="background:#f1f5f9;"><th style="padding:6px;text-align:center;width:8%;">No</th><th style="padding:6px;text-align:left;">Nama Lengkap</th><th style="padding:6px;text-align:left;">Jabatan</th><th style="padding:6px;text-align:left;">Peran Tugas</th></tr>'
                    . '<tr><td style="padding:6px;text-align:center;">1</td><td style="padding:6px;">[Nama Personel 1]</td><td style="padding:6px;">[Project Officer]</td><td style="padding:6px;">[Ketua Tim]</td></tr>'
                    . '<tr><td style="padding:6px;text-align:center;">2</td><td style="padding:6px;">[Nama Personel 2]</td><td style="padding:6px;">[Staff Program]</td><td style="padding:6px;">[Anggota]</td></tr>'
                    . '</table>'
                    . '<p>Kepada nama-nama yang ditugaskan diharapkan dapat melaksanakan tugas dengan penuh tanggung jawab serta menyampaikan laporan hasil pelaksanaan kegiatan kepada Pimpinan selambat-lambatnya 3 (tiga) hari kerja setelah kegiatan berakhir.</p>'
                    . '<p>Demikian surat tugas ini diterbitkan untuk dipergunakan sebagaimana mestinya.</p>',
            ],
            [
                'id'           => 'surat-keputusan',
                'category'     => 'Keputusan & Legal',
                'name'         => 'Surat Keputusan (SK) Penetapan / Pengangkatan',
                'doc_type'     => 'Surat Keputusan',
                'code_segment' => 'A/SK',
                'lampiran'     => '1 (Satu) Lampiran',
                'perihal'      => 'Keputusan tentang [Judul Penetapan / Pengangkatan]',
                'tujuan'       => "Seluruh Unit Kerja & Pihak Terkait di Lingkungan Yota Adiwidya Center",
                'body_html'    => '<p style="text-align:center;text-indent:0;"><strong>SURAT KEPUTUSAN PIMPINAN YOTA ADIWIDYA CENTER</strong><br>Tentang: [Judul Keputusan]</p>'
                    . '<p><strong>Menimbang:</strong></p>'
                    . '<ol>'
                    . '<li>Bahwa dalam rangka meningkatkan efektivitas tata kelola organisasi dan pelaksanaan program kerja tahun [Tahun], dipandang perlu menetapkan [Objek Keputusan].</li>'
                    . '<li>Bahwa nama/ketentuan yang tercantum dalam keputusan ini dipandang cakap dan memenuhi syarat untuk ditetapkan.</li>'
                    . '</ol>'
                    . '<p><strong>Mengingat:</strong> Anggaran Dasar dan Anggaran Rumah Tangga Yayasan Yota Wujudkan Asa serta Rencana Strategis Yota Adiwidya Center.</p>'
                    . '<p style="text-align:center;text-indent:0;"><strong>MEMUTUSKAN:</strong></p>'
                    . '<p><strong>Menetapkan:</strong></p>'
                    . '<ol>'
                    . '<li><strong>KESATU:</strong> Menetapkan [Isi Keputusan Pertama secara jelas dan terukur].</li>'
                    . '<li><strong>KEDUA:</strong> Segala biaya dan konsekuensi administratif yang timbul akibat keputusan ini dibebankan pada anggaran lembaga yang relevan.</li>'
                    . '<li><strong>KETIGA:</strong> Keputusan ini mulai berlaku sejak tanggal ditetapkan, dengan ketentuan apabila di kemudian hari terdapat kekeliruan akan dilakukan perbaikan sebagaimana mestinya.</li>'
                    . '</ol>',
            ],
            [
                'id'           => 'surat-keterangan',
                'category'     => 'Keterangan & Rekomendasi',
                'name'         => 'Surat Keterangan Aktif / Magang / Relawan',
                'doc_type'     => 'Surat Keterangan',
                'code_segment' => 'B/SKT',
                'lampiran'     => '-',
                'perihal'      => 'Surat Keterangan [Aktif Kegiatan / Magang / Relawan]',
                'tujuan'       => "Pihak yang Berkepentingan",
                'body_html'    => '<p>Yang bertanda tangan di bawah ini, Pimpinan Yota Adiwidya Center, dengan ini menerangkan bahwa:</p>'
                    . '<table style="width:100%;border-collapse:collapse;margin:10px 0;">'
                    . '<tr><td style="width:30%;padding:4px 0;">Nama Lengkap</td><td style="width:4%;">:</td><td><strong>[Nama Lengkap]</strong></td></tr>'
                    . '<tr><td style="padding:4px 0;">NIM / NIK</td><td>:</td><td>[Nomor Identitas]</td></tr>'
                    . '<tr><td style="padding:4px 0;">Instansi / Universitas</td><td>:</td><td>[Asal Instansi]</td></tr>'
                    . '<tr><td style="padding:4px 0;">Posisi / Divisi</td><td>:</td><td>[Peserta Magang / Relawan Divisi ...]</td></tr>'
                    . '<tr><td style="padding:4px 0;">Periode</td><td>:</td><td>[Tanggal Mulai] s.d. [Tanggal Selesai]</td></tr>'
                    . '</table>'
                    . '<p>Adalah benar merupakan [Peserta Magang / Relawan / Anggota Aktif] di Yota Adiwidya Center dan selama menjalankan tugasnya telah menunjukkan dedikasi, integritas, serta kinerja yang sangat baik.</p>'
                    . '<p>Demikian surat keterangan ini dibuat dengan sebenarnya agar dapat dipergunakan sebagaimana mestinya.</p>',
            ],
            [
                'id'           => 'surat-rekomendasi',
                'category'     => 'Keterangan & Rekomendasi',
                'name'         => 'Surat Rekomendasi Resmi',
                'doc_type'     => 'Surat Rekomendasi',
                'code_segment' => 'B/REK',
                'lampiran'     => '-',
                'perihal'      => 'Rekomendasi atas Nama [Nama Kandidat]',
                'tujuan'       => "Panitia Seleksi / Pimpinan [Nama Instansi Tujuan]",
                'body_html'    => '<p>Berdasarkan pengamatan, evaluasi kinerja, serta rekam jejak kontribusi selama berinteraksi dengan Yota Adiwidya Center, kami dengan penuh keyakinan memberikan rekomendasi kepada:</p>'
                    . '<table style="width:100%;border-collapse:collapse;margin:10px 0;">'
                    . '<tr><td style="width:30%;padding:4px 0;">Nama</td><td style="width:4%;">:</td><td><strong>[Nama Lengkap]</strong></td></tr>'
                    . '<tr><td style="padding:4px 0;">Jabatan / Peran</td><td>:</td><td>[Peran di YOTA]</td></tr>'
                    . '<tr><td style="padding:4px 0;">Keperluan</td><td>:</td><td>[Beasiswa / Pendaftaran Program / Seleksi ...]</td></tr>'
                    . '</table>'
                    . '<p>Yang bersangkutan memiliki kompetensi teknis yang kuat, kemampuan komunikasi yang baik, disiplin tinggi, serta mampu bekerja secara mandiri maupun dalam tim. Kami yakin yang bersangkutan akan memberikan kontribusi positif di lingkungan Bapak/Ibu.</p>'
                    . '<p>Demikian surat rekomendasi ini kami berikan untuk digunakan sebagaimana mestinya. Atas perhatian Bapak/Ibu, kami ucapkan terima kasih.</p>',
            ],
            [
                'id'           => 'permohonan-izin',
                'category'     => 'Permohonan & Perizinan',
                'name'         => 'Permohonan Izin Kegiatan / Peminjaman Tempat',
                'doc_type'     => 'Surat Izin',
                'code_segment' => 'B/IZN',
                'lampiran'     => '1 (Satu) Berkas Rundown Kegiatan',
                'perihal'      => 'Permohonan Izin Pelaksanaan Kegiatan dan Peminjaman Tempat',
                'tujuan'       => "Pengelola / Kepala [Nama Tempat / Instansi]",
                'body_html'    => '<p>Sehubungan dengan agenda pelaksanaan kegiatan <strong>[Nama Kegiatan]</strong> oleh Yota Adiwidya Center, bersama ini kami memohon izin untuk menggunakan fasilitas/ruangan [Nama Ruangan/Lokasi] pada:</p>'
                    . '<table style="width:100%;border-collapse:collapse;margin:10px 0;">'
                    . '<tr><td style="width:28%;padding:4px 0;">Hari / Tanggal</td><td style="width:4%;">:</td><td>[Hari, Tanggal Bulan Tahun]</td></tr>'
                    . '<tr><td style="padding:4px 0;">Waktu</td><td>:</td><td>[08.00 – 16.00 WIB]</td></tr>'
                    . '<tr><td style="padding:4px 0;">Estimasi Peserta</td><td>:</td><td>[Jumlah] Orang</td></tr>'
                    . '</table>'
                    . '<p>Kami berkomitmen untuk menjaga kebersihan, ketertiban, keamanan, serta mematuhi seluruh tata tertib yang berlaku di lingkungan Bapak/Ibu.</p>'
                    . '<p>Demikian permohonan izin ini kami ajukan. Atas perhatian dan izin yang diberikan, kami mengucapkan terima kasih.</p>',
            ],
            [
                'id'           => 'surat-pemberitahuan',
                'category'     => 'Operasional & Internal',
                'name'         => 'Surat Pemberitahuan / Edaran Resmi',
                'doc_type'     => 'Surat Edaran',
                'code_segment' => 'A/EDR',
                'lampiran'     => '-',
                'perihal'      => 'Pemberitahuan [Judul Informasi / Kebijakan]',
                'tujuan'       => "Seluruh Mitra, Pengurus, dan Anggota Yota Ekosistem",
                'body_html'    => '<p>Melalui surat ini kami memberitahukan kepada seluruh pihak terkait mengenai <strong>[Pokok Pemberitahuan / Perubahan Jadwal / Kebijakan Baru]</strong> di lingkungan Yota Adiwidya Center.</p>'
                    . '<p>Adapun hal-hal penting yang perlu diperhatikan adalah sebagai berikut:</p>'
                    . '<ol>'
                    . '<li>[Poin pemberitahuan pertama beserta tanggal efektif berlaku].</li>'
                    . '<li>[Poin pemberitahuan kedua mengenai prosedur atau penyesuaian operasional].</li>'
                    . '<li>[Informasi kontak layanan apabila diperlukan klarifikasi lebih lanjut].</li>'
                    . '</ol>'
                    . '<p>Demikian pemberitahuan ini kami sampaikan agar dapat menjadi perhatian dan dilaksanakan sebagaimana mestinya. Atas kerja samanya, kami ucapkan terima kasih.</p>',
            ],
            [
                'id'           => 'surat-pengantar',
                'category'     => 'Operasional & Internal',
                'name'         => 'Surat Pengantar Dokumen / Proposal',
                'doc_type'     => 'Surat Pengantar',
                'code_segment' => 'B/PNG',
                'lampiran'     => '[Jumlah] Berkas',
                'perihal'      => 'Pengantar Pengiriman Dokumen [Nama Dokumen]',
                'tujuan'       => "Pimpinan / Bagian Administrasi [Nama Instansi]",
                'body_html'    => '<p>Bersama surat ini, kami dari Yota Adiwidya Center mengirimkan dokumen/berkas dengan rincian sebagai berikut:</p>'
                    . '<table style="width:100%;border-collapse:collapse;margin:12px 0;" border="1">'
                    . '<tr style="background:#f1f5f9;"><th style="padding:6px;width:8%;">No</th><th style="padding:6px;text-align:left;">Jenis Dokumen / Berkas</th><th style="padding:6px;width:18%;">Jumlah</th><th style="padding:6px;text-align:left;">Keterangan</th></tr>'
                    . '<tr><td style="padding:6px;text-align:center;">1</td><td style="padding:6px;">[Nama Berkas / Proposal]</td><td style="padding:6px;text-align:center;">1 Berkas</td><td style="padding:6px;">[Untuk ditindaklanjuti]</td></tr>'
                    . '</table>'
                    . '<p>Demikian surat pengantar ini kami sampaikan agar berkas tersebut dapat diterima dan diproses sebagaimana mestinya. Atas perhatian dan kerja samanya, kami ucapkan terima kasih.</p>',
            ],
            [
                'id'           => 'surat-pernyataan',
                'category'     => 'Keputusan & Legal',
                'name'         => 'Surat Pernyataan Resmi Lembaga',
                'doc_type'     => 'Surat Pernyataan',
                'code_segment' => 'A/PRN',
                'lampiran'     => '-',
                'perihal'      => 'Surat Pernyataan [Komitmen / Keabsahan Data]',
                'tujuan'       => "Pihak yang Berkepentingan",
                'body_html'    => '<p>Yang bertanda tangan di bawah ini, bertindak untuk dan atas nama <strong>Yota Adiwidya Center (Yayasan Yota Wujudkan Asa)</strong>, dengan ini menyatakan dengan sesungguhnya bahwa:</p>'
                    . '<ol>'
                    . '<li>Seluruh data, dokumen, dan informasi yang disampaikan dalam rangka [Nama Program/Pengajuan] adalah benar, sah, dan dapat dipertanggungjawabkan secara hukum.</li>'
                    . '<li>Lembaga kami berkomitmen penuh mematuhi seluruh ketentuan, standar etika, dan peraturan perundang-undangan yang berlaku.</li>'
                    . '<li>Apabila di kemudian hari ditemukan ketidaksesuaian, kami bersedia menerima konsekuensi sesuai ketentuan yang berlaku.</li>'
                    . '</ol>'
                    . '<p>Demikian surat pernyataan ini dibuat dengan penuh kesadaran dan tanggung jawab untuk dipergunakan sebagaimana mestinya.</p>',
            ],
            [
                'id'           => 'berita-acara',
                'category'     => 'Keputusan & Legal',
                'name'         => 'Berita Acara Serah Terima / Pelaksanaan Kegiatan',
                'doc_type'     => 'Berita Acara',
                'code_segment' => 'A/BA',
                'lampiran'     => 'Dokumentasi Terlampir',
                'perihal'      => 'Berita Acara [Serah Terima / Pelaksanaan Kegiatan]',
                'tujuan'       => "Para Pihak Terkait",
                'body_html'    => '<p>Pada hari ini, <strong>[Hari]</strong> tanggal <strong>[Tanggal Bulan Tahun]</strong> bertempat di [Lokasi], telah dilaksanakan [Serah Terima Barang/Dokumen / Pelaksanaan Kegiatan] dengan rincian sebagai berikut:</p>'
                    . '<ol>'
                    . '<li><strong>Pihak Pertama:</strong> Yota Adiwidya Center, diwakili oleh [Nama &amp; Jabatan].</li>'
                    . '<li><strong>Pihak Kedua:</strong> [Nama Instansi/Penerima], diwakili oleh [Nama &amp; Jabatan].</li>'
                    . '<li><strong>Objek / Hasil:</strong> [Uraian barang, dokumen, atau hasil kegiatan yang diserahterimakan dalam kondisi baik dan lengkap].</li>'
                    . '</ol>'
                    . '<p>Demikian Berita Acara ini dibuat dalam rangkap secukupnya untuk dipergunakan sebagaimana mestinya dan menjadi bukti sah bagi para pihak.</p>',
            ],
            [
                'id'           => 'ucapan-terima-kasih',
                'category'     => 'Kolaborasi & Kemitraan',
                'name'         => 'Surat Ucapan Terima Kasih & Apresiasi',
                'doc_type'     => 'Surat Resmi',
                'code_segment' => 'B/APR',
                'lampiran'     => '-',
                'perihal'      => 'Ucapan Terima Kasih dan Apresiasi atas Dukungan Kegiatan',
                'tujuan'       => "Yth. Pimpinan / Bapak/Ibu [Nama Mitra]",
                'body_html'    => '<p>Dengan penuh rasa syukur dan hormat, kami menyampaikan ucapan terima kasih serta apresiasi yang setinggi-tingginya kepada <strong>[Nama Mitra/Instansi]</strong> atas dukungan, partisipasi, dan kerja sama yang luar biasa dalam menyukseskan kegiatan <strong>[Nama Kegiatan]</strong> yang telah terselenggara pada tanggal [Tanggal].</p>'
                    . '<p>Kontribusi Bapak/Ibu telah memberikan dampak nyata bagi keberhasilan acara serta membuka manfaat luas bagi para peserta dan masyarakat. Semoga sinergi yang telah terjalin baik ini dapat terus berlanjut pada program-program inovatif di masa mendatang.</p>'
                    . '<p>Demikian surat ucapan terima kasih ini kami sampaikan. Semoga Tuhan Yang Maha Esa senantiasa melimpahkan keberkahan dan kesuksesan bagi Bapak/Ibu beserta seluruh jajaran.</p>',
            ],
            [
                'id'           => 'surat-kuasa',
                'category'     => 'Keputusan & Legal',
                'name'         => 'Surat Kuasa Resmi',
                'doc_type'     => 'Surat Perintah',
                'code_segment' => 'A/SKU',
                'lampiran'     => 'Fotokopi Identitas',
                'perihal'      => 'Pemberian Kuasa untuk [Keperluan Kuasa]',
                'tujuan'       => "Pihak yang Berkepentingan",
                'body_html'    => '<p>Yang bertanda tangan di bawah ini, selaku Pimpinan Yota Adiwidya Center (<strong>Pemberi Kuasa</strong>), dengan ini memberikan kuasa penuh kepada:</p>'
                    . '<table style="width:100%;border-collapse:collapse;margin:10px 0;">'
                    . '<tr><td style="width:30%;padding:4px 0;">Nama Penerima Kuasa</td><td style="width:4%;">:</td><td><strong>[Nama Lengkap]</strong></td></tr>'
                    . '<tr><td style="padding:4px 0;">NIK / Identitas</td><td>:</td><td>[Nomor KTP]</td></tr>'
                    . '<tr><td style="padding:4px 0;">Jabatan</td><td>:</td><td>[Jabatan di YOTA]</td></tr>'
                    . '</table>'
                    . '<p><strong>KHUSUS</strong> untuk bertindak mewakili Pemberi Kuasa dalam rangka [Uraian kewenangan khusus: pengurusan dokumen / penandatanganan administrasi / pengambilan berkas] di [Instansi Tujuan].</p>'
                    . '<p>Surat kuasa ini berlaku sejak tanggal diterbitkan hingga urusan tersebut selesai dilaksanakan. Demikian surat kuasa ini dibuat untuk dipergunakan sebagaimana mestinya.</p>',
            ],
            [
                'id'           => 'surat-peringatan',
                'category'     => 'Operasional & Internal',
                'name'         => 'Surat Peringatan / Teguran Administratif',
                'doc_type'     => 'Surat Resmi',
                'code_segment' => 'A/SP',
                'lampiran'     => '-',
                'perihal'      => 'Surat Peringatan [Pertama / Kedua] Administratif',
                'tujuan'       => "Sdr/i [Nama Penerima]\n[Jabatan / Divisi]",
                'body_html'    => '<p>Berdasarkan hasil evaluasi internal dan catatan administrasi pada tanggal [Tanggal], dengan ini kami menyampaikan <strong>Surat Peringatan [Pertama]</strong> kepada Saudara/i atas ketidaksesuaian pelaksanaan tugas/tata tertib sebagai berikut:</p>'
                    . '<ol>'
                    . '<li>[Uraian pelanggaran / ketidaksesuaian pertama].</li>'
                    . '<li>[Uraian pelanggaran / ketidaksesuaian kedua].</li>'
                    . '</ol>'
                    . '<p>Surat peringatan ini bertujuan sebagai bahan pembinaan agar Saudara/i segera melakukan perbaikan kinerja dan mematuhi seluruh ketentuan organisasi yang berlaku. Apabila dalam jangka waktu [30 hari] ke depan tidak terdapat perbaikan, maka lembaga akan mengambil langkah lanjutan sesuai aturan internal.</p>'
                    . '<p>Demikian surat peringatan ini disampaikan untuk menjadi perhatian serius.</p>',
            ],
            [
                'id'           => 'permohonan-izin-keramaian',
                'category'     => 'Permohonan & Perizinan',
                'name'         => 'Permohonan Izin Kegiatan & Keramaian (Kepolisian/Aparat)',
                'doc_type'     => 'Surat Izin',
                'code_segment' => 'B/IZN',
                'lampiran'     => '1 (Satu) Berkas Proposal & Susunan Panitia',
                'perihal'      => 'Permohonan Izin Penyelenggaraan Kegiatan dan Keramaian',
                'tujuan'       => "Yth. Kapolsek / Kepala Kepolisian [Nama Wilayah]\nCq. Satuan Intelkam",
                'body_html'    => '<p>Dengan ini kami dari <strong>Yota Adiwidya Center (Yayasan Yota Wujudkan Asa)</strong> mengajukan permohonan izin penyelenggaraan kegiatan sekaligus izin keramaian untuk acara <strong>[Nama Kegiatan]</strong> yang akan dilaksanakan pada:</p>'
                    . '<table style="width:100%;border-collapse:collapse;margin:10px 0;">'
                    . '<tr><td style="width:30%;padding:4px 0;">Nama Kegiatan</td><td style="width:4%;">:</td><td><strong>[Nama Kegiatan]</strong></td></tr>'
                    . '<tr><td style="padding:4px 0;">Hari / Tanggal</td><td>:</td><td>[Hari, Tanggal Bulan Tahun]</td></tr>'
                    . '<tr><td style="padding:4px 0;">Waktu</td><td>:</td><td>[08.00 – 17.00 WIB]</td></tr>'
                    . '<tr><td style="padding:4px 0;">Lokasi</td><td>:</td><td>[Alamat Lengkap Lokasi Acara]</td></tr>'
                    . '<tr><td style="padding:4px 0;">Perkiraan Peserta</td><td>:</td><td>[Jumlah] Orang</td></tr>'
                    . '<tr><td style="padding:4px 0;">Penanggung Jawab</td><td>:</td><td>[Nama Lengkap &amp; No. HP]</td></tr>'
                    . '</table>'
                    . '<p>Kami bertanggung jawab penuh atas keamanan, ketertiban umum, kelancaran lalu lintas sekitar, serta kepatuhan terhadap seluruh peraturan yang berlaku selama kegiatan berlangsung.</p>'
                    . '<p>Demikian permohonan izin ini kami sampaikan. Atas perhatian dan izin yang diberikan, kami mengucapkan terima kasih.</p>',
            ],
            [
                'id'           => 'permohonan-izin-dispensasi',
                'category'     => 'Permohonan & Perizinan',
                'name'         => 'Permohonan Izin Dispensasi (Sekolah / Kampus / Instansi)',
                'doc_type'     => 'Surat Izin',
                'code_segment' => 'B/DSP',
                'lampiran'     => '1 (Satu) Lembar Jadwal Kegiatan',
                'perihal'      => 'Permohonan Izin Dispensasi Peserta / Panitia Kegiatan',
                'tujuan'       => "Yth. Kepala Sekolah / Dekan / Pimpinan [Nama Instansi]",
                'body_html'    => '<p>Sehubungan dengan penyelenggaraan kegiatan <strong>[Nama Kegiatan]</strong> oleh Yota Adiwidya Center pada tanggal [Tanggal Mulai] s.d. [Tanggal Selesai] di [Lokasi], dengan ini kami memohon izin dispensasi untuk tidak mengikuti kegiatan belajar/kerja sementara bagi nama-nama berikut:</p>'
                    . '<table style="width:100%;border-collapse:collapse;margin:12px 0;" border="1">'
                    . '<tr style="background:#f1f5f9;"><th style="padding:6px;width:8%;">No</th><th style="padding:6px;text-align:left;">Nama Lengkap</th><th style="padding:6px;text-align:left;">NIS / NIM / NIP</th><th style="padding:6px;text-align:left;">Kelas / Prodi / Unit</th></tr>'
                    . '<tr><td style="padding:6px;text-align:center;">1</td><td style="padding:6px;">[Nama Peserta 1]</td><td style="padding:6px;">[Nomor Induk]</td><td style="padding:6px;">[Kelas / Prodi]</td></tr>'
                    . '<tr><td style="padding:6px;text-align:center;">2</td><td style="padding:6px;">[Nama Peserta 2]</td><td style="padding:6px;">[Nomor Induk]</td><td style="padding:6px;">[Kelas / Prodi]</td></tr>'
                    . '</table>'
                    . '<p>Keikutsertaan yang bersangkutan sangat penting sebagai bentuk pengembangan kapasitas dan kontribusi nyata dalam kegiatan edukasi serta inovasi.</p>'
                    . '<p>Demikian permohonan dispensasi ini kami ajukan. Atas perhatian dan izin yang diberikan, kami mengucapkan terima kasih.</p>',
            ],
            [
                'id'           => 'permohonan-izin-orangtua',
                'category'     => 'Permohonan & Perizinan',
                'name'         => 'Permohonan Izin Orang Tua / Wali Peserta Kegiatan',
                'doc_type'     => 'Surat Izin',
                'code_segment' => 'B/IZN',
                'lampiran'     => '1 (Satu) Lembar Formulir Persetujuan',
                'perihal'      => 'Pemberitahuan dan Permohonan Izin Orang Tua / Wali',
                'tujuan'       => "Yth. Bapak/Ibu Orang Tua / Wali dari [Nama Peserta]",
                'body_html'    => '<p>Dengan ini kami memberitahukan bahwa Yota Adiwidya Center akan melaksanakan kegiatan <strong>[Nama Kegiatan / Bootcamp / Kunjungan Edukasi]</strong> yang diikuti oleh putra/putri Bapak/Ibu pada:</p>'
                    . '<table style="width:100%;border-collapse:collapse;margin:10px 0;">'
                    . '<tr><td style="width:28%;padding:4px 0;">Hari / Tanggal</td><td style="width:4%;">:</td><td>[Hari, Tanggal Bulan Tahun]</td></tr>'
                    . '<tr><td style="padding:4px 0;">Waktu</td><td>:</td><td>[07.30 – 16.00 WIB]</td></tr>'
                    . '<tr><td style="padding:4px 0;">Lokasi Kegiatan</td><td>:</td><td>[Alamat Lengkap]</td></tr>'
                    . '<tr><td style="padding:4px 0;">Pendamping / PIC</td><td>:</td><td>[Nama PIC &amp; No. WhatsApp]</td></tr>'
                    . '</table>'
                    . '<p>Sehubungan dengan hal tersebut, kami memohon izin dan dukungan Bapak/Ibu agar putra/putrinya dapat mengikuti kegiatan dimaksud. Selama kegiatan berlangsung, peserta akan didampingi secara penuh oleh tim panitia Yota Adiwidya Center.</p>'
                    . '<p>Demikian surat permohonan izin ini kami sampaikan. Atas perhatian dan kepercayaan Bapak/Ibu, kami ucapkan terima kasih.</p>',
            ],
            [
                'id'           => 'permohonan-izin-penelitian',
                'category'     => 'Permohonan & Perizinan',
                'name'         => 'Permohonan Izin Penelitian / Observasi / Pengambilan Data',
                'doc_type'     => 'Surat Permohonan',
                'code_segment' => 'B/RST',
                'lampiran'     => '1 (Satu) Berkas Proposal Riset',
                'perihal'      => 'Permohonan Izin Penelitian dan Pengambilan Data',
                'tujuan'       => "Yth. Kepala / Pimpinan [Nama Instansi / Lembaga]",
                'body_html'    => '<p>Dalam rangka pelaksanaan riset terapan dan kajian pengembangan inovasi oleh <strong>Yota Adiwidya Center</strong> dengan judul <em>"[Judul Penelitian / Kajian]"</em>, kami bermaksud memohon izin untuk melakukan observasi, wawancara, dan pengambilan data di lingkungan [Nama Instansi] pada periode [Tanggal Mulai] s.d. [Tanggal Selesai].</p>'
                    . '<p>Adapun tim peneliti yang akan bertugas adalah:</p>'
                    . '<ol>'
                    . '<li><strong>[Nama Peneliti 1]</strong> — Ketua Tim Riset</li>'
                    . '<li><strong>[Nama Peneliti 2]</strong> — Anggota Peneliti</li>'
                    . '</ol>'
                    . '<p>Seluruh data yang diperoleh akan dijaga kerahasiaannya dan hanya dipergunakan untuk kepentingan riset ilmiah serta pengembangan program yang bermanfaat. Kami juga bersedia membagikan ringkasan hasil kajian kepada instansi Bapak/Ibu.</p>'
                    . '<p>Demikian permohonan ini kami sampaikan. Atas perhatian dan izin yang diberikan, kami mengucapkan terima kasih.</p>',
            ],
            [
                'id'           => 'permohonan-pinjam-barang',
                'category'     => 'Permohonan & Perizinan',
                'name'         => 'Permohonan Peminjaman Peralatan / Inventaris / Fasilitas',
                'doc_type'     => 'Surat Permohonan',
                'code_segment' => 'B/PNJ',
                'lampiran'     => '-',
                'perihal'      => 'Permohonan Peminjaman Peralatan / Fasilitas Kegiatan',
                'tujuan'       => "Yth. Bagian Sarana Prasarana / Pimpinan [Nama Instansi]",
                'body_html'    => '<p>Sehubungan dengan akan dilaksanakannya kegiatan <strong>[Nama Kegiatan]</strong> pada tanggal [Tanggal] di [Lokasi], dengan ini kami mengajukan permohonan peminjaman peralatan/inventaris sebagai berikut:</p>'
                    . '<table style="width:100%;border-collapse:collapse;margin:12px 0;" border="1">'
                    . '<tr style="background:#f1f5f9;"><th style="padding:6px;width:8%;">No</th><th style="padding:6px;text-align:left;">Nama Barang / Fasilitas</th><th style="padding:6px;width:16%;">Jumlah</th><th style="padding:6px;text-align:left;">Keterangan</th></tr>'
                    . '<tr><td style="padding:6px;text-align:center;">1</td><td style="padding:6px;">[Proyektor LCD &amp; Layar]</td><td style="padding:6px;text-align:center;">1 Unit</td><td style="padding:6px;">[Tanggal Pinjam – Kembali]</td></tr>'
                    . '<tr><td style="padding:6px;text-align:center;">2</td><td style="padding:6px;">[Sound System &amp; Mikrofon]</td><td style="padding:6px;text-align:center;">1 Set</td><td style="padding:6px;">[Tanggal Pinjam – Kembali]</td></tr>'
                    . '</table>'
                    . '<p>Kami berkomitmen menjaga seluruh barang yang dipinjam dengan baik serta mengembalikannya tepat waktu dalam kondisi lengkap dan utuh sebagaimana saat diterima.</p>'
                    . '<p>Demikian surat permohonan peminjaman ini kami sampaikan. Atas bantuan dan kerja samanya, kami ucapkan terima kasih.</p>',
            ],
            [
                'id'           => 'permohonan-bantuan-dana',
                'category'     => 'Permohonan & Perizinan',
                'name'         => 'Permohonan Bantuan Dana / Hibah Program Sosial',
                'doc_type'     => 'Surat Permohonan',
                'code_segment' => 'B/BDN',
                'lampiran'     => '1 (Satu) Berkas Proposal & RAB',
                'perihal'      => 'Permohonan Bantuan Dana / Hibah Program [Nama Program]',
                'tujuan'       => "Yth. Pimpinan [Nama Lembaga Donor / Pemerintah / Yayasan]",
                'body_html'    => '<p>Dalam upaya mendukung pemberdayaan masyarakat dan peningkatan kualitas pendidikan berbasis teknologi, <strong>Yota Adiwidya Center (Yayasan Yota Wujudkan Asa)</strong> merencanakan pelaksanaan program <strong>[Nama Program]</strong> yang menyasar [Jumlah &amp; Profil Penerima Manfaat] di wilayah [Wilayah Sasaran].</p>'
                    . '<p>Total kebutuhan anggaran untuk menyukseskan program ini sebesar <strong>Rp [Nominal Anggaran],-</strong> ([Terbilang]). Sehubungan dengan keterbatasan sumber daya internal, kami mengajukan permohonan bantuan dana/hibah kepada [Nama Lembaga Tujuan] guna mendukung realisasi program tersebut.</p>'
                    . '<p>Sebagai bahan pertimbangan, kami lampirkan proposal lengkap, Rencana Anggaran Biaya (RAB), serta legalitas Yayasan. Kami berkomitmen menyampaikan laporan pertanggungjawaban secara transparan dan akuntabel.</p>'
                    . '<p>Demikian permohonan ini kami ajukan. Atas perhatian, kepedulian, dan dukungannya, kami mengucapkan terima kasih.</p>',
            ],
            [
                'id'           => 'permohonan-magang',
                'category'     => 'Permohonan & Perizinan',
                'name'         => 'Permohonan Penempatan Magang / Praktik Kerja Lapangan',
                'doc_type'     => 'Surat Permohonan',
                'code_segment' => 'B/MGN',
                'lampiran'     => 'CV & Portofolio Peserta',
                'perihal'      => 'Permohonan Penempatan Magang / Praktik Kerja',
                'tujuan'       => "Yth. HRD / Pimpinan [Nama Perusahaan / Instansi]",
                'body_html'    => '<p>Dalam rangka meningkatkan kesiapan kerja serta kompetensi praktis binaan <strong>Yota Adiwidya Center</strong>, dengan ini kami mengajukan permohonan penempatan magang/praktik kerja bagi peserta berikut di lingkungan [Nama Perusahaan/Instansi] selama periode [Bulan Mulai] s.d. [Bulan Selesai]:</p>'
                    . '<table style="width:100%;border-collapse:collapse;margin:10px 0;">'
                    . '<tr><td style="width:30%;padding:4px 0;">Nama Peserta</td><td style="width:4%;">:</td><td><strong>[Nama Lengkap]</strong></td></tr>'
                    . '<tr><td style="padding:4px 0;">Bidang Minat / Keahlian</td><td>:</td><td>[IoT / Software Engineering / Manajemen Program]</td></tr>'
                    . '<tr><td style="padding:4px 0;">Kontak</td><td>:</td><td>[No. HP / Email]</td></tr>'
                    . '</table>'
                    . '<p>Kami berharap peserta dapat belajar langsung dari ekosistem profesional Bapak/Ibu sekaligus memberikan kontribusi positif bagi tim di lapangan.</p>'
                    . '<p>Demikian permohonan ini kami sampaikan. Atas perhatian dan kesempatan yang diberikan, kami ucapkan terima kasih.</p>',
            ],
            [
                'id'           => 'perjanjian-kerjasama-pks',
                'category'     => 'Keputusan & Legal',
                'name'         => 'Perjanjian Kerja Sama (PKS) / Nota Kesepahaman Singkat',
                'doc_type'     => 'Perjanjian Kerja Sama',
                'code_segment' => 'A/PKS',
                'lampiran'     => 'Lampiran Ruang Lingkup & Jadwal',
                'perihal'      => 'Perjanjian Kerja Sama tentang [Judul Kerja Sama]',
                'tujuan'       => "Para Pihak yang Menandatangani Perjanjian Ini",
                'body_html'    => '<p>Pada hari ini, <strong>[Hari]</strong> tanggal <strong>[Tanggal Bulan Tahun]</strong> bertempat di Bandung, yang bertanda tangan di bawah ini:</p>'
                    . '<ol>'
                    . '<li><strong>Yota Adiwidya Center (Yayasan Yota Wujudkan Asa)</strong>, selanjutnya disebut sebagai <strong>PIHAK PERTAMA</strong>.</li>'
                    . '<li><strong>[Nama Instansi/Perusahaan Mitra]</strong>, beralamat di [Alamat Mitra], selanjutnya disebut sebagai <strong>PIHAK KEDUA</strong>.</li>'
                    . '</ol>'
                    . '<p>PIHAK PERTAMA dan PIHAK KEDUA secara bersama-sama sepakat mengikatkan diri dalam Perjanjian Kerja Sama dengan ketentuan pokok sebagai berikut:</p>'
                    . '<ol>'
                    . '<li><strong>Ruang Lingkup:</strong> [Uraian kegiatan bersama yang disepakati para pihak].</li>'
                    . '<li><strong>Hak dan Kewajiban:</strong> Masing-masing pihak melaksanakan peran dan kontribusi sesuai rincian jadwal kerja terlampir.</li>'
                    . '<li><strong>Jangka Waktu:</strong> Perjanjian ini berlaku selama [12 (dua belas) bulan] sejak tanggal ditandatangani dan dapat diperpanjang berdasarkan kesepakatan tertulis.</li>'
                    . '<li><strong>Kerahasiaan &amp; Penyelesaian Perselisihan:</strong> Para pihak menjaga kerahasiaan data dan mengutamakan musyawarah mufakat apabila timbul perbedaan penafsiran.</li>'
                    . '</ol>'
                    . '<p>Demikian Perjanjian Kerja Sama ini dibuat dan ditandatangani secara sah untuk dilaksanakan dengan itikad baik oleh Para Pihak.</p>',
            ],
            [
                'id'           => 'surat-mandat-delegasi',
                'category'     => 'Operasional & Internal',
                'name'         => 'Surat Mandat / Delegasi Perwakilan Lembaga',
                'doc_type'     => 'Surat Tugas',
                'code_segment' => 'A/MND',
                'lampiran'     => '-',
                'perihal'      => 'Mandat Perwakilan Lembaga pada [Nama Forum / Acara]',
                'tujuan'       => "Panitia / Penyelenggara [Nama Forum / Musyawarah]",
                'body_html'    => '<p>Dengan ini Pimpinan <strong>Yota Adiwidya Center</strong> memberikan mandat resmi kepada nama di bawah ini untuk bertindak sebagai <strong>Delegasi / Perwakilan Sah Lembaga</strong>:</p>'
                    . '<table style="width:100%;border-collapse:collapse;margin:10px 0;">'
                    . '<tr><td style="width:30%;padding:4px 0;">Nama Delegasi</td><td style="width:4%;">:</td><td><strong>[Nama Lengkap]</strong></td></tr>'
                    . '<tr><td style="padding:4px 0;">Jabatan</td><td>:</td><td>[Project Officer / Kepala Bidang]</td></tr>'
                    . '<tr><td style="padding:4px 0;">Kegiatan / Forum</td><td>:</td><td>[Nama Forum / Rapat Nasional / Konferensi]</td></tr>'
                    . '<tr><td style="padding:4px 0;">Tanggal Pelaksanaan</td><td>:</td><td>[Tanggal Pelaksanaan]</td></tr>'
                    . '</table>'
                    . '<p>Delegasi yang ditunjuk berwenang penuh untuk mengikuti seluruh rangkaian acara, menyampaikan pandangan resmi lembaga, serta melaporkan hasil pertemuan kepada Pimpinan.</p>'
                    . '<p>Demikian surat mandat ini diterbitkan untuk dipergunakan sebagaimana mestinya.</p>',
            ],
            [
                'id'           => 'notulen-rapat',
                'category'     => 'Operasional & Internal',
                'name'         => 'Notulen Rapat Resmi & Keputusan Tindak Lanjut',
                'doc_type'     => 'Notulen Rapat',
                'code_segment' => 'A/NTL',
                'lampiran'     => 'Daftar Hadir Peserta',
                'perihal'      => 'Notulen Rapat [Nama Rapat / Evaluasi Program]',
                'tujuan'       => "Seluruh Peserta Rapat & Pimpinan Yota Adiwidya Center",
                'body_html'    => '<p>Telah dilaksanakan rapat koordinasi <strong>[Nama Rapat]</strong> pada hari [Hari], tanggal [Tanggal] pukul [Waktu] bertempat di [Lokasi/Online] dengan pimpinan rapat [Nama Pimpinan Rapat].</p>'
                    . '<p><strong>Ringkasan Pembahasan &amp; Keputusan Rapat:</strong></p>'
                    . '<ol>'
                    . '<li><strong>[Agenda 1]:</strong> [Ringkasan keputusan yang disepakati].</li>'
                    . '<li><strong>[Agenda 2]:</strong> [Ringkasan keputusan yang disepakati].</li>'
                    . '</ol>'
                    . '<p><strong>Rencana Tindak Lanjut (Action Items):</strong></p>'
                    . '<table style="width:100%;border-collapse:collapse;margin:10px 0;" border="1">'
                    . '<tr style="background:#f1f5f9;"><th style="padding:6px;width:8%;">No</th><th style="padding:6px;text-align:left;">Tindak Lanjut</th><th style="padding:6px;text-align:left;">PIC</th><th style="padding:6px;width:22%;">Target Selesai</th></tr>'
                    . '<tr><td style="padding:6px;text-align:center;">1</td><td style="padding:6px;">[Tugas tindak lanjut 1]</td><td style="padding:6px;">[Nama PIC]</td><td style="padding:6px;">[Tanggal]</td></tr>'
                    . '</table>'
                    . '<p>Demikian notulen rapat ini disusun sebagai dokumentasi resmi dan acuan pelaksanaan tindak lanjut.</p>',
            ],
            [
                'id'           => 'pengantar-lpj',
                'category'     => 'Operasional & Internal',
                'name'         => 'Surat Pengantar Laporan Pertanggungjawaban (LPJ)',
                'doc_type'     => 'Laporan',
                'code_segment' => 'B/LPJ',
                'lampiran'     => '1 (Satu) Bendel Laporan Pertanggungjawaban',
                'perihal'      => 'Penyampaian Laporan Pertanggungjawaban Kegiatan [Nama Kegiatan]',
                'tujuan'       => "Yth. Pimpinan / Mitra Sponsor / Pembina [Nama Instansi]",
                'body_html'    => '<p>Puji syukur ke hadirat Tuhan Yang Maha Esa, seluruh rangkaian kegiatan <strong>[Nama Kegiatan]</strong> yang dilaksanakan pada tanggal [Tanggal] di [Lokasi] telah terlaksana dengan baik dan lancar dengan total partisipasi sebanyak [Jumlah] peserta.</p>'
                    . '<p>Sebagai wujud transparansi dan akuntabilitas pengelolaan program, bersama surat ini kami menyampaikan <strong>Laporan Pertanggungjawaban (LPJ)</strong> secara lengkap yang mencakup laporan pelaksanaan kegiatan, capaian indikator luaran, dokumentasi, serta rincian realisasi anggaran.</p>'
                    . '<p>Kami mengucapkan terima kasih yang sebesar-besarnya atas dukungan dan kepercayaan Bapak/Ibu. Masukan dan evaluasi sangat kami harapkan demi penyempurnaan program di masa mendatang.</p>'
                    . '<p>Demikian surat pengantar laporan ini kami sampaikan. Atas perhatiannya, kami ucapkan terima kasih.</p>',
            ],
            [
                'id'           => 'permohonan-liputan-media',
                'category'     => 'Undangan & Acara',
                'name'         => 'Undangan Liputan Media / Kerja Sama Media Partner',
                'doc_type'     => 'Surat Undangan',
                'code_segment' => 'B/MED',
                'lampiran'     => '1 (Satu) Lembar Siaran Pers (Press Release)',
                'perihal'      => 'Undangan Liputan Media & Publikasi Kegiatan [Nama Acara]',
                'tujuan'       => "Yth. Pemimpin Redaksi / Tim Redaksi [Nama Media]",
                'body_html'    => '<p>Dalam rangka menyebarluaskan dampak positif inovasi dan edukasi kepada masyarakat luas, <strong>Yota Adiwidya Center</strong> mengundang rekan-rekan jurnalis dari [Nama Media] untuk menghadiri dan meliput kegiatan <strong>[Nama Kegiatan]</strong> yang akan diselenggarakan pada:</p>'
                    . '<table style="width:100%;border-collapse:collapse;margin:10px 0;">'
                    . '<tr><td style="width:28%;padding:4px 0;">Hari / Tanggal</td><td style="width:4%;">:</td><td>[Hari, Tanggal Bulan Tahun]</td></tr>'
                    . '<tr><td style="padding:4px 0;">Waktu</td><td>:</td><td>[09.00 – 13.00 WIB]</td></tr>'
                    . '<tr><td style="padding:4px 0;">Tempat</td><td>:</td><td>[Lokasi Acara]</td></tr>'
                    . '<tr><td style="padding:4px 0;">Narahubung Media</td><td>:</td><td>[Nama Humas &amp; No. WhatsApp]</td></tr>'
                    . '</table>'
                    . '<p>Bersama surat ini kami sertakan lembar siaran pers (<em>press release</em>) dan susunan acara sebagai bahan referensi peliputan. Besar harapan kami rekan-rekan media dapat hadir dan turut mempublikasikan inisiatif ini.</p>'
                    . '<p>Demikian undangan liputan ini kami sampaikan. Atas perhatian dan kerja samanya, kami ucapkan terima kasih.</p>',
            ],
        ];
    }

    public static function toRomanMonth(int $month): string
    {
        $map = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
            5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
            9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ];
        return $map[$month] ?? 'I';
    }

    public static function formatIndonesianDate(\DateTimeInterface $date): string
    {
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $d = (int) $date->format('j');
        $m = $months[(int) $date->format('n')] ?? $date->format('F');
        $y = $date->format('Y');

        return "{$d} {$m} {$y}";
    }
}
