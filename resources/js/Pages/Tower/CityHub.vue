<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import { towerAudio } from '@/Utils/towerAudio';

const props = defineProps({
    player: {
        type: Object,
        required: true,
    },
    shop_items: {
        type: Array,
        default: () => [],
    },
    inventory: {
        type: Array,
        default: () => [],
    },
    failed_words: {
        type: Array,
        default: () => [],
    },
    checkpoints: {
        type: Array,
        default: () => [],
    },
});

// Sound Settings
const isMuted = ref(false);
const toggleSound = () => {
    isMuted.value = !isMuted.value;
    towerAudio.isMuted = isMuted.value;
};

// Local Player State
const playerHp = ref(props.player.current_hp || 100);
const playerMaxHp = ref(props.player.max_hp || 100);
const playerCoins = ref(props.player.coins);
const playerAtk = ref(props.player.atk_bonus);
const playerDef = ref(props.player.def_bonus);
const activeBuffs = ref({ ...props.player.active_buffs });
const inventoryList = ref([...props.inventory]);
const failedWordsList = ref([...props.failed_words]);

// Modals
const activeModal = ref(null); // 'shop' | 'blacksmith' | 'sanctuary' | 'gate'
const actionFeedback = ref(null);

const setFeedback = (msg, isError = false) => {
    actionFeedback.value = { msg, isError };
    setTimeout(() => {
        actionFeedback.value = null;
    }, 3500);
};

// -------------------------------------------------------------
// 2D CANVAS RPG ENGINE (TOWN OF LEXICON HAVEN - FULL SCREEN)
// -------------------------------------------------------------
const canvasRef = ref(null);
let ctx = null;
let animationFrameId = null;

const MAP_COLS = 32;
const MAP_ROWS = 24;
const TILE_SIZE = 48;

// Hero 2D Physics & State
const hero = ref({
    x: 16 * TILE_SIZE,
    y: 15 * TILE_SIZE,
    speed: 210,
    direction: 'down',
    isMoving: false,
    animFrame: 0,
    animTimer: 0,
});

// Keyboard State
const keys = {
    w: false,
    s: false,
    a: false,
    d: false,
    ArrowUp: false,
    ArrowDown: false,
    ArrowLeft: false,
    ArrowRight: false,
};

// Town Tilemap: 0 = Grass, 1 = Cobblestone Path, 2 = Building Wall, 3 = Water / Fountain, 4 = Tree
const townGrid = Array.from({ length: MAP_ROWS }, () => Array(MAP_COLS).fill(0));

const setupTownLayout = () => {
    for (let r = 0; r < MAP_ROWS; r++) {
        for (let c = 0; c < MAP_COLS; c++) {
            if (r === 0 || r === MAP_ROWS - 1 || c === 0 || c === MAP_COLS - 1) {
                townGrid[r][c] = 4;
            }
        }
    }

    for (let r = 2; r < MAP_ROWS - 2; r++) {
        townGrid[r][15] = 1;
        townGrid[r][16] = 1;
    }
    for (let c = 2; c < MAP_COLS - 2; c++) {
        townGrid[11][c] = 1;
        townGrid[12][c] = 1;
    }

    for (let r = 9; r <= 14; r++) {
        for (let c = 13; c <= 18; c++) {
            townGrid[r][c] = 1;
        }
    }

    townGrid[11][15] = 3;
    townGrid[11][16] = 3;
    townGrid[12][15] = 3;
    townGrid[12][16] = 3;

    for (let r = 3; r <= 7; r++) {
        for (let c = 4; c <= 9; c++) {
            townGrid[r][c] = 2;
        }
    }

    for (let r = 3; r <= 7; r++) {
        for (let c = 22; c <= 27; c++) {
            townGrid[r][c] = 2;
        }
    }

    for (let r = 16; r <= 20; r++) {
        for (let c = 4; c <= 9; c++) {
            townGrid[r][c] = 2;
        }
    }

    for (let r = 1; r <= 4; r++) {
        for (let c = 13; c <= 18; c++) {
            townGrid[r][c] = 2;
        }
    }

    for (let c = 9; c <= 15; c++) { townGrid[7][c] = 1; }
    for (let c = 16; c <= 22; c++) { townGrid[7][c] = 1; }
    for (let c = 9; c <= 15; c++) { townGrid[17][c] = 1; }
    townGrid[5][15] = 1;
    townGrid[5][16] = 1;

    const trees = [
        [2, 2], [2, 11], [2, 20], [2, 29],
        [9, 2], [9, 10], [9, 21], [9, 29],
        [21, 2], [21, 11], [21, 20], [21, 29],
    ];
    trees.forEach(([r, c]) => {
        if (r < MAP_ROWS && c < MAP_COLS) townGrid[r][c] = 4;
    });
};

const townBuildings = [
    {
        id: 'gate',
        modal: 'gate',
        name: 'Gerbang Menara',
        icon: '🚪',
        tag: 'LANTAI 1-100',
        badgeColor: '#f59e0b',
        doorX: 15.5,
        doorY: 5.2,
        area: { minX: 13, maxX: 18, minY: 1, maxY: 4 },
        color: '#78350f',
        accentColor: '#fbbf24',
    },
    {
        id: 'shop',
        modal: 'shop',
        name: 'Alchemist Shop',
        icon: '🧪',
        tag: 'TOKO RAMUAN',
        badgeColor: '#6366f1',
        doorX: 6.5,
        doorY: 8.2,
        area: { minX: 4, maxX: 9, minY: 3, maxY: 7 },
        color: '#1e1b4b',
        accentColor: '#818cf8',
    },
    {
        id: 'blacksmith',
        modal: 'blacksmith',
        name: 'Blacksmith Forge',
        icon: '⚒️',
        tag: 'PANDAI BESI',
        badgeColor: '#f97316',
        doorX: 24.5,
        doorY: 8.2,
        area: { minX: 22, maxX: 27, minY: 3, maxY: 7 },
        color: '#431407',
        accentColor: '#fb923c',
    },
    {
        id: 'sanctuary',
        modal: 'sanctuary',
        name: 'LexiDex Sanctuary',
        icon: '📚',
        tag: 'KUIL MEDITASI',
        badgeColor: '#a855f7',
        doorX: 6.5,
        doorY: 15.8,
        area: { minX: 4, maxX: 9, minY: 16, maxY: 20 },
        color: '#3b0764',
        accentColor: '#c084fc',
    },
];

const nearbyBuilding = computed(() => {
    const heroCenterX = (hero.value.x + TILE_SIZE / 2) / TILE_SIZE;
    const heroCenterY = (hero.value.y + TILE_SIZE / 2) / TILE_SIZE;

    return townBuildings.find(b => {
        const dist = Math.hypot(b.doorX - heroCenterX, b.doorY - heroCenterY);
        return dist <= 2.2;
    });
});

const isWalkable = (pixelX, pixelY) => {
    const margin = 10;
    const corners = [
        { x: pixelX + margin, y: pixelY + margin },
        { x: pixelX + TILE_SIZE - margin, y: pixelY + margin },
        { x: pixelX + margin, y: pixelY + TILE_SIZE - margin },
        { x: pixelX + TILE_SIZE - margin, y: pixelY + TILE_SIZE - margin },
    ];
    for (const pt of corners) {
        const c = Math.floor(pt.x / TILE_SIZE);
        const r = Math.floor(pt.y / TILE_SIZE);
        if (r < 0 || r >= MAP_ROWS || c < 0 || c >= MAP_COLS) return false;
        const tile = townGrid[r][c];
        if (tile === 2 || tile === 3 || tile === 4) return false;
    }
    return true;
};

const enterBuilding = (building) => {
    if (!building) return;
    towerAudio.playLevelUp();
    activeModal.value = building.modal;
};

let fountainTick = 0;
let lastTime = performance.now();

const updateGame = (now) => {
    const dt = Math.min((now - lastTime) / 1000, 0.1);
    lastTime = now;
    fountainTick += dt;

    if (!activeModal.value) {
        let dx = 0;
        let dy = 0;
        if (keys.w || keys.ArrowUp) { dy -= 1; hero.value.direction = 'up'; }
        if (keys.s || keys.ArrowDown) { dy += 1; hero.value.direction = 'down'; }
        if (keys.a || keys.ArrowLeft) { dx -= 1; hero.value.direction = 'left'; }
        if (keys.d || keys.ArrowRight) { dx += 1; hero.value.direction = 'right'; }

        if (dx !== 0 && dy !== 0) { dx *= 0.7071; dy *= 0.7071; }

        if (dx !== 0 || dy !== 0) {
            hero.value.isMoving = true;
            hero.value.animTimer += dt;
            if (hero.value.animTimer > 0.15) {
                hero.value.animFrame = (hero.value.animFrame + 1) % 4;
                hero.value.animTimer = 0;
            }
            const step = hero.value.speed * dt;
            const nextX = hero.value.x + dx * step;
            const nextY = hero.value.y + dy * step;
            if (isWalkable(nextX, hero.value.y)) hero.value.x = nextX;
            if (isWalkable(hero.value.x, nextY)) hero.value.y = nextY;
        } else {
            hero.value.isMoving = false;
            hero.value.animFrame = 0;
        }
    }

    renderTown();
    animationFrameId = requestAnimationFrame(updateGame);
};

const resizeCanvas = () => {
    if (!canvasRef.value) return;
    canvasRef.value.width = window.innerWidth;
    canvasRef.value.height = window.innerHeight;
};

const renderTown = () => {
    if (!ctx || !canvasRef.value) return;

    const width = canvasRef.value.width;
    const height = canvasRef.value.height;

    const cameraX = Math.max(0, Math.min(hero.value.x - width / 2 + TILE_SIZE / 2, MAP_COLS * TILE_SIZE - width));
    const cameraY = Math.max(0, Math.min(hero.value.y - height / 2 + TILE_SIZE / 2, MAP_ROWS * TILE_SIZE - height));

    ctx.clearRect(0, 0, width, height);

    // 1. Draw Ground Tiles
    const startCol = Math.max(0, Math.floor(cameraX / TILE_SIZE));
    const endCol = Math.min(MAP_COLS, Math.ceil((cameraX + width) / TILE_SIZE));
    const startRow = Math.max(0, Math.floor(cameraY / TILE_SIZE));
    const endRow = Math.min(MAP_ROWS, Math.ceil((cameraY + height) / TILE_SIZE));

    for (let r = startRow; r < endRow; r++) {
        for (let c = startCol; c < endCol; c++) {
            const screenX = c * TILE_SIZE - cameraX;
            const screenY = r * TILE_SIZE - cameraY;
            const tile = townGrid[r][c];

            if (tile === 0) {
                ctx.fillStyle = (r + c) % 2 === 0 ? '#14532d' : '#166534';
                ctx.fillRect(screenX, screenY, TILE_SIZE, TILE_SIZE);
                if ((r * 7 + c * 13) % 5 === 0) {
                    ctx.fillStyle = '#22c55e';
                    ctx.fillRect(screenX + 14, screenY + 16, 2, 4);
                }
            } else if (tile === 1) {
                ctx.fillStyle = (r + c) % 2 === 0 ? '#334155' : '#475569';
                ctx.fillRect(screenX, screenY, TILE_SIZE, TILE_SIZE);
                ctx.strokeStyle = '#1e293b';
                ctx.lineWidth = 1;
                ctx.strokeRect(screenX, screenY, TILE_SIZE, TILE_SIZE);
            } else if (tile === 3) {
                ctx.fillStyle = '#0284c7';
                ctx.fillRect(screenX, screenY, TILE_SIZE, TILE_SIZE);
            } else if (tile === 4) {
                ctx.fillStyle = '#064e3b';
                ctx.fillRect(screenX, screenY, TILE_SIZE, TILE_SIZE);
                ctx.font = '26px sans-serif';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText('🌲', screenX + TILE_SIZE / 2, screenY + TILE_SIZE / 2);
            }
        }
    }

    // 2. Fountain
    const fountainScreenX = 15.5 * TILE_SIZE - cameraX;
    const fountainScreenY = 11.5 * TILE_SIZE - cameraY;
    if (fountainScreenX + 120 >= 0 && fountainScreenX - 120 <= width && fountainScreenY + 120 >= 0 && fountainScreenY - 120 <= height) {
        ctx.fillStyle = '#64748b';
        ctx.strokeStyle = '#94a3b8';
        ctx.lineWidth = 3;
        ctx.beginPath();
        ctx.ellipse(fountainScreenX, fountainScreenY, 46, 34, 0, 0, Math.PI * 2);
        ctx.fill();
        ctx.stroke();

        ctx.fillStyle = '#0284c7';
        ctx.beginPath();
        ctx.ellipse(fountainScreenX, fountainScreenY, 38, 26, 0, 0, Math.PI * 2);
        ctx.fill();

        const splashWave = Math.sin(fountainTick * 5) * 4;
        ctx.font = '32px sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText('⛲', fountainScreenX, fountainScreenY - 6 + splashWave);

        ctx.font = 'bold 10px monospace';
        ctx.fillStyle = '#38bdf8';
        ctx.fillText('[ ⛲ Air Mancur Pusat ]', fountainScreenX, fountainScreenY + 34);
    }

    // 3. Buildings
    townBuildings.forEach(b => {
        const minScreenX = b.area.minX * TILE_SIZE - cameraX;
        const minScreenY = b.area.minY * TILE_SIZE - cameraY;
        const bWidth = (b.area.maxX - b.area.minX + 1) * TILE_SIZE;
        const bHeight = (b.area.maxY - b.area.minY + 1) * TILE_SIZE;

        ctx.fillStyle = b.color;
        ctx.strokeStyle = b.accentColor;
        ctx.lineWidth = 3;
        ctx.fillRect(minScreenX, minScreenY, bWidth, bHeight);
        ctx.strokeRect(minScreenX, minScreenY, bWidth, bHeight);

        ctx.fillStyle = b.accentColor;
        ctx.fillRect(minScreenX, minScreenY, bWidth, 14);

        const doorScreenX = (b.doorX * TILE_SIZE) - cameraX;
        const doorScreenY = (b.doorY * TILE_SIZE) - cameraY;
        ctx.fillStyle = '#0f172a';
        ctx.fillRect(doorScreenX - 18, doorScreenY - 26, 36, 26);
        ctx.strokeStyle = b.accentColor;
        ctx.lineWidth = 2;
        ctx.strokeRect(doorScreenX - 18, doorScreenY - 26, 36, 26);

        ctx.font = 'bold 11px monospace';
        ctx.fillStyle = '#f8fafc';
        ctx.textAlign = 'center';
        ctx.fillText(`[ ${b.icon} ${b.name} ]`, minScreenX + bWidth / 2, minScreenY + 28);

        ctx.font = '36px sans-serif';
        ctx.textBaseline = 'middle';
        ctx.fillText(b.icon, minScreenX + bWidth / 2, minScreenY + bHeight / 2 + 8);
    });

    // 4. Hero
    const heroScreenX = hero.value.x - cameraX;
    const heroScreenY = hero.value.y - cameraY;

    ctx.fillStyle = 'rgba(0, 0, 0, 0.4)';
    ctx.beginPath();
    ctx.ellipse(heroScreenX + TILE_SIZE / 2, heroScreenY + TILE_SIZE - 4, 16, 7, 0, 0, Math.PI * 2);
    ctx.fill();

    const bobOffset = hero.value.isMoving ? (hero.value.animFrame % 2 === 0 ? -3 : 0) : 0;
    ctx.font = '32px monospace';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText('🧙', heroScreenX + TILE_SIZE / 2, heroScreenY + TILE_SIZE / 2 + bobOffset);

    ctx.font = 'bold 10px monospace';
    ctx.fillStyle = '#fef08a';
    ctx.fillText(props.player.name || 'Hero', heroScreenX + TILE_SIZE / 2, heroScreenY - 8);

    // 5. Ambient Tint
    ctx.fillStyle = 'rgba(254, 243, 199, 0.03)';
    ctx.fillRect(0, 0, width, height);

    // 6. Overhead Interactive Prompt
    if (nearbyBuilding.value) {
        const b = nearbyBuilding.value;
        const doorScreenX = (b.doorX * TILE_SIZE) - cameraX;
        const doorScreenY = (b.doorY * TILE_SIZE) - cameraY - 36;

        const text = `[ SPASI / E / KLIK ]: ${b.name}`;
        ctx.font = 'bold 12px monospace';
        const tw = ctx.measureText(text).width + 24;

        ctx.fillStyle = '#0f172a';
        ctx.strokeStyle = b.badgeColor;
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.roundRect(doorScreenX - tw / 2, doorScreenY - 14, tw, 28, 8);
        ctx.fill();
        ctx.stroke();

        ctx.fillStyle = '#fde047';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(text, doorScreenX, doorScreenY);
    }
};

const handleKeyDown = (e) => {
    if (e.key === 'Escape') {
        if (activeModal.value) {
            activeModal.value = null;
            e.preventDefault();
            return;
        }
    }
    if (activeModal.value) return;
    if (e.key in keys) keys[e.key] = true;
    if (['e', 'E', ' ', 'Enter'].includes(e.key)) {
        if (nearbyBuilding.value) {
            e.preventDefault();
            enterBuilding(nearbyBuilding.value);
        }
    }
};

const handleKeyUp = (e) => {
    if (e.key in keys) keys[e.key] = false;
};

const setTouchDirection = (dir, isDown) => {
    if (dir === 'up') keys.w = isDown;
    if (dir === 'down') keys.s = isDown;
    if (dir === 'left') keys.a = isDown;
    if (dir === 'right') keys.d = isDown;
};

const handleCanvasClick = () => {
    if (nearbyBuilding.value) enterBuilding(nearbyBuilding.value);
};

// API Actions
const buyItem = async (item) => {
    try {
        const response = await axios.post(route('tower.city.buy-item'), { item_id: item.id, quantity: 1 });
        const data = response.data;
        if (data.success) {
            playerCoins.value = data.remaining_coins;
            towerAudio.playHeal();
            setFeedback(data.message);
            const existing = inventoryList.value.find(i => i.item_id === item.id);
            if (existing) existing.quantity = data.inventory_item.quantity;
            else inventoryList.value.push({ item_id: item.id, name: item.name, quantity: data.inventory_item.quantity, quick_slot: data.inventory_item.quick_slot, effect_type: item.effect_type });
        }
    } catch (e) {
        setFeedback(e.response?.data?.message || 'Gagal membeli item.', true);
    }
};

const upgradeStat = async (statType) => {
    try {
        const response = await axios.post(route('tower.city.upgrade-stat'), { stat_type: statType });
        const data = response.data;
        if (data.success) {
            playerCoins.value = data.remaining_coins;
            playerAtk.value = data.stat_atk_bonus;
            playerDef.value = data.stat_def_bonus;
            towerAudio.playHitImpact(true);
            setFeedback(data.message);
        }
    } catch (e) {
        setFeedback(e.response?.data?.message || 'Gagal upgrade.', true);
    }
};

const activateRevengeAura = async () => {
    try {
        const response = await axios.post(route('tower.city.activate-revenge'));
        const data = response.data;
        if (data.success) {
            activeBuffs.value = data.active_buffs;
            failedWordsList.value = [];
            towerAudio.playVictory();
            setFeedback(data.message);
        }
    } catch (e) {
        setFeedback('Gagal mengaktifkan Revenge Aura.', true);
    }
};

const startFloorExpedition = (floorNum) => {
    router.visit(route('tower.floor', { floor: floorNum }));
};

onMounted(() => {
    setupTownLayout();
    resizeCanvas();
    if (canvasRef.value) ctx = canvasRef.value.getContext('2d');
    window.addEventListener('resize', resizeCanvas);
    window.addEventListener('keydown', handleKeyDown);
    window.addEventListener('keyup', handleKeyUp);
    animationFrameId = requestAnimationFrame(updateGame);
});

onUnmounted(() => {
    window.removeEventListener('resize', resizeCanvas);
    window.removeEventListener('keydown', handleKeyDown);
    window.removeEventListener('keyup', handleKeyUp);
    if (animationFrameId) cancelAnimationFrame(animationFrameId);
});
</script>

<template>
    <Head title="Lantai 0: Kota Lexicon Haven - Vocab Adventure" />

    <!-- TRUE FULL SCREEN CONTAINER -->
    <div class="fixed inset-0 w-screen h-screen overflow-hidden bg-slate-950 font-mono select-none">
        
        <!-- EDGE-TO-EDGE CANVAS -->
        <canvas
            ref="canvasRef"
            @click="handleCanvasClick"
            class="absolute inset-0 w-full h-full block cursor-crosshair bg-slate-950"
        ></canvas>

        <!-- ========================================================= -->
        <!-- 1. FLOATING TOP-LEFT: NAVIGATION & TOWN BADGE -->
        <!-- ========================================================= -->
        <div class="fixed top-3 left-3 flex items-center gap-2.5 z-30 pointer-events-none">
            <!-- Back to Dashboard -->
            <Link
                :href="route('dashboard')"
                class="pointer-events-auto p-2 px-3 bg-slate-900/90 hover:bg-slate-800 border border-slate-700/80 rounded-xl text-xs font-bold transition flex items-center gap-1.5 text-slate-200 shadow-xl backdrop-blur-md"
            >
                <span>🔙</span>
                <span class="hidden sm:inline">Keluar</span>
            </Link>

            <!-- Town Badge -->
            <div class="pointer-events-auto inline-flex items-center gap-1.5 bg-slate-900/90 text-amber-300 border border-amber-500/50 px-3 py-2 rounded-xl text-xs font-extrabold uppercase shadow-xl backdrop-blur-md">
                <span>🏰</span>
                <span>Lantai 0: Lexicon Haven</span>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- 2. FLOATING TOP-RIGHT: ECONOMY, STATS & AUDIO HUD -->
        <!-- ========================================================= -->
        <div class="fixed top-3 right-3 flex items-center gap-2 z-30 pointer-events-none">
            <!-- Dungeon Coins -->
            <div class="pointer-events-auto flex items-center gap-1.5 text-amber-300 bg-slate-900/90 border border-slate-700/80 px-3 py-2 rounded-xl text-xs font-bold shadow-xl backdrop-blur-md">
                <span class="text-base">🪙</span>
                <span>{{ playerCoins }} Koin</span>
            </div>

            <!-- Weapon & Armor Stats -->
            <div class="pointer-events-auto hidden sm:flex items-center gap-2 text-slate-300 bg-slate-900/90 border border-slate-700/80 px-3 py-2 rounded-xl text-xs font-bold shadow-xl backdrop-blur-md">
                <span class="text-red-400">🗡️ +{{ playerAtk }}</span>
                <span class="text-slate-600">|</span>
                <span class="text-sky-400">🛡️ +{{ playerDef }}</span>
            </div>

            <!-- Revenge Buff Pill -->
            <div v-if="activeBuffs.revenge_aura" class="pointer-events-auto text-purple-300 bg-purple-950/90 border border-purple-500/80 px-3 py-2 rounded-xl text-xs font-bold animate-pulse shadow-xl backdrop-blur-md">
                ⚡ +15%
            </div>

            <!-- Sound Toggle Button -->
            <button
                @click="toggleSound"
                class="pointer-events-auto p-2 px-2.5 bg-slate-900/90 hover:bg-slate-800 border border-slate-700/80 rounded-xl text-xs font-bold transition text-slate-300 shadow-xl backdrop-blur-md"
            >
                <span>{{ isMuted ? '🔇' : '🔊' }}</span>
            </button>
        </div>

        <!-- ========================================================= -->
        <!-- 3. FLOATING BOTTOM-LEFT: TOWN RADAR & HINTS -->
        <!-- ========================================================= -->
        <div class="fixed bottom-3 left-3 flex flex-col gap-1.5 z-30 pointer-events-none">
            <div class="pointer-events-auto bg-slate-900/90 border border-slate-700/80 px-3 py-1.5 rounded-xl text-xs font-extrabold text-emerald-300 shadow-xl backdrop-blur-md flex items-center gap-1.5">
                <span>🛡️</span>
                <span>Safe Hub (Kota Bebas Monster)</span>
            </div>
            <div class="hidden sm:flex text-[10px] text-slate-400 items-center gap-1.5 pl-1">
                <span>🕹️ WASD / Panah</span>
                <span>•</span>
                <span>Spasi / E / Klik: Masuk Bangunan</span>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- 4. BOTTOM-RIGHT: HERO VITAL HP BAR + BUILDING CHIPS + EXPANDABLE CARD -->
        <!-- ========================================================= -->
        <div class="fixed bottom-3 right-3 flex flex-col items-end gap-2 z-30 pointer-events-none">
            
            <!-- ATTACHED HUD ACTION CARD (DIRECTLY ON TOP OF BUTTONS) -->
            <div
                v-if="activeModal"
                class="pointer-events-auto max-w-md w-[calc(100vw-24px)] sm:w-[430px] bg-slate-900/95 border-2 border-amber-500/80 rounded-2xl shadow-2xl backdrop-blur-md p-4 text-slate-200 flex flex-col max-h-[calc(100vh-160px)] animate-slide-up"
            >
                <!-- CARD: ALCHEMIST SHOP -->
                <template v-if="activeModal === 'shop'">
                    <div class="flex justify-between items-center pb-3 border-b border-slate-800 mb-3">
                        <h3 class="text-base font-bold text-indigo-300 flex items-center gap-2">
                            <span>🧪</span> Alchemist Shop
                        </h3>
                        <button @click="activeModal = null" class="w-7 h-7 flex items-center justify-center bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white rounded-lg text-sm font-bold transition">✕</button>
                    </div>
                    <div class="space-y-2.5 overflow-y-auto flex-1 pr-1 mb-3">
                        <div v-for="item in shop_items.filter(i => i.type === 'consumable')" :key="item.id" class="bg-slate-950/80 border border-slate-800 p-2.5 rounded-xl flex items-center justify-between gap-2.5">
                            <div class="flex items-center gap-2">
                                <span class="text-xl">{{ item.code.includes('potion') ? '❤️' : (item.code.includes('freeze') ? '❄️' : '🔎') }}</span>
                                <div>
                                    <div class="font-bold text-xs text-slate-100">{{ item.name }}</div>
                                    <div class="text-[10px] text-slate-400 leading-tight">{{ item.description }}</div>
                                </div>
                            </div>
                            <button
                                @click="buyItem(item)"
                                :disabled="playerCoins < item.price_coins"
                                class="px-2.5 py-1.5 bg-indigo-600 hover:bg-indigo-500 disabled:opacity-40 text-white text-xs font-bold rounded-lg whitespace-nowrap transition shadow flex items-center gap-1"
                            >
                                <span>🪙</span>
                                <span>{{ item.price_coins }}</span>
                            </button>
                        </div>
                    </div>
                    <button @click="activeModal = null" class="w-full py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl transition">SELESAI BELANJA</button>
                </template>

                <!-- CARD: BLACKSMITH FORGE -->
                <template v-if="activeModal === 'blacksmith'">
                    <div class="flex justify-between items-center pb-3 border-b border-slate-800 mb-3">
                        <h3 class="text-base font-bold text-orange-300 flex items-center gap-2">
                            <span>⚒️</span> Blacksmith Forge
                        </h3>
                        <button @click="activeModal = null" class="w-7 h-7 flex items-center justify-center bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white rounded-lg text-sm font-bold transition">✕</button>
                    </div>
                    <div class="space-y-3 overflow-y-auto flex-1 mb-3">
                        <div class="bg-slate-950/80 border border-slate-800 p-3 rounded-xl flex items-center justify-between">
                            <div>
                                <div class="font-bold text-xs text-slate-100">Tempa Senjata (+5 ATK)</div>
                                <div class="text-[11px] text-slate-400">Bonus Saat Ini: <strong class="text-amber-300">+{{ playerAtk }}</strong></div>
                            </div>
                            <button
                                @click="upgradeStat('atk')"
                                :disabled="playerCoins < (100 + (playerAtk * 50))"
                                class="px-3 py-1.5 bg-orange-600 hover:bg-orange-500 disabled:opacity-40 text-white text-xs font-bold rounded-lg transition shadow"
                            >
                                🪙 {{ 100 + (playerAtk * 50) }}
                            </button>
                        </div>
                        <div class="bg-slate-950/80 border border-slate-800 p-3 rounded-xl flex items-center justify-between">
                            <div>
                                <div class="font-bold text-xs text-slate-100">Tempa Zirah (+3 DEF)</div>
                                <div class="text-[11px] text-slate-400">Bonus Saat Ini: <strong class="text-sky-300">+{{ playerDef }}</strong></div>
                            </div>
                            <button
                                @click="upgradeStat('def')"
                                :disabled="playerCoins < (100 + (playerDef * 50))"
                                class="px-3 py-1.5 bg-sky-600 hover:bg-sky-500 disabled:opacity-40 text-white text-xs font-bold rounded-lg transition shadow"
                            >
                                🪙 {{ 100 + (playerDef * 50) }}
                            </button>
                        </div>
                    </div>
                    <button @click="activeModal = null" class="w-full py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl transition">SELESAI MENEMPA</button>
                </template>

                <!-- CARD: LEXIDEX SANCTUARY -->
                <template v-if="activeModal === 'sanctuary'">
                    <div class="flex justify-between items-center pb-3 border-b border-slate-800 mb-3">
                        <h3 class="text-base font-bold text-purple-300 flex items-center gap-2">
                            <span>📚</span> LexiDex Sanctuary
                        </h3>
                        <button @click="activeModal = null" class="w-7 h-7 flex items-center justify-center bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white rounded-lg text-sm font-bold transition">✕</button>
                    </div>
                    <p class="text-xs text-slate-300 mb-2 leading-relaxed">Pelajari kata yang salah untuk mengaktifkan <strong>Revenge Aura (+15% ATK)</strong>:</p>
                    <div class="bg-slate-950/80 border border-slate-800 p-2.5 rounded-xl overflow-y-auto flex-1 mb-3 space-y-1.5 max-h-48">
                        <div v-if="failedWordsList.length === 0" class="text-xs text-slate-500 text-center py-4 italic">Semua kata sudah dikuasai! Kamu siap bertualang.</div>
                        <div v-for="fw in failedWordsList" :key="fw.id" class="border-b border-slate-800 py-1.5 last:border-none text-xs flex justify-between items-center">
                            <span class="font-bold text-slate-200 uppercase">{{ fw.headword }}</span>
                            <span class="text-slate-400 truncate max-w-[200px] text-[11px]">{{ fw.meaning }}</span>
                        </div>
                    </div>
                    <div class="flex flex-col gap-2">
                        <button v-if="failedWordsList.length > 0" @click="activateRevengeAura" class="w-full py-2 bg-purple-600 hover:bg-purple-500 text-white text-xs font-bold rounded-xl transition shadow-lg shadow-purple-600/30">⚡ AKTIFKAN REVENGE AURA (+15%)</button>
                        <button @click="activeModal = null" class="w-full py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl transition">TUTUP</button>
                    </div>
                </template>

                <!-- CARD: TOWER CHECKPOINT GATE -->
                <template v-if="activeModal === 'gate'">
                    <div class="flex justify-between items-center pb-3 border-b border-slate-800 mb-3">
                        <h3 class="text-base font-bold text-amber-400 flex items-center gap-2">
                            <span>🚪</span> Gerbang Ekspedisi Menara
                        </h3>
                        <button @click="activeModal = null" class="w-7 h-7 flex items-center justify-center bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white rounded-lg text-sm font-bold transition">✕</button>
                    </div>
                    <p class="text-xs text-slate-300 mb-3">Pilih checkpoint untuk melanjutkan pendakian:</p>
                    <div class="grid grid-cols-3 gap-2 overflow-y-auto flex-1 mb-3 max-h-48">
                        <button
                            v-for="cp in checkpoints"
                            :key="cp"
                            @click="startFloorExpedition(cp)"
                            class="p-2.5 bg-slate-950/80 hover:bg-amber-500/20 border border-slate-700 hover:border-amber-400 text-slate-200 hover:text-amber-300 rounded-xl text-xs font-bold transition flex flex-col items-center gap-1 shadow"
                        >
                            <span class="text-base">🏰</span>
                            <span>Lantai {{ cp }}</span>
                        </button>
                    </div>
                    <button @click="activeModal = null" class="w-full py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl transition">BATAL</button>
                </template>

                <!-- CARD: RANSEL IN CITY -->
                <template v-if="activeModal === 'backpack'">
                    <div class="flex justify-between items-center pb-3 border-b border-slate-800 mb-3">
                        <h3 class="text-base font-bold text-amber-300 flex items-center gap-2">
                            <span>🎒</span> Ransel Petualang
                        </h3>
                        <button @click="activeModal = null" class="w-7 h-7 flex items-center justify-center bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white rounded-lg text-sm font-bold transition">✕</button>
                    </div>
                    <div class="space-y-2 overflow-y-auto flex-1 pr-1 mb-3">
                        <div v-if="inventoryList.length === 0" class="text-xs text-slate-500 text-center py-6 italic">Ranselmu masih kosong. Beli item di Alchemist Shop Kota!</div>
                        <div v-for="item in inventoryList" :key="item.item_id" class="bg-slate-950/80 border border-slate-800 p-2.5 rounded-xl flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <span class="text-xl">{{ item.name.includes('Health') ? '❤️' : (item.name.includes('Freeze') ? '❄️' : '🔎') }}</span>
                                <div>
                                    <div class="text-xs font-bold text-slate-100">{{ item.name }}</div>
                                    <div class="text-[10px] text-slate-400">Jumlah: <strong class="text-amber-300">{{ item.quantity }}</strong></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <button @click="activeModal = null" class="w-full py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl transition">TUTUP RANSEL</button>
                </template>
            </div>
            
            <!-- Fast Building & Ransel Access Chips (Top Row of Bottom-Right) -->
            <div class="pointer-events-auto flex flex-wrap gap-1 bg-slate-900/90 border border-slate-700/80 p-1.5 rounded-2xl shadow-xl backdrop-blur-md">
                <button
                    v-for="b in townBuildings"
                    :key="b.id"
                    @click="activeModal = activeModal === b.id ? null : b.id"
                    class="p-1.5 px-2.5 rounded-xl text-xs font-bold transition flex items-center gap-1 shadow border"
                    :class="activeModal === b.id ? 'bg-amber-600 text-white border-amber-400 ring-2 ring-amber-400/40' : 'bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white border-slate-700'"
                >
                    <span>{{ b.icon }}</span>
                    <span class="hidden md:inline">{{ b.name.split(' ')[0] }}</span>
                </button>

                <!-- Ransel Button in Town -->
                <button
                    @click="activeModal = activeModal === 'backpack' ? null : 'backpack'"
                    class="p-1.5 px-2.5 rounded-xl text-xs font-bold transition flex items-center gap-1 shadow border"
                    :class="activeModal === 'backpack' ? 'bg-amber-600 text-white border-amber-400 ring-2 ring-amber-400/40' : 'bg-slate-800 hover:bg-slate-700 text-amber-300 border-slate-700'"
                >
                    <span>🎒</span>
                    <span class="hidden md:inline">Ransel</span>
                </button>
            </div>

            <!-- HERO VITAL HP BAR PILL (BOTTOM-RIGHT) -->
            <div class="pointer-events-auto bg-slate-900/90 border border-slate-700/80 p-2.5 px-3.5 rounded-2xl shadow-xl backdrop-blur-md flex items-center gap-3">
                <div class="flex items-center gap-1.5">
                    <span class="text-xl">🧙</span>
                    <div class="flex flex-col">
                        <span class="text-xs font-extrabold text-amber-300 leading-none">Lv.{{ player.level || 1 }} {{ player.name || 'Hero' }}</span>
                        <span class="text-[9px] text-emerald-400 font-bold mt-0.5">❤️ SEHAT</span>
                    </div>
                </div>

                <!-- Animated HP Bar -->
                <div class="flex flex-col gap-0.5">
                    <div class="flex justify-between items-center text-[10px] font-bold text-slate-300">
                        <span class="text-emerald-400">❤️ HP</span>
                        <span>{{ playerHp }}/{{ playerMaxHp }}</span>
                    </div>
                    <div class="w-28 md:w-36 bg-slate-950 rounded-full h-3 p-0.5 border border-slate-800 overflow-hidden">
                        <div
                            class="h-full rounded-full bg-emerald-500 transition-all duration-300"
                            :style="{ width: `${Math.max(0, (playerHp / playerMaxHp) * 100)}%` }"
                        ></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Floating Interaction Prompt when near door -->
        <div
            v-if="nearbyBuilding"
            class="fixed top-16 left-1/2 -translate-x-1/2 bg-slate-900/95 border-2 border-amber-400 text-white px-4 py-2 rounded-2xl shadow-2xl flex items-center gap-2.5 animate-bounce cursor-pointer z-30"
            @click="enterBuilding(nearbyBuilding)"
        >
            <span class="text-xl">{{ nearbyBuilding.icon }}</span>
            <div>
                <div class="text-[10px] font-bold text-amber-300 uppercase">Tekan [SPASI] / Klik untuk Masuk:</div>
                <div class="text-xs font-extrabold text-white">{{ nearbyBuilding.name }}</div>
            </div>
            <span class="px-2 py-0.5 bg-amber-500 text-slate-950 text-[11px] font-black rounded-lg">MASUK ➔</span>
        </div>

        <!-- Feedback Alert Toast -->
        <div v-if="actionFeedback" class="fixed top-24 left-1/2 -translate-x-1/2 z-40 p-2.5 px-6 rounded-2xl text-center text-xs font-bold transition-all shadow-2xl backdrop-blur-md" :class="actionFeedback.isError ? 'bg-red-950/90 border-2 border-red-500 text-red-200' : 'bg-emerald-950/90 border-2 border-emerald-500 text-emerald-200'">
            {{ actionFeedback.msg }}
        </div>

        <!-- Mobile Touch Controls -->
        <div class="sm:hidden fixed bottom-24 left-3 right-3 flex items-center justify-between z-30 pointer-events-none">
            <div class="grid grid-cols-3 gap-1 w-28 h-28 select-none pointer-events-auto bg-slate-900/80 backdrop-blur-md p-1.5 rounded-2xl border border-slate-700/80 shadow-2xl">
                <div></div>
                <button @touchstart.prevent="setTouchDirection('up', true)" @touchend.prevent="setTouchDirection('up', false)" class="bg-slate-800 active:bg-amber-500 active:text-slate-950 text-slate-200 rounded-xl text-sm font-bold flex items-center justify-center">⬆️</button>
                <div></div>
                <button @touchstart.prevent="setTouchDirection('left', true)" @touchend.prevent="setTouchDirection('left', false)" class="bg-slate-800 active:bg-amber-500 active:text-slate-950 text-slate-200 rounded-xl text-sm font-bold flex items-center justify-center">⬅️</button>
                <div class="flex items-center justify-center text-[10px] text-slate-500">🕹️</div>
                <button @touchstart.prevent="setTouchDirection('right', true)" @touchend.prevent="setTouchDirection('right', false)" class="bg-slate-800 active:bg-amber-500 active:text-slate-950 text-slate-200 rounded-xl text-sm font-bold flex items-center justify-center">➡️</button>
                <div></div>
                <button @touchstart.prevent="setTouchDirection('down', true)" @touchend.prevent="setTouchDirection('down', false)" class="bg-slate-800 active:bg-amber-500 active:text-slate-950 text-slate-200 rounded-xl text-sm font-bold flex items-center justify-center">⬇️</button>
                <div></div>
            </div>

            <button
                @click="nearbyBuilding ? enterBuilding(nearbyBuilding) : null"
                :disabled="!nearbyBuilding"
                class="pointer-events-auto w-20 h-20 rounded-2xl bg-amber-500 disabled:opacity-30 disabled:bg-slate-800 text-slate-950 disabled:text-slate-400 font-extrabold text-xs shadow-2xl flex flex-col items-center justify-center gap-1 active:scale-95 transition"
            >
                <span class="text-xl">{{ nearbyBuilding ? nearbyBuilding.icon : '✋' }}</span>
                <span>{{ nearbyBuilding ? 'MASUK' : 'DEKATI' }}</span>
            </button>
        </div>
    </div>
</template>

<style scoped>
@keyframes slideUp {
    from { opacity: 0; transform: translateY(16px); }
    to { opacity: 1; transform: translateY(0); }
}
.animate-slide-up {
    animation: slideUp 0.2s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}
</style>
