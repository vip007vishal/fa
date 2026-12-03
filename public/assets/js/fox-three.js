/* ==========================================================================
   FOX APPARELS — THREE.JS SUBTLE ARCHITECTURAL GOLD EMBLEM SCULPTURE
   Lazy-initialized, lightweight geometry, reduced-motion aware.
   ========================================================================== */
(function () {
    'use strict';

    var container = document.getElementById('fox-hero-canvas');
    if (!container || typeof THREE === 'undefined') return;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    try {
        var width = container.clientWidth || window.innerWidth;
        var height = container.clientHeight || 640;

        var scene = new THREE.Scene();
        var camera = new THREE.PerspectiveCamera(42, width / height, 0.1, 100);
        camera.position.set(0, 0, 6.2);

        var renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true, powerPreference: 'low-power' });
        renderer.setSize(width, height);
        renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.5));
        container.appendChild(renderer.domElement);

        // Minimalist geometric faceted octahedron representing the FOX prism
        var geo = new THREE.OctahedronGeometry(1.65, 1);
        var mat = new THREE.MeshBasicMaterial({
            color: 0xB69A61,
            wireframe: true,
            transparent: true,
            opacity: 0.22
        });
        var mesh = new THREE.Mesh(geo, mat);
        mesh.position.set(1.9, 0.1, 0);
        scene.add(mesh);

        var rafId = null;
        function animate() {
            rafId = requestAnimationFrame(animate);
            mesh.rotation.y += 0.0022;
            mesh.rotation.x += 0.0008;
            renderer.render(scene, camera);
        }
        animate();

        function onResize() {
            if (!container) return;
            var w = container.clientWidth || window.innerWidth;
            var h = container.clientHeight || 640;
            camera.aspect = w / h;
            camera.updateProjectionMatrix();
            renderer.setSize(w, h);
        }
        window.addEventListener('resize', onResize);

        window.addEventListener('beforeunload', function () {
            if (rafId) cancelAnimationFrame(rafId);
            geo.dispose();
            mat.dispose();
            renderer.dispose();
        });
    } catch (e) {
        // Silent graceful fallback if WebGL is unavailable
    }
})();
