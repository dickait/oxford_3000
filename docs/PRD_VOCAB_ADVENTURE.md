# Product Requirements Document (PRD)
## Vocab Adventure: Tower of Words (Full-Screen 2D In-Map Vocabulary RPG & Dungeon Crawler)

---

## 1. Executive Summary & Visi Produk

**Vocab Adventure: Tower of Words** adalah game petualangan *Pure 2D Top-Down Retro RPG & Dungeon Crawler* yang mentransformasi pembelajaran kosakata bahasa Inggris (Oxford 3000 & perluasan CEFR A1–C1) menjadi petualangan visual interaktif menaklukkan menara 100 lantai.

### 🌟 Core Philosophy: *"Seamless In-Map 2D RPG Immersion"*
- **100% Peta 2D RPG di Setiap Lantai:** Seluruh lantai (Lantai 0 Kota Aman s/d Lantai 100 Dungeon) disajikan sebagai **Map 2D Top-Down interaktif** penuh. Karakter Hero dapat bergerak bebas menjelajahi lingkungan.
- **Full-Screen Immersive Canvas:** Layar game memenuhi viewport browser (*full-screen game viewport*) layaknya game RPG retro (GBA / SNES / Pokédex RPG).
- **Seamless In-Map Face-to-Face Combat (Zero Page Reload):** Pertarungan melawan monster camp atau Raid Boss terjadi **langsung di atas map 2D** tanpa berpindah atau me-reload halaman web. Kamera fokus/menyorot panggung, Hero dan Monster berhadapan *face-to-face*, melancarkan proyektil mantra dan serangan animasi real-time.
- **Minimalist Clean In-Game Interface:** Menghilangkan tumpukan kartu web dan teks deskripsi panjang di luar canvas. Semua objek interaktif di dalam map ditampilkan dengan standar minimalis: **Ikon Visual Pixel/Canvas + Title Ringkas Melayang (Overhead Label)** di atasnya.
- **Floating Heads-Up Display (HUD):** Status HP, Koin, Buff, dan Indikator Lantai ditampilkan sebagai overlay HUD transparan minimalis di sudut layar tanpa mengganggu pandangan map.
- **Active Time Combat (ATB):** Pertarungan kata real-time dengan meteran serangan monster aktif, mengetik mantra kata bahasa Inggris sebelum monster menyerang.

---

## 2. Aset & Desain Visual / Audio

### 2.1 Visual Assets (Bitmap & Spritesheet)
- **Sumber Utama:** **[Kenney.nl](https://kenney.nl/assets/series:Tiny)** (Tiny Dungeon & Micro Roguelike Pack) — Lisensi: **CC0 (Public Domain)**.
- **Spesifikasi:**
  - Tileset ukuran standar 16×16 piksel (Dinding, Lantai Batu, Rumput Kota, Pintu Gerbang, Obor, Peti Harta, Api Unggun, Air Mancur, Bangunan).
  - Karakter Hero (Kesatria, Penyihir) & NPC Kota (Alchemist, Blacksmith, Guild Master).
  - Monster & Boss Sprites (Slime, Bat, Skeleton, Goblin, Golem, Demon, Dragon, Titan).
  - Format implementasi: HTML5 Canvas 2D Engine yang ringan, lancar (60 FPS), dan responsif di mobile maupun desktop.

### 2.2 Audio & SFX Assets
- **Sumber Utama:** **[OpenGameArt.org](https://opengameart.org/)** & Zero-latency Web Audio API Chiptune Synthesizer.
- **Kategori Efek Suara (8-bit / Chiptune SFX):**
  - **Eksplorasi:** Langkah karakter (*footsteps*), buka peti (*chest open*), pintu terbuka (*gate unlock*), api unggun (*fire crackle*).
  - **Combat & Typing:** Ketikan huruf (*type blip*), mantra meluncur (*spell cast whoosh*), benturan monster (*impact hit*), raungan bos (*boss roar*), *Critical Strike chime*, peringatan waktu kritis (*alarm*).
  - **Status & UI:** Minum potion (*heal*), pembekuan waktu (*ice freeze*), kekalahan (*game over*), kemenangan lantai (*victory fanfare*).

---

## 3. Struktur Map 2D Lantai 0 (Lexicon Haven - Safe Haven Town)

Lantai 0 adalah **Kota Aman 2D RPG Penuh (*Full-Screen Safe Haven Map*)** tempat pemain mempersiapkan perbekalan, menempa senjata, melatih kata yang salah, dan melangkah ke gerbang ekspedisi menara.

```
┌─────────────────────────────────────────────────────────────────────────────┐
│ 🏰 LANTAI 0: LEXICON HAVEN (2D TOP-DOWN TOWN MAP)                           │
│                                                                             │
│                   [ 🚪 Gerbang Ekspedisi Menara ]                           │
│                                 🚪                                          │
│                                                                             │
│   [ 🧪 Alchemist Shop ]                     [ ⚒️ Blacksmith Forge ]          │
│            🧪                                         ⚒️                    │
│                                ⛲                                           │
│                       [ ⛲ Air Mancur Pusat ]                               │
│                                                                             │
│   [ 📚 LexiDex Sanctuary ]                     🧙 [ Hero Player ]           │
│            📚                                                               │
└─────────────────────────────────────────────────────────────────────────────┘
```

### Fasilitas Bangunan Interaktif di Kota Lantai 0:
Setiap bangunan memiliki titik pintu interaktif dengan **Overhead Title** yang jelas:
1. **`[ 🧪 Alchemist Shop ]` (Toko Ramuan):** Dekati pintu untuk membuka dialog belanja *consumables* (HP Potion, Time Freeze Scroll, Rune of Clue).
2. **`[ ⚒️ Blacksmith Forge ]` (Pandai Besi):** Dekati bengkel untuk menempa senjata (+ATK) atau zirah (+DEF).
3. **`[ 📚 LexiDex Sanctuary ]` (Kuil Meditasi):** Dekati kuil untuk meninjau kata-kata yang sempat salah pasca kekalahan dan mengaktifkan **Revenge Aura (+15% ATK)**.
4. **`[ 🚪 Gerbang Ekspedisi Menara ]` (Tower Gate):** Dekati gerbang utama untuk memilih checkpoint lantai (Lantai 1, 10, 20, dst.) dan memulai ekspedisi dungeon.
5. **`[ ⛲ Air Mancur Pusat ]`:** Landmark dekoratif dengan animasi air mengalir di tengah alun-alun kota.

---

## 4. Sistem Status Karakter & Inventory RPG

### 4.1 Atribut Status Karakter (Player Stats)
| Atribut | Kode | Fungsi Gameplay | Cara Peningkatan |
| :--- | :---: | :--- | :--- |
| **Max HP** | `HP` | Daya tahan nyawa pemain sebelum pingsan. | Level up & Upgrade Armor di Blacksmith |
| **Attack Power** | `ATK` | Menambah base damage setiap mantra kosakata yang dieja. | Level up, Senjata, & Word Mastery |
| **Defense** | `DEF` | Mengurangi damage flat dari serangan musuh / timeout. | Upgrade Armor / Shield di Blacksmith |
| **Critical Chance** | `CRIT` | Peluang melipatgandakan serangan ($2.0\times$) pada ketikan cepat ($< 3$ detik). | Kecepatan mengetik & Combo Streak |

### 4.2 Quick Inventory Bar (Slot Cepat Pertarungan)
- **Health Potion (❤️):** Memulihkan 50 HP secara instan (Shortcut: `Alt+1` / Klik).
- **Time Freeze Scroll (❄️):** Menghentikan meteran serangan musuh selama 5 detik (Shortcut: `Alt+2` / Klik).
- **Rune of Clue (🔎):** Membuka 2 huruf awal kata tanpa penalti damage (Shortcut: `Alt+3` / Klik).

---

## 5. Sistem Eksplorasi Map 2D Lantai 1–100 (Dungeon Exploration)

Setiap lantai dungeon 1–100 menggunakan **Engine Canvas 2D Top-Down Full-Screen** dengan elemen visual minimalis:

```
┌─────────────────────────────────────────────────────────────────────────────┐
│ 🌫️ [ FOG OF WAR & DYNAMIC TORCHLIGHT ]                                      │
│                                                                             │
│   [ 🏕️ Camp 1: Slime ]                   [ 🔥 Api Unggun ]                  │
│            🏕️                                     🔥                        │
│                                                                             │
│   🧙 [ Hero ]                             [ 📦 Peti Kata Rahasia ]          │
│                                                   📦                        │
│                                                                             │
│   [ 🏕️ Camp 2: Bat ]     [ 🏕️ Camp 3: Goblin ]     [ 🗝️ Gerbang Boss ]      │
│            🏕️                     🏕️                        🗝️              │
└─────────────────────────────────────────────────────────────────────────────┘
```

### 5.1 Standar Objek Interaktif di Dungeon:
1. **`[ 🏕️ Camp Minion (1 s/d 4+) ]`:** Pos monster yang harus dibersihkan. Memasuki camp memicu **Seamless In-Map Face-to-Face Combat**. Camp terakhir menjatuhkan **Boss Key**.
2. **`[ 🔥 Api Unggun (Campfire) ]`:**
   - **Rest:** Memulihkan 50% HP pemain secara gratis.
   - **Study (Meditasi Kosakata):** Latihan kilat 3 kata; jika sempurna, mendapatkan buff *+30% Attack Power* untuk pertarungan boss lantai tersebut.
3. **`[ 📦 Peti Kata Rahasia (Mystery Chest) ]`:** Teka-teki anagram kosakata acak untuk mendapatkan bonus Koin atau Ramuan.
4. **`[ 🗝️ Gerbang Boss (Boss Gate) ]`:** Pintu ruang Raid Boss. Terkunci (`🔒`) hingga pemain mengumpulkan Boss Key dari camp monster.

### 5.2 Skema Kontrol & Navigasi Pemain
- **Desktop / Keyboard:** Tombol `WASD` / `Tombol Panah` untuk bergerak; tombol `Spasi` / `E` / `Enter` untuk interaksi objek.
- **Mobile / Touchscreen:** *On-screen Retro D-Pad* di kiri bawah + *Tombol Aksi (Action Button)* di kanan bawah.
- **Fog of War & Torchlight:** Lingkungan dungeon diselimuti kabut gelap dengan pencahayaan obor melingkar dinamis di sekitar Hero.

---

## 6. Combat Engine: Seamless In-Map Face-to-Face Active Time Battle (ATB)

Pertarungan tidak memindahkan pemain ke halaman terpisah, melainkan **berlangsung langsung di atas map 2D** dengan transisi fokus kamera panggung pertarungan.

```
┌─────────────────────────────────────────────────────────────────────────────┐
│ 🏰 LANTAI 1: SLIME CAVERN (IN-MAP BATTLE ENCOUNTER)                         │
│                                                                             │
│                  ⚔️ [ PERTARUNGAN AKTIF: SLIME OUTPOST ]                    │
│                                                                             │
│        🧙 [ HERO ]              ⚡ ➔ ➔ ➔             👾 [ SLIME MONSTER ]   │
│       HP: 100/100                                    HP: [██████░░░░] 60%   │
│       [🛡️ Guard]                                     ATB: [████████░░] 80%  │
│                                                      (Siap serang dlm 1.2s!)│
│                                                                             │
│ ─────────────────────────────────────────────────────────────────────────── │
│ 🇮🇩 CLUE: "Menyerap atau menghisap cairan"                      [Badge: B2]  │
│ 🔤 SLOT:  [ A ] [ B ] [ _ ] [ O ] [ R ] [ B ]                               │
│ ⌨️ SPELL INPUT: [ ABSORB                                  ]  [❤️][❄️][🏃 Kabur]│
└─────────────────────────────────────────────────────────────────────────────┘
```

### 6.1 Koreografi & Animasi Pertarungan (Combat VFX di Canvas):
1. **Face-to-Face Positioning:** Karakter Hero (kiri) berhadapan langsung dengan Monster (kanan) di tengah canvas map dengan efek *idle bobbing* (naik-turun bernapas).
2. **Spell Projectile & Impact (Pemain Mengetik Benar):**
   - Hero melancarkan proyektil mantra sihir melesat ke arah Monster ($\rightarrow$).
   - Monster terkena benturan (*hit flash* putih/merah), canvas bergetar (*screen shake*), dan muncul angka damage melayang: `💥 -180 CRIT!`.
3. **Monster Attack Lunge (ATB Monster Penuh):**
   - Monster memiliki meteran ATB yang terus terisi (Camp: 8–10s, Boss: 4–6s).
   - Ketika ATB penuh, Monster menerjang maju ke arah Hero ($\leftarrow$) dengan efek tebasan cakaran.
   - Hero berkedip merah (*damage flash*), HP berkurang, dan muncul indikator damage merah: `🩸 -15 HP`.
4. **Defeat & Victory Transition:**
   - Ketika monster kalah, monster lenyap dengan animasi debu pixel (*defeat poof*), koin koin `🪙 +40` melayang masuk ke HUD.
   - Camp di map otomatis ditandai selesai (`✅ Cleared`), dan kontrol jalan (WASD) langsung aktif kembali **tanpa reload halaman**.

### 6.2 Mekanik Tindakan Bertahan & Buntu (Guard & Quick Items)
- **Tombol [🛡️ GUARD] (Shortcut: `Alt+G`):** Memotong 50% damage serangan musuh berikutnya dan mengganti kata aktif.
- **Tombol [🏃 RETREAT] (Mundur Taktis):** Mundur dari pertarungan kembali ke petak map lantai untuk menyusun strategi ulang.

---

## 7. Mekanik Mundur Taktis & Konsekuensi Kematian (Defeat Penalty)

### 7.1 Konsekuensi Kematian (Defeat Penalty)
Jika HP pemain mencapai 0 di tengah pertarungan:
- Karakter dievakuasi kembali ke **Lantai 0 (Kota Lexicon Haven)** dengan HP penuh.
- Seluruh XP, level, equipment senjata/armor, dan checkpoint lantai (tiap 10 lantai) **tetap aman**.
- Progres camp pada lantai berjalan di-reset.

### 7.2 Layar Evaluasi Pasca Kekalahan (Defeat Recap & Revenge Buff)
- Sistem memunculkan dialog **Defeat Recap** yang merangkum kata-kata yang sempat salah beserta arti bahasa Indonesia dan level CEFR.
- Pemain dapat mengunjungi **LexiDex Sanctuary** di Kota Lantai 0 untuk mengaktifkan **Revenge Aura (+15% ATK)** pada ekspedisi berikutnya.

---

## 8. Sistem Kalkulasi Damage & Formula RPG

### 8.1 Serangan Pemain
$$\text{Player Damage} = (\text{CEFR Base Damage} + \text{Player ATK}) \times \text{Length Multiplier} \times \text{Speed Bonus} \times \text{Combo Multiplier} \times \text{Crit Multiplier}$$

| Tingkat CEFR | Base Damage | Karakteristik Risiko & Ejaan |
| :---: | :---: | :--- |
| **A1** | 20 | Aman, kata pendek dan sangat umum |
| **A2** | 40 | Risiko rendah, kata dasar harian |
| **B1** | 80 | Risiko sedang, kosakata menengah |
| **B2** | 150 | Risiko tinggi, kosakata kompleks |
| **C1** | 280 | Ekstrem / Boss Spell, kata tingkat mahir |

- **Critical Hit (Speed Bonus):** Ejaan benar dalam waktu $< 3.0$ detik melipatgandakan serangan ($2.0\times$ Damage).

### 8.2 Serangan Diterima Pemain
$$\text{Damage Diterima} = \max(1, \text{Monster Base ATK} - \text{Player DEF})$$

---

## 9. Struktur Tingkat Kesulitan 100 Lantai (Tower Milestones)

| Rentang Lantai | Tingkat Kesulitan | Distribusi Kosakata | Camp / Lantai | Tipe Boss Encounter |
| :--- | :--- | :---: | :---: | :--- |
| **Floor 0** | **Safe Haven Town (2D Map)** | — | — | **Lexicon Haven (NPCs, Shop, Sanctuary)** |
| **Floor 1 – 20** | Tutorial & Beginner | A1 – A2 | **4 Camp** | Forest Guardian & Slime King |
| **Floor 21 – 50** | Intermediate | A2 – B1 | **4 – 5 Camp** | Goblin Chieftain & Living Tome |
| **Floor 51 – 75** | Advanced | B1 – B2 | **5 – 6 Camp** | Lexicon Golem & Sentence Drake |
| **Floor 76 – 99** | Master (C1 Spells) | B2 – C1 | **6 – 7 Camp** | Lexical Fiend & Void Stalker |
| **Floor 100** | Pinnacle Final Raid | B2 & C1 Heavy | **8 Elite Camps** | **THE LEXICON TITAN (Final Raid Boss)** |

---

## 10. Arsitektur Data & Skema Database

```
┌───────────────────────────────────────┐
│                 users                 │
├───────────────────────────────────────┤
│ id (PK), name, email, xp, level       │
│ coins (unsigned integer, default 0)   │
└───────────────────────────────────────┘
                    │
                    ▼
┌───────────────────────────────────────┐       ┌───────────────────────────────────────┐
│         user_tower_progress           │       │             tower_items               │
├───────────────────────────────────────┤       ├───────────────────────────────────────┤
│ id (PK), user_id (FK)                 │       │ id (PK)                               │
│ current_floor (default 0)             │       │ code ('potion_hp_small', 'wand_1')    │
│ max_unlocked_floor (default 0)        │       │ name ('Health Potion')                │
│ player_current_hp (default 100)       │       │ type ('consumable', 'equip', 'key')   │
│ base_max_hp (default 100)             │       │ effect_type ('heal', 'freeze', 'atk') │
│ stat_atk_bonus / stat_def_bonus       │       │ effect_value, price_coins             │
│ active_buffs (JSON)                   │       │ icon_asset                            │
│ failed_words_cache (JSON)             │       └───────────────────────────────────────┘
│ cleared_camps (JSON: ['camp_1'])      │                           ▲
│ has_boss_key (boolean)                │                           │
└───────────────────────────────────────┘                           │
                    │                                               │
                    ▼                                               │
┌───────────────────────────────────────┐       ┌───────────────────┴───────────────────┐
│            dungeon_floors             │       │         user_tower_inventory          │
├───────────────────────────────────────┤       ├───────────────────────────────────────┤
│ id (PK), floor_number (0..100)        │       │ id (PK), user_id (FK), item_id (FK)   │
│ recommended_cefr ('A1'..'C1')         │       │ quantity, is_equipped, quick_slot     │
│ total_camps (integer: 4..8)           │       └───────────────────────────────────────┘
│ camps_config (JSON)                   │
│ boss_name, boss_hp, boss_atk          │
│ boss_attack_interval_sec, reward_xp   │
└───────────────────────────────────────┘
```

---

## 11. Spesifikasi UI/UX (Seamless In-Map Battle Standard)

1. **Full-Screen Viewport:** Tampilan peta 2D dirender mengisi area layar dengan aspect ratio adaptif dan kamera yang selalu mengikuti pergerakan karakter Hero secara mulus.
2. **In-Map Combat State Transition:**
   - Mode Eksplorasi (`EXPLORING`): Hero bebas berjalan, membuka Fog of War.
   - Mode Pertarungan (`BATTLING`): Hero & Monster berhadapan *face-to-face* di canvas dengan proyektil mantra dan serangan animasi real-time.
3. **Floating Minimalist HUD:**
   - **Kiri Atas:** Bar HP Mini, Jumlah Koin (`🪙`), dan Status Buff (`⚡ Revenge`).
   - **Kanan Atas:** Indikator Lantai & Tombol Navigasi Keluar.
   - **Bawah:** Input mantra ketikan pixel-art dan tombol aksi / item cepat.
4. **Clean Overhead Titles:** Setiap objek penting di dalam peta memiliki tag teks ringkas melayang di atas ikonnya.
