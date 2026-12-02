---
title: Güvenlik
description: İki adımlı doğrulama, uygulama parolaları, giriş yapılmış tarayıcılar ve verileriniz.
---
# Güvenlik

Her şey Ayarlar › Güvenlik bölümündedir.

## Geçiş anahtarları

Bir geçiş anahtarı, parolasız olarak parmağınızla, yüzünüzle veya cihazınızın koduyla giriş yapmanızı sağlar. Yalnızca bu sitede çalışır: sahte bir site ondan hiçbir şey elde edemez. Ardından kod istenmez, çünkü cihaz sizin olduğunuzu zaten doğrulamıştır.

Ayarlar › Güvenlik › Geçiş anahtarları bölümünden bir tane oluşturun. Ayrıca [şifreli iletilerinizin](encryption) kilidini de açar; bunun için yeni bir tarayıcı ve cihaz gerekir (WebAuthn “PRF” uzantısı). Cihaz bunu yapamıyorsa oluşturma reddedilir ve hiçbir şey değişmez.

Parolanızı ve kurtarma anahtarınızı saklayın: cihazı kaybederseniz işinize yararlar.

## İki adımlı doğrulama

Parolanızdan sonra bir kod, sizin olduğunuzu kanıtlar. Birlikte kullanılabilen üç yöntem:

| Yöntem | Güç |
| --- | --- |
| Kimlik doğrulama uygulaması | En iyisi: çevrimdışı çalışır, ele geçirilecek bir şey yoktur |
| Başka bir adrese e-postayla kod | O diğer posta kutusu kadar güvenli |
| SMS ile kod (hizmet sunuyorsa) | Hiç yoktan iyidir: kısa mesajlar ele geçirilebilir |

On **kurtarma kodunu** güvenli bir yerde saklayın: telefonunuzu kaybederseniz her biri hesabınızı bir kez açar. Güvendiğiniz bir tarayıcı 30 gün boyunca kodu atlayabilir.

## E-posta programları

Bir e-posta programı kod isteyemez. **Posta uygulamalarını koru** düğmesine basana kadar yalnızca parolanızla bağlanmaya devam edebilir. Bundan sonra her program bir [uygulama parolasına](apps) ihtiyaç duyar ve kendi parolanız yalnızca bu sitede çalışır.

## Giriş yapılmış tarayıcılar

Liste her tarayıcıyı adresi ve en son ne zaman kullanıldığıyla gösterir. Herhangi birinden çıkış yapılabilir. Yeni bir cihazdan yapılan girişleri ve güvenliğinizdeki her değişikliği bir ileti size bildirir.

## Verileriniz

Ayarlar › Verileriniz tüm iletileri ve kişileri dışa aktarır ve hesabınızı siler. Silinen bir hesap {days} gün sonra tamamen silinir; o tarihten önce giriş yapmak hesabı korur. Adresi kimse yeniden kaydedemez.

Parolanızın yalnızca bir parmak izi, onu denetleyen posta sunucusu tarafından saklanır. Açık bir oturum onu, yalnızca tarayıcınızın sahip olduğu bir anahtarla şifreli tutar.
