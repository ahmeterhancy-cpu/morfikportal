# 09 — İçerik ve veri

Site sıfırdan başlıyor; taşınacak veri yok. Gerçek içerik henüz yok, bu yüzden seed yer tutucu içerik + demo senaryosuyla başlar, gerçek içerik panelden girilir.

## Kullanıcıdan gelecek
| İçerik | Durum | Not |
|---|---|---|
| Tam yasal unvan, adres, vergi no, telefon, e-posta, sosyal medya | bekleniyor | `settings`'e girilir |
| Logo, favicon | bekleniyor | Faz 1'de geçici wordmark |
| Kurs/etkinlik/danışmanlık/abonelik listesi ve fiyatlar | bekleniyor | Yer tutucu seed |
| Eğitmen bilgileri ve fotoğrafları | bekleniyor | |
| Yasal metinler (7 adet) | kullanıcı hazırlıyor | Panelden `pages` |
| Banka hesap bilgisi (havale) | bekleniyor | `settings` |
| Tiko, Zoom, WhatsApp, Bunny/Vimeo anahtarları | bekleniyor | Yalnız `.env`, sohbete yazma |
| Kitap listesi (tanıtım) | bekleniyor | |

## Seed yapısı
`database/seeders/data/*.json` (kategoriler, SSS, yasal sayfa iskeletleri, ana sayfa blokları). Tek kaynak burasıdır (pakete girer). Kurs/etkinlik/paket/plan içeriği panelden girilir; production seed bunları oluşturmaz. Faz 2 sonrası güncel eşleme aşağıda.

## Eşleme tablosu (Faz 2'de doldurulur)
| seed dosyası | tablo | not |
|---|---|---|
| `categories.json` | categories | |
| `courses.json` | courses, sections, lessons | |
| `sessions.json` | course_sessions | tarihler `travelTo` testine uygun sabit |
| `consulting.json` | consulting_packages | |
| `plans.json` | subscription_plans | |
| `faq.json`, `books.json`, `pages.json`, `home_blocks.json` | ilgili tablolar | |

## Demo senaryosu (DemoSeeder)
Demo öğrenci (satın almış kurs, ilerleme, bileti, randevusu, sertifikası), demo eğitmen, demo yönetici, birkaç sipariş (paid/pending havale/failed), aktif abonelik. Demo kimlik bilgileri yalnız yerel; canlıda DemoSeeder çalışmaz.

## Görseller (stok, lisanslı)
Magnific/Freepik katalogundan, ücretsiz lisanslı ve yapay zekâ üretimi olmayan fotoğraflar. Web için küçültülüp `database/seeders/images/` altına konuldu; `ContentSeeder` bunları `public/uploads/seed/` altına kopyalar (var olan ezilmez). Kullanım koşulu: Freepik ücretsiz lisansı atıf ister; canlıya çıkmadan önce kaynak sayfalarındaki yazar atfı siteye (altbilgi veya "Görsel kaynakları" sayfası) eklenmeli ya da görseller kendi fotoğraflarınızla değiştirilmeli.

| Dosya | Kullanım | Kaynak başlık (Freepik) |
|---|---|---|
| `kurs-online.jpg` | demo online kurs kapağı | Online remote courses student being focused |
| `atolye.jpg` | demo atölye kapağı | Students at seminar |
| `etkinlik.jpg` | Etkinlikler sayfası üst görseli | Educational event |
| `danismanlik.jpg` | Danışmanlık sayfası üst görseli | Mid shot woman talking to man counselor |
| `kitap.jpg` | demo kitap kapağı | Books stack and plants assortment |

Gerçek kurs/etkinlik/kitap kapakları panelden yüklenir (`public/uploads`). Stok görseller yer tutucudur.

### Kategori görselleri
| Dosya | Kategori | Kaynak başlık (Freepik) |
|---|---|---|
| `kategori-kisisel-gelisim.jpg` | Kişisel Gelişim | Side view woman doing creative journaling |
| `kategori-mesleki-beceriler.jpg` | Mesleki Beceriler | Group of people working out business plan in an office |
| `kategori-saglik-yasam.jpg` | Sağlık ve Yaşam | Pretty woman concentrating and meditating on field |

Bu dört görsel demo kategorilerine bağlıdır. Kendi kategorilerinizin görselini Yönetim › Kategoriler'den yükleyin; atıf notu yukarıdaki lisans uyarısı gibidir.

### Danışmanlık paketi görselleri
Freepik ücretsiz lisans, kaynak gösterimi gerekir. Paketler `database/seeders/data/consulting_packages.json`'da; görsel Yönetim › Danışmanlık › Paketler'den değiştirilebilir.

| Dosya | Paket | Kaynak başlık (Freepik) |
|---|---|---|
| `danismanlik-kuantum.jpg` | Kuantum Alan Çalışması | Side view adult meditating with light |
| `danismanlik-bireysel-4.jpg` | Bireysel Danışmanlık · 4 Görüşme | Mid adult woman talking during appointment with psychotherapist |
| `danismanlik-bireysel-6.jpg` | Bireysel Danışmanlık · 6 Görüşme | Mid shot woman talking to man counselor |
| `danismanlik-sistem.jpg` | Sistem Çalışması | Hands holding purple crystal |
| `danismanlik-kocluk.jpg` | Yaşam Koçluğu Danışmanlık | Woman at home with notepad notebook thinking about plans |
| `danismanlik-sembol.jpg` | Bilinçaltı Sembol Dili | High angle woman relaxing with diary |
| `danismanlik-hipnoz.jpg` | Hipnoz Çalışması | Young woman meditating at home laid on floor |
| `sifa-mekan.jpg` | Mekan Temizliği | Aromatherapy lavender and incense wooden sticks flat lay |
| `sifa-prana.jpg` | Prana Enerji Seansı | Woman in energy therapy close up |
| `sifa-theta.jpg` | Theta Healing Seansı | Side view therapist helping woman heal |
| `sifa-cakra.jpg` | Çakra Analizi | Young woman meditating with chakras on her body |
| `egitim-kuantum.jpg` | Evrensel Kuantum Yasaları (canlı online) | Portrait of woman posing with universe projection texture |
| `egitim-duygu.jpg` | Duygu Düğümleri Çözme Eğitimi | Image of calm and relaxed woman meditating doing breathing practices holding hands on chest |
| `egitim-beden.jpg` | Beden İnanç Tekniği Eğitimi | Portrait of young mindful woman opens her chakra doing yoga on rubber mat at home |
| `egitim-sembol.jpg` | Bilinçaltı Sembol Dili Eğitimi | Full shot woman meditating at home with laptop |
| `fitness-seans.jpg` | Fitness Seans | Woman doing workout at the gym with trainer |
| `fitness-program.jpg` | Holistik Egzersiz Programı | Top view dumbbells with notebook |
| `fitness-yoga.jpg` | Yoga Seansı | Pretty lady in sporty top and leggings practicing yoga on yoga mat at home |
| `pandul.jpg` | Mağaza: Ametist Pandül (3:4) | Person conducting reiki therapy |
| `pandul-akik.jpg` | Mağaza: Akik Pandül (3:4) | Numerology concept still life (2150171500) |
| `pandul-obsidyen.jpg` | Mağaza: Obsidyen Pandül (3:4) | Numerology concept still life (2150171550) |
| `pandul-dumanli-kuvars.jpg` | Mağaza: Dumanlı Kuvars Pandül (3:4) | Numerology concept still life (2150171512) |

## Demo eğitmen fotoğrafları (yalnız yerel demo; yayında gerçek eğitmen fotoğrafıyla değiştirilir)
Freepik ücretsiz lisans, kaynak gösterimi gerekir: `egitmen-1.jpg` (Portrait of smiley business woman), `egitmen-2.jpg` (Confident middle aged woman portrait), `egitmen-3.jpg` (Man in black suit smiling), `egitmen-4.jpg` (Young handsome man in grey shirt smiling broadly). Gerçek kişilerin stok fotoğraflarıdır; demo eğitmen adları kurgusaldır. Canlıda eğitmen profilleri Yönetim › Eğitmenler'den eklenir, bu dosyalar kullanılmaz.
