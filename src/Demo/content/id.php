<?php

declare(strict_types=1);

/* Konten demo dalam bahasa Indonesia. Kunci sama seperti di SeedData. */

return [
    'folders' => [
        'projects' => 'Proyek',
        'projects_sub' => 'Proyek/Mailbox',
        'invoices' => 'Faktur',
        'trips' => 'Perjalanan',
    ],

    'labels' => [
        'family' => 'Keluarga',
        'work' => 'Pekerjaan',
        'topay' => 'Harus dibayar',
    ],

    'external' => [
        'forge' => [
            'from' => 'The Forge',
            'subject' => '[mailbox] Pull request #12 merged',
            'text' => "camille merged 4 commits into main from claude/webmail.\n\n- feat: read messages safely\n- feat: add design tokens, themes and user settings\n- feat: redesign the interface around three panes\n- feat: add appearance settings\n\nView it: https://forge.example/mailbox/pull/12",
        ],
        'courrier' => [
            'from' => 'Kurir Pagi',
            'subject' => 'Rangkuman berita Senin Anda',
            'text' => "Halo,\n\nTopik hari ini: musim dingin datang lebih awal dari perkiraan, museum baru dibuka di Bordeaux, dan kiat kami untuk bersiap menyambut liburan.\n\nSelamat membaca!",
        ],
        'rail' => [
            'from' => 'Rail Express',
            'subject' => 'E-tiket Anda Paris → Angoulême',
            'text' => "Halo,\n\nBerikut e-tiket Anda untuk perjalanan Paris Montparnasse → Angoulême.\nKeberangkatan Jumat, 6 Desember pukul 17.52, gerbong 12, kursi 64.\n\nTunjukkan tiket ini saat naik, di ponsel atau versi cetak.\n\nSelamat menikmati perjalanan!",
            'attach' => ['e-ticket.pdf'],
        ],
        'mobile' => [
            'from' => 'Clear Mobile',
            'subject' => 'Tagihan November Anda',
            'text' => "Halo,\n\nTagihan November Anda sebesar Rp165.000 sudah tersedia.\nTagihan akan didebit dari akun Anda pada 5 Desember.\n\nTim Clear Mobile",
            'attach' => ['invoice-november.pdf'],
        ],
        'pass' => [
            'from' => 'Vault',
            'subject' => 'Masuk baru di Linux',
            'text' => "Kami mendeteksi masuk baru ke akun Anda dari Firefox di Linux, di Prancis.\n\nJika itu Anda, Anda dapat mengabaikan pesan ini. Jika bukan, segera ubah kata sandi Anda.",
        ],
        'carnet' => [
            'from' => 'Notebook',
            'subject' => 'Ringkasan mingguan: 3 halaman diperbarui',
            'text' => "Berikut yang terjadi di ruang kerja Anda minggu ini:\n\n- Rencana produk diedit oleh Hugo\n- Peta jalan Q1 memiliki 4 komentar baru\n- Catatan rapat (Senin) telah dibuat",
        ],
        'librairie' => [
            'from' => 'Toko Buku Central',
            'subject' => 'Pesanan Anda no. 48213 sudah siap',
            'text' => "Halo,\n\nPesanan Anda sudah tiba di toko:\n- “Seni Hidup Sederhana”, Dominique Loreau\n- “Clean Code”, Robert C. Martin\n\nAnda dapat mengambilnya Selasa sampai Sabtu, pukul 10.00 sampai 19.00.",
        ],
        'meteo' => [
            'from' => 'Cuaca Angoulême',
            'subject' => 'Peringatan kuning: angin kencang',
            'text' => "Peringatan kuning angin kencang di Charente mulai malam ini pukul 20.00.\nHembusan angin diperkirakan hingga 80 km/jam. Hati-hati di jalan.",
        ],
        'banque' => [
            'from' => 'Bank Saya',
            'subject' => 'Rekening koran Anda sudah tersedia',
            'text' => "Halo,\n\nRekening koran Anda untuk bulan November sudah tersedia di ruang daring Anda dan terlampir.",
            'attach' => ['statement-november.pdf'],
        ],
        'design' => [
            'from' => 'Design Weekly',
            'subject' => 'Mode gelap yang benar: 7 pelajaran',
            'text' => 'Minggu ini: cara mendesain mode gelap yang bukan sekadar membalik warna, mengapa rasio kontras itu penting, dan satu set ikon gratis.',
        ],
        'photos' => [
            'from' => 'Foto Saya',
            'subject' => 'Kenangan Anda setahun lalu',
            'text' => 'Setahun lalu, Anda berada di pegunungan. Kenang kembali momen itu dengan foto-foto Anda pada 30 November tahun lalu.',
            'attach' => ['memory.png'],
        ],
        'airline' => [
            'from' => 'Maskapai',
            'subject' => 'Konfirmasi pemesanan – Lisbon',
            'text' => "Penerbangan Anda ke Lisbon telah dikonfirmasi.\nKeberangkatan: 14 Februari, 07.35. Kepulangan: 18 Februari, 19.10.\nKode pemesanan: QX7P2L.",
            'attach' => ['booking-lisbon.pdf'],
        ],
        'superoffers' => [
            'from' => 'Super Penawaran',
            'subject' => 'Anda MENANG sebuah ponsel!!! Klik cepat',
            'text' => 'Selamat! Anda telah terpilih. Klik tautan ini dalam 24 jam untuk mengklaim hadiah Anda: http://super-offers.example/winner',
        ],
        'banksecurity' => [
            'from' => 'Layanan Keamanan',
            'subject' => 'Akun Anda akan ditangguhkan',
            'text' => 'Kami mendeteksi aktivitas tidak biasa. Konfirmasikan informasi Anda dalam 48 jam untuk menghindari penangguhan akun Anda.',
        ],
        'oldforum' => [
            'from' => 'Forum Lama',
            'subject' => 'Kami merindukan Anda!',
            'text' => 'Sudah lama Anda tidak mengunjungi forum. Berikut topik-topik paling populer minggu ini.',
        ],
    ],

    'conversations' => [
        'report-1' => [
            'subject' => 'Laporan kuartalan – versi final',
            'text' => "Hai Bob,\n\nIni versi final laporan kuartalan, lengkap dengan angka-angka yang kita bicarakan Senin lalu. Perubahan utama ada di bagian pendapatan dan proyeksi tahun depan.\n\nBisa kamu tinjau sekali lagi sebelum Jumat? Kalau sudah oke, aku akan kirim ke dewan.\n\nTerima kasih!\nAlice",
            'attach' => ['report-q4.pdf', 'figures.xlsx'],
        ],
        'report-2' => [
            'subject' => 'Re: Laporan kuartalan – versi final',
            'text' => "Terima kasih Alice, sudah sangat jelas.\n\nHanya satu catatan: di halaman 4, total kuartal ketiga tidak cocok dengan tabel di lampiran. Bisa kamu periksa?\n\nBob",
        ],
        'report-3' => [
            'subject' => 'Re: Laporan kuartalan – versi final',
            'text' => "Jeli sekali, itu kesalahan pembulatan di lampiran. Sudah diperbaiki, malam ini aku kirim ke dewan.\n\nAlice",
        ],
        'dinner' => [
            'subject' => 'Makan malam Sabtu?',
            'text' => "Hai!\n\nKami berencana ke tempat Italia kecil dekat stasiun Sabtu malam, sekitar pukul 20.00. Kamu ada waktu?\n\nCamille",
        ],
        'review' => [
            'subject' => 'Catatan tinjauan desain',
            'text' => "Hai Camille,\n\nSecara keseluruhan tata letak tiga panel bekerja dengan baik. Beberapa catatan:\n- kepadatan ringkas agak sempit di ponsel;\n- label akan lebih jelas jika diberi warna di daftar;\n- tombol “Pesan baru” harus tetap terlihat saat menggulir.\n\nKita bahas besok?\nBob",
        ],
        'hike' => [
            'subject' => 'Foto-foto pendakian',
            'text' => 'Ini foto-foto pendakiannya, yang di puncak adalah favoritku!',
            'attach' => ['summit.png'],
        ],
        'welcome' => [
            'subject' => 'Selamat datang di Mailbox',
            'text' => "Halo semuanya,\n\nKotak surat baru Anda sudah siap. Anda dapat memilih tema di Pengaturan › Tampilan, dan server menjaga pesan Anda tetap sepenuhnya pribadi.\n\nJika mengalami kendala, cukup balas pesan ini.\n\nAdministrator",
        ],
    ],

    'drafts' => [
        'notice' => [
            'subject' => 'Pemberitahuan pengakhiran sewa',
            'text' => "Kepada Yth. Bapak/Ibu,\n\nMelalui surat ini saya memberitahukan niat saya untuk meninggalkan apartemen…",
        ],
        'gifts' => [
            'subject' => 'Ide hadiah',
            'text' => 'Untuk ulang tahun Léa, kita bisa…',
        ],
    ],

    'newsletter' => [
        'courrier' => [
            'masthead' => 'Kurir Pagi',
            'image_alt' => 'Berita utama',
            'weather_label' => 'Cuaca',
            'weather_text' => 'Angoulême: 6°C, hujan rintik',
            'agenda_label' => 'Agenda',
            'agenda_text' => 'Pasar Natal mulai Sabtu',
            'footer' => 'Anda menerima pesan ini karena Anda berlangganan.',
            'unsubscribe' => 'Berhenti berlangganan',
        ],
        'design' => [
            'logo_alt' => 'Design Weekly',
            'heading' => 'Mode gelap yang benar',
            'cta' => 'Baca artikel',
        ],
    ],
    'compose' => [
        'subject' => 'Sabtu',
        'text' => 'Halo Camille, Sabtu jam 8 malam pas sekali. Perlu kupesan untuk berempat?',
    ],
];
