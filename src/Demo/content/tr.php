<?php

declare(strict_types=1);

/* Türkçe demo içeriği. SeedData ile aynı anahtarlar. */

return [
    'folders' => [
        'projects' => 'Projeler',
        'projects_sub' => 'Projeler/Mailbox',
        'invoices' => 'Faturalar',
        'trips' => 'Seyahat',
    ],

    'labels' => [
        'family' => 'Aile',
        'work' => 'İş',
        'topay' => 'Ödenecek',
    ],

    'external' => [
        'forge' => [
            'from' => 'The Forge',
            'subject' => '[mailbox] Pull request #12 merged',
            'text' => "camille merged 4 commits into main from claude/webmail.\n\n- feat: read messages safely\n- feat: add design tokens, themes and user settings\n- feat: redesign the interface around three panes\n- feat: add appearance settings\n\nView it: https://forge.example/mailbox/pull/12",
        ],
        'courrier' => [
            'from' => 'Sabah Postası',
            'subject' => 'Pazartesi basın özetiniz',
            'text' => "Merhaba,\n\nBugünün gündeminde: kış beklenenden erken geliyor, Bordeaux'da yeni bir müze açılıyor ve tatillere hazırlanmak için önerilerimiz.\n\nİyi okumalar!",
        ],
        'rail' => [
            'from' => 'Rail Express',
            'subject' => 'E-biletiniz Paris → Angoulême',
            'text' => "Merhaba,\n\nParis Montparnasse → Angoulême yolculuğu için e-biletiniz burada.\nKalkış 6 Aralık Cuma, saat 17.52, 12. vagon, 64. koltuk.\n\nBu bileti trende telefonunuzda ya da basılı olarak gösterin.\n\nİyi yolculuklar!",
            'attach' => ['e-ticket.pdf'],
        ],
        'mobile' => [
            'from' => 'Clear Mobile',
            'subject' => 'Kasım faturanız',
            'text' => "Merhaba,\n\n9,99 € tutarındaki Kasım faturanız hazır.\nTutar 5 Aralık'ta hesabınızdan tahsil edilecektir.\n\nClear Mobile ekibi",
            'attach' => ['invoice-november.pdf'],
        ],
        'pass' => [
            'from' => 'Kasa',
            'subject' => 'Linux üzerinde yeni oturum açma',
            'text' => "Fransa'da, Linux üzerindeki Firefox'tan hesabınıza yeni bir oturum açıldığını fark ettik.\n\nBu sizseniz bu mesajı yok sayabilirsiniz. Değilse parolanızı hemen değiştirin.",
        ],
        'carnet' => [
            'from' => 'Not Defteri',
            'subject' => 'Haftalık özet: 3 sayfa güncellendi',
            'text' => "Bu hafta çalışma alanınızda olanlar:\n\n- Ürün planı Hugo tarafından düzenlendi\n- 1. Çeyrek yol haritasında 4 yeni yorum var\n- Toplantı notları (Pazartesi) oluşturuldu",
        ],
        'librairie' => [
            'from' => 'Merkez Kitabevi',
            'subject' => '48213 numaralı siparişiniz hazır',
            'text' => "Merhaba,\n\nSiparişiniz mağazaya ulaştı:\n- “Sadeliğin Sanatı”, Dominique Loreau\n- “Clean Code”, Robert C. Martin\n\nSalıdan Cumartesiye, 10.00-19.00 arası teslim alabilirsiniz.",
        ],
        'meteo' => [
            'from' => 'Angoulême Hava Durumu',
            'subject' => 'Sarı uyarı: kuvvetli rüzgâr',
            'text' => "Charente'te bu akşam 20.00'den itibaren kuvvetli rüzgâr için sarı uyarı.\nSaatte 80 km'ye varan rüzgâr bekleniyor. Yolda dikkatli olun.",
        ],
        'banque' => [
            'from' => 'Bankam',
            'subject' => 'Hesap ekstreniz hazır',
            'text' => "Merhaba,\n\nKasım ayına ait hesap ekstreniz çevrim içi alanınızda ve ekte mevcuttur.",
            'attach' => ['statement-november.pdf'],
        ],
        'design' => [
            'from' => 'Design Weekly',
            'subject' => 'Doğru yapılmış karanlık mod: 7 ders',
            'text' => 'Bu hafta: yalnızca renkleri ters çevirmekten ibaret olmayan bir karanlık modun nasıl tasarlanacağı, kontrast oranlarının neden önemli olduğu ve ücretsiz bir ikon seti.',
        ],
        'photos' => [
            'from' => 'Fotoğraflarım',
            'subject' => 'Bir yıl önceki anılarınız',
            'text' => 'Bir yıl önce dağlardaydınız. Geçen 30 Kasım\'daki fotoğraflarınızla o anı yeniden yaşayın.',
            'attach' => ['memory.png'],
        ],
        'airline' => [
            'from' => 'Havayolu',
            'subject' => 'Rezervasyon onayı – Lisbon',
            'text' => "Lisbon uçuşunuz onaylandı.\nGidiş: 14 Şubat, 07.35. Dönüş: 18 Şubat, 19.10.\nRezervasyon kodu: QX7P2L.",
            'attach' => ['booking-lisbon.pdf'],
        ],
        'superoffers' => [
            'from' => 'Süper Fırsatlar',
            'subject' => 'Bir telefon KAZANDINIZ!!! Hemen tıklayın',
            'text' => 'Tebrikler! Seçildiniz. Hediyenizi almak için 24 saat içinde bu bağlantıya tıklayın: http://super-offers.example/winner',
        ],
        'banksecurity' => [
            'from' => 'Güvenlik Hizmeti',
            'subject' => 'Hesabınız askıya alınacak',
            'text' => 'Olağan dışı bir etkinlik tespit ettik. Hesabınızın askıya alınmaması için bilgilerinizi 48 saat içinde doğrulayın.',
        ],
        'oldforum' => [
            'from' => 'Eski Forum',
            'subject' => 'Sizi özledik!',
            'text' => 'Foruma uğramayalı epey oldu. İşte haftanın en popüler konuları.',
        ],
    ],

    'conversations' => [
        'report-1' => [
            'subject' => 'Üç aylık rapor – son sürüm',
            'text' => "Selam Bob,\n\nPazartesi konuştuğumuz rakamlarla birlikte üç aylık raporun son sürümü burada. Başlıca değişiklikler gelir bölümünde ve gelecek yılın öngörüsünde.\n\nCuma'dan önce son bir göz atabilir misin? Senin için uygunsa yönetim kuruluna göndereceğim.\n\nTeşekkürler!\nAlice",
            'attach' => ['report-q4.pdf', 'figures.xlsx'],
        ],
        'report-2' => [
            'subject' => 'Re: Üç aylık rapor – son sürüm',
            'text' => "Teşekkürler Alice, çok açık olmuş.\n\nTek bir not: 4. sayfada üçüncü çeyrek toplamı ekteki tabloyla uyuşmuyor. Kontrol edebilir misin?\n\nBob",
        ],
        'report-3' => [
            'subject' => 'Re: Üç aylık rapor – son sürüm',
            'text' => "İyi yakaladın, ekte bir yuvarlama hatasıydı. Düzeltildi, bu akşam yönetim kuruluna gönderiyorum.\n\nAlice",
        ],
        'dinner' => [
            'subject' => 'Cumartesi akşam yemeği?',
            'text' => "Merhaba!\n\nCumartesi akşamı, saat 20.00 civarı istasyonun yanındaki küçük İtalyan restorana gitmeyi düşünüyorduk. Müsait misiniz?\n\nCamille",
        ],
        'review' => [
            'subject' => 'Tasarım incelemesi notları',
            'text' => "Selam Camille,\n\nGenel olarak üç panelli yerleşim iyi çalışıyor. Birkaç not:\n- kompakt yoğunluk mobilde biraz sıkışık;\n- etiketler listede renkli olursa daha anlaşılır olur;\n- “Yeni mesaj” düğmesi kaydırırken görünür kalmalı.\n\nYarın konuşalım mı?\nBob",
        ],
        'hike' => [
            'subject' => 'Yürüyüşten fotoğraflar',
            'text' => 'İşte yürüyüşten fotoğraflar, zirvedeki en sevdiğim!',
            'attach' => ['summit.png'],
        ],
        'welcome' => [
            'subject' => 'Mailbox\'a hoş geldiniz',
            'text' => "Herkese merhaba,\n\nYeni posta kutunuz hazır. Temanızı Ayarlar › Görünüm bölümünden seçebilirsiniz ve sunucu mesajlarınızı tamamen gizli tutar.\n\nBir sorun yaşarsanız bu mesajı yanıtlamanız yeterli.\n\nYönetici",
        ],
    ],

    'drafts' => [
        'notice' => [
            'subject' => 'Tahliye bildirimi',
            'text' => "Sayın yetkili,\n\nİşbu yazıyla daireden ayrılma niyetimi bildiririm…",
        ],
        'gifts' => [
            'subject' => 'Hediye fikirleri',
            'text' => "Léa'nın doğum günü için şunu yapabiliriz…",
        ],
    ],

    'newsletter' => [
        'courrier' => [
            'masthead' => 'Sabah Postası',
            'image_alt' => 'Manşet',
            'weather_label' => 'Hava durumu',
            'weather_text' => 'Angoulême: 6°C, sağanak',
            'agenda_label' => 'Ajanda',
            'agenda_text' => 'Cumartesiden itibaren Noel pazarı',
            'footer' => 'Bu mesajı abone olduğunuz için alıyorsunuz.',
            'unsubscribe' => 'Abonelikten çık',
        ],
        'design' => [
            'logo_alt' => 'Design Weekly',
            'heading' => 'Doğru yapılmış karanlık mod',
            'cta' => 'Makaleyi oku',
        ],
    ],
    'compose' => [
        'subject' => 'Cumartesi',
        'text' => 'Merhaba Camille, cumartesi saat 20.00 harika. Dört kişilik yer ayırtayım mı?',
    ],
];
