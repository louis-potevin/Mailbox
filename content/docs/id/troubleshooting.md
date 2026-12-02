---
title: Mengatasi masalah
description: Tidak bisa masuk, pesan tidak diterima, pengiriman ditolak, kode hilang, kotak surat penuh, dan lainnya.
---
# Mengatasi masalah

Cari masalah Anda dengan kolom di bagian atas halaman, atau telusuri daftar ini.

## Saya tidak bisa masuk

Periksa alamat lengkapnya (`you@{domain}`), lalu kata sandi dengan ikon mata. Setelah lima kali percobaan, tunggu 15 menit. Jika Anda mengaktifkan **Lindungi aplikasi email**, kata sandi Anda hanya berfungsi di situs ini, tidak di program email.

## Saya lupa kata sandi

Kata sandi tidak disimpan di mana pun: tidak ada yang dapat memulihkannya. Jika Anda memiliki kunci sandi, masuklah dengan kunci sandi itu. Jika tidak, administrator dapat menetapkan kata sandi baru, setelah memastikan bahwa itu memang Anda; pesan Anda kemudian akan meminta [kunci pemulihan](encryption) Anda.

## Ponsel saya hilang (kode verifikasi)

Di layar kode, pilih **Gunakan kode pemulihan**, atau metode lain jika Anda sudah menyiapkannya. Tanpa semua itu, hubungi administrator.

## Kode dari aplikasi ditolak

Jam di ponsel Anda harus tepat: aktifkan waktu otomatis. Sebuah kode hanya berlaku satu kali: tunggu kode berikutnya.

## Saya tidak menerima kode lewat email atau SMS

Tunggu satu menit, periksa folder spam di alamat lain tersebut, lalu **Kirim kode lagi**. Lebih dari delapan kode per jam, pengiriman diblokir.

## Pesan yang ditunggu tidak datang

Periksa Spam, Sampah, serta filter dan pengirim yang Anda blokir. Cari `from:sender` di semua folder. Pastikan kotak surat Anda tidak penuh. Tanyakan kepada pengirim apakah ia menerima pesan galat.

## Pesan saya terpental dengan galat

Teks pesan pentalan menyebutkan alasannya. "User unknown": alamat tidak ada. "Mailbox full": kotak surat penerima penuh. "Message too large": lampiran terlalu besar. "Blocked" atau "spam": server penerima menolak; hubungi administrator.

## Pesan saya masuk ke spam orang lain

Hindari subjek dengan huruf kapital semua dan pesan yang hanya berisi gambar atau tautan. Jika semua orang terkena, administrator harus memeriksa [catatan DNS](dns).

## Pengiriman diblokir: terlalu banyak pesan

Setiap [paket](plans) memiliki batas per jam. Tunggu sebentar.

## Lampiran ditolak

25 MB per pesan. Untuk file yang lebih besar, unggah ke layanan berbagi file dan kirim tautannya.

## Kotak surat saya penuh

Kosongkan Sampah dan Spam, lalu **Bersihkan › Lebih besar dari 5 MB**.

## Saya tidak sengaja menghapus pesan

**Urungkan** segera setelahnya, atau Sampah › Pulihkan. Pesan yang dihapus dari Sampah hilang selamanya.

## Gambar tidak tampil

Memang disengaja: **Tampilkan gambar** di pesan. Pengaturan › Membaca untuk selalu menampilkannya.

## Notifikasi tidak berfungsi

Izinkan notifikasi untuk situs ini di browser, aktifkan di Pengaturan › Membaca, dan biarkan sebuah tab tetap terbuka.

## Program email saya menolak kata sandi

Buat [kata sandi aplikasi](apps). Periksa IMAP `{host}` port 993 TLS, SMTP port 587 STARTTLS, dan bahwa nama pengguna adalah alamat lengkap.

## Kotak surat yang terhubung tidak bisa dibuka lagi

Kata sandinya telah berubah, atau penyedianya kini mewajibkan kata sandi aplikasi. Pengaturan › Kotak surat › Edit.

## "Server tidak ada" saat menghubungkan kotak surat

Periksa ejaan server IMAP pada penyedia Anda. Server di jaringan pribadi tidak dapat dihubungkan.

## Transfer tidak bergerak lagi

Lihat [Terima kotak surat lain](transfer). Beberapa penyedia membatasi volume per hari: transfer berlanjut sendiri.

## Saya melihat login yang tidak saya kenali

Pengaturan › Keamanan: **Keluar di semua tempat lain**, ganti kata sandi Anda, cabut kata sandi aplikasi dan token yang tidak dikenal, aktifkan verifikasi dua langkah.

## Saya menerima pesan yang seolah berasal dari saya sendiri

Siapa pun dapat menulis alamat Anda di sebuah pesan. Jika ada spanduk merah, pesan itu palsu. Tetap periksa browser yang sedang login di akun Anda.

## Sebuah pesan mengancam saya atau meminta uang

Jangan membalas, jangan membayar, jangan membuka apa pun. **Laporkan sebagai spam**. Di Prancis: signal-spam.fr, cybermalveillance.gouv.fr, dan 33700 untuk SMS.

## API menjawab 401

Token tidak ada, salah, kedaluwarsa, atau dicabut. Lihat [galat API](errors).

## API menjawab 429

Tunggu selama jumlah detik yang tertera di `Retry-After`.

## Asisten AI saya tidak dapat terhubung

Alamatnya harus dapat dijangkau dari internet untuk asisten online. Pastikan alamat itu diakhiri dengan `/mcp`, dan API sudah diaktifkan. Lihat [Asisten AI](mcp).

## Situs lambat atau tampil berantakan

Muat ulang dengan `Ctrl+Shift+R`. Matikan ekstensi yang mengubah halaman. Situs ini memerlukan browser yang cukup baru.

## Saya ingin menghapus akun saya

Lihat [Data Anda](data).
