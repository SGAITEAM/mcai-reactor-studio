// Visual demonstration only: these paths are not Monte Carlo histories or flux.
export function selectDemoFuelPosition(fuelCenters, eventNumber) {
    if (!fuelCenters.length) return null;
    return fuelCenters[(eventNumber * 37) % fuelCenters.length];
}
export function createDemoNeutronParticleLayer(THREE, scene, { reducedMotion = false, mobile = false, fuelCenters = [] } = {}) {
    const cap = mobile ? 48 : 160;
    const geometry = new THREE.SphereGeometry(0.085, 6, 4);
    const material = new THREE.MeshBasicMaterial({ color: 0x36d8ec, depthWrite: false, transparent: true, opacity: 0.88 });
    const particles = new THREE.InstancedMesh(geometry, material, cap);
    const haloGeometry = new THREE.SphereGeometry(0.17, 6, 4);
    const haloMaterial = new THREE.MeshBasicMaterial({ color: 0x55ddeb, transparent: true, opacity: 0.17, depthWrite: false, blending: THREE.AdditiveBlending });
    const halos = new THREE.InstancedMesh(haloGeometry, haloMaterial, cap);
    const ringGeometry = new THREE.RingGeometry(0.2, 0.27, 16);
    const ringMaterial = new THREE.MeshBasicMaterial({ color: 0xffb86b, transparent: true, opacity: 0, side: THREE.DoubleSide, depthWrite: false });
    const ring = new THREE.Mesh(ringGeometry, ringMaterial);
    ring.rotation.x = -Math.PI / 2;
    ring.visible = false;
    particles.frustumCulled = false;
    halos.frustumCulled = false;
    particles.instanceMatrix.setUsage(THREE.DynamicDrawUsage);
    halos.instanceMatrix.setUsage(THREE.DynamicDrawUsage);
    scene.add(particles);
    scene.add(halos);
    scene.add(ring);
    const dummy = new THREE.Object3D();
    const seeds = Array.from({ length: cap }, (_, i) => ({
        x: (i * 7 % 17) - 8, z: (i * 11 + Math.floor(i / 17) * 3) % 17 - 8,
        height: (i * 47 % 120) / 10 - 6, phase: i * 1.783,
    }));
    let shown = true;
    let paused = reducedMotion;
    let speed = 2.25;
    let density = 0.9;
    let quality = 1;
    let spacing = 1;
    let time = 0;
    let fissionEnabled = true;
    let eventTime = -10;
    let eventNumber = 0;
    let eventPosition = { x: 0, y: 0, z: 0 };
    particles.count = Math.round(cap * density * quality);
    halos.count = particles.count;
    particles.visible = shown;
    halos.visible = shown;

    function update(dt, force = false) {
        if (!force && (!shown || paused)) return;
        time += Math.min(dt, 0.1) * speed;
        if (fissionEnabled && !paused && fuelCenters.length && time - eventTime > 2.4) {
            const [x, z] = selectDemoFuelPosition(fuelCenters, eventNumber);
            eventPosition = { x: x * spacing, y: ((eventNumber * 3) % 9) - 4, z: z * spacing };
            eventTime = time;
            eventNumber++;
        }
        const age = time - eventTime;
        ring.visible = shown && !paused && fissionEnabled && age >= 0.35 && age < 1;
        if (ring.visible) {
            ring.position.set(eventPosition.x, eventPosition.y, eventPosition.z);
            ring.scale.setScalar(1 + (age - 0.35) * 3);
            ringMaterial.opacity = 0.55 * (1 - (age - 0.35) / 0.65);
        }
        for (let i = 0; i < particles.count; i++) {
            const p = seeds[i];
            dummy.position.set((p.x + Math.sin(time * 1.4 + p.phase) * 0.65) * spacing,
                ((p.height + time * (1.3 + i % 4 * 0.2) + 6) % 12) - 6,
                (p.z + Math.cos(time * 1.1 + p.phase) * 0.65) * spacing);
            // One incoming slot, then two outgoing slots depict the visual sequence.
            if (fissionEnabled && shown && age >= 0 && age < 0.35 && i === particles.count - 1) {
                dummy.position.set(eventPosition.x - (0.35 - age) * 4,
                    eventPosition.y, eventPosition.z);
            } else if (ring.visible && i >= particles.count - 2) {
                const direction = i === particles.count - 1 ? 1 : -1;
                const outgoing = age - 0.35;
                dummy.position.set(eventPosition.x + direction * outgoing * 3,
                    eventPosition.y + outgoing * (direction === 1 ? 0.8 : -0.6),
                    eventPosition.z + outgoing * 2);
            }
            dummy.updateMatrix();
            particles.setMatrixAt(i, dummy.matrix);
            halos.setMatrixAt(i, dummy.matrix);
        }
        particles.instanceMatrix.needsUpdate = true;
        halos.instanceMatrix.needsUpdate = true;
    }
    update(0, true);
    function updateBudget() {
        particles.count = Math.max(2, Math.round(cap * density * quality));
        halos.count = particles.count;
        update(0, true);
    }
    return {
        update,
        show(value) { shown = Boolean(value); particles.visible = shown; halos.visible = shown; ring.visible = shown && ring.visible; },
        pause(value) { paused = Boolean(value); if (paused) ring.visible = false; },
        setSpeed(value) { speed = Math.max(0.25, Math.min(3, Number(value))); },
        setDensity(value) { density = Math.max(0.1, Math.min(1, Number(value))); updateBudget(); },
        setQuality(value) { quality = Math.max(0.6, Math.min(1, value)); updateBudget(); },
        setSpacing(value) { spacing = value; update(0, true); },
        setColors(point, glow, fission) { material.color.set(point); haloMaterial.color.set(glow); ringMaterial.color.set(fission); },
        setFissionEnabled(value) { fissionEnabled = Boolean(value); if (!fissionEnabled) ring.visible = false; },
        get paused() { return paused; },
        dispose() { scene.remove(particles, halos, ring); geometry.dispose(); material.dispose(); haloGeometry.dispose(); haloMaterial.dispose(); ringGeometry.dispose(); ringMaterial.dispose(); },
    };
}
