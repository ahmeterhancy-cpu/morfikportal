# Morfik Portal — Yönetim Paneli Kullanım Kılavuzu

Panele `https://morfikportal.com/giris` adresinden yönetici hesabınızla girin; giriş sonrası otomatik olarak **Yönetim**'e yönlendirilirsiniz. Sol menü (telefonda ☰ düğmesi) rolünüze göre değişir.

## Roller
| Rol | Neler yapabilir |
|---|---|
| **Yönetici** | Her şey: içerik, siparişler, öğrenciler, kuponlar, ayarlar, metinler, raporlar |
| **Eğitmen** | Yalnız **kendi** kursları/etkinlikleri, kendi müsaitliği ve randevuları, kendi kurslarının yorum ve soruları |
| **Asistan** | Etkinliklerde katılımcı listesi ve yoklama, yorum/soru moderasyonu, iletişim mesajları. İçerik değiştiremez |

## 1. Gösterge Paneli
Bugünkü ve son 30 günün cirosu, onay bekleyen havaleler, yeni mesajlar, bekleyen yorum/soru ve yaklaşan etkinlik oturumlarının doluluğu. Kırmızı/sarı **"fazla satış"** uyarısı, kontenjan dolduktan sonra ödenen bilet olduğunu gösterir: o oturuma bakıp bilet iptal/iade kararı verin.

## 2. Kurslar (online)
1. **Yeni kurs** → başlık, fiyat (₺, örn. `1.250,50`), özet, açıklama, kategori, eğitmen, kapak görseli (en fazla 5 MB; otomatik küçültülür).
2. **Durum:** *Taslak* sitede görünmez; *Yayında* yapınca satışa açılır.
3. **Müfredat** sekmesi: bölüm ekleyin; her bölüme ders ekleyin. Ders türü *Video / Metin / PDF*. Video için sağlayıcıyı (Bunny / Vimeo / YouTube) ve **video kimliğini** girin:
   - Bunny: video GUID'i · Vimeo: sayı (gizli bağlantıda `123456789/abcdef`) · YouTube: 11 karakterlik kimlik veya adres.
   - "Herkese açık önizleme dersi" işaretlenirse kurs sayfasından herkes izleyebilir.
   - ↑↓ ile sıralayın. Derse PDF vb. **ek dosya** yükleyebilirsiniz (yalnız dersi alanlar indirir).
4. **Sınavlar** sekmesi: sınav oluşturun (geçme notu %), soru ekleyin (4 seçeneğe kadar; **doğru seçeneği soldaki düğmeyle işaretleyin**). Öğrenci kursu tamamlamak için tüm dersleri bitirmeli ve tüm sınavları geçmelidir.
5. Silinen kurs sitede görünmez; **satın alımlar ve öğrenci erişimleri korunur**.

## 3. Etkinlikler (yüz yüze)
- Kurs gibi oluşturulur (müfredat yok). **Oturumlar** sekmesinden tarih, saat, mekân, **kontenjan** (boş = sınırsız) ve gerekirse oturuma özel fiyat girin.
- Kontenjan dolunca ziyaretçi **bekleme listesine** katılır. Bilet iptal edilince veya kontenjanı artırınca sıradakine **24 saatlik** yer teklifi gider; süre dolarsa sıradakine geçer.
- **Katılımcılar** sayfasında: liste, **Giriş yap** (yoklama), geri alma, bilet iptali, **CSV indir**.
- **QR ile giriş:** katılımcının biletindeki QR kodu telefonunuzun kamerasıyla okutun; açılan sayfada **Giriş yap**'a basın (yönetim hesabınızla giriş yapmış olmanız gerekir).
- Bileti olan oturum silinmez, **iptal edilir** (iadeyi Siparişler'den yapın).
- Etkinliğe katılan öğrenci (kurs sertifika veriyorsa) otomatik **katılım sertifikası** alır.

## 4. Danışmanlık
- **Paketler** (yalnız yönetici): görüşme sayısı, süre (dk), fiyat, geçerlilik (gün). Satılmış paket silinmez, pasife alınır.
- **Müsaitlik:** haftanın günleri ve saat aralığı ekleyin ("Adım" = randevu başlangıç aralığı). **İstisnalar:** belirli bir günü tamamen kapatın, belli saatleri kapatın veya ek mesai ekleyin.
- Öğrenci panelinden müsait saatlerden birini seçer; en geç **12 saat** önce randevu alınabilir (Ayarlar'dan değişir). Aynı saat iki kişiye verilmez.
- **Randevular:** durum (Planlandı/Tamamlandı/Gelmedi), görüşme bağlantısı (Zoom yoksa elle girin), not. **İptal et ve hakkı iade et** yönetici iptalinde süreye bakmadan hakkı geri verir.
- Öğrenci kendisi iptal ederse: **24 saatten önce** iptalde hak iade edilir, sonrasında yanar.

## 5. Abonelik planları
Plan adı, dönem (aylık/yıllık), fiyat, **tümünü kapsar** veya seçili kurslar. Abone listesinde **gün ekle** (süre uzat) ve **sonlandır** vardır. Abonelik otomatik çekim yapmaz; süre bitmeden yenilenirse kalan süreye eklenir.

## 6. Siparişler (yalnız yönetici)
- Arama, durum/yöntem/tarih süzgeci, **CSV indir**.
- **Havale:** müşteri dekont yükler → siparişi açın → dekontu indirin → tutarı bankada kontrol edin → **Havaleyi onayla**. Onay anında erişim/bilet/hak otomatik verilir. Uygun değilse **Reddet** (sipariş iptal olur).
- **İade:** *İade et ve teslimatı geri al* erişimi kapatır, bileti iptal eder (yer bekleyene teklif edilir), kullanılmamış danışmanlık haklarını sıfırlar, aboneliği bitirir. **Kart ödemesinin parasını Tiko panelinden elle iade etmeniz gerekebilir** (ekran uyarır).
- Süresi geçen bekleyen siparişler (kart 30 dk, havale ayardaki gün sayısı) sistem tarafından otomatik iptal edilir.

## 7. Öğrenciler
Arama, profil, tüm erişim/sipariş/bilet/hak/abonelik/sertifika özeti. **Elle erişim ver** ile siparişsiz kurs açabilir, **Kaldır** ile geri alabilirsiniz. CSV indirilebilir.

## 8. Kuponlar
Kod (büyük harf, boşluksuz), tür (**yüzde** 1–100 veya **sabit ₺**), kapsam (tüm ürünler / seçili kurslar / seçili kategoriler), en az sepet tutarı, toplam ve kişi başı kullanım limiti, başlangıç/bitiş. Danışmanlık ve abonelik, kurs/kategori kapsamlı kuponlara girmez. Kullanılmış kupon silinmez, pasife alınır.

## 9. Sertifikalar
Sistem tamamlayanlara otomatik verir (**MP-2026-000001** numarası, doğrulama kodu ve QR'lı PDF). Buradan arayabilir, **elle verebilir** (öğrenci e-postası + kurs), PDF indirebilir, yalnız yönetici iptal edebilir. Doğrulama: `morfikportal.com/sertifika-dogrula`.

## 10. Yorumlar ve Sorular
Öğrenci yorumları ve soruları **onay bekler**. Yorumu *Onayla/Reddet*; soruya **yanıt yazınca soru da yayına girer** ve kurs sayfasında "Soru-Cevap" olarak görünür.

## 11. Site içeriği (yalnız yönetici)
- **Ana Sayfa Blokları:** blokları aç/kapat, ↑↓ sırala, başlık ve ayarını (JSON) düzenle. İçeriği boş olan blok otomatik gizlenir.
- **Sayfalar:** *Hakkımızda* ve **yasal metinler**. Yer tutuculu (`[… hazırlanacak]`) veya boş yasal metin **yayımlanamaz**. Yayımlanmış yasal metin değişirse sürümü artar.
  - KVKK + Gizlilik yayımlanmadan **kayıt**, Mesafeli Satış + Ön Bilgilendirme + İade de yayımlanmadan **ödeme** kapalı kalır.
- **Site Metinleri:** sitedeki sabit yazıları (düğmeler, başlıklar, uyarılar) koda dokunmadan değiştirin. Kutuyu boşaltıp kaydederseniz varsayılana döner.
- **Mesajlar:** iletişim formundan gelenler; durum işaretleyin. Bülten abonelerini CSV indirin.
- **Raporlar:** tarih aralığında ciro, günlük döküm, ürün türü/yöntem kırılımı, en çok satanlar, kupon kullanımı.

## 12. Ayarlar (yalnız yönetici)
Şirket unvanı/vergi bilgisi, iletişim ve WhatsApp numarası, sosyal medya, **banka hesapları**, havale bekleme süresi, randevu kuralları, WhatsApp şablon adları, GA4/Meta Pixel kimliği (yalnız çerez onayı verenlerde yüklenir) ve **modül anahtarları** (Sertifika, Randevu, Kontenjan, Üyelik). Kapatılan modülün sayfaları 404 verir ve menüden kalkar; veriler silinmez.
> Tiko, Zoom, WhatsApp ve video **gizli anahtarları** güvenlik için bu ekranda değil, sunucudaki `.env` dosyasındadır (`docs/13`).

## Sık sorulanlar
- **Müşteri ödeme yaptı ama erişim açılmadı:** Siparişi açın → "Ödemeler" boşsa ödeme sağlayıcıdan bildirim gelmemiş demektir; Tiko panelinden kontrol edin. Gerçekten ödendiyse **Öğrenciler › Elle erişim ver** ile açıp durumu bana bildirin.
- **Yanlışlıkla fazla bilet satıldı:** Siparişi **iade edin**; bilet iptal olur, yer bekleyene teklif edilir.
- **Öğrenci parolasını unuttu:** giriş sayfasında "Parolamı unuttum" kendi e-postasına bağlantı gönderir (e-posta kuyruğu için cron çalışıyor olmalı).
- **Bir yazıyı değiştirmek istiyorum:** önce Sayfalar/Ana Sayfa Blokları/Ayarlar'a bakın; sabit bir metinse **Site Metinleri**.
