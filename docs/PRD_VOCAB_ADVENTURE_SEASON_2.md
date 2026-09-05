# Product Requirements Document (PRD) - Expansion & DLC
## Vocab Adventure: Season 2 — "Echoes of the Abyss"

---

## 1. Executive Summary & Visi Season 2

Dokumen ini mendefinisikan fitur lanjutan, ekspansi konten (*DLC*), dan sistem *endgame* untuk mode **Vocab Adventure: Tower of Words**. 

Fokus Season 2 adalah memperdalam aspek **Rogue-lite**, **Grammar Synergies (Part of Speech)**, **Kustomisasi Karakter (Classes & Pets)**, serta **Interaksi Sosial Asinkron (World Raid)** setelah pemain menyelesaikan konten inti Lantai 0–100.

---

## 2. Fitur 1: Sistem Afinitas Elemen Kata (Elemental Word Affinity)

Mengintegrasikan jenis kata (*Part of Speech*) dari dataset Oxford 3000 ke dalam mekanik kelemahan elemen musuh:

```
                  [ SISTEM ELEMEN KOSAKATA ]
┌─────────────────────────┬──────────────┬────────────────────────────┐
│ Part of Speech (POS)    │ Elemen Sihir │ Efek Status Pertarungan    │
├─────────────────────────┼──────────────┼────────────────────────────┤
│ Verb (Kata Kerja)       │ 🔥 Fire      │ Efek Burn (Damage berkala) │
│ Adjective (Kata Sifat)  │ ❄️ Ice       │ Efek Slow (Delay bar ATB)  │
│ Noun (Kata Benda)       │ ⚡ Lightning │ Efek Chain (Damage area)   │
│ Mastered Words (★ 5)    │ ✨ Holy      │ Tembus 100% Armor Boss     │
└─────────────────────────┴──────────────┴────────────────────────────┘
```

### Mekanik Pertarungan:
- Monster memiliki kelemahan khusus (contoh: *Slime King* lemah terhadap Fire/Verb, *Lexicon Golem* lemah terhadap Lightning/Noun).
- Menyerang dengan jenis kata yang sesuai kelemahan monster menghasilkan **$+50\%$ Elemental Damage**.

---

## 3. Fitur 2: Rogue-lite Perk Drafting (Relik & Boons)

Setiap kali pemain membersihkan satu Camp di lantai dungeon, pemain diberikan pilihan **1 dari 3 Kartu Berkah (Boons)** yang bertahan hingga lantai tersebut selesai:

| Kartu Boon / Relik | Tipe | Efek Mekanik |
| :--- | :---: | :--- |
| **Vampiric Lexicon** | Survival | Setiap kata dengan huruf `E` atau `A` memulihkan 3 HP pemain. |
| **Heavy Vocabulary** | Offense | Kata dengan panjang $\ge 7$ huruf mendapatkan $+40\%$ Damage. |
| **Adrenaline Focus** | Utility | Saat HP pemain di bawah 30%, Focus Timer diperpanjang $+3$ detik. |
| **Coin Hoarder** | Economy | Menambah $+30\%$ perolehan Koin dari setiap monster yang dikalahkan. |

---

## 4. Fitur 3: Familiar & Pet Companion (Pendamping 8-Bit)

Pemain dapat memelihara dan membawa maskot peliharaan yang memberikan kemampuan pasif selama penjelajahan map dan pertempuran:

1. **🦉 Lexi-Owl (Burung Hantu Cendekia):**
   - *Pasif:* Otomatis membuka 1 huruf clue gratis saat waktu meteran bos mencapai sisa 1.5 detik.
2. **🐕 Vocab-Hound (Anjing Pemburu):**
   - *Pasif:* Mengendus dan menandai lokasi *Mystery Word Chest* di balik *Fog of War*.
3. **🐱 Mana-Cat (Kucing Alkimia):**
   - *Pasif:* Meningkatkan efektivitas Health Potion sebesar $+25\%$ dan menambah drop rate item.

---

## 5. Fitur 4: Sistem Class / Job Specialization

Di Lantai 0 (Adventurer's Guild), pemain dapat memilih salah satu dari 3 spesialisasi kelas karakter:

```
        ┌─────────────────────────────────────────────────────────┐
        │                 PILIHAN KELAS KARAKTER                  │
        ├────────────────────┬────────────────────┬───────────────┤
        │ ⚔️ SPELLBLADE       │ 🔮 ARCANE MAGE     │ 📚 SCHOLAR    │
        ├────────────────────┼────────────────────┼───────────────┤
        │ • Fokus: A1 & A2   │ • Fokus: B2 & C1   │ • Fokus: Loot │
        │ • Kecepatan tinggi │ • Damage masif     │ • XP +50%     │
        │ • DEF +20%         │ • Crit Rate +25%   │ • Potion +50% │
        └────────────────────┴────────────────────┴───────────────┘
```

---

## 6. Fitur 5: Interaksi Sosial Asinkron (World Raid & Ghost Scholars)

### 6.1 Fallen Scholar Gravestones (Nisan Pemain Lain)
- Di peta dungeon, pemain dapat menemukan nisan di lokasi pemain lain pernah mengalami kekalahan (*Defeat*).
- Berinteraksi dengan nisan memunculkan kata yang membuat pemain tersebut gagal.
- Jika pemain berhasil mengeja kata tersebut, kedua pemain mendapatkan **Friendship Token & Koin Bonus**.

### 6.2 Weekend World Raid Boss (Global Titan Assault)
- Setiap akhir pekan (Sabtu–Minggu), muncul Boss Global di Lantai 100 dengan total HP masif (contoh: 10.000.000 HP).
- Seluruh komunitas pemain di server berkontribusi menyumbang damage dari akumulasi sesi bermain harian.
- Jika Boss berhasil ditumbangkan sebelum waktu habis, seluruh server menerima reward kosmetik eksklusif dan koin berlimpah.

---

## 7. Fitur 6: The Abyss / Infinite Ascent (Mode Pasca Lantai 100)

Mode *Endgame* tanpa batas bagi pemain yang telah menamatkan Lantai 100:

- **Lantai 101 – Tak Terbatas (Procedural Abyss):**
  - Camp menghasilkan kata-kata tingkat mahir (B2, C1, dan Idiom lanjutan).
  - Modifier lingkungan acak (misal: *Darkness Floor*, *Double Speed Boss*, *No-Hint Challenge*).
- **Global Seasonal Leaderboard:**
  - Peringkat lantai tertinggi yang di-reset setiap musim (bulanan).
  - Top 100 pemain mendapatkan gelar dan bingkai avatar 8-bit eksklusif di profil mereka.

---

## 8. Persiapan Arsitektur & Skema Tambahan (Season 2 Future Schema)

```
┌───────────────────────────────────────┐       ┌───────────────────────────────────────┐
│            user_familiars             │       │           user_class_stats            │
├───────────────────────────────────────┤       ├───────────────────────────────────────┤
│ id (PK)                               │       │ id (PK)                               │
│ user_id (FK -> users)                 │       │ user_id (FK -> users)                 │
│ familiar_code ('owl', 'hound', 'cat') │       │ active_class ('spellblade', 'mage')   │
│ level (1..10)                         │       │ class_xp (integer)                    │
│ bond_points (integer)                 │       │ unlocked_perks (JSON)                 │
└───────────────────────────────────────┘       └───────────────────────────────────────┘
```
