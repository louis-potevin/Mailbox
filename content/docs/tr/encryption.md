---
title: Şifreleme
description: İletilerinizi kimin okuyabileceği, onları nasıl kurtaracağınız ve sınırlar.
---
# Şifreleme

## Nasıl çalışır

Her hesabın bir anahtar çifti vardır. Bir ileti geldiğinde ortak anahtarla şifrelenir; onu yalnızca özel anahtar açar, o da parolanızla kilitlidir. [Geçiş anahtarlarınızın](security), uygulama parolalarınızın ve belirteçlerinizin her birinin kendi kilidi vardır.

Yöneticilerde bu anahtarların hiçbiri yoktur. İstense bile iletilerinizi ne okuyabilir ne de geri alabilirler. Sunucunun dizinleri hiçbir konu, gönderen veya metin saklamaz: arama, siz giriş yapmışken gerçekleşir.

## Kurtarma anahtarı

Ayarlar › Güvenlik bölümünden oluşturun ve bilgisayarınızdan uzakta bir yere not edin. Parolanız sıfırlanırsa iletilerinizi yalnızca bu anahtar, eski parolanız veya bir geçiş anahtarı açar. Yenisini oluşturmak eskisini geçersiz kılar.

## Unutulan parola

Bir yönetici size yeni bir parola verebilir, ama iletileriniz kilitli kalır. Giriş yaptığınızda üç seçenek vardır:

1. kurtarma anahtarı;
2. eski parola;
3. yeni anahtarlarla baştan başlamak: eskisi gibi alır ve gönderirsiniz, ama eski iletiler artık kimse tarafından okunamaz.

## Neler kapsanmaz

- Sunucu bir iletiyi alırken, spam'i süzerken ve gönderirken açık olarak görür. Bu uçtan uca şifreleme değildir.
- Gönderen, alıcı ve saat teknik günlüklerden geçer.
- Kişiler, etiketler, filtreler ve ayarlar bu şekilde şifrelenmez.
- Zamanlanmış bir ileti, onu siz olmadan göndermesi gereken sunucu tarafından mühürlenir.
- Sürekli alınan bir posta kutusu, siz durdurana kadar sunucuda mühürlü bir parola bırakır.
- Sunucunun yazılımını değiştiren biri, gelecekteki girişlerin parolalarını ele geçirebilir.
