const sceneElements = document.querySelectorAll('[data-wellness-scene]');
const motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');

for (const element of sceneElements) {
  const start = async () => {
    try {
      const THREE = await import('https://cdn.jsdelivr.net/npm/three@0.169.0/build/three.module.js');
      if (!element.isConnected || !window.WebGLRenderingContext) {
        element.classList.add('scene-fallback-active');
        return;
      }

      const renderer = new THREE.WebGLRenderer({
        alpha: true,
        antialias: false,
        powerPreference: 'low-power',
      });
      renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.5));
      renderer.setSize(element.clientWidth, element.clientHeight);
      renderer.outputColorSpace = THREE.SRGBColorSpace;
      renderer.setClearColor(0x000000, 0);
      renderer.domElement.className = 'scene-canvas';
      renderer.domElement.setAttribute('aria-hidden', 'true');
      element.prepend(renderer.domElement);
      element.classList.add('scene-rendered');

      const scene = new THREE.Scene();
      const camera = new THREE.PerspectiveCamera(36, element.clientWidth / element.clientHeight, 0.1, 100);
      camera.position.set(0, 0, 8);

      const ambient = new THREE.HemisphereLight(0xffffff, 0xd5ccff, 2.1);
      scene.add(ambient);
      const keyLight = new THREE.DirectionalLight(0xffffff, 2.8);
      keyLight.position.set(-3, 5, 6);
      scene.add(keyLight);
      const fillLight = new THREE.PointLight(0x9edfd1, 18, 14);
      fillLight.position.set(3, -2, 4);
      scene.add(fillLight);

      const universe = new THREE.Group();
      scene.add(universe);
      const planetMaterial = new THREE.MeshPhysicalMaterial({
        color: 0xbeb4fa,
        roughness: 0.34,
        metalness: 0.02,
        clearcoat: 0.65,
        clearcoatRoughness: 0.3,
      });
      const planet = new THREE.Mesh(new THREE.SphereGeometry(1.35, 40, 32), planetMaterial);
      universe.add(planet);

      const landMaterial = new THREE.MeshStandardMaterial({ color: 0x94d8c8, roughness: 0.62 });
      for (const [x, y, z, sx, sy, sz] of [
        [-0.5, 0.65, 0.93, 0.42, 0.15, 0.22],
        [0.55, -0.1, 1.18, 0.36, 0.2, 0.12],
        [-0.15, -0.72, 0.97, 0.32, 0.13, 0.18],
      ]) {
        const land = new THREE.Mesh(new THREE.SphereGeometry(1, 20, 16), landMaterial);
        land.position.set(x, y, z);
        land.scale.set(sx, sy, sz);
        universe.add(land);
      }

      const ringMaterial = new THREE.MeshStandardMaterial({
        color: 0xf3c2a8,
        roughness: 0.38,
        metalness: 0.12,
        transparent: true,
        opacity: 0.85,
      });
      const ring = new THREE.Mesh(new THREE.TorusGeometry(2.05, 0.035, 8, 120), ringMaterial);
      ring.rotation.x = Math.PI * 0.35;
      ring.rotation.y = Math.PI * 0.11;
      universe.add(ring);

      const satellites = new THREE.Group();
      universe.add(satellites);
      for (const [x, y, z, scale, color] of [
        [2.05, 0.15, 0.12, 0.22, 0xffd0b9],
        [-1.85, -0.72, 0.4, 0.13, 0xffffff],
        [0.8, 1.85, -0.2, 0.1, 0x9ddbd0],
        [-1.15, 1.35, 0.15, 0.08, 0xf6d88c],
      ]) {
        const satellite = new THREE.Mesh(
          new THREE.SphereGeometry(scale, 18, 14),
          new THREE.MeshPhysicalMaterial({ color, roughness: 0.25, clearcoat: 0.8 })
        );
        satellite.position.set(x, y, z);
        satellites.add(satellite);
      }

      const particleGeometry = new THREE.BufferGeometry();
      const particlePositions = new Float32Array(84 * 3);
      for (let index = 0; index < particlePositions.length; index += 3) {
        particlePositions[index] = (Math.random() - 0.5) * 7;
        particlePositions[index + 1] = (Math.random() - 0.5) * 6;
        particlePositions[index + 2] = -1.5 - Math.random() * 3;
      }
      particleGeometry.setAttribute('position', new THREE.BufferAttribute(particlePositions, 3));
      const particles = new THREE.Points(
        particleGeometry,
        new THREE.PointsMaterial({ color: 0xb1a6ed, size: 0.025, transparent: true, opacity: 0.7 })
      );
      scene.add(particles);

      let pointerX = 0;
      let pointerY = 0;
      let animationFrame = 0;
      let visible = true;
      const reduceMotion = motionPreference.matches;
      const onPointerMove = (event) => {
        const bounds = element.getBoundingClientRect();
        pointerX = ((event.clientX - bounds.left) / bounds.width - 0.5) * 0.22;
        pointerY = ((event.clientY - bounds.top) / bounds.height - 0.5) * 0.18;
      };
      const render = (time = 0) => {
        if (!visible) return;
        if (!reduceMotion) {
          universe.rotation.y += (pointerX + Math.sin(time * 0.00022) * 0.04 - universe.rotation.y) * 0.018;
          universe.rotation.x += (pointerY + Math.sin(time * 0.00017) * 0.025 - universe.rotation.x) * 0.018;
          satellites.rotation.z = time * 0.00009;
          particles.rotation.y = time * 0.000025;
        }
        renderer.render(scene, camera);
        if (!reduceMotion) animationFrame = requestAnimationFrame(render);
      };
      const resizeObserver = new ResizeObserver(() => {
        const width = element.clientWidth;
        const height = element.clientHeight;
        if (!width || !height) return;
        camera.aspect = width / height;
        camera.updateProjectionMatrix();
        renderer.setSize(width, height);
        if (reduceMotion && visible) renderer.render(scene, camera);
      });
      resizeObserver.observe(element);
      const visibilityObserver = new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        if (visible && !animationFrame && !reduceMotion) animationFrame = requestAnimationFrame(render);
        if (!visible && animationFrame) {
          cancelAnimationFrame(animationFrame);
          animationFrame = 0;
        }
        if (visible && reduceMotion) render();
      }, { threshold: 0.05 });
      visibilityObserver.observe(element);
      element.addEventListener('pointermove', onPointerMove, { passive: true });
      render();
    } catch {
      element.classList.add('scene-fallback-active');
    }
  };

  if (motionPreference.matches) {
    start();
  } else {
    start();
  }
}
