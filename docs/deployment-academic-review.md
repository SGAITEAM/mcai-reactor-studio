# MCAI akademisyen değerlendirmesi için yayın

## Durum ve mimari

Laravel, Turhost üzerindeki ayrı bir alt alan adında çalışır. Tarayıcı yalnız Laravel'in oturum ve CSRF korumalı `/simulation-lab/predict` adresini çağırır. Laravel, Cloudflare Access servis kimliği ve ayrıca Bearer anahtarıyla sabit tünel adresine bağlanır. Tünel Windows üzerindeki `127.0.0.1:8002` servisine ulaşır. Modemde port yönlendirme gerekmez.

Bu çalışma sırasında Turhost ve Cloudflare hesaplarına giriş yapılmadı. DNS, Access politikası, dış HTTPS testi ve açılış görevleri henüz etkinleştirilmedi. Yerel test sonuçları aşağıdaki ayrı bölümde bulunur.

## Dosyalar ve sürümler

- Gerçek proje kökü `C:\laragon\www\mcai` olarak doğrulandı. Dosya sisteminde AGENTS.md bulunmadı.
- HTTP uygulaması `services/inference-api/app/main.py`, Windows giriş noktası `services/inference-api/serve.py`.
- Mevcut bağımsız ortam `services/inference-api/.venv`, Python 3.11.9. Yeni ortam veya paket yükseltmesi yapılmadı.
- Paket gereksinimleri korunur. Kurulu ortamın kesin sürümleri `services/inference-api/requirements.lock.txt` dosyasına kaydedildi. Yeni Windows ortamında bu dosyayı kullanın. Linux kurulumu bu görevde yeniden sınanmadı.
- Kaynak model kodu `services/inference-package/mcai_inference/predictor.py`. Bu kod ve artefaktlar değiştirilmedi.
- `models/ensemble_keff_xgb_component.joblib`, `models/selected_k.joblib`, `models/selected_field.joblib`, `models/selected_field_pca.npz` mevcut. Yeni makineye bu klasörü ve eşleşen manifesti güvenilir kopyadan aktarın. `fuel_masks_reference.npz` kayıtlı senaryolara ait yardımcı veridir, yeni tahminlere uygulanmaz.
- Modeller Git dışında kalır. Turhost'a Python ortamını, modelleri ve `.runtime` klasörünü yüklemeyin.

## Yerel Windows servisi

PowerShell'de proje kökünden çalıştırın.

```powershell
& services/inference-api/.venv/Scripts/python.exe --version
& services/inference-api/.venv/Scripts/python.exe -m pip check
& services/inference-api/deploy/initialize-local.ps1
php artisan config:clear
& services/inference-api/.venv/Scripts/python.exe services/inference-api/serve.py --settings services/inference-api/.runtime/service.json
```

Hazırlık betiği `.runtime` erişimini mevcut Windows kullanıcısı, SYSTEM ve Administrators ile sınırlar. Rastgele anahtar üretir, Laravel `.env` dosyasına ve özel `service.json` dosyasına aynı anahtarı yazar. Anahtarı konsola yazmaz. Tekrar çalıştırıldığında mevcut anahtarı korur. Farklı iki mevcut anahtar bulursa durur.

8001 portunda önceden çalışan servis görüldüğü için yeni korumalı servis 8002 portuna ayrıldı. Eski sürece müdahale edilmedi. Tünel yalnız 8002'ye yönlendirilmelidir. Yeni servis yalnız loopback'e bağlanır. FastAPI dokümantasyonu ve model dosyaları HTTP üzerinden sunulmaz. Anahtar eksikse 503, eksik veya yanlış kimlik bilgisiyle istek yapılırsa 401 döner.

Yeni bilgisayarda önce Python 3.11 ortamını oluşturup dondurulmuş sürümleri yükleyin.

```powershell
python -m venv services/inference-api/.venv
& services/inference-api/.venv/Scripts/python.exe -m pip install -r services/inference-api/requirements.lock.txt
```

`python --version` 3.11 göstermiyorsa farklı sürümle devam etmeyin. Sanal ortamı bilgisayarlar arasında kopyalamayın.

## Sabit Cloudflare Tunnel ve Access

Bu bölüm Cloudflare hesabına ve alan adının ilgili DNS bölgesine erişim gerektirir. `inference.example.com` yerine seçilen ayrı API alt alanını kullanın. Mevcut ana sitenin DNS kaydını değiştirmeyin.

1. Resmî Cloudflare kaynağından `cloudflared` kurun. Bu makinede kurulu olmadığı görüldü.
2. Önce Zero Trust içinde API hostname'inin tamamını kapsayan Self-hosted Access uygulaması oluşturun. Varsayılan erişim kapalı olsun. Yalnız bir **Service Auth** politikasıyla MCAI için üretilen servis token'ını kabul edin. `Bypass`, `Everyone` veya yalnız etkileşimli giriş politikası kullanmayın.
3. Client ID ve Client Secret değerlerini Turhost'taki özel `.env` dosyasına aktarın. Bunları tarayıcı JS koduna, URL'ye, Git'e veya komut satırına eklemeyin. Access token'ı ile Python Bearer anahtarı ayrı kimlik bilgileridir.
4. Korumayı hazırladıktan sonra yerel adlandırılmış tüneli oluşturun.

```powershell
cloudflared tunnel login
cloudflared tunnel create mcai-inference
```

5. Oluşan UUID kimlik dosyasını, korumalı `services/inference-api/.runtime/` klasörüne kopyalayın. Account sertifikası `cert.pem` tünel çalıştırma görevine gerekli değildir.
6. `deploy/cloudflared.yml.example` dosyasını `.runtime/cloudflared.yml` olarak kopyalayın. UUID, hostname, credentials-file ve logfile yollarını gerçek mutlak yollarla değiştirin.
7. Yapılandırmayı doğrulayın ve yalnız API alt alanını yönlendirin.

```powershell
cloudflared tunnel --config C:/laragon/www/mcai/services/inference-api/.runtime/cloudflared.yml ingress validate
cloudflared tunnel route dns mcai-inference inference.example.com
cloudflared tunnel --config C:/laragon/www/mcai/services/inference-api/.runtime/cloudflared.yml run
```

Ingress yalnız `/health`, `/api/v1/model-info`, `/api/v1/predict` yollarını yerel servise aktarır. Diğer yollar 404'e düşer. Son kural catch-all 404 olmalıdır. Tüneli Access politikası oluşturulmadan açmayın. Geçici rastgele Quick Tunnel kullanılmaz.

## Açılış, yeniden başlatma ve log

Windows üzerinde çalışan bağımsız Python ortamı kullanıldığı için WSL görevine ihtiyaç yoktur. İki Task Scheduler görevi aynı Windows hesabıyla, bilgisayar açılışında 30 saniye gecikmeyle çalışacak şekilde hazırlanmıştır. Kullanıcı giriş yapmadan çalışması için Windows hesap parolası gerekir. PIN bu amaçla kullanılamayabilir. Kayıt sırasında yönetici veya zamanlanmış görev yetkisi gerekebilir.

```powershell
$credential = Get-Credential -UserName ([Security.Principal.WindowsIdentity]::GetCurrent().Name)
& services/inference-api/deploy/register-windows.ps1 -CloudflaredPath 'C:/Tools/cloudflared.exe' -Credential $credential
& services/inference-api/deploy/operations.ps1 -Action Start
```

Görev adları `MCAI-Inference` ve `MCAI-Tunnel`. Anahtar ve tünel token'ı görev argümanlarına yazılmaz. İşlem hata koduyla kapanırsa bir dakika sonra yeniden başlatılır. Çalışma süresi sınırı yoktur, eş zamanlı ikinci örnek açılmaz. Önceden aynı isimli görev varsa kayıt betiği üzerine yazmaz. Kayıt yarıda başarısız olursa yalnız o çalıştırmada oluşturulan görevleri kaldırır.

```powershell
& services/inference-api/deploy/operations.ps1 -Action Status
& services/inference-api/deploy/operations.ps1 -Action Logs
& services/inference-api/deploy/operations.ps1 -Action Restart
& services/inference-api/deploy/operations.ps1 -Action Stop
```

API logu `.runtime/api.log` dosyasında en fazla 2 MB ve üç arşivle döndürülür. Erişim logları kapalıdır, sunucu kimlik bilgileri yazılmaz. Cloudflared logu `.runtime/tunnel.log` dosyasındadır. Bu kısa değerlendirme dönemi boyunca boyutunu kontrol edin. Modeller başlangıçta yüklenemezse servis 503 gösterir. Artefaktı düzeltip servisi yeniden başlatın.

Görevler kurulmadan önce ön planda çalışan test servisini Ctrl+C ile durdurun. Windows uyku veya kapanma durumundayken ev servisi erişilemez. Bu görevde uyku ve güç ayarları değiştirilmedi.

## Turhost hazırlığı

Gerçek hosting paketi ve hesap ayarları henüz görülmedi. Kontroller Turhost hesabının PHP CLI ve web PHP ayarlarında ayrı ayrı yapılmalıdır.

- Laravel 11 için PHP en az 8.2, Composer 2 ve gerekli uzantıları doğrulayın. Önerilen seçim mevcut yerel 8.3 serisiyle uyumlu bir PHP sürümüdür.
- `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `mbstring`, `openssl`, `pcre`, `pdo`, `pdo_mysql`, `session`, `tokenizer`, `xml` etkin olmalıdır.
- MCAI için ayrı alt alan ve uygulama dizini kullanın. Örnek düzen `/home/ACCOUNT/apps/mcai`, document root ise **yalnız** `/home/ACCOUNT/apps/mcai/public` olmalıdır. Ana sitenin `public_html` içeriğini veya document root'unu değiştirmeyin. Panel bu document root'u kabul etmiyorsa Turhost desteğiyle ayarlamadan uygulama kökünü web'e açmayın.
- `storage` ve `bootstrap/cache` hosting kullanıcısı tarafından yazılabilir olsun. `777` vermeyin.
- Hosting'in API hostname'ine dış TCP 443/HTTPS çıkışı ve geçerli CA deposuyla TLS doğrulaması çalışmalıdır. `verify=false` kullanmayın.
- Alt alan için geçerli HTTPS sertifikası kurun. Cloudflare üzerinden proxy kullanılıyorsa origin sertifikasıyla **Full (strict)** kullanın. Ana sitenin mevcut SSL ayarını değiştirmeyin.
- `deploy/turhost.env.example` dosyasını yalnız sunucudaki özel `.env` için başlangıç alın. Örnek alanları gerçek değerlerle doldurun. Evdeki `.runtime/service.json` içindeki anahtarın aynısını güvenilir kanalla aktarın. APP_DEBUG=false ve güvenli session cookie ayarları korunmalıdır.
- Ayrı MCAI veritabanını kullanın. Mevcut MCAI verilerini güvenilir yedekten aktarın. Ana sitenin veritabanını seçmeyin. Bu görev için migration veya seeder çalıştırılması gerekmez.

Sunucuda uygulama kökünde çalıştırın.

```bash
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
composer check-platform-reqs --no-dev
# Yalnız ilk kurulumda APP_KEY boşsa çalıştırın
php artisan key:generate --force
php deploy/preflight.php --check-api
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

APP_KEY mevcutsa yeniden üretmeyin. Şablonlarda ve laboratuvarda mevcut public varlıkları kullanılır. Bu görev frontend derleme sistemi eklemez. Hesapta Composer yoksa uyumlu Linux/PHP ortamında vendor üretip dağıtın veya SSH/Composer erişimi sağlayın. Windows vendor içeriğini uyumluluk kontrolü olmadan kullanmayın.

`preflight.php` yalnız CLI'da çalışır. PHP uzantıları, production/debug/HTTPS/session ayarları, yazma izinleri ve kimliği doğrulanmış dış API sağlık isteğini kontrol eder. Anahtarları yazdırmaz. Document root, web PHP sürümü ve gerçek sertifika zinciri ayrıca panel/tarayıcı üzerinden doğrulanmalıdır.

## Son kabul kontrolü

1. Yayın adresinde HTTPS sertifikası ve güvenli session cookie doğrulanır. Ana sitenin yanıtı korunur. `/.env`, `/services/`, `/vendor/` ve modeller erişilemez olmalıdır.
2. Kimlik bilgisi olmadan API hostname'ine istek Access tarafından reddedilir. Doğru Access token'ı fakat eksik/yanlış Bearer ile Python 401 döndürmelidir. Yönlendirme başarı olarak kabul edilmez.
3. Demo kullanıcıyla giriş yapılır. Tahmin Et yanıtı doğrudan API yanıtıyla karşılaştırılır. Anahtarlar HTML, tarayıcı istekleri ve yanıtta bulunmamalıdır.
4. Reactor Studio'da enerji dağılımı ve gerçek model ham tahmini seçilir. Aynı ham alan 3B ve 2B kesitlerde görülmelidir. Negatif değerler korunur. Girdi değişince eski tahmin geçersizleşir.
5. Ev servisi durdurulur. Laravel 503 ve açık servis mesajı göstermelidir. Yeniden başlatınca tahmin geri gelmelidir. Tünel kesintisi de ayrıca sınanır.
6. Bilgisayar yeniden başlatılıp kullanıcı girişinden önce görevlerin ve tünelin açıldığı doğrulanır. Bu adım henüz uygulanmadı.

## Testler

### Bu makinede tamamlanan kontroller

| Kontrol | Sonuç |
| --- | --- |
| Gerçek artefaktlarla Python API ve hazırlık testleri | 13 başarılı |
| Laravel route, view ve proxy testleri | 16 başarılı, 73 assertion |
| Mevcut JavaScript testleri | 17 başarılı |
| Canlı HTTP ile kaydedilmiş ilk örnek | k-effective 0.9813608305658503 |
| HTTP ile doğrudan Predictor karşılaştırması | k farkı 0, tüm 5.780 alan değeri birebir eşit |
| Ham alan | 20×17×17, 249 negatif voxel korunuyor |
| Laravel ile doğrudan API karşılaştırması | k-effective ve tüm alan değerleri eşit |
| Anahtarsız / yanlış anahtarlı yerel API | 401 |
| Geçersiz girdi / yüklenemeyen model | 422 / 503 |
| Tarayıcı | Demo giriş, gerçek tahmin, mevcut 3B ham alan, XZ kesit seçimi, girdi değişiminde eski tahminin temizlenmesi görüldü |
| Servis kesintisi ve elle yeniden başlatma | Ulaşılamıyor mesajı gösterildi, yeniden başlatınca tahmin geri geldi |
| Gizlilik | Üretilen anahtar izlenen Git dosyalarında ve uygulama loglarında bulunmadı |
| Yerel PHP, Blade ve route cache | Kontroller başarılı |

Python testleri mevcut httpx/TestClient kullanımı için bir deprecation uyarısı üretiyor. Bağımlılık sürümlerini korumak için paket değiştirilmedi. Canlı HTTP karşılaştırması TestClient dışında ayrıca yapıldı. Özgün araştırma dizinindeki 25 senaryolu karşılaştırma bu ortamda yeniden çalıştırılmadı.

Turhost gerçek PHP/web SAPI, dış HTTPS, sabit DNS ve tünel, Cloudflare Access üzerindeki dış yetkisiz istek testi ve gerçek Windows yeniden açılış testi hesap erişimi sonrasına kaldı. Yerel production ön kontrolü production/HTTPS/Access ayarlarını onaylamadı. Ayrıca PHP `is_writable` kontrolü bu kısıtlı ortamda storage ve bootstrap/cache için başarısız döndü. Blade ve route cache yazımı başarılı olsa da hosting dosya izinlerinin uygun olduğu buradan çıkarılamaz.

```powershell
& services/inference-api/.venv/Scripts/python.exe -m pytest services/inference-api/tests -q
& services/inference-api/.venv/Scripts/python.exe services/inference-api/tests/live_roundtrip.py
node --test tests/js/*.test.mjs
php artisan test --filter='ExampleTest|SimulationPredictionTest|ModelDataTest'
```

`live_roundtrip.py` yalnız yerelde çalışır. Kayıtlı ilk senaryoyu, model hash'lerini, 401/422 durumlarını ve doğrudan Predictor ile HTTP yanıtının sayısal eşitliğini kontrol eder. `.runtime/live-result.json` üretir. Özgün araştırma projesinin 25 senaryolu karşılaştırması bu komutun kapsamına girmez.

## Geri alma

Önce yalnız `MCAI-Tunnel` görevini durdurun, ardından `MCAI-Inference` görevini durdurun. Gerekiyorsa bu iki görevi Task Scheduler üzerinden kaldırın. Yalnız MCAI API alt alanının DNS kaydını kaldırın, Access servis token'ını iptal edin. Ana sitenin DNS ve hosting ayarlarına dokunmayın.

Turhost'ta önceki MCAI sürümü ve ona ait `.env` yedeğini geri yükleyin. APP_KEY ve veritabanını koruyun. `php artisan config:clear`, `php artisan route:clear`, `php artisan view:clear` çalıştırıp yeniden önbellekleyin. API bağlantısını kapatmak için `MCAI_INFERENCE_API_KEY` boş bırakılırsa tahminler 503'e düşer. Kimlik doğrulamayı kapatıp tüneli açık bırakmayın. Yerel geliştirmede korumalı servis 8002 portundan kullanılabilir.

## Resmî başvuru kaynakları

- [Laravel 11 yayın gereksinimleri](https://laravel.com/docs/11.x/deployment)
- [Cloudflare yerel tünel yapılandırması](https://developers.cloudflare.com/cloudflare-one/networks/connectors/cloudflare-tunnel/do-more-with-tunnels/local-management/configuration-file/)
- [Cloudflare Access servis token'ları](https://developers.cloudflare.com/cloudflare-one/access-controls/service-credentials/service-tokens/)
- [Cloudflare Windows servis düzeni](https://developers.cloudflare.com/cloudflare-one/networks/connectors/cloudflare-tunnel/do-more-with-tunnels/local-management/as-a-service/windows/)
