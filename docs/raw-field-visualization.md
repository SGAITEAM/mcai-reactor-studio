# Ham model alanı görselleştirme sözleşmesi

`createRawPredictionField(payload)` yalnız `PROVISIONAL_EXPLORATORY` ve
`field_shape_zyx: [20,17,17]` yanıtını kabul eder. İç içe `[z][y][x]` sayılarını
satır-major sırayla `Float64Array` içine kopyalar. Değerler değiştirilmez;
negatif sayılar korunur, yakıt maskesi, kırpma ve yeniden normalizasyon yoktur.
Negatif voxel sayısı hesaplanır ve Laravel sayacı varsa onunla karşılaştırılır.
`fieldIndex(z,y,x) = (z*17+y)*17+x` hem 3B hem XY/XZ/YZ kesitlerin kaynağıdır.

Kaynak seçimi DEMO ve gerçek model ham tahmini arasında açıktır. Yeni tahmin
alınınca ham seçenek etkinleşir; fiziksel slider değişikliği eski sonucu geçersiz
kılar ve DEMO görünümüne döner. Geometri, kontrol çubukları, temsili animasyon
ve enerji `geometry-three.js` içindeki **aynı** Scene, Camera, OrbitControls ve
WebGLRenderer'ı kullanır. `energy-three.js` yalnızca bu sahneye takılan en çok
5.780 voxellik bir `InstancedMesh` katmanıdır; ikinci renderer oluşturmaz.
`prediction.js` form gönderiminde Laravel `/simulation-lab/predict` yanıtını
`onPrediction(body)` ile `index.js` dosyasına iletir. Orada
`createRawPredictionField(body)` ham alanı denetler ve kaynak seçeneğini açar.
Kullanıcı GERÇEK MODEL HAM TAHMİNİ seçince `selectField()` içindeki
`applyFieldToViews()` hem `mountSlice()` kesitine hem `mountThreeGeometry()`
nesnesinin `setField()` metoduna aynı field nesnesini aktarır. Bu metot
`createEnergyDistributionLayer()` katmanındaki mevcut instanced mesh'i günceller.
Enerji modu `setView('energy')` ile geometri grubunu gizleyip bu mesh'i gösterir;
kamera ve OrbitControls yeniden oluşturulmaz. Yeni girdi `onInvalidated()` ile
ham alanı geçersiz sayar, seçimi DEMO'ya döndürür ve aynı katmanı günceller.
WebGL/Three.js yüklenmezse mevcut Canvas hacim görünümü aynı ham veriyi çizer.
2B kesit her iki durumda aynı etkin `field` nesnesini okur.
Three.js dünyasında bilimsel `x` yatay, `y` derinlik, `z` düşey eksene yerleştirilir;
voxel seçiminde gösterilen koordinatlar yine bilimsel `[z,y,x]` dizisine aittir.

Ham görünümün renk haritası sıfır merkezlidir: gözlenen negatif minimum mavi,
sıfır nötr gri, pozitif maksimum turuncudur. İki taraf kendi uç değerine göre
ayrı ölçeklenir; sayıların kendisi ölçeklenmez. Eşik yalnız çizilen voxel
görünürlüğünü etkiler. Lejant gözlenen minimum, sıfır ve maksimumu gösterir.
Bu ham çıktı fiziksel doğrulama bekler; DEMO renk haritası ayrı kalır.
