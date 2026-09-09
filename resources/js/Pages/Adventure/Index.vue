<script setup>
import { ref, reactive, computed, onMounted, onUnmounted, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import * as THREE from 'three';

const props = defineProps({
    player: { type: Object, required: true },
    tower: { type: Object, required: true },
    town: { type: Object, required: true },
});

// ─── Game State ──────────────────────────────────────────────
const gameState = ref('EXPLORING'); // EXPLORING | FACILITY_DIALOG
const activeFacility = ref(null);
const showFloorSelect = ref(false);
const isMobile = ref(false);
const touchActive = reactive({ up: false, down: false, left: false, right: false });
const fps = ref(60);
const showMinimap = ref(true);

// ─── Three.js Core Refs ──────────────────────────────────────
const canvasContainer = ref(null);
let renderer, scene, camera, clock;
let animationFrameId = null;
let heroMesh, heroGroup;
let facilityMeshes = [];
let facilityLabels = [];
let groundPlane;
let particles = [];
let waterParticles = [];

// ─── Hero Position & Movement ────────────────────────────────
const heroPos = reactive({ x: 0, z: 2 });
const heroTargetPos = reactive({ x: 0, z: 2 });
const heroSpeed = 3.5;
const keysPressed = reactive({});
const heroFacing = ref('down');

// ─── Proximity Detection ────────────────────────────────────
const nearbyFacility = ref(null);
const INTERACT_RADIUS = 1.8;

// ─── Facility 3D Positions ──────────────────────────────────
const facilityPositions = {
    alchemist:  { x: -4.5, z: -1.5 },
    blacksmith: { x: 4.5, z: -1.5 },
    sanctuary:  { x: -4.5, z: 3.5 },
    gate:       { x: 0, z: -5 },
    fountain:   { x: 0, z: 0.8 },
};

// ─── Color Palette ──────────────────────────────────────────
const COLORS = {
    ground: 0x2d5a27,
    groundDark: 0x1e4a1a,
    cobble: 0x6b7280,
    cobbleDark: 0x4b5563,
    buildingWall: 0x8b6f47,
    buildingRoof: 0xb34747,
    forgeRoof: 0x4a4a5a,
    sanctuaryRoof: 0x3b82f6,
    gateStone: 0x6b7280,
    portalGlow: 0x8b5cf6,
    fountain: 0x94a3b8,
    water: 0x38bdf8,
    treeTrunk: 0x5c3d1e,
    treeLeaf: 0x22c55e,
    treeLeafDark: 0x15803d,
    fence: 0x92704a,
    heroBody: 0x6366f1,
    heroHead: 0xfbbf24,
    torchFlame: 0xfb923c,
    ambient: 0xc4b5fd,
    sunLight: 0xfff7ed,
};

// ─── Three.js Initialization ────────────────────────────────
function initThreeScene() {
    const container = canvasContainer.value;
    if (!container) return;

    const w = container.clientWidth;
    const h = container.clientHeight;

    // Renderer
    renderer = new THREE.WebGLRenderer({ antialias: true, alpha: false });
    renderer.setSize(w, h);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.1;
    container.appendChild(renderer.domElement);

    // Scene
    scene = new THREE.Scene();
    scene.background = new THREE.Color(0x0f172a);
    scene.fog = new THREE.FogExp2(0x1e293b, 0.035);

    // Isometric Camera
    const aspect = w / h;
    const frustum = 8;
    camera = new THREE.OrthographicCamera(
        -frustum * aspect, frustum * aspect,
        frustum, -frustum,
        0.1, 100
    );
    camera.position.set(12, 14, 12);
    camera.lookAt(0, 0, 0);

    // Clock
    clock = new THREE.Clock();

    // Lighting
    setupLighting();

    // Build the town
    buildGround();
    buildFacilities();
    buildDecorations();
    buildHero();
    buildParticles();
}

function setupLighting() {
    const ambientLight = new THREE.AmbientLight(COLORS.ambient, 0.6);
    scene.add(ambientLight);

    const sunLight = new THREE.DirectionalLight(COLORS.sunLight, 1.2);
    sunLight.position.set(8, 15, 5);
    sunLight.castShadow = true;
    sunLight.shadow.mapSize.width = 2048;
    sunLight.shadow.mapSize.height = 2048;
    sunLight.shadow.camera.near = 0.5;
    sunLight.shadow.camera.far = 50;
    sunLight.shadow.camera.left = -15;
    sunLight.shadow.camera.right = 15;
    sunLight.shadow.camera.top = 15;
    sunLight.shadow.camera.bottom = -15;
    sunLight.shadow.bias = -0.001;
    scene.add(sunLight);

    const hemisphereLight = new THREE.HemisphereLight(0x87ceeb, 0x362917, 0.3);
    scene.add(hemisphereLight);
}

// ─── Ground & Terrain ───────────────────────────────────────
function buildGround() {
    // Main grass plane
    const groundGeo = new THREE.PlaneGeometry(24, 20);
    const groundMat = new THREE.MeshLambertMaterial({ color: COLORS.ground });
    groundPlane = new THREE.Mesh(groundGeo, groundMat);
    groundPlane.rotation.x = -Math.PI / 2;
    groundPlane.position.y = -0.01;
    groundPlane.receiveShadow = true;
    scene.add(groundPlane);

    // Cobblestone paths (cross shape)
    const pathMat = new THREE.MeshLambertMaterial({ color: COLORS.cobble });
    const pathMatDark = new THREE.MeshLambertMaterial({ color: COLORS.cobbleDark });

    // Horizontal path
    const hPath = new THREE.Mesh(new THREE.PlaneGeometry(14, 1.6), pathMat);
    hPath.rotation.x = -Math.PI / 2;
    hPath.position.set(0, 0.01, 0.8);
    hPath.receiveShadow = true;
    scene.add(hPath);

    // Vertical path
    const vPath = new THREE.Mesh(new THREE.PlaneGeometry(1.6, 12), pathMat);
    vPath.rotation.x = -Math.PI / 2;
    vPath.position.set(0, 0.01, -1.2);
    vPath.receiveShadow = true;
    scene.add(vPath);

    // Path edges
    [hPath, vPath].forEach(p => {
        const edge = new THREE.Mesh(
            p.geometry.clone(),
            pathMatDark
        );
        edge.rotation.copy(p.rotation);
        edge.position.copy(p.position);
        edge.position.y = 0.005;
        edge.scale.set(1.08, 1.08, 1);
        scene.add(edge);
    });

    // Town boundary low wall
    const wallMat = new THREE.MeshLambertMaterial({ color: 0x78716c });
    const wallPositions = [
        { x: 0, z: -8, sx: 24, sz: 0.4 },  // North
        { x: 0, z: 7, sx: 24, sz: 0.4 },   // South
        { x: -12, z: -0.5, sx: 0.4, sz: 15 }, // West
        { x: 12, z: -0.5, sx: 0.4, sz: 15 },  // East
    ];
    wallPositions.forEach(wp => {
        const wall = new THREE.Mesh(
            new THREE.BoxGeometry(wp.sx, 0.5, wp.sz),
            wallMat
        );
        wall.position.set(wp.x, 0.25, wp.z);
        wall.castShadow = true;
        wall.receiveShadow = true;
        scene.add(wall);
    });
}

// ─── Building Construction Helpers ──────────────────────────
function createBuilding(x, z, config) {
    const group = new THREE.Group();
    group.position.set(x, 0, z);

    // Base/Foundation
    const baseMat = new THREE.MeshLambertMaterial({ color: config.wallColor || COLORS.buildingWall });
    const base = new THREE.Mesh(
        new THREE.BoxGeometry(config.width || 2.4, config.height || 1.6, config.depth || 2),
        baseMat
    );
    base.position.y = (config.height || 1.6) / 2;
    base.castShadow = true;
    base.receiveShadow = true;
    group.add(base);

    // Roof
    const roofMat = new THREE.MeshLambertMaterial({ color: config.roofColor || COLORS.buildingRoof });
    const roofH = config.roofHeight || 0.8;
    const roof = new THREE.Mesh(
        new THREE.ConeGeometry((config.width || 2.4) * 0.75, roofH, 4),
        roofMat
    );
    roof.position.y = (config.height || 1.6) + roofH / 2;
    roof.rotation.y = Math.PI / 4;
    roof.castShadow = true;
    group.add(roof);

    // Door
    const doorMat = new THREE.MeshLambertMaterial({ color: 0x5c3d1e });
    const door = new THREE.Mesh(
        new THREE.BoxGeometry(0.5, 0.8, 0.05),
        doorMat
    );
    door.position.set(0, 0.4, (config.depth || 2) / 2 + 0.03);
    group.add(door);

    // Sign/Icon light
    if (config.lightColor) {
        const pointLight = new THREE.PointLight(config.lightColor, 1.5, 4);
        pointLight.position.set(0, (config.height || 1.6) + 0.3, (config.depth || 2) / 2 + 0.5);
        group.add(pointLight);
    }

    scene.add(group);
    return group;
}

// ─── Facility Buildings ─────────────────────────────────────
function buildFacilities() {
    facilityMeshes = [];

    // Alchemist Shop — warm amber glow, chimney
    const alch = createBuilding(facilityPositions.alchemist.x, facilityPositions.alchemist.z, {
        wallColor: 0x7c6848,
        roofColor: 0xb34747,
        lightColor: 0xfb923c,
        width: 2.6, height: 1.8, depth: 2.2,
    });
    // Chimney
    const chimneyMat = new THREE.MeshLambertMaterial({ color: 0x57534e });
    const chimney = new THREE.Mesh(new THREE.BoxGeometry(0.4, 1.2, 0.4), chimneyMat);
    chimney.position.set(0.8, 2.8, -0.5);
    chimney.castShadow = true;
    alch.add(chimney);
    facilityMeshes.push({ id: 'alchemist', group: alch });

    // Blacksmith Forge — orange fire glow, anvil
    const forge = createBuilding(facilityPositions.blacksmith.x, facilityPositions.blacksmith.z, {
        wallColor: 0x57534e,
        roofColor: COLORS.forgeRoof,
        lightColor: 0xef4444,
        width: 2.8, height: 1.6, depth: 2.4,
    });
    // Anvil
    const anvilMat = new THREE.MeshLambertMaterial({ color: 0x374151 });
    const anvil = new THREE.Mesh(new THREE.BoxGeometry(0.5, 0.4, 0.3), anvilMat);
    anvil.position.set(-1.8, 0.2, 0.5);
    anvil.castShadow = true;
    forge.add(anvil);
    // Fire point light for forge
    const forgeFire = new THREE.PointLight(0xef4444, 2, 5);
    forgeFire.position.set(-1.5, 0.8, 0);
    forge.add(forgeFire);
    facilityMeshes.push({ id: 'blacksmith', group: forge });

    // LexiDex Sanctuary — cool blue crystal glow
    const sanctuary = createBuilding(facilityPositions.sanctuary.x, facilityPositions.sanctuary.z, {
        wallColor: 0xddd6fe,
        roofColor: COLORS.sanctuaryRoof,
        lightColor: 0x818cf8,
        width: 2.6, height: 2.0, depth: 2.2, roofHeight: 1.0,
    });
    // Crystal atop
    const crystalMat = new THREE.MeshPhongMaterial({
        color: 0x818cf8,
        emissive: 0x4338ca,
        emissiveIntensity: 0.6,
        transparent: true,
        opacity: 0.85,
        shininess: 100,
    });
    const crystal = new THREE.Mesh(
        new THREE.OctahedronGeometry(0.35),
        crystalMat
    );
    crystal.position.y = 3.5;
    crystal.name = 'sanctuary_crystal';
    sanctuary.add(crystal);
    facilityMeshes.push({ id: 'sanctuary', group: sanctuary });

    // Tower Gate — tall stone archway with portal vortex
    const gateGroup = new THREE.Group();
    gateGroup.position.set(facilityPositions.gate.x, 0, facilityPositions.gate.z);
    const pillarMat = new THREE.MeshLambertMaterial({ color: COLORS.gateStone });
    // Left pillar
    const leftPillar = new THREE.Mesh(new THREE.BoxGeometry(0.6, 3.5, 0.6), pillarMat);
    leftPillar.position.set(-1.2, 1.75, 0);
    leftPillar.castShadow = true;
    gateGroup.add(leftPillar);
    // Right pillar
    const rightPillar = leftPillar.clone();
    rightPillar.position.set(1.2, 1.75, 0);
    gateGroup.add(rightPillar);
    // Archway top
    const archTop = new THREE.Mesh(new THREE.BoxGeometry(3, 0.5, 0.6), pillarMat);
    archTop.position.set(0, 3.5, 0);
    archTop.castShadow = true;
    gateGroup.add(archTop);
    // Portal energy vortex
    const portalMat = new THREE.MeshPhongMaterial({
        color: COLORS.portalGlow,
        emissive: COLORS.portalGlow,
        emissiveIntensity: 0.8,
        transparent: true,
        opacity: 0.5,
    });
    const portal = new THREE.Mesh(
        new THREE.TorusGeometry(0.9, 0.15, 8, 24),
        portalMat
    );
    portal.position.set(0, 2, 0.05);
    portal.name = 'gate_portal';
    gateGroup.add(portal);
    // Portal glow light
    const portalLight = new THREE.PointLight(COLORS.portalGlow, 2, 5);
    portalLight.position.set(0, 2, 0.5);
    gateGroup.add(portalLight);
    scene.add(gateGroup);
    facilityMeshes.push({ id: 'gate', group: gateGroup });

    // Central Fountain
    const fountainGroup = new THREE.Group();
    fountainGroup.position.set(facilityPositions.fountain.x, 0, facilityPositions.fountain.z);
    const ftnMat = new THREE.MeshLambertMaterial({ color: COLORS.fountain });
    // Basin
    const basin = new THREE.Mesh(new THREE.CylinderGeometry(1.0, 1.2, 0.4, 16), ftnMat);
    basin.position.y = 0.2;
    basin.castShadow = true;
    fountainGroup.add(basin);
    // Water surface
    const waterMat = new THREE.MeshPhongMaterial({
        color: COLORS.water,
        emissive: 0x0ea5e9,
        emissiveIntensity: 0.2,
        transparent: true,
        opacity: 0.7,
    });
    const water = new THREE.Mesh(new THREE.CylinderGeometry(0.9, 0.9, 0.1, 16), waterMat);
    water.position.y = 0.4;
    water.name = 'fountain_water';
    fountainGroup.add(water);
    // Center column
    const column = new THREE.Mesh(new THREE.CylinderGeometry(0.15, 0.2, 1.2, 8), ftnMat);
    column.position.y = 0.9;
    column.castShadow = true;
    fountainGroup.add(column);
    // Top orb
    const orbMat = new THREE.MeshPhongMaterial({
        color: 0x38bdf8,
        emissive: 0x0284c7,
        emissiveIntensity: 0.4,
        transparent: true,
        opacity: 0.8,
    });
    const orb = new THREE.Mesh(new THREE.SphereGeometry(0.2, 12, 12), orbMat);
    orb.position.y = 1.6;
    orb.name = 'fountain_orb';
    fountainGroup.add(orb);
    scene.add(fountainGroup);
    facilityMeshes.push({ id: 'fountain', group: fountainGroup });
}

// ─── Decorations (Trees, Fences, Torches) ───────────────────
function buildDecorations() {
    const treeTrunkMat = new THREE.MeshLambertMaterial({ color: COLORS.treeTrunk });
    const treeLeafMat = new THREE.MeshLambertMaterial({ color: COLORS.treeLeaf });
    const treeLeafDarkMat = new THREE.MeshLambertMaterial({ color: COLORS.treeLeafDark });
    const fenceMat = new THREE.MeshLambertMaterial({ color: COLORS.fence });

    function addTree(x, z, scale = 1) {
        const treeGroup = new THREE.Group();
        treeGroup.position.set(x, 0, z);
        treeGroup.scale.setScalar(scale);
        const trunk = new THREE.Mesh(new THREE.CylinderGeometry(0.12, 0.18, 1.0, 6), treeTrunkMat);
        trunk.position.y = 0.5;
        trunk.castShadow = true;
        treeGroup.add(trunk);
        const leaves = new THREE.Mesh(new THREE.SphereGeometry(0.6, 8, 6), treeLeafMat);
        leaves.position.y = 1.3;
        leaves.castShadow = true;
        treeGroup.add(leaves);
        const leaves2 = new THREE.Mesh(new THREE.SphereGeometry(0.4, 8, 6), treeLeafDarkMat);
        leaves2.position.set(0.2, 1.6, 0.1);
        leaves2.castShadow = true;
        treeGroup.add(leaves2);
        scene.add(treeGroup);
    }

    // Scatter trees
    const treeSpots = [
        [-8, -4], [-9, 1], [-7, 5], [8, -4], [9, 1], [7, 5],
        [-3, 5.5], [3, 5.5], [-10, -6], [10, -6],
        [-6, -6], [6, -6], [-8, -1], [8, -1],
    ];
    treeSpots.forEach(([x, z]) => addTree(x, z, 0.8 + Math.random() * 0.5));

    // Fences along south
    for (let i = -8; i <= 8; i += 1.2) {
        if (Math.abs(i) < 2) continue;
        const post = new THREE.Mesh(new THREE.BoxGeometry(0.1, 0.6, 0.1), fenceMat);
        post.position.set(i, 0.3, 6.2);
        post.castShadow = true;
        scene.add(post);
        const rail = new THREE.Mesh(new THREE.BoxGeometry(1.2, 0.08, 0.06), fenceMat);
        rail.position.set(i + 0.6, 0.45, 6.2);
        scene.add(rail);
    }

    // Torch posts near gate
    const torchMat = new THREE.MeshLambertMaterial({ color: 0x78716c });
    [-2.5, 2.5].forEach(xOff => {
        const torch = new THREE.Mesh(new THREE.CylinderGeometry(0.08, 0.1, 1.5, 6), torchMat);
        torch.position.set(facilityPositions.gate.x + xOff, 0.75, facilityPositions.gate.z + 0.8);
        torch.castShadow = true;
        scene.add(torch);
        const flame = new THREE.PointLight(COLORS.torchFlame, 1.2, 3);
        flame.position.set(facilityPositions.gate.x + xOff, 1.6, facilityPositions.gate.z + 0.8);
        scene.add(flame);
    });
}

// ─── Hero Mesh ──────────────────────────────────────────────
function buildHero() {
    heroGroup = new THREE.Group();

    // Body
    const bodyMat = new THREE.MeshLambertMaterial({ color: COLORS.heroBody });
    const body = new THREE.Mesh(new THREE.BoxGeometry(0.5, 0.7, 0.4), bodyMat);
    body.position.y = 0.65;
    body.castShadow = true;
    heroGroup.add(body);

    // Head
    const headMat = new THREE.MeshLambertMaterial({ color: COLORS.heroHead });
    const head = new THREE.Mesh(new THREE.BoxGeometry(0.4, 0.4, 0.4), headMat);
    head.position.y = 1.2;
    head.castShadow = true;
    heroGroup.add(head);

    // Eyes
    const eyeMat = new THREE.MeshBasicMaterial({ color: 0x1e1b4b });
    const leftEye = new THREE.Mesh(new THREE.BoxGeometry(0.08, 0.08, 0.05), eyeMat);
    leftEye.position.set(-0.1, 1.25, 0.21);
    heroGroup.add(leftEye);
    const rightEye = leftEye.clone();
    rightEye.position.set(0.1, 1.25, 0.21);
    heroGroup.add(rightEye);

    // Cape
    const capeMat = new THREE.MeshLambertMaterial({ color: 0x7c3aed });
    const cape = new THREE.Mesh(new THREE.BoxGeometry(0.55, 0.5, 0.08), capeMat);
    cape.position.set(0, 0.6, -0.22);
    cape.name = 'hero_cape';
    heroGroup.add(cape);

    // Feet
    const feetMat = new THREE.MeshLambertMaterial({ color: 0x44403c });
    const leftFoot = new THREE.Mesh(new THREE.BoxGeometry(0.18, 0.2, 0.25), feetMat);
    leftFoot.position.set(-0.12, 0.1, 0.05);
    leftFoot.name = 'hero_left_foot';
    heroGroup.add(leftFoot);
    const rightFoot = leftFoot.clone();
    rightFoot.position.set(0.12, 0.1, 0.05);
    rightFoot.name = 'hero_right_foot';
    heroGroup.add(rightFoot);

    // Shadow circle
    const shadowMat = new THREE.MeshBasicMaterial({
        color: 0x000000,
        transparent: true,
        opacity: 0.2,
    });
    const shadow = new THREE.Mesh(new THREE.CircleGeometry(0.3, 12), shadowMat);
    shadow.rotation.x = -Math.PI / 2;
    shadow.position.y = 0.02;
    heroGroup.add(shadow);

    heroGroup.position.set(heroPos.x, 0, heroPos.z);
    scene.add(heroGroup);
    heroMesh = heroGroup;
}

// ─── Particle Systems ───────────────────────────────────────
function buildParticles() {
    // Chimney smoke particles for Alchemist
    const smokeGeo = new THREE.SphereGeometry(0.08, 6, 6);
    const smokeMat = new THREE.MeshBasicMaterial({
        color: 0x9ca3af,
        transparent: true,
        opacity: 0.4,
    });
    for (let i = 0; i < 8; i++) {
        const smoke = new THREE.Mesh(smokeGeo, smokeMat.clone());
        smoke.position.set(
            facilityPositions.alchemist.x + 0.8,
            2.8 + i * 0.3,
            facilityPositions.alchemist.z - 0.5
        );
        smoke.userData = {
            type: 'smoke',
            baseY: 2.8,
            speed: 0.3 + Math.random() * 0.4,
            offset: Math.random() * Math.PI * 2,
        };
        scene.add(smoke);
        particles.push(smoke);
    }

    // Water spray particles for fountain
    const waterGeo = new THREE.SphereGeometry(0.04, 6, 6);
    const waterSprayMat = new THREE.MeshBasicMaterial({
        color: 0x38bdf8,
        transparent: true,
        opacity: 0.6,
    });
    for (let i = 0; i < 12; i++) {
        const drop = new THREE.Mesh(waterGeo, waterSprayMat.clone());
        drop.position.set(
            facilityPositions.fountain.x,
            1.6,
            facilityPositions.fountain.z
        );
        drop.userData = {
            type: 'water',
            angle: (i / 12) * Math.PI * 2,
            speed: 0.8 + Math.random() * 0.5,
            phase: Math.random() * Math.PI * 2,
        };
        scene.add(drop);
        waterParticles.push(drop);
    }
}

// ─── Animation Loop ─────────────────────────────────────────
let lastFpsTime = 0;
let frameCount = 0;

function animate() {
    animationFrameId = requestAnimationFrame(animate);
    const delta = clock.getDelta();
    const elapsed = clock.getElapsedTime();

    // FPS counter
    frameCount++;
    if (elapsed - lastFpsTime >= 1) {
        fps.value = frameCount;
        frameCount = 0;
        lastFpsTime = elapsed;
    }

    updateHeroMovement(delta);
    updateCamera();
    updateProximity();
    animateWorld(elapsed, delta);

    renderer.render(scene, camera);
}

// ─── Hero Movement ──────────────────────────────────────────
function updateHeroMovement(delta) {
    if (gameState.value !== 'EXPLORING') return;

    let dx = 0, dz = 0;

    if (keysPressed['w'] || keysPressed['arrowup'] || touchActive.up) dz -= 1;
    if (keysPressed['s'] || keysPressed['arrowdown'] || touchActive.down) dz += 1;
    if (keysPressed['a'] || keysPressed['arrowleft'] || touchActive.left) dx -= 1;
    if (keysPressed['d'] || keysPressed['arrowright'] || touchActive.right) dx += 1;

    if (dx !== 0 || dz !== 0) {
        const len = Math.sqrt(dx * dx + dz * dz);
        dx /= len;
        dz /= len;

        const newX = heroPos.x + dx * heroSpeed * delta;
        const newZ = heroPos.z + dz * heroSpeed * delta;

        // Boundary clamp
        heroPos.x = Math.max(-11, Math.min(11, newX));
        heroPos.z = Math.max(-7, Math.min(6.5, newZ));

        // Determine facing direction
        if (Math.abs(dx) > Math.abs(dz)) {
            heroFacing.value = dx > 0 ? 'right' : 'left';
        } else {
            heroFacing.value = dz > 0 ? 'down' : 'up';
        }
    }

    // Smooth lerp hero mesh to position
    if (heroGroup) {
        heroGroup.position.x += (heroPos.x - heroGroup.position.x) * 0.15;
        heroGroup.position.z += (heroPos.z - heroGroup.position.z) * 0.15;

        // Idle bobbing
        heroGroup.position.y = Math.sin(clock.getElapsedTime() * 2.5) * 0.04;

        // Face direction
        const isMoving = (dx !== 0 || dz !== 0);
        let targetRotY = 0;
        if (heroFacing.value === 'left') targetRotY = Math.PI / 2;
        else if (heroFacing.value === 'right') targetRotY = -Math.PI / 2;
        else if (heroFacing.value === 'up') targetRotY = Math.PI;
        heroGroup.rotation.y += (targetRotY - heroGroup.rotation.y) * 0.12;

        // Walk animation — bob feet
        if (isMoving) {
            const walkPhase = clock.getElapsedTime() * 8;
            heroGroup.children.forEach(child => {
                if (child.name === 'hero_left_foot') child.position.y = 0.1 + Math.sin(walkPhase) * 0.06;
                if (child.name === 'hero_right_foot') child.position.y = 0.1 + Math.sin(walkPhase + Math.PI) * 0.06;
                if (child.name === 'hero_cape') child.rotation.x = Math.sin(walkPhase * 0.5) * 0.15;
            });
        }
    }

    var dx2 = 0, dz2 = 0; // re-check for animation
}

// ─── Camera Follow ──────────────────────────────────────────
function updateCamera() {
    if (!camera || !heroGroup) return;
    const targetX = heroGroup.position.x + 12;
    const targetZ = heroGroup.position.z + 12;
    camera.position.x += (targetX - camera.position.x) * 0.05;
    camera.position.z += (targetZ - camera.position.z) * 0.05;
    camera.lookAt(heroGroup.position.x, 0, heroGroup.position.z);
}

// ─── Proximity Check ────────────────────────────────────────
function updateProximity() {
    let nearest = null;
    let nearestDist = Infinity;

    for (const fm of facilityMeshes) {
        if (fm.id === 'fountain') continue;
        const fp = facilityPositions[fm.id];
        if (!fp) continue;
        const dist = Math.sqrt(
            (heroPos.x - fp.x) ** 2 + (heroPos.z - fp.z) ** 2
        );
        if (dist < INTERACT_RADIUS && dist < nearestDist) {
            nearest = fm.id;
            nearestDist = dist;
        }
    }
    nearbyFacility.value = nearest;
}

// ─── Animate World Elements ─────────────────────────────────
function animateWorld(elapsed, delta) {
    // Smoke particles
    particles.forEach(p => {
        if (p.userData.type === 'smoke') {
            const d = p.userData;
            p.position.y += d.speed * delta;
            p.position.x = facilityPositions.alchemist.x + 0.8 + Math.sin(elapsed * 2 + d.offset) * 0.15;
            p.material.opacity = Math.max(0, 0.4 - (p.position.y - d.baseY) * 0.08);
            if (p.position.y > d.baseY + 4) {
                p.position.y = d.baseY;
                p.material.opacity = 0.4;
            }
        }
    });

    // Water particles
    waterParticles.forEach(p => {
        const d = p.userData;
        const t = (elapsed * d.speed + d.phase) % (Math.PI * 2);
        const r = 0.15 + Math.sin(t) * 0.4;
        p.position.x = facilityPositions.fountain.x + Math.cos(d.angle + elapsed * 0.5) * r;
        p.position.z = facilityPositions.fountain.z + Math.sin(d.angle + elapsed * 0.5) * r;
        p.position.y = 1.6 + Math.sin(t) * 0.5 * Math.max(0, Math.sin(t));
        p.material.opacity = 0.6 * Math.max(0.1, Math.sin(t));
    });

    // Rotate portal torus
    facilityMeshes.forEach(fm => {
        if (fm.id === 'gate') {
            fm.group.traverse(child => {
                if (child.name === 'gate_portal') {
                    child.rotation.z = elapsed * 1.5;
                    child.rotation.x = Math.sin(elapsed * 0.7) * 0.3;
                }
            });
        }
        // Sanctuary crystal spin
        if (fm.id === 'sanctuary') {
            fm.group.traverse(child => {
                if (child.name === 'sanctuary_crystal') {
                    child.rotation.y = elapsed * 1.2;
                    child.position.y = 3.5 + Math.sin(elapsed * 2) * 0.15;
                }
            });
        }
        // Fountain orb pulse
        if (fm.id === 'fountain') {
            fm.group.traverse(child => {
                if (child.name === 'fountain_orb') {
                    const s = 1 + Math.sin(elapsed * 3) * 0.1;
                    child.scale.set(s, s, s);
                }
                if (child.name === 'fountain_water') {
                    child.material.opacity = 0.5 + Math.sin(elapsed * 2) * 0.2;
                }
            });
        }
    });
}

// ─── Input Handlers ─────────────────────────────────────────
function onKeyDown(e) {
    keysPressed[e.key.toLowerCase()] = true;

    // Interact
    if ((e.key === ' ' || e.key === 'e' || e.key === 'Enter') && nearbyFacility.value) {
        e.preventDefault();
        openFacilityDialog(nearbyFacility.value);
    }
    // Close dialog
    if (e.key === 'Escape') {
        closeFacilityDialog();
    }
}

function onKeyUp(e) {
    keysPressed[e.key.toLowerCase()] = false;
}

function onResize() {
    if (!renderer || !camera || !canvasContainer.value) return;
    const w = canvasContainer.value.clientWidth;
    const h = canvasContainer.value.clientHeight;
    const aspect = w / h;
    const frustum = 8;
    camera.left = -frustum * aspect;
    camera.right = frustum * aspect;
    camera.top = frustum;
    camera.bottom = -frustum;
    camera.updateProjectionMatrix();
    renderer.setSize(w, h);

    isMobile.value = w < 768;
}

// ─── Facility Dialog ────────────────────────────────────────
function openFacilityDialog(facilityId) {
    const facility = props.town.facilities.find(f => f.id === facilityId);
    if (!facility && facilityId !== 'gate') return;
    if (facilityId === 'gate') {
        showFloorSelect.value = true;
        gameState.value = 'FACILITY_DIALOG';
        return;
    }
    activeFacility.value = facility;
    gameState.value = 'FACILITY_DIALOG';
}

function closeFacilityDialog() {
    activeFacility.value = null;
    showFloorSelect.value = false;
    gameState.value = 'EXPLORING';
}

function enterDungeon(floor) {
    router.visit(route('adventure.enter-floor', { floor }));
}

// ─── Mobile D-Pad ───────────────────────────────────────────
function startTouch(dir) { touchActive[dir] = true; }
function endTouch(dir) { touchActive[dir] = false; }
function endAllTouch() {
    touchActive.up = false;
    touchActive.down = false;
    touchActive.left = false;
    touchActive.right = false;
}

// ─── Computed ───────────────────────────────────────────────
const hpPercent = computed(() => Math.round((props.player.hp / props.player.max_hp) * 100));
const hpColor = computed(() => {
    if (hpPercent.value > 60) return 'from-emerald-400 to-emerald-600';
    if (hpPercent.value > 30) return 'from-amber-400 to-amber-600';
    return 'from-red-400 to-red-600';
});

const facilityIconMap = {
    alchemist: '🧪',
    blacksmith: '⚒️',
    sanctuary: '📚',
    gate: '🚪',
};

const nearbyFacilityData = computed(() => {
    if (!nearbyFacility.value) return null;
    if (nearbyFacility.value === 'gate') {
        return { id: 'gate', name: 'Gerbang Menara', icon: '🚪', tagline: 'Tekan E / Spasi untuk masuk' };
    }
    const f = props.town.facilities.find(f => f.id === nearbyFacility.value);
    return f || null;
});

// ─── Lifecycle ──────────────────────────────────────────────
onMounted(() => {
    isMobile.value = window.innerWidth < 768;
    initThreeScene();
    animate();
    window.addEventListener('keydown', onKeyDown);
    window.addEventListener('keyup', onKeyUp);
    window.addEventListener('resize', onResize);
});

onUnmounted(() => {
    if (animationFrameId) cancelAnimationFrame(animationFrameId);
    window.removeEventListener('keydown', onKeyDown);
    window.removeEventListener('keyup', onKeyUp);
    window.removeEventListener('resize', onResize);
    if (renderer) {
        renderer.dispose();
        renderer.forceContextLoss();
    }
    // Cleanup particles
    particles.forEach(p => { if (p.geometry) p.geometry.dispose(); });
    waterParticles.forEach(p => { if (p.geometry) p.geometry.dispose(); });
});
</script>

<template>
    <Head title="Vocab Adventure: Tower of Words" />

    <div class="adventure-root">
        <!-- 3D Canvas -->
        <div ref="canvasContainer" class="adventure-canvas"></div>

        <!-- ═══════════ HUD LAYER ═══════════ -->

        <!-- Top-Left: Player Stats HUD -->
        <div class="hud hud-player">
            <div class="hud-player-avatar">
                <span class="hud-avatar-icon">🧙</span>
            </div>
            <div class="hud-player-info">
                <div class="hud-player-name">{{ player.name }}</div>
                <div class="hud-player-level">Lv. {{ player.level }}</div>
                <!-- HP Bar -->
                <div class="hud-hp-bar-container">
                    <div class="hud-hp-bar-bg">
                        <div
                            class="hud-hp-bar-fill"
                            :class="hpColor"
                            :style="{ width: hpPercent + '%' }"
                        ></div>
                    </div>
                    <span class="hud-hp-text">{{ player.hp }}/{{ player.max_hp }}</span>
                </div>
            </div>
            <div class="hud-stats-row">
                <span class="hud-stat" title="Attack">⚔️ {{ player.atk }}</span>
                <span class="hud-stat" title="Defense">🛡️ {{ player.def }}</span>
                <span class="hud-stat" title="Koin">🪙 {{ player.coins }}</span>
            </div>
        </div>

        <!-- Top-Right: Floor Badge & Quick Nav -->
        <div class="hud hud-floor">
            <div class="hud-floor-badge">
                <span class="hud-floor-icon">🏰</span>
                <div>
                    <div class="hud-floor-label">{{ town.name }}</div>
                    <div class="hud-floor-sub">Lantai {{ tower.current_floor }} · Kota Aman</div>
                </div>
            </div>
            <Link
                :href="route('dashboard')"
                class="hud-back-btn"
                title="Kembali ke Dashboard"
            >
                ← Keluar
            </Link>
        </div>

        <!-- Bottom-Left: Quick Inventory Slots -->
        <div class="hud hud-inventory">
            <div
                v-for="slot in player.quick_slots"
                :key="slot.id"
                class="hud-inv-slot"
                :title="slot.name + ' — ' + slot.effect"
            >
                <span class="hud-inv-icon">{{ slot.icon }}</span>
                <span class="hud-inv-count">×{{ slot.count }}</span>
            </div>
        </div>

        <!-- Bottom-Right: Active Buffs -->
        <div class="hud hud-buffs" v-if="player.active_buffs.length">
            <div
                v-for="buff in player.active_buffs"
                :key="buff.code"
                class="hud-buff"
                :title="buff.name + ' — ' + buff.desc"
            >
                <span>{{ buff.icon }}</span>
                <span class="hud-buff-name">{{ buff.name }}</span>
            </div>
        </div>

        <!-- ═══════════ PROXIMITY PROMPT ═══════════ -->
        <Transition name="prompt-fade">
            <div v-if="nearbyFacilityData && gameState === 'EXPLORING'" class="hud-proximity-prompt">
                <span class="prompt-icon">{{ nearbyFacilityData.icon }}</span>
                <div class="prompt-text">
                    <div class="prompt-name">{{ nearbyFacilityData.name }}</div>
                    <div class="prompt-hint">
                        {{ isMobile ? 'Ketuk tombol ✋' : 'Tekan E / Spasi' }} untuk interaksi
                    </div>
                </div>
                <button
                    v-if="isMobile"
                    class="prompt-action-btn"
                    @touchstart.prevent="openFacilityDialog(nearbyFacility)"
                >
                    ✋
                </button>
            </div>
        </Transition>

        <!-- ═══════════ MOBILE D-PAD ═══════════ -->
        <div v-if="isMobile" class="hud-dpad">
            <button
                class="dpad-btn dpad-up"
                @touchstart.prevent="startTouch('up')"
                @touchend.prevent="endTouch('up')"
                @touchcancel.prevent="endAllTouch"
            >▲</button>
            <button
                class="dpad-btn dpad-left"
                @touchstart.prevent="startTouch('left')"
                @touchend.prevent="endTouch('left')"
                @touchcancel.prevent="endAllTouch"
            >◀</button>
            <button
                class="dpad-btn dpad-center"
                @touchstart.prevent="nearbyFacility && openFacilityDialog(nearbyFacility)"
            >
                {{ nearbyFacility ? '✋' : '●' }}
            </button>
            <button
                class="dpad-btn dpad-right"
                @touchstart.prevent="startTouch('right')"
                @touchend.prevent="endTouch('right')"
                @touchcancel.prevent="endAllTouch"
            >▶</button>
            <button
                class="dpad-btn dpad-down"
                @touchstart.prevent="startTouch('down')"
                @touchend.prevent="endTouch('down')"
                @touchcancel.prevent="endAllTouch"
            >▼</button>
        </div>

        <!-- ═══════════ FACILITY DIALOG MODAL ═══════════ -->
        <Transition name="modal-fade">
            <div v-if="activeFacility" class="facility-modal-overlay" @click.self="closeFacilityDialog">
                <div class="facility-modal">
                    <!-- Header -->
                    <div class="facility-modal-header">
                        <span class="facility-modal-icon">{{ activeFacility.icon }}</span>
                        <div>
                            <h2 class="facility-modal-title">{{ activeFacility.name }}</h2>
                            <p class="facility-modal-npc">NPC: {{ activeFacility.npc_name }}</p>
                        </div>
                        <button class="facility-modal-close" @click="closeFacilityDialog">✕</button>
                    </div>

                    <!-- Tagline -->
                    <p class="facility-modal-tagline">{{ activeFacility.tagline }}</p>
                    <p class="facility-modal-desc">{{ activeFacility.description }}</p>

                    <!-- Alchemist Items -->
                    <div v-if="activeFacility.items" class="facility-items-grid">
                        <div v-for="item in activeFacility.items" :key="item.id" class="facility-item-card">
                            <span class="facility-item-icon">{{ item.icon }}</span>
                            <div class="facility-item-info">
                                <div class="facility-item-name">{{ item.name }}</div>
                                <div class="facility-item-effect">{{ item.effect }}</div>
                            </div>
                            <button class="facility-item-buy">
                                🪙 {{ item.price }}
                            </button>
                        </div>
                    </div>

                    <!-- Blacksmith Upgrades -->
                    <div v-if="activeFacility.upgrades" class="facility-items-grid">
                        <div v-for="upgrade in activeFacility.upgrades" :key="upgrade.id" class="facility-item-card">
                            <span class="facility-item-icon">{{ upgrade.id === 'weapon' ? '⚔️' : '🛡️' }}</span>
                            <div class="facility-item-info">
                                <div class="facility-item-name">{{ upgrade.name }}</div>
                                <div class="facility-item-effect">Level {{ upgrade.current_level }} · {{ upgrade.stat }}</div>
                            </div>
                            <button class="facility-item-buy">
                                🪙 {{ upgrade.cost }}
                            </button>
                        </div>
                    </div>

                    <!-- Sanctuary Buff -->
                    <div v-if="activeFacility.buff_offered" class="facility-buff-card">
                        <span class="facility-buff-icon">{{ activeFacility.buff_offered.icon }}</span>
                        <div>
                            <div class="facility-buff-name">{{ activeFacility.buff_offered.name }}</div>
                            <div class="facility-buff-effect">{{ activeFacility.buff_offered.effect }}</div>
                        </div>
                        <button class="facility-buff-activate">Aktifkan</button>
                    </div>

                    <!-- Close -->
                    <button class="facility-modal-close-bottom" @click="closeFacilityDialog">
                        Tutup
                    </button>
                </div>
            </div>
        </Transition>

        <!-- ═══════════ FLOOR SELECT MODAL ═══════════ -->
        <Transition name="modal-fade">
            <div v-if="showFloorSelect" class="facility-modal-overlay" @click.self="closeFacilityDialog">
                <div class="facility-modal floor-select-modal">
                    <div class="facility-modal-header">
                        <span class="facility-modal-icon">🚪</span>
                        <div>
                            <h2 class="facility-modal-title">Gerbang Menara 100 Lantai</h2>
                            <p class="facility-modal-npc">NPC: Gatekeeper Vael</p>
                        </div>
                        <button class="facility-modal-close" @click="closeFacilityDialog">✕</button>
                    </div>
                    <p class="facility-modal-tagline">Pilih lantai dungeon tujuan ekspedisimu.</p>

                    <div class="floor-checkpoints-grid">
                        <button
                            v-for="cp in tower.checkpoints"
                            :key="cp.floor"
                            class="floor-checkpoint-card"
                            :class="{ 'floor-locked': !cp.is_unlocked, 'floor-unlocked': cp.is_unlocked }"
                            :disabled="!cp.is_unlocked"
                            @click="cp.is_unlocked && enterDungeon(cp.floor)"
                        >
                            <div class="floor-cp-floor">Lantai {{ cp.floor }}</div>
                            <div class="floor-cp-name">{{ cp.name }}</div>
                            <div class="floor-cp-cefr">{{ cp.cefr }} · {{ cp.camps }} Camp</div>
                            <div v-if="!cp.is_unlocked" class="floor-cp-lock">🔒</div>
                            <div v-else class="floor-cp-go">Ekspedisi →</div>
                        </button>
                    </div>

                    <button class="facility-modal-close-bottom" @click="closeFacilityDialog">
                        Kembali
                    </button>
                </div>
            </div>
        </Transition>

        <!-- ═══════════ FPS COUNTER (dev) ═══════════ -->
        <div class="hud-fps">{{ fps }} FPS</div>
    </div>
</template>

<style scoped>
/* ═══════════ ROOT ═══════════ */
.adventure-root {
    position: fixed;
    inset: 0;
    overflow: hidden;
    background: #0f172a;
    font-family: 'Inter', 'Segoe UI', system-ui, sans-serif;
    color: #e2e8f0;
    user-select: none;
    -webkit-user-select: none;
}

.adventure-canvas {
    position: absolute;
    inset: 0;
    z-index: 0;
}

/* ═══════════ HUD BASE ═══════════ */
.hud {
    position: absolute;
    z-index: 10;
    background: rgba(15, 23, 42, 0.82);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    border: 1px solid rgba(148, 163, 184, 0.15);
    border-radius: 14px;
    padding: 10px 14px;
    box-shadow: 0 4px 24px rgba(0, 0, 0, 0.5), inset 0 1px 0 rgba(255,255,255,0.05);
}

/* ─── Player HUD (Top Left) ─── */
.hud-player {
    top: 14px;
    left: 14px;
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 260px;
    flex-wrap: wrap;
}

.hud-player-avatar {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    flex-shrink: 0;
    box-shadow: 0 0 12px rgba(99,102,241,0.4);
}

.hud-player-info {
    flex: 1;
    min-width: 120px;
}

.hud-player-name {
    font-weight: 700;
    font-size: 13px;
    color: #f8fafc;
    line-height: 1.2;
}

.hud-player-level {
    font-size: 11px;
    color: #a5b4fc;
    font-weight: 600;
}

.hud-hp-bar-container {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-top: 4px;
}

.hud-hp-bar-bg {
    flex: 1;
    height: 8px;
    border-radius: 4px;
    background: rgba(30, 41, 59, 0.8);
    overflow: hidden;
    border: 1px solid rgba(100,116,139,0.2);
}

.hud-hp-bar-fill {
    height: 100%;
    border-radius: 4px;
    background: linear-gradient(90deg, var(--tw-gradient-stops));
    transition: width 0.4s ease;
    box-shadow: 0 0 6px rgba(52,211,153,0.3);
}

.hud-hp-text {
    font-size: 10px;
    color: #94a3b8;
    font-weight: 600;
    min-width: 50px;
    text-align: right;
}

.hud-stats-row {
    display: flex;
    gap: 8px;
    width: 100%;
    padding-top: 6px;
    border-top: 1px solid rgba(100,116,139,0.12);
    margin-top: 4px;
}

.hud-stat {
    font-size: 11px;
    font-weight: 600;
    color: #cbd5e1;
}

/* ─── Floor Badge (Top Right) ─── */
.hud-floor {
    top: 14px;
    right: 14px;
    display: flex;
    align-items: center;
    gap: 12px;
}

.hud-floor-badge {
    display: flex;
    align-items: center;
    gap: 8px;
}

.hud-floor-icon {
    font-size: 22px;
}

.hud-floor-label {
    font-weight: 700;
    font-size: 13px;
    color: #fbbf24;
}

.hud-floor-sub {
    font-size: 10px;
    color: #94a3b8;
}

.hud-back-btn {
    font-size: 11px;
    font-weight: 600;
    color: #94a3b8;
    padding: 5px 10px;
    border-radius: 8px;
    background: rgba(51, 65, 85, 0.5);
    border: 1px solid rgba(100,116,139,0.2);
    cursor: pointer;
    transition: all 0.2s;
    text-decoration: none;
}
.hud-back-btn:hover {
    color: #f8fafc;
    background: rgba(71, 85, 105, 0.6);
}

/* ─── Quick Inventory (Bottom Left) ─── */
.hud-inventory {
    bottom: 14px;
    left: 14px;
    display: flex;
    gap: 6px;
    padding: 8px 10px;
}

.hud-inv-slot {
    width: 48px;
    height: 48px;
    border-radius: 10px;
    background: rgba(30, 41, 59, 0.7);
    border: 1px solid rgba(100,116,139,0.2);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 1px;
    cursor: pointer;
    transition: all 0.2s;
}
.hud-inv-slot:hover {
    border-color: rgba(129,140,248,0.5);
    background: rgba(49, 46, 129, 0.3);
    transform: translateY(-2px);
}

.hud-inv-icon {
    font-size: 18px;
}

.hud-inv-count {
    font-size: 9px;
    font-weight: 700;
    color: #94a3b8;
}

/* ─── Active Buffs (Bottom Right) ─── */
.hud-buffs {
    bottom: 14px;
    right: 14px;
    display: flex;
    gap: 8px;
    padding: 8px 12px;
}

.hud-buff {
    display: flex;
    align-items: center;
    gap: 4px;
    padding: 4px 8px;
    border-radius: 8px;
    background: rgba(49, 46, 129, 0.3);
    border: 1px solid rgba(129,140,248,0.2);
    font-size: 11px;
}

.hud-buff-name {
    font-weight: 600;
    color: #c4b5fd;
    font-size: 10px;
}

/* ─── FPS Counter ─── */
.hud-fps {
    position: absolute;
    bottom: 14px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 10;
    font-size: 10px;
    font-weight: 600;
    color: rgba(148,163,184,0.4);
    font-family: monospace;
}

/* ═══════════ PROXIMITY PROMPT ═══════════ */
.hud-proximity-prompt {
    position: absolute;
    bottom: 90px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 15;
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 18px;
    background: rgba(15, 23, 42, 0.88);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    border: 1px solid rgba(129,140,248,0.3);
    border-radius: 14px;
    box-shadow: 0 4px 20px rgba(99,102,241,0.2), 0 0 40px rgba(99,102,241,0.1);
    animation: prompt-pulse 2s ease-in-out infinite;
}

@keyframes prompt-pulse {
    0%, 100% { box-shadow: 0 4px 20px rgba(99,102,241,0.2), 0 0 40px rgba(99,102,241,0.1); }
    50% { box-shadow: 0 4px 20px rgba(99,102,241,0.4), 0 0 60px rgba(99,102,241,0.2); }
}

.prompt-icon {
    font-size: 26px;
}

.prompt-name {
    font-weight: 700;
    font-size: 13px;
    color: #f8fafc;
}

.prompt-hint {
    font-size: 10px;
    color: #a5b4fc;
    font-weight: 500;
}

.prompt-action-btn {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    border: none;
    font-size: 18px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* ═══════════ MOBILE D-PAD ═══════════ */
.hud-dpad {
    position: absolute;
    bottom: 30px;
    left: 30px;
    z-index: 20;
    display: grid;
    grid-template-columns: 52px 52px 52px;
    grid-template-rows: 52px 52px 52px;
    gap: 4px;
}

.dpad-btn {
    width: 52px;
    height: 52px;
    border-radius: 12px;
    background: rgba(15, 23, 42, 0.75);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(148,163,184,0.2);
    color: #e2e8f0;
    font-size: 16px;
    font-weight: 700;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    -webkit-tap-highlight-color: transparent;
    touch-action: manipulation;
}
.dpad-btn:active {
    background: rgba(99,102,241,0.4);
    border-color: rgba(129,140,248,0.5);
}

.dpad-up { grid-column: 2; grid-row: 1; }
.dpad-left { grid-column: 1; grid-row: 2; }
.dpad-center { grid-column: 2; grid-row: 2; background: rgba(99,102,241,0.2); border-color: rgba(129,140,248,0.3); }
.dpad-right { grid-column: 3; grid-row: 2; }
.dpad-down { grid-column: 2; grid-row: 3; }

/* ═══════════ FACILITY MODAL ═══════════ */
.facility-modal-overlay {
    position: fixed;
    inset: 0;
    z-index: 50;
    background: rgba(0, 0, 0, 0.6);
    backdrop-filter: blur(4px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
}

.facility-modal {
    width: 100%;
    max-width: 440px;
    max-height: 85vh;
    overflow-y: auto;
    background: rgba(15, 23, 42, 0.95);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border: 1px solid rgba(148,163,184,0.15);
    border-radius: 20px;
    padding: 20px;
    box-shadow: 0 8px 40px rgba(0,0,0,0.5), 0 0 60px rgba(99,102,241,0.1);
}

.facility-modal-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 12px;
}

.facility-modal-icon {
    font-size: 32px;
    width: 50px;
    height: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(99,102,241,0.15);
    border-radius: 14px;
    flex-shrink: 0;
}

.facility-modal-title {
    font-size: 18px;
    font-weight: 800;
    color: #f8fafc;
    margin: 0;
}

.facility-modal-npc {
    font-size: 11px;
    color: #a5b4fc;
    font-weight: 500;
    margin: 0;
}

.facility-modal-close {
    margin-left: auto;
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: rgba(51,65,85,0.5);
    border: 1px solid rgba(100,116,139,0.2);
    color: #94a3b8;
    font-size: 14px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
}
.facility-modal-close:hover {
    background: rgba(239,68,68,0.2);
    color: #fca5a5;
}

.facility-modal-tagline {
    font-size: 13px;
    font-weight: 600;
    color: #fbbf24;
    margin: 0 0 4px 0;
}

.facility-modal-desc {
    font-size: 12px;
    color: #94a3b8;
    margin: 0 0 16px 0;
    line-height: 1.5;
}

/* ─── Items Grid ─── */
.facility-items-grid {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-bottom: 14px;
}

.facility-item-card {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    background: rgba(30, 41, 59, 0.6);
    border: 1px solid rgba(100,116,139,0.12);
    border-radius: 12px;
    transition: all 0.2s;
}
.facility-item-card:hover {
    border-color: rgba(129,140,248,0.3);
    background: rgba(49, 46, 129, 0.15);
}

.facility-item-icon {
    font-size: 24px;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(15,23,42,0.5);
    border-radius: 10px;
    flex-shrink: 0;
}

.facility-item-info {
    flex: 1;
}

.facility-item-name {
    font-weight: 700;
    font-size: 12px;
    color: #f1f5f9;
}

.facility-item-effect {
    font-size: 10px;
    color: #94a3b8;
    margin-top: 2px;
}

.facility-item-buy {
    padding: 6px 12px;
    border-radius: 8px;
    background: linear-gradient(135deg, #d97706, #b45309);
    border: none;
    color: #fff;
    font-weight: 700;
    font-size: 11px;
    cursor: pointer;
    transition: all 0.2s;
    white-space: nowrap;
}
.facility-item-buy:hover {
    transform: scale(1.05);
    box-shadow: 0 0 12px rgba(217,119,6,0.4);
}

/* ─── Sanctuary Buff Card ─── */
.facility-buff-card {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 14px 16px;
    background: linear-gradient(135deg, rgba(49,46,129,0.3), rgba(88,28,135,0.2));
    border: 1px solid rgba(167,139,250,0.25);
    border-radius: 14px;
    margin-bottom: 14px;
}

.facility-buff-icon {
    font-size: 28px;
}

.facility-buff-name {
    font-weight: 700;
    font-size: 14px;
    color: #c4b5fd;
}

.facility-buff-effect {
    font-size: 11px;
    color: #a5b4fc;
    margin-top: 2px;
}

.facility-buff-activate {
    margin-left: auto;
    padding: 8px 16px;
    border-radius: 10px;
    background: linear-gradient(135deg, #7c3aed, #6d28d9);
    border: none;
    color: #fff;
    font-weight: 700;
    font-size: 12px;
    cursor: pointer;
    transition: all 0.2s;
}
.facility-buff-activate:hover {
    transform: scale(1.05);
    box-shadow: 0 0 16px rgba(124,58,237,0.5);
}

/* ─── Modal Close Bottom ─── */
.facility-modal-close-bottom {
    width: 100%;
    padding: 10px;
    border-radius: 10px;
    background: rgba(51, 65, 85, 0.4);
    border: 1px solid rgba(100,116,139,0.15);
    color: #94a3b8;
    font-weight: 600;
    font-size: 12px;
    cursor: pointer;
    transition: all 0.2s;
}
.facility-modal-close-bottom:hover {
    background: rgba(71, 85, 105, 0.5);
    color: #f8fafc;
}

/* ═══════════ FLOOR SELECT ═══════════ */
.floor-select-modal {
    max-width: 520px;
}

.floor-checkpoints-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 8px;
    margin-bottom: 14px;
}

.floor-checkpoint-card {
    position: relative;
    padding: 12px;
    border-radius: 12px;
    border: 1px solid rgba(100,116,139,0.12);
    background: rgba(30, 41, 59, 0.5);
    text-align: left;
    cursor: pointer;
    transition: all 0.2s;
    color: #e2e8f0;
}

.floor-unlocked:hover {
    border-color: rgba(129,140,248,0.4);
    background: rgba(49, 46, 129, 0.2);
    transform: translateY(-2px);
    box-shadow: 0 4px 16px rgba(99,102,241,0.2);
}

.floor-locked {
    opacity: 0.45;
    cursor: not-allowed;
}

.floor-cp-floor {
    font-weight: 800;
    font-size: 13px;
    color: #fbbf24;
}

.floor-cp-name {
    font-weight: 600;
    font-size: 12px;
    color: #f1f5f9;
    margin-top: 2px;
}

.floor-cp-cefr {
    font-size: 10px;
    color: #94a3b8;
    margin-top: 4px;
}

.floor-cp-lock {
    position: absolute;
    top: 10px;
    right: 10px;
    font-size: 16px;
}

.floor-cp-go {
    margin-top: 6px;
    font-size: 11px;
    font-weight: 700;
    color: #a5b4fc;
}

/* ═══════════ TRANSITIONS ═══════════ */
.prompt-fade-enter-active,
.prompt-fade-leave-active {
    transition: all 0.3s ease;
}
.prompt-fade-enter-from,
.prompt-fade-leave-to {
    opacity: 0;
    transform: translateX(-50%) translateY(10px);
}

.modal-fade-enter-active,
.modal-fade-leave-active {
    transition: all 0.25s ease;
}
.modal-fade-enter-from,
.modal-fade-leave-to {
    opacity: 0;
}
.modal-fade-enter-from .facility-modal,
.modal-fade-leave-to .facility-modal {
    transform: scale(0.95) translateY(10px);
}

/* ═══════════ RESPONSIVE ═══════════ */
@media (max-width: 640px) {
    .hud-player { min-width: 200px; padding: 8px 10px; }
    .hud-player-avatar { width: 36px; height: 36px; font-size: 18px; }
    .hud-player-name { font-size: 12px; }
    .hud-stats-row { gap: 6px; }
    .hud-stat { font-size: 10px; }
    .hud-floor { padding: 8px 10px; }
    .hud-floor-icon { font-size: 18px; }
    .hud-floor-label { font-size: 12px; }
    .hud-inventory { bottom: 180px; }
    .hud-inv-slot { width: 42px; height: 42px; }
    .hud-buffs { bottom: 180px; }
    .hud-proximity-prompt { bottom: 200px; }
    .floor-checkpoints-grid { grid-template-columns: 1fr; }
}
</style>
