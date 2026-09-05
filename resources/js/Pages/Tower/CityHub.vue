<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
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

// Local state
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

// Buy Shop Item
const buyItem = async (item) => {
    try {
        const response = await axios.post(route('tower.city.buy-item'), {
            item_id: item.id,
            quantity: 1,
        });

        const data = response.data;
        if (data.success) {
            playerCoins.value = data.remaining_coins;
            towerAudio.playHeal();
            setFeedback(data.message);

            // Update inventory
            const existing = inventoryList.value.find(i => i.item_id === item.id);
            if (existing) {
                existing.quantity = data.inventory_item.quantity;
            } else {
                inventoryList.value.push({
                    item_id: item.id,
                    name: item.name,
                    quantity: data.inventory_item.quantity,
                    quick_slot: data.inventory_item.quick_slot,
                    effect_type: item.effect_type,
                });
            }
        }
    } catch (e) {
        setFeedback(e.response?.data?.message || 'Gagal membeli item.', true);
    }
};

// Upgrade Blacksmith Stat
const upgradeStat = async (statType) => {
    try {
        const response = await axios.post(route('tower.city.upgrade-stat'), {
            stat_type: statType,
        });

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

// Sanctuary: Activate Revenge Buff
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

// Enter Dungeon Floor
const startFloorExpedition = (floorNum) => {
    router.visit(route('tower.floor', { floor: floorNum }));
};
</script>

<template>
    <Head title="Lantai 0: Lexicon Haven (Kota Aman) - Vocab Adventure" />

    <AuthenticatedLayout>
        <div class="space-y-6 max-w-5xl mx-auto pb-12 font-mono">
            <!-- Header Hub Hero Banner -->
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-slate-900 via-amber-950/40 to-slate-900 border-2 border-amber-500/40 p-5 md:p-8 shadow-2xl shadow-amber-950/40">
                <div class="relative z-10 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                    <div>
                        <div class="inline-flex items-center gap-2 bg-amber-500/20 text-amber-300 border border-amber-500/40 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider mb-2">
                            🏰 Lantai 0 — Safe Hub
                        </div>
                        <h1 class="text-2xl md:text-4xl font-extrabold text-white tracking-tight">
                            Lexicon Haven
                        </h1>
                        <p class="text-xs md:text-sm text-slate-300 max-w-xl mt-1">
                            Kota aman di kaki Menara Kosakata. Persiapkan potion, tempa senjata, latih kata-kata yang sulit, dan masuki gerbang dungeon!
                        </p>
                    </div>

                    <!-- Player Mini Stat Pill -->
                    <div class="bg-slate-950/90 border border-slate-700 p-4 rounded-2xl flex flex-wrap items-center gap-4 text-xs font-bold shadow-xl">
                        <div class="flex items-center gap-1.5 text-amber-300">
                            <span class="text-base">🪙</span>
                            <span>{{ playerCoins }} Koin</span>
                        </div>
                        <div class="flex items-center gap-1.5 text-red-400">
                            <span>🗡️ ATK:</span>
                            <span class="text-slate-100">+{{ playerAtk }}</span>
                        </div>
                        <div class="flex items-center gap-1.5 text-sky-400">
                            <span>🛡️ DEF:</span>
                            <span class="text-slate-100">+{{ playerDef }}</span>
                        </div>
                        <div v-if="activeBuffs.revenge_aura" class="text-purple-300 animate-pulse">
                            ⚡ REVENGE (+15%)
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Feedback Alert -->
            <div v-if="actionFeedback" class="p-3 rounded-xl text-center text-xs font-bold transition-all shadow-lg" :class="actionFeedback.isError ? 'bg-red-950/80 border border-red-500 text-red-200' : 'bg-emerald-950/80 border border-emerald-500 text-emerald-200'">
                {{ actionFeedback.msg }}
            </div>

            <!-- Town Locations Grid (4 Main Buildings) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                
                <!-- 1. Alchemist Shop -->
                <div
                    @click="activeModal = 'shop'"
                    class="group bg-slate-900/90 hover:bg-slate-900 border-2 border-indigo-500/40 hover:border-indigo-400 p-6 rounded-2xl cursor-pointer transition-all duration-200 shadow-xl flex flex-col justify-between"
                >
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-3xl">🧪</span>
                            <span class="text-xs bg-indigo-500/20 text-indigo-300 px-2 py-0.5 rounded font-bold uppercase">Toko Ramuan</span>
                        </div>
                        <h2 class="text-xl font-bold text-white group-hover:text-indigo-300 transition">Alchemist Shop</h2>
                        <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                            Beli ramuan Health Potion, Chrono Freeze Scroll, dan Rune of Clue untuk bekal bertahan hidup di dalam dungeon.
                        </p>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-800 flex justify-between items-center text-xs text-indigo-400 font-bold">
                        <span>Buka Toko</span>
                        <span>➔</span>
                    </div>
                </div>

                <!-- 2. Blacksmith Forge -->
                <div
                    @click="activeModal = 'blacksmith'"
                    class="group bg-slate-900/90 hover:bg-slate-900 border-2 border-orange-500/40 hover:border-orange-400 p-6 rounded-2xl cursor-pointer transition-all duration-200 shadow-xl flex flex-col justify-between"
                >
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-3xl">⚒️</span>
                            <span class="text-xs bg-orange-500/20 text-orange-300 px-2 py-0.5 rounded font-bold uppercase">Pandai Besi</span>
                        </div>
                        <h2 class="text-xl font-bold text-white group-hover:text-orange-300 transition">Blacksmith Forge</h2>
                        <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                            Tingkatkan Base Attack mantra senjatamu (+ATK) atau tempa armor zirah tebal (+DEF) untuk mengurangi serangan musuh.
                        </p>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-800 flex justify-between items-center text-xs text-orange-400 font-bold">
                        <span>Tempa Perlengkapan</span>
                        <span>➔</span>
                    </div>
                </div>

                <!-- 3. LexiDex Sanctuary -->
                <div
                    @click="activeModal = 'sanctuary'"
                    class="group bg-slate-900/90 hover:bg-slate-900 border-2 border-purple-500/40 hover:border-purple-400 p-6 rounded-2xl cursor-pointer transition-all duration-200 shadow-xl flex flex-col justify-between"
                >
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-3xl">📚</span>
                            <span class="text-xs bg-purple-500/20 text-purple-300 px-2 py-0.5 rounded font-bold uppercase">Tempat Meditasi</span>
                        </div>
                        <h2 class="text-xl font-bold text-white group-hover:text-purple-300 transition">LexiDex Sanctuary</h2>
                        <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                            Latih dan pelajari kembali kata-kata yang sempat membuatmu gagal di ekspedisi sebelumnya untuk memicu **Revenge Aura (+15% ATK)**!
                        </p>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-800 flex justify-between items-center text-xs text-purple-400 font-bold">
                        <span>{{ failedWordsList.length }} Kata Butuh Evaluasi</span>
                        <span>➔</span>
                    </div>
                </div>

                <!-- 4. Tower Gate Entrance -->
                <div
                    @click="activeModal = 'gate'"
                    class="group bg-gradient-to-br from-amber-950/60 via-slate-900 to-slate-900 border-2 border-amber-500/50 hover:border-amber-400 p-6 rounded-2xl cursor-pointer transition-all duration-200 shadow-2xl flex flex-col justify-between"
                >
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-3xl animate-bounce">🚪</span>
                            <span class="text-xs bg-amber-500/30 text-amber-300 px-2 py-0.5 rounded font-bold uppercase">Pintu Menara</span>
                        </div>
                        <h2 class="text-xl font-bold text-amber-400 group-hover:text-yellow-300 transition">Gerbang Ekspedisi Menara</h2>
                        <p class="text-xs text-slate-300 mt-1 leading-relaxed">
                            Pilih lantai checkpoint dan masuki dungeon menara 100 lantai untuk bertarung dan menaklukkan monster!
                        </p>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-800 flex justify-between items-center text-xs text-amber-400 font-bold">
                        <span>Lantai Terbuka: Max Lantai {{ player.max_unlocked_floor || 1 }}</span>
                        <span>Masuk ➔</span>
                    </div>
                </div>
            </div>

            <!-- MODAL: ALCHEMIST SHOP -->
            <div v-if="activeModal === 'shop'" class="fixed inset-0 bg-black/85 backdrop-blur-sm flex items-center justify-center p-4 z-50 animate-fade-in">
                <div class="bg-slate-900 border-2 border-indigo-500/70 rounded-2xl max-w-lg w-full p-6 shadow-2xl">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-xl font-bold text-indigo-300 flex items-center gap-2">
                            <span>🧪</span> Alchemist Shop
                        </h3>
                        <button @click="activeModal = null" class="text-slate-400 hover:text-white text-lg">✕</button>
                    </div>

                    <div class="space-y-3 max-h-80 overflow-y-auto mb-5 pr-1">
                        <div
                            v-for="item in shop_items.filter(i => i.type === 'consumable')"
                            :key="item.id"
                            class="bg-slate-950 border border-slate-800 p-3 rounded-xl flex items-center justify-between gap-3"
                        >
                            <div>
                                <div class="font-bold text-sm text-slate-100">{{ item.name }}</div>
                                <div class="text-[11px] text-slate-400">{{ item.description }}</div>
                            </div>
                            <button
                                @click="buyItem(item)"
                                :disabled="playerCoins < item.price_coins"
                                class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-500 disabled:opacity-40 disabled:cursor-not-allowed text-white text-xs font-bold rounded-lg whitespace-nowrap transition"
                            >
                                🪙 {{ item.price_coins }} Koin
                            </button>
                        </div>
                    </div>

                    <button @click="activeModal = null" class="w-full py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl">
                        TUTUP TOKO
                    </button>
                </div>
            </div>

            <!-- MODAL: BLACKSMITH FORGE -->
            <div v-if="activeModal === 'blacksmith'" class="fixed inset-0 bg-black/85 backdrop-blur-sm flex items-center justify-center p-4 z-50 animate-fade-in">
                <div class="bg-slate-900 border-2 border-orange-500/70 rounded-2xl max-w-md w-full p-6 shadow-2xl">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-xl font-bold text-orange-300 flex items-center gap-2">
                            <span>⚒️</span> Blacksmith Forge
                        </h3>
                        <button @click="activeModal = null" class="text-slate-400 hover:text-white text-lg">✕</button>
                    </div>

                    <div class="space-y-4 mb-6">
                        <!-- Upgrade Attack -->
                        <div class="bg-slate-950 border border-slate-800 p-4 rounded-xl flex items-center justify-between">
                            <div>
                                <div class="font-bold text-sm text-slate-100">Tempa Senjata (+5 ATK)</div>
                                <div class="text-xs text-slate-400">Bonus ATK Saat Ini: <strong class="text-slate-200">+{{ playerAtk }}</strong></div>
                            </div>
                            <button
                                @click="upgradeStat('atk')"
                                class="px-4 py-2 bg-orange-600 hover:bg-orange-500 text-white text-xs font-bold rounded-lg transition"
                            >
                                🪙 {{ 100 + (playerAtk * 50) }}
                            </button>
                        </div>

                        <!-- Upgrade Defense -->
                        <div class="bg-slate-950 border border-slate-800 p-4 rounded-xl flex items-center justify-between">
                            <div>
                                <div class="font-bold text-sm text-slate-100">Tempa Zirah (+3 DEF)</div>
                                <div class="text-xs text-slate-400">Bonus DEF Saat Ini: <strong class="text-slate-200">+{{ playerDef }}</strong></div>
                            </div>
                            <button
                                @click="upgradeStat('def')"
                                class="px-4 py-2 bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold rounded-lg transition"
                            >
                                🪙 {{ 100 + (playerDef * 50) }}
                            </button>
                        </div>
                    </div>

                    <button @click="activeModal = null" class="w-full py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl">
                        KEMBALI KE KOTA
                    </button>
                </div>
            </div>

            <!-- MODAL: LEXIDEX SANCTUARY (REVENGE BUFF) -->
            <div v-if="activeModal === 'sanctuary'" class="fixed inset-0 bg-black/85 backdrop-blur-sm flex items-center justify-center p-4 z-50 animate-fade-in">
                <div class="bg-slate-900 border-2 border-purple-500/70 rounded-2xl max-w-lg w-full p-6 shadow-2xl">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-xl font-bold text-purple-300 flex items-center gap-2">
                            <span>📚</span> LexiDex Sanctuary
                        </h3>
                        <button @click="activeModal = null" class="text-slate-400 hover:text-white text-lg">✕</button>
                    </div>

                    <p class="text-xs text-slate-300 mb-4">
                        Pelajari kembali kata-kata yang sempat salah saat ekspedisi sebelumnya untuk mengaktifkan <strong>Revenge Aura (+15% ATK)</strong>!
                    </p>

                    <div class="bg-slate-950 border border-slate-800 p-3 rounded-xl max-h-56 overflow-y-auto mb-5 space-y-2">
                        <div v-if="failedWordsList.length === 0" class="text-xs text-slate-500 text-center py-4 italic">
                            Tidak ada kata yang gagal. Kamu siap bertualang dengan prima!
                        </div>
                        <div
                            v-for="fw in failedWordsList"
                            :key="fw.id"
                            class="border-b border-slate-800 py-1.5 last:border-none text-xs flex justify-between items-center"
                        >
                            <span class="font-bold text-slate-200 uppercase">{{ fw.headword }}</span>
                            <span class="text-slate-400 truncate max-w-[200px]">{{ fw.meaning }}</span>
                        </div>
                    </div>

                    <div class="flex gap-3">
                        <button
                            v-if="failedWordsList.length > 0"
                            @click="activateRevengeAura"
                            class="flex-1 py-3 bg-purple-600 hover:bg-purple-500 text-white text-xs font-bold rounded-xl transition shadow-lg shadow-purple-600/30"
                        >
                            ⚡ AKTIFKAN REVENGE AURA (+15% ATK)
                        </button>
                        <button @click="activeModal = null" class="flex-1 py-3 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl">
                            TUTUP
                        </button>
                    </div>
                </div>
            </div>

            <!-- MODAL: TOWER CHECKPOINT GATE -->
            <div v-if="activeModal === 'gate'" class="fixed inset-0 bg-black/85 backdrop-blur-sm flex items-center justify-center p-4 z-50 animate-fade-in">
                <div class="bg-slate-900 border-2 border-amber-500/80 rounded-2xl max-w-md w-full p-6 shadow-2xl text-center">
                    <div class="text-4xl mb-2">🚪</div>
                    <h3 class="text-xl font-bold text-amber-400 mb-1">Pilih Lantai Menara</h3>
                    <p class="text-xs text-slate-300 mb-5">
                        Pilih lantai checkpoint yang ingin kamu jelajahi:
                    </p>

                    <div class="grid grid-cols-3 gap-2.5 mb-6 max-h-56 overflow-y-auto">
                        <button
                            v-for="cp in checkpoints"
                            :key="cp"
                            @click="startFloorExpedition(cp)"
                            class="p-3 bg-slate-950 hover:bg-amber-500/20 border border-slate-700 hover:border-amber-400 text-slate-200 hover:text-amber-300 rounded-xl text-xs font-bold transition flex flex-col items-center gap-1"
                        >
                            <span class="text-base">🏰</span>
                            <span>Lantai {{ cp }}</span>
                        </button>
                    </div>

                    <button @click="activeModal = null" class="w-full py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl">
                        BATAL
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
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
