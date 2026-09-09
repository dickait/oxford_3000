s
<script setup>
import { ref, computed, onMounted, onUnmounted, nextTick } from "vue";
import { Head, router } from "@inertiajs/vue3";
import axios from "axios";
import { towerAudio } from "@/Utils/towerAudio";

const props = defineProps({
    floor: {
        type: Object,
        required: true,
    },
    monster: {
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
    word_pool: {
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

// Player State
const playerHp = ref(props.player.current_hp);
const playerMaxHp = ref(props.player.max_hp);
const playerAtk = ref(props.player.atk);
const playerDef = ref(props.player.def);
const playerCoins = ref(props.player.coins);
const activeBuffs = ref({ ...props.player.active_buffs });
const comboStreak = ref(0);
const powerSurgeActive = ref(false);

// Monster State
const monsterHp = ref(props.monster.current_hp);
const monsterMaxHp = ref(props.monster.max_hp);
const isMonsterDefeated = ref(false);

// ATB (Active Time Battle) Timer
const atbIntervalSec = ref(props.monster.attack_interval_sec || 6);
const atbTimeRemaining = ref(atbIntervalSec.value);
const isAtbFrozen = ref(false);
const freezeDuration = ref(0);
let atbTimerLoop = null;

// Word Queue & Input State
const words = ref([...props.word_pool]);
const currentWordIndex = ref(0);
const currentWord = computed(() => words.value[currentWordIndex.value] || null);
const typedInput = ref("");
const inputElement = ref(null);
const wordStartTime = ref(Date.now());
const revealedLettersCount = ref(0);

// Visual FX & Floating Text
const isScreenShaking = ref(false);
const isMonsterFlashing = ref(false);
const isPlayerFlashing = ref(false);
const floatingTexts = ref([]); // { id, text, type: 'crit'|'dmg'|'heal'|'hurt', x, y }

// Modals
const showRetreatModal = ref(false);
const showVictoryModal = ref(false);
const showDefeatModal = ref(false);
const victoryData = ref(null);
const failedWords = ref([]);

// Trigger screen shake
const triggerShake = () => {
    isScreenShaking.value = true;
    setTimeout(() => {
        isScreenShaking.value = false;
    }, 400);
};

// Add floating combat text
const addFloatingText = (text, type = "dmg", target = "monster") => {
    const id = Date.now() + Math.random();
    floatingTexts.value.push({ id, text, type, target });
    setTimeout(() => {
        floatingTexts.value = floatingTexts.value.filter(
            (item) => item.id !== id,
        );
    }, 1200);
};

// ATB Gauge Loop
const startAtbTimer = () => {
    clearInterval(atbTimerLoop);
    atbTimerLoop = setInterval(() => {
        if (
            isMonsterDefeated.value ||
            showVictoryModal.value ||
            showDefeatModal.value ||
            showRetreatModal.value
        ) {
            return;
        }

        // Handle Freeze Item
        if (isAtbFrozen.value) {
            freezeDuration.value -= 0.1;
            if (freezeDuration.value <= 0) {
                isAtbFrozen.value = false;
            }
            return;
        }

        atbTimeRemaining.value -= 0.1;

        // Warning sound on critical timer (< 2s)
        if (atbTimeRemaining.value <= 2.0 && atbTimeRemaining.value > 1.9) {
            towerAudio.playWarningTick();
        }

        if (atbTimeRemaining.value <= 0) {
            handleEnemyAttack();
        }
    }, 100);
};

// Enemy attacks player (Timeout / ATB full)
const handleEnemyAttack = async () => {
    if (isMonsterDefeated.value || playerHp.value <= 0) return;

    atbTimeRemaining.value = atbIntervalSec.value; // Reset bar
    comboStreak.value = 0; // Break combo

    if (currentWord.value) {
        failedWords.value.push(currentWord.value);
    }

    towerAudio.playPlayerHurt();
    isPlayerFlashing.value = true;
    triggerShake();
    setTimeout(() => (isPlayerFlashing.value = false), 300);

    try {
        const response = await axios.post(route("tower.enemy-attack"), {
            monster_atk: props.monster.atk,
            word_sense_id: currentWord.value?.sense_id,
        });

        const data = response.data;
        playerHp.value = data.player_current_hp;
        addFloatingText(`-${data.damage_taken} HP`, "hurt", "player");

        if (data.is_player_dead) {
            handlePlayerDefeat();
            return;
        }

        // Advance word
        advanceToNextWord();
    } catch (e) {
        console.error("Error on enemy attack:", e);
    }
};

// Advance to next word
const advanceToNextWord = () => {
    typedInput.value = "";
    revealedLettersCount.value = 0;
    wordStartTime.value = Date.now();
    currentWordIndex.value = (currentWordIndex.value + 1) % words.value.length;
    focusInput();
};

// Focus Input
const focusInput = () => {
    nextTick(() => {
        if (inputElement.value) {
            inputElement.value.focus();
        }
    });
};

// Handle Typed Input
const onTypeInput = (e) => {
    towerAudio.playTypeBlip();
    const typed = typedInput.value.toUpperCase();

    // Check if player completed spelling
    if (currentWord.value && typed === currentWord.value.headword) {
        submitSpell();
    }
};

// Submit spell to attack monster
const submitSpell = async () => {
    if (!currentWord.value || isMonsterDefeated.value) return;

    const timeTaken = (Date.now() - wordStartTime.value) / 1000;
    towerAudio.playSpellCast();

    try {
        const response = await axios.post(route("tower.submit-spell"), {
            word_sense_id: currentWord.value.sense_id,
            typed_word: typedInput.value,
            time_taken_sec: timeTaken,
            combo_streak: comboStreak.value,
            monster_current_hp: monsterHp.value,
            power_surge_active: powerSurgeActive.value,
        });

        const data = response.data;

        if (data.success) {
            // Hit monster!
            towerAudio.playHitImpact(data.is_critical);
            isMonsterFlashing.value = true;
            triggerShake();
            setTimeout(() => (isMonsterFlashing.value = false), 250);

            monsterHp.value = data.monster_new_hp;
            comboStreak.value = data.new_combo;

            // Damage floating text
            const critLabel = data.is_critical ? "⚡ CRIT " : "";
            addFloatingText(
                `${critLabel}-${data.damage} DMG!`,
                data.is_critical ? "crit" : "dmg",
                "monster",
            );

            // Reset ATB bar on successful hit
            atbTimeRemaining.value = atbIntervalSec.value;
            powerSurgeActive.value = false;

            if (data.is_defeated) {
                handleMonsterDefeated();
                return;
            }

            advanceToNextWord();
        } else {
            // Wrong spelling
            comboStreak.value = 0;
            if (currentWord.value) failedWords.value.push(currentWord.value);
            addFloatingText("MISS!", "miss", "monster");
            typedInput.value = "";
        }
    } catch (e) {
        console.error("Error submitting spell:", e);
    }
};

// Monster Defeated
const handleMonsterDefeated = async () => {
    isMonsterDefeated.value = true;
    clearInterval(atbTimerLoop);
    towerAudio.playVictory();

    try {
        const response = await axios.post(route("tower.claim-victory"), {
            floor_number: props.floor.floor_number,
            camp_id: props.monster.is_boss ? null : props.monster.id,
            is_boss: props.monster.is_boss,
        });

        victoryData.value = response.data.rewards;
        playerCoins.value = response.data.player.coins;
        showVictoryModal.value = true;
    } catch (e) {
        console.error("Error claiming victory:", e);
    }
};

// Player Defeat
const handlePlayerDefeat = () => {
    clearInterval(atbTimerLoop);
    towerAudio.playDefeat();
    showDefeatModal.value = true;
};

// Guard Action
const handleGuard = async () => {
    if (isMonsterDefeated.value || playerHp.value <= 0) return;

    try {
        const response = await axios.post(route("tower.guard"), {
            monster_atk: props.monster.atk,
        });

        const data = response.data;
        playerHp.value = data.player_current_hp;
        towerAudio.playPlayerHurt();
        addFloatingText(`🛡️ -${data.guarded_damage} HP`, "hurt", "player");

        if (data.is_player_dead) {
            handlePlayerDefeat();
            return;
        }

        atbTimeRemaining.value = atbIntervalSec.value;
        advanceToNextWord();
    } catch (e) {
        console.error("Error on guard:", e);
    }
};

// Quick Item Use
const useQuickItem = async (item) => {
    if (item.quantity <= 0) return;

    try {
        const response = await axios.post(route("tower.use-item"), {
            item_id: item.item_id,
        });

        const data = response.data;
        if (data.success) {
            item.quantity = data.remaining_quantity;

            if (data.effect_type === "heal") {
                towerAudio.playHeal();
                playerHp.value = data.player_current_hp;
                addFloatingText(`+${data.effect_value} HP`, "heal", "player");
            } else if (data.effect_type === "freeze") {
                towerAudio.playFreeze();
                isAtbFrozen.value = true;
                freezeDuration.value = data.freeze_duration_sec;
                addFloatingText("❄️ FROZEN 5s", "crit", "monster");
            } else if (data.effect_type === "reveal") {
                revealedLettersCount.value = Math.min(
                    currentWord.value ? currentWord.value.word_length : 2,
                    revealedLettersCount.value + data.letters_to_reveal,
                );
                addFloatingText("🔎 REVEAL", "heal", "player");
            } else if (data.effect_type === "buff_atk") {
                powerSurgeActive.value = true;
                addFloatingText("🔥 2x POWER SURGE", "crit", "player");
            }
        }
    } catch (e) {
        console.error("Error using item:", e);
    }
    focusInput();
};

// Retreat Action
const confirmRetreat = async () => {
    try {
        await axios.post(route("tower.retreat"));
        router.visit(route("dashboard"));
    } catch (e) {
        router.visit(route("dashboard"));
    }
};

// Letter Slots Computation
const displayLetterSlots = computed(() => {
    if (!currentWord.value) return [];
    const target = currentWord.value.headword;
    const typed = typedInput.value.toUpperCase();

    return target.split("").map((letter, idx) => {
        if (idx < typed.length) {
            return { char: typed[idx], filled: true, isHint: false };
        } else if (idx < revealedLettersCount.value) {
            return { char: letter, filled: true, isHint: true };
        } else {
            return { char: "_", filled: false, isHint: false };
        }
    });
});

// Keyboard Hotkeys
const handleKeydown = (e) => {
    if (e.key === "Escape") {
        showRetreatModal.value = true;
    } else if (e.altKey && e.key === "g") {
        handleGuard();
    } else if (e.key === "1" && e.altKey && props.quick_items[0]) {
        useQuickItem(props.quick_items[0]);
    } else if (e.key === "2" && e.altKey && props.quick_items[1]) {
        useQuickItem(props.quick_items[1]);
    } else if (e.key === "3" && e.altKey && props.quick_items[2]) {
        useQuickItem(props.quick_items[2]);
    }
};

onMounted(() => {
    startAtbTimer();
    focusInput();
    window.addEventListener("keydown", handleKeydown);
});

onUnmounted(() => {
    clearInterval(atbTimerLoop);
    window.removeEventListener("keydown", handleKeydown);
});
</script>

<template>
    <Head :title="`Battle: ${monster.name} - Vocab Adventure`" />

    <div
        class="min-h-screen bg-slate-950 text-slate-100 font-mono select-none flex flex-col justify-between p-3 md:p-6 transition-all duration-75 relative overflow-hidden"
        :class="{ 'animate-shake': isScreenShaking }"
        @click="focusInput"
    >
        <!-- Top Navigation Header -->
        <header
            class="flex items-center justify-between bg-slate-900/90 border-2 border-slate-700/80 rounded-xl p-3 px-4 shadow-xl backdrop-blur-md"
        >
            <div class="flex items-center gap-3">
                <span
                    class="text-xs md:text-sm font-bold bg-amber-500/20 text-amber-400 border border-amber-500/40 px-2.5 py-1 rounded"
                >
                    Lantai {{ floor.floor_number }}: {{ floor.name }}
                </span>
                <span
                    class="text-xs bg-indigo-500/20 text-indigo-300 border border-indigo-500/30 px-2 py-0.5 rounded font-bold"
                >
                    CEFR {{ floor.recommended_cefr }}
                </span>
            </div>

            <div class="flex items-center gap-2 md:gap-4">
                <div
                    class="flex items-center gap-1.5 text-xs text-amber-300 font-bold bg-slate-800 px-3 py-1 rounded-lg border border-slate-700"
                >
                    <span>🪙</span>
                    <span>{{ playerCoins }}</span>
                </div>

                <button
                    @click="toggleSound"
                    class="p-1.5 px-2 bg-slate-800 hover:bg-slate-700 border border-slate-600 rounded text-xs transition"
                    :title="isMuted ? 'Unmute Audio' : 'Mute Audio'"
                >
                    {{ isMuted ? "🔇" : "🔊" }}
                </button>

                <button
                    @click="showRetreatModal = true"
                    class="bg-rose-950/60 hover:bg-rose-900 border border-rose-700 text-rose-300 text-xs px-3 py-1.5 rounded transition font-bold"
                >
                    🏃 Mundur
                </button>
            </div>
        </header>

        <!-- Main Arena Area -->
        <main
            class="flex-1 flex flex-col justify-center items-center my-4 max-w-3xl w-full mx-auto relative"
        >
            <!-- Monster Display Card -->
            <div
                class="w-full bg-slate-900/90 border-2 rounded-2xl p-5 shadow-2xl relative transition-all duration-150"
                :class="[
                    monster.is_boss
                        ? 'border-red-600/70 shadow-red-950/40'
                        : 'border-slate-700',
                    {
                        'bg-red-950/80 border-red-500 scale-95':
                            isMonsterFlashing,
                    },
                ]"
            >
                <!-- Monster Floating Combat Text -->
                <div
                    class="absolute inset-0 pointer-events-none flex justify-center items-center z-30"
                >
                    <div
                        v-for="ft in floatingTexts.filter(
                            (f) => f.target === 'monster',
                        )"
                        :key="ft.id"
                        class="absolute animate-float-up font-extrabold text-2xl md:text-4xl filter drop-shadow-md"
                        :class="{
                            'text-amber-300 scale-125': ft.type === 'crit',
                            'text-orange-400': ft.type === 'dmg',
                            'text-cyan-300': ft.type === 'heal',
                            'text-slate-400': ft.type === 'miss',
                        }"
                    >
                        {{ ft.text }}
                    </div>
                </div>

                <!-- Monster Header & Health -->
                <div class="flex items-center justify-between mb-2">
                    <div class="flex items-center gap-2">
                        <span
                            v-if="monster.is_boss"
                            class="bg-red-600 text-white text-[10px] font-black uppercase px-2 py-0.5 rounded tracking-wider animate-pulse"
                        >
                            RAID BOSS
                        </span>
                        <h2
                            class="text-base md:text-xl font-bold text-slate-100"
                        >
                            {{ monster.name }}
                        </h2>
                    </div>
                    <span class="text-xs md:text-sm font-bold text-slate-300">
                        {{ monsterHp }} / {{ monsterMaxHp }} HP
                    </span>
                </div>

                <!-- Monster HP Bar -->
                <div
                    class="w-full bg-slate-950 rounded-full h-4 p-0.5 border border-slate-700 overflow-hidden mb-4"
                >
                    <div
                        class="h-full rounded-full transition-all duration-300"
                        :class="
                            monster.is_boss
                                ? 'bg-gradient-to-r from-red-600 to-rose-400'
                                : 'bg-gradient-to-r from-emerald-500 to-green-400'
                        "
                        :style="{
                            width: `${Math.max(0, (monsterHp / monsterMaxHp) * 100)}%`,
                        }"
                    ></div>
                </div>

                <!-- Monster Center Stage Sprite / Graphic -->
                <div class="flex justify-center my-4 py-2">
                    <div
                        class="w-24 h-24 md:w-32 md:h-32 rounded-2xl flex items-center justify-center text-5xl md:text-6xl border-4 transition-transform duration-100"
                        :class="[
                            monster.is_boss
                                ? 'bg-red-950/50 border-red-700/80 animate-bounce-slow'
                                : 'bg-slate-800/80 border-slate-600',
                            { 'scale-110 rotate-3': isMonsterFlashing },
                        ]"
                    >
                        <span v-if="monster.is_boss">👹</span>
                        <span v-else-if="monster.sprite.includes('bat')"
                            >🦇</span
                        >
                        <span v-else-if="monster.sprite.includes('wolf')"
                            >🐺</span
                        >
                        <span v-else-if="monster.sprite.includes('goblin')"
                            >👺</span
                        >
                        <span v-else>🌱</span>
                    </div>
                </div>

                <!-- Active Time Battle (ATB) Gauge -->
                <div
                    class="mt-2 bg-slate-950/80 p-2.5 rounded-xl border border-slate-800"
                >
                    <div
                        class="flex justify-between items-center text-xs font-bold mb-1"
                    >
                        <span
                            :class="
                                isAtbFrozen
                                    ? 'text-cyan-300'
                                    : 'text-orange-400'
                            "
                        >
                            {{
                                isAtbFrozen
                                    ? "❄️ CHRONO FREEZE AKTIF"
                                    : "⚡ METERAN SERANGAN MUSUH"
                            }}
                        </span>
                        <span
                            :class="
                                atbTimeRemaining <= 2.0 && !isAtbFrozen
                                    ? 'text-red-400 font-extrabold animate-ping'
                                    : 'text-slate-400'
                            "
                        >
                            {{
                                isAtbFrozen
                                    ? `${freezeDuration.toFixed(1)}s`
                                    : `${Math.max(0, atbTimeRemaining).toFixed(1)}s`
                            }}
                        </span>
                    </div>

                    <div
                        class="w-full bg-slate-900 rounded-full h-2.5 overflow-hidden p-0.5 border border-slate-800"
                    >
                        <div
                            class="h-full rounded-full transition-all duration-100"
                            :class="[
                                isAtbFrozen
                                    ? 'bg-cyan-400 animate-pulse'
                                    : atbTimeRemaining <= 2.0
                                      ? 'bg-red-500 animate-pulse'
                                      : 'bg-amber-400',
                            ]"
                            :style="{
                                width: `${Math.min(100, Math.max(0, (atbTimeRemaining / atbIntervalSec) * 100))}%`,
                            }"
                        ></div>
                    </div>
                </div>
            </div>

            <!-- Spellbook Arcane Typing Panel -->
            <div
                class="w-full mt-4 bg-slate-900 border-2 border-indigo-700/60 rounded-2xl p-5 shadow-2xl relative"
            >
                <div class="flex justify-between items-start mb-3">
                    <div class="flex items-center gap-2">
                        <span
                            class="text-xs bg-indigo-600/30 text-indigo-300 border border-indigo-500/40 px-2 py-0.5 rounded font-bold uppercase"
                        >
                            {{ currentWord?.part_of_speech || "Vocabulary" }}
                        </span>
                        <span
                            class="text-xs bg-amber-500/20 text-amber-400 border border-amber-500/30 px-2 py-0.5 rounded font-bold"
                        >
                            Level {{ currentWord?.cefr_level || "A1" }}
                        </span>
                    </div>

                    <!-- Combo Streak Multiplier -->
                    <div
                        v-if="comboStreak > 0"
                        class="flex items-center gap-1 bg-amber-500/20 border border-amber-500/40 px-3 py-1 rounded-full text-xs text-amber-300 font-extrabold animate-pulse"
                    >
                        <span>🔥 COMBO</span>
                        <span>x{{ comboStreak }}</span>
                        <span class="text-[10px] text-amber-400/80"
                            >(+{{ Math.min(100, comboStreak * 5) }}% DMG)</span
                        >
                    </div>
                </div>

                <!-- Indonesian Clue -->
                <div class="text-center my-3">
                    <div
                        class="text-xs text-slate-400 uppercase tracking-widest font-bold mb-1"
                    >
                        Arti Bahasa Indonesia:
                    </div>
                    <div class="text-lg md:text-2xl font-bold text-amber-300">
                        "{{ currentWord?.meaning || "Memuat mantra..." }}"
                    </div>
                </div>

                <!-- Visual Dynamic Letter Slots -->
                <div class="flex justify-center flex-wrap gap-2 my-4">
                    <div
                        v-for="(slot, idx) in displayLetterSlots"
                        :key="idx"
                        class="w-8 h-10 md:w-11 md:h-14 border-2 rounded-lg flex items-center justify-center text-lg md:text-2xl font-extrabold uppercase transition-all"
                        :class="[
                            slot.filled && !slot.isHint
                                ? 'bg-indigo-900/60 border-indigo-400 text-indigo-200 shadow-md shadow-indigo-500/20'
                                : slot.isHint
                                  ? 'bg-amber-950/50 border-amber-500 text-amber-300 animate-pulse'
                                  : 'bg-slate-950/60 border-slate-700 text-slate-500',
                        ]"
                    >
                        {{ slot.char }}
                    </div>
                </div>

                <!-- Auto-Focus Typing Input -->
                <div class="relative">
                    <input
                        ref="inputElement"
                        v-model="typedInput"
                        @input="onTypeInput"
                        type="text"
                        autofocus
                        autocomplete="off"
                        autocorrect="off"
                        autocapitalize="characters"
                        spellcheck="false"
                        placeholder="Ketik mantra ejaan di sini..."
                        class="w-full bg-slate-950 border-2 border-indigo-500/50 focus:border-indigo-400 rounded-xl p-3 px-4 text-center text-lg md:text-xl font-bold uppercase tracking-widest text-indigo-100 placeholder:text-slate-600 focus:ring-2 focus:ring-indigo-500/30 outline-none transition"
                    />
                </div>
            </div>
        </main>

        <!-- Bottom Player Stats & Quick Slot Action Bar -->
        <footer
            class="bg-slate-900/90 border-2 border-slate-700/80 rounded-xl p-3 md:p-4 shadow-xl backdrop-blur-md max-w-3xl w-full mx-auto relative"
        >
            <!-- Player Floating Combat Text -->
            <div
                class="absolute inset-0 pointer-events-none flex justify-center items-center z-30"
            >
                <div
                    v-for="ft in floatingTexts.filter(
                        (f) => f.target === 'player',
                    )"
                    :key="ft.id"
                    class="absolute animate-float-up font-extrabold text-2xl md:text-3xl filter drop-shadow-md text-red-400"
                >
                    {{ ft.text }}
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-center">
                <!-- Player HP & Attributes -->
                <div>
                    <div
                        class="flex justify-between items-center text-xs font-bold mb-1"
                    >
                        <span class="text-emerald-400">🧙 HERO</span>
                        <span class="text-slate-300"
                            >{{ playerHp }} / {{ playerMaxHp }} HP</span
                        >
                    </div>

                    <div
                        class="w-full bg-slate-950 rounded-full h-3 p-0.5 border border-slate-800 overflow-hidden mb-2"
                    >
                        <div
                            class="h-full rounded-full transition-all duration-300"
                            :class="
                                playerHp <= 25
                                    ? 'bg-red-500 animate-pulse'
                                    : 'bg-emerald-500'
                            "
                            :style="{
                                width: `${Math.max(0, (playerHp / playerMaxHp) * 100)}%`,
                            }"
                        ></div>
                    </div>

                    <div class="flex items-center gap-3 text-xs text-slate-400">
                        <span
                            >🗡️ ATK:
                            <strong class="text-slate-200"
                                >+{{ playerAtk }}</strong
                            ></span
                        >
                        <span
                            >🛡️ DEF:
                            <strong class="text-slate-200"
                                >+{{ playerDef }}</strong
                            ></span
                        >
                        <span
                            v-if="powerSurgeActive"
                            class="text-orange-400 font-bold animate-pulse"
                            >🔥 2x SURGE</span
                        >
                    </div>
                </div>

                <!-- Quick Inventory Action Slots & Guard -->
                <div class="flex items-center justify-end gap-2">
                    <!-- Quick Slot 1..3 -->
                    <button
                        v-for="(item, idx) in quick_items"
                        :key="item.inventory_id"
                        @click="useQuickItem(item)"
                        :disabled="item.quantity <= 0"
                        class="relative p-2 bg-slate-800 hover:bg-slate-700 disabled:opacity-40 disabled:cursor-not-allowed border border-slate-600 rounded-lg text-xs font-bold transition flex flex-col items-center"
                        :title="`Gunakan ${item.name} (Alt+${idx + 1})`"
                    >
                        <span class="text-lg">
                            <span v-if="item.effect_type === 'heal'">❤️</span>
                            <span v-else-if="item.effect_type === 'freeze'"
                                >❄️</span
                            >
                            <span v-else-if="item.effect_type === 'reveal'"
                                >🔎</span
                            >
                            <span v-else>🔥</span>
                        </span>
                        <span
                            class="absolute -top-1.5 -right-1.5 bg-indigo-600 text-[10px] text-white px-1.5 rounded-full border border-indigo-400"
                        >
                            {{ item.quantity }}
                        </span>
                        <span class="text-[9px] text-slate-400"
                            >Alt+{{ idx + 1 }}</span
                        >
                    </button>

                    <!-- Guard Button -->
                    <button
                        @click="handleGuard"
                        class="px-3 py-2 bg-slate-800 hover:bg-slate-700 border border-slate-600 text-slate-200 text-xs rounded-lg font-bold transition flex flex-col items-center"
                        title="Tahan 50% damage musuh dan ganti kata (Alt+G)"
                    >
                        <span class="text-lg">🛡️</span>
                        <span class="text-[9px] text-slate-400"
                            >GUARD (Alt+G)</span
                        >
                    </button>
                </div>
            </div>
        </footer>

        <!-- MODAL: VICTORY -->
        <div
            v-if="showVictoryModal"
            class="fixed inset-0 bg-black/85 backdrop-blur-md flex items-center justify-center p-4 z-50 animate-fade-in"
        >
            <div
                class="bg-slate-900 border-2 border-amber-500/80 rounded-2xl max-w-md w-full p-6 text-center shadow-2xl"
            >
                <div class="text-5xl mb-2 animate-bounce">🎉</div>
                <h3 class="text-2xl font-black text-amber-400 mb-1">
                    {{
                        monster.is_boss
                            ? "RAID BOSS DEFEATED!"
                            : "CAMP CLEARED!"
                    }}
                </h3>
                <p class="text-xs text-slate-300 mb-5">
                    {{ monster.name }} berhasil kamu kalahkan dengan keahlian
                    ejaanmu!
                </p>

                <!-- Rewards List -->
                <div
                    class="bg-slate-950 p-4 rounded-xl border border-slate-800 mb-6 text-left space-y-2"
                >
                    <div
                        class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2"
                    >
                        Reward Diperoleh:
                    </div>
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-300">⭐ Exp Karakter:</span>
                        <span class="text-amber-400 font-bold"
                            >+{{ victoryData?.xp || 0 }} XP</span
                        >
                    </div>
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-300">🪙 Koin Dungeon:</span>
                        <span class="text-amber-400 font-bold"
                            >+{{ victoryData?.coins || 0 }} Koin</span
                        >
                    </div>
                    <div
                        v-if="victoryData?.boss_key_acquired"
                        class="flex items-center justify-between text-sm bg-amber-500/10 p-2 rounded border border-amber-500/30"
                    >
                        <span class="text-amber-300 font-bold"
                            >🔑 Boss Key Acquired!</span
                        >
                        <span class="text-xs text-amber-200"
                            >Gerbang Terbuka</span
                        >
                    </div>
                    <div
                        v-if="victoryData?.item_drop"
                        class="flex items-center justify-between text-sm bg-indigo-500/10 p-2 rounded border border-indigo-500/30"
                    >
                        <span class="text-indigo-300 font-bold"
                            >📦 Drop: {{ victoryData.item_drop }}</span
                        >
                        <span class="text-xs text-indigo-200">+1 Item</span>
                    </div>
                </div>

                <button
                    @click="router.visit(route('dashboard'))"
                    class="w-full py-3 bg-gradient-to-r from-amber-500 to-yellow-400 hover:from-amber-600 hover:to-yellow-500 text-slate-950 font-black rounded-xl text-sm transition shadow-lg shadow-amber-500/20"
                >
                    LANJUTKAN EKSPLORASI
                </button>
            </div>
        </div>

        <!-- MODAL: DEFEAT & DEFEAT RECAP -->
        <div
            v-if="showDefeatModal"
            class="fixed inset-0 bg-black/90 backdrop-blur-md flex items-center justify-center p-4 z-50 animate-fade-in"
        >
            <div
                class="bg-slate-900 border-2 border-red-600/80 rounded-2xl max-w-md w-full p-6 text-center shadow-2xl"
            >
                <div class="text-5xl mb-2">💀</div>
                <h3 class="text-2xl font-black text-red-500 mb-1">
                    KAMU PINGSAN!
                </h3>
                <p class="text-xs text-slate-300 mb-4">
                    HP karaktermu habis. Kamu dievakuasi kembali ke Kota (Lantai
                    0).
                </p>

                <!-- Defeat Recap: Failed Words -->
                <div
                    class="bg-slate-950 p-4 rounded-xl border border-slate-800 mb-6 text-left max-h-48 overflow-y-auto"
                >
                    <div
                        class="text-xs font-bold text-red-400 uppercase tracking-wider mb-2"
                    >
                        📖 Evaluasi Kata yang Gagal:
                    </div>
                    <div
                        v-if="failedWords.length === 0"
                        class="text-xs text-slate-500 italic"
                    >
                        Tidak ada kata gagal spesifik.
                    </div>
                    <div
                        v-for="(fw, idx) in failedWords"
                        :key="idx"
                        class="border-b border-slate-800 py-1.5 last:border-none text-xs flex justify-between"
                    >
                        <span class="font-bold text-slate-200">{{
                            fw.headword
                        }}</span>
                        <span class="text-slate-400 truncate max-w-[180px]">{{
                            fw.meaning
                        }}</span>
                    </div>
                </div>

                <button
                    @click="router.visit(route('dashboard'))"
                    class="w-full py-3 bg-red-600 hover:bg-red-700 text-white font-black rounded-xl text-sm transition shadow-lg shadow-red-600/30"
                >
                    KEMBALI KE KOTA (LANTAI 0)
                </button>
            </div>
        </div>

        <!-- MODAL: RETREAT CONFIRMATION -->
        <div
            v-if="showRetreatModal"
            class="fixed inset-0 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4 z-50"
        >
            <div
                class="bg-slate-900 border-2 border-slate-700 rounded-2xl max-w-sm w-full p-6 text-center shadow-2xl"
            >
                <div class="text-4xl mb-2">🏃</div>
                <h3 class="text-lg font-bold text-slate-100 mb-2">
                    Mundur Taktis?
                </h3>
                <p class="text-xs text-slate-400 mb-5">
                    Mundur dari pertarungan ini akan dikenakan penalti
                    kehilangan 10% koin yang kamu miliki.
                </p>

                <div class="flex gap-3">
                    <button
                        @click="showRetreatModal = false"
                        class="flex-1 py-2.5 bg-slate-800 hover:bg-slate-700 border border-slate-600 text-slate-200 text-xs font-bold rounded-xl transition"
                    >
                        BATAL
                    </button>
                    <button
                        @click="confirmRetreat"
                        class="flex-1 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl transition"
                    >
                        YA, MUNDUR
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
@keyframes floatUp {
    0% {
        opacity: 1;
        transform: translateY(0px) scale(0.9);
    }
    50% {
        opacity: 1;
        transform: translateY(-25px) scale(1.1);
    }
    100% {
        opacity: 0;
        transform: translateY(-50px) scale(1);
    }
}

.animate-float-up {
    animation: floatUp 1.2s ease-out forwards;
}

@keyframes shake {
    0%,
    100% {
        transform: translateX(0);
    }
    20%,
    60% {
        transform: translateX(-6px);
    }
    40%,
    80% {
        transform: translateX(6px);
    }
}

.animate-shake {
    animation: shake 0.35s ease-in-out;
}

@keyframes bounceSlow {
    0%,
    100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-8px);
    }
}

.animate-bounce-slow {
    animation: bounceSlow 2s ease-in-out infinite;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: scale(0.95);
    }
    to {
        opacity: 1;
        transform: scale(1);
    }
}

.animate-fade-in {
    animation: fadeIn 0.25s ease-out forwards;
}
</style>
