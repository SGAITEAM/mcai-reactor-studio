# MCAI — Monte Carlo ve Açıklanabilir Yapay Zekâ ile Reaktör Simülasyonu

<p align="center">
  <strong>OpenMC araştırması · etkileşimli reaktör görselleştirmesi · açıklanabilir vekil model hedefi</strong>
</p>

<p align="center">
  Sabiha Gökçen Mesleki ve Teknik Anadolu Lisesi öğrencileri tarafından<br>
  TÜBİTAK 2204-A Lise Öğrencileri Araştırma Projeleri Yarışması için geliştirilmektedir.
</p>

> **Araştırma prototipi:** Web arayüzünde henüz canlı OpenMC, FastAPI veya eğitilmiş model bağlantısı yoktur. Laboratuvardaki parçacıklar, fisyon olayı ve 3B enerji alanı açıkça işaretlenmiş görsel demodur; nükleer güvenlik veya mühendislik hesabı için kullanılmaz.

## Proje fikri

Monte Carlo nötron taşınımı hesapları ayrıntılıdır, ancak çok sayıda senaryoyu etkileşimli incelemek için hesaplama maliyeti yüksektir. MCAI projesinin araştırma hedefi, OpenMC ile oluşturulan deneyleri kullanarak **k-effective** ve **normalize 3B kappa-fission dağılımı** için vekil modeller geliştirmek; belirsizlik ve eğitim verisine uzaklık gibi göstergelerle hangi durumların yeniden Monte Carlo doğrulaması gerektirdiğini incelemektir. Açıklanabilirlik araçları da model kararlarının yorumlanmasına yardımcı olmak üzere planlanmıştır.

Bu depo, projenin **Laravel tabanlı arayüzünü** içerir. Bilimsel deney ve model sonuçları arayüze canlı bağlanana kadar tahmin paneli sonuç üretmez.

## Şu an neler var?

| Bileşen | Durum |
| --- | --- |
| Genel Bakış | Kayıtlı araştırma bulgularının sabit özeti; canlı veri akışı yok. |
| Simülasyon Laboratuvarı | Sekiz pilot girdinin kontrol alanı, Reactor Studio ve 2B kesitler. |
| 17×17 geometri | 264 yakıt, 24 kılavuz ve bir merkez enstrümantasyon konumu; BEAVRS referans düzeni kullanılıyor. Yerel OpenMC geometri dosyasıyla bire bir eşleşme henüz doğrulanmadı. |
| Kontrol çubukları | 24 absorbanın ortak sokulma slider’ı; yalnız geometrik animasyon. |
| Enerji alanı | 20×17×17 `[z, y, x]` biçiminde **sentetik DEMO** normalize kappa-fission verisi; XY, XZ ve YZ kesitleri aynı veri nesnesini kullanır. |
| Parçacık ve fisyon efekti | Eğitim amaçlı, sınırlı bütçeli görsel animasyon; gerçek nötron geçmişi veya hesaplanmış flux değil. |
| Tahmin, belirsizlik ve SHAP | Servis ve doğrulanmış veri bekleniyor; sahte sonuç gösterilmez. |

Araştırma özetinde yer alan deney sayıları ve model değerlendirmeleri, kayıtlı raporların kapsamıyla birlikte okunmalıdır. Arayüzdeki **512 deney** ifadesi, 512 senaryo/transport kaydını anlatır; bütün senaryoların fiziksel kabulünün veya bağımsız model testinin tamamlandığı anlamına gelmez.

## Bilimsel ayrımlar

- **Geometri görünümü**, demetin parçalarını ve slider’lara bağlı *temsili* boyut değişimlerini gösterir. Pin pitch ve pelet çapı sahnedeki çizimi etkiler; bu hareketler OpenMC hesabı başlatmaz.
- **Kappa-fission alanı**, enerji üretimiyle ilişkili normalize bir hedef görselleştirmesidir. **Nötron akısı (flux)** ayrı bir fiziksel niceliktir ve mevcut enerji görünümü flux olarak etiketlenmez.
- **Demo nötron/fisyon animasyonu**, eğitimsel bir anlatımdır. Parçacık yolları, olay sıklığı ve iki çıkış gerçek Monte Carlo parçacık geçmişi veya reaksiyon hızı değildir.
- Yakıt peleti, kaplama ve aralarındaki boşluğun sahnedeki ölçüleri, yerel OpenMC tanımıyla henüz doğrulanmadığı için fiziksel geometri ölçüsü olarak kullanılmamalıdır.

## Teknoloji

- **Backend ve sayfalar:** PHP 8.2+, Laravel 11, Blade, Laravel Breeze kimlik doğrulaması.
- **Arayüz:** Vuexy tasarım bileşenleri, Bootstrap ve vanilla JavaScript. React veya Vue.js kullanılmaz.
- **Görselleştirme:** Three.js (geometri), Canvas (demo enerji hacmi ve 2B kesitler). Three.js ES modülü sürümü Blade import map içinde sabitlenmiştir ve CDN erişimi gerektirir.
- **Veri sözleşmesi:** [Simülasyon Laboratuvarı teknik notları](docs/simulation-lab-contract.md).

## Yerel kurulum

Bu yönergeler **web arayüzünü** çalıştırır; OpenMC, Python modeli veya API servisi kurmaz.

1. PHP 8.2+, Composer ve projeye uygun bir veritabanı ortamı hazırlayın. Kaynak kodu klonlayın ve bağımlılıkları yükleyin:

   ```bash
   git clone https://github.com/SGAITEAM/mcai-reactor-studio.git
   cd mcai-reactor-studio
   composer install
   ```

2. Ortam dosyasını oluşturun, `APP_URL` ile veritabanı bağlantısını kendi ortamınıza göre düzenleyin ve uygulama anahtarını üretin:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   Windows PowerShell’de `cp` yerine `Copy-Item .env.example .env` kullanılabilir. `.env` dosyasını veya kimlik bilgilerini depoya eklemeyin.

3. **Yeni ve boş bir geliştirme veritabanı** kullanıyorsanız Laravel tablolarını hazırlayın. Mevcut verisi olan bir veritabanında migration/seeder komutlarını durumunu incelemeden çalıştırmayın:

   ```bash
   php artisan migrate
   ```

4. Laragon sanal ana makinenizle açın veya geliştirme sunucusunu başlatın:

   ```bash
   php artisan serve
   ```

   Sunucu varsayılan olarak `http://127.0.0.1:8000` adresinde açılır. Giriş yaptıktan sonra `/dashboard` ve `/simulation-lab` yolları kullanılabilir. Bu iki sayfa kimlik doğrulaması gerektirir. Laravel başlangıç kitinin Vite kullanan sayfaları için ayrıca `npm install` ve `npm run dev` gerekebilir; Reactor Studio’nun kendi modülleri `public/js/mcai-lab` altındadır.

## Yol haritası

1. OpenMC deneylerinin kaynak, geometri ve veri bütünlüğü kontrollerini tamamlamak.
2. Vekil modelleri bağımsız veri üzerinde değerlendirmek; belirsizlik ve geçerlilik alanını raporlamak.
3. Doğrulanmış model çıktıları ve 3B alanı bir API üzerinden arayüze bağlamak.
4. SHAP, senaryo karşılaştırması ve Monte Carlo doğrulama önerisini gerçek verilerle sunmak.

Bu maddeler **hedef** olarak listelenmiştir; mevcut sürümün tamamlanmış özellikleri değildir.

---

**Geliştiren:** Sabiha Gökçen MTAL öğrenci ekibi · **Bağlam:** TÜBİTAK 2204-A araştırma projesi
