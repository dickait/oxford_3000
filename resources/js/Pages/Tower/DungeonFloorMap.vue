<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import { towerAudio } from '@/Utils/towerAudio';

const props = defineProps({
    floor: {
        type: Object,
        required: true,
    },
    player: {
        type: Object,
        required: true,
    },
    quick_items: {
        type: Array,
        default: () => [],
    },
    mystery_chest: {
        type: Object,
        default: null,
    },
});

// Canvas & Engine Refs
const canvasRef = ref(null);
let ctx = null;
let animationFrameId = null;

// Map Dimensions in Tiles (32x24 Map Grid)
const MAP_COLS = 32;
const MAP_ROWS = 24;
const TILE_SIZE = 40; // 40px per tile

// Player State & Physics
const playerHp = ref(props.player.current_hp);
const playerMaxHp = ref(props.player.max_hp);
const playerCoins = ref(props.player.coins);
const clearedCamps = ref([...props.player.cleared_camps]);
const hasBossKey = ref(props.player.has_boss_key);
const activeBuffs = ref({ ...props.player.active_buffs });

// Hero 2D Position & Smooth Movement
const hero = ref({
    x: 4 * TILE_SIZE,
    y: 4 * TILE_SIZE,
    targetX: 4 * TILE_SIZE,
    targetY: 4 * TILE_SIZE,
    speed: 180, // pixels per second
    direction: 'down', // 'down' | 'up' | 'left' | 'right'
    isMoving: false,
    animFrame: 0,
    animTimer: 0,
});

// Key Press State for Real-Time 2D Walking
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

// Fog of War (Grid of visited tiles)
const fogGrid = ref(Array.from({ length: MAP_ROWS }, () => Array(MAP_COLS).fill(false)));

// Static World Map Layout (0 = Stone Floor, 1 = Wall/Cobblestone Brick, 2 = Path, 3 = Water/Void)
const mapGrid = Array.from({ length: MAP_ROWS }, (_, r) =>
    Array.from({ length: MAP_COLS }, (_, c) => {
        // Outer boundaries
        if (r === 0 || r === MAP_ROWS - 1 || c === 0 || c === MAP_COLS - 1) return 1;
        // Inner dungeon pillars / decorative walls
        if (r % 6 === 0 && c % 6 === 0) return 1;
        if ((r === 6 || r === 18) && c > 4 && c < 26 && c !== 15) return 1;
        return 0; // Walkable stone floor
    })
);

// Map Interactive Nodes (Coordinates in World Pixels)
const mapNodes = computed(() => {
    const camps = props.floor.camps_config || [];
    return [
        {
            id: 'camp_1',
            type: 'camp',
            name: camps[0]?.name || 'Camp 1: Slime Outpost',
            tileX: 7,
            tileY: 3,
            icon: '🏕️',
            cleared: clearedCamps.value.includes('camp_1'),
        },
        {
            id: 'camp_2',
            type: 'camp',
            name: camps[1]?.name || 'Camp 2: Bat Nest',
            tileX: 24,
            tileY: 4,
            icon: '🏕️',
            cleared: clearedCamps.value.includes('camp_2'),
        },
        {
            id: 'campfire',
            type: 'campfire',
            name: 'Api Unggun (Rest & Study)',
            tileX: 15,
            tileY: 11,
            icon: '🔥',
            cleared: false,
        },
        {
            id: 'chest',
            type: 'chest',
            name: 'Peti Kata Rahasia',
            tileX: 6,
            tileY: 14,
            icon: '📦',
            cleared: false,
        },
        {
            id: 'camp_3',
            type: 'camp',
            name: camps[2]?.name || 'Camp 3: Goblin Camp',
            tileX: 10,
            tileY: 20,
            icon: '🏕️',
            cleared: clearedCamps.value.includes('camp_3'),
        },
        {
            id: 'camp_4',
            type: 'camp',
            name: camps[3]?.name || 'Camp 4: Alpha Wolf (Boss Key)',
            tileX: 20,
            tileY: 19,
            icon: '🏕️',
            cleared: clearedCamps.value.includes('camp_4'),
        },
        {
            id: 'boss_gate',
            type: 'boss_gate',
            name: 'Gerbang Ruang Raid Boss',
            tileX: 27,
            tileY: 12,
            icon: isBossUnlocked.value ? '🚪' : '🔒',
            cleared: false,
        },
    ];
});

// Boss Unlock Condition
const isBossUnlocked = computed(() => {
    return clearedCamps.value.length >= (props.floor.total_camps || 4) && hasBossKey.value;
});

// Active Node Near Hero (Radius <= 65px)
const nearbyNode = computed(() => {
    return mapNodes.value.find(node => {
        const nodeX = node.tileX * TILE_SIZE + TILE_SIZE / 2;
        const nodeY = node.tileY * TILE_SIZE + TILE_SIZE / 2;
        const heroCenterX = hero.value.x + TILE_SIZE / 2;
        const heroCenterY = hero.value.y + TILE_SIZE / 2;
        const dist = Math.hypot(nodeX - heroCenterX, nodeY - heroCenterY);
        return dist <= 68;
    });
});

// Modals
const showCampfireModal = ref(false);
const showChestModal = ref(false);
const campfireMessage = ref(null);
const chestMessage = ref(null);
const typedAnagram = ref('');

// Reveal Fog of War around hero
const updateFogOfWar = () => {
    const centerTileX = Math.floor((hero.value.x + TILE_SIZE / 2) / TILE_SIZE);
    const centerTileY = Math.floor((hero.value.y + TILE_SIZE / 2) / TILE_SIZE);

    const radius = 4;
    for (let r = -radius; r <= radius; r++) {
        for (let c = -radius; c <= radius; c++) {
            if (r * r + c * c <= radius * radius + 1) {
                const targetY = centerTileY + r;
                const targetX = centerTileX + c;
                if (targetY >= 0 && targetY < MAP_ROWS && targetX >= 0 && targetX < MAP_COLS) {
                    fogGrid.value[targetY][targetX] = true;
                }
            }
        }
    }
};

// Check Tile Walkability (Collision)
const isWalkable = (pixelX, pixelY) => {
    const margin = 8;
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
        if (mapGrid[r][c] === 1) return false; // Wall
    }
    return true;
};

// Update Game Physics on Each Frame
let lastTime = performance.now();
const updateGame = (now) => {
    const dt = Math.min((now - lastTime) / 1000, 0.1);
    lastTime = now;

    if (!showCampfireModal.value && !showChestModal.value) {
        let dx = 0;
        let dy = 0;

        if (keys.w || keys.ArrowUp) { dy -= 1; hero.value.direction = 'up'; }
        if (keys.s || keys.ArrowDown) { dy += 1; hero.value.direction = 'down'; }
        if (keys.a || keys.ArrowLeft) { dx -= 1; hero.value.direction = 'left'; }
        if (keys.d || keys.ArrowRight) { dx += 1; hero.value.direction = 'right'; }

        if (dx !== 0 && dy !== 0) {
            dx *= 0.7071;
            dy *= 0.7071;
        }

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

            // X-axis collision
            if (isWalkable(nextX, hero.value.y)) {
                hero.value.x = nextX;
            }
            // Y-axis collision
            if (isWalkable(hero.value.x, nextY)) {
                hero.value.y = nextY;
            }

            updateFogOfWar();
        } else {
            hero.value.isMoving = false;
            hero.value.animFrame = 0;
        }
    }

    renderMap();
    animationFrameId = requestAnimationFrame(updateGame);
};

// Render 2D Top-Down Dungeon Tilemap on Canvas
const renderMap = () => {
    if (!ctx || !canvasRef.value) return;

    const width = canvasRef.value.width;
    const height = canvasRef.value.height;

    // Camera follow hero (Center camera on player)
    const cameraX = Math.max(0, Math.min(hero.value.x - width / 2 + TILE_SIZE / 2, MAP_COLS * TILE_SIZE - width));
    const cameraY = Math.max(0, Math.min(hero.value.y - height / 2 + TILE_SIZE / 2, MAP_ROWS * TILE_SIZE - height));

    ctx.clearRect(0, 0, width, height);

    // 1. Render Tiles (Stone floors & Walls)
    const startCol = Math.max(0, Math.floor(cameraX / TILE_SIZE));
    const endCol = Math.min(MAP_COLS, Math.ceil((cameraX + width) / TILE_SIZE));
    const startRow = Math.max(0, Math.floor(cameraY / TILE_SIZE));
    const endRow = Math.min(MAP_ROWS, Math.ceil((cameraY + height) / TILE_SIZE));

    for (let r = startRow; r < endRow; r++) {
        for (let c = startCol; c < endCol; c++) {
            const screenX = c * TILE_SIZE - cameraX;
            const screenY = r * TILE_SIZE - cameraY;
            const isRevealed = fogGrid.value[r][c];

            if (!isRevealed) {
                ctx.fillStyle = '#020617'; // Pitch black fog
                ctx.fillRect(screenX, screenY, TILE_SIZE, TILE_SIZE);
                continue;
            }

            const tileType = mapGrid[r][c];
            if (tileType === 1) {
                // Wall Brick (Dungeon Wall)
                ctx.fillStyle = '#1e293b';
                ctx.fillRect(screenX, screenY, TILE_SIZE, TILE_SIZE);

                ctx.strokeStyle = '#334155';
                ctx.lineWidth = 2;
                ctx.strokeRect(screenX + 1, screenY + 1, TILE_SIZE - 2, TILE_SIZE - 2);

                // Brick line pattern
                ctx.fillStyle = '#0f172a';
                ctx.fillRect(screenX + 4, screenY + 12, TILE_SIZE - 8, 2);
                ctx.fillRect(screenX + 4, screenY + 26, TILE_SIZE - 8, 2);
            } else {
                // Walkable Stone Dungeon Floor
                ctx.fillStyle = (r + c) % 2 === 0 ? '#0f172a' : '#111827';
                ctx.fillRect(screenX, screenY, TILE_SIZE, TILE_SIZE);

                // Subtle floor grid border
                ctx.strokeStyle = '#1e293b';
                ctx.lineWidth = 1;
                ctx.strokeRect(screenX, screenY, TILE_SIZE, TILE_SIZE);
            }
        }
    }

    // 2. Render Interactive Map Nodes (Camps, Chest, Campfire, Boss Gate)
    mapNodes.value.forEach(node => {
        const screenX = node.tileX * TILE_SIZE - cameraX;
        const screenY = node.tileY * TILE_SIZE - cameraY;
        const isRevealed = fogGrid.value[node.tileY][node.tileX];

        if (!isRevealed) return;

        // Tile base ground highlight
        ctx.fillStyle = node.cleared ? 'rgba(30, 41, 59, 0.4)' : 'rgba(245, 158, 11, 0.15)';
        ctx.beginPath();
        ctx.arc(screenX + TILE_SIZE / 2, screenY + TILE_SIZE / 2, TILE_SIZE * 0.7, 0, Math.PI * 2);
        ctx.fill();

        // Node Icon & Text
        ctx.font = '24px monospace';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(node.icon, screenX + TILE_SIZE / 2, screenY + TILE_SIZE / 2);

        // Cleared Badge
        if (node.cleared) {
            ctx.font = '12px sans-serif';
            ctx.fillText('✅', screenX + TILE_SIZE - 4, screenY + 8);
        }

        // Label above node
        ctx.font = '10px monospace';
        ctx.fillStyle = node.cleared ? '#64748b' : '#fcd34d';
        ctx.fillText(node.name.split(':')[0], screenX + TILE_SIZE / 2, screenY - 6);
    });

    // 3. Render Player Hero (2D 8-bit Character with shadow)
    const heroScreenX = hero.value.x - cameraX;
    const heroScreenY = hero.value.y - cameraY;

    // Character Shadow
    ctx.fillStyle = 'rgba(0, 0, 0, 0.4)';
    ctx.beginPath();
    ctx.ellipse(
        heroScreenX + TILE_SIZE / 2,
        heroScreenY + TILE_SIZE - 4,
        14,
        6,
        0,
        0,
        Math.PI * 2
    );
    ctx.fill();

    // Hero 2D Avatar Sprite
    const bobOffset = hero.value.isMoving ? (hero.value.animFrame % 2 === 0 ? -3 : 0) : 0;
    ctx.font = '28px monospace';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText('🧙', heroScreenX + TILE_SIZE / 2, heroScreenY + TILE_SIZE / 2 + bobOffset);

    // 4. Torchlight / Halo Light Gradient around Player
    const grad = ctx.createRadialGradient(
        heroScreenX + TILE_SIZE / 2,
        heroScreenY + TILE_SIZE / 2,
        TILE_SIZE * 1.5,
        heroScreenX + TILE_SIZE / 2,
        heroScreenY + TILE_SIZE / 2,
        TILE_SIZE * 4.2
    );
    grad.addColorStop(0, 'rgba(0, 0, 0, 0)');
    grad.addColorStop(0.6, 'rgba(2, 6, 23, 0.4)');
    grad.addColorStop(1, 'rgba(2, 6, 23, 0.95)');

    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, width, height);

    // 5. Floating Interactive Action Bubble above nearby node
    if (nearbyNode.value) {
        const node = nearbyNode.value;
        const nodeScreenX = node.tileX * TILE_SIZE - cameraX + TILE_SIZE / 2;
        const nodeScreenY = node.tileY * TILE_SIZE - cameraY - 14;

        ctx.fillStyle = '#f59e0b';
        ctx.strokeStyle = '#78350f';
        ctx.lineWidth = 2;

        const text = `[ E / SPASI ]: ${node.name}`;
        ctx.font = 'bold 11px monospace';
        const tw = ctx.measureText(text).width + 16;

        ctx.fillRect(nodeScreenX - tw / 2, nodeScreenY - 10, tw, 20);
        ctx.strokeRect(nodeScreenX - tw / 2, nodeScreenY - 10, tw, 20);

        ctx.fillStyle = '#020617';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(text, nodeScreenX, nodeScreenY);
    }
};

// Keyboard Listeners for Smooth 2D Movement
const handleKeyDown = (e) => {
    if (showCampfireModal.value || showChestModal.value) return;

    if (e.key in keys) {
        keys[e.key] = true;
        e.preventDefault();
    } else if (e.key === ' ' || e.key === 'e' || e.key === 'Enter') {
        interactWithNearbyNode();
        e.preventDefault();
    }
};

const handleKeyUp = (e) => {
    if (e.key in keys) {
        keys[e.key] = false;
    }
};

// Virtual Mobile Joystick Dragging / Touch
const touchMove = (dx, dy) => {
    hero.value.x = Math.max(0, Math.min(hero.value.x + dx * 20, (MAP_COLS - 1) * TILE_SIZE));
    hero.value.y = Math.max(0, Math.min(hero.value.y + dy * 20, (MAP_ROWS - 1) * TILE_SIZE));
    updateFogOfWar();
};

// Interact with nearby node
const interactWithNearbyNode = () => {
    const node = nearbyNode.value;
    if (!node) return;

    if (node.type === 'camp') {
        if (node.cleared) {
            alert('Camp ini sudah kamu taklukkan!');
            return;
        }
        router.visit(route('tower.arena', {
            floor: props.floor.floor_number,
            camp_id: node.id,
        }));
    } else if (node.type === 'boss_gate') {
        if (!isBossUnlocked.value) {
            alert('Gerbang Boss masih terkunci! Bersihkan semua 4 camp dan dapatkan Boss Key terlebih dahulu.');
            return;
        }
        router.visit(route('tower.arena', {
            floor: props.floor.floor_number,
        }));
    } else if (node.type === 'campfire') {
        showCampfireModal.value = true;
    } else if (node.type === 'chest') {
        showChestModal.value = true;
    }
};

// Campfire Actions
const doCampfireRest = async () => {
    try {
        const response = await axios.post(route('tower.campfire.rest'));
        playerHp.value = response.data.player_current_hp;
        towerAudio.playHeal();
        campfireMessage.value = response.data.message;
    } catch (e) {
        campfireMessage.value = 'Gagal istirahat.';
    }
};

const doCampfireStudy = async () => {
    try {
        const response = await axios.post(route('tower.campfire.study'));
        activeBuffs.value = response.data.active_buffs;
        towerAudio.playVictory();
        campfireMessage.value = response.data.message;
    } catch (e) {
        campfireMessage.value = 'Gagal meditasi.';
    }
};

// Mystery Chest Solve Action
const solveChestAnagram = async () => {
    if (!props.mystery_chest) return;

    try {
        const response = await axios.post(route('tower.chest.open'), {
            word_sense_id: props.mystery_chest.sense_id,
            solved_word: typedAnagram.value,
        });

        playerCoins.value = response.data.total_coins;
        towerAudio.playVictory();
        chestMessage.value = response.data.message;
        setTimeout(() => {
            showChestModal.value = false;
        }, 1800);
    } catch (e) {
        towerAudio.playPlayerHurt();
        chestMessage.value = e.response?.data?.message || 'Jawaban salah!';
    }
};

onMounted(() => {
    if (canvasRef.value) {
        ctx = canvasRef.value.getContext('2d');
        canvasRef.value.width = 720;
        canvasRef.value.height = 480;
    }

    updateFogOfWar();
    lastTime = performance.now();
    animationFrameId = requestAnimationFrame(updateGame);

    window.addEventListener('keydown', handleKeyDown);
    window.addEventListener('keyup', handleKeyUp);
});

onUnmounted(() => {
    if (animationFrameId) {
        cancelAnimationFrame(animationFrameId);
    }
    window.removeEventListener('keydown', handleKeyDown);
    window.removeEventListener('keyup', handleKeyUp);
});
</script>

<template>
    <Head :title="`2D Map: Lantai ${floor.floor_number} (${floor.name}) - Vocab Adventure`" />

    <div class="min-h-screen bg-slate-950 text-slate-100 font-mono select-none flex flex-col justify-between p-3 md:p-6 relative overflow-hidden">
        
        <!-- Header HUD -->
        <header class="flex items-center justify-between bg-slate-900/90 border-2 border-slate-700/80 rounded-xl p-3 px-4 shadow-xl backdrop-blur-md max-w-4xl w-full mx-auto">
            <div class="flex items-center gap-3">
                <Link
                    :href="route('tower.city')"
                    class="p-1.5 px-3 bg-slate-800 hover:bg-slate-700 border border-slate-600 rounded-lg text-xs font-bold transition flex items-center gap-1.5"
                >
                    <span>🏛️</span>
                    <span>Kembali ke Kota</span>
                </Link>
                <span class="text-xs md:text-sm font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30 px-2.5 py-1 rounded">
                    Lantai {{ floor.floor_number }}: {{ floor.name }} (CEFR {{ floor.recommended_cefr }})
                </span>
            </div>

            <div class="flex items-center gap-3">
                <div class="flex items-center gap-1.5 text-xs text-amber-300 font-bold bg-slate-800 px-3 py-1 rounded-lg border border-slate-700">
                    <span>🪙</span>
                    <span>{{ playerCoins }} Koin</span>
                </div>
                <div class="flex items-center gap-1.5 text-xs font-bold px-2.5 py-1 rounded-lg border" :class="hasBossKey ? 'bg-amber-500/20 border-amber-400 text-amber-300' : 'bg-slate-800 border-slate-700 text-slate-500'">
                    <span>🔑</span>
                    <span>{{ hasBossKey ? 'Boss Key OK' : 'No Key' }}</span>
                </div>
            </div>
        </header>

        <!-- Main 2D Top-Down HTML5 Canvas Game Engine Stage -->
        <main class="flex-1 flex flex-col justify-center items-center my-3 max-w-4xl w-full mx-auto relative">
            <div class="w-full bg-slate-900 border-2 border-slate-700 rounded-2xl p-2 md:p-3 shadow-2xl relative overflow-hidden flex flex-col items-center">
                
                <!-- 2D Canvas Viewport -->
                <canvas
                    ref="canvasRef"
                    class="rounded-xl border-2 border-slate-800 bg-slate-950 w-full max-w-[720px] aspect-[3/2] shadow-inner cursor-crosshair"
                ></canvas>

                <!-- Status Interaction Bar Below Canvas -->
                <div class="mt-2.5 w-full flex items-center justify-between bg-slate-950 p-2.5 px-4 rounded-xl border border-slate-800 text-xs">
                    <div v-if="nearbyNode" class="flex items-center gap-2">
                        <span class="text-base">{{ nearbyNode.icon }}</span>
                        <span class="font-bold text-amber-300">{{ nearbyNode.name }}</span>
                        <span class="text-slate-400 text-[11px]">(Dekat Karakter)</span>
                    </div>
                    <div v-else class="text-slate-400 text-[11px] flex items-center gap-2">
                        <span class="text-amber-400 font-bold">⌨️ KONTROL:</span>
                        <span>Gunakan tombol <strong class="text-slate-200">WASD / Panah</strong> untuk berjalan di peta 2D.</span>
                    </div>

                    <button
                        v-if="nearbyNode"
                        @click="interactWithNearbyNode"
                        class="px-4 py-1.5 bg-gradient-to-r from-amber-500 to-yellow-400 hover:from-amber-600 hover:to-yellow-500 text-slate-950 font-black rounded-lg text-xs transition shadow-md shadow-amber-500/20"
                    >
                        INTERAKSI [Spasi / E]
                    </button>
                </div>
            </div>
        </main>

        <!-- Bottom Controller & Player HUD -->
        <footer class="bg-slate-900/90 border-2 border-slate-700/80 rounded-xl p-3 md:p-4 shadow-xl backdrop-blur-md max-w-4xl w-full mx-auto">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-center">
                <!-- Player HP & Buffs -->
                <div>
                    <div class="flex justify-between items-center text-xs font-bold mb-1">
                        <span class="text-emerald-400">🧙 HERO (Posisi: {{ Math.floor(hero.x/40) }}, {{ Math.floor(hero.y/40) }})</span>
                        <span class="text-slate-300">{{ playerHp }} / {{ playerMaxHp }} HP</span>
                    </div>
                    <div class="w-full bg-slate-950 rounded-full h-3 p-0.5 border border-slate-800 overflow-hidden mb-1.5">
                        <div
                            class="h-full rounded-full bg-emerald-500 transition-all duration-300"
                            :style="{ width: `${Math.max(0, (playerHp / playerMaxHp) * 100)}%` }"
                        ></div>
                    </div>
                    <div class="flex items-center gap-3 text-xs text-slate-400">
                        <span>Camp Selesai: <strong class="text-amber-300">{{ clearedCamps.length }} / {{ floor.total_camps }}</strong></span>
                        <span v-if="activeBuffs.atk_multiplier" class="text-orange-400 font-bold">⚡ ATK Buff Aktif</span>
                    </div>
                </div>

                <!-- On-Screen Virtual D-Pad (For Mobile / Touch) -->
                <div class="flex justify-center md:justify-end items-center gap-2">
                    <div class="grid grid-cols-3 gap-1 bg-slate-950 p-1.5 rounded-xl border border-slate-800">
                        <div></div>
                        <button
                            @mousedown="keys.w = true"
                            @mouseup="keys.w = false"
                            @touchstart.prevent="keys.w = true"
                            @touchend.prevent="keys.w = false"
                            class="w-10 h-10 bg-slate-800 active:bg-slate-700 text-slate-200 rounded-lg font-black text-base flex items-center justify-center"
                        >▲</button>
                        <div></div>
                        <button
                            @mousedown="keys.a = true"
                            @mouseup="keys.a = false"
                            @touchstart.prevent="keys.a = true"
                            @touchend.prevent="keys.a = false"
                            class="w-10 h-10 bg-slate-800 active:bg-slate-700 text-slate-200 rounded-lg font-black text-base flex items-center justify-center"
                        >◀</button>
                        <button
                            @mousedown="keys.s = true"
                            @mouseup="keys.s = false"
                            @touchstart.prevent="keys.s = true"
                            @touchend.prevent="keys.s = false"
                            class="w-10 h-10 bg-slate-800 active:bg-slate-700 text-slate-200 rounded-lg font-black text-base flex items-center justify-center"
                        >▼</button>
                        <button
                            @mousedown="keys.d = true"
                            @mouseup="keys.d = false"
                            @touchstart.prevent="keys.d = true"
                            @touchend.prevent="keys.d = false"
                            class="w-10 h-10 bg-slate-800 active:bg-slate-700 text-slate-200 rounded-lg font-black text-base flex items-center justify-center"
                        >▶</button>
                    </div>

                    <button
                        v-if="nearbyNode"
                        @click="interactWithNearbyNode"
                        class="w-14 h-14 bg-amber-500 hover:bg-amber-400 text-slate-950 rounded-xl font-black text-xs flex flex-col items-center justify-center shadow-lg shadow-amber-500/20 animate-pulse"
                    >
                        <span>Aksi</span>
                        <span class="text-base">{{ nearbyNode.icon }}</span>
                    </button>
                </div>
            </div>
        </footer>

        <!-- MODAL: CAMPFIRE REST & STUDY -->
        <div v-if="showCampfireModal" class="fixed inset-0 bg-black/85 backdrop-blur-sm flex items-center justify-center p-4 z-50 animate-fade-in">
            <div class="bg-slate-900 border-2 border-orange-500/80 rounded-2xl max-w-md w-full p-6 text-center shadow-2xl">
                <div class="text-5xl mb-2 animate-bounce">🔥</div>
                <h3 class="text-2xl font-black text-orange-400 mb-1">Api Unggun Peristirahatan</h3>
                <p class="text-xs text-slate-300 mb-5">
                    Pilih salah satu tindakan strategis sebelum melanjutkan pertempuran:
                </p>

                <div v-if="campfireMessage" class="p-3 bg-slate-950 border border-orange-500/40 rounded-xl text-xs text-orange-300 font-bold mb-4">
                    {{ campfireMessage }}
                </div>

                <div class="space-y-3 mb-5">
                    <button
                        @click="doCampfireRest"
                        class="w-full p-3.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs flex items-center justify-between transition"
                    >
                        <span>❤️ Istirahat (Rest)</span>
                        <span class="bg-emerald-950/60 px-2 py-0.5 rounded text-[11px]">+50% Max HP</span>
                    </button>

                    <button
                        @click="doCampfireStudy"
                        class="w-full p-3.5 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl text-xs flex items-center justify-between transition"
                    >
                        <span>📚 Meditasi Kata (Study)</span>
                        <span class="bg-indigo-950/60 px-2 py-0.5 rounded text-[11px]">+30% Boss ATK</span>
                    </button>
                </div>

                <button @click="showCampfireModal = false" class="w-full py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl">
                    TUTUP API UNGGUN
                </button>
            </div>
        </div>

        <!-- MODAL: MYSTERY WORD CHEST (ANAGRAM) -->
        <div v-if="showChestModal" class="fixed inset-0 bg-black/85 backdrop-blur-sm flex items-center justify-center p-4 z-50 animate-fade-in">
            <div class="bg-slate-900 border-2 border-amber-500/80 rounded-2xl max-w-md w-full p-6 text-center shadow-2xl">
                <div class="text-5xl mb-2">📦</div>
                <h3 class="text-2xl font-black text-amber-400 mb-1">Peti Kata Rahasia</h3>
                <p class="text-xs text-slate-300 mb-4">
                    Susun huruf acak berikut menjadi kata yang tepat untuk membuka hadiah peti!
                </p>

                <div v-if="chestMessage" class="p-3 bg-slate-950 border border-amber-500/40 rounded-xl text-xs text-amber-300 font-bold mb-4">
                    {{ chestMessage }}
                </div>

                <div v-if="mystery_chest" class="bg-slate-950 border border-slate-800 p-4 rounded-xl mb-4">
                    <div class="text-xs text-slate-400 uppercase tracking-widest mb-1">Petunjuk Arti:</div>
                    <div class="text-sm font-bold text-amber-300 mb-3">"{{ mystery_chest.meaning }}"</div>
                    
                    <div class="text-xs text-slate-400 uppercase tracking-widest mb-1">Huruf Acak:</div>
                    <div class="text-2xl font-black tracking-widest text-indigo-300 font-mono bg-indigo-950/40 py-2 rounded-lg border border-indigo-500/30 mb-3">
                        {{ mystery_chest.scrambled }}
                    </div>

                    <input
                        v-model="typedAnagram"
                        @keyup.enter="solveChestAnagram"
                        type="text"
                        placeholder="Ketik susunan kata di sini..."
                        class="w-full bg-slate-900 border border-slate-700 rounded-lg p-2.5 text-center font-bold uppercase text-slate-100 placeholder:text-slate-600 focus:border-amber-400 outline-none"
                    />
                </div>

                <div class="flex gap-2">
                    <button
                        @click="solveChestAnagram"
                        class="flex-1 py-3 bg-amber-500 hover:bg-amber-400 text-slate-950 font-black rounded-xl text-xs transition"
                    >
                        BUKA PETI
                    </button>
                    <button @click="showChestModal = false" class="py-3 px-4 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl">
                        TUTUP
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
@keyframes fadeIn {
    from { opacity: 0; transform: scale(0.95); }
    to { opacity: 1; transform: scale(1); }
}

.animate-fade-in {
    animation: fadeIn 0.2s ease-out forwards;
}
</style>
