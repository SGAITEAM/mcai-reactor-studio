# MCAI inference API

Laravel'den bağımsız, yalnız loopback arayüzünde çalışan FastAPI adaptörü. Model hesabı kardeş dizindeki inference paketine aittir. Araştırma statüsü PROVISIONAL_EXPLORATORY olarak korunur.

## Yerel Windows başlangıcı

Proje kökünde mevcut Python 3.11 sanal ortamını kullanın.

~~~powershell
& services/inference-api/.venv/Scripts/python.exe -m pip check
& services/inference-api/deploy/initialize-local.ps1
php artisan config:clear
& services/inference-api/.venv/Scripts/python.exe services/inference-api/serve.py --settings services/inference-api/.runtime/service.json
~~~

Hazırlık betiği erişimi kısıtlanmış .runtime dizininde anahtar üretir ve yerel Laravel .env dosyasına aynı anahtarı yazar. Anahtar ekrana basılmaz. Mevcut anahtar korunur. Korumalı servis 127.0.0.1:8002 adresini kullanır. Çalışmakta olan eski 8001 servisi otomatik durdurulmaz.

Yeni Windows ortamını Python 3.11 ile oluşturduktan sonra doğrulanmış kurulum sürümleri korunabilir.

~~~powershell
& services/inference-api/.venv/Scripts/python.exe -m pip install -r services/inference-api/requirements.lock.txt
~~~

Asıl requirements.txt ve inference paketi gereksinimleri değiştirilmedi. Linux üzerinde dondurulmuş ortamın kurulumu bu görevde yeniden test edilmedi.

## HTTP sözleşmesi

Tüm endpoint'ler Authorization Bearer anahtarı gerektirir.

- GET /health model hazırsa 200, model yoksa 503 döndürür.
- GET /api/v1/model-info özellik sırası, model sürümü ve araştırma durumunu döndürür.
- POST /api/v1/predict, scenario nesnesindeki tam sekiz sayısal girdiyi kabul eder.

Eksik veya yanlış anahtar 401, sunucu anahtarı yapılandırılmamışsa 503, geçersiz girdi 422, inference hatası 500 döndürür. Dokümantasyon ve artefakt indirme endpoint'leri kapalıdır.

Örnek senaryo inference-package/README.md içinde kayıtlı ilk veri satırıdır. Tahmin, keff ve ham raw_normalized_kappa_fission_zyx alanını döndürür. Şekil [20,17,17], eksen sırası [z,y,x]. Ham negatif değerler korunur. Belirsizlik, güven alanı ve fiziksel kabul hesaplanmaz. Kayıtlı yakıt maskeleri yeni senaryolara uygulanmaz.

## Kimlik bilgileri

serve.py özel ayar dosyasından MCAI_INFERENCE_API_KEY ortam değişkenini hazırlar. Alternatif olarak elle Uvicorn başlatırken bu değişkeni güvenli biçimde sağlamak gerekir. Paket konumu MCAI_INFERENCE_PACKAGE_DIR ile değiştirilebilir.

Modeller başlangıçta bir kez yüklenir. Hash kontrolü atlanmaz. Joblib dosyalarını yalnız güvenilir kaynaktan alın. API'yi 0.0.0.0 üzerinde başlatmayın. Tünel önünde Cloudflare Access servis kimliği ve API içinde ayrı Bearer anahtarı kullanılır.

## Test

~~~powershell
& services/inference-api/.venv/Scripts/python.exe -m pytest services/inference-api/tests -q
& services/inference-api/.venv/Scripts/python.exe services/inference-api/tests/live_roundtrip.py
~~~

İkinci komut korumalı yerel servisin çalışmasını gerektirir. Gerçek HTTP çıktısını doğrudan Predictor çıktısıyla karşılaştırır. Özgün araştırma dizinindeki 25 kalibrasyon senaryosunun yeniden karşılaştırılması ayrı bir işlemdir.

## Yayın ve operasyon

[Turhost, Cloudflare Tunnel, Windows açılış görevleri ve geri alma yönergesi](../../docs/deployment-academic-review.md)
