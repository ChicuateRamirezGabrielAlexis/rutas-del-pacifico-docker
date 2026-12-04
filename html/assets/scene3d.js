import * as THREE from 'https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.module.js';

/**
 * Escena 3D Isométrica Interactiva para Rutas del Pacífico
 * Inspirada en dioramas logísticos 3D + modo escáner telemetría wireframe.
 * - Reacciona al cursor con física amortiguada (spring lerp).
 * - Soporta cambio dinámico entre 3 vistas de cámara: Corredor 3D, Hub Logístico y Escáner GPS.
 * - Se adapta automáticamente al modo claro/oscuro y respeta prefers-reduced-motion.
 */
(function initPacificScene3D() {
  const container = document.getElementById('hero3dContainer');
  if (!container) return;

  const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  let renderer;
  try {
    renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'high-performance' });
  } catch (_) {
    return; // Mantiene el respaldo visual HTML si WebGL no está disponible
  }

  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
  renderer.setSize(container.clientWidth, container.clientHeight);
  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = THREE.PCFSoftShadowMap;
  renderer.domElement.className = 'w-full h-full block';
  renderer.domElement.setAttribute('aria-hidden', 'true');
  container.innerHTML = '';
  container.appendChild(renderer.domElement);

  const scene = new THREE.Scene();

  const camera = new THREE.PerspectiveCamera(38, container.clientWidth / Math.max(container.clientHeight, 1), 0.1, 200);
  camera.position.set(16, 14, 18);

  // Luces arquitectónicas suaves
  const hemiLight = new THREE.HemisphereLight(0xffffff, 0xcbd5e1, 1.15);
  scene.add(hemiLight);

  const dirLight = new THREE.DirectionalLight(0xffffff, 1.25);
  dirLight.position.set(14, 24, 12);
  dirLight.castShadow = true;
  dirLight.shadow.mapSize.width = 1024;
  dirLight.shadow.mapSize.height = 1024;
  dirLight.shadow.camera.near = 2;
  dirLight.shadow.camera.far = 65;
  dirLight.shadow.camera.left = -22;
  dirLight.shadow.camera.right = 22;
  dirLight.shadow.camera.top = 22;
  dirLight.shadow.camera.bottom = -22;
  scene.add(dirLight);

  const cyanLight = new THREE.PointLight(0x0ea5e9, 0, 36);
  cyanLight.position.set(0, 8, 0);
  scene.add(cyanLight);

  // Materiales temáticos (cambiables entre claro, oscuro y telemetría)
  const groundMat = new THREE.MeshStandardMaterial({ color: 0xe6e9ef, roughness: 0.92, metalness: 0.04 });
  const oceanMat = new THREE.MeshStandardMaterial({ color: 0xbae6fd, roughness: 0.35, metalness: 0.15 });
  const roadMat = new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.85 });
  const buildingMat = new THREE.MeshStandardMaterial({ color: 0xf8fafc, roughness: 0.55, metalness: 0.1 });
  const roofMat = new THREE.MeshStandardMaterial({ color: 0x334155, roughness: 0.6 });
  const accentMat = new THREE.MeshStandardMaterial({ color: 0xe11d48, roughness: 0.35, metalness: 0.2 });
  const truckWhiteMat = new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 0.3, metalness: 0.1 });
  const glassMat = new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.15, metalness: 0.65 });
  const treeMat = new THREE.MeshStandardMaterial({ color: 0x15803d, roughness: 0.8 });
  const cargoMat = new THREE.MeshStandardMaterial({ color: 0xd97706, roughness: 0.7 });
  const wireCyanMat = new THREE.MeshBasicMaterial({ color: 0x38bdf8, wireframe: true });

  const worldGroup = new THREE.Group();
  scene.add(worldGroup);

  // Terreno base + franja costera del Pacífico
  const ground = new THREE.Mesh(new THREE.BoxGeometry(46, 1.2, 36), groundMat);
  ground.position.set(2, -0.6, 0);
  ground.receiveShadow = true;
  worldGroup.add(ground);

  const ocean = new THREE.Mesh(new THREE.BoxGeometry(16, 1.0, 36), oceanMat);
  ocean.position.set(-18, -0.68, 0);
  ocean.receiveShadow = true;
  worldGroup.add(ocean);

  // Grid arquitectónico sutil sobre el terreno
  const gridHelper = new THREE.GridHelper(44, 22, 0x94a3b8, 0xcbd5e1);
  gridHelper.position.set(2, 0.02, 0);
  gridHelper.material.opacity = 0.25;
  gridHelper.material.transparent = true;
  worldGroup.add(gridHelper);

  // Carretera 3D serpentina del Corredor del Pacífico (Los Mochis -> Culiacán -> Mazatlán -> Tepic -> Guadalajara)
  const routePoints = [
    new THREE.Vector3(-8, 0.12, -13),
    new THREE.Vector3(4, 0.12, -9),
    new THREE.Vector3(-4, 0.12, -3),
    new THREE.Vector3(6, 0.12, 2.5),
    new THREE.Vector3(-2, 0.12, 8),
    new THREE.Vector3(9, 0.12, 13),
  ];
  const curve = new THREE.CatmullRomCurve3(routePoints);

  const roadTube = new THREE.Mesh(new THREE.TubeGeometry(curve, 120, 0.85, 6, false), roadMat);
  roadTube.scale.set(1, 0.12, 1);
  roadTube.position.y = 0.05;
  roadTube.receiveShadow = true;
  worldGroup.add(roadTube);

  // Línea brillante de telemetría sobre la ruta
  const linePts = curve.getPoints(120).map((p) => new THREE.Vector3(p.x, 0.16, p.z));
  const lineGeo = new THREE.BufferGeometry().setFromPoints(linePts);
  const routeLineMat = new THREE.LineBasicMaterial({ color: 0x38bdf8, transparent: true, opacity: 0.75 });
  const routeLine = new THREE.Line(lineGeo, routeLineMat);
  worldGroup.add(routeLine);

  // 5 Nodos / Terminales a lo largo del corredor
  const beaconRings = [];
  const terminalCoords = [
    new THREE.Vector3(-8, 0.1, -13),   // Los Mochis
    new THREE.Vector3(3.5, 0.1, -8.8), // Culiacán
    new THREE.Vector3(-3.2, 0.1, -2.5),// Mazatlán (Hub principal)
    new THREE.Vector3(5.6, 0.1, 2.5),  // Tepic
    new THREE.Vector3(9, 0.1, 13),     // Guadalajara
  ];

  terminalCoords.forEach((pos, idx) => {
    const pad = new THREE.Mesh(new THREE.CylinderGeometry(1.3, 1.45, 0.18, 24), buildingMat);
    pad.position.set(pos.x, 0.09, pos.z);
    pad.receiveShadow = true;
    worldGroup.add(pad);

    const ring = new THREE.Mesh(
      new THREE.RingGeometry(1.5, 1.75, 28),
      new THREE.MeshBasicMaterial({ color: idx === 2 ? 0xe11d48 : 0x0ea5e9, side: THREE.DoubleSide, transparent: true, opacity: 0.85 })
    );
    ring.rotation.x = -Math.PI / 2;
    ring.position.set(pos.x, 0.14, pos.z);
    worldGroup.add(ring);
    beaconRings.push({ mesh: ring, phase: idx * 1.1 });
  });

  // Hub Logístico y Terminal 3D (inspirado en Emons: almacén abierto con racks, grúa pórtico y bahías)
  const hubGroup = new THREE.Group();
  hubGroup.position.set(6.5, 0, -2.2);
  worldGroup.add(hubGroup);

  const hubFloor = new THREE.Mesh(new THREE.BoxGeometry(8.5, 0.2, 7.2), new THREE.MeshStandardMaterial({ color: 0xcbd5e1, roughness: 0.85 }));
  hubFloor.position.y = 0.1;
  hubFloor.receiveShadow = true;
  hubGroup.add(hubFloor);

  // Nave principal del hub
  const backWall = new THREE.Mesh(new THREE.BoxGeometry(7.2, 2.8, 0.3), buildingMat);
  backWall.position.set(0, 1.5, -2.8);
  backWall.castShadow = true;
  hubGroup.add(backWall);

  const sideWall = new THREE.Mesh(new THREE.BoxGeometry(0.3, 2.8, 5.4), buildingMat);
  sideWall.position.set(3.45, 1.5, -0.2);
  sideWall.castShadow = true;
  hubGroup.add(sideWall);

  const hubRoof = new THREE.Mesh(new THREE.BoxGeometry(7.4, 0.22, 3.2), roofMat);
  hubRoof.position.set(0, 2.95, -1.4);
  hubRoof.castShadow = true;
  hubGroup.add(hubRoof);

  // Pallets / Cajas de carga dentro del hub
  for (let r = 0; r < 3; r++) {
    for (let c = 0; c < 4; c++) {
      const box = new THREE.Mesh(new THREE.BoxGeometry(0.68, 0.58 + ((r + c) % 2) * 0.35, 0.68), cargoMat);
      box.position.set(-2.2 + c * 1.15, 0.55, -1.7 + r * 1.15);
      box.castShadow = true;
      hubGroup.add(box);
    }
  }

  // Grúa pórtico roja/carmesí sobre las bahías (guiño arquitectónico a referencia_2)
  const gantry = new THREE.Group();
  const legGeo = new THREE.BoxGeometry(0.28, 3.8, 0.28);
  [[-3.6, -2.5], [3.6, -2.5], [-3.6, 2.5], [3.6, 2.5]].forEach(([x, z]) => {
    const leg = new THREE.Mesh(legGeo, accentMat);
    leg.position.set(x, 1.9, z);
    leg.castShadow = true;
    gantry.add(leg);
  });
  const topBeam = new THREE.Mesh(new THREE.BoxGeometry(7.8, 0.35, 0.45), accentMat);
  topBeam.position.set(0, 3.75, 0);
  topBeam.castShadow = true;
  gantry.add(topBeam);
  const rail1 = new THREE.Mesh(new THREE.BoxGeometry(0.3, 0.3, 5.4), accentMat);
  rail1.position.set(-3.6, 3.75, 0);
  gantry.add(rail1);
  const rail2 = rail1.clone();
  rail2.position.x = 3.6;
  gantry.add(rail2);
  hubGroup.add(gantry);

  // Vegetación geométrica low-poly costera
  const treePositions = [
    [-10, -7], [-11, 2], [-9, 9], [1, -13], [11, -10], [13, 3], [2, 11], [-6, 13], [12, -5], [-1, -8]
  ];
  treePositions.forEach(([x, z]) => {
    const cone = new THREE.Mesh(new THREE.ConeGeometry(0.55, 1.5, 7), treeMat);
    cone.position.set(x, 0.9, z);
    cone.castShadow = true;
    worldGroup.add(cone);
  });

  // Constructor de vehículos 3D (Autobús Ejecutivo y Tráiler Logístico)
  const swappableMeshes = [];
  function createVehicle(type) {
    const g = new THREE.Group();
    const bodyLen = type === 'bus' ? 2.5 : 2.9;
    const bodyH = type === 'bus' ? 0.92 : 1.05;

    const mainBody = new THREE.Mesh(
      new THREE.BoxGeometry(0.95, bodyH, bodyLen),
      type === 'bus' ? truckWhiteMat : truckWhiteMat
    );
    mainBody.position.y = 0.68;
    mainBody.castShadow = true;
    g.add(mainBody);
    swappableMeshes.push({ mesh: mainBody, normalMat: truckWhiteMat });

    const stripe = new THREE.Mesh(new THREE.BoxGeometry(0.98, 0.24, bodyLen * 0.92), accentMat);
    stripe.position.y = 0.48;
    g.add(stripe);
    swappableMeshes.push({ mesh: stripe, normalMat: accentMat });

    const windshield = new THREE.Mesh(new THREE.BoxGeometry(0.88, 0.36, 0.45), glassMat);
    windshield.position.set(0, 0.82, bodyLen * 0.42);
    g.add(windshield);

    const wheelGeo = new THREE.CylinderGeometry(0.22, 0.22, 0.16, 12);
    const wheelMat = new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.9 });
    [[-0.48, 0.8], [0.48, 0.8], [-0.48, -0.8], [0.48, -0.8]].forEach(([wx, wz]) => {
      const w = new THREE.Mesh(wheelGeo, wheelMat);
      w.rotation.z = Math.PI / 2;
      w.position.set(wx, 0.24, wz);
      g.add(w);
    });

    // Pulso GPS encima del vehículo
    const gpsDot = new THREE.Mesh(
      new THREE.SphereGeometry(0.14, 12, 12),
      new THREE.MeshBasicMaterial({ color: 0x38bdf8 })
    );
    gpsDot.position.y = 1.45;
    g.add(gpsDot);

    worldGroup.add(g);
    return g;
  }

  const fleet = [
    { mesh: createVehicle('bus'), t: 0.05, speed: 0.042 },
    { mesh: createVehicle('truck'), t: 0.38, speed: 0.034 },
    { mesh: createVehicle('bus'), t: 0.72, speed: 0.046 },
  ];

  // Escáner láser animado para el modo Telemetría 3D
  const scanRing = new THREE.Mesh(
    new THREE.RingGeometry(0.4, 12, 48),
    new THREE.MeshBasicMaterial({ color: 0x38bdf8, side: THREE.DoubleSide, transparent: true, opacity: 0 })
  );
  scanRing.rotation.x = -Math.PI / 2;
  scanRing.position.set(0, 0.25, 0);
  worldGroup.add(scanRing);

  // Estados de cámara (Corredor / Hub / Telemetría)
  const presets = {
    corredor:   { pos: new THREE.Vector3(16.5, 13.5, 18.5), look: new THREE.Vector3(1.5, 0.5, 0.5) },
    hub:        { pos: new THREE.Vector3(14.5, 7.2, 6.2),   look: new THREE.Vector3(6.2, 1.4, -2.0) },
    telemetria: { pos: new THREE.Vector3(11.5, 10.5, 13.5), look: new THREE.Vector3(1.0, 0.8, 0.0) },
  };
  let activeMode = 'corredor';
  const currentLook = presets.corredor.look.clone();

  // Cursor parallax suavizado (spring lerp)
  let pointerX = 0;
  let pointerY = 0;
  let smoothX = 0;
  let smoothY = 0;

  const heroSection = document.getElementById('inicio');
  if (heroSection && !prefersReduced) {
    heroSection.addEventListener('pointermove', (ev) => {
      const rect = heroSection.getBoundingClientRect();
      pointerX = ((ev.clientX - rect.left) / rect.width - 0.5) * 2;
      pointerY = ((ev.clientY - rect.top) / rect.height - 0.5) * 2;
    });
    heroSection.addEventListener('pointerleave', () => {
      pointerX = 0;
      pointerY = 0;
    });
  }

  function applyThemeColors() {
    const isDark = document.documentElement.classList.contains('dark') || activeMode === 'telemetria';
    groundMat.color.setHex(isDark ? 0x0b1220 : 0xe8ecf2);
    oceanMat.color.setHex(isDark ? 0x0c4a6e : 0xbae6fd);
    buildingMat.color.setHex(isDark ? 0x1e293b : 0xf8fafc);
    hemiLight.intensity = isDark ? 0.85 : 1.2;
    cyanLight.intensity = activeMode === 'telemetria' ? 3.2 : 0;

    swappableMeshes.forEach(({ mesh, normalMat }) => {
      mesh.material = activeMode === 'telemetria' ? wireCyanMat : normalMat;
    });
    scanRing.material.opacity = activeMode === 'telemetria' ? 0.16 : 0;
  }

  // Botones del dock 3D
  const modeBtns = document.querySelectorAll('.scene3d-mode-btn');
  modeBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const mode = btn.dataset.mode;
      if (!presets[mode]) return;
      activeMode = mode;
      modeBtns.forEach((b) => {
        const isSel = b.dataset.mode === mode;
        b.setAttribute('aria-pressed', String(isSel));
        b.classList.toggle('bg-rose-600', isSel);
        b.classList.toggle('text-white', isSel);
        b.classList.toggle('bg-white/90', !isSel);
        b.classList.toggle('dark:bg-slate-900/90', !isSel);
        b.classList.toggle('text-slate-800', !isSel);
        b.classList.toggle('dark:text-slate-200', !isSel);
      });
      applyThemeColors();
    });
  });

  // Escuchar cambios del tema claro/oscuro
  const observer = new MutationObserver(applyThemeColors);
  observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
  applyThemeColors();

  // Resize responsivo
  const onResize = () => {
    const w = container.clientWidth;
    const h = Math.max(container.clientHeight, 1);
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    renderer.setSize(w, h);
  };
  window.addEventListener('resize', onResize);

  const clock = new THREE.Clock();
  function animate() {
    requestAnimationFrame(animate);
    const dt = Math.min(clock.getDelta(), 0.05);
    const elapsed = clock.getElapsedTime();

    // Actualizar vehículos a lo largo de la curva 3D
    if (!prefersReduced) {
      fleet.forEach((v) => {
        v.t = (v.t + v.speed * dt) % 1;
        const pos = curve.getPointAt(v.t);
        const nextPos = curve.getPointAt((v.t + 0.01) % 1);
        v.mesh.position.set(pos.x, 0.08, pos.z);
        v.mesh.lookAt(nextPos.x, 0.08, nextPos.z);
      });
    } else {
      fleet.forEach((v) => {
        const pos = curve.getPointAt(v.t);
        const nextPos = curve.getPointAt((v.t + 0.01) % 1);
        v.mesh.position.set(pos.x, 0.08, pos.z);
        v.mesh.lookAt(nextPos.x, 0.08, nextPos.z);
      });
    }

    // Pulso de balizas GPS
    beaconRings.forEach((b) => {
      const s = 1 + 0.18 * Math.sin(elapsed * 2.5 + b.phase);
      b.mesh.scale.set(s, s, 1);
    });

    // Anillo escáner en modo telemetría
    if (activeMode === 'telemetria') {
      const scanScale = 0.25 + ((elapsed * 0.45) % 1) * 1.4;
      scanRing.scale.set(scanScale, scanScale, 1);
    }

    // Spring lerp de cámara + parallax del cursor
    smoothX += (pointerX - smoothX) * 0.06;
    smoothY += (pointerY - smoothY) * 0.06;

    const target = presets[activeMode];
    const desiredPos = new THREE.Vector3(
      target.pos.x + smoothX * 2.8,
      target.pos.y - smoothY * 1.6,
      target.pos.z + smoothX * 1.2
    );
    camera.position.lerp(desiredPos, 0.055);
    currentLook.lerp(target.look, 0.06);
    camera.lookAt(currentLook);

    renderer.render(scene, camera);
  }

  animate();
})();
