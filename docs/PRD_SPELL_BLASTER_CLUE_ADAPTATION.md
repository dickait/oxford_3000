# Product Requirements Document (PRD)
## Spell Blaster: Dynamic Full-Width & Multi-Line Clue Adaptation
### Oxford 3000 Vocabulary App (Indonesian Learner Edition)

---

## 1. Executive Summary

Fitur game **Spell Blaster** (`/games/spell-blaster`) adalah salah satu mini-game utama berbasis kecepatan mengetik dan memecahkan bubble alfabet berdasarkan petunjuk kata (clue) bahasa Indonesia.

Dokumen PRD ini disusun untuk mendokumentasikan permasalahan, analisis teknis, spesifikasi solusi, dan panduan implementasi untuk penyesuaian tampilan clue agar **tampil utuh secara full-width dan membungkus ke baris berikutnya (*multi-line wrap*)**, menggantikan pemotongan 1 baris (`line-clamp-1`) yang saat ini memotong padanan kata kedua.

---

## 2. Latar Belakang & Masalah (Problem Statement)

### Gejala yang Ditemukan Pengguna:
- Saat bermain Spell Blaster, petunjuk arti bahasa Indonesia sering kali **hanya muncul 1 kata saja**.
- Namun saat permainan selesai (*Game Over / Victory Summary Modal*), pada daftar kata yang berhasil diselesaikan, kata yang sama menampilkan **2 kata / padanan arti lengkap**.

### Akar Masalah Teknis (Root Cause):
1. **CSS Truncation di Arena Permainan**:
   Pada `resources/js/Pages/Games/SpellBlaster.vue` (baris ~1779):
   ```html
   <h2 class="text-sm sm:text-lg font-black text-white tracking-tight leading-tight line-clamp-1">
       {{ activeConfig.clueType === 'definition' && currentWord.definition ? currentWord.definition : currentWord.meaning }}
   </h2>
   ```
   Terdapat class Tailwind **`line-clamp-1`** yang membatasi teks petunjuk hanya 1 baris. Di layar sempit (terutama smartphone), kata kedua setelah koma terdorong ke baris berikutnya dan otomatis dipotong/disembunyikan oleh browser dengan tanda elipsis (`...`).

2. **Inkonsistensi dengan Modal Summary**:
   Pada modal ringkasan akhir di file yang sama (baris ~1998):
   ```html
   <span class="text-[11px] text-slate-400">({{ w.meaning }})</span>
   ```
   Elemen ini tidak memiliki batasan `line-clamp-1` dan menggunakan font kecil yang fleksibel, sehingga kedua kata (contoh: `"meninggalkan, menelantarkan"`) tampil utuh.

3. **Struktur Data Kamus**:
   Pada dataset `oxford_3000_enriched.json` dan tabel `word_senses.meaning_id`, kata-kata Oxford memiliki padanan sinonim bahasa Indonesia yang dipisahkan koma. Ada kata dengan 1 arti (contoh: *ability* $\rightarrow$ `"kemampuan"`), dan ada kata dengan 2 arti (contoh: *abandon* $\rightarrow$ `"meninggalkan, menelantarkan"`).

---

## 3. Analisis Data & Kelayakan Teknis

Berdasarkan hasil audit data terhadap seluruh 3.000+ entri `meaning_id` pada `data/oxford_3000_enriched.json`:

| Panjang Karakter `meaning_id` | Jumlah Entri | Persentase | Kebutuhan Baris (Layar Mobile 360px+) |
|---|---|---|---|
| `< 20` karakter | 2.901 kata | ~76.2% | Cukup 1 baris |
| `20 - 40` karakter | 865 kata | ~22.7% | Maksimal 2 baris |
| `40 - 60` karakter | 36 kata | ~0.9% | Maksimal 2–3 baris |
| `> 60` karakter | 3 kata | ~0.1% | Ekstrem |

### Kesimpulan Data:
- **99% arti kosakata** memiliki panjang di bawah 40 karakter.
- Di layar smartphone berukuran kecil sekalipun, teks arti bahasa Indonesia **maksimal hanya membutuhkan 2 baris**.
- Pendekatan **multi-line wrap** sangat aman diterapkan dan tidak akan merusak proporsi vertikal arena.

---

## 4. Analisis Dampak Layout & Mitigasi Risiko

### A. Arsitektur Layout Arena Saat Ini
Layout arena Spell Blaster menggunakan Flexbox vertikal setinggi layar (*full dynamic viewport*, tanpa scrollbar):
```html
<div class="flex-1 flex flex-col min-h-0 gap-1.5 sm:gap-2.5 overflow-hidden">
    <!-- Top HUD: Timer, Score, Combo (shrink-0) -->
    <!-- Clue Header Card (shrink-0) -->
    <!-- Canvas Arena (flex-1 min-h-0) -->
</div>
```
- Elemen Canvas di bawah kartu clue sudah dipantau oleh **`ResizeObserver`**.
- Jika kartu clue bertambah tinggi (misal ~20px karena turun baris), canvas di bawahnya otomatis menyusut tanpa memicu scrollbar vertikal.

### B. Risiko Teknis & Mitigasinya

| Potensi Masalah | Dampak | Solusi / Mitigasi Desain |
|---|---|---|
| **Layout Shift / Jittering** | Kartu clue naik-turun saat berganti antara kata pendek (1 baris) dan kata panjang (2 baris). | Berikan `min-height` tetap yang menampung 2 baris ringkas (misal `min-h-[2.25rem] sm:min-h-[2.75rem]`) dengan flex centering vertikal. |
| **Mode Definisi Panjang** | Jika user memilih `clueType: 'definition'`, kalimat definisi bisa mencapai 100+ karakter (3–4 baris). | Gunakan batas maksimal **`line-clamp-2`** dipadu dengan `break-words`. 100% arti kata tetap tampil utuh, dan definisi panjang tidak memakan area canvas berlebihan. |
| **Ukuran Font di Mobile** | Font terlalu besar (`text-lg`) membuat teks cepat meluap di mobile. | Gunakan skala responsif bertingkat: `text-xs sm:text-base md:text-lg` dengan `leading-snug`. |

---

## 5. Spesifikasi Solusi UI/UX & Kode

### File Target:
[SpellBlaster.vue](file:///c:/Users/dicka/Documents/Code/oxford_3000/resources/js/Pages/Games/SpellBlaster.vue)

### Perubahan Template Clue Card (Baris ~1778–1782):

#### Kode Lama:
```html
<!-- Clue: Meaning / Definition based on config -->
<h2 class="text-sm sm:text-lg font-black text-white tracking-tight leading-tight line-clamp-1">
    {{ activeConfig.clueType === 'definition' && currentWord.definition ? currentWord.definition : currentWord.meaning }}
</h2>
```

#### Kode Baru yang Direkomendasikan:
```html
<!-- Clue: Meaning / Definition dengan Full Width & Multi-line yang Stabil -->
<div class="min-h-[2.25rem] sm:min-h-[2.75rem] flex items-center justify-center px-1 sm:px-2 w-full">
    <h2 class="text-xs sm:text-base md:text-lg font-black text-white tracking-tight leading-snug line-clamp-2 text-center break-words max-w-full">
        {{ activeConfig.clueType === 'definition' && currentWord.definition ? currentWord.definition : currentWord.meaning }}
    </h2>
</div>
```

---

## 6. Rencana Verifikasi & Testing (Acceptance Criteria)

Saat implementasi ini nanti dikerjakan, pastikan skenario berikut terpenuhi:

1. **Kata 2 Padanan Arti**:
   - Uji kata seperti *abandon* (`"meninggalkan, menelantarkan"`).
   - Pastikan kedua kata tampil lengkap tanpa ada bagian yang terpotong elipsis (`...`) di resolusi mobile viewport (360px – 390px).
2. **Kestabilan Arena (No Layout Shift / Anti-Jitter)**:
   - Pergantian dari kata 1 baris (contoh: *ability* $\rightarrow$ `"kemampuan"`) ke kata 2 baris tidak menyebabkan canvas arena bergetar atau melompat secara tiba-tiba.
3. **Penyelarasan dengan Modal Summary**:
   - Teks yang terbaca saat game bermain 100% identik dengan teks yang tercantum dalam modal akhir *Summary*.
4. **Mode Definisi**:
   - Jika konfigurasi custom `clueType: 'definition'` diaktifkan, definisi panjang maksimal memakan 2 baris dan tidak merusak batas area canvas game.

---

## 7. Status Dokumen
- **Status**: Draft / Ready for Future Sprint Backlog
- **Prioritas**: Normal (Quality of Life / UX Polish)
- **Komponen Terdampak**: `resources/js/Pages/Games/SpellBlaster.vue`
