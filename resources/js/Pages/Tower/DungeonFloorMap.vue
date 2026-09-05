<script setup>
import { ref, computed, onMounted, onUnmounted, nextTick } from 'vue';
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

// Sound Settings
const isMuted = ref(false);
const toggleSound = () => {
    isMuted.value = !isMuted.value;
    towerAudio.isMuted = isMuted.value;
};

// =============================================================
// GAME STATE: 'EXPLORING' | 'BATTLING'
// =============================================================
const gameState = ref('EXPLORING'); // 'EXPLORING' | 'BATTLING'
const activeEncounterCampId = ref(null);

// Player Progress & Stats
const playerHp = ref(props.player.current_hp);
const playerMaxHp = ref(props.player.max_hp);
const playerAtk = ref(props.player.atk || 0);
const playerDef = ref(props.player.def || 0);
const playerCoins = ref(props.player.coins);
const clearedCamps = ref([...props.player.cleared_camps]);
const hasBossKey = ref(props.player.has_boss_key);
const activeBuffs = ref({ ...props.player.active_buffs });
const inventoryItems = ref([...props.quick_items]);
const defeatedWordsHistory = ref([]);

// HUD Side Card State: 'backpack' | 'word_log' | 'campfire' | 'chest' | null
const activeHudCard = ref(null);
const toggleHudCard = (cardType) => {
    if (activeHudCard.value === cardType) {
        activeHudCard.value = null;
    } else {
        activeHudCard.value = cardType;
        if (cardType === 'campfire') campfireMessage.value = null;
        if (cardType === 'chest') chestMessage.value = null;
    }
};
const closeHudCard = () => {
    activeHudCard.value = null;
};

const showDefeatModal = ref(false);
const campfireMessage = ref(null);
const chestMessage = ref(null);
const typedAnagram = ref('');
const failedWordsList = ref([]);
const victoryBanner = ref(null);

// -------------------------------------------------------------
// 2D CANVAS RPG ENGINE SETUP (TRUE FULL SCREEN)
// -------------------------------------------------------------
const canvasRef = ref(null);
let ctx = null;
let animationFrameId = null;

const MAP_COLS = 32;
const MAP_ROWS = 24;
const TILE_SIZE = 48;

// Hero 2D Physics in Exploration Mode
const hero = ref({
    x: 5 * TILE_SIZE,
    y: 5 * TILE_SIZE,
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

// Fog of War (2D Grid)
const fogGrid = ref(Array.from({ length: MAP_ROWS }, () => Array(MAP_COLS).fill(false)));

// Map Layout (0 = Walkable Floor, 1 = Wall)
const mapGrid = Array.from({ length: MAP_ROWS }, (_, r) =>
    Array.from({ length: MAP_COLS }, (_, c) => {
        if (r === 0 || r === MAP_ROWS - 1 || c === 0 || c === MAP_COLS - 1) return 1;
        if (r % 6 === 0 && c % 6 === 0) return 1;
        if ((r === 6 || r === 18) && c > 3 && c < 28 && c !== 16) return 1;
        return 0;
    })
);

// Map Interactive Nodes
const mapNodes = computed(() => {
    const camps = props.floor.camps_config || [];
    return [
        {
            id: 'camp_1',
            type: 'camp',
            name: camps[0]?.name || 'Camp 1: Slime Outpost',
            tileX: 7,
            tileY: 4,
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
            name: 'Api Unggun (Rest/Study)',
            tileX: 16,
            tileY: 11,
            icon: '🔥',
            cleared: false,
        },
        {
            id: 'chest',
            type: 'chest',
            name: 'Peti Kata Rahasia',
            tileX: 6,
            tileY: 13,
            icon: '📦',
            cleared: false,
        },
        {
            id: 'camp_3',
            type: 'camp',
            name: camps[2]?.name || 'Camp 3: Goblin Camp',
            tileX: 9,
            tileY: 20,
            icon: '🏕️',
            cleared: clearedCamps.value.includes('camp_3'),
        },
        {
            id: 'camp_4',
            type: 'camp',
            name: camps[3]?.name || 'Camp 4: Alpha Wolf (Boss Key)',
            tileX: 22,
            tileY: 20,
            icon: '🏕️',
            cleared: clearedCamps.value.includes('camp_4'),
        },
        {
            id: 'boss_gate',
            type: 'boss_gate',
            name: 'Gerbang Raid Boss',
            tileX: 28,
            tileY: 12,
            icon: isBossUnlocked.value ? '🚪' : '🔒',
            cleared: false,
        },
    ];
});

const isBossUnlocked = computed(() => {
    return clearedCamps.value.length >= (props.floor.total_camps || 4) && hasBossKey.value;
});

const nearbyNode = computed(() => {
    if (gameState.value !== 'EXPLORING') return null;
    return mapNodes.value.find(node => {
        const nodeX = node.tileX * TILE_SIZE + TILE_SIZE / 2;
        const nodeY = node.tileY * TILE_SIZE + TILE_SIZE / 2;
        const heroCenterX = hero.value.x + TILE_SIZE / 2;
        const heroCenterY = hero.value.y + TILE_SIZE / 2;
        return Math.hypot(nodeX - heroCenterX, nodeY - heroCenterY) <= 80;
    });
});

// Reveal Fog of War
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
        if (mapGrid[r][c] === 1) return false;
    }
    return true;
};

// =============================================================
// SEAMLESS IN-MAP BATTLE SYSTEM & COMBAT ENGINE
// =============================================================
const monster = ref(null);
const wordPool = ref([]);
const currentWordIndex = ref(0);
const currentWord = computed(() => wordPool.value[currentWordIndex.value] || null);
const typedSpell = ref('');
const spellInputRef = ref(null);
const wordStartTime = ref(Date.now());
const revealedLettersCount = ref(0);
const comboStreak = ref(0);
const powerSurgeActive = ref(false);

// In-Map ATB Timer
const atbIntervalSec = ref(8);
const atbTimeRemaining = ref(8);
const isAtbFrozen = ref(false);
const freezeDuration = ref(0);
let atbIntervalTimer = null;

// Combat VFX State
const projectiles = ref([]);
const floatingTexts = ref([]);
const screenShakeIntensity = ref(0);
const isMonsterFlashing = ref(false);
const isHeroFlashing = ref(false);
const monsterLungeOffset = ref(0);
const heroBobTimer = ref(0);

const addFloatingText = (text, x, y, color = '#fde047') => {
    const id = Date.now() + Math.random();
    floatingTexts.value.push({ id, text, x, y, color, opacity: 1, vy: -1.2, life: 60 });
};

const triggerScreenShake = (intensity = 6) => {
    screenShakeIntensity.value = intensity;
};

// Start Seamless In-Map Encounter
const startSeamlessEncounter = async (campId = null) => {
    try {
        const response = await axios.post(route('tower.encounter.start'), {
            floor: props.floor.floor_number,
            camp_id: campId,
        });

        const data = response.data;
        if (data.success) {
            monster.value = data.monster;
            wordPool.value = data.word_pool || [];
            inventoryItems.value = data.quick_items || [];
            currentWordIndex.value = 0;
            typedSpell.value = '';
            revealedLettersCount.value = 0;
            comboStreak.value = 0;
            powerSurgeActive.value = false;
            activeEncounterCampId.value = campId;

            atbIntervalSec.value = monster.value.attack_interval_sec || 8;
            atbTimeRemaining.value = atbIntervalSec.value;
            wordStartTime.value = Date.now();

            gameState.value = 'BATTLING';
            towerAudio.playEncounterStart();
            startAtbLoop();

            nextTick(() => {
                if (spellInputRef.value) spellInputRef.value.focus();
            });
        }
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memulai pertarungan.');
    }
};

// ATB Loop
const startAtbLoop = () => {
    clearInterval(atbIntervalTimer);
    atbIntervalTimer = setInterval(() => {
        if (gameState.value !== 'BATTLING' || !monster.value || monster.value.current_hp <= 0) return;

        if (isAtbFrozen.value) {
            freezeDuration.value -= 0.1;
            if (freezeDuration.value <= 0) isAtbFrozen.value = false;
            return;
        }

        atbTimeRemaining.value -= 0.1;
        if (atbTimeRemaining.value <= 2.0 && atbTimeRemaining.value > 1.9) {
            towerAudio.playWarningTick();
        }

        if (atbTimeRemaining.value <= 0) {
            triggerEnemyAttack();
        }
    }, 100);
};

// Enemy Attacks Player (ATB Full)
const triggerEnemyAttack = async () => {
    if (!monster.value || monster.value.current_hp <= 0 || playerHp.value <= 0) return;

    atbTimeRemaining.value = atbIntervalSec.value;
    comboStreak.value = 0;

    if (currentWord.value) {
        failedWordsList.value.push(currentWord.value);
    }

    monsterLungeOffset.value = -70;
    setTimeout(() => { monsterLungeOffset.value = 0; }, 220);

    towerAudio.playPlayerHurt();
    isHeroFlashing.value = true;
    setTimeout(() => { isHeroFlashing.value = false; }, 300);
    triggerScreenShake(8);

    try {
        const response = await axios.post(route('tower.enemy-attack'), {
            monster_atk: monster.value.atk,
            word_sense_id: currentWord.value?.sense_id,
        });

        playerHp.value = response.data.player_current_hp;
        const heroCenterX = (canvasRef.value ? canvasRef.value.width * 0.28 : 240);
        const heroCenterY = (canvasRef.value ? canvasRef.value.height * 0.45 : 220);
        addFloatingText(`🩸 -${response.data.damage_taken} HP`, heroCenterX, heroCenterY - 40, '#ef4444');

        if (response.data.is_player_dead) {
            handlePlayerDefeat();
            return;
        }

        currentWordIndex.value = (currentWordIndex.value + 1) % Math.max(1, wordPool.value.length);
        typedSpell.value = '';
        revealedLettersCount.value = 0;
        wordStartTime.value = Date.now();
    } catch (e) {
        console.error(e);
    }
};

// Player Submits Typed Spell
const submitTypedSpell = async () => {
    if (gameState.value !== 'BATTLING' || !currentWord.value || !monster.value) return;

    const timeTaken = Math.max(0.1, (Date.now() - wordStartTime.value) / 1000);
    const canvasW = canvasRef.value ? canvasRef.value.width : 960;
    const canvasH = canvasRef.value ? canvasRef.value.height : 540;

    try {
        const response = await axios.post(route('tower.submit-spell'), {
            word_sense_id: currentWord.value.sense_id,
            typed_word: typedSpell.value,
            time_taken_sec: timeTaken,
            combo_streak: comboStreak.value,
            monster_current_hp: monster.value.current_hp,
            power_surge_active: powerSurgeActive.value,
        });

        const data = response.data;
        if (!data.success) {
            towerAudio.playPlayerHurt();
            comboStreak.value = 0;
            addFloatingText('❌ EJAAN SALAH!', canvasW * 0.28, canvasH * 0.45 - 40, '#f87171');
            failedWordsList.value.push(currentWord.value);
            return;
        }

        // Record mastered/defeated word to history log
        if (currentWord.value && !defeatedWordsHistory.value.some(w => w.headword === currentWord.value.headword)) {
            defeatedWordsHistory.value.push({
                headword: currentWord.value.headword,
                meaning: currentWord.value.meaning,
                cefr: currentWord.value.cefr,
            });
        }

        powerSurgeActive.value = false;
        comboStreak.value = data.new_combo;
        monster.value.current_hp = data.monster_new_hp;
        atbTimeRemaining.value = atbIntervalSec.value;

        projectiles.value.push({
            id: Date.now(),
            x: canvasW * 0.28,
            y: canvasH * 0.45,
            targetX: canvasW * 0.72,
            targetY: canvasH * 0.45,
            speed: 1000,
            color: data.is_critical ? '#f59e0b' : '#38bdf8',
            icon: data.is_critical ? '⚡' : '✨',
            damage: data.damage,
            isCrit: data.is_critical,
        });

        towerAudio.playCastSpell();

        if (data.is_defeated) {
            setTimeout(() => { handleMonsterDefeated(); }, 600);
        } else {
            currentWordIndex.value = (currentWordIndex.value + 1) % wordPool.value.length;
            typedSpell.value = '';
            revealedLettersCount.value = 0;
            wordStartTime.value = Date.now();
        }
    } catch (e) {
        console.error(e);
    }
};

const handleSpellInput = () => {
    towerAudio.playType();
    if (currentWord.value && typedSpell.value.length >= currentWord.value.headword.length) {
        submitTypedSpell();
    }
};

const doGuard = async () => {
    if (gameState.value !== 'BATTLING' || !monster.value) return;
    const canvasW = canvasRef.value ? canvasRef.value.width : 960;
    const canvasH = canvasRef.value ? canvasRef.value.height : 540;

    try {
        const response = await axios.post(route('tower.guard'), {
            monster_atk: monster.value.atk,
        });

        playerHp.value = response.data.player_current_hp;
        towerAudio.playGuard();
        addFloatingText(`🛡️ GUARD! -${response.data.guarded_damage} HP`, canvasW * 0.28, canvasH * 0.45 - 40, '#38bdf8');

        if (response.data.is_player_dead) {
            handlePlayerDefeat();
            return;
        }

        currentWordIndex.value = (currentWordIndex.value + 1) % wordPool.value.length;
        typedSpell.value = '';
        revealedLettersCount.value = 0;
        wordStartTime.value = Date.now();
        atbTimeRemaining.value = atbIntervalSec.value;
    } catch (e) {
        console.error(e);
    }
};

const useQuickItem = async (item) => {
    if (!item || item.quantity <= 0) return;
    const canvasW = canvasRef.value ? canvasRef.value.width : 960;
    const canvasH = canvasRef.value ? canvasRef.value.height : 540;

    try {
        const response = await axios.post(route('tower.use-item'), {
            item_id: item.item_id,
        });

        const data = response.data;
        if (data.success) {
            item.quantity = data.remaining_quantity;
            if (data.effect_type === 'heal') {
                playerHp.value = data.new_hp;
                towerAudio.playHeal();
                addFloatingText(`❤️ +${data.value} HP`, canvasW * 0.28, canvasH * 0.45 - 40, '#22c55e');
            } else if (data.effect_type === 'freeze') {
                isAtbFrozen.value = true;
                freezeDuration.value = data.value;
                towerAudio.playFreeze();
                addFloatingText('❄️ TIME FREEZE (5s)!', canvasW * 0.72, canvasH * 0.45 - 60, '#67e8f9');
            } else if (data.effect_type === 'clue') {
                revealedLettersCount.value = Math.min(
                    currentWord.value ? currentWord.value.headword.length : 2,
                    revealedLettersCount.value + data.value
                );
                towerAudio.playClue();
                addFloatingText('🔎 RUNE CLUE!', canvasW * 0.28, canvasH * 0.45 - 40, '#c084fc');
            }
        }
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menggunakan item.');
    }
};

const handleMonsterDefeated = async () => {
    clearInterval(atbIntervalTimer);
    towerAudio.playVictory();

    try {
        const response = await axios.post(route('tower.claim-victory'), {
            floor: props.floor.floor_number,
            camp_id: activeEncounterCampId.value,
        });

        const data = response.data;
        playerCoins.value = data.total_coins;

        if (activeEncounterCampId.value && !clearedCamps.value.includes(activeEncounterCampId.value)) {
            clearedCamps.value.push(activeEncounterCampId.value);
        }

        if (data.got_boss_key) {
            hasBossKey.value = true;
        }

        victoryBanner.value = {
            title: `🏆 ${monster.value.name} TUMBANG!`,
            rewards: `+${data.reward_coins} Koin | +${data.reward_xp} XP ${data.got_boss_key ? '| 🗝️ BOSS KEY DIDAPATKAN!' : ''}`,
        };

        setTimeout(() => {
            victoryBanner.value = null;
            gameState.value = 'EXPLORING';
            monster.value = null;
        }, 2200);
    } catch (e) {
        console.error(e);
        gameState.value = 'EXPLORING';
    }
};

const handlePlayerDefeat = () => {
    clearInterval(atbIntervalTimer);
    towerAudio.playPlayerDefeat();
    showDefeatModal.value = true;
};

const retreatFromBattle = async () => {
    clearInterval(atbIntervalTimer);
    towerAudio.playFlee();
    try {
        await axios.post(route('tower.retreat'), { floor: props.floor.floor_number });
    } catch (e) {}
    gameState.value = 'EXPLORING';
    monster.value = null;
};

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
        setTimeout(() => { if (activeHudCard.value === 'chest') activeHudCard.value = null; }, 1800);
    } catch (e) {
        towerAudio.playPlayerHurt();
        chestMessage.value = e.response?.data?.message || 'Jawaban salah!';
    }
};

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

const interactWithNearbyNode = () => {
    const node = nearbyNode.value;
    if (!node) return;

    if (node.type === 'camp') {
        if (node.cleared) {
            alert('Camp ini sudah kamu taklukkan!');
            return;
        }
        startSeamlessEncounter(node.id);
    } else if (node.type === 'boss_gate') {
        if (!isBossUnlocked.value) {
            alert('Gerbang Boss masih terkunci! Bersihkan semua camp dan dapatkan Boss Key terlebih dahulu.');
            return;
        }
        startSeamlessEncounter(null);
    } else if (node.type === 'campfire') {
        activeHudCard.value = 'campfire';
    } else if (node.type === 'chest') {
        activeHudCard.value = 'chest';
    }
};

// =============================================================
// MAIN GAME LOOP (PHYSICS & CANVAS RENDERING)
// =============================================================
let lastTime = performance.now();
const updateGame = (now) => {
    const dt = Math.min((now - lastTime) / 1000, 0.1);
    lastTime = now;
    heroBobTimer.value += dt;

    if (gameState.value === 'EXPLORING' && !activeHudCard.value) {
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
            updateFogOfWar();
        } else {
            hero.value.isMoving = false;
            hero.value.animFrame = 0;
        }
    }

    // Projectiles
    const canvasW = canvasRef.value ? canvasRef.value.width : 960;
    const canvasH = canvasRef.value ? canvasRef.value.height : 540;
    for (let i = projectiles.value.length - 1; i >= 0; i--) {
        const p = projectiles.value[i];
        const dist = Math.hypot(p.targetX - p.x, p.targetY - p.y);
        const step = p.speed * dt;
        if (dist <= step) {
            isMonsterFlashing.value = true;
            setTimeout(() => { isMonsterFlashing.value = false; }, 200);
            triggerScreenShake(p.isCrit ? 10 : 5);
            towerAudio.playHitImpact(p.isCrit);
            addFloatingText(
                p.isCrit ? `💥 -${p.damage} CRIT!` : `✨ -${p.damage}`,
                canvasW * 0.72,
                canvasH * 0.45 - 50,
                p.isCrit ? '#f59e0b' : '#38bdf8'
            );
            projectiles.value.splice(i, 1);
        } else {
            p.x += ((p.targetX - p.x) / dist) * step;
            p.y += ((p.targetY - p.y) / dist) * step;
        }
    }

    // Floating texts
    for (let i = floatingTexts.value.length - 1; i >= 0; i--) {
        const ft = floatingTexts.value[i];
        ft.y += ft.vy;
        ft.life -= 1;
        ft.opacity = Math.max(0, ft.life / 60);
        if (ft.life <= 0) floatingTexts.value.splice(i, 1);
    }

    if (screenShakeIntensity.value > 0) {
        screenShakeIntensity.value = Math.max(0, screenShakeIntensity.value - dt * 25);
    }

    renderCanvas();
    animationFrameId = requestAnimationFrame(updateGame);
};

const resizeCanvas = () => {
    if (!canvasRef.value) return;
    canvasRef.value.width = window.innerWidth;
    canvasRef.value.height = window.innerHeight;
};

const renderCanvas = () => {
    if (!ctx || !canvasRef.value) return;

    const width = canvasRef.value.width;
    const height = canvasRef.value.height;

    ctx.save();
    if (screenShakeIntensity.value > 0) {
        const shakeX = (Math.random() - 0.5) * screenShakeIntensity.value;
        const shakeY = (Math.random() - 0.5) * screenShakeIntensity.value;
        ctx.translate(shakeX, shakeY);
    }

    ctx.clearRect(0, 0, width, height);

    if (gameState.value === 'EXPLORING') {
        renderExplorationMap(width, height);
    } else {
        renderInMapBattleStage(width, height);
    }

    ctx.restore();
};

const renderExplorationMap = (width, height) => {
    const cameraX = Math.max(0, Math.min(hero.value.x - width / 2 + TILE_SIZE / 2, MAP_COLS * TILE_SIZE - width));
    const cameraY = Math.max(0, Math.min(hero.value.y - height / 2 + TILE_SIZE / 2, MAP_ROWS * TILE_SIZE - height));

    const startCol = Math.max(0, Math.floor(cameraX / TILE_SIZE));
    const endCol = Math.min(MAP_COLS, Math.ceil((cameraX + width) / TILE_SIZE));
    const startRow = Math.max(0, Math.floor(cameraY / TILE_SIZE));
    const endRow = Math.min(MAP_ROWS, Math.ceil((cameraY + height) / TILE_SIZE));

    for (let r = startRow; r < endRow; r++) {
        for (let c = startCol; c < endCol; c++) {
            const screenX = c * TILE_SIZE - cameraX;
            const screenY = r * TILE_SIZE - cameraY;
            if (!fogGrid.value[r][c]) {
                ctx.fillStyle = '#020617';
                ctx.fillRect(screenX, screenY, TILE_SIZE, TILE_SIZE);
                continue;
            }
            const tileType = mapGrid[r][c];
            if (tileType === 1) {
                ctx.fillStyle = '#1e293b';
                ctx.fillRect(screenX, screenY, TILE_SIZE, TILE_SIZE);
                ctx.strokeStyle = '#334155';
                ctx.lineWidth = 2;
                ctx.strokeRect(screenX + 1, screenY + 1, TILE_SIZE - 2, TILE_SIZE - 2);
            } else {
                ctx.fillStyle = (r + c) % 2 === 0 ? '#0f172a' : '#111827';
                ctx.fillRect(screenX, screenY, TILE_SIZE, TILE_SIZE);
                ctx.strokeStyle = '#1e293b';
                ctx.lineWidth = 1;
                ctx.strokeRect(screenX, screenY, TILE_SIZE, TILE_SIZE);
            }
        }
    }

    mapNodes.value.forEach(node => {
        const screenX = node.tileX * TILE_SIZE - cameraX;
        const screenY = node.tileY * TILE_SIZE - cameraY;
        if (!fogGrid.value[node.tileY][node.tileX]) return;

        ctx.fillStyle = node.cleared ? 'rgba(30, 41, 59, 0.4)' : 'rgba(245, 158, 11, 0.15)';
        ctx.beginPath();
        ctx.arc(screenX + TILE_SIZE / 2, screenY + TILE_SIZE / 2, TILE_SIZE * 0.7, 0, Math.PI * 2);
        ctx.fill();

        ctx.font = 'bold 10px monospace';
        ctx.fillStyle = node.cleared ? '#64748b' : '#fde047';
        ctx.textAlign = 'center';
        ctx.fillText(`[ ${node.icon} ${node.name.split(':')[0]} ]`, screenX + TILE_SIZE / 2, screenY - 8);

        ctx.font = '28px monospace';
        ctx.textBaseline = 'middle';
        ctx.fillText(node.icon, screenX + TILE_SIZE / 2, screenY + TILE_SIZE / 2 + 2);

        if (node.cleared) {
            ctx.font = '12px sans-serif';
            ctx.fillText('✅', screenX + TILE_SIZE - 2, screenY + 8);
        }
    });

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

    const grad = ctx.createRadialGradient(
        heroScreenX + TILE_SIZE / 2,
        heroScreenY + TILE_SIZE / 2,
        TILE_SIZE * 1.5,
        heroScreenX + TILE_SIZE / 2,
        heroScreenY + TILE_SIZE / 2,
        TILE_SIZE * 4.6
    );
    grad.addColorStop(0, 'rgba(0, 0, 0, 0)');
    grad.addColorStop(0.6, 'rgba(2, 6, 23, 0.4)');
    grad.addColorStop(1, 'rgba(2, 6, 23, 0.96)');
    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, width, height);

    if (nearbyNode.value) {
        const node = nearbyNode.value;
        const nodeScreenX = node.tileX * TILE_SIZE - cameraX + TILE_SIZE / 2;
        const nodeScreenY = node.tileY * TILE_SIZE - cameraY - 18;

        const text = `[ SPASI / E / KLIK ]: ${node.name}`;
        ctx.font = 'bold 12px monospace';
        const tw = ctx.measureText(text).width + 24;

        ctx.fillStyle = '#0f172a';
        ctx.strokeStyle = '#f59e0b';
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.roundRect(nodeScreenX - tw / 2, nodeScreenY - 14, tw, 28, 8);
        ctx.fill();
        ctx.stroke();

        ctx.fillStyle = '#fde047';
        ctx.fillText(text, nodeScreenX, nodeScreenY);
    }
};

const renderInMapBattleStage = (width, height) => {
    ctx.fillStyle = '#090d16';
    ctx.fillRect(0, 0, width, height);

    ctx.strokeStyle = 'rgba(245, 158, 11, 0.25)';
    ctx.lineWidth = 3;
    ctx.beginPath();
    ctx.ellipse(width / 2, height * 0.48, width * 0.38, height * 0.22, 0, 0, Math.PI * 2);
    ctx.stroke();

    const heroBob = Math.sin(heroBobTimer.value * 4) * 4;
    const monsterBob = Math.sin(heroBobTimer.value * 3.5 + 1) * 5;

    const heroX = width * 0.28;
    const heroY = height * 0.45 + heroBob;

    ctx.fillStyle = 'rgba(0, 0, 0, 0.5)';
    ctx.beginPath();
    ctx.ellipse(heroX, height * 0.45 + 50, 36, 14, 0, 0, Math.PI * 2);
    ctx.fill();

    if (isHeroFlashing.value) {
        ctx.fillStyle = 'rgba(239, 68, 68, 0.5)';
        ctx.beginPath();
        ctx.arc(heroX, heroY, 48, 0, Math.PI * 2);
        ctx.fill();
    }

    ctx.font = '64px monospace';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText('🧙', heroX, heroY);

    ctx.font = 'bold 12px monospace';
    ctx.fillStyle = '#34d399';
    ctx.fillText(`HERO (${playerHp.value}/${playerMaxHp.value} HP)`, heroX, heroY - 56);

    if (monster.value) {
        const monsterX = width * 0.72 + monsterLungeOffset.value;
        const monsterY = height * 0.45 + monsterBob;

        ctx.fillStyle = 'rgba(0, 0, 0, 0.5)';
        ctx.beginPath();
        ctx.ellipse(monsterX, height * 0.45 + 50, 42, 16, 0, 0, Math.PI * 2);
        ctx.fill();

        if (isMonsterFlashing.value) {
            ctx.fillStyle = 'rgba(255, 255, 255, 0.7)';
            ctx.beginPath();
            ctx.arc(monsterX, monsterY, 56, 0, Math.PI * 2);
            ctx.fill();
        }

        const mIcon = monster.value.is_boss ? '👹' : (monster.value.type.includes('bat') ? '🦇' : (monster.value.type.includes('goblin') ? '👺' : '👾'));
        ctx.font = monster.value.is_boss ? '76px monospace' : '64px monospace';
        ctx.fillText(mIcon, monsterX, monsterY);

        ctx.font = 'bold 13px monospace';
        ctx.fillStyle = '#f87171';
        ctx.fillText(`[ ${mIcon} ${monster.value.name} ]`, monsterX, monsterY - 68);

        const barW = 160;
        const barH = 10;
        const hpPct = Math.max(0, monster.value.current_hp / monster.value.max_hp);

        ctx.fillStyle = '#1e293b';
        ctx.fillRect(monsterX - barW / 2, monsterY - 54, barW, barH);
        ctx.fillStyle = '#ef4444';
        ctx.fillRect(monsterX - barW / 2, monsterY - 54, barW * hpPct, barH);
        ctx.strokeStyle = '#475569';
        ctx.lineWidth = 1;
        ctx.strokeRect(monsterX - barW / 2, monsterY - 54, barW, barH);

        const atbPct = Math.max(0, 1 - (atbTimeRemaining.value / atbIntervalSec.value));
        ctx.fillStyle = '#0f172a';
        ctx.fillRect(monsterX - barW / 2, monsterY - 41, barW, 6);
        ctx.fillStyle = isAtbFrozen.value ? '#38bdf8' : (atbTimeRemaining.value <= 2 ? '#ef4444' : '#f59e0b');
        ctx.fillRect(monsterX - barW / 2, monsterY - 41, barW * atbPct, 6);
    }

    projectiles.value.forEach(p => {
        ctx.font = '32px monospace';
        ctx.fillText(p.icon, p.x, p.y);
    });

    floatingTexts.value.forEach(ft => {
        ctx.save();
        ctx.globalAlpha = ft.opacity;
        ctx.font = 'bold 16px monospace';
        ctx.fillStyle = ft.color;
        ctx.fillText(ft.text, ft.x, ft.y);
        ctx.restore();
    });

    if (victoryBanner.value) {
        ctx.fillStyle = 'rgba(15, 23, 42, 0.92)';
        ctx.strokeStyle = '#f59e0b';
        ctx.lineWidth = 3;
        ctx.beginPath();
        ctx.roundRect(width / 2 - 250, height * 0.42 - 50, 500, 100, 16);
        ctx.fill();
        ctx.stroke();

        ctx.font = 'bold 18px monospace';
        ctx.fillStyle = '#fde047';
        ctx.fillText(victoryBanner.value.title, width / 2, height * 0.42 - 14);

        ctx.font = '12px monospace';
        ctx.fillStyle = '#38bdf8';
        ctx.fillText(victoryBanner.value.rewards, width / 2, height * 0.42 + 18);
    }
};

const handleKeyDown = (e) => {
    if (e.key === 'Escape') {
        if (activeHudCard.value) {
            activeHudCard.value = null;
            e.preventDefault();
            return;
        }
    }

    if (gameState.value === 'EXPLORING') {
        if (activeHudCard.value) return;
        if (e.key in keys) keys[e.key] = true;
        if ([' ', 'e', 'E', 'Enter'].includes(e.key)) {
            interactWithNearbyNode();
            e.preventDefault();
        }
    } else if (gameState.value === 'BATTLING') {
        if (e.altKey && e.key.toLowerCase() === 'g') {
            e.preventDefault();
            doGuard();
        } else if (e.altKey && ['1', '2', '3'].includes(e.key)) {
            e.preventDefault();
            const slot = parseInt(e.key);
            const it = inventoryItems.value.find(i => i.quick_slot === slot);
            if (it) useQuickItem(it);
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

onMounted(() => {
    resizeCanvas();
    if (canvasRef.value) ctx = canvasRef.value.getContext('2d');
    updateFogOfWar();
    window.addEventListener('resize', resizeCanvas);
    window.addEventListener('keydown', handleKeyDown);
    window.addEventListener('keyup', handleKeyUp);
    lastTime = performance.now();
    animationFrameId = requestAnimationFrame(updateGame);
});

onUnmounted(() => {
    window.removeEventListener('resize', resizeCanvas);
    window.removeEventListener('keydown', handleKeyDown);
    window.removeEventListener('keyup', handleKeyUp);
    if (animationFrameId) cancelAnimationFrame(animationFrameId);
    if (atbIntervalTimer) clearInterval(atbIntervalTimer);
});
</script>

<template>
    <Head :title="`2D Map: Lantai ${floor.floor_number} (${floor.name}) - Vocab Adventure`" />

    <!-- TRUE FULL SCREEN CONTAINER -->
    <div class="fixed inset-0 w-screen h-screen overflow-hidden bg-slate-950 font-mono select-none">
        
        <!-- EDGE-TO-EDGE CANVAS -->
        <canvas
            ref="canvasRef"
            @click="gameState === 'EXPLORING' && nearbyNode ? interactWithNearbyNode() : null"
            class="absolute inset-0 w-full h-full block cursor-crosshair bg-slate-950"
        ></canvas>

        <!-- ========================================================= -->
        <!-- 1. FLOATING TOP-LEFT: NAVIGATION & FLOOR BADGE -->
        <!-- ========================================================= -->
        <div class="fixed top-3 left-3 flex items-center gap-2.5 z-30 pointer-events-none">
            <!-- Back to Town Button -->
            <Link
                :href="route('tower.city')"
                class="pointer-events-auto p-2 px-3 bg-slate-900/90 hover:bg-slate-800 border border-slate-700/80 rounded-xl text-xs font-bold transition flex items-center gap-1.5 text-slate-200 shadow-xl backdrop-blur-md"
            >
                <span>🏛️</span>
                <span class="hidden sm:inline">Kota</span>
            </Link>

            <!-- Floor Info Badge -->
            <div class="pointer-events-auto bg-slate-900/90 border border-slate-700/80 px-3 py-2 rounded-xl text-xs font-extrabold text-amber-300 shadow-xl backdrop-blur-md flex items-center gap-1.5">
                <span>🏰</span>
                <span>Lantai {{ floor.floor_number }}: {{ floor.name }} (CEFR {{ floor.recommended_cefr }})</span>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- 2. FLOATING TOP-RIGHT: ECONOMY, KEY & SOUND HUD -->
        <!-- ========================================================= -->
        <div class="fixed top-3 right-3 flex items-center gap-2 z-30 pointer-events-none">
            <!-- Dungeon Coins -->
            <div class="pointer-events-auto flex items-center gap-1.5 text-amber-300 bg-slate-900/90 border border-slate-700/80 px-3 py-2 rounded-xl text-xs font-bold shadow-xl backdrop-blur-md">
                <span class="text-base">🪙</span>
                <span>{{ playerCoins }} Koin</span>
            </div>

            <!-- Boss Key Tracker -->
            <div
                class="pointer-events-auto flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold border shadow-xl backdrop-blur-md transition"
                :class="hasBossKey ? 'bg-amber-950/90 border-amber-400 text-amber-300' : 'bg-slate-900/90 border-slate-700/80 text-slate-500'"
            >
                <span class="text-base">🔑</span>
                <span>{{ hasBossKey ? 'Boss Key 1/1' : 'Boss Key 0/1' }}</span>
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
        <!-- 3. FLOATING BOTTOM-LEFT: CAMP PROGRESS RADAR & HINTS -->
        <!-- ========================================================= -->
        <div v-if="gameState === 'EXPLORING'" class="fixed bottom-3 left-3 flex flex-col gap-1.5 z-30 pointer-events-none">
            <!-- Camp Progress Dots Radar -->
            <div class="pointer-events-auto bg-slate-900/90 border border-slate-700/80 px-3 py-1.5 rounded-xl text-[11px] font-bold text-slate-300 shadow-xl backdrop-blur-md flex items-center gap-2">
                <span>🏕️ Camps:</span>
                <div class="flex items-center gap-1">
                    <span v-for="i in (floor.total_camps || 4)" :key="i" class="text-xs">
                        {{ i <= clearedCamps.length ? '🟢' : '⚪' }}
                    </span>
                </div>
                <span class="text-amber-400">({{ clearedCamps.length }}/{{ floor.total_camps || 4 }})</span>
            </div>

            <!-- Desktop Key Hint -->
            <div class="hidden sm:flex text-[10px] text-slate-400 items-center gap-1.5 pl-1">
                <span>🕹️ WASD / Panah</span>
                <span>•</span>
                <span>Spasi: Aksi</span>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- 4. BOTTOM-RIGHT HUD: HERO STATUS + QUICK ACTIONS + EXPANDABLE CARD -->
        <!-- ========================================================= -->
        <div v-if="gameState === 'EXPLORING'" class="fixed bottom-3 right-3 flex flex-col items-end gap-2 z-30 pointer-events-none">
            
            <!-- ATTACHED HUD ACTION CARD (DIRECTLY ON TOP OF BUTTONS) -->
            <div
                v-if="activeHudCard"
                class="pointer-events-auto max-w-sm sm:max-w-md w-[calc(100vw-24px)] sm:w-96 bg-slate-900/95 border-2 border-amber-500/80 rounded-2xl shadow-2xl backdrop-blur-md p-4 text-slate-200 flex flex-col max-h-[calc(100vh-160px)] animate-slide-up"
            >
                <!-- CARD: BACKPACK / RANSEL -->
                <template v-if="activeHudCard === 'backpack'">
                    <div class="flex justify-between items-center pb-3 border-b border-slate-800 mb-3">
                        <h3 class="text-base font-bold text-amber-300 flex items-center gap-2">
                            <span>🎒</span> Ransel Petualang
                        </h3>
                        <button @click="closeHudCard" class="w-7 h-7 flex items-center justify-center bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white rounded-lg text-sm font-bold transition">✕</button>
                    </div>
                    <div class="space-y-2 overflow-y-auto flex-1 pr-1 mb-3">
                        <div v-if="inventoryItems.length === 0" class="text-xs text-slate-500 text-center py-6 italic">Ranselmu masih kosong. Beli item di Alchemist Shop Kota!</div>
                        <div v-for="item in inventoryItems" :key="item.inventory_id" class="bg-slate-950/80 border border-slate-800 p-2.5 rounded-xl flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <span class="text-xl">{{ item.code.includes('potion') ? '❤️' : (item.code.includes('freeze') ? '❄️' : '🔎') }}</span>
                                <div>
                                    <div class="text-xs font-bold text-slate-100">{{ item.name }}</div>
                                    <div class="text-[10px] text-slate-400">Jumlah: <strong class="text-amber-300">{{ item.quantity }}</strong></div>
                                </div>
                            </div>
                            <button @click="useQuickItem(item)" :disabled="item.quantity <= 0" class="px-3 py-1.5 bg-amber-500 hover:bg-amber-400 disabled:opacity-30 text-slate-950 font-bold text-xs rounded-lg shadow transition">Gunakan</button>
                        </div>
                    </div>
                    <button @click="closeHudCard" class="w-full py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl transition">TUTUP RANSEL</button>
                </template>

                <!-- CARD: WORD LOG -->
                <template v-if="activeHudCard === 'word_log'">
                    <div class="flex justify-between items-center pb-3 border-b border-slate-800 mb-3">
                        <h3 class="text-base font-bold text-indigo-300 flex items-center gap-2">
                            <span>📖</span> Log Kosakata Lantai Ini
                        </h3>
                        <button @click="closeHudCard" class="w-7 h-7 flex items-center justify-center bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white rounded-lg text-sm font-bold transition">✕</button>
                    </div>
                    <div class="bg-slate-950/80 border border-slate-800 p-2.5 rounded-xl overflow-y-auto flex-1 mb-3 space-y-2 max-h-64">
                        <div v-if="defeatedWordsHistory.length === 0" class="text-xs text-slate-500 text-center py-6 italic">Belum ada kata yang dieja di ekspedisi lantai ini. Tantang monster di camp!</div>
                        <div v-for="(w, idx) in defeatedWordsHistory" :key="idx" class="border-b border-slate-800 py-1.5 last:border-none text-xs flex justify-between items-center">
                            <div class="flex items-center gap-2">
                                <span class="text-[10px] bg-indigo-500/20 text-indigo-300 border border-indigo-500/30 px-1.5 py-0.5 rounded font-bold">{{ w.cefr || 'A1' }}</span>
                                <span class="font-bold text-slate-200 uppercase">{{ w.headword }}</span>
                            </div>
                            <span class="text-slate-400 truncate max-w-[170px] text-[11px]">{{ w.meaning }}</span>
                        </div>
                    </div>
                    <button @click="closeHudCard" class="w-full py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl transition">TUTUP LOG</button>
                </template>

                <!-- CARD: CAMPFIRE REST -->
                <template v-if="activeHudCard === 'campfire'">
                    <div class="flex justify-between items-center pb-3 border-b border-slate-800 mb-3">
                        <h3 class="text-base font-bold text-orange-400 flex items-center gap-2">
                            <span>🔥</span> Api Unggun (Campfire)
                        </h3>
                        <button @click="closeHudCard" class="w-7 h-7 flex items-center justify-center bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white rounded-lg text-sm font-bold transition">✕</button>
                    </div>
                    <p class="text-xs text-slate-300 mb-3 leading-relaxed">Pulihkan staminamu sebelum bertarung dengan monster selanjutnya:</p>
                    <div v-if="campfireMessage" class="p-2 mb-3 bg-emerald-950/90 border border-emerald-500 text-emerald-200 text-xs font-bold rounded-xl text-center">{{ campfireMessage }}</div>
                    <div class="flex flex-col gap-2 mb-3">
                        <button @click="doCampfireRest" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold rounded-xl shadow transition">❤️ Istirahat (+50% HP)</button>
                        <button @click="doCampfireStudy" class="w-full py-2.5 bg-purple-600 hover:bg-purple-500 text-white text-xs font-bold rounded-xl shadow transition">📚 Meditasi (+30% ATK)</button>
                    </div>
                    <button @click="closeHudCard" class="w-full py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl transition">TUTUP</button>
                </template>

                <!-- CARD: MYSTERY CHEST -->
                <template v-if="activeHudCard === 'chest'">
                    <div class="flex justify-between items-center pb-3 border-b border-slate-800 mb-3">
                        <h3 class="text-base font-bold text-amber-400 flex items-center gap-2">
                            <span>📦</span> Peti Kata Rahasia
                        </h3>
                        <button @click="closeHudCard" class="w-7 h-7 flex items-center justify-center bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white rounded-lg text-sm font-bold transition">✕</button>
                    </div>
                    <p class="text-xs text-slate-300 mb-2">Susun anagram kata berikut:</p>
                    <div v-if="mystery_chest" class="p-2.5 bg-slate-950/80 rounded-xl border border-slate-800 mb-3 text-center">
                        <div class="text-[11px] text-slate-400 mb-1">Petunjuk: {{ mystery_chest.meaning }}</div>
                        <div class="text-lg font-extrabold text-amber-300 tracking-widest font-mono">{{ mystery_chest.scrambled }}</div>
                    </div>
                    <input type="text" v-model="typedAnagram" @keydown.enter.prevent="solveChestAnagram" placeholder="JAWABAN..." class="w-full bg-slate-950 border border-slate-700 p-2 text-center uppercase text-amber-300 rounded-xl mb-3 font-mono font-bold text-sm focus:border-amber-400 focus:outline-none" />
                    <div v-if="chestMessage" class="p-2 mb-3 text-xs font-bold rounded-xl text-center" :class="chestMessage.includes('salah') || chestMessage.includes('Gagal') ? 'bg-red-950 text-red-200' : 'bg-emerald-950 text-emerald-200'">{{ chestMessage }}</div>
                    <div class="flex gap-2">
                        <button @click="solveChestAnagram" class="flex-1 py-2 bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs rounded-xl shadow transition">BUKA PETI</button>
                        <button @click="closeHudCard" class="flex-1 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs rounded-xl transition">BATAL</button>
                    </div>
                </template>
            </div>

            <!-- Quick Consumables Bar + Utilities (Top Row of Bottom-Right) -->
            <div class="pointer-events-auto flex items-center gap-1.5">
                <!-- Quick Items -->
                <div class="hidden md:flex items-center gap-1 bg-slate-900/90 border border-slate-700/80 p-1 rounded-2xl shadow-xl backdrop-blur-md">
                    <button
                        v-for="item in inventoryItems"
                        :key="item.inventory_id"
                        @click="useQuickItem(item)"
                        :disabled="item.quantity <= 0"
                        class="p-1.5 px-2 bg-slate-800 hover:bg-slate-700 disabled:opacity-30 border border-slate-700 text-xs font-bold rounded-xl transition shadow flex items-center gap-1"
                    >
                        <span>{{ item.code.includes('potion') ? '❤️' : (item.code.includes('freeze') ? '❄️' : '🔎') }}</span>
                        <span class="text-[10px] text-amber-300">x{{ item.quantity }}</span>
                    </button>
                </div>

                <!-- Word Log Button -->
                <button
                    @click="toggleHudCard('word_log')"
                    class="p-2 px-2.5 rounded-xl text-xs font-bold transition shadow-xl backdrop-blur-md flex items-center gap-1 border"
                    :class="activeHudCard === 'word_log' ? 'bg-indigo-600 text-white border-indigo-400 ring-2 ring-indigo-400/40' : 'bg-slate-900/90 hover:bg-slate-800 text-indigo-300 border-slate-700/80'"
                >
                    <span>📖</span>
                    <span class="hidden sm:inline">Log</span>
                    <span v-if="defeatedWordsHistory.length > 0" class="text-[10px] bg-indigo-500/30 text-indigo-200 px-1 rounded-full">{{ defeatedWordsHistory.length }}</span>
                </button>

                <!-- Backpack / Ransel Button -->
                <button
                    @click="toggleHudCard('backpack')"
                    class="p-2 px-2.5 rounded-xl text-xs font-bold transition shadow-xl backdrop-blur-md flex items-center gap-1 border"
                    :class="activeHudCard === 'backpack' ? 'bg-amber-600 text-white border-amber-400 ring-2 ring-amber-400/40' : 'bg-slate-900/90 hover:bg-slate-800 text-amber-300 border-slate-700/80'"
                >
                    <span>🎒</span>
                    <span class="hidden sm:inline">Ransel</span>
                </button>
            </div>

            <!-- HERO VITAL HP BAR PILL (BOTTOM-RIGHT HERO STATUS) -->
            <div class="pointer-events-auto bg-slate-900/90 border border-slate-700/80 p-2.5 px-3.5 rounded-2xl shadow-xl backdrop-blur-md flex items-center gap-3">
                <div class="flex items-center gap-1.5">
                    <span class="text-xl">🧙</span>
                    <div class="flex flex-col">
                        <span class="text-xs font-extrabold text-amber-300 leading-none">Lv.{{ player.level || 1 }} {{ player.name || 'Hero' }}</span>
                        <span v-if="activeBuffs.atk_multiplier || activeBuffs.revenge_aura" class="text-[9px] text-purple-300 font-bold animate-pulse mt-0.5">⚡ BUFF AKTIF</span>
                    </div>
                </div>

                <!-- Animated Dynamic HP Bar -->
                <div class="flex flex-col gap-0.5">
                    <div class="flex justify-between items-center text-[10px] font-bold text-slate-300">
                        <span :class="playerHp <= playerMaxHp * 0.3 ? 'text-red-400 animate-pulse' : 'text-emerald-400'">❤️ HP</span>
                        <span>{{ playerHp }}/{{ playerMaxHp }}</span>
                    </div>
                    <div class="w-28 md:w-36 bg-slate-950 rounded-full h-3 p-0.5 border border-slate-800 overflow-hidden">
                        <div
                            class="h-full rounded-full transition-all duration-300"
                            :class="playerHp <= playerMaxHp * 0.3 ? 'bg-red-500 animate-pulse' : 'bg-emerald-500'"
                            :style="{ width: `${Math.max(0, (playerHp / playerMaxHp) * 100)}%` }"
                        ></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mobile Touch Controls (Exploring Mode) -->
        <div v-if="gameState === 'EXPLORING'" class="sm:hidden fixed bottom-24 left-3 right-3 flex items-center justify-between z-30 pointer-events-none">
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
                @click="interactWithNearbyNode"
                :disabled="!nearbyNode"
                class="pointer-events-auto w-20 h-20 rounded-2xl bg-amber-500 disabled:opacity-30 disabled:bg-slate-800 text-slate-950 disabled:text-slate-400 font-extrabold text-xs shadow-2xl flex flex-col items-center justify-center gap-1 active:scale-95 transition"
            >
                <span class="text-xl">{{ nearbyNode ? nearbyNode.icon : '✋' }}</span>
                <span>{{ nearbyNode ? 'AKSI' : 'DEKATI' }}</span>
            </button>
        </div>

        <!-- ========================================================= -->
        <!-- 5. FLOATING BATTLE TYPING HUD (WHEN IN COMBAT) -->
        <!-- ========================================================= -->
        <div
            v-if="gameState === 'BATTLING'"
            class="fixed bottom-3 inset-x-3 md:inset-x-auto md:left-1/2 md:-translate-x-1/2 md:max-w-2xl w-auto bg-slate-900/95 border-2 border-amber-500/80 rounded-2xl p-3 md:p-4 shadow-2xl backdrop-blur-md space-y-2.5 z-30 pointer-events-auto"
        >
            <!-- Clue & Status -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1.5 bg-slate-950 p-2 px-3 rounded-xl border border-slate-800">
                <div class="flex items-center gap-2">
                    <span class="text-xs bg-indigo-500/20 text-indigo-300 border border-indigo-500/40 px-2 py-0.5 rounded font-extrabold">
                        {{ currentWord?.cefr || 'A1' }}
                    </span>
                    <span class="text-xs md:text-sm text-slate-200 font-bold truncate max-w-md">
                        🇮🇩 {{ currentWord?.meaning || 'Ketik mantra kata dalam bahasa Inggris...' }}
                    </span>
                </div>
                <div class="flex items-center gap-2 text-xs font-bold">
                    <span v-if="comboStreak > 1" class="text-amber-300 animate-pulse">🔥 {{ comboStreak }}x Combo</span>
                    <span class="text-slate-500 text-[10px] hidden sm:inline">[Alt+G: Guard]</span>
                </div>
            </div>

            <!-- Letter Slots Grid -->
            <div v-if="currentWord" class="flex flex-wrap items-center justify-center gap-1">
                <div
                    v-for="(char, idx) in currentWord.headword.split('')"
                    :key="idx"
                    class="w-8 h-10 border-2 rounded-xl flex items-center justify-center font-extrabold text-sm transition-all shadow"
                    :class="[
                        idx < typedSpell.length
                            ? (typedSpell[idx].toUpperCase() === char.toUpperCase() ? 'bg-emerald-500/20 border-emerald-400 text-emerald-300' : 'bg-red-500/20 border-red-400 text-red-300')
                            : (idx < revealedLettersCount ? 'bg-purple-500/20 border-purple-400 text-purple-300' : 'bg-slate-950 border-slate-700 text-slate-500')
                    ]"
                >
                    {{ idx < typedSpell.length ? typedSpell[idx].toUpperCase() : (idx < revealedLettersCount ? char.toUpperCase() : '_') }}
                </div>
            </div>

            <!-- Spell Input Field + Actions -->
            <div class="flex items-center gap-2">
                <input
                    ref="spellInputRef"
                    type="text"
                    v-model="typedSpell"
                    @input="handleSpellInput"
                    @keydown.enter.prevent="submitTypedSpell"
                    placeholder="KETIK MANTRA KATA..."
                    autocomplete="off"
                    autocorrect="off"
                    autocapitalize="off"
                    spellcheck="false"
                    class="flex-1 bg-slate-950 border-2 border-amber-500/60 focus:border-amber-400 text-amber-300 placeholder-slate-600 px-3.5 py-2 rounded-xl font-mono text-sm tracking-widest uppercase focus:outline-none shadow-inner"
                />

                <button
                    @click="doGuard"
                    class="px-3 py-2 bg-slate-800 hover:bg-slate-700 border border-slate-600 text-slate-200 text-xs font-bold rounded-xl transition shadow flex items-center gap-1"
                >
                    <span>🛡️</span>
                    <span class="hidden md:inline">Guard</span>
                </button>

                <button
                    v-for="item in inventoryItems"
                    :key="item.inventory_id"
                    @click="useQuickItem(item)"
                    :disabled="item.quantity <= 0"
                    class="px-2.5 py-2 bg-slate-800 hover:bg-slate-700 disabled:opacity-30 border border-slate-700 text-xs font-bold rounded-xl transition shadow flex items-center gap-1"
                >
                    <span>{{ item.code.includes('potion') ? '❤️' : (item.code.includes('freeze') ? '❄️' : '🔎') }}</span>
                    <span class="text-[10px] text-amber-300">{{ item.quantity }}</span>
                </button>

                <button
                    @click="retreatFromBattle"
                    class="px-3 py-2 bg-red-950/80 hover:bg-red-900 border border-red-700 text-red-300 text-xs font-bold rounded-xl transition shadow flex items-center gap-1"
                >
                    <span>🏃</span>
                    <span class="hidden md:inline">Mundur</span>
                </button>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- DEFEAT RECAP (SPECIAL GAME OVER CARD) -->
        <!-- ========================================================= -->
        <div v-if="showDefeatModal" class="fixed inset-0 bg-black/90 backdrop-blur-md flex items-center justify-center p-4 z-50 animate-slide-up">
            <div class="bg-slate-900 border-2 border-red-500/80 rounded-2xl max-w-lg w-full p-6 shadow-2xl text-center">
                <div class="text-4xl mb-2">💀</div>
                <h3 class="text-xl font-bold text-red-400 mb-1">Pemain Pingsan!</h3>
                <p class="text-xs text-slate-300 mb-4">Kamu dievakuasi kembali ke Kota Lantai 0. Pelajari kata-kata ini di Sanctuary untuk Revenge Buff:</p>
                <div class="bg-slate-950 border border-slate-800 p-3 rounded-xl max-h-48 overflow-y-auto mb-4 space-y-1 text-left">
                    <div v-for="fw in failedWordsList" :key="fw.sense_id" class="border-b border-slate-800 py-1.5 text-xs flex justify-between">
                        <span class="font-bold text-red-300 uppercase">{{ fw.headword }}</span>
                        <span class="text-slate-400 truncate max-w-[200px]">{{ fw.meaning }}</span>
                    </div>
                </div>
                <button @click="router.visit(route('tower.city'))" class="w-full py-3 bg-red-600 hover:bg-red-500 text-white font-bold text-xs rounded-xl shadow">KEMBALI KE KOTA (LANTAI 0)</button>
            </div>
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
