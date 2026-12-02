import { createDemoNeutronParticleLayer } from './demo-neutron-particles.js';
import { visualConfig } from './visual-config.js';
import { createEnergyDistributionLayer } from './energy-three.js';
import { createFuelFieldOverlay } from './fuel-field-overlay.js';

// Geometry, rods and energy share one Scene, Camera, OrbitControls and renderer.
export async function mountThreeGeometry(container, layout, selected = null) {
    const THREE = await import('three');
    const { OrbitControls } = await import('three/addons/controls/OrbitControls.js');
    const { RoomEnvironment } = await import('three/addons/environments/RoomEnvironment.js');
    const scene = new THREE.Scene();
    const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    container.append(renderer.domElement);
    // Generate once; do not assign to scene.environment so ML voxel colors stay independent.
    const pmrem = new THREE.PMREMGenerator(renderer);
    const room = new RoomEnvironment();
    let environmentTarget;
    try {
        environmentTarget = pmrem.fromScene(room, 0.06);
    } finally {
        room.dispose();
        pmrem.dispose();
    }

    const camera = new THREE.PerspectiveCamera(38, 1, 0.1, 250);
    camera.position.set(25, 20, 27);
    const controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.08;
    controls.minDistance = 19;
    controls.maxDistance = 250;
    controls.target.set(0, 0, 0);
    controls.update();
    // Cross-light the cylinders; the room map supplies the broad satin reflection.
    scene.add(new THREE.HemisphereLight(0xe4f4ff, 0x46506c, 1.0));
    const sun = new THREE.DirectionalLight(0xf4f7fc, 2.05);
    sun.position.set(-16, 19, 12);
    scene.add(sun);
    const fill = new THREE.DirectionalLight(0xaac8df, 0.5);
    fill.position.set(12, 10, -9);
    scene.add(fill);

    const palette = visualConfig.geometry;
    const fuelMaterial = new THREE.MeshStandardMaterial({ color: palette.dark.cladding, metalness: 0.48, roughness: 0.32, side: THREE.DoubleSide });
    const pelletMaterial = new THREE.MeshStandardMaterial({ color: palette.dark.pellet, metalness: 0.12, roughness: 0.8 });
    const tipMaterial = new THREE.MeshStandardMaterial({ color: palette.dark.fuelHighlight, metalness: 0.35, roughness: 0.57 });
    const guideMaterial = new THREE.MeshStandardMaterial({ color: palette.dark.guide, metalness: 0.42, roughness: 0.40, transparent: true, opacity: 0.4, depthWrite: false, side: THREE.DoubleSide });
    const instrumentMaterial = new THREE.MeshStandardMaterial({ color: palette.dark.instrument, metalness: 0.46, roughness: 0.48, transparent: true, opacity: 0.8, side: THREE.DoubleSide });
    const rodMaterial = new THREE.MeshStandardMaterial({ color: palette.dark.control, metalness: 0.22, roughness: 0.68 });
    for (const [material, intensity] of [[fuelMaterial, 0.8], [tipMaterial, 0.55],
        [guideMaterial, 0.45], [instrumentMaterial, 0.5], [rodMaterial, 0.3]]) {
        material.envMap = environmentTarget.texture;
        material.envMapIntensity = intensity;
    }
    const cylinder = new THREE.CylinderGeometry(visualConfig.dimensions.claddingRadius, visualConfig.dimensions.claddingRadius, 12, 10, 1, true);
    const pelletGeometry = new THREE.CylinderGeometry(visualConfig.dimensions.pelletRadius, visualConfig.dimensions.pelletRadius, 11.8, 10);
    const tubeGeometry = new THREE.CylinderGeometry(0.39, 0.39, 12.1, 12, 1, true);
    const tipGeometry = new THREE.CylinderGeometry(visualConfig.dimensions.pelletRadius, visualConfig.dimensions.pelletRadius, 0.18, 10);
    const fuelCount = layout.types.filter(type => type === 'fuel').length;
    const fuel = new THREE.InstancedMesh(cylinder, fuelMaterial, fuelCount);
    const pellets = new THREE.InstancedMesh(pelletGeometry, pelletMaterial, fuelCount);
    const fuelTips = new THREE.InstancedMesh(tipGeometry, tipMaterial, fuelCount);
    const dummy = new THREE.Object3D();
    let fuelIndex = 0;
    const guides = [];
    const controlGroups = new Map(layout.groups.map(group => [group.id, []]));
    const fuelCenters = [];
    const tubes = [];

    for (let y = 0; y < 17; y++) for (let x = 0; x < 17; x++) {
        const px = x - 8, pz = y - 8;
        if (layout.types[y * 17 + x] === 'fuel') {
            fuelCenters.push([x - 8, y - 8]);
            dummy.position.set(px, 0, pz);
            dummy.updateMatrix();
            fuel.setMatrixAt(fuelIndex++, dummy.matrix);
            pellets.setMatrixAt(fuelIndex - 1, dummy.matrix);
            dummy.position.y = 6.1;
            dummy.updateMatrix();
            fuelTips.setMatrixAt(fuelIndex - 1, dummy.matrix);
            continue;
        }
        const type = layout.types[y * 17 + x];
        if (type !== 'guide' && type !== 'instrument') throw new RangeError('Bilinmeyen geometri konumu.');
        const tube = new THREE.Mesh(tubeGeometry, type === 'instrument' ? instrumentMaterial : guideMaterial);
        tube.position.set(px, 0, pz);
        scene.add(tube);
        tubes.push({ mesh: tube, x: x - 8, z: y - 8 });
        if (type === 'guide') guides.push(tube);
    }
    fuel.instanceMatrix.needsUpdate = true;
    pellets.instanceMatrix.needsUpdate = true;
    fuelTips.instanceMatrix.needsUpdate = true;
    scene.add(fuel);
    scene.add(pellets);
    scene.add(fuelTips);

    const rodGeometry = new THREE.CylinderGeometry(0.27, 0.27, 12, 10);
    const rodCapGeometry = new THREE.SphereGeometry(0.34, 8, 6);
    const rodCaps = [];
    for (const group of layout.groups) for (const [y, x] of group.positions) {
        if (layout.types[y * 17 + x] !== 'guide') throw new RangeError('Kontrol elemanı bir kılavuz tüpte olmalıdır.');
        const rod = new THREE.Mesh(rodGeometry, rodMaterial);
        rod.position.set(x - 8, 11.1, y - 8);
        rod.scale.y = 0.82;
        rod.userData.insertion = 0;
        const cap = new THREE.Mesh(rodCapGeometry, rodMaterial);
        cap.position.set(x - 8, 16, y - 8);
        rod.userData.cap = cap;
        scene.add(rod);
        scene.add(cap);
        rodCaps.push(cap);
        controlGroups.get(group.id).push(rod);
    }

    const grid = new THREE.GridHelper(18, 18, 0x6f7894, 0x6f7894);
    grid.position.y = -6.15;
    scene.add(grid);
    const axes = new THREE.AxesHelper(4);
    axes.position.set(-10, -6.1, -10);
    scene.add(axes);
    function applyTheme() {
        const mode = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
        const colors = palette[mode];
        const style = container.parentElement.style;
        for (const key of ['cladding', 'pellet', 'guide', 'control', 'instrument']) style.setProperty(`--lab-${key}`, colors[key]);
        fuelMaterial.color.set(colors.cladding);
        pelletMaterial.color.set(colors.pellet);
        tipMaterial.color.set(colors.fuelHighlight);
        guideMaterial.color.set(colors.guide);
        instrumentMaterial.color.set(colors.instrument);
        rodMaterial.color.set(colors.control);
        particles?.setColors(colors.particle, colors.glow, colors.fission);
    }
    const particles = createDemoNeutronParticleLayer(THREE, scene, {
        reducedMotion: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        mobile: window.matchMedia('(max-width: 767px)').matches,
        fuelCenters,
    });
    applyTheme();
    const themeObserver = new MutationObserver(applyTheme);
    themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['data-bs-theme'] });
    const frameObjects = [fuel, pellets, fuelTips, ...guides, ...controlGroups.values(), ...rodCaps].flat();
    frameObjects.push(...scene.children.filter(item => item.material === instrumentMaterial));
    const geometryGroup = new THREE.Group();
    scene.add(geometryGroup);
    geometryGroup.add(...frameObjects);
    const energy = createEnergyDistributionLayer(THREE, scene);
    const fuelOverlay = createFuelFieldOverlay(THREE, scene, layout);
    let overlayShown = true;
    let currentView = 'geometry';
    let particlesShown = true;
    const raycaster = new THREE.Raycaster();
    const pointer = new THREE.Vector2();
    renderer.domElement.addEventListener('click', event => {
        if (currentView !== 'energy' || !selected || !energy.mesh.visible) return;
        const rect = renderer.domElement.getBoundingClientRect();
        pointer.set(2 * (event.clientX - rect.left) / rect.width - 1,
            1 - 2 * (event.clientY - rect.top) / rect.height);
        raycaster.setFromCamera(pointer, camera);
        const hit = raycaster.intersectObject(energy.mesh)[0];
        if (!hit || hit.instanceId === undefined) return;
        const point = energy.inspect(hit.instanceId);
        if (point) selected.textContent = `x=${point.x}, y=${point.y}, z=${point.z} · ${energy.field.source === 'raw-ml-prediction' ? 'ham ML' : 'DEMO'} ${point.value.toExponential(6)}`;
    });
    let userMovedCamera = false;
    controls.addEventListener('start', () => { userMovedCamera = true; });
    function setGeometry({ pinPitch, pelletDiameter }) {
        if (!Number.isFinite(pinPitch) || pinPitch < 1.20 || pinPitch > 1.30 ||
            !Number.isFinite(pelletDiameter) || pelletDiameter < 0.80 || pelletDiameter > 0.85) {
            throw new RangeError('Görsel geometri parametreleri aralık dışında.');
        }
        const spacing = pinPitch / visualConfig.dimensions.referencePitch;
        // Visual radius only: the pellet is not asserted to be the full clad diameter.
        const radiusScale = pelletDiameter / visualConfig.dimensions.referencePelletDiameter;
        fuelCenters.forEach(([x, z], i) => {
            dummy.position.set(x * spacing, 0, z * spacing);
            dummy.scale.set(1, 1, 1);
            dummy.updateMatrix();
            fuel.setMatrixAt(i, dummy.matrix);
            dummy.scale.set(radiusScale, 1, radiusScale);
            dummy.updateMatrix();
            pellets.setMatrixAt(i, dummy.matrix);
            dummy.position.y = 6.1;
            dummy.updateMatrix();
            fuelTips.setMatrixAt(i, dummy.matrix);
        });
        dummy.scale.set(1, 1, 1);
        fuel.instanceMatrix.needsUpdate = true;
        pellets.instanceMatrix.needsUpdate = true;
        fuelTips.instanceMatrix.needsUpdate = true;
        fuel.computeBoundingBox();
        pellets.computeBoundingBox();
        fuelTips.computeBoundingBox();
        for (const { mesh, x, z } of tubes) mesh.position.set(x * spacing, 0, z * spacing);
        particles.setSpacing(spacing);
        fuelOverlay.setSpacing(spacing);
        for (const group of layout.groups) group.positions.forEach(([y, x], i) => {
            const rod = controlGroups.get(group.id)[i];
            rod.position.x = (x - 8) * spacing;
            rod.position.z = (y - 8) * spacing;
            rod.userData.cap.position.x = rod.position.x;
            rod.userData.cap.position.z = rod.position.z;
        });
        if (!userMovedCamera) fitCamera();
    }
    function fitCamera(force = false) {
        if (userMovedCamera && !force || !container.clientWidth || !container.clientHeight) return;
        const bounds = new THREE.Box3();
        for (const object of frameObjects) if (object.visible) bounds.expandByObject(object);
        if (bounds.isEmpty()) return;
        const center = bounds.getCenter(new THREE.Vector3());
        const radius = bounds.getBoundingSphere(new THREE.Sphere()).radius;
        const vertical = THREE.MathUtils.degToRad(camera.fov);
        const horizontal = 2 * Math.atan(Math.tan(vertical / 2) * camera.aspect);
        const distance = radius * 1.16 / Math.sin(Math.min(vertical, horizontal) / 2);
        const direction = camera.position.clone().sub(controls.target).normalize();
        controls.target.copy(center);
        camera.position.copy(center).addScaledVector(direction, distance);
        // Keep clipping planes stable while OrbitControls zooms and pans.
        camera.near = 0.5;
        camera.far = 500;
        camera.updateProjectionMatrix();
        controls.update();
    }
    const resizeObserver = new ResizeObserver(() => {
        const width = container.clientWidth, height = container.clientHeight;
        if (!width || !height) return;
        renderer.setSize(width, height, false);
        camera.aspect = width / height;
        camera.updateProjectionMatrix();
        fitCamera();
    });
    resizeObserver.observe(container);
    let visible = true;
    let frame;
    let last = performance.now();
    let frameSamples = 0, frameTime = 0;
    function animate(now) {
        if (!visible) return;
        frame = requestAnimationFrame(animate);
        const elapsed = Math.min((now - last) / 1000, 0.1);
        last = now;
        frameSamples++;
        frameTime += elapsed;
        if (frameSamples >= 120) {
            particles.setQuality(frameTime / frameSamples > 0.035 ? 0.65 : 1);
            frameSamples = 0;
            frameTime = 0;
        }
        if (currentView === 'geometry') particles.update(elapsed);
        for (const group of layout.groups) {
            const target = group.insertion / 100;
            for (const rod of controlGroups.get(group.id)) {
                rod.userData.insertion += (target - rod.userData.insertion) * Math.min(1, elapsed * 6);
                const progress = rod.userData.insertion;
                const length = 9.8 + 2.2 * progress;
                const top = 16 - 9.5 * progress;
                rod.scale.y = length / 12;
                rod.position.y = top - length / 2;
                rod.userData.cap.position.y = top;
            }
        }
        controls.update();
        renderer.render(scene, camera);
    }
    frame = requestAnimationFrame(animate);
    return {
        setField(value) { energy.setField(value); fuelOverlay.setField(value); fuelOverlay.setVisible(overlayShown && currentView === 'geometry'); if (selected) selected.textContent = 'Konum seçilmedi'; },
        setView(value) {
            currentView = value;
            geometryGroup.visible = value === 'geometry';
            energy.setVisible(value === 'energy');
            fuelOverlay.setVisible(overlayShown && value === 'geometry');
            particles.show(particlesShown && value === 'geometry');
        },
        showFuelField(value) { overlayShown = Boolean(value); fuelOverlay.setVisible(overlayShown && currentView === 'geometry'); },
        setLayer(value) { energy.setLayer(value); },
        setThreshold(value) { energy.setThreshold(value); },
        setMode(value) { energy.setMode(value); },
        get energyField() { return energy.field; },
        get rendererElement() { return renderer.domElement; },
        setVisible(value) {
            if (visible !== value) {
                visible = value;
                if (visible) { last = performance.now(); frame = requestAnimationFrame(animate); }
                else cancelAnimationFrame(frame);
            }
            container.hidden = !value;
        },
        showRods(value) { for (const rods of controlGroups.values()) for (const rod of rods) { rod.visible = value; rod.userData.cap.visible = value; } fitCamera(); },
        showGuides(value) { for (const guide of guides) guide.visible = value; fitCamera(); },
        showFuel(value) { fuel.visible = value; pellets.visible = value; fuelTips.visible = value; fitCamera(); },
        showCladding(value) { fuel.visible = value; fitCamera(); },
        showPellet(value) { pellets.visible = value; fuelTips.visible = value; fitCamera(); },
        setCladdingTranslucent(value) { fuelMaterial.transparent = value; fuelMaterial.opacity = value ? 0.24 : 1; fuelMaterial.depthWrite = !value; fuelMaterial.needsUpdate = true; },
        setGeometry,
        showParticles(value) { particlesShown = Boolean(value); particles.show(particlesShown && currentView === 'geometry'); },
        pauseParticles(value) { particles.pause(value); },
        setParticleSpeed(value) { particles.setSpeed(value); },
        setParticleDensity(value) { particles.setDensity(value); },
        setFissionEnabled(value) { particles.setFissionEnabled(value); },
        get particlesPaused() { return particles.paused; },
        resetCamera() { userMovedCamera = false; camera.position.set(25, 20, 27); controls.target.set(0, 0, 0); fitCamera(true); },
        dispose() { cancelAnimationFrame(frame); resizeObserver.disconnect(); themeObserver.disconnect(); controls.dispose(); particles.dispose(); energy.dispose(); fuelOverlay.dispose(); fuelMaterial.dispose(); pelletMaterial.dispose(); tipMaterial.dispose(); guideMaterial.dispose(); instrumentMaterial.dispose(); rodMaterial.dispose(); environmentTarget.dispose(); renderer.dispose(); cylinder.dispose(); pelletGeometry.dispose(); tubeGeometry.dispose(); tipGeometry.dispose(); rodGeometry.dispose(); rodCapGeometry.dispose(); container.replaceChildren(); },
    };
}
