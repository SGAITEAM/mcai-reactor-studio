# MCAI inference API

Laravel'den bağımsız, yalnızca yerel arayüzde çalıştırılması amaçlanan FastAPI adaptörü.
Model hesabı `../inference-package/mcai_inference/Predictor` tarafından yapılır;
modeller kopyalanmaz ve yeniden eğitilmez. Durum **PROVISIONAL_EXPLORATORY**:
fiziksel kabul, belirsizlik ve geçerlilik alanı doğrulanmamıştır.

## Kurulum ve çalıştırma

Python 3.11 ile proje kökünden (PowerShell):

```powershell
& 'C:\Users\abdul\AppData\Local\Programs\Python\Python311\python.exe' -m venv services/inference-api/.venv
& services/inference-api/.venv/Scripts/python.exe -m pip install -r services/inference-api/requirements.txt
Set-Location services/inference-api
& .venv/Scripts/python.exe -m uvicorn app.main:app --host 127.0.0.1 --port 8001
```

Linux sunucuda proje kökünden:

```bash
python3.11 -m venv services/inference-api/.venv
services/inference-api/.venv/bin/python -m pip install -r services/inference-api/requirements.txt
cd services/inference-api
.venv/bin/python -m uvicorn app.main:app --host 127.0.0.1 --port 8001
```

Paket başka bir dizindeyse güvenilir mutlak yolu `MCAI_INFERENCE_PACKAGE_DIR`
ortam değişkeninde verin. Joblib yalnızca güvenilir artefaktlardan yüklenmelidir.
Uvicorn'u dış ağa bağlamayın; üretimde Laravel yalnızca özel/yerel ağ üzerinden
erişmelidir. API CORS açmaz, Laravel kimlik doğrulamasını devralmaz ve henüz
Laravel arayüzüne bağlı değildir.

## HTTP sözleşmesi

- `GET /health`: model hazırsa `200`, yüklenemezse `503`.
- `GET /api/v1/model-info`: manifestteki özellik sırası, yöntem, alan şekli,
  doğrulama durumu ve kalibrasyon verileri. Geçerli giriş aralıkları bilinmiyor.
- `POST /api/v1/predict`: tek senaryo; eksik, fazla, boolean, metin ve sonlu
  olmayan sayılar `422` döndürür. Model yükleme hatası `503`, inference hatası
  `500` döndürür. İç hata ayrıntıları istemciye verilmez.

Paket README'sindeki kayıtlı ilk senaryodan örnek istek:

```json
{
  "scenario": {
    "u235_enrichment_wt_percent": 1.6,
    "fuel_temperature_K": 566.483,
    "moderator_temperature_K": 566.483,
    "coolant_pressure_MPa": 15.51320325,
    "elemental_boron_ppm": 975.0,
    "pin_pitch_cm": 1.25984,
    "pellet_radius_cm": 0.39218,
    "insertion_percent": 50.0
  }
}
```

Yanıt `keff`, ham `raw_normalized_kappa_fission_zyx` (20×17×17, `[z,y,x]`),
paket sürümü ve durumu içerir. Alan kırpılmaz, maskelenmez veya yeniden
normalize edilmez; negatif voxel olabilir. Referans maskeleri yalnızca kayıtlı
512 senaryoya aittir. Kalibrasyon MAE/L2 değerleri tek tahmin belirsizliği değildir.

## Test

```powershell
& services/inference-api/.venv/Scripts/python.exe -m pytest services/inference-api/tests -q
```

Bu testler API sözleşmesini ve kopyalanmış gerçek artefaktlarla örnek tahmini
denetler. Araştırma dizinindeki 25 kalibrasyon senaryosuyla özgün modellerin
sayısal karşılaştırmasını yeniden çalıştırmaz.
