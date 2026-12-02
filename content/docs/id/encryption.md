---
title: Enkripsi
description: Siapa yang dapat membaca pesan Anda, cara memulihkannya, dan batasannya.
---
# Enkripsi

## Cara kerjanya

Setiap akun memiliki sepasang kunci. Saat pesan tiba, pesan dienkripsi dengan kunci publik; hanya kunci privat yang dapat membukanya, dan kunci privat itu dikunci oleh kata sandi Anda. [Kunci sandi](security), kata sandi aplikasi, dan token Anda masing-masing memiliki kuncinya sendiri.

Administrator tidak memiliki satu pun kunci ini. Mereka tidak dapat membaca maupun mengambil pesan Anda, bahkan jika diminta. Indeks server tidak menyimpan subjek, pengirim, atau teks: pencarian dilakukan selama Anda sedang masuk.

## Kunci pemulihan

Buat di Pengaturan › Keamanan, dan catat di tempat yang jauh dari komputer Anda. Jika kata sandi Anda diatur ulang, hanya kunci ini, kata sandi lama Anda, atau kunci sandi yang dapat membuka pesan Anda. Membuat kunci baru membatalkan kunci sebelumnya.

## Lupa kata sandi

Administrator dapat memberi Anda kata sandi baru, tetapi pesan Anda tetap terkunci. Saat masuk, ada tiga pilihan:

1. kunci pemulihan;
2. kata sandi lama;
3. mulai lagi dengan kunci baru: Anda menerima dan mengirim seperti biasa, tetapi pesan lama tidak dapat dibaca lagi oleh siapa pun.

## Yang tidak tercakup

- Server melihat pesan tanpa enkripsi saat menerimanya, menyaring spam, dan mengirimnya. Ini bukan enkripsi ujung ke ujung.
- Pengirim, penerima, dan waktu tercatat di log teknis.
- Kontak, label, filter, dan pengaturan tidak dienkripsi dengan cara ini.
- Pesan terjadwal disegel oleh server, yang harus mengirimnya tanpa Anda.
- Kotak surat yang diterima terus-menerus meninggalkan kata sandi tersegel di server, sampai Anda menghentikannya.
- Seseorang yang mengubah perangkat lunak server dapat mengambil kata sandi dari login berikutnya.
