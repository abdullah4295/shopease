/**
 * ShopEase - Homepage 3D Hero Scene (Three.js)
 * Features:
 *  - Translucent faceted violet crystal with glowing core
 *  - IntersectionObserver-gated render loop (0% GPU/CPU off-screen)
 *  - Prefers-reduced-motion detection
 *  - Graceful WebGL fallback
 */

(function () {
    const container = document.getElementById('hero3dContainer');
    if (!container || typeof THREE === 'undefined') return;

    // 1. Verify WebGL Availability
    function isWebGLAvailable() {
        try {
            const canvas = document.createElement('canvas');
            return !!(window.WebGLRenderingContext && (canvas.getContext('webgl') || canvas.getContext('experimental-webgl')));
        } catch (e) {
            return false;
        }
    }

    if (!isWebGLAvailable()) {
        const fallback = document.getElementById('hero3dFallback');
        if (fallback) fallback.style.display = 'flex';
        return;
    }

    // 2. Motion Sensitivity Check
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // 3. Three.js Scene Setup
    const width = container.clientWidth || 320;
    const height = container.clientHeight || 360;

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(45, width / height, 0.1, 100);
    camera.position.z = 4.2;

    const renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true });
    renderer.setSize(width, height);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    container.appendChild(renderer.domElement);

    // 4. Lights
    const ambientLight = new THREE.AmbientLight(0xffffff, 0.85);
    scene.add(ambientLight);

    const dirLight1 = new THREE.DirectionalLight(0xa78bfa, 1.8);
    dirLight1.position.set(5, 5, 5);
    scene.add(dirLight1);

    const dirLight2 = new THREE.DirectionalLight(0xec4899, 1.2);
    dirLight2.position.set(-5, -5, -2);
    scene.add(dirLight2);

    // 5. Hero Geometry Group (Layered Faceted Gem)
    const heroGroup = new THREE.Group();

    // Outer Faceted Crystal
    const outerGeo = new THREE.IcosahedronGeometry(1.3, 0);
    const outerMat = new THREE.MeshPhysicalMaterial({
        color: 0x8b5cf6,
        roughness: 0.15,
        metalness: 0.1,
        transmission: 0.65,
        ior: 1.45,
        transparent: true,
        opacity: 0.88,
        flatShading: true
    });
    const outerMesh = new THREE.Mesh(outerGeo, outerMat);
    heroGroup.add(outerMesh);

    // Outer Wireframe Halo
    const wireGeo = new THREE.IcosahedronGeometry(1.35, 0);
    const wireMat = new THREE.MeshBasicMaterial({
        color: 0xd8b4fe,
        wireframe: true,
        transparent: true,
        opacity: 0.35
    });
    const wireMesh = new THREE.Mesh(wireGeo, wireMat);
    heroGroup.add(wireMesh);

    // Inner Glowing Core
    const innerGeo = new THREE.OctahedronGeometry(0.65, 0);
    const innerMat = new THREE.MeshStandardMaterial({
        color: 0x9333ea,
        emissive: 0x6d28d9,
        emissiveIntensity: 0.8,
        roughness: 0.2,
        metalness: 0.8,
        flatShading: true
    });
    const innerMesh = new THREE.Mesh(innerGeo, innerMat);
    heroGroup.add(innerMesh);

    scene.add(heroGroup);

    // 6. Interactive Cursor Parallax
    let targetX = 0;
    let targetY = 0;
    if (!prefersReducedMotion) {
        window.addEventListener('mousemove', (e) => {
            const rect = container.getBoundingClientRect();
            targetX = ((e.clientX - (rect.left + rect.width / 2)) / (window.innerWidth / 2)) * 0.5;
            targetY = ((e.clientY - (rect.top + rect.height / 2)) / (window.innerHeight / 2)) * 0.5;
        });
    }

    // 7. Render Loop with IntersectionObserver Gating
    let animationFrameId = null;
    let isVisible = false;

    function animate() {
        if (!isVisible) return;

        animationFrameId = requestAnimationFrame(animate);

        if (!prefersReducedMotion) {
            heroGroup.rotation.y += 0.008;
            heroGroup.rotation.x += 0.004;
            innerMesh.rotation.y -= 0.015;
            innerMesh.rotation.z += 0.008;

            // Smooth parallax interpolation
            heroGroup.rotation.y += (targetX - heroGroup.rotation.y) * 0.05;
            heroGroup.rotation.x += (targetY - heroGroup.rotation.x) * 0.05;
        }

        renderer.render(scene, camera);
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            isVisible = entry.isIntersecting;
            if (isVisible) {
                if (!animationFrameId) animate();
            } else {
                if (animationFrameId) {
                    cancelAnimationFrame(animationFrameId);
                    animationFrameId = null;
                }
            }
        });
    }, { threshold: 0.1 });

    observer.observe(container);

    // 8. Responsive Resize Handling
    window.addEventListener('resize', () => {
        if (!container) return;
        const w = container.clientWidth;
        const h = container.clientHeight;
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
        renderer.setSize(w, h);
    });
})();
