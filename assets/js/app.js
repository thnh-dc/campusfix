/* =====================================================================
 * QNU CAMPUSFIX 2.0 – ENGINE BẢN ĐỒ KHUÔN VIÊN 3D CHUYÊN NGHIỆP
 * Three.js Architectural Visualization + Day/Sunset/Night Lighting
 * + Live Incident 3D Pulse + Camera Presets + Compass HUD
 * ===================================================================== */

const API_LIST = 'api/get_reports.php';

const $ = (s, r = document) => r.querySelector(s);
const mapWrap   = $('#map-wrap');
const container = $('#campus-3d');
const labelsBox = $('#map-labels');
const tooltip   = $('#tooltip');
const panel     = $('#panel');
const overlay   = $('#overlay');

let currentZone   = null;
let hoveredZoneId = null;
let hiddenTypes   = new Set();
let reportsByZone = {};
let localReports  = JSON.parse(localStorage.getItem('myReports') || '[]');
let mapController = null;

/* ---------- Tiện ích chung ---------- */
function bbox(z) {
  if (z.rect) {
    const [x, y, w, h] = z.rect;
    return { x, y, w, h, cx: x + w / 2, cy: y + h / 2 };
  }
  const pts = z.poly.split(' ').map(p => p.split(',').map(Number));
  const xs = pts.map(p => p[0]), ys = pts.map(p => p[1]);
  const x = Math.min(...xs), y = Math.min(...ys);
  const w = Math.max(...xs) - x, h = Math.max(...ys) - y;
  return {
    x, y, w, h,
    cx: z.label ? z.label[0] : x + w / 2,
    cy: z.label ? z.label[1] : y + h / 2
  };
}

function getBuildingHeight(z) {
  if (z.arch === 'parking') return 28;
  const floors = z.floors || 3;
  return Math.max(46, floors * 24);
}

function toast(msg, err = false) {
  const t = $('#toast');
  if (!t) return;
  t.textContent = msg;
  t.className = 'toast' + (err ? ' err' : '');
  t.hidden = false;
  clearTimeout(toast._t);
  toast._t = setTimeout(() => (t.hidden = true), 3500);
}

function escapeHtml(s) {
  return String(s).replace(/[&<>"']/g, c => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  }[c]));
}

/* =====================================================================
 * ENGINE 1: THREE.JS WEBGL 3D CAMPUS ARCHITECTURAL VISUALIZATION (v2.0)
 * ===================================================================== */
function initThreeMap() {
  const MAP_W = CAMPUS_SIZE.width;
  const MAP_D = CAMPUS_SIZE.depth;

  const scene = new THREE.Scene();

  /* ---------- Sky Dome Gradient (Sáng / Hoàng hôn / Đêm) ---------- */
  const skyThemes = {
    day: {
      top: 0x4b89c8,
      horizon: 0xe6eff6,
      fog: 0xe4edf5,
      fogDensity: 0.000075,
      hemiSky: 0xf4f8fc,
      hemiGround: 0xbab6ad,
      hemiInt: 0.72,
      sunColor: 0xfff7e8,
      sunInt: 1.15,
      sunPos: [1150, 1850, 1100],
      fillColor: 0xbad4f5,
      fillInt: 0.34,
      winGlow: 0.0,
      lampGlow: 0.0,
      lampPool: 0.0
    },
    sunset: {
      top: 0x262b4d,
      horizon: 0xe8a87c,
      fog: 0xe5b899,
      fogDensity: 0.000095,
      hemiSky: 0xf6c29b,
      hemiGround: 0x4b5563,
      hemiInt: 0.58,
      sunColor: 0xff9a5a,
      sunInt: 1.25,
      sunPos: [-1650, 560, 980],
      fillColor: 0x7c8cc4,
      fillInt: 0.3,
      winGlow: 0.55,
      lampGlow: 0.75,
      lampPool: 0.28
    },
    night: {
      top: 0x050a14,
      horizon: 0x162238,
      fog: 0x0d1526,
      fogDensity: 0.000115,
      hemiSky: 0x2c3e5e,
      hemiGround: 0x090e1a,
      hemiInt: 0.45,
      sunColor: 0x8fb4e8,
      sunInt: 0.48,
      sunPos: [900, 1400, -1000],
      fillColor: 0x3b6ca8,
      fillInt: 0.24,
      winGlow: 1.25,
      lampGlow: 1.45,
      lampPool: 0.52
    }
  };

  let currentTheme = 'day';
  scene.fog = new THREE.FogExp2(skyThemes.day.fog, skyThemes.day.fogDensity);

  const skyGeo = new THREE.SphereGeometry(9500, 32, 16);
  const skyUniforms = {
    topColor: { value: new THREE.Color(skyThemes.day.top) },
    bottomColor: { value: new THREE.Color(skyThemes.day.horizon) },
    offset: { value: 260 },
    exponent: { value: 0.65 }
  };
  const skyMat = new THREE.ShaderMaterial({
    uniforms: skyUniforms,
    vertexShader: `
      varying vec3 vWorldPosition;
      void main() {
        vec4 worldPosition = modelMatrix * vec4(position, 1.0);
        vWorldPosition = worldPosition.xyz;
        gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
      }
    `,
    fragmentShader: `
      uniform vec3 topColor;
      uniform vec3 bottomColor;
      uniform float offset;
      uniform float exponent;
      varying vec3 vWorldPosition;
      void main() {
        float h = normalize(vWorldPosition + vec3(0.0, offset, 0.0)).y;
        gl_FragColor = vec4(mix(bottomColor, topColor, max(pow(max(h, 0.0), exponent), 0.0)), 1.0);
      }
    `,
    side: THREE.BackSide,
    depthWrite: false
  });
  const skyDome = new THREE.Mesh(skyGeo, skyMat);
  scene.add(skyDome);

  /* ---------- Camera & Renderer ---------- */
  const camera = new THREE.PerspectiveCamera(40, mapWrap.clientWidth / mapWrap.clientHeight, 25, 16000);
  const DEFAULT_POS    = new THREE.Vector3(-120, 1260, 1620);
  const DEFAULT_TARGET = new THREE.Vector3(0, 20, 45);
  const DEFAULT_DIST   = DEFAULT_POS.distanceTo(DEFAULT_TARGET);
  camera.position.copy(DEFAULT_POS);

  const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: false, powerPreference: 'high-performance' });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
  renderer.setSize(mapWrap.clientWidth, mapWrap.clientHeight);
  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = THREE.PCFSoftShadowMap;
  renderer.outputEncoding = THREE.sRGBEncoding;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.02;
  const maxAniso = Math.min(8, renderer.capabilities.getMaxAnisotropy ? renderer.capabilities.getMaxAnisotropy() : 4);
  container.innerHTML = '';
  container.appendChild(renderer.domElement);

  const controls = new THREE.OrbitControls(camera, renderer.domElement);
  controls.target.copy(DEFAULT_TARGET);
  controls.enableDamping = true;
  controls.dampingFactor = 0.075;
  controls.rotateSpeed = 0.72;
  controls.zoomSpeed = 1.15;
  controls.panSpeed = 0.85;
  controls.minDistance = 320;
  controls.maxDistance = 3600;
  controls.maxPolarAngle = Math.PI * 0.468;
  controls.minPolarAngle = 0.06;
  controls.autoRotate = false;
  controls.autoRotateSpeed = 0.65;

  /* ---------- Hệ thống ánh sáng kiến trúc 3 nguồn ---------- */
  const hemiLight = new THREE.HemisphereLight(skyThemes.day.hemiSky, skyThemes.day.hemiGround, skyThemes.day.hemiInt);
  hemiLight.position.set(0, 1800, 0);
  scene.add(hemiLight);

  const dirLight = new THREE.DirectionalLight(skyThemes.day.sunColor, skyThemes.day.sunInt);
  dirLight.position.set(...skyThemes.day.sunPos);
  dirLight.castShadow = true;
  dirLight.shadow.mapSize.width = 2048;
  dirLight.shadow.mapSize.height = 2048;
  dirLight.shadow.camera.near = 200;
  dirLight.shadow.camera.far = 5200;
  const shadowExtent = 1850;
  dirLight.shadow.camera.left = -shadowExtent;
  dirLight.shadow.camera.right = shadowExtent;
  dirLight.shadow.camera.top = shadowExtent;
  dirLight.shadow.camera.bottom = -shadowExtent;
  dirLight.shadow.bias = -0.0004;
  dirLight.shadow.radius = 2.5;
  scene.add(dirLight);

  const fillLight = new THREE.DirectionalLight(skyThemes.day.fillColor, skyThemes.day.fillInt);
  fillLight.position.set(-1100, 800, -1000);
  scene.add(fillLight);

  /* ---------- Cảnh quan khuôn viên & Bối cảnh đô thị xung quanh ---------- */
  const envGroup = new THREE.Group();
  scene.add(envGroup);

  function createGrassTexture() {
    const c = document.createElement('canvas');
    c.width = 512; c.height = 512;
    const g = c.getContext('2d');
    g.fillStyle = '#aebfa6';
    g.fillRect(0, 0, 512, 512);
    // Dải cắt cỏ nhẹ nhàng, tự nhiên
    for (let s = 0; s < 8; s++) {
      g.fillStyle = s % 2 === 0 ? 'rgba(255,255,255,0.03)' : 'rgba(30,45,25,0.035)';
      g.fillRect(s * 64, 0, 64, 512);
    }
    // Hạt đất & cỏ hữu cơ
    for (let i = 0; i < 2400; i++) {
      const x = (i * 137 + (i % 13) * 19) % 512;
      const y = (i * 223 + (i % 17) * 11) % 512;
      g.fillStyle = i % 3 === 0 ? 'rgba(72, 99, 66, 0.14)' : 'rgba(220, 232, 210, 0.12)';
      g.fillRect(x, y, 2, 2);
    }
    const tex = new THREE.CanvasTexture(c);
    tex.wrapS = THREE.RepeatWrapping;
    tex.wrapT = THREE.RepeatWrapping;
    tex.repeat.set(14, 9);
    tex.anisotropy = maxAniso;
    tex.encoding = THREE.sRGBEncoding;
    return tex;
  }

  function createAsphaltTexture() {
    const c = document.createElement('canvas');
    c.width = 256; c.height = 256;
    const g = c.getContext('2d');
    g.fillStyle = '#3d4551';
    g.fillRect(0, 0, 256, 256);
    for (let i = 0; i < 1800; i++) {
      const x = (i * 73) % 256;
      const y = (i * 149) % 256;
      g.fillStyle = i % 2 === 0 ? 'rgba(255,255,255,0.045)' : 'rgba(15,23,42,0.12)';
      g.fillRect(x, y, 1.5, 1.5);
    }
    const tex = new THREE.CanvasTexture(c);
    tex.wrapS = THREE.RepeatWrapping;
    tex.wrapT = THREE.RepeatWrapping;
    tex.repeat.set(18, 2);
    tex.anisotropy = maxAniso;
    tex.encoding = THREE.sRGBEncoding;
    return tex;
  }

  function createPlazaTexture() {
    const c = document.createElement('canvas');
    c.width = 256; c.height = 256;
    const g = c.getContext('2d');
    g.fillStyle = '#dddad2';
    g.fillRect(0, 0, 256, 256);
    g.strokeStyle = 'rgba(100, 116, 139, 0.16)';
    g.lineWidth = 1;
    const step = 32;
    for (let i = 0; i <= 256; i += step) {
      g.beginPath(); g.moveTo(i, 0); g.lineTo(i, 256); g.stroke();
      g.beginPath(); g.moveTo(0, i); g.lineTo(256, i); g.stroke();
    }
    for (let x = 0; x < 256; x += step) {
      for (let y = 0; y < 256; y += step) {
        if (((x + y) / step) % 3 === 0) {
          g.fillStyle = 'rgba(255,255,255,0.08)';
          g.fillRect(x + 1, y + 1, step - 2, step - 2);
        }
      }
    }
    const tex = new THREE.CanvasTexture(c);
    tex.wrapS = THREE.RepeatWrapping;
    tex.wrapT = THREE.RepeatWrapping;
    tex.repeat.set(6, 4);
    tex.anisotropy = maxAniso;
    tex.encoding = THREE.sRGBEncoding;
    return tex;
  }

  function createContactShadowTexture() {
    const c = document.createElement('canvas');
    c.width = 128; c.height = 128;
    const g = c.getContext('2d');
    const grad = g.createRadialGradient(64, 64, 10, 64, 64, 62);
    grad.addColorStop(0, 'rgba(15, 23, 42, 0.34)');
    grad.addColorStop(0.65, 'rgba(15, 23, 42, 0.14)');
    grad.addColorStop(1, 'rgba(15, 23, 42, 0.0)');
    g.fillStyle = grad;
    g.fillRect(0, 0, 128, 128);
    const tex = new THREE.CanvasTexture(c);
    return tex;
  }

  function createLightPoolTexture() {
    const c = document.createElement('canvas');
    c.width = 128; c.height = 128;
    const g = c.getContext('2d');
    const grad = g.createRadialGradient(64, 64, 2, 64, 64, 62);
    grad.addColorStop(0, 'rgba(253, 224, 71, 0.85)');
    grad.addColorStop(0.45, 'rgba(250, 204, 21, 0.32)');
    grad.addColorStop(1, 'rgba(250, 204, 21, 0.0)');
    g.fillStyle = grad;
    g.fillRect(0, 0, 128, 128);
    return new THREE.CanvasTexture(c);
  }

  const contactShadowTex = createContactShadowTexture();
  const lightPoolTex = createLightPoolTexture();

  // Vùng đệm đô thị xung quanh trường
  const outerGround = new THREE.Mesh(
    new THREE.PlaneGeometry(24000, 24000),
    new THREE.MeshStandardMaterial({ color: 0xdbe1e8, roughness: 0.96, metalness: 0.0 })
  );
  outerGround.rotation.x = -Math.PI / 2;
  outerGround.position.y = -3.5;
  outerGround.receiveShadow = true;
  envGroup.add(outerGround);

  // Đại lộ An Dương Vương phía trước cổng trường + các khối phố mờ xung quanh (Context Massing)
  const frontAvenue = new THREE.Mesh(
    new THREE.BoxGeometry(MAP_W + 2400, 1.5, 130),
    new THREE.MeshStandardMaterial({ color: 0x475569, roughness: 0.9 })
  );
  frontAvenue.position.set(0, -2.5, MAP_D / 2 + 125);
  frontAvenue.receiveShadow = true;
  envGroup.add(frontAvenue);

  const cityBlockMat = new THREE.MeshStandardMaterial({
    color: 0xcbd5e1,
    roughness: 0.92,
    metalness: 0.02,
    transparent: true,
    opacity: 0.52
  });
  const contextBlocks = [
    [-1620, -480, 260, 180, 55], [-1620, 120, 240, 320, 72], [-1580, 620, 280, 210, 48],
    [1640, -440, 270, 220, 64],  [1660, 160, 250, 290, 82],  [1620, 610, 260, 200, 52],
    [-920, -1040, 360, 220, 58], [-220, -1060, 420, 210, 75], [540, -1040, 340, 220, 62], [1160, -1060, 320, 200, 48],
    [-980, 1080, 320, 190, 54],  [-260, 1100, 380, 180, 68], [520, 1090, 350, 190, 60],  [1180, 1080, 300, 180, 46]
  ];
  contextBlocks.forEach(([cx, cz, w, d, h]) => {
    const blk = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), cityBlockMat);
    blk.position.set(cx, h / 2 - 3, cz);
    blk.receiveShadow = true;
    envGroup.add(blk);
  });

  // Bệ khuôn viên trường Đại học Quy Nhơn
  const campusBase = new THREE.Mesh(
    new THREE.BoxGeometry(MAP_W + 96, 6, MAP_D + 96),
    new THREE.MeshStandardMaterial({ map: createGrassTexture(), roughness: 0.94, metalness: 0.0 })
  );
  campusBase.position.set(0, -2.5, 0);
  campusBase.receiveShadow = true;
  envGroup.add(campusBase);

  // Tường rào kiến trúc khuôn viên (Chân đá + Trụ rào)
  const wallBaseMat = new THREE.MeshStandardMaterial({ color: 0xcbd5e1, roughness: 0.85 });
  const wallRailMat = new THREE.MeshStandardMaterial({ color: 0x334155, roughness: 0.5, metalness: 0.4 });
  const wallH = 10, wallT = 6;
  const northWall = new THREE.Mesh(new THREE.BoxGeometry(MAP_W + 100, wallH, wallT), wallBaseMat);
  northWall.position.set(0, wallH / 2 - 1, -(MAP_D + 96) / 2);
  const westWall = new THREE.Mesh(new THREE.BoxGeometry(wallT, wallH, MAP_D + 100), wallBaseMat);
  westWall.position.set(-(MAP_W + 96) / 2, wallH / 2 - 1, 0);
  const eastWall = westWall.clone();
  eastWall.position.x = (MAP_W + 96) / 2;
  [northWall, westWall, eastWall].forEach(w => { w.castShadow = true; w.receiveShadow = true; envGroup.add(w); });

  const northRail = new THREE.Mesh(new THREE.BoxGeometry(MAP_W + 100, 3, 2), wallRailMat);
  northRail.position.set(0, wallH + 1, -(MAP_D + 96) / 2);
  envGroup.add(northRail);

  // Quảng trường & sân lát đá kiến trúc
  const plazaTex = createPlazaTexture();
  if (typeof CAMPUS_PLAZAS !== 'undefined') {
    CAMPUS_PLAZAS.forEach(([px, py, pw, ph, col]) => {
      const plaza = new THREE.Mesh(
        new THREE.BoxGeometry(pw, 2.4, ph),
        new THREE.MeshStandardMaterial({ map: plazaTex, color: new THREE.Color(col), roughness: 0.88, metalness: 0.02 })
      );
      plaza.position.set(px + pw / 2 - MAP_W / 2, 1.3, py + ph / 2 - MAP_D / 2);
      plaza.receiveShadow = true;
      envGroup.add(plaza);
    });
  }

  // Sân thể thao ngoài trời (cạnh Tòa nhà Thể chất)
  if (typeof CAMPUS_COURTS !== 'undefined') {
    CAMPUS_COURTS.forEach(ct => {
      const cx = ct.x + ct.w / 2 - MAP_W / 2;
      const cz = ct.y + ct.h / 2 - MAP_D / 2;
      const base = new THREE.Mesh(
        new THREE.BoxGeometry(ct.w + 16, 2.2, ct.h + 16),
        new THREE.MeshStandardMaterial({ color: 0x94a3b8, roughness: 0.88 })
      );
      base.position.set(cx, 1.1, cz);
      base.receiveShadow = true;
      envGroup.add(base);

      const surface = new THREE.Mesh(
        new THREE.BoxGeometry(ct.w, 2.5, ct.h),
        new THREE.MeshStandardMaterial({ color: new THREE.Color(ct.color), roughness: 0.84 })
      );
      surface.position.set(cx, 1.4, cz);
      surface.receiveShadow = true;
      envGroup.add(surface);

      const lineMat = new THREE.MeshBasicMaterial({ color: 0xf1f5f9, transparent: true, opacity: 0.85 });
      const midLine = new THREE.Mesh(new THREE.BoxGeometry(2.5, 2.7, ct.h - 14), lineMat);
      midLine.position.set(cx, 1.5, cz);
      envGroup.add(midLine);

      const centerRing = new THREE.Mesh(new THREE.RingGeometry(18, 20.5, 28), lineMat);
      centerRing.rotation.x = -Math.PI / 2;
      centerRing.position.set(cx, 2.9, cz);
      envGroup.add(centerRing);
    });
  }

  // Đường nội bộ nhựa đường thật + vỉa hè đá + vạch kẻ đường
  const sidewalkMat = new THREE.MeshStandardMaterial({ color: 0xd5d8de, roughness: 0.9 });
  const roadMat = new THREE.MeshStandardMaterial({ map: createAsphaltTexture(), roughness: 0.88, metalness: 0.04 });
  const dashMat = new THREE.MeshBasicMaterial({ color: 0xe2e8f0, transparent: true, opacity: 0.82 });

  CAMPUS_ROADS.forEach(([rx, ry, rw, rh]) => {
    const cx = rx + rw / 2 - MAP_W / 2;
    const cz = ry + rh / 2 - MAP_D / 2;

    const sidewalk = new THREE.Mesh(new THREE.BoxGeometry(rw + 12, 1.8, rh + 12), sidewalkMat);
    sidewalk.position.set(cx, 0.9, cz);
    sidewalk.receiveShadow = true;
    envGroup.add(sidewalk);

    const road = new THREE.Mesh(new THREE.BoxGeometry(rw, 2.3, rh), roadMat);
    road.position.set(cx, 1.25, cz);
    road.receiveShadow = true;
    envGroup.add(road);

    const isHoriz = rw > rh;
    const len = isHoriz ? rw : rh;
    const dashLen = 20, gap = 24;
    for (let pos = -len / 2 + 26; pos < len / 2 - 26; pos += dashLen + gap) {
      const dash = new THREE.Mesh(
        new THREE.BoxGeometry(isHoriz ? dashLen : 2.2, 2.55, isHoriz ? 2.2 : dashLen),
        dashMat
      );
      dash.position.set(isHoriz ? cx + pos : cx, 1.38, isHoriz ? cz : cz + pos);
      envGroup.add(dash);
    }
  });

  // Vạch qua đường Zebra Crossing
  if (typeof CAMPUS_CROSSWALKS !== 'undefined') {
    CAMPUS_CROSSWALKS.forEach(([x, y, horiz]) => {
      const cx = x - MAP_W / 2;
      const cz = y - MAP_D / 2;
      for (let i = -2; i <= 2; i++) {
        const stripe = new THREE.Mesh(
          new THREE.BoxGeometry(horiz ? 4.2 : 18, 2.65, horiz ? 18 : 4.2),
          dashMat
        );
        stripe.position.set(cx + (horiz ? i * 7.2 : 0), 1.42, cz + (horiz ? 0 : i * 7.2));
        envGroup.add(stripe);
      }
    });
  }

  // Điểm nhấn quảng trường trung tâm: Đài phun nước đá & Cột cờ Tổ quốc QNU
  const plazaX = 1280 - MAP_W / 2;
  const plazaZ = 960 - MAP_D / 2;

  const fountainRim = new THREE.Mesh(
    new THREE.CylinderGeometry(36, 40, 7, 32),
    new THREE.MeshStandardMaterial({ color: 0xe2e0d8, roughness: 0.72 })
  );
  fountainRim.position.set(plazaX + 75, 4.8, plazaZ + 12);
  fountainRim.castShadow = true;
  fountainRim.receiveShadow = true;
  envGroup.add(fountainRim);

  const fountainWater = new THREE.Mesh(
    new THREE.CylinderGeometry(31, 31, 5.5, 28),
    new THREE.MeshStandardMaterial({ color: 0x0284c7, roughness: 0.12, metalness: 0.45, transparent: true, opacity: 0.88 })
  );
  fountainWater.position.set(plazaX + 75, 6.4, plazaZ + 12);
  envGroup.add(fountainWater);

  const fountainCenter = new THREE.Mesh(
    new THREE.CylinderGeometry(5, 8, 12, 16),
    new THREE.MeshStandardMaterial({ color: 0xd6d3cb, roughness: 0.65 })
  );
  fountainCenter.position.set(plazaX + 75, 11, plazaZ + 12);
  fountainCenter.castShadow = true;
  envGroup.add(fountainCenter);

  const flagBase = new THREE.Mesh(
    new THREE.CylinderGeometry(12, 16, 10, 8),
    new THREE.MeshStandardMaterial({ color: 0xd6d3cb, roughness: 0.65 })
  );
  flagBase.position.set(plazaX - 82, 6, plazaZ + 12);
  flagBase.castShadow = true;
  envGroup.add(flagBase);

  const flagPole = new THREE.Mesh(
    new THREE.CylinderGeometry(1.3, 2.2, 118, 10),
    new THREE.MeshStandardMaterial({ color: 0xe2e8f0, metalness: 0.78, roughness: 0.22 })
  );
  flagPole.position.set(plazaX - 82, 67, plazaZ + 12);
  flagPole.castShadow = true;
  envGroup.add(flagPole);

  const flagCloth = new THREE.Mesh(
    new THREE.BoxGeometry(26, 16, 1.0),
    new THREE.MeshStandardMaterial({ color: 0xb91c1c, roughness: 0.72 })
  );
  flagCloth.position.set(plazaX - 69, 115, plazaZ + 12);
  flagCloth.castShadow = true;
  envGroup.add(flagCloth);

  /* ---------- Cây xanh 3D tự nhiên (Tán đa cụm hữu cơ + Bóng gốc) ---------- */
  const trunkMat = new THREE.MeshStandardMaterial({ color: 0x5c4033, roughness: 0.92 });
  const foliageMats = [
    new THREE.MeshStandardMaterial({ color: 0x3b6647, roughness: 0.88 }),
    new THREE.MeshStandardMaterial({ color: 0x487852, roughness: 0.88 }),
    new THREE.MeshStandardMaterial({ color: 0x55875c, roughness: 0.86 }),
    new THREE.MeshStandardMaterial({ color: 0x2f5439, roughness: 0.90 })
  ];
  const trunkGeo = new THREE.CylinderGeometry(2.4, 4.2, 20, 7);
  const clusterGeo = new THREE.IcosahedronGeometry(13, 1);
  const treeShadowMat = new THREE.MeshBasicMaterial({
    map: contactShadowTex,
    transparent: true,
    opacity: 0.65,
    depthWrite: false
  });
  const treeShadowGeo = new THREE.PlaneGeometry(42, 42);

  CAMPUS_TREES.forEach(([tx, ty], idx) => {
    const tree = new THREE.Group();

    const groundShadow = new THREE.Mesh(treeShadowGeo, treeShadowMat);
    groundShadow.rotation.x = -Math.PI / 2;
    groundShadow.position.y = 0.6;
    tree.add(groundShadow);

    const trunk = new THREE.Mesh(trunkGeo, trunkMat);
    trunk.position.y = 10;
    trunk.castShadow = true;
    tree.add(trunk);

    const cOffsets = [
      [0, 27, 0, 1.08],
      [-7, 23, 5, 0.78],
      [7, 24, -4, 0.82],
      [2, 33, 2, 0.72]
    ];
    cOffsets.forEach(([ox, oy, oz, sc], ci) => {
      const c = new THREE.Mesh(clusterGeo, foliageMats[(idx + ci) % foliageMats.length]);
      c.position.set(ox, oy, oz);
      c.scale.set(sc * 1.05, sc * 0.86, sc);
      c.rotation.y = (idx * 0.9 + ci * 1.4);
      c.castShadow = true;
      c.receiveShadow = true;
      tree.add(c);
    });

    const scale = 0.82 + (idx % 5) * 0.11;
    tree.scale.setScalar(scale);
    tree.position.set(tx - MAP_W / 2, 1, ty - MAP_D / 2);
    envGroup.add(tree);
  });

  /* ---------- Đèn đường chiếu sáng ban đêm + Vùng sáng mặt đất ---------- */
  const lampBulbMats = [];
  const lampPoolMats = [];
  const poleMat = new THREE.MeshStandardMaterial({ color: 0x334155, metalness: 0.6, roughness: 0.4 });
  const poleGeo = new THREE.CylinderGeometry(1.2, 2.0, 42, 6);
  const bulbGeo = new THREE.SphereGeometry(3.0, 8, 8);
  const sharedLampBulbMat = new THREE.MeshStandardMaterial({
    color: 0xfef3c7,
    emissive: 0xfbbf24,
    emissiveIntensity: 0.0,
    roughness: 0.25
  });
  lampBulbMats.push(sharedLampBulbMat);

  const sharedLampPoolMat = new THREE.MeshBasicMaterial({
    map: lightPoolTex,
    transparent: true,
    opacity: 0.0,
    depthWrite: false
  });
  lampPoolMats.push(sharedLampPoolMat);
  const poolGeo = new THREE.PlaneGeometry(86, 86);

  if (typeof CAMPUS_LAMPS !== 'undefined') {
    CAMPUS_LAMPS.forEach(([lx, ly]) => {
      const lamp = new THREE.Group();
      const pole = new THREE.Mesh(poleGeo, poleMat);
      pole.position.y = 21;
      pole.castShadow = true;
      const bulb = new THREE.Mesh(bulbGeo, sharedLampBulbMat);
      bulb.position.y = 43;
      const pool = new THREE.Mesh(poolGeo, sharedLampPoolMat);
      pool.rotation.x = -Math.PI / 2;
      pool.position.y = 2.6;
      lamp.add(pole, bulb, pool);
      lamp.position.set(lx - MAP_W / 2, 1, ly - MAP_D / 2);
      envGroup.add(lamp);
    });
  }

  /* ---------- Texture Mặt đứng Kiến trúc (Day + Night Emissive) ---------- */
  const texCache = new Map();
  function getFacadeTextures(typeKey, floors, arch) {
    const cacheKey = `${typeKey}_${floors}_${arch}`;
    if (texCache.has(cacheKey)) return texCache.get(cacheKey);

    const t = ZONE_TYPES[typeKey];
    const cw = 256;
    const ch = Math.max(128, Math.min(1024, floors * 48));

    const dayCanvas = document.createElement('canvas');
    dayCanvas.width = cw; dayCanvas.height = ch;
    const ctx = dayCanvas.getContext('2d');

    const nightCanvas = document.createElement('canvas');
    nightCanvas.width = cw; nightCanvas.height = ch;
    const nctx = nightCanvas.getContext('2d');
    nctx.fillStyle = '#000000';
    nctx.fillRect(0, 0, cw, ch);

    // Nền tường bê tông / đá kiến trúc có độ biến thiên nhẹ
    ctx.fillStyle = arch === 'tower' ? '#cfd8e3' : t.wall;
    ctx.fillRect(0, 0, cw, ch);

    // Mạch vữa / tấm ốp kiến trúc dọc mờ
    ctx.strokeStyle = 'rgba(15, 23, 42, 0.045)';
    ctx.lineWidth = 1;
    for (let sx = 32; sx < cw; sx += 32) {
      ctx.beginPath(); ctx.moveTo(sx, 0); ctx.lineTo(sx, ch); ctx.stroke();
    }

    const rowH = ch / floors;
    const cols = arch === 'tower' ? 6 : (arch === 'library' ? 5 : 4);
    const padX = arch === 'tower' ? 10 : 14;
    const slotW = (cw - padX * 2) / cols;

    for (let f = 0; f < floors; f++) {
      const y = f * rowH;
      const isGround = (f === floors - 1);

      // Dải phân tầng / dầm bê tông kiến trúc
      ctx.fillStyle = arch === 'tower' ? '#334155' : 'rgba(15, 23, 42, 0.09)';
      ctx.fillRect(0, y, cw, Math.max(2.5, rowH * 0.12));
      ctx.fillStyle = 'rgba(255, 255, 255, 0.35)';
      ctx.fillRect(0, y + Math.max(2.5, rowH * 0.12), cw, 1.5);

      // Tầng trệt có sảnh tối màu tạo chân đế vững chắc
      if (isGround) {
        ctx.fillStyle = 'rgba(15, 23, 42, 0.08)';
        ctx.fillRect(0, y + 3, cw, rowH - 3);
      }

      // Vẽ cửa sổ từng tầng với khung nhôm & kính phản xạ thực tế
      for (let c = 0; c < cols; c++) {
        const winW = slotW * (arch === 'tower' || arch === 'lab' ? 0.74 : 0.60);
        const winH = rowH * (isGround ? 0.64 : 0.54);
        const wx = padX + c * slotW + (slotW - winW) / 2;
        const wy = y + rowH * (isGround ? 0.24 : 0.26);

        // Bóng hốc cửa sổ (Recess shadow)
        ctx.fillStyle = 'rgba(15, 23, 42, 0.24)';
        ctx.fillRect(wx - 2, wy - 2, winW + 4, winH + 4);

        // Kính kiến trúc tối màu phản chiếu bầu trời dịu
        const grad = ctx.createLinearGradient(wx, wy, wx, wy + winH);
        if (arch === 'tower' || arch === 'library') {
          grad.addColorStop(0, '#1e3a5f');
          grad.addColorStop(0.55, '#3b5b82');
          grad.addColorStop(1, '#0f172a');
        } else {
          grad.addColorStop(0, '#1e293b');
          grad.addColorStop(0.6, '#334155');
          grad.addColorStop(1, '#475569');
        }
        ctx.fillStyle = grad;
        ctx.fillRect(wx, wy, winW, winH);

        // Thanh đố kính (Mullion) & độ bóng tinh tế
        ctx.fillStyle = 'rgba(226, 232, 240, 0.16)';
        ctx.fillRect(wx + winW * 0.48, wy, 1.5, winH);
        ctx.fillStyle = 'rgba(255, 255, 255, 0.10)';
        ctx.fillRect(wx + 1, wy + 1, winW * 0.28, winH - 2);

        // Đèn ban đêm (tỉ lệ sáng tự nhiên, ánh sáng ấm dịu)
        const hash = (f * 11 + c * 17 + floors * 3) % 7;
        const lit = isGround ? (hash % 2 === 0) : (hash < 4);
        if (lit) {
          nctx.fillStyle = hash === 0 ? '#fed7aa' : (hash === 1 ? '#fef08a' : '#fde68a');
          nctx.fillRect(wx + 1.5, wy + 1.5, winW - 3, winH - 3);
        }
      }
    }

    const mapTex = new THREE.CanvasTexture(dayCanvas);
    mapTex.wrapS = THREE.RepeatWrapping;
    mapTex.wrapT = THREE.ClampToEdgeWrapping;
    mapTex.anisotropy = maxAniso;
    mapTex.encoding = THREE.sRGBEncoding;

    const emissiveTex = new THREE.CanvasTexture(nightCanvas);
    emissiveTex.wrapS = THREE.RepeatWrapping;
    emissiveTex.wrapT = THREE.ClampToEdgeWrapping;
    emissiveTex.anisotropy = maxAniso;
    emissiveTex.encoding = THREE.sRGBEncoding;

    const result = { mapTex, emissiveTex };
    texCache.set(cacheKey, result);
    return result;
  }

  /* ---------- Dựng các tòa nhà 3D kiến trúc từ ZONES ---------- */
  const buildingRecords = new Map();
  const pickableMeshes = [];
  const facadeMaterials = [];
  const pulseRings = [];

  ZONES.forEach(z => {
    const t = ZONE_TYPES[z.type];
    const b = bbox(z);
    const h = getBuildingHeight(z);
    const group = new THREE.Group();
    group.userData.zoneId = z.id;

    const { mapTex, emissiveTex } = getFacadeTextures(z.type, z.floors || 3, z.arch);

    const wallMat = new THREE.MeshStandardMaterial({
      color: 0xffffff,
      map: mapTex,
      emissive: 0xffd584,
      emissiveMap: emissiveTex,
      emissiveIntensity: 0.0,
      roughness: z.arch === 'tower' || z.arch === 'library' ? 0.36 : 0.78,
      metalness: z.arch === 'tower' ? 0.24 : 0.04,
      transparent: true,
      opacity: 1
    });
    facadeMaterials.push(wallMat);

    const topMat = new THREE.MeshStandardMaterial({
      color: new THREE.Color(t.top),
      roughness: 0.82,
      metalness: 0.04,
      transparent: true,
      opacity: 1
    });

    const accentMat = new THREE.MeshStandardMaterial({
      color: new THREE.Color(t.accent),
      roughness: 0.62,
      metalness: 0.14,
      transparent: true,
      opacity: 1
    });

    const roofMat = new THREE.MeshStandardMaterial({
      color: new THREE.Color(t.roof),
      roughness: 0.85,
      metalness: 0.05,
      transparent: true,
      opacity: 1
    });

    const edgeMat = new THREE.LineBasicMaterial({
      color: 0x0f172a,
      transparent: true,
      opacity: 0.08
    });

    const hitMeshes = [];
    const materials = [wallMat, topMat, accentMat, roofMat];
    const edgeLines = [];

    function registerMesh(mesh, addEdges = false) {
      mesh.castShadow = true;
      mesh.receiveShadow = true;
      mesh.userData.zoneId = z.id;
      group.add(mesh);
      hitMeshes.push(mesh);
      pickableMeshes.push(mesh);
      if (addEdges) {
        const line = new THREE.LineSegments(new THREE.EdgesGeometry(mesh.geometry), edgeMat);
        line.position.copy(mesh.position);
        line.rotation.copy(mesh.rotation);
        group.add(line);
        edgeLines.push(line);
      }
    }

    const bx = b.cx - MAP_W / 2;
    const bz = b.cy - MAP_D / 2;

    // Bóng tiếp xúc (Contact Shadow / AO) giúp tòa nhà bám chắc vào nền đất
    const aoPlane = new THREE.Mesh(
      new THREE.PlaneGeometry(b.w * 1.18, b.h * 1.18),
      new THREE.MeshBasicMaterial({ map: contactShadowTex, transparent: true, opacity: 0.72, depthWrite: false })
    );
    aoPlane.rotation.x = -Math.PI / 2;
    aoPlane.position.set(bx, 1.55, bz);
    group.add(aoPlane);

    if (z.arch === 'parking') {
      // Nền bê tông nhựa xám
      const slabMat = new THREE.MeshStandardMaterial({ color: 0x475569, roughness: 0.9, transparent: true, opacity: 1 });
      materials.push(slabMat);
      const slab = new THREE.Mesh(new THREE.BoxGeometry(b.w, 3.6, b.h), slabMat);
      slab.position.set(bx, 2.3, bz);
      registerMesh(slab, false);

      // Mái tôn khung thép hiện đại
      const canopyMat = new THREE.MeshStandardMaterial({ color: 0x64748b, roughness: 0.45, metalness: 0.35, transparent: true, opacity: 1 });
      materials.push(canopyMat);
      const roof = new THREE.Mesh(new THREE.BoxGeometry(b.w - 4, 3.5, b.h - 4), canopyMat);
      roof.position.set(bx, h, bz);
      registerMesh(roof, true);

      // Viền dầm thép
      const trim = new THREE.Mesh(new THREE.BoxGeometry(b.w - 2, 2.2, b.h - 2), accentMat);
      trim.position.set(bx, h - 2.2, bz);
      group.add(trim);

      // Cột thép đỡ mái
      const colsX = Math.max(2, Math.floor(b.w / 70) + 1);
      const colsZ = Math.max(2, Math.floor(b.h / 95) + 1);
      const postGeo = new THREE.CylinderGeometry(1.8, 2.0, h - 2, 8);
      const postMat = new THREE.MeshStandardMaterial({ color: 0x334155, metalness: 0.6, roughness: 0.35 });
      for (let ix = 0; ix < colsX; ix++) {
        for (let iz = 0; iz < colsZ; iz++) {
          const px = b.x + 10 + (colsX > 1 ? (ix / (colsX - 1)) * (b.w - 20) : (b.w - 20) / 2);
          const pz = b.y + 10 + (colsZ > 1 ? (iz / (colsZ - 1)) * (b.h - 20) : (b.h - 20) / 2);
          const post = new THREE.Mesh(postGeo, postMat);
          post.position.set(px - MAP_W / 2, h / 2, pz - MAP_D / 2);
          post.castShadow = true;
          group.add(post);
        }
      }
    } else if (z.poly) {
      // Tòa nhà 4T hình chữ L/đa giác
      const pts = z.poly.split(' ').map(p => p.split(',').map(Number));
      const shape = new THREE.Shape();
      pts.forEach(([px, py], idx) => {
        const sx = px - MAP_W / 2;
        const sy = -(py - MAP_D / 2);
        if (idx === 0) shape.moveTo(sx, sy);
        else shape.lineTo(sx, sy);
      });
      shape.closePath();

      const extrudeGeo = new THREE.ExtrudeGeometry(shape, { depth: h, bevelEnabled: false });
      const polyMesh = new THREE.Mesh(extrudeGeo, [topMat, wallMat]);
      polyMesh.rotation.x = -Math.PI / 2;
      polyMesh.position.y = 2;
      registerMesh(polyMesh, true);

      const capGeo = new THREE.ExtrudeGeometry(shape, { depth: 6, bevelEnabled: false });
      const capMesh = new THREE.Mesh(capGeo, accentMat);
      capMesh.rotation.x = -Math.PI / 2;
      capMesh.position.y = h + 2;
      registerMesh(capMesh, false);
    } else {
      // Bệ móng (Plinth)
      const plinth = new THREE.Mesh(new THREE.BoxGeometry(b.w + 10, 6, b.h + 10), roofMat);
      plinth.position.set(bx, 3.5, bz);
      registerMesh(plinth, false);

      // Khối thân tòa nhà chính
      const bodyGeo = new THREE.BoxGeometry(b.w, h, b.h);
      const bodyMesh = new THREE.Mesh(bodyGeo, [wallMat, wallMat, topMat, topMat, wallMat, wallMat]);
      bodyMesh.position.set(bx, h / 2 + 5, bz);
      registerMesh(bodyMesh, true);

      // Viền mái (Parapet / Cornice)
      const cornice = new THREE.Mesh(new THREE.BoxGeometry(b.w + 7, 7, b.h + 7), accentMat);
      cornice.position.set(bx, h + 7, bz);
      registerMesh(cornice, false);

      // Kiến trúc đặc trưng theo từng loại công trình
      if (z.arch === 'tower') {
        // Tòa nhà 15T biểu tượng QNU: Khối đế + Tháp kính + Mái kỹ thuật + Ăng-ten + Đèn chớp đỏ
        const podium = new THREE.Mesh(new THREE.BoxGeometry(b.w + 22, 34, b.h + 22), topMat);
        podium.position.set(bx, 18, bz);
        registerMesh(podium, false);

        const crown1 = new THREE.Mesh(new THREE.BoxGeometry(b.w * 0.72, 24, b.h * 0.72), topMat);
        crown1.position.set(bx, h + 22, bz);
        registerMesh(crown1, true);

        const crown2 = new THREE.Mesh(new THREE.BoxGeometry(b.w * 0.44, 18, b.h * 0.44), accentMat);
        crown2.position.set(bx, h + 42, bz);
        registerMesh(crown2, false);

        const spire = new THREE.Mesh(
          new THREE.CylinderGeometry(1.6, 4.2, 48, 8),
          new THREE.MeshStandardMaterial({ color: 0xe2e8f0, metalness: 0.75, roughness: 0.2 })
        );
        spire.position.set(bx, h + 74, bz);
        group.add(spire);

        const beacon = new THREE.Mesh(
          new THREE.SphereGeometry(4.5, 10, 10),
          new THREE.MeshStandardMaterial({ color: 0xff2d2d, emissive: 0xff0000, emissiveIntensity: 1.4 })
        );
        beacon.position.set(bx, h + 99, bz);
        beacon.userData.isBeacon = true;
        group.add(beacon);
      } else if (z.arch === 'sports') {
        // Tòa nhà Thể chất: Mái vòm cong kiến trúc (Barrel Vault)
        const radius = b.h * 0.46;
        const vaultGeo = new THREE.CylinderGeometry(radius, radius, b.w - 6, 20, 1, false, 0, Math.PI);
        const vault = new THREE.Mesh(vaultGeo, topMat);
        vault.rotation.z = Math.PI / 2;
        vault.rotation.y = Math.PI / 2;
        vault.scale.set(1, 1, 0.45);
        vault.position.set(bx, h + 10, bz);
        registerMesh(vault, false);
      } else if (z.arch === 'library') {
        // Thư viện trường: Giếng trời kính (Skylight) trên mái
        const skylight = new THREE.Mesh(
          new THREE.BoxGeometry(b.w * 0.56, 16, b.h * 0.56),
          new THREE.MeshStandardMaterial({ color: 0x38bdf8, roughness: 0.15, metalness: 0.4, transparent: true, opacity: 0.88 })
        );
        skylight.position.set(bx, h + 16, bz);
        registerMesh(skylight, true);
      } else if (z.arch === 'hall') {
        // Hội trường A & B: Mái giật cấp + Sảnh đón cột trụ
        const stageCap = new THREE.Mesh(new THREE.BoxGeometry(b.w * 0.72, 16, b.h * 0.65), topMat);
        stageCap.position.set(bx, h + 16, bz);
        registerMesh(stageCap, false);

        const canopy = new THREE.Mesh(new THREE.BoxGeometry(b.w * 0.5, 5, 22), accentMat);
        canopy.position.set(bx, 22, bz + b.h / 2 + 10);
        group.add(canopy);
      } else if (z.arch === 'dorm') {
        // Ký túc xá: Cụm bồn nước inox trên sân thượng + tum cầu thang
        const pent = new THREE.Mesh(new THREE.BoxGeometry(b.w * 0.4, 14, b.h * 0.25), topMat);
        pent.position.set(bx, h + 15, bz - b.h * 0.15);
        registerMesh(pent, false);

        const tankMat = new THREE.MeshStandardMaterial({ color: 0xcbd5e1, metalness: 0.85, roughness: 0.2 });
        for (let k = -1; k <= 1; k++) {
          const tank = new THREE.Mesh(new THREE.CylinderGeometry(7, 7, 14, 12), tankMat);
          tank.position.set(bx + k * 20, h + 16, bz + b.h * 0.22);
          group.add(tank);
        }
      } else if (z.arch === 'lab') {
        // Khu thực hành: Cụm điều hòa / HVAC trên mái
        const hvacMat = new THREE.MeshStandardMaterial({ color: 0x94a3b8, roughness: 0.55, metalness: 0.35 });
        const unit1 = new THREE.Mesh(new THREE.BoxGeometry(28, 12, 22), hvacMat);
        unit1.position.set(bx - b.w * 0.18, h + 14, bz);
        const unit2 = new THREE.Mesh(new THREE.BoxGeometry(22, 10, 18), hvacMat);
        unit2.position.set(bx + b.w * 0.18, h + 13, bz);
        group.add(unit1, unit2);
      } else if (z.arch === 'academic') {
        // Giảng đường lý thuyết: Tum mái + mái hiên sảnh
        const pent = new THREE.Mesh(new THREE.BoxGeometry(Math.min(b.w * 0.5, 64), 14, Math.min(b.h * 0.22, 64)), topMat);
        pent.position.set(bx, h + 15, bz);
        registerMesh(pent, false);
      } else if (z.arch === 'canteen') {
        // Căn tin: Mái dốc nhẹ
        const cap = new THREE.Mesh(new THREE.ConeGeometry(Math.min(b.w, b.h) * 0.62, 22, 4), accentMat);
        cap.rotation.y = Math.PI / 4;
        cap.position.set(bx, h + 19, bz);
        registerMesh(cap, false);
      }
    }

    // Vòng sóng Radar 3D cảnh báo sự cố (ẩn mặc định, bật khi tòa nhà có phiếu đang xử lý)
    const pulseRadius = Math.max(26, Math.min(b.w, b.h) * 0.34);
    const pulseMat = new THREE.MeshBasicMaterial({
      color: 0xef4444,
      transparent: true,
      opacity: 0.0,
      side: THREE.DoubleSide,
      depthWrite: false
    });
    const pulseRing = new THREE.Mesh(new THREE.RingGeometry(pulseRadius * 0.72, pulseRadius, 32), pulseMat);
    pulseRing.rotation.x = -Math.PI / 2;
    pulseRing.position.set(bx, h + (z.arch === 'tower' ? 56 : 20), bz);
    pulseRing.visible = false;
    group.add(pulseRing);
    pulseRings.push({ zoneId: z.id, mesh: pulseRing, mat: pulseMat });

    scene.add(group);

    // Nhãn HTML nổi tinh gọn theo phong cách bản đồ kiến trúc
    const labelEl = document.createElement('button');
    labelEl.type = 'button';
    labelEl.className = 'zone-label';
    labelEl.setAttribute('aria-label', 'Chọn khu vực ' + z.name.replace(/\n/g, ' '));
    labelEl.innerHTML = `<span class="lbl-dot" style="background:${t.stroke}"></span><span class="lbl-name">${escapeHtml(z.name)}</span>`;
    labelEl.addEventListener('click', e => {
      e.stopPropagation();
      openZone(z.id);
    });
    labelEl.addEventListener('mouseenter', () => setHoverZone(z.id, null));
    labelEl.addEventListener('mouseleave', () => setHoverZone(null, null));
    labelsBox.appendChild(labelEl);

    buildingRecords.set(z.id, {
      zone: z,
      group,
      hitMeshes,
      materials,
      edgeLines,
      edgeMat,
      targetY: 0,
      anchor3D: new THREE.Vector3(bx, h + (z.arch === 'tower' ? 92 : 24), bz),
      labelEl,
      pulseRing
    });
  });

  /* ---------- Dựng Cổng trường QNU 3D Kiến trúc Hiện đại ---------- */
  const gateRecords = [];
  const gatePillarMat = new THREE.MeshStandardMaterial({ color: 0xeae8e1, roughness: 0.72, metalness: 0.05 });
  const gateBeamMat   = new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.42, metalness: 0.3 });
  const gateLedMat    = new THREE.MeshStandardMaterial({ color: 0xfef3c7, emissive: 0xfbbf24, emissiveIntensity: 0.35 });

  GATES.forEach(gt => {
    const [gx, gy, gw, gh] = gt.rect;
    const cx = gx + gw / 2 - MAP_W / 2;
    const cz = gy + gh / 2 - MAP_D / 2;

    const gateGroup = new THREE.Group();
    const p1 = new THREE.Mesh(new THREE.BoxGeometry(18, 56, gh * 0.78), gatePillarMat);
    p1.position.set(cx - gw / 2 + 16, 28, cz);
    const p2 = p1.clone();
    p2.position.set(cx + gw / 2 - 16, 28, cz);

    const beam = new THREE.Mesh(new THREE.BoxGeometry(gw + 16, 15, gh * 0.92), gateBeamMat);
    beam.position.set(cx, 54, cz);

    const ledStrip = new THREE.Mesh(new THREE.BoxGeometry(gw + 6, 3, gh * 0.96), gateLedMat);
    ledStrip.position.set(cx, 46, cz);

    [p1, p2, beam].forEach(m => { m.castShadow = true; m.receiveShadow = true; gateGroup.add(m); });
    gateGroup.add(ledStrip);
    scene.add(gateGroup);

    const gLabel = document.createElement('div');
    gLabel.className = 'gate-label';
    gLabel.textContent = gt.name;
    labelsBox.appendChild(gLabel);

    gateRecords.push({
      anchor3D: new THREE.Vector3(cx, 72, cz),
      labelEl: gLabel
    });
  });

  /* ---------- Chuyển đổi Chế độ Thời gian (Sáng / Hoàng hôn / Đêm) ---------- */
  function setTheme(themeKey) {
    const th = skyThemes[themeKey] || skyThemes.day;
    currentTheme = themeKey;

    skyUniforms.topColor.value.setHex(th.top);
    skyUniforms.bottomColor.value.setHex(th.horizon);
    scene.fog.color.setHex(th.fog);
    scene.fog.density = th.fogDensity;

    hemiLight.color.setHex(th.hemiSky);
    hemiLight.groundColor.setHex(th.hemiGround);
    hemiLight.intensity = th.hemiInt;

    dirLight.color.setHex(th.sunColor);
    dirLight.intensity = th.sunInt;
    dirLight.position.set(...th.sunPos);

    fillLight.color.setHex(th.fillColor);
    fillLight.intensity = th.fillInt;

    facadeMaterials.forEach(m => { m.emissiveIntensity = th.winGlow; });
    lampBulbMats.forEach(m => { m.emissiveIntensity = th.lampGlow; });
    lampPoolMats.forEach(m => { m.opacity = th.lampPool ?? 0; });

    mapWrap.classList.toggle('is-night', themeKey === 'night');
    mapWrap.classList.toggle('is-sunset', themeKey === 'sunset');

    document.querySelectorAll('[data-theme]').forEach(btn => {
      btn.classList.toggle('active', btn.dataset.theme === themeKey);
    });
  }

  /* ---------- Hiệu ứng chuyển động Camera mượt mà & Presets ---------- */
  let camAnim = null;
  let isTopDown = false;

  function animateCameraTo(endPos, endTarget, duration = 700) {
    camAnim = {
      startPos: camera.position.clone(),
      endPos: endPos.clone(),
      startTarget: controls.target.clone(),
      endTarget: endTarget.clone(),
      startTime: performance.now(),
      duration
    };
  }

  function zoomByFactor(factor) {
    const offset = camera.position.clone().sub(controls.target);
    const currentDist = offset.length();
    const nextDist = THREE.MathUtils.clamp(currentDist * factor, controls.minDistance, controls.maxDistance);
    offset.setLength(nextDist);
    animateCameraTo(controls.target.clone().add(offset), controls.target.clone(), 240);
  }

  function resetView() {
    isTopDown = false;
    $('#btn-view-mode').textContent = '2D';
    $('#btn-view-mode').classList.remove('is-on');
    animateCameraTo(DEFAULT_POS, DEFAULT_TARGET, 650);
    setActivePresetBtn('overview');
  }

  function toggleViewMode() {
    isTopDown = !isTopDown;
    const btn = $('#btn-view-mode');
    btn.textContent = isTopDown ? '3D' : '2D';
    btn.classList.toggle('is-on', isTopDown);
    if (isTopDown) {
      animateCameraTo(new THREE.Vector3(0, 2250, 90), new THREE.Vector3(0, 0, 20), 650);
    } else {
      animateCameraTo(DEFAULT_POS, DEFAULT_TARGET, 650);
    }
  }

  function setActivePresetBtn(key) {
    document.querySelectorAll('[data-preset]').forEach(b => {
      b.classList.toggle('active', b.dataset.preset === key);
    });
  }

  function goToPreset(preset) {
    isTopDown = false;
    $('#btn-view-mode').textContent = '2D';
    $('#btn-view-mode').classList.remove('is-on');
    setActivePresetBtn(preset);
    if (preset === 'overview') {
      animateCameraTo(DEFAULT_POS, DEFAULT_TARGET, 700);
    } else if (preset === 'tower') {
      const rec = buildingRecords.get('15T');
      if (rec) {
        const t = new THREE.Vector3(rec.anchor3D.x, 120, rec.anchor3D.z);
        animateCameraTo(new THREE.Vector3(t.x + 360, 440, t.z + 520), t, 750);
      }
    } else if (preset === 'gate') {
      const t = new THREE.Vector3(0, 30, MAP_D / 2 - 60);
      animateCameraTo(new THREE.Vector3(-240, 320, MAP_D / 2 + 540), t, 750);
    }
  }

  function focusZone(zoneId) {
    const rec = buildingRecords.get(zoneId);
    if (!rec) return;
    const target = new THREE.Vector3(rec.anchor3D.x, rec.anchor3D.y * 0.45, rec.anchor3D.z);
    const pos = new THREE.Vector3(target.x + 280, Math.max(430, rec.anchor3D.y + 340), target.z + 500);
    animateCameraTo(pos, target, 700);
  }

  /* ---------- Raycasting: Hover & Click chọn tòa nhà 3D ---------- */
  const raycaster = new THREE.Raycaster();
  const pointer = new THREE.Vector2();
  let downX = 0, downY = 0, isPointerDown = false;

  function updatePointer(e) {
    const rect = renderer.domElement.getBoundingClientRect();
    pointer.x = ((e.clientX - rect.left) / rect.width) * 2 - 1;
    pointer.y = -((e.clientY - rect.top) / rect.height) * 2 + 1;
  }

  function setHoverZone(zoneId, clientEvent) {
    if (zoneId && hiddenTypes.has(ZONES.find(x => x.id === zoneId)?.type)) {
      zoneId = null;
    }
    if (hoveredZoneId !== zoneId) {
      hoveredZoneId = zoneId;
      mapWrap.classList.toggle('is-hovering', Boolean(zoneId));
      buildingRecords.forEach((rec, id) => {
        const isHov = id === hoveredZoneId;
        const isAct = currentZone?.id === id;
        rec.labelEl.classList.toggle('hovered', isHov);
        rec.targetY = isHov ? 7 : (isAct ? 5 : 0);
        rec.edgeMat.opacity = isHov || isAct ? 0.42 : 0.08;
      });
    }

    if (zoneId && clientEvent) {
      const z = buildingRecords.get(zoneId).zone;
      const cnt = reportsByZone[zoneId] || 0;
      const r = mapWrap.getBoundingClientRect();
      tooltip.innerHTML = `<b>${escapeHtml(z.name.replace(/\n/g, ' '))}</b>` +
        (cnt > 0 ? ` · <span style="color:#fca5a5">${cnt} phiếu liên quan</span>` : (window.CAMPUS_IS_STAFF ? ' · Nhấp để xem danh sách phiếu tại tòa nhà' : ' · Nhấp để chọn phòng &amp; gửi yêu cầu'));
      tooltip.style.left = (clientEvent.clientX - r.left) + 'px';
      tooltip.style.top = (clientEvent.clientY - r.top) + 'px';
      tooltip.hidden = false;
    } else {
      tooltip.hidden = true;
    }
  }

  renderer.domElement.addEventListener('pointerdown', e => {
    isPointerDown = true;
    downX = e.clientX;
    downY = e.clientY;
    camAnim = null;
    mapWrap.classList.add('is-grabbing');
  });

  window.addEventListener('pointerup', () => {
    isPointerDown = false;
    mapWrap.classList.remove('is-grabbing');
  });

  renderer.domElement.addEventListener('pointermove', e => {
    if (isPointerDown) {
      tooltip.hidden = true;
      return;
    }
    updatePointer(e);
    raycaster.setFromCamera(pointer, camera);
    const activeMeshes = pickableMeshes.filter(m => !hiddenTypes.has(buildingRecords.get(m.userData.zoneId)?.zone.type));
    const hits = raycaster.intersectObjects(activeMeshes, false);
    const hitId = hits.length ? hits[0].object.userData.zoneId : null;
    setHoverZone(hitId, e);
  });

  renderer.domElement.addEventListener('pointerleave', () => setHoverZone(null, null));

  renderer.domElement.addEventListener('click', e => {
    const moved = Math.hypot(e.clientX - downX, e.clientY - downY);
    if (moved > 6) return;
    updatePointer(e);
    raycaster.setFromCamera(pointer, camera);
    const activeMeshes = pickableMeshes.filter(m => !hiddenTypes.has(buildingRecords.get(m.userData.zoneId)?.zone.type));
    const hits = raycaster.intersectObjects(activeMeshes, false);
    if (hits.length) {
      const id = hits[0].object.userData.zoneId;
      focusZone(id);
      openZone(id);
    }
  });

  /* ---------- Cập nhật nhãn 2D & La bàn theo camera mỗi khung hình ---------- */
  const projVec = new THREE.Vector3();
  const compassNeedle = $('#compass-needle');
  let lastZoomPct = -1;

  function syncLabelsAndHUD() {
    const w = mapWrap.clientWidth;
    const h = mapWrap.clientHeight;
    const dist = camera.position.distanceTo(controls.target);

    const zoomPct = Math.round((DEFAULT_DIST / dist) * 100);
    if (zoomPct !== lastZoomPct) {
      lastZoomPct = zoomPct;
      const zl = $('#zoom-level');
      if (zl) zl.textContent = zoomPct + '%';
    }

    if (compassNeedle) {
      const azim = Math.atan2(camera.position.x - controls.target.x, camera.position.z - controls.target.z);
      const deg = (azim * 180) / Math.PI;
      compassNeedle.style.transform = `rotate(${deg.toFixed(1)}deg)`;
    }

    const compactMode = dist > 2350;

    buildingRecords.forEach(rec => {
      const isDim = hiddenTypes.has(rec.zone.type);
      rec.labelEl.classList.toggle('dim', isDim);
      rec.labelEl.classList.toggle('compact', compactMode);

      projVec.copy(rec.anchor3D);
      projVec.y += rec.group.position.y;
      projVec.project(camera);

      if (projVec.z > 1 || projVec.x < -1.12 || projVec.x > 1.12 || projVec.y < -1.12 || projVec.y > 1.12) {
        rec.labelEl.style.display = 'none';
        return;
      }
      rec.labelEl.style.display = '';
      rec.labelEl.style.left = ((projVec.x * 0.5 + 0.5) * w).toFixed(1) + 'px';
      rec.labelEl.style.top = ((-projVec.y * 0.5 + 0.5) * h).toFixed(1) + 'px';
    });

    gateRecords.forEach(g => {
      projVec.copy(g.anchor3D);
      projVec.project(camera);
      if (projVec.z > 1 || dist > 2650) {
        g.labelEl.style.display = 'none';
        return;
      }
      g.labelEl.style.display = '';
      g.labelEl.style.left = ((projVec.x * 0.5 + 0.5) * w).toFixed(1) + 'px';
      g.labelEl.style.top = ((-projVec.y * 0.5 + 0.5) * h).toFixed(1) + 'px';
    });
  }

  /* ---------- Vòng lặp Render 60fps ---------- */
  function animate(now) {
    requestAnimationFrame(animate);

    if (camAnim) {
      const t = Math.min(1, (now - camAnim.startTime) / camAnim.duration);
      const ease = 1 - Math.pow(1 - t, 3);
      camera.position.lerpVectors(camAnim.startPos, camAnim.endPos, ease);
      controls.target.lerpVectors(camAnim.startTarget, camAnim.endTarget, ease);
      if (t >= 1) camAnim = null;
    }

    // Hover lift mượt mà cho các tòa nhà
    buildingRecords.forEach(rec => {
      rec.group.position.y += (rec.targetY - rec.group.position.y) * 0.16;
    });

    // Lá cờ tung bay nhẹ theo gió
    if (flagCloth) {
      flagCloth.rotation.y = Math.sin(now * 0.0032) * 0.09;
    }

    // Hiệu ứng sóng Radar 3D cho tòa nhà đang có sự cố
    const wave = (now * 0.0012) % 1;
    pulseRings.forEach(p => {
      if (p.mesh.visible) {
        const s = 0.85 + wave * 1.15;
        p.mesh.scale.set(s, s, 1);
        p.mat.opacity = (1 - wave) * 0.72;
      }
    });

    controls.update();
    renderer.render(scene, camera);
    syncLabelsAndHUD();
  }
  requestAnimationFrame(animate);

  /* ---------- Resize ---------- */
  const ro = new ResizeObserver(() => {
    const w = mapWrap.clientWidth;
    const h = mapWrap.clientHeight;
    if (!w || !h) return;
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    renderer.setSize(w, h);
  });
  ro.observe(mapWrap);

  return {
    zoomIn: () => zoomByFactor(0.78),
    zoomOut: () => zoomByFactor(1.28),
    resetView,
    toggleViewMode,
    goToPreset,
    setTheme,
    toggleAutoRotate: () => {
      controls.autoRotate = !controls.autoRotate;
      $('#btn-auto-rotate').classList.toggle('is-on', controls.autoRotate);
    },
    toggleLabels: () => {
      labelsBox.classList.toggle('labels-hidden');
      $('#btn-toggle-labels').classList.toggle('is-on', labelsBox.classList.contains('labels-hidden'));
    },
    focusZone,
    setActiveZone: (zoneId) => {
      buildingRecords.forEach((rec, id) => {
        const isAct = id === zoneId;
        rec.labelEl.classList.toggle('active', isAct);
        rec.targetY = isAct ? 5 : 0;
        rec.edgeMat.opacity = isAct ? 0.42 : 0.08;
      });
    },
    applyFilter: () => {
      buildingRecords.forEach(rec => {
        const isDim = hiddenTypes.has(rec.zone.type);
        rec.materials.forEach(m => { m.opacity = isDim ? 0.14 : 1; });
        rec.edgeMat.opacity = isDim ? 0.03 : 0.08;
      });
    },
    updateBadges: () => {
      buildingRecords.forEach((rec, id) => {
        const oldBadge = rec.labelEl.querySelector('.zone-badge');
        if (oldBadge) oldBadge.remove();
        const count = reportsByZone[id] || 0;
        rec.labelEl.classList.toggle('has-badge', count > 0);
        if (rec.pulseRing) rec.pulseRing.visible = count > 0;
        if (count > 0) {
          const badge = document.createElement('span');
          badge.className = 'zone-badge';
          badge.textContent = count > 99 ? '99+' : String(count);
          rec.labelEl.appendChild(badge);
        }
      });
    }
  };
}

/* =====================================================================
 * ENGINE 2: FALLBACK CANVAS 2.5D ISOMETRIC (KHI CHẠY OFFLINE KHÔNG CDN)
 * ===================================================================== */
function initFallbackIsoMap() {
  const canvas = document.createElement('canvas');
  container.innerHTML = '';
  container.appendChild(canvas);
  const ctx = canvas.getContext('2d');

  let scale = 0.42;
  let panX = 0;
  let panY = 30;
  let activeId = null;
  let dragging = false, startX = 0, startY = 0;

  function resize() {
    canvas.width = mapWrap.clientWidth * (window.devicePixelRatio || 1);
    canvas.height = mapWrap.clientHeight * (window.devicePixelRatio || 1);
    draw();
  }

  function toScreen(x, y, z = 0) {
    const cx = x - CAMPUS_SIZE.width / 2;
    const cy = y - CAMPUS_SIZE.depth / 2;
    const isoX = (cx - cy) * 0.68;
    const isoY = (cx + cy) * 0.36 - z;
    return [
      canvas.width / 2 + panX + isoX * scale,
      canvas.height / 2 + panY + isoY * scale
    ];
  }

  function draw() {
    const bgGrad = ctx.createLinearGradient(0, 0, 0, canvas.height);
    bgGrad.addColorStop(0, '#bae6fd');
    bgGrad.addColorStop(1, '#f0f9ff');
    ctx.fillStyle = bgGrad;
    ctx.fillRect(0, 0, canvas.width, canvas.height);

    const zl = $('#zoom-level');
    if (zl) zl.textContent = Math.round((scale / 0.42) * 100) + '%';

    // Nền sân khuôn viên xanh dịu
    const g00 = toScreen(0, 0, 0), g10 = toScreen(CAMPUS_SIZE.width, 0, 0);
    const g11 = toScreen(CAMPUS_SIZE.width, CAMPUS_SIZE.depth, 0), g01 = toScreen(0, CAMPUS_SIZE.depth, 0);
    ctx.beginPath();
    ctx.moveTo(...g00); ctx.lineTo(...g10); ctx.lineTo(...g11); ctx.lineTo(...g01);
    ctx.closePath();
    ctx.fillStyle = '#d1e7c9'; ctx.fill();
    ctx.strokeStyle = '#94a3b8'; ctx.lineWidth = 2; ctx.stroke();

    const sorted = [...ZONES].sort((a, b) => {
      const ba = bbox(a), bb = bbox(b);
      return (ba.cx + ba.cy) - (bb.cx + bb.cy);
    });

    sorted.forEach(z => {
      const b = bbox(z);
      const t = ZONE_TYPES[z.type];
      const h = getBuildingHeight(z);
      const dim = hiddenTypes.has(z.type);

      ctx.save();
      ctx.globalAlpha = dim ? 0.18 : 1;

      const p00 = toScreen(b.x, b.y, 0);
      const p10 = toScreen(b.x + b.w, b.y, 0);
      const p11 = toScreen(b.x + b.w, b.y + b.h, 0);
      const p01 = toScreen(b.x, b.y + b.h, 0);

      const t00 = toScreen(b.x, b.y, h);
      const t10 = toScreen(b.x + b.w, b.y, h);
      const t11 = toScreen(b.x + b.w, b.y + b.h, h);
      const t01 = toScreen(b.x, b.y + b.h, h);

      ctx.beginPath();
      ctx.moveTo(...p10); ctx.lineTo(...p11); ctx.lineTo(...t11); ctx.lineTo(...t10);
      ctx.closePath();
      ctx.fillStyle = t.roof; ctx.fill(); ctx.strokeStyle = t.stroke; ctx.stroke();

      ctx.beginPath();
      ctx.moveTo(...p01); ctx.lineTo(...p11); ctx.lineTo(...t11); ctx.lineTo(...t01);
      ctx.closePath();
      ctx.fillStyle = t.fill; ctx.fill(); ctx.stroke();

      ctx.beginPath();
      ctx.moveTo(...t00); ctx.lineTo(...t10); ctx.lineTo(...t11); ctx.lineTo(...t01);
      ctx.closePath();
      ctx.fillStyle = activeId === z.id ? '#bfdbfe' : t.top;
      ctx.fill();
      ctx.lineWidth = activeId === z.id ? 3 : 1.5;
      ctx.stroke();

      const [lx, ly] = toScreen(b.cx, b.cy, h + 12);
      ctx.fillStyle = '#0f172a';
      ctx.font = `bold ${Math.max(10, Math.round(13 * scale * 2.2))}px "Plus Jakarta Sans", sans-serif`;
      ctx.textAlign = 'center';
      ctx.fillText(z.name.replace(/\n/g, ' '), lx, ly);

      const cnt = reportsByZone[z.id];
      if (cnt > 0) {
        ctx.beginPath();
        ctx.arc(lx, ly - 18, 12, 0, Math.PI * 2);
        ctx.fillStyle = '#dc2626'; ctx.fill();
        ctx.fillStyle = '#fff';
        ctx.font = 'bold 11px sans-serif';
        ctx.fillText(cnt > 99 ? '99+' : String(cnt), lx, ly - 14);
      }
      ctx.restore();
    });
  }

  canvas.addEventListener('wheel', e => {
    e.preventDefault();
    scale = Math.min(1.6, Math.max(0.2, scale * (e.deltaY < 0 ? 1.12 : 0.88)));
    draw();
  }, { passive: false });

  canvas.addEventListener('pointerdown', e => {
    dragging = true; startX = e.clientX; startY = e.clientY;
  });
  window.addEventListener('pointerup', e => {
    if (!dragging) return;
    const moved = Math.hypot(e.clientX - startX, e.clientY - startY);
    dragging = false;
    if (moved < 6) {
      const rect = canvas.getBoundingClientRect();
      const dpr = window.devicePixelRatio || 1;
      const mx = (e.clientX - rect.left) * dpr;
      const my = (e.clientY - rect.top) * dpr;
      let hit = null;
      ZONES.forEach(z => {
        if (hiddenTypes.has(z.type)) return;
        const b = bbox(z);
        const [sx, sy] = toScreen(b.cx, b.cy, getBuildingHeight(z) / 2);
        if (Math.hypot(mx - sx, my - sy) < Math.max(b.w, b.h) * scale * 0.45) hit = z.id;
      });
      if (hit) openZone(hit);
    }
  });
  canvas.addEventListener('pointermove', e => {
    if (!dragging) return;
    const dpr = window.devicePixelRatio || 1;
    panX += (e.clientX - startX) * dpr;
    panY += (e.clientY - startY) * dpr;
    startX = e.clientX; startY = e.clientY;
    draw();
  });

  window.addEventListener('resize', resize);
  resize();

  return {
    zoomIn: () => { scale = Math.min(1.6, scale * 1.2); draw(); },
    zoomOut: () => { scale = Math.max(0.2, scale * 0.82); draw(); },
    resetView: () => { scale = 0.42; panX = 0; panY = 30; draw(); },
    toggleViewMode: () => toast('Chế độ offline đang hiển thị góc nhìn 2.5D Isometric.'),
    toggleAutoRotate: () => toast('Cần kết nối mạng để tải Three.js xoay 360°.'),
    toggleLabels: () => {},
    goToPreset: () => {},
    setTheme: () => toast('Chế độ ánh sáng 3D yêu cầu kết nối mạng để tải Three.js.'),
    focusZone: (id) => {
      const z = ZONES.find(x => x.id === id);
      if (!z) return;
      const b = bbox(z);
      scale = 0.72;
      const [sx, sy] = toScreen(b.cx, b.cy, 0);
      panX += canvas.width / 2 - sx;
      panY += canvas.height / 2 - sy;
      draw();
    },
    setActiveZone: (id) => { activeId = id; draw(); },
    applyFilter: draw,
    updateBadges: draw
  };
}

/* ---------- Cập nhật số liệu & huy hiệu đỏ ---------- */
function updateBadges() {
  if (mapController) mapController.updateBadges();
  const total = Object.values(reportsByZone).reduce((a, b) => a + b, 0);
  const zones = Object.keys(reportsByZone).length;
  ['#stat-total', '#hud-stat-total'].forEach(sel => {
    const el = $(sel);
    if (el) el.textContent = total;
  });
  ['#stat-zones', '#hud-stat-zones'].forEach(sel => {
    const el = $(sel);
    if (el) el.textContent = zones;
  });
}

/* ---------- Chú thích & Bộ lọc nhanh (Sidebar + Floating Pills) ---------- */
function syncFilterUI() {
  const ul = $('#legend');
  if (ul) {
    ul.querySelectorAll('li').forEach(li => {
      li.classList.toggle('off', hiddenTypes.has(li.dataset.type));
    });
  }
  const bar = $('#map-filter-bar');
  if (bar) {
    const allActive = hiddenTypes.size === 0;
    bar.querySelectorAll('.map-pill').forEach(btn => {
      const f = btn.dataset.filter;
      if (f === 'all') {
        btn.classList.toggle('active', allActive);
      } else {
        const isOnlyThis = !allActive && !hiddenTypes.has(f) && hiddenTypes.size === Object.keys(ZONE_TYPES).length - 1;
        btn.classList.toggle('active', isOnlyThis);
      }
    });
  }
}

function renderLegend() {
  const ul = $('#legend');
  if (ul) {
    ul.innerHTML = '';
    Object.entries(ZONE_TYPES).forEach(([key, t]) => {
      const li = document.createElement('li');
      li.dataset.type = key;
      li.innerHTML = `<i style="background:${t.fill};border-color:${t.stroke}"></i>${t.label}`;
      li.onclick = () => {
        hiddenTypes.has(key) ? hiddenTypes.delete(key) : hiddenTypes.add(key);
        syncFilterUI();
        if (mapController) mapController.applyFilter();
      };
      ul.appendChild(li);
    });
  }

  const btnShowAll = $('#btn-show-all');
  if (btnShowAll) {
    btnShowAll.onclick = () => {
      hiddenTypes.clear();
      syncFilterUI();
      if (mapController) mapController.applyFilter();
    };
  }

  const bar = $('#map-filter-bar');
  if (bar) {
    bar.querySelectorAll('.map-pill').forEach(btn => {
      btn.addEventListener('click', () => {
        const f = btn.dataset.filter;
        hiddenTypes.clear();
        if (f !== 'all') {
          Object.keys(ZONE_TYPES).forEach(k => {
            if (k !== f) hiddenTypes.add(k);
          });
        }
        syncFilterUI();
        if (mapController) mapController.applyFilter();
      });
    });
  }
}

/* ---------- Panel thông tin tòa nhà (Phân tách Vai trò: User vs Staff/Admin) ---------- */
const initBuildingActionPanel = (function() {
  const roomSelect = document.getElementById('panel-room-select');
  const bNameEl    = document.getElementById('panel-building-name');
  const bDescEl    = document.getElementById('panel-building-desc');
  const floorsEl   = document.getElementById('panel-floors');
  const roomCntEl  = document.getElementById('panel-room-count');
  const issueCntEl = document.getElementById('panel-issue-count');
  const optionBtns = document.querySelectorAll('.support-option-btn');
  const staffListEl = document.getElementById('panel-staff-list');
  const staffTabsEl = document.getElementById('staff-filter-tabs');
  let currentMaToaNha = '';
  let cachedStaffItems = [];
  let activeStaffKind = 'all';

  if (roomSelect && optionBtns.length) {
    optionBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        const target  = btn.getAttribute('data-target');
        const maPhong = roomSelect.value;
        const routeMap = {
          suco:   'index.php?c=suco&a=gui',
          timdo:  'index.php?c=tindang&a=dang',
          camera: 'index.php?c=yeucaucamera&a=gui'
        };
        let dest = routeMap[target] || 'index.php';
        if (currentMaToaNha) dest += `&toanha=${encodeURIComponent(currentMaToaNha)}`;
        if (maPhong)         dest += `&phong=${encodeURIComponent(maPhong)}`;

        if (!window.CAMPUS_AUTH) {
          window.location.href = 'index.php?c=auth&a=login&redirect=' + encodeURIComponent(dest);
        } else {
          window.location.href = dest;
        }
      });
    });
  }

  function renderStaffItems() {
    if (!staffListEl) return;
    const list = activeStaffKind === 'all'
      ? cachedStaffItems
      : cachedStaffItems.filter(it => it.kind === activeStaffKind);

    if (!list.length) {
      staffListEl.innerHTML = '<div class="staff-empty-box">Không có phiếu phản ánh / yêu cầu nào thuộc phạm vi của bạn tại tòa nhà này.</div>';
      return;
    }

    staffListEl.innerHTML = list.map(it => {
      const ico = svgIcon(it.kind === 'suco' ? 'wrench' : (it.kind === 'camera' ? 'video' : 'backpack'), '', 13);
      return `
        <a href="${escapeHtml(it.url)}" class="staff-item-card">
          <div class="staff-item-top">
            <span class="staff-kind-tag kind-${escapeHtml(it.kind)}">${ico} ${escapeHtml(it.kind_label)} #${it.id}</span>
            <span class="badge ${escapeHtml(it.status_cls)}">${escapeHtml(it.status_label)}</span>
          </div>
          <div class="staff-item-title">${escapeHtml(it.title)}</div>
          <div class="staff-item-meta">
            <span>${svgIcon('map-pin', '', 12)} Phòng ${escapeHtml(it.room)}</span>
            <span>${svgIcon('user', '', 12)} ${escapeHtml(it.sender)}</span>
            <span>${svgIcon('clock', '', 12)} ${escapeHtml(it.created_at)}</span>
          </div>
        </a>
      `;
    }).join('');
  }

  if (staffTabsEl) {
    staffTabsEl.querySelectorAll('.staff-tab').forEach(tab => {
      tab.addEventListener('click', () => {
        activeStaffKind = tab.dataset.kind || 'all';
        staffTabsEl.querySelectorAll('.staff-tab').forEach(t => t.classList.toggle('active', t === tab));
        renderStaffItems();
      });
    });
  }

  async function loadStaffItemsForZone(zoneKey) {
    if (!staffListEl) return;
    staffListEl.innerHTML = '<div class="staff-empty-box">Đang tải danh sách phiếu tại tòa nhà...</div>';
    cachedStaffItems = [];
    activeStaffKind = 'all';
    if (staffTabsEl) {
      staffTabsEl.querySelectorAll('.staff-tab').forEach(t => t.classList.toggle('active', t.dataset.kind === 'all'));
    }
    try {
      const res = await fetch(`${API_LIST}?zone=${encodeURIComponent(zoneKey)}`);
      const data = await res.json();
      if (data.success && Array.isArray(data.items)) {
        cachedStaffItems = data.items;
        if (issueCntEl) issueCntEl.textContent = String(cachedStaffItems.length);
      }
    } catch (_) {
      cachedStaffItems = [];
    }
    renderStaffItems();
  }

  return function populateBuildingPanel(zone) {
    const cleanName = String(zone.name || '').replace(/\n/g, ' ');
    const locations = window.CAMPUS_LOCATIONS || { toaNhas: [], phongs: [] };
    const matched = locations.toaNhas.find(
      t => t.KyHieu.toLowerCase() === String(zone.id || '').toLowerCase() ||
           t.TenToaNha.toLowerCase().includes(cleanName.toLowerCase())
    );

    currentMaToaNha = matched ? String(matched.MaToaNha) : '';
    if (bNameEl) bNameEl.textContent = matched ? `${matched.TenToaNha} (${matched.KyHieu})` : cleanName;
    if (bDescEl) bDescEl.textContent = matched?.MoTa || 'Khu vực thuộc khuôn viên Trường Đại học Quy Nhơn.';
    if (floorsEl) floorsEl.textContent = (matched?.SoTang || zone.floors || 1) + ' tầng';
    if (issueCntEl) issueCntEl.textContent = String(reportsByZone[zone.id] || 0);

    const rooms = matched
      ? locations.phongs.filter(p => String(p.MaToaNha) === currentMaToaNha)
      : [];
    if (roomCntEl) roomCntEl.textContent = String(rooms.length);

    if (roomSelect) {
      roomSelect.innerHTML = '<option value="">-- Chọn phòng học (tùy chọn) --</option>';
      rooms.forEach(r => {
        const opt = document.createElement('option');
        opt.value = r.MaPhong;
        opt.textContent = `Tầng ${r.Tang} - Phòng ${r.TenPhong}`;
        roomSelect.appendChild(opt);
      });
    }

    if (window.CAMPUS_IS_STAFF) {
      const zoneKey = matched?.KyHieu || zone.id;
      loadStaffItemsForZone(zoneKey);
    }
  };
})();

function openZone(id) {
  const z = ZONES.find(x => x.id === id);
  if (!z) return;
  currentZone = z;
  const t = ZONE_TYPES[z.type];

  if (mapController) mapController.setActiveZone(id);
  $('#panel-title').textContent = z.name.replace(/\n/g, ' ');
  const chip = $('#panel-type');
  chip.textContent = t.label;
  chip.style.background = t.fill;
  chip.style.borderColor = t.stroke;
  chip.style.color = t.stroke;

  initBuildingActionPanel(z);

  panel.classList.add('open');
  panel.setAttribute('aria-hidden', 'false');
  overlay.hidden = false;
}

function closePanel() {
  panel.classList.remove('open');
  panel.setAttribute('aria-hidden', 'true');
  overlay.hidden = true;
  if (mapController) mapController.setActiveZone(null);
  currentZone = null;
}

/* ---------- Tải số liệu sự cố theo từng khu vực ---------- */
async function loadCounts() {
  try {
    const res = await fetch(API_LIST);
    const data = await res.json();
    if (data.success) reportsByZone = data.counts || {};
  } catch (_) {
    reportsByZone = {};
    localReports.forEach(r => (reportsByZone[r.zone_id] = (reportsByZone[r.zone_id] || 0) + 1));
  }
  updateBadges();
}

/* ---------- Tìm kiếm khu vực ---------- */
function setupSearch() {
  const dl = $('#zone-list');
  const searchInput = $('#zone-search');
  if (!dl || !searchInput) return;

  ZONES.forEach(z => {
    const o = document.createElement('option');
    o.value = z.name.replace(/\n/g, ' ');
    dl.appendChild(o);
  });

  searchInput.addEventListener('change', e => {
    const v = e.target.value.trim().toLowerCase();
    const z = ZONES.find(z => z.name.replace(/\n/g, ' ').toLowerCase() === v)
           || ZONES.find(z => z.name.replace(/\n/g, ' ').toLowerCase().includes(v));
    if (z) {
      if (mapController) mapController.focusZone(z.id);
      openZone(z.id);
      e.target.value = '';
    }
  });
}

/* ---------- Khởi tạo ---------- */
if ($('#panel-close')) $('#panel-close').onclick = closePanel;
if (overlay) overlay.onclick = closePanel;

document.addEventListener('keydown', e => {
  if (e.key === 'Escape') closePanel();
  if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) return;
  if (e.key === '+' || e.key === '=') mapController?.zoomIn();
  if (e.key === '-' || e.key === '_') mapController?.zoomOut();
  if (e.key === '0') mapController?.resetView();
});

mapController = (window.THREE && THREE.OrbitControls) ? initThreeMap() : initFallbackIsoMap();

if ($('#btn-zoom-in'))       $('#btn-zoom-in').onclick       = () => mapController.zoomIn();
if ($('#btn-zoom-out'))      $('#btn-zoom-out').onclick      = () => mapController.zoomOut();
if ($('#btn-reset-view'))    $('#btn-reset-view').onclick    = () => mapController.resetView();
if ($('#btn-compass'))       $('#btn-compass').onclick       = () => mapController.resetView();
if ($('#btn-view-mode'))     $('#btn-view-mode').onclick     = () => mapController.toggleViewMode();
if ($('#btn-auto-rotate'))   $('#btn-auto-rotate').onclick   = () => mapController.toggleAutoRotate();
if ($('#btn-toggle-labels')) $('#btn-toggle-labels').onclick = () => mapController.toggleLabels();

document.querySelectorAll('[data-preset]').forEach(btn => {
  btn.addEventListener('click', () => mapController?.goToPreset(btn.dataset.preset));
});

document.querySelectorAll('[data-theme]').forEach(btn => {
  btn.addEventListener('click', () => mapController?.setTheme(btn.dataset.theme));
});

renderLegend();
setupSearch();
loadCounts();