/**
 * Studio-grade Three.js SceneDirector for the 5-act scrollytelling experience.
 * Receives the Three.js namespace from ScrollytellingEngine (lazy-loaded with offline fallback).
 * Zero per-frame allocations to maintain steady 60 FPS on desktop and graceful mobile scaling.
 */
export class SceneDirector {
  constructor(THREE, canvas) {
    this.THREE = THREE;
    this.canvas = canvas;
    this.isDark = true;
    this.isMobile = window.innerWidth < 768;

    this.renderer = new THREE.WebGLRenderer({
      canvas,
      antialias: !this.isMobile,
      alpha: false,
      powerPreference: 'high-performance',
    });
    this.renderer.toneMapping = THREE.ACESFilmicToneMapping;
    this.renderer.toneMappingExposure = 1.12;
    this.renderer.shadowMap.enabled = !this.isMobile;
    this.renderer.shadowMap.type = THREE.PCFSoftShadowMap;

    this.scene = new THREE.Scene();
    this.scene.background = new THREE.Color(0x060b14);
    this.scene.fog = new THREE.FogExp2(0x060b14, 0.022);

    const w = canvas.clientWidth || window.innerWidth;
    const h = Math.max(1, canvas.clientHeight || window.innerHeight);
    this.camera = new THREE.PerspectiveCamera(this.isMobile ? 46 : 36, w / h, 0.1, 180);

    // Pre-allocated vectors (0 GC churn inside render loop)
    this._camPos = new THREE.Vector3();
    this._camLook = new THREE.Vector3();
    this._vA = new THREE.Vector3();
    this._vB = new THREE.Vector3();

    // Camera keyframes for the 5 acts (composed on right half on desktop for unobstructed left HUD)
    this.keyframes = [
      // Act 01 (0%-20%): Low panoramic highway tracking shot
      { pos: new THREE.Vector3(7.8, 2.35, 9.6), look: new THREE.Vector3(-1.4, 1.45, 0.0), fov: 38 },
      // Act 02 (20%-40%): Rear 3/4 orbit into X-Ray / Hologram cyan wireframe
      { pos: new THREE.Vector3(-8.4, 3.1, 6.2), look: new THREE.Vector3(-1.0, 1.45, 0.0), fov: 36 },
      // Act 03 (40%-60%): Unobstructed interior zoom onto illuminated QR tracking pallet (RP-2026-8419)
      { pos: new THREE.Vector3(-3.85, 1.65, -0.45), look: new THREE.Vector3(-1.15, 1.6, 0.25), fov: 34 },
      // Act 04 (60%-80%): Aerial isometric intermodal hub & Pacific corridor routes
      { pos: new THREE.Vector3(16.5, 15.2, 16.5), look: new THREE.Vector3(1.5, 0.6, -7.8), fov: 38 },
      // Act 05 (80%-100%): Heroic 3/4 corporate close-up of the flagship fleet unit
      { pos: new THREE.Vector3(7.4, 2.25, 6.4), look: new THREE.Vector3(0.2, 1.35, 0.0), fov: 35 },
    ];

    this._buildLights();
    this._buildHighway();
    this._buildFlagshipUnit();
    this._buildIntermodalHub();
    this.resize(w, h);
  }

  _buildLights() {
    const THREE = this.THREE;
    this.hemiLight = new THREE.HemisphereLight(0xdbeafe, 0x0f172a, 0.95);
    this.scene.add(this.hemiLight);

    this.keyLight = new THREE.DirectionalLight(0xffffff, 1.75);
    this.keyLight.position.set(12, 18, 10);
    if (!this.isMobile) {
      this.keyLight.castShadow = true;
      this.keyLight.shadow.mapSize.set(1024, 1024);
      this.keyLight.shadow.camera.near = 2;
      this.keyLight.shadow.camera.far = 65;
      this.keyLight.shadow.camera.left = -22;
      this.keyLight.shadow.camera.right = 22;
      this.keyLight.shadow.camera.top = 22;
      this.keyLight.shadow.camera.bottom = -22;
    }
    this.scene.add(this.keyLight);

    this.rimLight = new THREE.DirectionalLight(0x38bdf8, 1.35);
    this.rimLight.position.set(-14, 8, -10);
    this.scene.add(this.rimLight);

    this.frontFillLight = new THREE.PointLight(0xbae6fd, 2.4, 32);
    this.frontFillLight.position.set(10, 5.5, 9);
    this.scene.add(this.frontFillLight);

    this.interiorLight = new THREE.PointLight(0x38bdf8, 0, 12);
    this.interiorLight.position.set(-1.4, 2.0, 0.0);
    this.scene.add(this.interiorLight);
  }

  _buildHighway() {
    const THREE = this.THREE;
    this.groundMat = new THREE.MeshStandardMaterial({ color: 0x09111f, roughness: 0.92, metalness: 0.08 });
    const ground = new THREE.Mesh(new THREE.PlaneGeometry(160, 160), this.groundMat);
    ground.rotation.x = -Math.PI / 2;
    ground.position.y = 0;
    ground.receiveShadow = true;
    this.scene.add(ground);

    // Subtle studio grid
    this.grid = new THREE.GridHelper(120, 48, 0x1e3a5f, 0x0f1f38);
    this.grid.position.y = 0.015;
    this.grid.material.transparent = true;
    this.grid.material.opacity = 0.4;
    this.scene.add(this.grid);

    // Paved Pacific highway strip under the flagship unit
    const roadMat = new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.72, metalness: 0.15 });
    const road = new THREE.Mesh(new THREE.BoxGeometry(90, 0.06, 6.2), roadMat);
    road.position.set(0, 0.03, 0);
    road.receiveShadow = true;
    this.scene.add(road);

    // Animated dashed lane stripes (moved smoothly along X to convey cruising speed)
    this.laneDashes = [];
    const dashGeo = new THREE.BoxGeometry(2.1, 0.02, 0.12);
    const dashMat = new THREE.MeshBasicMaterial({ color: 0x38bdf8, transparent: true, opacity: 0.85 });
    for (let i = -8; i <= 8; i++) {
      const dash = new THREE.Mesh(dashGeo, dashMat);
      dash.position.set(i * 4.5, 0.075, 0);
      this.scene.add(dash);
      this.laneDashes.push(dash);
    }

    // Highway side shoulder lines
    const edgeMat = new THREE.MeshBasicMaterial({ color: 0x475569 });
    [-2.7, 2.7].forEach((z) => {
      const edge = new THREE.Mesh(new THREE.BoxGeometry(90, 0.02, 0.08), edgeMat);
      edge.position.set(0, 0.072, z);
      this.scene.add(edge);
    });
  }

  _createQrTexture() {
    const THREE = this.THREE;
    const c = document.createElement('canvas');
    c.width = 512;
    c.height = 512;
    const ctx = c.getContext('2d');

    ctx.fillStyle = '#060B14';
    ctx.fillRect(0, 0, 512, 512);
    ctx.strokeStyle = '#38BDF8';
    ctx.lineWidth = 8;
    ctx.strokeRect(14, 14, 484, 484);

    // Header band
    ctx.fillStyle = '#0F172A';
    ctx.fillRect(24, 24, 464, 72);
    ctx.fillStyle = '#38BDF8';
    ctx.font = '700 22px system-ui, sans-serif';
    ctx.fillText('RUTAS DEL PACÍFICO • QR GPS', 42, 68);

    // Crisp white QR frame
    const qrX = 44;
    const qrY = 122;
    const cell = 18;
    const matrix = [
      '11111010111',
      '10001001101',
      '10101011001',
      '10001000101',
      '11111010111',
      '00000011000',
      '10110100110',
      '01001011001',
      '11111010101',
      '10001001010',
      '11111011101',
    ];
    ctx.fillStyle = '#FFFFFF';
    ctx.fillRect(qrX - 10, qrY - 10, matrix.length * cell + 20, matrix.length * cell + 20);
    ctx.fillStyle = '#060B14';
    matrix.forEach((row, r) => {
      for (let col = 0; col < row.length; col++) {
        if (row[col] === '1') {
          ctx.fillRect(qrX + col * cell, qrY + r * cell, cell - 1, cell - 1);
        }
      }
    });

    // Right-hand telemetry readout
    ctx.fillStyle = '#94A3B8';
    ctx.font = '600 18px system-ui, sans-serif';
    ctx.fillText('FOLIO VERIFICADO', 274, 146);
    ctx.fillStyle = '#FFFFFF';
    ctx.font = '700 28px system-ui, sans-serif';
    ctx.fillText('RP-2026-8419', 274, 182);

    ctx.fillStyle = '#E2E8F0';
    ctx.font = '600 20px system-ui, sans-serif';
    ctx.fillText('Peso: 1,480 kg', 274, 232);
    ctx.fillText('Temp: 18.4 °C', 274, 268);
    ctx.fillText('Ruta: MZT → GDL', 274, 304);

    // Bottom status bar
    ctx.fillStyle = '#064E3B';
    ctx.fillRect(34, 368, 444, 96);
    ctx.strokeStyle = '#34D399';
    ctx.lineWidth = 3;
    ctx.strokeRect(34, 368, 444, 96);
    ctx.fillStyle = '#34D399';
    ctx.font = '700 24px system-ui, sans-serif';
    ctx.fillText('● TRAZABILIDAD ACTIVA 24/7', 58, 412);
    ctx.fillStyle = '#D1FAE5';
    ctx.font = '500 18px system-ui, sans-serif';
    ctx.fillText('Sincronizado con MySQL • Flota Euro VI', 58, 446);

    const tex = new THREE.CanvasTexture(c);
    tex.colorSpace = THREE.SRGBColorSpace;
    tex.anisotropy = 4;
    return tex;
  }

  _buildFlagshipUnit() {
    const THREE = this.THREE;
    this.unitGroup = new THREE.Group();
    this.scene.add(this.unitGroup);

    // Solid exterior materials (fade smoothly during X-Ray Act 02/03)
    this.hullMat = new THREE.MeshStandardMaterial({
      color: 0xf1f5f9,
      roughness: 0.28,
      metalness: 0.35,
      transparent: true,
      opacity: 1,
    });
    this.cabMat = new THREE.MeshStandardMaterial({
      color: 0x334155,
      roughness: 0.36,
      metalness: 0.35,
      transparent: true,
      opacity: 1,
    });
    this.accentStripMat = new THREE.MeshStandardMaterial({
      color: 0x0ea5e9,
      emissive: 0x0284c7,
      emissiveIntensity: 0.35,
      roughness: 0.2,
      metalness: 0.4,
      transparent: true,
      opacity: 1,
    });
    const glassMat = new THREE.MeshStandardMaterial({
      color: 0x020617,
      roughness: 0.08,
      metalness: 0.9,
      transparent: true,
      opacity: 0.92,
    });

    // Holographic wireframe cyan overlay (#38BDF8)
    this.wireMat = new THREE.MeshBasicMaterial({
      color: 0x38bdf8,
      wireframe: true,
      transparent: true,
      opacity: 0,
      depthWrite: false,
    });

    // Main cargo/executive body shell
    const trailerGeo = new THREE.BoxGeometry(6.8, 2.35, 2.22);
    const trailerSolid = new THREE.Mesh(trailerGeo, this.hullMat);
    trailerSolid.position.set(-1.0, 1.75, 0);
    trailerSolid.castShadow = true;
    trailerSolid.receiveShadow = true;
    this.unitGroup.add(trailerSolid);

    const trailerWire = new THREE.Mesh(new THREE.BoxGeometry(6.84, 2.38, 2.25, 10, 4, 4), this.wireMat);
    trailerWire.position.copy(trailerSolid.position);
    this.unitGroup.add(trailerWire);

    // Side cyan brand trim
    [-1.12, 1.12].forEach((z) => {
      const strip = new THREE.Mesh(new THREE.BoxGeometry(6.6, 0.16, 0.03), this.accentStripMat);
      strip.position.set(-1.0, 1.15, z);
      this.unitGroup.add(strip);
    });

    // Rear articulated double doors (swing open slightly during Act 02/03 for interior zoom)
    this.leftDoorPivot = new THREE.Group();
    this.leftDoorPivot.position.set(-4.4, 1.75, -1.08);
    const doorMat = new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.35, metalness: 0.4, transparent: true, opacity: 1 });
    this.doorMat = doorMat;
    const leftDoor = new THREE.Mesh(new THREE.BoxGeometry(0.08, 2.25, 1.06), doorMat);
    leftDoor.position.set(0, 0, 0.53);
    this.leftDoorPivot.add(leftDoor);
    this.unitGroup.add(this.leftDoorPivot);

    this.rightDoorPivot = new THREE.Group();
    this.rightDoorPivot.position.set(-4.4, 1.75, 1.08);
    const rightDoor = new THREE.Mesh(new THREE.BoxGeometry(0.08, 2.25, 1.06), doorMat);
    rightDoor.position.set(0, 0, -0.53);
    this.rightDoorPivot.add(rightDoor);
    this.unitGroup.add(this.rightDoorPivot);

    // Aerodynamic Tractor Cab (front +X)
    const cabBase = new THREE.Mesh(new THREE.BoxGeometry(2.35, 2.15, 2.16), this.cabMat);
    cabBase.position.set(3.65, 1.55, 0);
    cabBase.castShadow = true;
    this.unitGroup.add(cabBase);

    const cabWire = new THREE.Mesh(new THREE.BoxGeometry(2.4, 2.2, 2.2, 4, 4, 4), this.wireMat);
    cabWire.position.copy(cabBase.position);
    this.unitGroup.add(cabWire);

    // Aerodynamic roof spoiler
    const spoiler = new THREE.Mesh(new THREE.BoxGeometry(1.75, 0.45, 2.02), this.cabMat);
    spoiler.position.set(3.3, 2.75, 0);
    spoiler.rotation.z = -0.18;
    this.unitGroup.add(spoiler);

    // Panoramic dark windshield
    const windshield = new THREE.Mesh(new THREE.BoxGeometry(0.14, 0.85, 1.98), glassMat);
    windshield.position.set(4.81, 1.96, 0);
    windshield.rotation.z = 0.12;
    this.unitGroup.add(windshield);

    // Front LED headlights, cyan grille slats + glowing tail lights
    const headLightMat = new THREE.MeshBasicMaterial({ color: 0xe0f2fe });
    const tailLightMat = new THREE.MeshBasicMaterial({ color: 0x38bdf8 });
    [-0.78, 0.78].forEach((z) => {
      const hl = new THREE.Mesh(new THREE.BoxGeometry(0.12, 0.22, 0.38), headLightMat);
      hl.position.set(4.85, 0.88, z);
      this.unitGroup.add(hl);

      const tl = new THREE.Mesh(new THREE.BoxGeometry(0.08, 0.16, 0.32), tailLightMat);
      tl.position.set(-4.42, 0.68, z);
      this.unitGroup.add(tl);
    });
    [1.12, 1.28, 1.44].forEach((gy) => {
      const slat = new THREE.Mesh(new THREE.BoxGeometry(0.06, 0.05, 1.35), tailLightMat);
      slat.position.set(4.84, gy, 0);
      this.unitGroup.add(slat);
    });

    // Chassis rail & 4 axles (8 detailed tires + alloy hubs)
    const chassis = new THREE.Mesh(
      new THREE.BoxGeometry(8.9, 0.28, 1.7),
      new THREE.MeshStandardMaterial({ color: 0x020617, roughness: 0.7, metalness: 0.5 })
    );
    chassis.position.set(0.3, 0.56, 0);
    this.unitGroup.add(chassis);

    this.wheels = [];
    const tireGeo = new THREE.CylinderGeometry(0.46, 0.46, 0.28, 20);
    const hubGeo = new THREE.CylinderGeometry(0.24, 0.24, 0.3, 12);
    const tireMat = new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.88 });
    const hubMat = new THREE.MeshStandardMaterial({ color: 0x94a3b8, roughness: 0.25, metalness: 0.85 });

    [-3.4, -2.25, 2.75, 4.15].forEach((wx) => {
      [-1.02, 1.02].forEach((wz) => {
        const wg = new THREE.Group();
        wg.position.set(wx, 0.46, wz);
        const tire = new THREE.Mesh(tireGeo, tireMat);
        tire.rotation.x = Math.PI / 2;
        const hub = new THREE.Mesh(hubGeo, hubMat);
        hub.rotation.x = Math.PI / 2;
        wg.add(tire, hub);
        this.unitGroup.add(wg);
        this.wheels.push(wg);
      });
    });

    // Interior Cargo Module + Illuminated QR Crate (revealed in Acts 02 & 03)
    this.interiorGroup = new THREE.Group();
    this.unitGroup.add(this.interiorGroup);

    const crateMat = new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.5, metalness: 0.25 });
    const sideCrates = [
      [-2.6, 0.98, 0.72],
      [-2.6, 0.98, -0.78],
      [0.35, 1.15, -0.62], [0.35, 1.15, 0.62],
      [1.35, 1.15, 0.0],
    ];
    sideCrates.forEach(([x, y, z]) => {
      const c = new THREE.Mesh(new THREE.BoxGeometry(0.65, 0.52, 0.52), crateMat);
      c.position.set(x, y, z);
      this.interiorGroup.add(c);
    });

    // Center hero QR tracking crate facing -X (100% unobstructed to Act 03 interior camera)
    const qrTex = this._createQrTexture();
    const qrFaceMat = new THREE.MeshBasicMaterial({ map: qrTex });
    const crateSideMat = new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.35, metalness: 0.4 });
    const qrCrate = new THREE.Mesh(new THREE.BoxGeometry(1.12, 1.12, 1.12), [
      crateSideMat, // +X
      qrFaceMat,    // -X (visible directly to Act 03 interior camera)
      crateSideMat,
      crateSideMat,
      crateSideMat,
      crateSideMat,
    ]);
    qrCrate.position.set(-1.15, 1.62, 0.15);
    this.interiorGroup.add(qrCrate);

    // Glowing cyan wireframe frame around the QR crate
    const qrHalo = new THREE.Mesh(
      new THREE.BoxGeometry(1.18, 1.18, 1.18),
      new THREE.MeshBasicMaterial({ color: 0x38bdf8, wireframe: true, transparent: true, opacity: 0.7, depthWrite: false })
    );
    qrHalo.position.copy(qrCrate.position);
    this.interiorGroup.add(qrHalo);

    // Vertical holographic scanner plane (sweeps along the vehicle during Act 02 only)
    this.scanPlane = new THREE.Mesh(
      new THREE.PlaneGeometry(2.7, 2.9),
      new THREE.MeshBasicMaterial({ color: 0x38bdf8, side: THREE.DoubleSide, transparent: true, opacity: 0, depthWrite: false })
    );
    this.scanPlane.visible = false;
    this.scanPlane.rotation.y = Math.PI / 2;
    this.scanPlane.position.set(-1.0, 1.65, 0);
    this.unitGroup.add(this.scanPlane);

    // GPS sensor beacon nodes inside the vehicle
    this.sensorNodes = [];
    const nodeGeo = new THREE.SphereGeometry(0.09, 12, 12);
    const nodeMat = new THREE.MeshBasicMaterial({ color: 0x38bdf8 });
    [[-3.1, 2.35, 0], [-1.15, 2.22, 0], [1.4, 2.35, 0], [3.6, 2.65, 0]].forEach(([x, y, z]) => {
      const m = new THREE.Mesh(nodeGeo, nodeMat);
      m.position.set(x, y, z);
      this.interiorGroup.add(m);
      this.sensorNodes.push(m);
    });
  }

  _buildIntermodalHub() {
    const THREE = this.THREE;
    this.hubGroup = new THREE.Group();
    this.hubGroup.position.set(1.5, 0.04, -10.5);
    this.scene.add(this.hubGroup);

    // Concrete terminal apron
    const apron = new THREE.Mesh(
      new THREE.BoxGeometry(16, 0.14, 10.5),
      new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.85 })
    );
    apron.receiveShadow = true;
    this.hubGroup.add(apron);

    // Architectural terminal building
    const terminal = new THREE.Mesh(
      new THREE.BoxGeometry(6.8, 2.4, 3.2),
      new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.4, metalness: 0.3 })
    );
    terminal.position.set(-4.2, 1.25, -3.1);
    terminal.castShadow = true;
    this.hubGroup.add(terminal);

    const roofTrim = new THREE.Mesh(
      new THREE.BoxGeometry(7.0, 0.14, 3.4),
      new THREE.MeshBasicMaterial({ color: 0x38bdf8 })
    );
    roofTrim.position.set(-4.2, 2.48, -3.1);
    this.hubGroup.add(roofTrim);

    // Container yard stacks
    const contBlue = new THREE.MeshStandardMaterial({ color: 0x0284c7, roughness: 0.45, metalness: 0.25 });
    const contSlate = new THREE.MeshStandardMaterial({ color: 0x334155, roughness: 0.5, metalness: 0.3 });
    const contLight = new THREE.MeshStandardMaterial({ color: 0xe2e8f0, roughness: 0.4, metalness: 0.15 });
    const mats = [contBlue, contSlate, contLight];

    for (let row = 0; row < 3; row++) {
      for (let col = 0; col < 4; col++) {
        const tiers = ((row + col) % 2) + 1;
        for (let t = 0; t < tiers; t++) {
          const box = new THREE.Mesh(new THREE.BoxGeometry(1.75, 0.72, 0.82), mats[(row + col + t) % 3]);
          box.position.set(-0.2 + col * 2.0, 0.45 + t * 0.74, -2.8 + row * 1.45);
          box.castShadow = true;
          this.hubGroup.add(box);
        }
      }
    }

    // Animated Intermodal Gantry Crane (cyan steel frame + sliding trolley)
    const steelMat = new THREE.MeshStandardMaterial({ color: 0x0ea5e9, roughness: 0.3, metalness: 0.6 });
    const legGeo = new THREE.BoxGeometry(0.26, 4.4, 0.26);
    [[-1.6, -3.8], [7.2, -3.8], [-1.6, 1.8], [7.2, 1.8]].forEach(([x, z]) => {
      const leg = new THREE.Mesh(legGeo, steelMat);
      leg.position.set(x, 2.2, z);
      leg.castShadow = true;
      this.hubGroup.add(leg);
    });
    const beam = new THREE.Mesh(new THREE.BoxGeometry(9.4, 0.34, 0.42), steelMat);
    beam.position.set(2.8, 4.35, -1.0);
    this.hubGroup.add(beam);

    this.gantryTrolley = new THREE.Mesh(
      new THREE.BoxGeometry(1.2, 0.55, 0.9),
      new THREE.MeshStandardMaterial({ color: 0xf8fafc, roughness: 0.25, metalness: 0.5 })
    );
    this.gantryTrolley.position.set(2.8, 4.05, -1.0);
    this.hubGroup.add(this.gantryTrolley);

    // Glowing Corridor Route Arcs (Los Mochis -> Culiacan -> Mazatlan -> Tepic -> Guadalajara)
    const hubNodes = [
      new THREE.Vector3(-12, 0.22, -6),
      new THREE.Vector3(-6, 0.22, -2.5),
      new THREE.Vector3(0, 0.22, 1.2),
      new THREE.Vector3(6.2, 0.22, 2.4),
      new THREE.Vector3(12.5, 0.22, 4.2),
    ];
    this.corridorCurve = new THREE.CatmullRomCurve3(hubNodes);
    const arcGeo = new THREE.BufferGeometry().setFromPoints(this.corridorCurve.getPoints(80));
    const arcLine = new THREE.Line(arcGeo, new THREE.LineBasicMaterial({ color: 0x38bdf8, transparent: true, opacity: 0.9 }));
    this.hubGroup.add(arcLine);

    this.hubPulses = [];
    hubNodes.forEach((pt, idx) => {
      const marker = new THREE.Mesh(
        new THREE.RingGeometry(0.32, 0.48, 24),
        new THREE.MeshBasicMaterial({ color: idx === 2 ? 0x38bdf8 : 0x7dd3fc, side: THREE.DoubleSide, transparent: true, opacity: 0.9 })
      );
      marker.rotation.x = -Math.PI / 2;
      marker.position.copy(pt);
      this.hubGroup.add(marker);
      this.hubPulses.push({ mesh: marker, phase: idx * 0.9 });
    });

    this.routeScout = new THREE.Mesh(
      new THREE.SphereGeometry(0.24, 14, 14),
      new THREE.MeshBasicMaterial({ color: 0xffffff })
    );
    this.hubGroup.add(this.routeScout);
  }

  resize(width, height) {
    this.isMobile = width < 768;
    const maxDpr = this.isMobile ? 1.5 : 2;
    this.renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, maxDpr));
    this.renderer.setSize(width, height, false);
    this.camera.aspect = width / Math.max(1, height);
    this.camera.updateProjectionMatrix();
  }

  setTheme(isDark) {
    this.isDark = Boolean(isDark);
    const bgHex = this.isDark ? 0x060b14 : 0xe2eaf4;
    this.scene.background.setHex(bgHex);
    this.scene.fog.color.setHex(bgHex);
    this.groundMat.color.setHex(this.isDark ? 0x09111f : 0xcbd5e1);
    this.hemiLight.intensity = this.isDark ? 0.95 : 1.4;
  }

  render(progress, elapsed, pointer, reducedMotion = false) {
    const THREE = this.THREE;
    const p = Math.max(0, Math.min(1, progress));

    // Interpolate camera across the 5 act keyframes using smoothstep
    const scaled = p * (this.keyframes.length - 1);
    const idx = Math.min(this.keyframes.length - 2, Math.floor(scaled));
    const rawT = scaled - idx;
    const t = rawT * rawT * (3 - 2 * rawT);

    const k0 = this.keyframes[idx];
    const k1 = this.keyframes[idx + 1];

    this._camPos.lerpVectors(k0.pos, k1.pos, t);
    this._camLook.lerpVectors(k0.look, k1.look, t);

    // Subtle pointer micro-parallax (desktop only, disabled on reduced motion)
    if (!reducedMotion && !this.isMobile && pointer) {
      this._camPos.x += pointer.x * 0.65;
      this._camPos.y -= pointer.y * 0.4;
    }

    const baseFov = k0.fov + (k1.fov - k0.fov) * t + (this.isMobile ? 8 : 0);
    if (Math.abs(this.camera.fov - baseFov) > 0.05) {
      this.camera.fov = baseFov;
      this.camera.updateProjectionMatrix();
    }

    this.camera.position.copy(this._camPos);
    this.camera.lookAt(this._camLook);

    // Compute X-Ray Hologram blend factor (peaks across Acts 02 and 03: 0.18 -> 0.62)
    let xrayMix = 0;
    if (p > 0.14 && p < 0.66) {
      const rampIn = Math.min(1, (p - 0.14) / 0.12);
      const rampOut = Math.min(1, (0.66 - p) / 0.12);
      xrayMix = Math.min(rampIn, rampOut);
    }

    const solidOpacity = 1 - xrayMix * 0.86;
    this.hullMat.opacity = solidOpacity;
    this.cabMat.opacity = 1 - xrayMix * 0.68;
    this.accentStripMat.opacity = solidOpacity;
    this.doorMat.opacity = 1 - xrayMix * 0.92;
    this.wireMat.opacity = xrayMix * 0.78;
    this.interiorLight.intensity = xrayMix * 3.8;

    // Swing rear cargo doors open during Acts 02 & 03 so the Act 03 camera sees cleanly inside to the QR label
    const doorAngle = xrayMix * 1.65;
    this.leftDoorPivot.rotation.y = doorAngle;
    this.rightDoorPivot.rotation.y = -doorAngle;

    // Animated scanner plane during Act 02 only
    const scanActive = p > 0.16 && p < 0.46;
    this.scanPlane.visible = scanActive;
    this.scanPlane.material.opacity = scanActive ? 0.22 * xrayMix : 0;
    if (scanActive && !reducedMotion) {
      this.scanPlane.position.x = -4.2 + ((elapsed * 2.4) % 8.4);
    }

    // Highway cruise motion & wheel spin (strongest in Act 01 and Act 05)
    if (!reducedMotion) {
      const roadSpeed = (1 - xrayMix * 0.75) * 14;
      this.laneDashes.forEach((d) => {
        d.position.x -= roadSpeed * 0.016;
        if (d.position.x < -38) d.position.x += 76.5;
      });
      this.wheels.forEach((w) => {
        w.rotation.z -= (1 - xrayMix * 0.8) * 0.12;
      });

      // Intermodal hub animations (gantry trolley + corridor scout)
      this.gantryTrolley.position.x = 2.8 + Math.sin(elapsed * 0.9) * 3.4;
      const scoutPos = this.corridorCurve.getPointAt((elapsed * 0.12) % 1);
      this.routeScout.position.copy(scoutPos);

      this.hubPulses.forEach((hp) => {
        const s = 1 + 0.25 * Math.sin(elapsed * 2.6 + hp.phase);
        hp.mesh.scale.set(s, s, 1);
      });

      this.sensorNodes.forEach((node, i) => {
        const s = 0.85 + 0.35 * Math.sin(elapsed * 4 + i);
        node.scale.set(s, s, s);
      });
    }

    this.renderer.render(this.scene, this.camera);
  }

  dispose() {
    this.renderer.dispose();
  }
}
