# Product Requirements Document (PRD)
## English Foundations: Interactive Accordion Handbook (Pilar LEARN)
### Platform: VOCAB (`vocab.my.id`) — Module: Foundation Engine

---

## 1. Executive Summary & Visi Produk

Fitur **Fondasi Bahasa Inggris** adalah gerbang awal pada pilar **LEARN** di platform **VOCAB**. Fitur ini dirancang khusus untuk pembelajar pemula Indonesia (CEFR A1–B1) agar memahami **mental model dan cara kerja bahasa Inggris dari nol** sebelum menghafal kosakata atau memasuki persiapan ujian tingkat tinggi (TOEFL/IELTS).

Berbeda dengan fitur kosakata di `/learn` yang menggunakan kartu flashcard 3D, fitur ini mengusung format **Interactive Accordion Handbook (Buku Saku Akordeon Interaktif)** yang:
1. **Bebas Kelelahan Kartu (*Anti-Flashcard Fatigue*)**: Menyajikan 18 bab konsep dalam 1 halaman terpadu yang dapat di-expand/collapse secara instan.
2. **Audio Pengucapan On-Demand**: Dilengkapi tombol pelafalan suara penutur asli (*Text-to-Speech*) di setiap contoh kalimat menggunakan Web Speech API lokal (0ms latensi, 0 KB beban server VPS).
3. **Pola Pelajaran Atomik**: Mengurai kebingungan pemula melalui formula:
   $$\mathbf{😵 \text{ Problem}} \;\longrightarrow\; \mathbf{💡 \text{ Concept}} \;\longrightarrow\; \mathbf{🧩 \text{ Pattern}} \;\longrightarrow\; \mathbf{💬 \text{ Examples}} \;\longrightarrow\; \mathbf{🎯 \text{ Mini Practice}} \;\longrightarrow\; \mathbf{🔓 \text{ Unlock}}$$
4. **Pencarian Kilat (*Instant Live Filter*)**: Menemukan aturan dan bab dalam hitungan milidetik.
5. **Penempatan Prioritas Tinggi**: Diposisikan pada urutan **Nomor 1** di Pilar Learn pada navigasi sidebar.

---

## 2. Target Pengguna & Problem Statement

### A. User Persona
* **Primary Persona:** Pembelajar pemula Indonesia (A1–A2) yang ingin bisa merangkai kalimat bahasa Inggris sendiri, atau pembelajar tingkat menengah (B1) yang merasa fondasi tata bahasanya masih rapuh dan sering ragu dalam menggunakan *tenses, to be, do/does*, dan *preposisi*.

### B. Masalah Utama yang Dipecahkan (Pain Points)
1. **Kelelahan Belajar dengan Kartu (Flashcard Fatigue):** Pengguna jenuh jika materi konsep tata bahasa disajikan dalam format kartu geser satu per satu yang kaku dan lambat.
2. **Kebingungan Menerjemahkan Kata-per-Kata:** Kebiasaan buruk menerjemahkan bahasa Indonesia secara harfiah (*"Saya lapar" $\rightarrow$ "I hungry ❌"*).
3. **Ketakutan Salah Melafalkan (*Pronunciation Anxiety*):** Keraguan bagaimana cara mengucapkan kalimat contoh secara alami tanpa bantuan guru.
4. **Kebingungan Mesin Bantu (*Helping Verbs*):** Frustrasi membedakan kapan memakai *do, does, did* vs *am, is, are, was, were*.

---

## 3. Rincian Spesifikasi Fungsional

### A. Fitur 1: Interactive Accordion Handbook (18 Bab)
* Seluruh 18 bab dari silabus [docs/ENGLISH_FOUNDATION_CURRICULUM.md](file:///d:/Coding/Project/oxford_3000/docs/ENGLISH_FOUNDATION_CURRICULUM.md) dikelompokkan ke dalam **4 Tahap Pembelajaran**:
  * **Tahap 1:** Anatomi Kata & Kalimat Pertama (Bab 1 – 4).
  * **Tahap 2:** Mesin Waktu & Kata Kerja (Bab 5 – 8).
  * **Tahap 3:** Benda, Jumlah & Ruang (Bab 9 – 13).
  * **Tahap 4:** Merangkai Pikiran & Bahasa Alami (Bab 14 – 18).
* **Interaksi Klik (Toggle):**
  * Mengklik kartu bab akan membuka (*expand*) konten detail dengan animasi transisi yang mulus.
  * Mengklik kembali akan menutup (*collapse*) bab tersebut.
* **Kontrol Global (Header Action):**
  * Tombol **"Buka Semua" (Expand All)**: Membuka seluruh 18 bab sekaligus bagi pengguna yang ingin membaca secara terus-menerus seperti buku.
  * Tombol **"Tutup Semua" (Collapse All)**: Merapikan tampilan kembali ke daftar judul bab saja.

---

### B. Fitur 2: Anatomi Konten Atomik per Bab
Di dalam setiap bab yang terbuka (*expanded*), terdapat 6 blok informasi visual:

```
┌─────────────────────────────────────────────────────────────────────────────┐
│ 02 🏗️ Membangun Kalimat Pertama (S + V + O)             [✔️ Paham]   [ ▲ ]  │
├─────────────────────────────────────────────────────────────────────────────┤
│ 1. 😵 MASALAH NYATA (The Real Problem)                                      │
│    Kutipan kebingungan yang sering dialami orang Indonesia.                 │
│                                                                             │
│ 2. 💡 KONSEP KUNCI (The Core Intuition)                                     │
│    Penjelasan santai 2-3 kalimat tanpa istilah teknis yang rumit.           │
│                                                                             │
│ 3. 🧩 POLA RUMUS SINTAKSIS (Visual Syntax Box)                              │
│    Formula blok warna: [Subject: Kuning] + [Verb: Hijau] + [Object: Ungu].  │
│                                                                             │
│ 4. 💬 CONTOH KOMPARASI & AUDIO (Comparison Table)                           │
│    Tabel kalimat Salah ❌ vs kalimat Benar ✔️ + Terjemahan Indonesia.      │
│    Setiap kalimat benar dilengkapi tombol speaker TTS mini [🔊].             │
│                                                                             │
│ 5. 🎯 TES REFLEKS (1 Soal Cepat / Mini Practice)                            │
│    Satu pertanyaan interaktif 2 pilihan jawaban. Klik langsung memunculkan  │
│    warna hijau/merah dan penjelasan ringkas instan (tanpa modal terpisah).  │
│                                                                             │
│ 6. 🔘 STATUS KELULUSAN (Mark as Understood)                                 │
│    Tombol toggle centang "Tandai Paham" untuk memperbarui progres akun.     │
└─────────────────────────────────────────────────────────────────────────────┘
```

---

### C. Fitur 3: On-Demand Text-to-Speech (TTS)
* Memanfaatkan komponen yang sudah ada: [AudioButton.vue](file:///d:/Coding/Project/oxford_3000/resources/js/Components/AudioButton.vue) dan composable [useSpeechVoice.js](file:///d:/Coding/Project/oxford_3000/resources/js/composables/useSpeechVoice.js).
* **Aturan Suara:**
  * **Tidak ada autoplay:** Suara tidak berbunyi otomatis saat bab dibuka.
  * **Ukuran Ringkas (`size="sm"` / `size="xs"`):** Ikon speaker mini diletakkan di samping kalimat bahasa Inggris yang benar.
  * **Aksen Fleksibel:** Mengikuti preferensi aksen pengguna di VOCAB (American [US] atau British [UK]).
  * **Beban Server 0 KB:** 100% diproses melalui Web Speech API lokal di browser client.

---

### D. Fitur 4: Instant Live Search & Filter
* Terdapat input pencarian sticky di bagian atas halaman:
  * Placeholder: *"Cari topik fondasi: misal To Be, Pronoun, Word Order, In On At..."*
* **Perilaku Pencarian:**
  * Mengetik kata kunci akan menyaring daftar bab secara instan.
  * Bab yang cocok dengan kata kunci otomatis terbuka (*expanded*) dan kata kuncinya ter-highlight.
  * Jika kolom pencarian dikosongkan, tampilan kembali ke kondisi semula.

---

### E. Fitur 5: Progress Tracker (Pelacak Kemajuan Belajar)
* Di bagian atas halaman (*Hero/Header Card*):
  * Menampilkan bar progres visual dan teks: *"X dari 18 Bab Dikuasai (Y%)"*.
* **Penyimpanan Status:**
  * Disimpan secara persisten di `localStorage('vocab_foundation_completed')` dalam bentuk array ID bab yang sudah dipahami (`[1, 2, 4, 7]`).
  * Bab yang sudah ditandai paham menampilkan badge hijau `✔️ Paham` di header akordeonnya.

---

## 4. Arsitektur Teknis & Penyimpanan Data

Sesuai filosofi efisiensi tinggi pada VPS 2 vCPU / 2GB RAM di [docs/ARCHITECTURE.md](file:///d:/Coding/Project/oxford_3000/docs/ARCHITECTURE.md):

```
┌────────────────────────────────────────────────────────────────────────┐
│                   ARSITEKTUR DATA ZERO DATABASE OVERHEAD               │
├────────────────────────────────────────────────────────────────────────┤
│ 1. DATA SOURCE: data/english_foundations.json                          │
│    - Berkas JSON statis terstruktur memuat 18 bab lengkap.             │
│    - Tidak memerlukan migrasi tabel baru atau query berat ke database. │
│                                                                        │
│ 2. CONTROLLER: app/Http/Controllers/FoundationController.php           │
│    - Membaca data JSON statis (sekali baca / cached).                  │
│    - Mengirimkan props ke Inertia Page: `Foundation/Index.vue`.        │
│                                                                        │
│ 3. FRONTEND: resources/js/Pages/Foundation/Index.vue                   │
│    - Rendering Accordion reaktif menggunakan Vue 3 Composition API.    │
│    - Pelacakan progres instan via localStorage browser.                │
└────────────────────────────────────────────────────────────────────────┘
```

---

## 5. Spesifikasi Rute & Posisi Navigasi

### A. Rute Aplikasi (`routes/web.php`)
```php
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/foundations', [FoundationController::class, 'index'])->name('foundations.index');
});
```

### B. Urutan Sidebar [AuthenticatedLayout.vue](file:///d:/Coding/Project/oxford_3000/resources/js/Layouts/AuthenticatedLayout.vue)
Menu **🌱 Fondasi Bahasa Inggris** diletakkan pada **Urutan #1 di Pilar Learn**:
1. 🌱 **Fondasi Bahasa Inggris** (`/foundations`) $\leftarrow$ *Paling Atas*
2. 📖 **Belajar Kosakata** (`/learn`)
3. 📚 **Pokédex** (`/pokedex`)
4. 📝 **Jurnal Praktik** (`/journals`)

---

## 6. Desain UI & Token Warna Brand

* **Tema Visual:** High-Contrast Dark Cyber (#020617 Slate 950) sesuai [docs/BRAND_GUIDELINE.md](file:///d:/Coding/Project/oxford_3000/docs/BRAND_GUIDELINE.md).
* **Warna Aksen Blok Rumus:**
  * **Subject (Pelaku):** Amber / Emas (`text-amber-400 bg-amber-500/10 border-amber-500/30`).
  * **Verb (Aksi/Mesin Bantu):** Emerald / Hijau Neon (`text-emerald-400 bg-emerald-500/10 border-emerald-500/30`).
  * **Object / Complement:** Cyan / Biru Langit (`text-cyan-400 bg-cyan-500/10 border-cyan-500/30`).
  * **Adverb / Preposisi:** Violet / Ungu (`text-purple-400 bg-purple-500/10 border-purple-500/30`).

---

## 7. Kriteria Penerimaan (*Acceptance Criteria*)

| ID | Skenario Pengujian | Hasil yang Diharapkan |
| :--- | :--- | :--- |
| **AC-01** | Klik pada judul Bab Akordeon | Konten bab terbuka (*expanded*) dengan transisi halus; klik lagi menutupnya. |
| **AC-02** | Klik tombol "Buka Semua" | Ke-18 bab terbuka serentak tanpa lag atau freeze. |
| **AC-03** | Klik tombol "Tutup Semua" | Seluruh bab kembali menutup ke kondisi daftar judul. |
| **AC-04** | Pencarian kata kunci *"To Be"* | Hanya bab yang memuat kata kunci yang tampil dan otomatis terbuka. |
| **AC-05** | Klik ikon speaker [🔊] pada contoh | Suara Text-to-Speech membacakan kalimat bahasa Inggris dengan jelas tanpa error CORS. |
| **AC-06** | Klik opsi jawaban pada Tes Refleks | Tombol langsung berubah hijau (jika benar) atau merah (jika salah) beserta ulasan 1 kalimat. |
| **AC-07** | Klik tombol "Tandai Paham" | Status bab berubah menjadi `✔️ Paham`, persentase progres di header bertambah, dan tersimpan setelah refresh browser. |
| **AC-08** | Responsivitas Mobile (< 768px) | Seluruh teks, tabel perbandingan, dan tombol tes refleks pas di layar smartphone 360px tanpa horizontal scroll. |
