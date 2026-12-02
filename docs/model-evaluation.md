# Model ve Veri: isteğe bağlı araştırma kanıtı

Sayfa temel kimliği ve toplu CV/kalibrasyon metriklerini `services/inference-package/model_manifest.json` içinden okur. Senaryo eşleşmeleri bu pakette yoktur. Gerçek araştırma dışa aktarımı hazırlanırsa dosyayı `storage/app/research/model-evaluation.json` konumuna koyun. Bu dizin `public/` altında değildir; Git'e kişisel/ham veri eklemeyin. Kayıt yoksa grafikler ve eğitim aralıkları gösterilmez.

Dosya şeması: `package_version` ve `dataset_manifest_sha256` değerleri model manifestiyle birebir eşleşmeli; `source` özgün raporun adı olmalı. `training_features`, manifest sırasındaki **tam 464 eğitim satırının** sekiz isimlendirilmiş sayısal girdisini taşımalı. Daha az satırla min–max üretilmez. Her satırda sekiz adın tamamı bulunmalı. Bu dosya gerçek OpenMC ve model araştırma kayıtlarından hazırlanmalı; elle örnek değer üretmeyin.

`splits` nesnesi isteğe bağlı olarak `cv_oof`, `calibration`, `independent_test` anahtarlarını içerir. Her dizi, eşleşmiş senaryo kayıtlarından oluşur. Her kayıtta benzersiz `scenario_id`, sonlu `reference_keff`, `predicted_keff` ve CV için 1–5 arası `fold` gerekir. İsteğe bağlı `features` sekiz ismi eksiksiz içerirse parametreye göre hata grafiği açılır. İsteğe bağlı `field_error_l2` (≥0) ve `field_reference_l2` (>0), **aynı senaryonun ham alanları için hesaplanan** normlar olmalıdır; bağıl L2 bu ikisinin oranından hesaplanır. Kayıt içermeyen veya geçersiz bir ayrımda grafik gösterilmez.

Özet manifest metrikleri ile senaryo bazlı grafikler farklı kanıt türleridir. İsteğe bağlı dosyanın sürüm ve veri kümesi kimliği uyuşmazsa tüm ek kanıt reddedilir. Üretim ortamında doğrulanmamış dosyaları araştırma kaydı gibi yerleştirmeyin.
