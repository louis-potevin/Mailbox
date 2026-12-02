---
title: Bir sorunu çözme
description: Giriş yapılamıyor, ileti gelmedi, gönderim reddedildi, kayıp kod, dolu posta kutusu ve daha fazlası.
---
# Bir sorunu çözme

Sorununuzu sayfanın üstündeki alanla arayın veya bu listeye göz atın.

## Giriş yapamıyorum

Tam adresi (`you@{domain}`), ardından göz simgesiyle parolayı kontrol edin. Beş denemeden sonra 15 dakika bekleyin. **Posta uygulamalarını koru** seçeneğini açtıysanız, parolanız bir programda değil, yalnızca bu sitede çalışır.

## Parolamı unuttum

Parola hiçbir yerde saklanmaz: kimse onu kurtaramaz. Bir geçiş anahtarınız varsa onunla giriş yapın. Yoksa bir yönetici, sizin olduğunuzdan emin olduktan sonra yeni bir parola belirleyebilir; iletileriniz o zaman [kurtarma anahtarınızı](encryption) isteyecektir.

## Telefonumu kaybettim (doğrulama kodu)

Kod ekranında **Kurtarma kodu kullan** veya kurduysanız başka bir yöntem. Bunların hiçbiri yoksa bir yöneticiyle iletişime geçin.

## Uygulama kodu reddediliyor

Telefonunuzun saati doğru olmalıdır: otomatik saati açın. Bir kod yalnızca bir kez çalışır: bir sonrakini bekleyin.

## Kodu e-postayla veya SMS ile almıyorum

Bir dakika bekleyin, diğer adresin spam klasörüne bakın, ardından **Başka bir kod gönder**. Saatte sekiz kodun ötesinde gönderim engellenir.

## Beklenen bir ileti gelmiyor

Spam, Çöp kutusu ve filtrelerinize ve engellenen göndericilerinize bakın. Tüm klasörlerde `from:sender` araması yapın. Posta kutunuzun dolu olmadığını kontrol edin. Gönderene bir hata iletisi alıp almadığını sorun.

## İletim bir hatayla geri dönüyor

Geri dönen iletinin metni nedenini verir. "User unknown": adres yok. "Mailbox full": alıcının posta kutusu dolu. "Message too large": ekler çok ağır. "Blocked" veya "spam": alıcının sunucusu reddediyor; bir yöneticiye yazın.

## İletilerim başkalarının spam klasörüne düşüyor

Büyük harfli konulardan ve yalnızca bir resim veya bağlantı içeren iletilerden kaçının. Herkes etkileniyorsa, yöneticinin [DNS kayıtlarını](dns) kontrol etmesi gerekir.

## Gönderim engellendi: çok fazla ileti

Her [planın](plans) saatlik bir sınırı vardır. Biraz bekleyin.

## Bir ek reddediliyor

İleti başına 25 MB. Daha fazlası için dosyayı bir paylaşım hizmetine koyun ve bağlantısını gönderin.

## Posta kutum dolu

Çöp kutusu'nu ve Spam'i boşaltın, ardından **Temizle › 5 MB’tan büyük**.

## Bir iletiyi yanlışlıkla sildim

Hemen ardından **Geri al** veya Çöp kutusu › Geri yükle. Çöp kutusu'ndan silinen bir ileti kaybolur.

## Resimler görünmüyor

Bu bilerek böyledir: iletide **Görselleri göster**. Her zaman göstermek için Ayarlar › Okuma.

## Bildirimler çalışmıyor

Tarayıcıda bu site için bildirimlere izin verin, Ayarlar › Okuma bölümünden açın ve bir sekmeyi açık tutun.

## E-posta programım parolayı reddediyor

Bir [uygulama parolası](apps) oluşturun. IMAP `{host}` bağlantı noktası 993 TLS, SMTP bağlantı noktası 587 STARTTLS olduğunu ve kullanıcının tam adres olduğunu kontrol edin.

## Bağlı bir posta kutusu artık açılmıyor

Parolası değişmiş veya sağlayıcısı artık bir uygulama parolası istiyor. Ayarlar › Posta kutuları › Düzenle.

## Bir posta kutusu bağlarken "Sunucu yok"

IMAP sunucusunun yazımını sağlayıcınızla kontrol edin. Özel bir ağdaki sunucu bağlanamaz.

## Bir aktarım artık ilerlemiyor

[Başka bir posta kutusunu aktarma](transfer) sayfasına bakın. Bazı sağlayıcılar günlük hacmi sınırlar: aktarım kendiliğinden devam eder.

## Tanımadığım bir giriş görüyorum

Ayarlar › Güvenlik: **Diğer her yerden çıkış yap**, parolanızı değiştirin, tanımadığınız uygulama parolalarını ve belirteçleri iptal edin, iki adımlı doğrulamayı açın.

## Benden geliyormuş gibi görünen bir ileti aldım

Herkes bir iletiye sizin adresinizi yazabilir. Kırmızı şerit varsa sahtedir. Yine de giriş yapılmış tarayıcılarınızı kontrol edin.

## Bir ileti beni tehdit ediyor veya para istiyor

Yanıt vermeyin, ödeme yapmayın, hiçbir şey açmayın. **Spam olarak bildir**. Fransa'da: signal-spam.fr, cybermalveillance.gouv.fr ve kısa mesajlar için 33700.

## API 401 yanıtı veriyor

Belirteç eksik, yanlış, süresi dolmuş veya iptal edilmiş. [API hatalarına](errors) bakın.

## API 429 yanıtı veriyor

`Retry-After` içindeki saniye sayısı kadar bekleyin.

## Yapay zekâ asistanım bağlanmıyor

Çevrimiçi bir asistan için adresin internetten erişilebilir olması gerekir. Adresin `/mcp` ile bittiğini ve API'nin açık olduğunu kontrol edin. [Yapay zekâ asistanları](mcp) sayfasına bakın.

## Site yavaş veya kötü görüntüleniyor

`Ctrl+Shift+R` ile yeniden yükleyin. Sayfaları değiştiren uzantıları kapatın. Site yeni bir tarayıcı gerektirir.

## Hesabımı silmek istiyorum

[Verileriniz](data) sayfasına bakın.
