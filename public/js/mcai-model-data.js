const dataNode = document.getElementById('model-evaluation-data');
if (dataNode) {
    const splits = JSON.parse(dataNode.textContent);
    const split = document.getElementById('model-split');
    const feature = document.getElementById('model-feature');
    const status = document.getElementById('model-chart-status');
    const version = document.querySelector('header .badge')?.textContent.trim() ?? 'MCAI';
    const names = { cv_oof: '5 katlı CV / OOF', calibration: 'Kalibrasyon', independent_test: 'Bağımsız test',
        ...(split.dataset.splitLabels ? JSON.parse(split.dataset.splitLabels) : {}) };
    const titles = {
        comparison: ['OpenMC k_eff / model k_eff', 'OpenMC k_eff', 'Model k_eff'],
        error: ['Mutlak k_eff hata dağılımı', '|k_model − k_OpenMC|', 'Senaryo sayısı'],
        field: ['3B alan bağıl L2 dağılımı', 'Senaryo bazlı bağıl L2', 'Senaryo sayısı'],
        parameter: ['Fiziksel girdi / mutlak k_eff hatası', 'Fiziksel girdi', '|k_model − k_OpenMC|'],
        paired_keff: ['Eşleştirilmiş k_eff hata karşılaştırması', 'Eski model mutlak hata', 'Yeni model mutlak hata'],
        paired_field: ['Eşleştirilmiş 3B alan hata karşılaştırması', 'Eski model bağıl L2', 'Yeni model bağıl L2'],
    };
    const canvases = Object.fromEntries([...document.querySelectorAll('[data-model-chart]')].map(canvas => [canvas.dataset.modelChart, canvas]));

    function axis(ctx, points, box, xLabel, yLabel, bars = false, diagonal = false) {
        const xs = points.map(point => point[0]), ys = points.map(point => point[1]);
        let minX = Math.min(...xs), maxX = Math.max(...xs), minY = Math.min(...ys), maxY = Math.max(...ys);
        if (diagonal) {
            minX = minY = Math.min(minX, minY);
            maxX = maxY = Math.max(maxX, maxY);
            if (minX === maxX) { minX = minY = minX - .5; maxX = maxY = maxX + .5; }
        }
        if (minX === maxX) { minX -= 0.5; maxX += 0.5; }
        if (bars) minY = 0;
        if (minY === maxY) maxY = minY + 1;
        const { left, top, width, height } = box;
        const x = value => left + (value - minX) / (maxX - minX) * width;
        const y = value => top + height - (value - minY) / (maxY - minY) * height;
        ctx.strokeStyle = '#a9b5c3'; ctx.fillStyle = '#344054'; ctx.lineWidth = 1;
        ctx.beginPath(); ctx.moveTo(left, top); ctx.lineTo(left, top + height); ctx.lineTo(left + width, top + height); ctx.stroke();
        ctx.font = '11px sans-serif';
        for (let i = 0; i <= 4; i++) {
            const vx = minX + (maxX - minX) * i / 4;
            const vy = minY + (maxY - minY) * i / 4;
            ctx.textAlign = 'center'; ctx.fillText(vx.toPrecision(3), x(vx), top + height + 18);
            ctx.textAlign = 'right'; ctx.fillText(vy.toPrecision(3), left - 7, y(vy) + 3);
        }
        ctx.textAlign = 'center'; ctx.font = '12px sans-serif';
        ctx.fillText(xLabel, left + width / 2, top + height + 37);
        ctx.save(); ctx.translate(15, top + height / 2); ctx.rotate(-Math.PI / 2); ctx.fillText(yLabel, 0, 0); ctx.restore();
        if (diagonal) {
            ctx.save(); ctx.strokeStyle = '#8895a7'; ctx.setLineDash([5, 4]);
            ctx.beginPath(); ctx.moveTo(x(minX), y(minX)); ctx.lineTo(x(maxX), y(maxX)); ctx.stroke(); ctx.restore();
        }
        return { x, y };
    }

    function histogram(values) {
        if (!values.length) return [];
        const count = Math.min(18, Math.max(4, Math.ceil(Math.sqrt(values.length))));
        const low = Math.min(...values), high = Math.max(...values), span = high - low || 1;
        const bins = Array(count).fill(0);
        for (const value of values) bins[Math.min(count - 1, Math.floor((value - low) / span * count))]++;
        return bins.map((total, i) => [low + span * (i + 0.5) / count, total]);
    }

    function draw(kind) {
        const canvas = canvases[kind], ctx = canvas.getContext('2d');
        const width = Math.max(320, canvas.clientWidth || 480), height = 300;
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = Math.round(width * dpr); canvas.height = Math.round(height * dpr);
        canvas.style.height = `${height}px`;
        ctx.scale(dpr, dpr); ctx.fillStyle = '#ffffff'; ctx.fillRect(0, 0, width, height);
        const paired = kind === 'paired_keff' || kind === 'paired_field';
        const activeSplit = paired ? 'independent_test' : split.value;
        const rows = splits[activeSplit] ?? [];
        let points = [];
        if (kind === 'comparison') points = rows.map(row => [row.reference_keff, row.predicted_keff]);
        if (kind === 'error') points = histogram(rows.map(row => row.absolute_error));
        if (kind === 'field') points = histogram(rows.filter(row => Number.isFinite(row.field_relative_l2)).map(row => row.field_relative_l2));
        if (kind === 'parameter') points = rows.filter(row => Number.isFinite(row.features?.[feature.value])).map(row => [row.features[feature.value], row.absolute_error]);
        if (kind === 'paired_keff') points = rows.filter(row => Number.isFinite(row.old_absolute_error)).map(row => [row.old_absolute_error, row.absolute_error]);
        if (kind === 'paired_field') points = rows.filter(row => Number.isFinite(row.old_field_relative_l2)).map(row => [row.old_field_relative_l2, row.field_relative_l2]);
        const [title, xLabel, yLabel] = titles[kind];
        ctx.textAlign = 'left'; ctx.fillStyle = '#1f2937'; ctx.font = '600 13px sans-serif';
        ctx.fillText(title, 48, 20);
        const label = split.dataset.splitLabels && (kind === 'field' || kind === 'paired_field')
            ? (activeSplit === 'cv_oof' ? '960 OOF · PCA12 + CatBoost' : '64 birincil test · PCA12 + CatBoost')
            : names[activeSplit];
        const sampleCount = ['error', 'field'].includes(kind) ? rows.filter(row => kind !== 'field' || Number.isFinite(row.field_relative_l2)).length : points.length;
        ctx.font = '11px sans-serif'; ctx.fillText(`${label} · n=${sampleCount}`, 48, 38);
        if (!points.length) {
            ctx.fillStyle = '#667085'; ctx.font = '14px sans-serif';
            ctx.fillText('Bu ayrım için eşleşen veri bulunmuyor.', 48, 132);
            document.querySelector(`[data-export="${kind}"]`).disabled = true;
            return;
        }
        document.querySelector(`[data-export="${kind}"]`).disabled = false;
        const box = { left: 65, top: 51, width: width - 89, height: height - 113 };
        const scale = axis(ctx, points, box, kind === 'parameter' ? feature.selectedOptions[0].textContent : xLabel, yLabel, kind === 'error' || kind === 'field', paired || kind === 'comparison');
        ctx.fillStyle = '#467fc3';
        if (kind === 'error' || kind === 'field') {
            const barWidth = box.width / points.length * 0.75;
            for (const [px, py] of points) ctx.fillRect(scale.x(px) - barWidth / 2, scale.y(py), barWidth, scale.y(0) - scale.y(py));
        } else {
            for (const [px, py] of points) { ctx.beginPath(); ctx.arc(scale.x(px), scale.y(py), 3, 0, Math.PI * 2); ctx.fill(); }
        }
        ctx.fillStyle = '#475467'; ctx.textAlign = 'left'; ctx.font = '11px sans-serif';
        ctx.fillText(paired ? 'Köşegen altı: yeni model hatası daha düşük' : kind === 'field' ? 'L2: ||alan_model − alan_OpenMC||₂ / ||alan_OpenMC||₂' : 'Referans: OpenMC · kaynak: eşleşmiş araştırma kaydı', 48, height - 6);
    }

    function redraw() {
        status.textContent = `${names[split.value]} · ${splits[split.value].length} eşleşmiş senaryo · ${version}`;
        Object.keys(canvases).forEach(draw);
    }
    split.addEventListener('change', redraw);
    feature.addEventListener('change', () => draw('parameter'));
    document.getElementById('model-advanced').addEventListener('toggle', event => { if (event.target.open) redraw(); });
    let resizeTimer;
    window.addEventListener('resize', () => { clearTimeout(resizeTimer); resizeTimer = setTimeout(() => { if (document.getElementById('model-advanced').open) redraw(); }, 150); });
    for (const button of document.querySelectorAll('[data-export]')) button.addEventListener('click', () => {
        const canvas = canvases[button.dataset.export];
        const link = document.createElement('a'); link.href = canvas.toDataURL('image/png');
        const activeSplit = button.dataset.export.startsWith('paired_') ? 'independent_test' : split.value;
        link.download = `mcai-${activeSplit}-${button.dataset.export}.png`; link.click();
    });
    document.getElementById('model-export-csv').addEventListener('click', () => {
        const rows = splits[split.value];
        const escape = value => { const text = String(value ?? ''); const safe = /^[=+@\-\t\r]/.test(text) ? `'${text}` : text; return `"${safe.replaceAll('"', '""')}"`; };
        const columns = ['scenario_id', 'fold', 'reference_keff', 'predicted_keff', 'absolute_error', 'field_relative_l2'];
        if (rows.some(row => Number.isFinite(row.old_absolute_error))) columns.push('old_predicted_keff','old_absolute_error','old_field_relative_l2');
        const csv = [columns.join(','), ...rows.map(row => columns.map(column => escape(row[column])).join(','))].join('\r\n');
        const url = URL.createObjectURL(new Blob(['\ufeff', csv], { type: 'text/csv;charset=utf-8' }));
        const link = document.createElement('a'); link.href = url; link.download = `mcai-${split.value}-paired.csv`; link.click();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
    });
    if (document.getElementById('model-advanced').open) redraw();
}
