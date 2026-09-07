# Brand & Visual Identity Guideline
## Platform: VOCAB (`vocab.my.id`)
**Tagline:** *Learn. Play. Master.*

---

## 1. Executive Summary & Brand Philosophy

**VOCAB** adalah ekosistem gamifikasi pembelajaran kosakata bahasa Inggris modern yang dirancang untuk pembelajar Indonesia. Platform ini memadukan kekuatan memori jangka panjang (*Spaced Repetition System*), kecepatan reaksi game arcade (*Spell Blaster*), audio pengucapan berstandar studio (*Microsoft Neural HD*), serta kepuasan koleksi progresif ala Pokédex (*LexiDex*).

### A. Visi & Posisi Brand
* **Nama Brand:** **VOCAB**
* **Domain Utama:** `vocab.my.id` (Simpel, langsung, mudah diingat, dan berorientasi lokal).
* **Tagline:** **"Learn. Play. Master."** (Mencakup siklus belajar penuh dari pemahaman hingga penguasaan mutlak).
* **Posisi Oxford (3000 & 5000):** Diposisikan sebagai **Dataset Engine / Sumber Referensi Kredibel**, bukan nama merek utama. Hal ini memberikan fleksibilitas ekspansi di masa depan (TOEFL, IELTS, Business English, dsb.).

---

## 2. Tiga Pilar Utama (*The Tri-Pillar Architecture*)

```
                        [ VOCAB ]
                    (vocab.my.id)
                          │
         ┌────────────────┼────────────────┐
         ▼                ▼                ▼
    [ LEARN ]         [ PLAY ]         [ MASTER ]
  Flashcards 3D      Spell Blaster      LexiDex Catalog
   SRS Leitner        Quick Arcade      Level 1-100 & XP
  Native Audio       Tower of Words     Daily Streaks 🔥
```

1. **LEARN (Pilar 1 — Pemahaman & Memori)**:
   - *Fungsi:* Flashcard interaktif 3D, Active Recall (susun huruf & arti), audio pelafalan US/UK, dan algoritma Leitner Box 1–5.
   - *Nilai Psikologis:* Fokus, ketenangan, kejelasan konsep, dan retensi ingatan.
2. **PLAY (Pilar 2 — Adrenalin & Praktik Cepat)**:
   - *Fungsi:* Mode permainan arcade berkecepatan tinggi (*Spell Blaster*, *Translate Blitz*), kombo multiplier, dan tantangan 60 detik.
   - *Nilai Psikologis:* Keseruan, keterlibatan aktif (*engagement*), dan penghilang rasa jenuh.
3. **MASTER (Pilar 3 — Pencapaian & Kepemilikan)**:
   - *Fungsi:* Katalog koleksi *LexiDex*, pelacakan CEFR Level (A1–C1), *Daily Streak System*, dan Roadmap Level 1–100.
   - *Nilai Psikologis:* Kepuasan menyelesaikan koleksi (*completionist drive*), prestise, dan kebiasaan harian yang konsisten.

---

## 3. Palet Warna Resmi: *"The Synergy Spectrum"*

Gradasi resmi logo dan hero brand **VOCAB** dinamakan **"The Synergy Spectrum"**. Gradasi ini mengalirkan perjalanan pengguna dari kiri atas ke kanan bawah secara harmonis:

$$\text{Learn (Cyan)} \longrightarrow \text{Play (Violet)} \longrightarrow \text{Master (Flame/Rose)}$$

```
+-------------------------------------------------------------------------+
|                        THE SYNERGY SPECTRUM                             |
|                                                                         |
|   #06B6D4                  #8B5CF6                     #F43F5E          |
| [ Electric Cyan ]  --->  [ Vivid Violet ]   --->   [ Neon Rose / Flame ]|
|     ( LEARN )               ( PLAY )                  ( MASTER )        |
+-------------------------------------------------------------------------+
```

### A. Spesifikasi Teknis Warna

| Elemen Pilar | Nama Warna | Nilai Hex | Nilai RGB | Makna & Peran Visual |
| :--- | :--- | :--- | :--- | :--- |
| **LEARN** | Electric Cyan | `#06B6D4` | `rgb(6, 182, 212)` | Kecerdasan, fokus belajar, ketenangan, dan rasa ingin tahu. |
| **PLAY** | Vivid Violet / Indigo | `#8B5CF6` | `rgb(139, 92, 246)` | Keseruan game arcade, kreativitas, energi, dan inovasi. |
| **MASTER** | Neon Rose / Flame Coral | `#F43F5E` | `rgb(244, 63, 94)` | Api streak 🔥, kemenangan, pencapaian level 100, dan prestise. |
| **SURFACE (Dark)** | Obsidian Slate | `#020617` | `rgb(2, 6, 23)` | Latar belakang *high-contrast* untuk estetika Dark Cyber. |
| **SURFACE (Card)** | Deep Navy Slate | `#0F172A` | `rgb(15, 23, 42)` | Kartu antarmuka dengan efek glassmorphism & border tipis. |

---

### B. Variabel CSS (Design Tokens)

```css
:root {
  /* Brand VOCAB Primary Color Stops */
  --vocab-color-learn:  #06b6d4; /* Electric Cyan */
  --vocab-color-play:   #8b5cf6; /* Vivid Violet */
  --vocab-color-master: #f43f5e; /* Neon Rose / Flame */

  /* The Synergy Spectrum - Linear Gradient (135deg) */
  --vocab-hero-gradient: linear-gradient(
    135deg,
    var(--vocab-color-learn)  0%,
    var(--vocab-color-play)  50%,
    var(--vocab-color-master) 100%
  );

  /* Horizontal Gradient for Text Titles */
  --vocab-text-gradient: linear-gradient(
    90deg,
    #38bdf8 0%,
    #a855f7 50%,
    #fb7185 100%
  );

  /* Brand Glow Shadows */
  --vocab-glow-cyan:   0 0 25px rgba(6, 182, 212, 0.4);
  --vocab-glow-violet: 0 0 30px rgba(139, 92, 246, 0.45);
  --vocab-glow-rose:   0 0 25px rgba(244, 63, 94, 0.4);
  --vocab-glow-brand:  0 10px 30px -10px rgba(139, 92, 246, 0.5);

  /* Dark Theme Surfaces */
  --vocab-bg-dark:     #020617; /* Slate 950 */
  --vocab-bg-card:     rgba(15, 23, 42, 0.85); /* Slate 900 Glass */
  --vocab-border-glow: rgba(99, 102, 241, 0.25);
}
```

---

## 4. Anatomi & Panduan Logo (*Monogram "V"*)

### A. Konsep Desain: *"The Dynamic Prism V"*
Logo **VOCAB** berpusat pada simbol monogram **"V"** yang memiliki 3 interpretasi geometris:
1. **Sayap Kiri (Cyan):** Menyerupai lembaran buku terbuka atau kartu flashcard (*Learn*).
2. **Sudut Bawah (Violet):** Membentuk sudut panah/arah energi arcade yang dinamis (*Play*).
3. **Sayap Kanan (Rose/Flame):** Menjulang lebih tinggi seperti sayap *level-up* atau mahkota piala (*Master*).

### B. Aturan Penggunaan Logo (Dos & Don'ts)

#### ✅ Yang Dianjurkan (Dos):
- Gunakan gradasi *The Synergy Spectrum* di atas latar belakang gelap (*Dark Mode: Slate 950 / Black*).
- Gunakan versi *Solid White* dengan aksen *Glow* halus jika ditempatkan pada background grafis yang kompleks.
- Pastikan rasio kontras teks pendamping (*Logotype VOCAB*) selalu terbaca tajam (*Minimum WCAG AA*).

#### ❌ Yang Dilarang (Don'ts):
- Jangan membalik arah warna gradasi (misal: Rose di awal dan Cyan di akhir).
- Jangan mengubah sudut gradasi di luar rentang `90° – 135°`.
- Jangan menggunakan efek drop shadow hitam pekat non-transparan yang mematikan pendaran neon (*neon glow*).
- Jangan mendistorsi aspek rasio (stretching) ikon logo.

---

## 5. Tipografi & Tipografi Pendukung

| Hierarki | Font Family | Bobot (*Weight*) | Penggunaan |
| :--- | :--- | :--- | :--- |
| **Logotype & Hero Headlines** | Plus Jakarta Sans / Inter | 800 (ExtraBold) / 900 (Black) | Logo wordmark, Headline Dashboard, Judul Game. |
| **UI Body & Description** | Inter / System Sans | 400 (Regular) / 500 (Medium) | Paragraf arti kata, definisi, kalimat contoh. |
| **Phonetics & IPA** | JetBrains Mono / Fira Code | 600 (SemiBold) | Format transkripsi IPA fonetik (`/əˈbændən/`). |

---

## 6. Contoh Implementasi Komponen UI

### A. Logo Monogram SVG (The Synergy Spectrum)
```html
<svg viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-10 h-10">
  <defs>
    <linearGradient id="vocabSynergyGrad" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#06B6D4" />
      <stop offset="50%" stop-color="#8B5CF6" />
      <stop offset="100%" stop-color="#F43F5E" />
    </linearGradient>
  </defs>
  <!-- Ikon V Monogram Geometris -->
  <path 
    d="M20 20 L42 80 C46 88, 54 88, 58 80 L88 20 C92 12, 82 8, 76 16 L50 68 L32 16 C26 8, 16 12, 20 20 Z" 
    fill="url(#vocabSynergyGrad)" 
  />
</svg>
```

### B. Header Wordmark
```html
<div class="flex items-center space-x-3">
  <!-- Monogram Logo -->
  <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-cyan-500 via-purple-600 to-rose-500 p-0.5 shadow-lg shadow-purple-600/30">
    <div class="w-full h-full bg-slate-950 rounded-[10px] flex items-center justify-center">
      <span class="text-transparent bg-clip-text bg-gradient-to-br from-cyan-400 via-purple-400 to-rose-400 font-black text-lg">V</span>
    </div>
  </div>
  <!-- Brand Text -->
  <div class="flex flex-col">
    <span class="text-lg font-black tracking-wider text-white">VOCAB</span>
    <span class="text-[10px] tracking-widest text-slate-400 uppercase font-semibold">Learn. Play. Master.</span>
  </div>
</div>
```

---

## 7. Kesimpulan & Manfaat Strategis

Dokumentasi ini memastikan konsistensi visual di seluruh aset:
1. **Identitas Unik**: Brand **VOCAB** memiliki ciri khas visual kuat yang membedakannya dari kamus biasa.
2. **Penceritaan Produk Terpadu**: Setiap kali pengguna melihat gradasi *Cyan ➔ Violet ➔ Rose*, mereka secara bawah sadar mengingat pilar **Learn ➔ Play ➔ Master**.
3. **Kesiapan Jangka Panjang**: Fleksibel untuk pengembangan fitur baru, materi promosi, ikon aplikasi mobile (*PWA / Native*), maupun *merchandise*.
