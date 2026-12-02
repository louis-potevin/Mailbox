---
title: Program email
description: Pengaturan untuk Thunderbird, Apple Mail, Outlook, ponsel, dan program lain.
---
# Program email

Program apa pun yang mendukung IMAP dan SMTP dapat digunakan. Thunderbird menemukan pengaturan ini sendiri.

| Pengaturan | Masuk (IMAP) | Keluar (SMTP) |
| --- | --- | --- |
| Server | `{host}` | `{host}` |
| Port | 993 | 587 |
| Enkripsi | TLS | STARTTLS |
| Nama pengguna | alamat lengkap Anda | alamat lengkap Anda |
| Kata sandi | kata sandi aplikasi | sama |

## Kata sandi aplikasi

Pengaturan › Keamanan › Kata sandi aplikasi membuat kata sandi untuk satu program. Masing-masing dapat dibatasi hanya untuk menerima atau hanya untuk mengirim, dan menghapusnya hanya memutuskan program tersebut. Kata sandi aplikasi wajib setelah aplikasi email dilindungi oleh [verifikasi dua langkah](security), dan sebaiknya digunakan sejak sebelumnya.
