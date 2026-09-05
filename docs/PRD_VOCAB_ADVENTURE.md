# Product Requirements Document (PRD)
## Vocab Adventure: Tower of Words (8-Bit Vocabulary RPG & Dungeon Crawler)

---

## 1. Executive Summary & Visi Produk

**Vocab Adventure: Tower of Words** adalah mode game petualangan *8-bit Top-down Dungeon Crawler / Vocabulary RPG* yang mentransformasi pembelajaran kosakata bahasa Inggris (Oxford 3000 & perluasan CEFR A1–C1) menjadi petualangan menaklukkan menara 100 lantai.

### Core Philosophy: *"Vocabulary as Your Weapon & Strategy"*
- **Bukan Sekadar Kuis:** Mengetik ejaan kata diintegrasikan sebagai aksi melancarkan mantra serangan (*Spell Casting*).
- **Active Time Combat:** Monster memiliki meteran serangan aktif (*Action Gauge/ATB*); pemain harus mengetik dengan cepat sebelum musuh melancarkan serangan.
- **Eksplorasi Aktif & Safe Hub:** Pemain memulai petualangan dari kota aman (Lantai 0), menjelajahi lantai 8-bit, membersihkan camp monster, mengumpulkan loot, dan menantang **Raid Boss**.
- **Strategi RPG & Anti-Frustrasi:** Pemain dapat mundur taktis (*Retreat*) jika terdesak, dan kekalahan (*Defeat*) memberikan sesi evaluasi kata (*Defeat Recap*) beserta buff balas dendam (*Revenge Aura*).

---

## 2. Aset & Desain Visual / Audio

### 2.1 Visual Assets (Bitmap & Spritesheet)
- **Sumber Utama:** **[Kenney.nl](https://kenney.nl/assets/series:Tiny)** (Tiny Dungeon & Micro Roguelike Pack) — Lisensi: **CC0 (Public Domain)**.
- **Spesifikasi:**
  - Tileset ukuran standar 16×16 piksel (Dinding, Lantai Batu, Pintu Gerbang, Obor, Peti Harta, Api Unggun, Bangunan Kota).
  - Karakter Hero (Kesatria, Penyihir, Pemanah) & NPC Kota (Alchemist, Blacksmith, Guild Master).
  - Monster & Boss Sprites (Slime, Bat, Skeleton, Goblin, Golem, Demon, Dragon, Titan).
  - Format implementasi: Single WebP/PNG Spritesheet untuk rendering HTML5 Canvas/Vue yang ringan dan responsif.

### 2.2 Audio & SFX Assets
- **Sumber Utama:** **[OpenGameArt.org](https://opengameart.org/)** — Lisensi: **CC0 / CC-BY / Open Audio**.
- **Kategori Efek Suara (8-bit / Chiptune SFX):**
  - **Eksplorasi:** Langkah karakter (*footsteps*), buka peti (*chest open*), pintu terbuka (*gate unlock*), api unggun (*fire crackle*).
  - **Combat & Typing:** Ketikan huruf (*type blip*), mantra meluncur (*spell cast/whoosh*), benturan monster (*impact hit*), raungan bos (*boss roar*), *Critical Strike chime*, peringatan waktu kritis (*heartbeat/alarm*).
  - **Status & UI:** Minum potion (*gulp/heal*), pembekuan waktu (*ice freeze*), mundur taktis (*flee whistle*), kekalahan (*game over*), kemenangan lantai (*victory fanfare*).
  - **BGM:** Musik kota yang damai (Town Theme), musik dungeon misterius (Dungeon Theme), dan musik boss agresif (Intense Boss Battle Theme).

---

## 3. Struktur Dunia & Lantai 0 (Lexicon Haven - Safe Hub)

Sebelum memasuki lantai dungeon, pemain berada di **Lantai 0 (Kota Aman / Safe Hub)** untuk persiapan, upgrade, dan transaksi.

```
                          [ LANTAI 0: LEXICON HAVEN ]
┌─────────────────────────────────────────────────────────────────────────────┐
│  [🛒 Alchemist Shop]       [⚒️ Blacksmith]        [📚 LexiDex Sanctuary]    │
│  (Beli Potion, Freeze)     (Upgrade ATK & DEF)    (Word Mastery & Synergies)│
│                                                                             │
│  [🍺 Adventurer's Guild]                           [🚪 TOWER GATE ENTRANCE] │
│  (Ambil Daily Quests)                              (Pilih Lantai 1..100)    │
└─────────────────────────────────────────────────────────────────────────────┘
```

### Fasilitas Kota Lantai 0:
1. **Alchemist Shop:** Membeli *consumables* (HP Potion, Time Freeze Scroll, Rune of Clue) menggunakan koin dungeon.
2. **Blacksmith / Runesmith:** Menempa dan meningkatkan atribut equipment (Weapon untuk +ATK, Armor/Cloak untuk +DEF & Max HP).
3. **Adventurer's Guild:** Mengambil misi harian (contoh: *"Kalahkan 5 Goblin"*, *"Selesaikan 1 lantai tanpa terkena hit"* $\rightarrow$ reward Koin & XP).
4. **LexiDex Sanctuary:** Tempat melatih kata-kata yang sempat salah pasca kekalahan untuk mengaktifkan **Revenge Buff (+15% ATK)**.
5. **Tower Gate Entrance:** Pintu gerbang utama dengan sistem **Checkpoint Tiap 10 Lantai** (contoh: Lantai 1, 10, 20, 30, dst. bisa langsung di-warp jika sudah dibuka).

---

## 4. Sistem Status Karakter & Inventory RPG

### 4.1 Atribut Status Karakter (Player Stats)
| Atribut | Kode | Fungsi Gameplay | Cara Peningkatan |
| :--- | :---: | :--- | :--- |
| **Max HP** | `HP` | Daya tahan nyawa pemain sebelum pingsan. | Level up & Upgrade Armor di Blacksmith |
| **Attack Power** | `ATK` | Menambah base damage setiap mantra kosakata yang dieja. | Level up, Senjata, & Word Mastery |
| **Defense** | `DEF` | Mengurangi damage flat dari serangan musuh / timeout. | Upgrade Armor / Shield di Blacksmith |
| **Critical Chance** | `CRIT` | Peluang melipatgandakan serangan ($2.0\times$) pada ketikan cepat. | Relik Amulet & Combo Streak |
| **Focus Gauge** | `TIME` | Menambah batas waktu pengisian meteran musuh ($+1$ s/d $+2$ detik). | Relik khusus / Potion Focus |

### 4.2 Sistem Inventory & Slot Pertarungan
1. **Equipments (Permanen):**
   - **Main Weapon:** Menambah stat ATK.
   - **Body Armor:** Menambah stat DEF dan Max HP.
   - **Accessory/Amulet:** Menambah stat CRIT / Gold Drop Bonus.
2. **Consumables (Quick Inventory Bar - Maksimal 3 Slot saat Battle):**
   - **Health Potion (❤️):** Memulihkan 50 HP secara instan.
   - **Time Freeze (❄️):** Menghentikan meteran serangan musuh selama 5 detik.
   - **Rune of Clue (🔎):** Membuka 2 huruf awal kata tanpa penalti damage.
   - **Power Surge Elixir (🔥):** Serangan mantra berikutnya menghasilkan $2\times$ Damage.
3. **Key Items:** *Boss Key*, *Floor Warp Stone*, *Quest Seals*.

---

## 5. Sistem Eksplorasi Map & Kontrol Karakter

```
               [ CONTOH TAMPILAN LANTAI 8-BIT ]
┌─────────────────────────────────────────────────────────────┐
│ 🌫️ [FOG OF WAR]                                             │
│   ┌────────┐          ┌──────────────┐         ┌──────────┐ │
│   │ 🏕️ C1  │──────────│ 🔥 Campfire  │─────────│ 📦 Chest │ │
│   │(Slime) │          │ (Rest/Study) │         │ (Puzzle) │ │
│   └───┬────┘          └──────┬───────┘         └────┬─────┘ │
│       │                      │                      │       │
│   ┌───┴────┐          ┌──────┴───────┐              │       │
│   │ 🧙 P   │──────────│ 🏕️ C2 (Bat)  │──────────────┘       │
│   │(Hero)  │          └──────┬───────┘                      │
│   └────────┘                 │                              │
│                       ┌──────┴───────┐                      │
│                       │ 🔒 BOSS GATE │                      │
│                       │ (Req: 2 Keys)│                      │
│                       └──────┬───────┘                      │
│                              │                              │
│                       ┌──────┴───────┐                      │
│                       │ 👹 RAID BOSS │                      │
│                       └──────────────┘                      │
└─────────────────────────────────────────────────────────────┘
```

### 5.1 Skema Kontrol Pemain
- **Desktop / Keyboard:** Tombol `WASD` / `Arrow Keys` untuk bergerak; tombol `Space` / `E` untuk interaksi objek & masuk camp.
- **Mobile / Touchscreen:** *Virtual Analog / D-Pad* mengambang di kiri bawah + *Tap-to-Move* otomatis.

### 5.2 Fitur Lingkungan Map
- **Fog of War:** Peta tertutup kabut dan hanya terbuka dalam radius 3–4 langkah karakter.
- **Camp Dungeon (Outposts):** Pos monster (minimal 4 camp per lantai, hingga 6–8 camp di lantai tinggi) yang harus dibersihkan untuk memperoleh loot dan **Boss Key**.
- **Boss Chamber Gate:** Pintu gerbang utama bos yang otomatis terbuka setelah seluruh camp di lantai tersebut bersih.
- **Campfire Site (Rest & Meditate):** Area istirahat sebelum pintu boss:
  - **Rest:** Memulihkan 50% HP pemain.
  - **Study (Meditasi Kata):** Latihan 3 kata yang sempat salah di camp; jika benar semua, mendapat buff *+30% Attack Power* melawan Raid Boss.
- **Mystery Word Chest:** Peti harta terkunci yang memberikan item langka melalui teka-teki anagram kilat.

---

## 6. Combat Engine: Active Time Battle (ATB) & Retro Typing UI

```
┌─────────────────────────────────────────────────────────────────────────────┐
│ 👹 LEXICON GOLEM (RAID BOSS)                         HP: [████████░░] 78%   │
│ ⚡ ATTACK CHARGE (ATB): [████████░░] 80% (Siap Serang dlm 1.2s!)            │
│                        [ 💥 -240 CRIT DMG! ]                                │
├─────────────────────────────────────────────────────────────────────────────┤
│ 🧙 HERO               HP: [██████████] 100/100      [🛡️ GUARD] [🏃 RETREAT]│
├─────────────────────────────────────────────────────────────────────────────┤
│ 🇮🇩 CLUE: "Menyerap / Menghisap cairan secara bertahap"       [Badge: B2]     │
│                                                                             │
│  SLOT HURUF:  [ A ] [ B ] [ _ ] [ O ] [ R ] [ B ]                           │
│                                                                             │
│  ⌨️ SPELL INPUT: [ ABSORB                                 ]  [ QUICK SLOTS] │
│                   └─► Auto-focus input dengan font pixel 8-bit  [❤️][❄️][🔥] │
└─────────────────────────────────────────────────────────────────────────────┘
```

### 6.1 Mekanik Serangan Musuh Berbasis Waktu (Active Attack Gauge)
1. **Meteran Serangan Musuh (ATB Bar):**
   - Monster memiliki *Attack Charge Bar* yang terus terisi secara real-time.
   - **Camp Minion:** Mengisi bar setiap **8 – 10 detik** (santai, memberi ruang belajar).
   - **Raid Boss:** Mengisi bar setiap **4 – 6 detik** (agresif dan menantang).
2. **Jika Pemain Berhasil Mengetik Sebelum Bar Penuh:**
   - Mantra pemain memukul monster $\rightarrow$ Bar serangan musuh **ter-reset / ter-delay**.
3. **Jika Bar Musuh Penuh Sebelum Pemain Selesai (Anti-Stalling):**
   - Monster melancarkan serangan (*Direct Hit*) $\rightarrow$ HP pemain berkurang.
   - Bar musuh mengulang pengisian dari 0, dan kata yang diabaikan di-skip otomatis.

### 6.2 Mekanik Tindakan Bertahan & Buntu (Guard & Quick Items)
- **Tombol [🛡️ GUARD]:** Jika pemain buntu tidak tahu ejaan kata, menekan `Guard` akan memotong 50% damage musuh, mereset kata saat ini, dan memberikan kata baru tanpa kehilangan banyak nyawa.
- **Tombol [🏃 RETREAT (KABUR)]:** Mundur taktis dari pertarungan (lihat Bagian 7).

---

## 7. Mekanik Mundur Taktis (Retreat) & Konsekuensi Kematian (Defeat Penalty)

### 7.1 Mundur Taktis (Tactical Retreat / Flee)
Pemain dapat menekan tombol **[🏃 RETREAT]** di tengah pertempuran alih-alih membiarkan karakter mati:
- **Dari Camp Monster:** Pemain kembali ke petak map lantai tersebut. Monster camp kembali ke 100% HP. HP pemain tetap pada kondisi terakhir.
- **Dari Raid Boss:** Pemain mundur ke luar gerbang boss. *Boss Key* tidak hilang, namun Boss HP kembali 100%.
- **Biaya Kabur:** Kehilangan 10% Gold yang dikumpulkan di lantai tersebut.

### 7.2 Konsekuensi Kematian (Player Defeat Penalty)
Jika HP pemain mencapai 0:

```
[ PEMAIN PINGSAN (HP = 0) ] ──► [ DIEVAKUASI KE KOTA LANTAI 0 DENGAN HP PENUH ]
                                       │
        ┌──────────────────────────────┴──────────────────────────────┐
        ▼                                                             ▼
   [ PENALTI KEKALAHAN ]                                     [ ASET TETAP AMAN ]
 • Reset progres di lantai berjalan.                       • Seluruh XP Karakter & Level.
 • Kehilangan 50% Gold lantai berjalan.                    • 100% Word Mastery di LexiDex.
 • Item consumable yang telah dipakai habis.               • Equipment Senjata & Armor.
                                                           • Checkpoint Lantai (Tiap 10 Lantai).
```

### 7.3 Layar Evaluasi Pasca Kekalahan (Defeat Recap & Revenge Buff)
Saat pingsan, sistem menampilkan **Defeat Recap**:
- Menampilkan daftar kata-kata yang salah/gagal dieja pemain beserta arti dan contoh kalimatnya.
- **Revenge Aura Buff:** Jika pemain melakukan latihan cepat atas kata-kata tersebut di *LexiDex Sanctuary*, pemain mendapatkan **Buff +15% ATK** saat memasuki lantai itu kembali.

---

## 8. Sistem Kalkulasi Damage & Mitigasi Armor

### 8.1 Serangan Pemain
$$\text{Player Damage} = (\text{CEFR Base Damage} + \text{Player ATK}) \times \text{Length Multiplier} \times \text{Speed Bonus} \times \text{Combo Multiplier} \times \text{Mastery Bonus} \times \text{Crit Multiplier}$$

| Tingkat CEFR | Base Damage | Karakteristik Risiko & Ejaan |
| :---: | :---: | :--- |
| **A1** | 20 | Aman, kata pendek dan sangat umum |
| **A2** | 40 | Risiko rendah, kata dasar harian |
| **B1** | 80 | Risiko sedang, kosakata menengah |
| **B2** | 150 | Risiko tinggi, kosakata kompleks |
| **C1** | 280 | Ekstrem / Boss Spell, kata tingkat mahir |

- **Critical Hit (Perfect Spell):** Ejaan benar tanpa hint dalam $< 3$ detik menghasilkan $2.0\times$ Damage.

### 8.2 Serangan Diterima Pemain
$$\text{Damage Diterima} = \max(1, \text{Monster Base ATK} - \text{Player DEF})$$

| Tipe Musuh | Base ATK Musuh | Interval Serangan | Karakteristik Bahaya |
| :--- | :---: | :---: | :--- |
| **Camp Minion** | 8 – 15 DMG | 8 – 10 detik | Chip damage ringan, cocok untuk latihan. |
| **Elite Monster** | 20 – 30 DMG | 6 – 8 detik | Damage sedang, mereset combo streak. |
| **Raid Boss** | 35 – 55 DMG | 4 – 6 detik | Damage besar; memicu *Boss Enrage Attack* jika salah 2x beruntun. |

---

## 9. Struktur Tingkat Kesulitan 100 Lantai (Tower Milestones)

| Rentang Lantai | Tingkat Kesulitan | Distribusi Kosakata | Camp / Lantai | Tipe Boss Encounter |
| :--- | :--- | :---: | :---: | :--- |
| **Floor 0** | **Safe Hub (City)** | — | — | **Lexicon Haven (NPCs & Shops)** |
| **Floor 1 – 20** | Tutorial & Beginner | A1 – A2 | **4 Camp** | Forest Guardian & Slime King |
| **Floor 21 – 50** | Intermediate | A2 – B1 | **4 – 5 Camp** | Goblin Chieftain & Living Tome |
| **Floor 51 – 75** | Advanced | B1 – B2 | **5 – 6 Camp** | Lexicon Golem & Sentence Drake |
| **Floor 76 – 99** | Master (C1 Spells) | B2 – C1 | **6 – 7 Camp** | Lexical Fiend & Void Stalker |
| **Floor 100** | Pinnacle Final Raid | B2 & C1 Heavy | **8 Elite Camps** | **THE LEXICON TITAN (Final Raid Boss)** |

> [!NOTE]
> **C1 Boss Stance (Lantai 50+):** Boss sesekali memasuki fase *Enrage Stance* dan memunculkan kata **C1**. Jika berhasil dieja, boss terkena *Stun* dan menerima damage $3\times$. Jika gagal, boss melepaskan serangan pamungkas (*Ultimate Attack*).

---

## 10. Arsitektur Data & Skema Database

```
┌───────────────────────────────────────┐
│                 users                 │
├───────────────────────────────────────┤
│ id (PK)                               │
│ name, email                           │
│ xp, level                             │
│ coins (unsigned integer, default 0)   │ ◄── [Mata uang transaksi di Kota]
└───────────────────────────────────────┘
                    │
                    ▼
┌───────────────────────────────────────┐       ┌───────────────────────────────────────┐
│         user_tower_progress           │       │             tower_items               │
├───────────────────────────────────────┤       ├───────────────────────────────────────┤
│ id (PK)                               │       │ id (PK)                               │
│ user_id (FK -> users)                 │       │ code (VARCHAR: 'potion_hp', 'wand_1') │
│ current_floor (default 0)             │       │ name (VARCHAR: 'Elixir of Life')      │
│ max_unlocked_floor (default 0)        │       │ type (ENUM: consumable, equip, key)   │
│ player_current_hp (default 100)       │       │ effect_type (heal, freeze, atk, def)  │
│ base_max_hp (default 100)             │       │ effect_value (integer)                │
│ stat_atk_bonus (default 0)            │       │ price_coins (integer)                 │
│ stat_def_bonus (default 0)            │       │ icon_asset (string)                   │
│ active_buffs (JSON: {atk_pct, def})   │       └───────────────────────────────────────┘
│ failed_words_cache (JSON: word IDs)   │                           ▲
│ cleared_camps (JSON: ['c1', 'c2'])    │                           │
│ has_boss_key (boolean, default false) │                           │
│ updated_at                            │                           │
└───────────────────────────────────────┘                           │
                                                                    │
┌───────────────────────────────────────┐       ┌───────────────────┴───────────────────┐
│            dungeon_floors             │       │         user_tower_inventory          │
├───────────────────────────────────────┤       ├───────────────────────────────────────┤
│ id (PK)                               │       │ id (PK)                               │
│ floor_number (0..100)                 │       │ user_id (FK -> users)                 │
│ recommended_cefr ('A1', 'B1', 'C1')   │       │ item_id (FK -> tower_items)           │
│ total_camps (integer: 4..8)           │       │ quantity (integer, default 1)         │
│ camps_config (JSON: monster, hp, drop)│       │ is_equipped (boolean, default false)  │
│ boss_name (string)                    │       │ quick_slot (TINYINT nullable: 1,2,3)  │
│ boss_hp / boss_atk                    │       └───────────────────────────────────────┘
│ boss_attack_interval_sec (4..6)       │
│ reward_xp / reward_coins              │
└───────────────────────────────────────┘
```

### 10.1 Detail Struktur Kolom Utama
1. **`dungeon_floors.camps_config` (JSON):**
   ```json
   [
     { "id": "c1", "name": "Slime Den", "hp": 120, "atk": 10, "drop": "potion_hp_1" },
     { "id": "c2", "name": "Goblin Outpost", "hp": 180, "atk": 14, "drop": "boss_key" }
   ]
   ```
2. **`user_tower_progress.active_buffs` (JSON):** Menyimpan status buff sementara (misal: `{"atk_multiplier": 1.3, "source": "campfire_study"}`).
3. **`user_tower_progress.failed_words_cache` (JSON):** Menyimpan array ID kata yang salah/gagal saat sesi lantai untuk keperluan *Defeat Recap* dan *Revenge Buff*.
4. **`user_tower_inventory.quick_slot` (TINYINT nullable):** Menyimpan posisi slot cepat (`1`, `2`, `3`) yang aktif dibawa ke pertarungan battle UI.

---

## 11. Key Success Metrics (KPI)

1. **Town to Tower Transition Rate:** $\ge 85\%$ pemain yang berada di Lantai 0 melanjutkan ekspedisi ke dungeon tower.
2. **Anti-Frustration Retention:** $\ge 70\%$ pemain yang mengalami kekalahan (*Defeat*) menggunakan fitur *Defeat Recap* dan mencoba kembali lantai tersebut dalam waktu 24 jam.
3. **Active Combat Engagement:** Rata-rata waktu reaksi ejaan pemain berada di bawah 4.5 detik per kata saat melawan Raid Boss.
4. **Vocabulary Mastery Retention:** Peningkatan retensi kata sebesar $\ge 35\%$ untuk kata-kata yang diujikan dalam skenario camp & boss fight.
