@php
    $names = [
        'u235_enrichment_wt_percent' => 'U-235 zenginliği',
        'fuel_temperature_K' => 'Yakıt sıcaklığı',
        'moderator_temperature_K' => 'Moderatör sıcaklığı',
        'coolant_pressure_MPa' => 'Soğutucu basıncı',
        'elemental_boron_ppm' => 'Elementel bor',
        'pin_pitch_cm' => 'Pin aralığı',
        'pellet_radius_cm' => 'Pelet yarıçapı',
        'insertion_percent' => 'Kontrol çubuğu girişi',
    ];
@endphp
<div class="vstack gap-3">
    @foreach($rows as $row)
        <div>
            <div class="d-flex justify-content-between gap-2 small mb-1">
                <span>{{ $names[$row['feature']] }}</span>
                <strong class="text-nowrap">%{{ number_format($row['percent'], 2, ',', '') }}</strong>
            </div>
            <div class="progress" style="height:7px" role="progressbar" aria-label="{{ $names[$row['feature']] }}" aria-valuenow="{{ $row['percent'] }}" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar bg-{{ $color ?? 'primary' }}" style="width:{{ $row['percent'] }}%"></div>
            </div>
        </div>
    @endforeach
</div>
