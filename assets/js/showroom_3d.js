/**
 * ShopEase - 3D Showroom Engine (Three.js Isometric Scene)
 * Features:
 *  - 6 Interactive department display islands with floating holographic markers
 *  - Raycasting hover & click selection linked to live product drawer
 *  - Smooth OrbitControls with camera target interpolation
 *  - IntersectionObserver loop gating & prefers-reduced-motion check
 */

(function () {
    const container = document.getElementById('showroomContainer');
    const fallback = document.getElementById('showroomFallback');
    if (!container) return;

    // 1. WebGL Support Verification
    function checkWebGL() {
        try {
            const c = document.createElement('canvas');
            return !!(window.WebGLRenderingContext && (c.getContext('webgl') || c.getContext('experimental-webgl')));
        } catch (e) {
            return false;
        }
    }

    if (typeof THREE === 'undefined' || !checkWebGL()) {
        if (fallback) fallback.style.display = 'flex';
        return;
    }

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const categories = window.SHOWROOM_CATEGORIES || [];

    // 2. Scene, Camera & Renderer
    const scene = new THREE.Scene();
    scene.background = new THREE.Color(0x14121F);

    const aspect = container.clientWidth / (container.clientHeight || 400);
    const camera = new THREE.PerspectiveCamera(40, aspect, 0.5, 120);
    const initialPos = new THREE.Vector3(18, 16, 18);
    camera.position.copy(initialPos);

    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({ antialias: true, alpha: false });
        renderer.setSize(container.clientWidth, container.clientHeight || 400);
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        renderer.shadowMap.enabled = true;
        renderer.shadowMap.type = THREE.PCFSoftShadowMap;
        container.appendChild(renderer.domElement);
    } catch (e) {
        if (fallback) fallback.style.display = 'flex';
        return;
    }

    // 3. OrbitControls
    const controls = new THREE.OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.06;
    controls.maxPolarAngle = Math.PI / 2.15; // Prevent camera under floor
    controls.minDistance = 8;
    controls.maxDistance = 42;
    controls.target.set(0, 0, 0);

    // 4. Lighting Rig
    const ambient = new THREE.AmbientLight(0xffffff, 0.7);
    scene.add(ambient);

    const dirLight = new THREE.DirectionalLight(0xffffff, 1.3);
    dirLight.position.set(15, 25, 12);
    dirLight.castShadow = true;
    dirLight.shadow.mapSize.width = 1024;
    dirLight.shadow.mapSize.height = 1024;
    scene.add(dirLight);

    const purpleLight = new THREE.PointLight(0x9333ea, 2.5, 30);
    purpleLight.position.set(0, 8, 0);
    scene.add(purpleLight);

    // 5. Showroom Floor & Grid
    const floorGeo = new THREE.CylinderGeometry(15, 15.2, 0.6, 48);
    const floorMat = new THREE.MeshStandardMaterial({
        color: 0x1a1826,
        roughness: 0.35,
        metalness: 0.2
    });
    const floor = new THREE.Mesh(floorGeo, floorMat);
    floor.position.y = -0.3;
    floor.receiveShadow = true;
    scene.add(floor);

    // Neon Rim
    const rimGeo = new THREE.TorusGeometry(15.1, 0.08, 16, 64);
    const rimMat = new THREE.MeshBasicMaterial({ color: 0x6d5bf0 });
    const rim = new THREE.Mesh(rimGeo, rimMat);
    rim.rotation.x = Math.PI / 2;
    rim.position.y = 0.02;
    scene.add(rim);

    // Grid Overlay
    const grid = new THREE.GridHelper(26, 26, 0x6d5bf0, 0x2c293e);
    grid.position.y = 0.03;
    scene.add(grid);

    // 6. Interactive Pedestals & Hotspots
    const pedestals = [];
    const interactiveMeshes = [];
    const pedestalPositions = [
        { x: -6.5, z: -4.5, color: 0x8b5cf6, shape: 'torus' },      // Audio Gear
        { x: 0,    z: -4.5, color: 0x10b981, shape: 'ring' },       // Smart Wearables
        { x: 6.5,  z: -4.5, color: 0xec4899, shape: 'octa' },       // Gaming Tech
        { x: -6.5, z: 4.5,  color: 0xf59e0b, shape: 'cylinder' },   // Desk & Workspace
        { x: 0,    z: 4.5,  color: 0x06b6d4, shape: 'icosa' },      // Smart Home
        { x: 6.5,  z: 4.5,  color: 0x6366f1, shape: 'capsule' }     // Power & Cables
    ];

    categories.forEach((cat, idx) => {
        const conf = pedestalPositions[idx % pedestalPositions.length];
        const group = new THREE.Group();
        group.position.set(conf.x, 0, conf.z);

        // Cylindrical Base Platform
        const baseGeo = new THREE.CylinderGeometry(1.6, 1.8, 0.7, 32);
        const baseMat = new THREE.MeshStandardMaterial({
            color: 0x221f33,
            roughness: 0.3,
            metalness: 0.4
        });
        const baseMesh = new THREE.Mesh(baseGeo, baseMat);
        baseMesh.position.y = 0.35;
        baseMesh.castShadow = true;
        baseMesh.receiveShadow = true;
        group.add(baseMesh);

        // Glowing Core Ring
        const ringGeo = new THREE.TorusGeometry(1.65, 0.05, 12, 32);
        const ringMat = new THREE.MeshBasicMaterial({ color: conf.color });
        const ringMesh = new THREE.Mesh(ringGeo, ringMat);
        ringMesh.rotation.x = Math.PI / 2;
        ringMesh.position.y = 0.72;
        group.add(ringMesh);

        // Floating Holographic Glyph
        let glyphGeo;
        if (conf.shape === 'torus') glyphGeo = new THREE.TorusGeometry(0.5, 0.2, 16, 24);
        else if (conf.shape === 'ring') glyphGeo = new THREE.RingGeometry(0.3, 0.6, 24);
        else if (conf.shape === 'octa') glyphGeo = new THREE.OctahedronGeometry(0.65, 0);
        else if (conf.shape === 'cylinder') glyphGeo = new THREE.CylinderGeometry(0.4, 0.4, 0.8, 16);
        else if (conf.shape === 'icosa') glyphGeo = new THREE.IcosahedronGeometry(0.6, 0);
        else glyphGeo = new THREE.DodecahedronGeometry(0.6, 0);

        const glyphMat = new THREE.MeshPhysicalMaterial({
            color: conf.color,
            emissive: conf.color,
            emissiveIntensity: 0.6,
            roughness: 0.1,
            metalness: 0.8,
            transmission: 0.4,
            transparent: true,
            opacity: 0.9
        });
        const glyphMesh = new THREE.Mesh(glyphGeo, glyphMat);
        glyphMesh.position.y = 1.9;
        glyphMesh.castShadow = true;
        group.add(glyphMesh);

        // Association data for raycasting
        baseMesh.userData = { categoryId: cat.id, categoryName: cat.name, group: group, glyph: glyphMesh };
        glyphMesh.userData = baseMesh.userData;

        interactiveMeshes.push(baseMesh, glyphMesh);
        pedestals.push({
            id: parseInt(cat.id, 10),
            group: group,
            glyph: glyphMesh,
            pos: new THREE.Vector3(conf.x, 0, conf.z)
        });

        scene.add(group);
    });

    // 7. Raycasting & Interaction
    const raycaster = new THREE.Raycaster();
    const mouse = new THREE.Vector2();
    let hoveredMesh = null;
    let targetCameraLook = null;

    container.addEventListener('pointermove', (e) => {
        const rect = container.getBoundingClientRect();
        mouse.x = ((e.clientX - rect.left) / rect.width) * 2 - 1;
        mouse.y = -((e.clientY - rect.top) / rect.height) * 2 + 1;

        raycaster.setFromCamera(mouse, camera);
        const intersects = raycaster.intersectObjects(interactiveMeshes);

        if (intersects.length > 0) {
            container.style.cursor = 'pointer';
            hoveredMesh = intersects[0].object;
        } else {
            container.style.cursor = 'grab';
            hoveredMesh = null;
        }
    });

    container.addEventListener('pointerdown', (e) => {
        if (e.button !== 0) return; // Left click only
        raycaster.setFromCamera(mouse, camera);
        const intersects = raycaster.intersectObjects(interactiveMeshes);

        if (intersects.length > 0) {
            const data = intersects[0].object.userData;
            if (data && data.categoryId) {
                targetCameraLook = data.group.position.clone().add(new THREE.Vector3(0, 1.2, 0));
                if (typeof window.selectDepartment === 'function') {
                    window.selectDepartment(data.categoryId, data.categoryName);
                }
            }
        }
    });

    // 8. Public Controls
    window.focusCategoryPedestal = function (catId) {
        const ped = pedestals.find(p => p.id === catId);
        if (ped) {
            targetCameraLook = ped.pos.clone().add(new THREE.Vector3(0, 1.2, 0));
        }
    };

    document.getElementById('btnResetCamera')?.addEventListener('click', () => {
        camera.position.copy(initialPos);
        controls.target.set(0, 0, 0);
        targetCameraLook = null;
    });

    document.getElementById('btnToggleGrid')?.addEventListener('click', () => {
        grid.visible = !grid.visible;
    });

    // 9. Render Loop with IntersectionObserver
    let animId = null;
    let isVisible = false;
    let clock = new THREE.Clock();

    function renderLoop() {
        if (!isVisible) return;
        animId = requestAnimationFrame(renderLoop);

        const delta = clock.getElapsedTime();

        // Animate floating holographic glyphs
        if (!prefersReducedMotion) {
            pedestals.forEach((p, i) => {
                p.glyph.rotation.y += 0.015;
                p.glyph.position.y = 1.9 + Math.sin(delta * 2.5 + i) * 0.12;
            });
        }

        // Smooth camera transition toward clicked department
        if (targetCameraLook) {
            controls.target.lerp(targetCameraLook, 0.08);
            if (controls.target.distanceTo(targetCameraLook) < 0.05) {
                targetCameraLook = null;
            }
        }

        controls.update();
        renderer.render(scene, camera);
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            isVisible = entry.isIntersecting;
            if (isVisible) {
                if (!animId) renderLoop();
            } else {
                if (animId) {
                    cancelAnimationFrame(animId);
                    animId = null;
                }
            }
        });
    }, { threshold: 0.1 });

    observer.observe(container);

    // 10. Resize
    window.addEventListener('resize', () => {
        if (!container || !renderer) return;
        const h = container.clientHeight || 400;
        camera.aspect = container.clientWidth / h;
        camera.updateProjectionMatrix();
        renderer.setSize(container.clientWidth, h);
    });
})();
