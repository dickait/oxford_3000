<script setup>
import { ref, reactive, computed, onMounted, onUnmounted, watch, nextTick } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import * as THREE from 'three';

const props = defineProps({
    floor: { type: Number, required: true },
    cefr: { type: String, required: true },
    player: { type: Object, required: true },
    camps: { type: Array, required: true },
    boss: { type: Object, required: true },
    words: { type: Array, required: true },
    totalCamps: { type: Number, required: true },
});

// ─── Game State Machine ─────────────────────────────────────
// EXPLORING → BATTLING → CAMP_CLEARED → EXPLORING → ... → BOSS_GATE → BATTLING_BOSS → VICTORY / DEFEAT
const gameState = ref('EXPLORING');
const isMobile = ref(false);

// ─── Player State (mutable copy) ────────────────────────────
const playerHp = ref(props.player.hp);
const playerMaxHp = ref(props.player.max_hp);
const playerCoins = ref(props.player.coins);
const playerAtk = ref(props.player.atk);
const playerDef = ref(props.player.def);
const quickSlots = ref(JSON.parse(JSON.stringify(props.player.quick_slots)));
const hasBossKey = ref(false);

// ─── Dungeon Map State ──────────────────────────────────────
const campStates = ref(props.camps.map(c => ({ ...c })));
const activeCampIndex = ref(-1);

// ─── Word Queue ─────────────────────────────────────────────
const wordQueue = ref([...props.words]);
const currentWordIndex = ref(0);
const currentWord = computed(() => wordQueue.value[currentWordIndex.value] || null);

// ─── Combat State ───────────────────────────────────────────
const monsterHp = ref(0);
const monsterMaxHp = ref(0);
const monsterAtk = ref(0);
const monsterName = ref('');
const monsterAtbProgress = ref(0);
const monsterAtbInterval = ref(8);
const isBossFight = ref(false);
const combatLog = ref([]);
const typedInput = ref('');
const spellInputRef = ref(null);
const isGuarding = ref(false);
const combatStartTime = ref(0);
const isMonsterAttacking = ref(false);
const isHeroAttacking = ref(false);
const showDamageFloat = ref(false);
const damageFloatText = ref('');
const damageFloatType = ref('hero');
const screenShake = ref(false);

// ─── ATB Timer ──────────────────────────────────────────────
let atbTimerInterval = null;

// ─── Victory/Defeat Overlay ─────────────────────────────────
const showVictoryOverlay = ref(false);
const showDefeatOverlay = ref(false);
const victoryLoot = reactive({ coins: 0, xp: 0 });
const defeatedWords = ref([]);

// ─── Three.js ───────────────────────────────────────────────
const canvasContainer = ref(null);
let renderer, scene, camera, clock;
let animationFrameId = null;
let heroGroup;
const heroPos = reactive({ x: 0, z: 5 });
const heroSpeed = 3.5;
const keysPressed = reactive({});
const heroFacing = ref('up');
const touchActive = reactive({ up: false, down: false, left: false, right: false });
const nearbyObject = ref(null);
const INTERACT_RADIUS = 2.0;
let torchLights = [];
let campMeshGroups = [];
let bossGateMesh = null;
let campfireMesh = null;
let chestMesh = null;
const fps = ref(60);

// ─── Dungeon Object Positions ───────────────────────────────
const dungeonLayout = computed(() => {
    const cc = props.totalCamps;
    const positions = {
        campfire: { x: 3, z: -1 },
        chest: { x: -4, z: 1 },
        bossGate: { x: 0, z: -8 },
        camps: [],
    };
    const campSlots = [
        { x: -4, z: -4 }, { x: 4, z: -4 },
        { x: -5, z: 0 }, { x: 5, z: 0 },
        { x: -4, z: 3 }, { x: 4, z: 3 },
        { x: -2, z: -6 }, { x: 2, z: -6 },
    ];
    for (let i = 0; i < cc; i++) {
        positions.camps.push(campSlots[i % campSlots.length]);
    }
    return positions;
});

// ─── Colors ─────────────────────────────────────────────────
const COLORS = {
    dungeonFloor: 0x374151,
    dungeonFloorDark: 0x1f2937,
    wall: 0x4b5563,
    wallDark: 0x374151,
    campTent: 0x92400e,
    campTentCleared: 0x065f46,
    campfire: 0xfb923c,
    chest: 0xd97706,
    chestOpen: 0x78716c,
    bossGateLocked: 0x6b7280,
    bossGateOpen: 0x7c3aed,
    heroBody: 0x6366f1,
    heroHead: 0xfbbf24,
    torchFlame: 0xfb923c,
    monsterSlime: 0x22c55e,
    monsterBat: 0x6b21a8,
    monsterRat: 0x78716c,
    monsterBeetle: 0x92400e,
};

const monsterColors = {
    Slime: 0x22c55e, Bat: 0x6b21a8, Rat: 0x78716c, Beetle: 0x92400e,
    Wolf: 0x6b7280, Spider: 0x1f2937, Snake: 0x15803d, Imp: 0xdc2626,
    Goblin: 0x4d7c0f, Skeleton: 0xd6d3d1, Wraith: 0x6366f1, Troll: 0x365314,
    Golem: 0x78716c, Drake: 0xb91c1c, Shade: 0x312e81, Chimera: 0xb45309,
    Fiend: 0x7f1d1d, Lich: 0x4338ca, Wyvern: 0x0f766e, Revenant: 0x581c87,
};

// ═══════════════════════════════════════════════════════════
// THREE.JS SCENE
// ═══════════════════════════════════════════════════════════
function initScene() {
    const container = canvasContainer.value;
    if (!container) return;
    const w = container.clientWidth;
    const h = container.clientHeight;

    renderer = new THREE.WebGLRenderer({ antialias: true });
    renderer.setSize(w, h);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 0.8;
    container.appendChild(renderer.domElement);

    scene = new THREE.Scene();
    scene.background = new THREE.Color(0x0a0a0a);
    scene.fog = new THREE.FogExp2(0x111827, 0.06);

    const aspect = w / h;
    const frustum = 8;
    camera = new THREE.OrthographicCamera(
        -frustum * aspect, frustum * aspect, frustum, -frustum, 0.1, 100
    );
    camera.position.set(12, 14, 12);
    camera.lookAt(0, 0, 0);

    clock = new THREE.Clock();

    setupDungeonLighting();
    buildDungeonFloor();
    buildDungeonWalls();
    buildCamps();
    buildCampfire();
    buildChest();
    buildBossGate();
    buildTorches();
    buildHero();
}

function setupDungeonLighting() {
    const ambient = new THREE.AmbientLight(0x334155, 0.3);
    scene.add(ambient);

    // Hero torch light (follows hero)
    const heroLight = new THREE.PointLight(0xfb923c, 2.5, 10);
    heroLight.position.set(0, 3, 0);
    heroLight.castShadow = true;
    heroLight.shadow.mapSize.set(512, 512);
    heroLight.name = 'hero_torch_light';
    scene.add(heroLight);
}

function buildDungeonFloor() {
    const geo = new THREE.PlaneGeometry(24, 22);
    const mat = new THREE.MeshLambertMaterial({ color: COLORS.dungeonFloor });
    const floor = new THREE.Mesh(geo, mat);
    floor.rotation.x = -Math.PI / 2;
    floor.position.y = -0.01;
    floor.receiveShadow = true;
    scene.add(floor);

    // Grid pattern
    const lineMat = new THREE.MeshBasicMaterial({ color: COLORS.dungeonFloorDark, transparent: true, opacity: 0.3 });
    for (let i = -12; i <= 12; i += 2) {
        const hLine = new THREE.Mesh(new THREE.PlaneGeometry(24, 0.04), lineMat);
        hLine.rotation.x = -Math.PI / 2;
        hLine.position.set(0, 0.005, i);
        scene.add(hLine);
        const vLine = new THREE.Mesh(new THREE.PlaneGeometry(0.04, 22), lineMat);
        vLine.rotation.x = -Math.PI / 2;
        vLine.position.set(i, 0.005, 0);
        scene.add(vLine);
    }
}

function buildDungeonWalls() {
    const wallMat = new THREE.MeshLambertMaterial({ color: COLORS.wall });
    const wallDarkMat = new THREE.MeshLambertMaterial({ color: COLORS.wallDark });
    const positions = [
        { x: 0, z: -10, sx: 24, sz: 1.5, h: 2.5 },
        { x: 0, z: 8, sx: 24, sz: 1.5, h: 2.5 },
        { x: -12, z: -1, sx: 1.5, sz: 20, h: 2.5 },
        { x: 12, z: -1, sx: 1.5, sz: 20, h: 2.5 },
    ];
    positions.forEach(wp => {
        const wall = new THREE.Mesh(new THREE.BoxGeometry(wp.sx, wp.h, wp.sz), wallMat);
        wall.position.set(wp.x, wp.h / 2, wp.z);
        wall.castShadow = true;
        wall.receiveShadow = true;
        scene.add(wall);
    });
}

function buildCamps() {
    campMeshGroups = [];
    const layout = dungeonLayout.value;

    layout.camps.forEach((pos, i) => {
        const camp = campStates.value[i];
        if (!camp) return;
        const group = new THREE.Group();
        group.position.set(pos.x, 0, pos.z);

        // Tent
        const tentMat = new THREE.MeshLambertMaterial({ color: camp.cleared ? COLORS.campTentCleared : COLORS.campTent });
        const tent = new THREE.Mesh(new THREE.ConeGeometry(0.8, 1.2, 4), tentMat);
        tent.position.y = 0.6;
        tent.rotation.y = Math.PI / 4;
        tent.castShadow = true;
        tent.name = 'tent';
        group.add(tent);

        // Monster icon sphere
        if (!camp.cleared) {
            const mColor = monsterColors[camp.monster_name] || 0xff0000;
            const monsterMat = new THREE.MeshPhongMaterial({ color: mColor, emissive: mColor, emissiveIntensity: 0.3 });
            const monsterIcon = new THREE.Mesh(new THREE.SphereGeometry(0.3, 8, 8), monsterMat);
            monsterIcon.position.y = 2.0;
            monsterIcon.name = 'monster_icon';
            group.add(monsterIcon);

            // Danger glow
            const glow = new THREE.PointLight(0xef4444, 0.8, 3);
            glow.position.y = 1.5;
            glow.name = 'camp_glow';
            group.add(glow);
        } else {
            // Cleared check
            const checkMat = new THREE.MeshBasicMaterial({ color: 0x22c55e });
            const check = new THREE.Mesh(new THREE.SphereGeometry(0.2, 8, 8), checkMat);
            check.position.y = 2.0;
            check.name = 'cleared_check';
            group.add(check);
        }

        scene.add(group);
        campMeshGroups.push({ group, campIndex: i });
    });
}

function buildCampfire() {
    const pos = dungeonLayout.value.campfire;
    const group = new THREE.Group();
    group.position.set(pos.x, 0, pos.z);

    // Log ring
    const logMat = new THREE.MeshLambertMaterial({ color: 0x5c3d1e });
    for (let a = 0; a < 6; a++) {
        const log = new THREE.Mesh(new THREE.CylinderGeometry(0.08, 0.08, 0.6, 6), logMat);
        const angle = (a / 6) * Math.PI * 2;
        log.position.set(Math.cos(angle) * 0.35, 0.1, Math.sin(angle) * 0.35);
        log.rotation.z = Math.PI / 2;
        log.rotation.y = angle;
        group.add(log);
    }

    // Fire light
    const fireLight = new THREE.PointLight(COLORS.campfire, 2, 5);
    fireLight.position.y = 0.8;
    fireLight.name = 'campfire_light';
    group.add(fireLight);

    // Flame mesh
    const flameMat = new THREE.MeshPhongMaterial({
        color: 0xfb923c, emissive: 0xea580c, emissiveIntensity: 0.8, transparent: true, opacity: 0.8,
    });
    const flame = new THREE.Mesh(new THREE.ConeGeometry(0.2, 0.6, 6), flameMat);
    flame.position.y = 0.5;
    flame.name = 'flame';
    group.add(flame);

    scene.add(group);
    campfireMesh = group;
}

function buildChest() {
    const pos = dungeonLayout.value.chest;
    const group = new THREE.Group();
    group.position.set(pos.x, 0, pos.z);

    const chestMat = new THREE.MeshLambertMaterial({ color: COLORS.chest });
    const box = new THREE.Mesh(new THREE.BoxGeometry(0.7, 0.5, 0.5), chestMat);
    box.position.y = 0.25;
    box.castShadow = true;
    group.add(box);

    // Lid
    const lid = new THREE.Mesh(new THREE.BoxGeometry(0.72, 0.15, 0.52), chestMat);
    lid.position.y = 0.55;
    lid.castShadow = true;
    group.add(lid);

    // Lock
    const lockMat = new THREE.MeshPhongMaterial({ color: 0xfbbf24, emissive: 0xf59e0b, emissiveIntensity: 0.3 });
    const lock = new THREE.Mesh(new THREE.BoxGeometry(0.1, 0.12, 0.08), lockMat);
    lock.position.set(0, 0.4, 0.26);
    group.add(lock);

    scene.add(group);
    chestMesh = group;
}

function buildBossGate() {
    const pos = dungeonLayout.value.bossGate;
    const group = new THREE.Group();
    group.position.set(pos.x, 0, pos.z);

    const gateMat = new THREE.MeshLambertMaterial({ color: COLORS.bossGateLocked });

    // Pillars
    const lp = new THREE.Mesh(new THREE.BoxGeometry(0.7, 3.5, 0.7), gateMat);
    lp.position.set(-1.5, 1.75, 0);
    lp.castShadow = true;
    group.add(lp);
    const rp = lp.clone();
    rp.position.set(1.5, 1.75, 0);
    group.add(rp);

    // Arch
    const arch = new THREE.Mesh(new THREE.BoxGeometry(3.7, 0.5, 0.7), gateMat);
    arch.position.set(0, 3.5, 0);
    arch.castShadow = true;
    group.add(arch);

    // Barrier (locked)
    const barrierMat = new THREE.MeshPhongMaterial({
        color: 0xef4444, emissive: 0xb91c1c, emissiveIntensity: 0.4, transparent: true, opacity: 0.6,
    });
    const barrier = new THREE.Mesh(new THREE.PlaneGeometry(2.4, 3.0), barrierMat);
    barrier.position.set(0, 1.7, 0.05);
    barrier.name = 'boss_barrier';
    group.add(barrier);

    // Lock icon light
    const lockLight = new THREE.PointLight(0xef4444, 1.5, 4);
    lockLight.position.set(0, 2, 0.5);
    lockLight.name = 'boss_lock_light';
    group.add(lockLight);

    scene.add(group);
    bossGateMesh = group;
}

function updateBossGateVisual() {
    if (!bossGateMesh) return;
    bossGateMesh.traverse(child => {
        if (child.name === 'boss_barrier') {
            if (hasBossKey.value) {
                child.material.color.setHex(0x7c3aed);
                child.material.emissive.setHex(0x6d28d9);
                child.material.opacity = 0.3;
            }
        }
        if (child.name === 'boss_lock_light') {
            child.color.setHex(hasBossKey.value ? 0x7c3aed : 0xef4444);
        }
    });
}

function buildTorches() {
    torchLights = [];
    const spots = [
        { x: -10, z: -8 }, { x: 10, z: -8 },
        { x: -10, z: 2 }, { x: 10, z: 2 },
        { x: -10, z: 6 }, { x: 10, z: 6 },
        { x: -6, z: -8 }, { x: 6, z: -8 },
    ];
    const torchMat = new THREE.MeshLambertMaterial({ color: 0x78716c });
    spots.forEach(pos => {
        const post = new THREE.Mesh(new THREE.CylinderGeometry(0.06, 0.08, 1.6, 6), torchMat);
        post.position.set(pos.x, 0.8, pos.z);
        post.castShadow = true;
        scene.add(post);

        const light = new THREE.PointLight(0xfb923c, 0.8, 5);
        light.position.set(pos.x, 1.8, pos.z);
        scene.add(light);
        torchLights.push(light);
    });
}

function buildHero() {
    heroGroup = new THREE.Group();

    const bodyMat = new THREE.MeshLambertMaterial({ color: COLORS.heroBody });
    const body = new THREE.Mesh(new THREE.BoxGeometry(0.5, 0.7, 0.4), bodyMat);
    body.position.y = 0.65;
    body.castShadow = true;
    heroGroup.add(body);

    const headMat = new THREE.MeshLambertMaterial({ color: COLORS.heroHead });
    const head = new THREE.Mesh(new THREE.BoxGeometry(0.4, 0.4, 0.4), headMat);
    head.position.y = 1.2;
    head.castShadow = true;
    heroGroup.add(head);

    const eyeMat = new THREE.MeshBasicMaterial({ color: 0x1e1b4b });
    const le = new THREE.Mesh(new THREE.BoxGeometry(0.08, 0.08, 0.05), eyeMat);
    le.position.set(-0.1, 1.25, 0.21);
    heroGroup.add(le);
    const re = le.clone();
    re.position.set(0.1, 1.25, 0.21);
    heroGroup.add(re);

    const capeMat = new THREE.MeshLambertMaterial({ color: 0x7c3aed });
    const cape = new THREE.Mesh(new THREE.BoxGeometry(0.55, 0.5, 0.08), capeMat);
    cape.position.set(0, 0.6, -0.22);
    cape.name = 'hero_cape';
    heroGroup.add(cape);

    const feetMat = new THREE.MeshLambertMaterial({ color: 0x44403c });
    const lf = new THREE.Mesh(new THREE.BoxGeometry(0.18, 0.2, 0.25), feetMat);
    lf.position.set(-0.12, 0.1, 0.05);
    lf.name = 'hero_left_foot';
    heroGroup.add(lf);
    const rf = lf.clone();
    rf.position.set(0.12, 0.1, 0.05);
    rf.name = 'hero_right_foot';
    heroGroup.add(rf);

    const shadowMat = new THREE.MeshBasicMaterial({ color: 0x000000, transparent: true, opacity: 0.25 });
    const shadow = new THREE.Mesh(new THREE.CircleGeometry(0.3, 12), shadowMat);
    shadow.rotation.x = -Math.PI / 2;
    shadow.position.y = 0.02;
    heroGroup.add(shadow);

    heroGroup.position.set(heroPos.x, 0, heroPos.z);
    scene.add(heroGroup);
}

// ═══════════════════════════════════════════════════════════
// ANIMATION LOOP
// ═══════════════════════════════════════════════════════════
let lastFpsTime = 0;
let frameCount = 0;

function animate() {
    animationFrameId = requestAnimationFrame(animate);
    const delta = clock.getDelta();
    const elapsed = clock.getElapsedTime();

    frameCount++;
    if (elapsed - lastFpsTime >= 1) {
        fps.value = frameCount;
        frameCount = 0;
        lastFpsTime = elapsed;
    }

    if (gameState.value === 'EXPLORING') {
        updateHeroMovement(delta);
    }
    updateCamera();
    updateProximity();
    animateDungeon(elapsed, delta);

    renderer.render(scene, camera);
}

function updateHeroMovement(delta) {
    let dx = 0, dz = 0;
    if (keysPressed['w'] || keysPressed['arrowup'] || touchActive.up) dz -= 1;
    if (keysPressed['s'] || keysPressed['arrowdown'] || touchActive.down) dz += 1;
    if (keysPressed['a'] || keysPressed['arrowleft'] || touchActive.left) dx -= 1;
    if (keysPressed['d'] || keysPressed['arrowright'] || touchActive.right) dx += 1;

    if (dx !== 0 || dz !== 0) {
        const len = Math.sqrt(dx * dx + dz * dz);
        dx /= len; dz /= len;
        heroPos.x = Math.max(-10.5, Math.min(10.5, heroPos.x + dx * heroSpeed * delta));
        heroPos.z = Math.max(-8.5, Math.min(7, heroPos.z + dz * heroSpeed * delta));
        if (Math.abs(dx) > Math.abs(dz)) heroFacing.value = dx > 0 ? 'right' : 'left';
        else heroFacing.value = dz > 0 ? 'down' : 'up';
    }

    if (heroGroup) {
        heroGroup.position.x += (heroPos.x - heroGroup.position.x) * 0.15;
        heroGroup.position.z += (heroPos.z - heroGroup.position.z) * 0.15;
        heroGroup.position.y = Math.sin(clock.getElapsedTime() * 2.5) * 0.04;

        let targetRotY = 0;
        if (heroFacing.value === 'left') targetRotY = Math.PI / 2;
        else if (heroFacing.value === 'right') targetRotY = -Math.PI / 2;
        else if (heroFacing.value === 'up') targetRotY = Math.PI;
        heroGroup.rotation.y += (targetRotY - heroGroup.rotation.y) * 0.12;

        if (dx !== 0 || dz !== 0) {
            const wp = clock.getElapsedTime() * 8;
            heroGroup.children.forEach(child => {
                if (child.name === 'hero_left_foot') child.position.y = 0.1 + Math.sin(wp) * 0.06;
                if (child.name === 'hero_right_foot') child.position.y = 0.1 + Math.sin(wp + Math.PI) * 0.06;
                if (child.name === 'hero_cape') child.rotation.x = Math.sin(wp * 0.5) * 0.15;
            });
        }
    }

    // Move hero torch light
    scene.traverse(child => {
        if (child.name === 'hero_torch_light') {
            child.position.x = heroPos.x;
            child.position.z = heroPos.z;
        }
    });
}

function updateCamera() {
    if (!camera || !heroGroup) return;
    const tx = heroGroup.position.x + 12;
    const tz = heroGroup.position.z + 12;
    camera.position.x += (tx - camera.position.x) * 0.05;
    camera.position.z += (tz - camera.position.z) * 0.05;
    camera.lookAt(heroGroup.position.x, 0, heroGroup.position.z);
}

function updateProximity() {
    if (gameState.value !== 'EXPLORING') { nearbyObject.value = null; return; }
    let nearest = null;
    let nearestDist = Infinity;
    const layout = dungeonLayout.value;

    // Camps
    layout.camps.forEach((pos, i) => {
        const camp = campStates.value[i];
        if (!camp || camp.cleared) return;
        const dist = Math.sqrt((heroPos.x - pos.x) ** 2 + (heroPos.z - pos.z) ** 2);
        if (dist < INTERACT_RADIUS && dist < nearestDist) {
            nearest = { type: 'camp', index: i, name: camp.monster_name, icon: '🏕️' };
            nearestDist = dist;
        }
    });

    // Campfire
    const cf = layout.campfire;
    const cfDist = Math.sqrt((heroPos.x - cf.x) ** 2 + (heroPos.z - cf.z) ** 2);
    if (cfDist < INTERACT_RADIUS && cfDist < nearestDist) {
        nearest = { type: 'campfire', name: 'Api Unggun', icon: '🔥' };
        nearestDist = cfDist;
    }

    // Chest
    const ch = layout.chest;
    const chDist = Math.sqrt((heroPos.x - ch.x) ** 2 + (heroPos.z - ch.z) ** 2);
    if (chDist < INTERACT_RADIUS && chDist < nearestDist) {
        nearest = { type: 'chest', name: 'Peti Kata Rahasia', icon: '📦' };
        nearestDist = chDist;
    }

    // Boss Gate
    const bg = layout.bossGate;
    const bgDist = Math.sqrt((heroPos.x - bg.x) ** 2 + (heroPos.z - bg.z) ** 2);
    if (bgDist < INTERACT_RADIUS && bgDist < nearestDist) {
        nearest = { type: 'bossGate', name: hasBossKey.value ? 'Gerbang Boss (TERBUKA)' : 'Gerbang Boss (TERKUNCI 🔒)', icon: '🗝️' };
        nearestDist = bgDist;
    }

    nearbyObject.value = nearest;
}

function animateDungeon(elapsed, delta) {
    // Torch flicker
    torchLights.forEach((light, i) => {
        light.intensity = 0.6 + Math.sin(elapsed * 3 + i * 1.5) * 0.3;
    });

    // Campfire flame
    if (campfireMesh) {
        campfireMesh.traverse(child => {
            if (child.name === 'flame') {
                const s = 1 + Math.sin(elapsed * 6) * 0.2;
                child.scale.set(s, 1 + Math.sin(elapsed * 4) * 0.15, s);
            }
            if (child.name === 'campfire_light') {
                child.intensity = 1.5 + Math.sin(elapsed * 5) * 0.5;
            }
        });
    }

    // Monster camp icons bobbing
    campMeshGroups.forEach(({ group }) => {
        group.traverse(child => {
            if (child.name === 'monster_icon') {
                child.position.y = 2.0 + Math.sin(elapsed * 2) * 0.15;
                child.rotation.y = elapsed * 1.5;
            }
        });
    });

    // Boss gate pulse
    if (bossGateMesh) {
        bossGateMesh.traverse(child => {
            if (child.name === 'boss_barrier') {
                child.material.opacity = (hasBossKey.value ? 0.2 : 0.4) + Math.sin(elapsed * 2) * 0.1;
            }
        });
    }
}

// ═══════════════════════════════════════════════════════════
// INTERACTION HANDLERS
// ═══════════════════════════════════════════════════════════
function interact() {
    if (!nearbyObject.value || gameState.value !== 'EXPLORING') return;
    const obj = nearbyObject.value;

    if (obj.type === 'camp') {
        startCombat(obj.index, false);
    } else if (obj.type === 'campfire') {
        restAtCampfire();
    } else if (obj.type === 'chest') {
        openChest();
    } else if (obj.type === 'bossGate') {
        if (hasBossKey.value) {
            startCombat(-1, true);
        }
    }
}

// ─── Campfire Rest ──────────────────────────────────────────
const showCampfireDialog = ref(false);
const campfireStudyActive = ref(false);
const campfireStudyWords = ref([]);
const campfireStudyIndex = ref(0);
const campfireStudyInput = ref('');
const campfireStudyCorrect = ref(0);
const campfireBuff = ref(false);

function restAtCampfire() {
    showCampfireDialog.value = true;
    gameState.value = 'FACILITY_DIALOG';
}

function campfireRest() {
    const heal = Math.floor(playerMaxHp.value * 0.5);
    playerHp.value = Math.min(playerMaxHp.value, playerHp.value + heal);
    showCampfireDialog.value = false;
    gameState.value = 'EXPLORING';
}

function campfireStudy() {
    campfireStudyActive.value = true;
    campfireStudyWords.value = wordQueue.value.slice(0, 3);
    campfireStudyIndex.value = 0;
    campfireStudyInput.value = '';
    campfireStudyCorrect.value = 0;
}

function submitCampfireStudy() {
    const target = campfireStudyWords.value[campfireStudyIndex.value];
    if (campfireStudyInput.value.toUpperCase() === target.word) {
        campfireStudyCorrect.value++;
    }
    campfireStudyInput.value = '';
    if (campfireStudyIndex.value < campfireStudyWords.value.length - 1) {
        campfireStudyIndex.value++;
    } else {
        if (campfireStudyCorrect.value === campfireStudyWords.value.length) {
            campfireBuff.value = true;
        }
        campfireStudyActive.value = false;
        showCampfireDialog.value = false;
        gameState.value = 'EXPLORING';
    }
}

function closeCampfireDialog() {
    showCampfireDialog.value = false;
    campfireStudyActive.value = false;
    gameState.value = 'EXPLORING';
}

// ─── Chest ──────────────────────────────────────────────────
const showChestDialog = ref(false);
const chestOpened = ref(false);
const chestReward = reactive({ coins: 0, type: '' });

function openChest() {
    if (chestOpened.value) return;
    chestOpened.value = true;
    chestReward.coins = 20 + Math.floor(Math.random() * 30);
    chestReward.type = Math.random() > 0.5 ? 'coins' : 'potion';
    if (chestReward.type === 'coins') {
        playerCoins.value += chestReward.coins;
    } else {
        const potionSlot = quickSlots.value.find(s => s.code === 'potion_hp');
        if (potionSlot) potionSlot.count++;
    }
    showChestDialog.value = true;
    gameState.value = 'FACILITY_DIALOG';
}

function closeChestDialog() {
    showChestDialog.value = false;
    gameState.value = 'EXPLORING';
}

// ═══════════════════════════════════════════════════════════
// COMBAT ENGINE
// ═══════════════════════════════════════════════════════════
function startCombat(campIndex, isBoss) {
    isBossFight.value = isBoss;
    activeCampIndex.value = campIndex;

    if (isBoss) {
        monsterName.value = props.boss.name;
        monsterHp.value = props.boss.hp;
        monsterMaxHp.value = props.boss.hp;
        monsterAtk.value = props.boss.atk;
        monsterAtbInterval.value = props.boss.atb_interval;
    } else {
        const camp = campStates.value[campIndex];
        monsterName.value = camp.monster_name;
        monsterHp.value = camp.monster_hp;
        monsterMaxHp.value = camp.monster_hp;
        monsterAtk.value = camp.monster_atk;
        monsterAtbInterval.value = camp.atb_interval;
    }

    monsterAtbProgress.value = 0;
    typedInput.value = '';
    combatLog.value = [];
    isGuarding.value = false;
    isMonsterAttacking.value = false;
    isHeroAttacking.value = false;
    defeatedWords.value = [];
    combatStartTime.value = Date.now();

    // Advance word
    if (currentWordIndex.value >= wordQueue.value.length) currentWordIndex.value = 0;

    gameState.value = 'BATTLING';

    // Start ATB timer
    startAtbTimer();

    nextTick(() => {
        spellInputRef.value?.focus();
    });
}

function startAtbTimer() {
    stopAtbTimer();
    atbTimerInterval = setInterval(() => {
        if (gameState.value !== 'BATTLING') { stopAtbTimer(); return; }
        monsterAtbProgress.value += (100 / (monsterAtbInterval.value * 10));
        if (monsterAtbProgress.value >= 100) {
            monsterAttack();
            monsterAtbProgress.value = 0;
        }
    }, 100);
}

function stopAtbTimer() {
    if (atbTimerInterval) {
        clearInterval(atbTimerInterval);
        atbTimerInterval = null;
    }
}

// ─── Player Spell Submit ────────────────────────────────────
function submitSpell() {
    if (gameState.value !== 'BATTLING' || !currentWord.value) return;
    const input = typedInput.value.toUpperCase().trim();
    const target = currentWord.value.word;

    if (input === target) {
        // Correct spell
        const elapsed = (Date.now() - combatStartTime.value) / 1000;
        const cefrBase = { A1: 20, A2: 40, B1: 80, B2: 150, C1: 280 };
        const base = cefrBase[currentWord.value.cefr] || 20;
        const lengthMul = 1 + (target.length - 3) * 0.1;
        const speedBonus = elapsed < 3 ? 2.0 : elapsed < 6 ? 1.3 : 1.0;
        const buffMul = campfireBuff.value ? 1.3 : 1.0;
        let damage = Math.floor((base + playerAtk.value) * lengthMul * speedBonus * buffMul);
        const isCrit = speedBonus >= 2.0;

        monsterHp.value = Math.max(0, monsterHp.value - damage);

        // VFX
        isHeroAttacking.value = true;
        damageFloatText.value = isCrit ? `💥 -${damage} CRIT!` : `⚡ -${damage}`;
        damageFloatType.value = 'hero';
        showDamageFloat.value = true;
        screenShake.value = true;

        setTimeout(() => { isHeroAttacking.value = false; screenShake.value = false; showDamageFloat.value = false; }, 600);

        combatLog.value.unshift({ text: `${target} → ${damage} damage${isCrit ? ' CRIT!' : ''}`, type: 'hit' });
        combatStartTime.value = Date.now();

        // Advance word
        currentWordIndex.value++;
        if (currentWordIndex.value >= wordQueue.value.length) currentWordIndex.value = 0;

        // Check monster defeat
        if (monsterHp.value <= 0) {
            combatVictory();
        }
    } else {
        // Wrong spell
        defeatedWords.value.push(currentWord.value);
        combatLog.value.unshift({ text: `"${input}" salah! Jawaban: ${target}`, type: 'miss' });
    }

    typedInput.value = '';
    nextTick(() => spellInputRef.value?.focus());
}

// ─── Monster Attack ─────────────────────────────────────────
function monsterAttack() {
    if (gameState.value !== 'BATTLING') return;
    let rawDamage = Math.max(1, Math.floor(monsterAtk.value - playerDef.value));
    if (isGuarding.value) {
        rawDamage = Math.floor(rawDamage * 0.5);
        isGuarding.value = false;
    }

    playerHp.value = Math.max(0, playerHp.value - rawDamage);

    isMonsterAttacking.value = true;
    damageFloatText.value = `🩸 -${rawDamage} HP`;
    damageFloatType.value = 'monster';
    showDamageFloat.value = true;
    screenShake.value = true;

    setTimeout(() => { isMonsterAttacking.value = false; screenShake.value = false; showDamageFloat.value = false; }, 500);

    combatLog.value.unshift({ text: `${monsterName.value} menyerang! -${rawDamage} HP`, type: 'enemy' });

    if (playerHp.value <= 0) {
        combatDefeat();
    }
}

// ─── Guard ──────────────────────────────────────────────────
function activateGuard() {
    if (gameState.value !== 'BATTLING') return;
    isGuarding.value = true;
    // Skip current word
    currentWordIndex.value++;
    if (currentWordIndex.value >= wordQueue.value.length) currentWordIndex.value = 0;
    typedInput.value = '';
    combatLog.value.unshift({ text: 'GUARD aktif! Damage -50% untuk serangan berikutnya.', type: 'info' });
}

// ─── Use Quick Item ─────────────────────────────────────────
function useQuickItem(slot) {
    if (gameState.value !== 'BATTLING' || slot.count <= 0) return;
    slot.count--;

    if (slot.code === 'potion_hp') {
        playerHp.value = Math.min(playerMaxHp.value, playerHp.value + 50);
        combatLog.value.unshift({ text: 'Health Potion! +50 HP', type: 'info' });
    } else if (slot.code === 'scroll_freeze') {
        stopAtbTimer();
        monsterAtbProgress.value = 0;
        combatLog.value.unshift({ text: 'Time Freeze! Monster beku 5 detik.', type: 'info' });
        setTimeout(() => { if (gameState.value === 'BATTLING') startAtbTimer(); }, 5000);
    } else if (slot.code === 'rune_clue') {
        // Already showing meaning, this reveals first 2 letters
        if (currentWord.value) {
            typedInput.value = currentWord.value.word.substring(0, 2);
            combatLog.value.unshift({ text: `Rune of Clue! Huruf awal: ${typedInput.value}`, type: 'info' });
        }
    }
}

// ─── Retreat ────────────────────────────────────────────────
function retreat() {
    stopAtbTimer();
    gameState.value = 'EXPLORING';
    combatLog.value = [];
}

// ─── Victory ────────────────────────────────────────────────
function combatVictory() {
    stopAtbTimer();
    const coinReward = isBossFight.value ? 80 + props.floor * 2 : 20 + props.floor;
    const xpReward = isBossFight.value ? 100 + props.floor * 5 : 30 + props.floor * 2;
    playerCoins.value += coinReward;
    victoryLoot.coins = coinReward;
    victoryLoot.xp = xpReward;

    if (!isBossFight.value && activeCampIndex.value >= 0) {
        const camp = campStates.value[activeCampIndex.value];
        camp.cleared = true;
        if (camp.is_boss_key_holder) {
            hasBossKey.value = true;
            updateBossGateVisual();
        }
        // Rebuild camp mesh to show cleared state
        rebuildCampMesh(activeCampIndex.value);
    }

    if (isBossFight.value) {
        // Floor complete!
        gameState.value = 'VICTORY';
        showVictoryOverlay.value = true;
    } else {
        gameState.value = 'CAMP_CLEARED';
        showVictoryOverlay.value = true;
    }
}

function combatDefeat() {
    stopAtbTimer();
    gameState.value = 'DEFEAT';
    showDefeatOverlay.value = true;
}

function dismissVictory() {
    showVictoryOverlay.value = false;
    if (gameState.value === 'VICTORY') {
        // Floor complete — go back to town
        router.visit(route('adventure.index'));
    } else {
        gameState.value = 'EXPLORING';
    }
}

function dismissDefeat() {
    showDefeatOverlay.value = false;
    router.visit(route('adventure.index'));
}

function rebuildCampMesh(campIndex) {
    const entry = campMeshGroups.find(c => c.campIndex === campIndex);
    if (!entry) return;
    // Update tent color and remove monster icon
    entry.group.traverse(child => {
        if (child.name === 'tent') {
            child.material.color.setHex(COLORS.campTentCleared);
        }
        if (child.name === 'monster_icon' || child.name === 'camp_glow') {
            child.visible = false;
        }
    });
    // Add cleared check
    const checkMat = new THREE.MeshBasicMaterial({ color: 0x22c55e });
    const check = new THREE.Mesh(new THREE.SphereGeometry(0.2, 8, 8), checkMat);
    check.position.y = 2.0;
    entry.group.add(check);
}

// ═══════════════════════════════════════════════════════════
// INPUT HANDLERS
// ═══════════════════════════════════════════════════════════
function onKeyDown(e) {
    keysPressed[e.key.toLowerCase()] = true;
    if ((e.key === ' ' || e.key === 'e' || e.key === 'Enter') && gameState.value === 'EXPLORING' && nearbyObject.value) {
        e.preventDefault();
        interact();
    }
    if (e.key === 'Escape') {
        if (gameState.value === 'BATTLING') retreat();
        else if (showCampfireDialog.value) closeCampfireDialog();
        else if (showChestDialog.value) closeChestDialog();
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

// ─── Touch D-pad ────────────────────────────────────────────
function startTouch(dir) { touchActive[dir] = true; }
function endTouch(dir) { touchActive[dir] = false; }
function endAllTouch() { touchActive.up = false; touchActive.down = false; touchActive.left = false; touchActive.right = false; }

// ─── Computed ───────────────────────────────────────────────
const hpPercent = computed(() => Math.round((playerHp.value / playerMaxHp.value) * 100));
const hpBarClass = computed(() => {
    if (hpPercent.value > 60) return 'hp-green';
    if (hpPercent.value > 30) return 'hp-amber';
    return 'hp-red';
});
const monsterHpPercent = computed(() => Math.round((monsterHp.value / monsterMaxHp.value) * 100));
const clearedCampCount = computed(() => campStates.value.filter(c => c.cleared).length);
const letterSlots = computed(() => {
    if (!currentWord.value) return [];
    return currentWord.value.word.split('').map((ch, i) => {
        const typed = typedInput.value.toUpperCase();
        return { char: ch, revealed: i < typed.length, typedChar: typed[i] || '' };
    });
});

// ─── Lifecycle ──────────────────────────────────────────────
onMounted(() => {
    isMobile.value = window.innerWidth < 768;
    initScene();
    animate();
    window.addEventListener('keydown', onKeyDown);
    window.addEventListener('keyup', onKeyUp);
    window.addEventListener('resize', onResize);
});

onUnmounted(() => {
    stopAtbTimer();
    if (animationFrameId) cancelAnimationFrame(animationFrameId);
    window.removeEventListener('keydown', onKeyDown);
    window.removeEventListener('keyup', onKeyUp);
    window.removeEventListener('resize', onResize);
    if (renderer) { renderer.dispose(); renderer.forceContextLoss(); }
});
</script>

<template>
    <Head :title="`Lantai ${floor} — Dungeon`" />

    <div class="dungeon-root" :class="{ 'screen-shake': screenShake }">
        <!-- 3D Canvas -->
        <div ref="canvasContainer" class="dungeon-canvas"></div>

        <!-- ═══════════ EXPLORING HUD ═══════════ -->
        <template v-if="gameState === 'EXPLORING' || gameState === 'FACILITY_DIALOG'">
            <!-- Top-Left: Player Stats -->
            <div class="hud hud-player">
                <div class="hud-avatar">🧙</div>
                <div class="hud-player-info">
                    <div class="hud-name">{{ player.name }} <span class="hud-level">Lv.{{ player.level }}</span></div>
                    <div class="hp-bar-wrap">
                        <div class="hp-bar-bg">
                            <div class="hp-bar-fill" :class="hpBarClass" :style="{ width: hpPercent + '%' }"></div>
                        </div>
                        <span class="hp-text">{{ playerHp }}/{{ playerMaxHp }}</span>
                    </div>
                    <div class="hud-stats-mini">
                        <span>⚔️ {{ playerAtk }}</span>
                        <span>🛡️ {{ playerDef }}</span>
                        <span>🪙 {{ playerCoins }}</span>
                    </div>
                </div>
            </div>

            <!-- Top-Right: Floor Info -->
            <div class="hud hud-floor-info">
                <div class="floor-badge">
                    <span class="floor-number">Lantai {{ floor }}</span>
                    <span class="floor-cefr">{{ cefr }}</span>
                </div>
                <div class="floor-progress">Camp: {{ clearedCampCount }}/{{ totalCamps }}</div>
                <div class="floor-key" v-if="hasBossKey">🗝️ Boss Key</div>
                <div class="floor-buff" v-if="campfireBuff">🔥 +30% ATK</div>
                <Link :href="route('adventure.index')" class="hud-exit-btn">← Kota</Link>
            </div>

            <!-- Bottom-Left: Quick Slots -->
            <div class="hud hud-quickslots">
                <div v-for="slot in quickSlots" :key="slot.id" class="qslot" :title="slot.name">
                    <span class="qslot-icon">{{ slot.icon }}</span>
                    <span class="qslot-count">×{{ slot.count }}</span>
                </div>
            </div>

            <!-- Proximity Prompt -->
            <Transition name="prompt-fade">
                <div v-if="nearbyObject" class="proximity-prompt">
                    <span class="prox-icon">{{ nearbyObject.icon }}</span>
                    <div>
                        <div class="prox-name">{{ nearbyObject.name }}</div>
                        <div class="prox-hint">{{ isMobile ? 'Ketuk ✋' : 'Tekan E / Spasi' }}</div>
                    </div>
                    <button v-if="isMobile" class="prox-action" @touchstart.prevent="interact">✋</button>
                </div>
            </Transition>
        </template>

        <!-- ═══════════ COMBAT HUD ═══════════ -->
        <template v-if="gameState === 'BATTLING'">
            <div class="combat-overlay">
                <!-- Combat Header -->
                <div class="combat-header">
                    <div class="combat-title">⚔️ {{ isBossFight ? 'RAID BOSS' : 'PERTARUNGAN' }}: {{ monsterName }}</div>
                </div>

                <!-- HP Bars -->
                <div class="combat-hp-row">
                    <!-- Hero HP -->
                    <div class="combat-hp-card hero-hp-card" :class="{ 'flash-red': isMonsterAttacking }">
                        <div class="combat-hp-label">🧙 {{ player.name }}</div>
                        <div class="combat-hp-bar-bg">
                            <div class="combat-hp-bar" :class="hpBarClass" :style="{ width: hpPercent + '%' }"></div>
                        </div>
                        <div class="combat-hp-val">{{ playerHp }}/{{ playerMaxHp }}</div>
                    </div>

                    <div class="combat-vs">VS</div>

                    <!-- Monster HP -->
                    <div class="combat-hp-card monster-hp-card" :class="{ 'flash-white': isHeroAttacking }">
                        <div class="combat-hp-label">👾 {{ monsterName }}</div>
                        <div class="combat-hp-bar-bg">
                            <div class="combat-hp-bar monster-bar" :style="{ width: monsterHpPercent + '%' }"></div>
                        </div>
                        <div class="combat-hp-val">{{ monsterHp }}/{{ monsterMaxHp }}</div>
                    </div>
                </div>

                <!-- ATB Meter -->
                <div class="atb-meter-wrap">
                    <div class="atb-label">ATB Monster</div>
                    <div class="atb-bar-bg">
                        <div class="atb-bar-fill" :style="{ width: monsterAtbProgress + '%' }" :class="{ 'atb-danger': monsterAtbProgress > 80 }"></div>
                    </div>
                    <div class="atb-text">{{ monsterAtbProgress >= 80 ? '⚠️ Segera menyerang!' : Math.round(monsterAtbProgress) + '%' }}</div>
                </div>

                <!-- Guard indicator -->
                <div v-if="isGuarding" class="guard-indicator">🛡️ GUARD AKTIF — Damage -50%</div>

                <!-- Spell Area -->
                <div class="spell-area">
                    <!-- Clue -->
                    <div class="spell-clue">
                        <span class="spell-clue-flag">🇮🇩</span>
                        <span class="spell-clue-text">{{ currentWord?.meaning || '...' }}</span>
                        <span class="spell-cefr-badge">{{ currentWord?.cefr }}</span>
                    </div>

                    <!-- Letter Slots -->
                    <div class="letter-slots">
                        <div v-for="(slot, i) in letterSlots" :key="i" class="letter-slot" :class="{
                            'slot-correct': slot.revealed && slot.typedChar === slot.char,
                            'slot-wrong': slot.revealed && slot.typedChar !== slot.char,
                            'slot-empty': !slot.revealed
                        }">
                            {{ slot.revealed ? slot.typedChar : '_' }}
                        </div>
                    </div>

                    <!-- Input -->
                    <div class="spell-input-row">
                        <input
                            ref="spellInputRef"
                            v-model="typedInput"
                            @keydown.enter.prevent="submitSpell"
                            class="spell-input"
                            type="text"
                            placeholder="Ketik kata Inggris..."
                            autocomplete="off"
                            autocapitalize="off"
                            spellcheck="false"
                        />
                        <button class="spell-submit-btn" @click="submitSpell">⚡ Cast</button>
                    </div>
                </div>

                <!-- Combat Actions -->
                <div class="combat-actions">
                    <button v-for="slot in quickSlots" :key="slot.id" class="combat-item-btn" :disabled="slot.count <= 0" @click="useQuickItem(slot)">
                        {{ slot.icon }} <span class="combat-item-count">{{ slot.count }}</span>
                    </button>
                    <button class="combat-guard-btn" @click="activateGuard" :class="{ 'guard-active': isGuarding }">🛡️ Guard</button>
                    <button class="combat-retreat-btn" @click="retreat">🏃 Kabur</button>
                </div>

                <!-- Floating Damage -->
                <Transition name="damage-float">
                    <div v-if="showDamageFloat" class="damage-float" :class="damageFloatType === 'hero' ? 'damage-to-monster' : 'damage-to-hero'">
                        {{ damageFloatText }}
                    </div>
                </Transition>

                <!-- Combat Log -->
                <div class="combat-log">
                    <div v-for="(log, i) in combatLog.slice(0, 4)" :key="i" class="combat-log-entry" :class="'log-' + log.type">
                        {{ log.text }}
                    </div>
                </div>
            </div>
        </template>

        <!-- ═══════════ VICTORY OVERLAY ═══════════ -->
        <Transition name="modal-fade">
            <div v-if="showVictoryOverlay" class="result-overlay">
                <div class="result-card victory-card">
                    <div class="result-icon">🎉</div>
                    <h2 class="result-title">{{ gameState === 'VICTORY' ? 'LANTAI SELESAI!' : 'CAMP DIBERSIHKAN!' }}</h2>
                    <div class="result-loot">
                        <div class="loot-item">🪙 +{{ victoryLoot.coins }} Koin</div>
                        <div class="loot-item">✨ +{{ victoryLoot.xp }} XP</div>
                        <div v-if="hasBossKey && activeCampIndex >= 0 && campStates[activeCampIndex]?.is_boss_key_holder" class="loot-item loot-key">🗝️ Boss Key Diperoleh!</div>
                    </div>
                    <button class="result-btn victory-btn" @click="dismissVictory">
                        {{ gameState === 'VICTORY' ? 'Kembali ke Kota' : 'Lanjut Eksplorasi' }}
                    </button>
                </div>
            </div>
        </Transition>

        <!-- ═══════════ DEFEAT OVERLAY ═══════════ -->
        <Transition name="modal-fade">
            <div v-if="showDefeatOverlay" class="result-overlay">
                <div class="result-card defeat-card">
                    <div class="result-icon">💀</div>
                    <h2 class="result-title">DIKALAHKAN!</h2>
                    <p class="result-desc">Kamu dievakuasi kembali ke Lexicon Haven. Semua level, XP, dan equipment tetap aman.</p>
                    <div v-if="defeatedWords.length" class="defeat-words">
                        <h3 class="defeat-words-title">Kata yang Perlu Dipelajari:</h3>
                        <div v-for="w in defeatedWords" :key="w.id" class="defeat-word-item">
                            <span class="dw-word">{{ w.word }}</span>
                            <span class="dw-meaning">{{ w.meaning }}</span>
                            <span class="dw-cefr">{{ w.cefr }}</span>
                        </div>
                    </div>
                    <button class="result-btn defeat-btn" @click="dismissDefeat">Kembali ke Kota</button>
                </div>
            </div>
        </Transition>

        <!-- ═══════════ CAMPFIRE DIALOG ═══════════ -->
        <Transition name="modal-fade">
            <div v-if="showCampfireDialog" class="result-overlay" @click.self="closeCampfireDialog">
                <div class="result-card campfire-card">
                    <div class="result-icon">🔥</div>
                    <h2 class="result-title">Api Unggun</h2>

                    <template v-if="!campfireStudyActive">
                        <p class="result-desc">Istirahat di dekat api unggun yang hangat.</p>
                        <div class="campfire-actions">
                            <button class="campfire-btn rest-btn" @click="campfireRest">
                                ❤️ Istirahat (+50% HP)
                            </button>
                            <button class="campfire-btn study-btn" @click="campfireStudy">
                                📖 Meditasi Kata (3 Kata → +30% ATK)
                            </button>
                        </div>
                        <button class="result-btn" @click="closeCampfireDialog" style="margin-top: 12px;">Pergi</button>
                    </template>

                    <template v-else>
                        <p class="result-desc">Terjemahkan kata berikut ke bahasa Inggris:</p>
                        <div class="study-word-clue">{{ campfireStudyWords[campfireStudyIndex]?.meaning }}</div>
                        <input
                            v-model="campfireStudyInput"
                            @keydown.enter.prevent="submitCampfireStudy"
                            class="spell-input study-input"
                            placeholder="Ketik kata Inggris..."
                            autocomplete="off"
                        />
                        <button class="result-btn victory-btn" @click="submitCampfireStudy" style="margin-top: 8px;">Jawab ({{ campfireStudyIndex + 1 }}/{{ campfireStudyWords.length }})</button>
                    </template>
                </div>
            </div>
        </Transition>

        <!-- ═══════════ CHEST DIALOG ═══════════ -->
        <Transition name="modal-fade">
            <div v-if="showChestDialog" class="result-overlay" @click.self="closeChestDialog">
                <div class="result-card">
                    <div class="result-icon">📦</div>
                    <h2 class="result-title">Peti Harta Karun!</h2>
                    <div class="result-loot">
                        <div class="loot-item" v-if="chestReward.type === 'coins'">🪙 +{{ chestReward.coins }} Koin</div>
                        <div class="loot-item" v-else>❤️ +1 Health Potion</div>
                    </div>
                    <button class="result-btn victory-btn" @click="closeChestDialog">Ambil</button>
                </div>
            </div>
        </Transition>

        <!-- ═══════════ MOBILE D-PAD ═══════════ -->
        <div v-if="isMobile && gameState === 'EXPLORING'" class="hud-dpad">
            <button class="dpad-btn dpad-up" @touchstart.prevent="startTouch('up')" @touchend.prevent="endTouch('up')" @touchcancel.prevent="endAllTouch">▲</button>
            <button class="dpad-btn dpad-left" @touchstart.prevent="startTouch('left')" @touchend.prevent="endTouch('left')" @touchcancel.prevent="endAllTouch">◀</button>
            <button class="dpad-btn dpad-center" @touchstart.prevent="interact">{{ nearbyObject ? '✋' : '●' }}</button>
            <button class="dpad-btn dpad-right" @touchstart.prevent="startTouch('right')" @touchend.prevent="endTouch('right')" @touchcancel.prevent="endAllTouch">▶</button>
            <button class="dpad-btn dpad-down" @touchstart.prevent="startTouch('down')" @touchend.prevent="endTouch('down')" @touchcancel.prevent="endAllTouch">▼</button>
        </div>

        <div class="hud-fps">{{ fps }} FPS</div>
    </div>
</template>

<style scoped>
/* ═══════════ ROOT ═══════════ */
.dungeon-root {
    position: fixed; inset: 0; overflow: hidden;
    background: #0a0a0a; font-family: 'Inter', system-ui, sans-serif;
    color: #e2e8f0; user-select: none; -webkit-user-select: none;
}
.dungeon-canvas { position: absolute; inset: 0; z-index: 0; }

.screen-shake { animation: shake 0.3s ease-in-out; }
@keyframes shake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-4px) translateY(2px); }
    50% { transform: translateX(4px) translateY(-2px); }
    75% { transform: translateX(-2px) translateY(1px); }
}

/* ═══════════ HUD ═══════════ */
.hud {
    position: absolute; z-index: 10;
    background: rgba(15, 23, 42, 0.85); backdrop-filter: blur(14px);
    border: 1px solid rgba(148,163,184,0.15); border-radius: 14px;
    padding: 10px 14px; box-shadow: 0 4px 24px rgba(0,0,0,0.5);
}

.hud-player { top: 14px; left: 14px; display: flex; align-items: center; gap: 10px; }
.hud-avatar { width: 40px; height: 40px; border-radius: 10px; background: linear-gradient(135deg,#6366f1,#8b5cf6); display: flex; align-items: center; justify-content: center; font-size: 20px; }
.hud-player-info { min-width: 140px; }
.hud-name { font-weight: 700; font-size: 13px; color: #f8fafc; }
.hud-level { font-size: 11px; color: #a5b4fc; font-weight: 600; }
.hud-stats-mini { display: flex; gap: 8px; font-size: 10px; color: #cbd5e1; margin-top: 4px; }

.hp-bar-wrap { display: flex; align-items: center; gap: 6px; margin-top: 4px; }
.hp-bar-bg { flex: 1; height: 8px; border-radius: 4px; background: rgba(30,41,59,0.8); overflow: hidden; border: 1px solid rgba(100,116,139,0.2); }
.hp-bar-fill { height: 100%; border-radius: 4px; transition: width 0.4s ease; }
.hp-green { background: linear-gradient(90deg, #34d399, #059669); }
.hp-amber { background: linear-gradient(90deg, #fbbf24, #d97706); }
.hp-red { background: linear-gradient(90deg, #f87171, #dc2626); }
.hp-text { font-size: 10px; color: #94a3b8; font-weight: 600; min-width: 50px; text-align: right; }

.hud-floor-info { top: 14px; right: 14px; display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.floor-badge { display: flex; flex-direction: column; }
.floor-number { font-weight: 800; font-size: 14px; color: #fbbf24; }
.floor-cefr { font-size: 10px; color: #a5b4fc; font-weight: 600; }
.floor-progress { font-size: 11px; color: #94a3b8; font-weight: 600; }
.floor-key { font-size: 11px; color: #c4b5fd; font-weight: 700; }
.floor-buff { font-size: 11px; color: #fb923c; font-weight: 700; }
.hud-exit-btn { font-size: 11px; font-weight: 600; color: #94a3b8; padding: 5px 10px; border-radius: 8px; background: rgba(51,65,85,0.5); border: 1px solid rgba(100,116,139,0.2); text-decoration: none; transition: all 0.2s; }
.hud-exit-btn:hover { color: #f8fafc; background: rgba(71,85,105,0.6); }

.hud-quickslots { bottom: 14px; left: 14px; display: flex; gap: 6px; }
.qslot { width: 44px; height: 44px; border-radius: 10px; background: rgba(30,41,59,0.7); border: 1px solid rgba(100,116,139,0.2); display: flex; flex-direction: column; align-items: center; justify-content: center; }
.qslot-icon { font-size: 16px; }
.qslot-count { font-size: 9px; font-weight: 700; color: #94a3b8; }

/* ═══════════ PROXIMITY ═══════════ */
.proximity-prompt {
    position: absolute; bottom: 80px; left: 50%; transform: translateX(-50%); z-index: 15;
    display: flex; align-items: center; gap: 10px; padding: 10px 18px;
    background: rgba(15,23,42,0.88); backdrop-filter: blur(16px);
    border: 1px solid rgba(129,140,248,0.3); border-radius: 14px;
    box-shadow: 0 4px 20px rgba(99,102,241,0.2); animation: prompt-pulse 2s ease-in-out infinite;
}
@keyframes prompt-pulse {
    0%,100% { box-shadow: 0 4px 20px rgba(99,102,241,0.2); }
    50% { box-shadow: 0 4px 20px rgba(99,102,241,0.4); }
}
.prox-icon { font-size: 24px; }
.prox-name { font-weight: 700; font-size: 13px; color: #f8fafc; }
.prox-hint { font-size: 10px; color: #a5b4fc; }
.prox-action { width: 38px; height: 38px; border-radius: 10px; background: linear-gradient(135deg,#6366f1,#8b5cf6); border: none; font-size: 16px; cursor: pointer; display: flex; align-items: center; justify-content: center; }

/* ═══════════ COMBAT OVERLAY ═══════════ */
.combat-overlay {
    position: absolute; inset: 0; z-index: 30;
    display: flex; flex-direction: column; justify-content: space-between;
    padding: 14px; pointer-events: none;
}
.combat-overlay > * { pointer-events: auto; }

.combat-header { text-align: center; }
.combat-title {
    display: inline-block; padding: 6px 20px; border-radius: 10px;
    background: rgba(15,23,42,0.9); backdrop-filter: blur(12px);
    border: 1px solid rgba(239,68,68,0.3); font-weight: 800; font-size: 14px;
    color: #fbbf24; letter-spacing: 0.5px;
}

.combat-hp-row {
    display: flex; align-items: center; justify-content: center; gap: 16px;
    margin-top: 8px;
}
.combat-hp-card {
    padding: 10px 16px; border-radius: 12px;
    background: rgba(15,23,42,0.88); backdrop-filter: blur(12px);
    border: 1px solid rgba(100,116,139,0.15); min-width: 160px;
    transition: all 0.2s;
}
.combat-hp-label { font-size: 11px; font-weight: 700; color: #e2e8f0; margin-bottom: 4px; }
.combat-hp-bar-bg { height: 10px; border-radius: 5px; background: rgba(30,41,59,0.8); overflow: hidden; border: 1px solid rgba(100,116,139,0.2); }
.combat-hp-bar { height: 100%; border-radius: 5px; transition: width 0.3s ease; }
.monster-bar { background: linear-gradient(90deg, #ef4444, #b91c1c); }
.combat-hp-val { font-size: 10px; color: #94a3b8; font-weight: 600; margin-top: 3px; }
.combat-vs { font-weight: 900; font-size: 16px; color: #ef4444; }

.flash-red { animation: flashRed 0.4s; }
@keyframes flashRed { 0%,100% { border-color: rgba(100,116,139,0.15); } 50% { border-color: #ef4444; background: rgba(239,68,68,0.15); } }
.flash-white { animation: flashWhite 0.4s; }
@keyframes flashWhite { 0%,100% { border-color: rgba(100,116,139,0.15); } 50% { border-color: #fbbf24; background: rgba(251,191,36,0.1); } }

/* ATB */
.atb-meter-wrap { text-align: center; margin-top: 6px; }
.atb-label { font-size: 10px; font-weight: 700; color: #94a3b8; margin-bottom: 3px; }
.atb-bar-bg { max-width: 360px; margin: 0 auto; height: 8px; border-radius: 4px; background: rgba(30,41,59,0.8); overflow: hidden; border: 1px solid rgba(100,116,139,0.2); }
.atb-bar-fill { height: 100%; border-radius: 4px; background: linear-gradient(90deg, #f97316, #ef4444); transition: width 0.1s linear; }
.atb-danger { animation: atbPulse 0.5s ease-in-out infinite; }
@keyframes atbPulse { 0%,100% { opacity: 1; } 50% { opacity: 0.6; } }
.atb-text { font-size: 10px; color: #fb923c; font-weight: 600; margin-top: 2px; }

.guard-indicator {
    text-align: center; padding: 4px 12px; border-radius: 8px;
    background: rgba(99,102,241,0.2); border: 1px solid rgba(129,140,248,0.3);
    font-size: 11px; font-weight: 700; color: #a5b4fc; margin-top: 4px;
    display: inline-block; margin-left: auto; margin-right: auto;
}

/* Spell Area */
.spell-area {
    background: rgba(15,23,42,0.9); backdrop-filter: blur(16px);
    border: 1px solid rgba(100,116,139,0.2); border-radius: 16px;
    padding: 14px 18px; margin-top: auto;
}
.spell-clue { display: flex; align-items: center; gap: 8px; margin-bottom: 10px; }
.spell-clue-flag { font-size: 18px; }
.spell-clue-text { font-weight: 700; font-size: 14px; color: #fbbf24; flex: 1; }
.spell-cefr-badge { padding: 2px 8px; border-radius: 6px; background: rgba(99,102,241,0.2); border: 1px solid rgba(129,140,248,0.3); font-size: 10px; font-weight: 700; color: #a5b4fc; }

.letter-slots { display: flex; gap: 4px; justify-content: center; margin-bottom: 10px; flex-wrap: wrap; }
.letter-slot {
    width: 32px; height: 36px; border-radius: 6px;
    background: rgba(30,41,59,0.8); border: 1px solid rgba(100,116,139,0.3);
    display: flex; align-items: center; justify-content: center;
    font-weight: 800; font-size: 15px; font-family: monospace; color: #64748b;
}
.slot-correct { background: rgba(34,197,94,0.2); border-color: rgba(34,197,94,0.5); color: #4ade80; }
.slot-wrong { background: rgba(239,68,68,0.2); border-color: rgba(239,68,68,0.5); color: #f87171; }

.spell-input-row { display: flex; gap: 8px; }
.spell-input {
    flex: 1; padding: 10px 14px; border-radius: 10px;
    background: rgba(30,41,59,0.6); border: 1px solid rgba(100,116,139,0.3);
    color: #f8fafc; font-size: 15px; font-weight: 600; outline: none;
    font-family: monospace; letter-spacing: 2px;
}
.spell-input:focus { border-color: rgba(129,140,248,0.5); box-shadow: 0 0 12px rgba(99,102,241,0.2); }
.spell-submit-btn {
    padding: 10px 18px; border-radius: 10px;
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    border: none; color: #fff; font-weight: 700; font-size: 13px;
    cursor: pointer; transition: all 0.2s; white-space: nowrap;
}
.spell-submit-btn:hover { transform: scale(1.05); box-shadow: 0 0 16px rgba(99,102,241,0.4); }

/* Combat Actions */
.combat-actions {
    display: flex; gap: 6px; justify-content: center; margin-top: 8px; flex-wrap: wrap;
}
.combat-item-btn {
    padding: 8px 12px; border-radius: 10px;
    background: rgba(30,41,59,0.7); border: 1px solid rgba(100,116,139,0.2);
    color: #e2e8f0; font-size: 14px; cursor: pointer; transition: all 0.2s;
}
.combat-item-btn:disabled { opacity: 0.3; cursor: not-allowed; }
.combat-item-btn:not(:disabled):hover { border-color: rgba(129,140,248,0.4); background: rgba(49,46,129,0.2); }
.combat-item-count { font-size: 10px; font-weight: 700; color: #94a3b8; }

.combat-guard-btn {
    padding: 8px 14px; border-radius: 10px;
    background: rgba(99,102,241,0.15); border: 1px solid rgba(129,140,248,0.3);
    color: #a5b4fc; font-weight: 700; font-size: 12px; cursor: pointer; transition: all 0.2s;
}
.combat-guard-btn:hover { background: rgba(99,102,241,0.3); }
.guard-active { background: rgba(99,102,241,0.4); border-color: #818cf8; }

.combat-retreat-btn {
    padding: 8px 14px; border-radius: 10px;
    background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.3);
    color: #fca5a5; font-weight: 700; font-size: 12px; cursor: pointer; transition: all 0.2s;
}
.combat-retreat-btn:hover { background: rgba(239,68,68,0.25); }

/* Floating Damage */
.damage-float {
    position: absolute; z-index: 40; font-weight: 900; font-size: 24px;
    text-shadow: 0 2px 8px rgba(0,0,0,0.8); pointer-events: none;
}
.damage-to-monster { right: 25%; top: 30%; color: #fbbf24; }
.damage-to-hero { left: 25%; top: 30%; color: #ef4444; }

.damage-float-enter-active { animation: floatUp 0.6s ease-out forwards; }
.damage-float-leave-active { animation: floatUp 0.3s ease-in reverse; }
@keyframes floatUp { 0% { opacity: 1; transform: translateY(0) scale(1); } 100% { opacity: 0; transform: translateY(-40px) scale(1.2); } }

/* Combat Log */
.combat-log { margin-top: 6px; max-height: 60px; overflow: hidden; }
.combat-log-entry { font-size: 10px; padding: 2px 8px; border-radius: 4px; margin-bottom: 2px; }
.log-hit { color: #4ade80; background: rgba(34,197,94,0.1); }
.log-miss { color: #f87171; background: rgba(239,68,68,0.1); }
.log-enemy { color: #fb923c; background: rgba(249,115,22,0.1); }
.log-info { color: #a5b4fc; background: rgba(99,102,241,0.1); }

/* ═══════════ RESULT OVERLAYS ═══════════ */
.result-overlay {
    position: fixed; inset: 0; z-index: 50;
    background: rgba(0,0,0,0.7); backdrop-filter: blur(6px);
    display: flex; align-items: center; justify-content: center; padding: 16px;
}
.result-card {
    width: 100%; max-width: 400px; max-height: 80vh; overflow-y: auto;
    background: rgba(15,23,42,0.95); backdrop-filter: blur(20px);
    border: 1px solid rgba(148,163,184,0.15); border-radius: 20px;
    padding: 24px; text-align: center;
    box-shadow: 0 8px 40px rgba(0,0,0,0.5);
}
.result-icon { font-size: 48px; margin-bottom: 12px; }
.result-title { font-size: 22px; font-weight: 900; color: #f8fafc; margin: 0 0 8px 0; }
.result-desc { font-size: 12px; color: #94a3b8; margin: 0 0 16px 0; line-height: 1.5; }
.result-loot { display: flex; flex-direction: column; gap: 6px; margin-bottom: 16px; }
.loot-item { font-size: 14px; font-weight: 700; color: #fbbf24; padding: 6px 12px; border-radius: 8px; background: rgba(251,191,36,0.1); border: 1px solid rgba(251,191,36,0.2); }
.loot-key { color: #c4b5fd; background: rgba(139,92,246,0.1); border-color: rgba(139,92,246,0.2); }
.result-btn {
    width: 100%; padding: 12px; border-radius: 12px; border: none;
    font-weight: 700; font-size: 14px; cursor: pointer; transition: all 0.2s;
    background: rgba(51,65,85,0.5); color: #94a3b8;
}
.victory-btn { background: linear-gradient(135deg, #059669, #047857); color: #fff; }
.victory-btn:hover { transform: scale(1.02); box-shadow: 0 0 20px rgba(5,150,105,0.4); }
.defeat-btn { background: linear-gradient(135deg, #dc2626, #b91c1c); color: #fff; }
.defeat-btn:hover { transform: scale(1.02); }

.victory-card { border-color: rgba(34,197,94,0.3); }
.defeat-card { border-color: rgba(239,68,68,0.3); }

/* Defeat Words */
.defeat-words { text-align: left; margin-bottom: 14px; }
.defeat-words-title { font-size: 12px; font-weight: 700; color: #fbbf24; margin-bottom: 6px; }
.defeat-word-item { display: flex; align-items: center; gap: 8px; padding: 6px 10px; border-radius: 8px; background: rgba(30,41,59,0.5); margin-bottom: 4px; font-size: 12px; }
.dw-word { font-weight: 800; color: #f8fafc; }
.dw-meaning { flex: 1; color: #94a3b8; }
.dw-cefr { font-size: 10px; font-weight: 700; color: #a5b4fc; padding: 1px 6px; border-radius: 4px; background: rgba(99,102,241,0.15); }

/* Campfire */
.campfire-card { border-color: rgba(251,146,60,0.3); }
.campfire-actions { display: flex; flex-direction: column; gap: 8px; margin-bottom: 8px; }
.campfire-btn {
    padding: 12px 16px; border-radius: 12px; border: 1px solid rgba(100,116,139,0.2);
    background: rgba(30,41,59,0.6); color: #e2e8f0; font-weight: 700; font-size: 13px;
    cursor: pointer; transition: all 0.2s; text-align: left;
}
.rest-btn:hover { border-color: rgba(239,68,68,0.4); background: rgba(239,68,68,0.1); }
.study-btn:hover { border-color: rgba(251,191,36,0.4); background: rgba(251,191,36,0.1); }
.study-word-clue { font-size: 18px; font-weight: 800; color: #fbbf24; padding: 12px; border-radius: 10px; background: rgba(251,191,36,0.1); margin: 10px 0; }
.study-input { width: 100%; box-sizing: border-box; text-align: center; }

/* ═══════════ D-PAD ═══════════ */
.hud-dpad {
    position: absolute; bottom: 30px; left: 30px; z-index: 20;
    display: grid; grid-template-columns: 50px 50px 50px; grid-template-rows: 50px 50px 50px; gap: 4px;
}
.dpad-btn {
    width: 50px; height: 50px; border-radius: 12px;
    background: rgba(15,23,42,0.75); backdrop-filter: blur(8px);
    border: 1px solid rgba(148,163,184,0.2); color: #e2e8f0;
    font-size: 15px; font-weight: 700; cursor: pointer;
    display: flex; align-items: center; justify-content: center;
    -webkit-tap-highlight-color: transparent; touch-action: manipulation;
}
.dpad-btn:active { background: rgba(99,102,241,0.4); border-color: rgba(129,140,248,0.5); }
.dpad-up { grid-column: 2; grid-row: 1; }
.dpad-left { grid-column: 1; grid-row: 2; }
.dpad-center { grid-column: 2; grid-row: 2; background: rgba(99,102,241,0.2); }
.dpad-right { grid-column: 3; grid-row: 2; }
.dpad-down { grid-column: 2; grid-row: 3; }

.hud-fps {
    position: absolute; bottom: 14px; left: 50%; transform: translateX(-50%);
    z-index: 10; font-size: 10px; font-weight: 600; color: rgba(148,163,184,0.3); font-family: monospace;
}

/* ═══════════ TRANSITIONS ═══════════ */
.prompt-fade-enter-active, .prompt-fade-leave-active { transition: all 0.3s ease; }
.prompt-fade-enter-from, .prompt-fade-leave-to { opacity: 0; transform: translateX(-50%) translateY(10px); }
.modal-fade-enter-active, .modal-fade-leave-active { transition: all 0.25s ease; }
.modal-fade-enter-from, .modal-fade-leave-to { opacity: 0; }
.modal-fade-enter-from .result-card, .modal-fade-leave-to .result-card { transform: scale(0.95) translateY(10px); }

@media (max-width: 640px) {
    .hud-player { padding: 8px 10px; }
    .hud-avatar { width: 34px; height: 34px; font-size: 16px; }
    .hud-name { font-size: 12px; }
    .hud-floor-info { padding: 8px 10px; gap: 6px; }
    .floor-number { font-size: 12px; }
    .hud-quickslots { bottom: 180px; }
    .proximity-prompt { bottom: 200px; }
    .combat-hp-card { min-width: 120px; padding: 8px 10px; }
    .spell-area { padding: 10px 12px; }
    .letter-slot { width: 26px; height: 30px; font-size: 12px; }
    .combat-actions { gap: 4px; }
}
</style>
