# MCAI inference 0.1.0

Durum: PROVISIONAL_EXPLORATORY. Fiziksel kabul, bağımsız nihai test,
belirsizlik kalibrasyonu ve güven alanı kontrolü tamamlanmamıştır.

Girdi: model_manifest.json içindeki sekiz özellik ve fiziksel birimleri.
Scaler yoktur; eğitimde değerler doğrudan float matrisine çevrilmiştir.
k-effective: XGBoost ve CatBoost kaydedilmiş modellerinin 50/50 ortalaması.
Alan: CatBoost ile 12 PCA katsayısı; mean + coefficients @ basis,
C sıralı [z,y,x] (20,17,17). Ham alan negatif değer içerebilir;
kırpma, maskeleme veya yeniden normalizasyon yapılmaz.

Yakıt maskesi senaryonun geometrisine bağlıdır. fuel_masks_reference.npz
yalnız 512 bilinen eğitim veri kümesi kimliğinin maskelerini içerir.
Bilinmeyen yeni senaryoya otomatik uygulanamaz.

Örnek (Python 3.11.16; önce pip install -r requirements.txt):

    from mcai_inference import Predictor
    predictor = Predictor()
    result = predictor.predict({
        "u235_enrichment_wt_percent": 1.6,
        "fuel_temperature_K": 566.483,
        "moderator_temperature_K": 566.483,
        "coolant_pressure_MPa": 15.51320325,
        "elemental_boron_ppm": 975.0,
        "pin_pitch_cm": 1.25984,
        "pellet_radius_cm": 0.39218,
        "insertion_percent": 50.0,
    })
    print(result["keff"][0])
    print(result["raw_normalized_kappa_fission_zyx"][0].shape)

Bu girdi veri kümesinin ilk satırından alınmıştır; sonuç sayısı uydurulmaz.
Paket çoklu senaryo listesi de kabul eder. Belirsizlik sonucu üretmez.

Araştırma kökünden sayısal karşılaştırma:
    python exports/mcai-inference/tests/compare_research.py

Kaynak: research/model_512_optimization_v1 altındaki final_selection.json,
ensemble_check.json, saved_model_check.json, results.json. 464 eğitim ve
25 kalibrasyon; önceden incelenen 23 örnek bağımsız test değildir.
Sonraki ensemble_weight_study_v1, 30/70 oranını araştırmış fakat mevcut
50/50 oranının korunmasını önermiştir.

Windows/Laragon: klasörü MCAI projesinde services/inference-package
altına kopyalayın; Python 3.11 sanal ortamda bağımlılıkları kurun.
Model dosyalarını Git'e eklemeyin; ayrı güvenilir kanaldan aktarın.
Joblib dosyaları yalnız güvenilen kaynaktan yüklenmelidir.
Bu paket HTTP servisi veya FastAPI içermez.
# Model doğrulama ortamı

Kaydedilmiş modeller Python 3.11.16 ortamında eğitildi. Mevcut
openmc-proje Python 3.12 ortamında xgboost bulunmuyor; bu normaldir.
Araştırma ortamına paket eklemek yerine bağımsız bir ortam kullanın:

    conda create -n mcai-inference python=3.11 -y
    conda activate mcai-inference
    python -m pip install -r exports/mcai-inference/requirements.txt
    python exports/mcai-inference/tests/compare_research.py

Komutları /home/ascanipek/openmc-proje dizininden çalıştırın.
Optuna, pandas ve OpenMC bu karşılaştırma için gerekmez. Kurulum
başarısız olursa pip hata çıktısını inceleyin; bir sürümü rastgele
değiştirip sayısal eşitlik sonucunu geçerli saymayın.
