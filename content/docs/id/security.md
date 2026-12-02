---
title: Keamanan
description: Verifikasi dua langkah, kata sandi aplikasi, browser yang sedang login, dan data Anda.
---
# Keamanan

Semuanya ada di Pengaturan › Keamanan.

## Kunci sandi

Kunci sandi membuat Anda masuk dengan sidik jari, wajah, atau kode perangkat Anda, tanpa kata sandi. Kunci sandi hanya berfungsi di situs ini: situs palsu tidak mendapatkan apa pun darinya. Setelah itu tidak ada kode yang diminta, karena perangkat sudah memastikan bahwa itu memang Anda.

Buat kunci sandi di Pengaturan › Keamanan › Kunci sandi. Kunci sandi juga membuka [pesan Anda yang terenkripsi](encryption), yang memerlukan browser dan perangkat yang cukup baru (ekstensi WebAuthn “PRF”). Jika perangkat tidak mendukungnya, pembuatan ditolak dan tidak ada yang berubah.

Simpan kata sandi dan kunci pemulihan Anda: keduanya membantu jika perangkat hilang.

## Verifikasi dua langkah

Setelah kata sandi, sebuah kode membuktikan bahwa itu memang Anda. Ada tiga metode, yang dapat digabungkan:

| Metode | Kekuatan |
| --- | --- |
| Aplikasi autentikator | Terbaik: berfungsi tanpa internet, tidak ada yang dapat disadap |
| Kode lewat email, ke alamat lain | Seaman kotak surat lain tersebut |
| Kode lewat SMS (jika layanan menyediakannya) | Lebih baik daripada tidak ada: SMS dapat dibajak |

Simpan sepuluh **kode pemulihan** di tempat yang aman: masing-masing membuka akun Anda satu kali jika ponsel Anda hilang. Browser yang Anda percayai dapat melewati kode selama 30 hari.

## Program email

Program email tidak dapat meminta kode. Selama Anda belum menekan **Lindungi aplikasi email**, program itu tetap dapat terhubung hanya dengan kata sandi Anda. Setelah itu, setiap program memerlukan [kata sandi aplikasi](apps), dan kata sandi Anda sendiri hanya berfungsi di situs ini.

## Browser yang sedang login

Daftar ini menampilkan setiap browser dengan alamatnya dan kapan terakhir digunakan. Browser mana pun dapat dikeluarkan. Sebuah pesan memberi tahu Anda tentang login dari perangkat baru, dan tentang setiap perubahan pada keamanan Anda.

## Data Anda

Pengaturan › Data Anda mengekspor setiap pesan dan kontak, dan menghapus akun Anda. Akun yang dihapus akan dihapus permanen setelah {days} hari; masuk sebelum itu akan mempertahankannya. Tidak ada yang dapat mendaftarkan alamat itu lagi.

Hanya sidik digital kata sandi Anda yang disimpan, oleh server email yang memeriksanya. Sesi yang terbuka menyimpannya terenkripsi dengan kunci yang hanya dimiliki browser Anda.
