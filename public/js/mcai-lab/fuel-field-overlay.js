import { fieldColor, valueAt } from './field.js';

// Visual encoding of the raw [z,y,x] field at fuel positions; no data processing.
export function createFuelFieldOverlay(THREE, scene, layout) {
    const fuel = [];
    for (let y = 0; y < 17; y++) for (let x = 0; x < 17; x++) {
        if (layout.types[y * 17 + x] === 'fuel') fuel.push({ x, y });
    }
    const geometry = new THREE.CylinderGeometry(.48, .48, .48, 10, 1, true);
    const material = new THREE.MeshBasicMaterial({ color: 0xffffff, transparent: true, opacity: .72,
        depthWrite: false, side: THREE.DoubleSide });
    const bands = new THREE.InstancedMesh(geometry, material, fuel.length * 20);
    bands.instanceMatrix.setUsage(THREE.DynamicDrawUsage);
    scene.add(bands);
    const dummy = new THREE.Object3D();
    const color = new THREE.Color();
    let field = null, spacing = 1, enabled = false;

    function update() {
        let i = 0;
        if (field?.source === 'raw-ml-prediction') {
            for (let z = 0; z < 20; z++) for (const { x, y } of fuel) {
                dummy.position.set((x - 8) * spacing, -5.7 + z * .6, (y - 8) * spacing);
                dummy.updateMatrix();
                bands.setMatrixAt(i, dummy.matrix);
                bands.setColorAt(i, color.setStyle(fieldColor(field, valueAt(field, z, y, x))));
                i++;
            }
        }
        bands.count = i;
        bands.visible = enabled && i > 0;
        bands.instanceMatrix.needsUpdate = true;
        if (bands.instanceColor) bands.instanceColor.needsUpdate = true;
        if (i) bands.computeBoundingSphere();
    }
    return {
        get count() { return bands.count; },
        setField(next) { field = next; update(); },
        setSpacing(next) { spacing = next; update(); },
        setVisible(next) { enabled = next; bands.visible = enabled && bands.count > 0; },
        dispose() { scene.remove(bands); geometry.dispose(); material.dispose(); },
    };
}
