import { fieldColor, valueAt } from './field.js';

// EnergyDistributionLayer uses Reactor Studio's existing Scene, Camera and WebGLRenderer.
export function createEnergyDistributionLayer(THREE, scene) {
    const geometry = new THREE.BoxGeometry(.78, .78, .78);
    // Opaque instances make the signed field visible reliably from every camera angle.
    const material = new THREE.MeshBasicMaterial({ color: 0xffffff, side: THREE.DoubleSide });
    const voxels = new THREE.InstancedMesh(geometry, material, 20 * 17 * 17);
    voxels.instanceMatrix.setUsage(THREE.DynamicDrawUsage);
    voxels.visible = false;
    scene.add(voxels);
    const dummy = new THREE.Object3D();
    const color = new THREE.Color();
    const coordinates = [];
    let field = null, layer = 20, threshold = 0, mode = 'all';

    function updateInstances() {
        if (!field) { voxels.count = 0; return; }
        let count = 0;
        const magnitude = Math.max(Math.abs(field.minimum), Math.abs(field.maximum)) || 1;
        for (let z = 0; z < 20; z++) {
            if (layer !== 20 && layer !== z) continue;
            for (let y = 0; y < 17; y++) for (let x = 0; x < 17; x++) {
                if (mode === 'surface' && x > 0 && x < 16 && y > 0 && y < 16 && z > 0 && z < 19) continue;
                const value = valueAt(field, z, y, x);
                if (Math.abs(value) / magnitude < threshold) continue;
                // Three.js Y is vertical: scientific [z,y,x] maps to world [x,z,y].
                dummy.position.set(x - 8, z - 9.5, y - 8);
                dummy.updateMatrix();
                voxels.setMatrixAt(count, dummy.matrix);
                voxels.setColorAt(count, color.setStyle(fieldColor(field, value)));
                coordinates[count] = [z, y, x];
                count++;
            }
        }
        voxels.count = count;
        coordinates.length = count;
        voxels.instanceMatrix.needsUpdate = true;
        if (voxels.instanceColor) voxels.instanceColor.needsUpdate = true;
        voxels.computeBoundingSphere();
    }

    return {
        get mesh() { return voxels; },
        get field() { return field; },
        setField(next) { field = next; updateInstances(); },
        setLayer(next) { layer = next; updateInstances(); },
        setThreshold(next) { threshold = next; updateInstances(); },
        setMode(next) { mode = next; updateInstances(); },
        setVisible(next) { voxels.visible = next; },
        inspect(instanceId) {
            const point = coordinates[instanceId];
            if (!point || !field) return null;
            const [z, y, x] = point;
            return { z, y, x, value: valueAt(field, z, y, x) };
        },
        dispose() { scene.remove(voxels); geometry.dispose(); material.dispose(); },
    };
}
