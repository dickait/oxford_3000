# TOEFL Structure & Written Expression System Document (ADD & PRD)
## Arsitektur Sistem, Desain Database & Spesifikasi Pedagogi Hard-Learning
### Platform: VOCAB (`vocab.my.id`) — Module: TOEFL Prep Engine

---

## 1. Executive Summary & Visi Sistem

Modul **TOEFL Prep Engine** adalah subsistem pembelajaran interaktif berorientasi hasil (*score-driven*) pada platform **VOCAB**. Fokus utama fase ini adalah **Section 2: Structure & Written Expression (Structure Part A & Error Recognition Part B)**, yang merupakan bagian dengan probabilitas peningkatan skor paling cepat dan paling deterministik.

Sistem ini menerapkan metodologi **Hard-Learning**:
1. **Bebas Tebakan Beruntung (*Anti-Lucky Guessing*)**: Menggantikan pilihan ganda pasif dengan **Sentence Dissection (Mode X-Ray)** dan **Spot & Fix**.
2. **Mastery Gating (Skill Tree Linier)**: Checkpoint berikutnya terkunci sampai pengguna membuktikan penguasaan $\ge 90\%$ pada checkpoint aktif.
3. **Integrasi Dua Arah dengan [docs/TOEFL_THEORY_CODEX.md](file:///d:/Coding/Project/oxford_3000/docs/TOEFL_THEORY_CODEX.md)**: Setiap soal salah langsung merujuk pada bab rumus spesifik di Codex.
4. **Zero AI Runtime Cost**: Seluruh data kalimat, penanda anatomi kata, opsi jawaban, dan penjelasan jebakan disimpan secara statis di database relasional PostgreSQL (performa sub-5ms di VPS 2 vCPU / 2GB RAM).

---

## 2. Pedagogi Hard-Learning: The 4-Step Micro-Cycle

Setiap checkpoint belajar granular (total 100 checkpoint) mengikuti siklus 4 langkah terstruktur:

```
┌────────────────────────────────────────────────────────────────────────┐
│                   THE 4-STEP ATOMIC LEARNING CYCLE                     │
├────────────────────────────────────────────────────────────────────────┤
│                                                                        │
│  STEP 1: THE FORMULA CARD (60-90 Detik)                                │
│  - Tampilan kartu ringkas dari TOEFL Theory Codex                      │
│  - Rumus visual: S + V, Connector + S + V                              │
│  - Trigger words & daftar jebakan utama                                │
│                                  │                                     │
│                                  ▼                                     │
│  STEP 2: SENTENCE DISSECTION (X-Ray Mode - 3 Soal Terbimbing)          │
│  - Layar menampilkan kalimat utuh                                      │
│  - User wajib menandai: [Subject], [Main Verb], [Connector]            │
│  - Membangun refleks membedah kerangka sintaksis kalimat               │
│                                  │                                     │
│                                  ▼                                     │
│  STEP 3: MASTERY DRILL GATE (10 Soal Ujian Checkpoint)                 │
│  - Timer ketat: 35 detik per soal                                      │
│  - Campuran Part A (Sentence Completion) & Part B (Written Expression) │
│  - Tanpa hint / bantuan                                                │
│                                  │                                     │
│               ┌──────────────────┴──────────────────┐                  │
│               ▼ (Akurasi ≥ 90%)                     ▼ (Akurasi < 90%)  │
│        [ GATE UNLOCKED 🏆 ]                  [ TRAP VAULT ⚠️ ]         │
│     Buka Checkpoint Berikutnya             Masuk Antrean Remedial      │
│     +50 XP Akun VOCAB                      Jadwal Ulang SRS H+1        │
└────────────────────────────────────────────────────────────────────────┘
```

---

## 3. Detail Mekanika Interaksi UI/UX

### A. Mekanika 1: Sentence Dissection (Mode X-Ray)
Digunakan pada tahap latihan terbimbing. User tidak memilih $A, B, C, D$, melainkan berinteraksi langsung dengan kata-kata dalam kalimat:

```
+-------------------------------------------------------------------------+
| [X-RAY DRILL] Topik: 2.2 Objects of Prepositions                        |
|                                                                         |
| Instruksi: Ketuk kata yang merupakan SUBJECT kalimat di bawah ini:      |
|                                                                         |
|  [With] [his] [colleagues] [in] [the] [laboratory] [Dr. Smith]          |
|  [conducted] [several] [groundbreaking] [experiments]                   |
|                                                                         |
| User mengetuk: [colleagues] ──► ❌ SALAH! "colleagues" adalah objek     |
|                                 dari preposisi "With", bukan Subject!   |
| User mengetuk: [Dr. Smith]   ──► ✔️ TEPAT! "Dr. Smith" adalah Subject   |
|                                 utama kalimat.                          |
+-------------------------------------------------------------------------+
```

### B. Mekanika 2: Spot & Fix (Written Expression Part B)
Menguji kemampuan mendeteksi kata yang salah dan memperbaiki bentuknya:

```
+-------------------------------------------------------------------------+
| [SPOT & FIX] Topik: 6.2 Word Form Traps                                 |
|                                                                         |
| The economic growth of the region developed rapid (A) during (B)       |
| the previous decade (C) despite the crisis (D).                         |
|                                                                         |
| 1. Pilih kata yang salah: [ rapid (A) ] ✔️                              |
| 2. Ketik bentuk kata yang benar: [ rapidly        ] [Submit Fix]        |
|                                                                         |
| Status: EXCELLENT! "rapid" (Adjective) harus diubah menjadi "rapidly"   |
|         (Adverb) karena menerangkan kata kerja "developed".             |
+-------------------------------------------------------------------------+
```

---

## 4. Struktur Database (Schema & ERD)

Skema database dirancang untuk melengkapi tabel utama VOCAB (`users`, `user_achievements`) di [docs/DATABASE_SCHEMA.md](file:///d:/Coding/Project/oxford_3000/docs/DATABASE_SCHEMA.md):

```mermaid
erDiagram
    toefl_tiers ||--o{ toefl_modules : contains
    toefl_modules ||--o{ toefl_checkpoints : contains
    toefl_checkpoints ||--o{ toefl_questions : tests
    toefl_questions ||--o{ toefl_question_dissections : has_tokens
    users ||--o{ user_toefl_progress : achieves
    toefl_checkpoints ||--o{ user_toefl_progress : tracked_in
    users ||--o{ user_toefl_trap_vault : logs_mistakes
    toefl_questions ||--o{ user_toefl_trap_vault : reviewed_in

    toefl_tiers {
        int id PK
        int tier_level
        string name
        string target_score_range
    }

    toefl_modules {
        int id PK
        int toefl_tier_id FK
        int module_number
        string title
        string codex_anchor
    }

    toefl_checkpoints {
        bigint id PK
        int toefl_module_id FK
        int sequence_order
        string code
        string title
        text formula_summary
        string codex_link
        int passing_accuracy_percentage
    }

    toefl_questions {
        bigint id PK
        bigint toefl_checkpoint_id FK
        string question_type
        text sentence_text
        jsonb options
        string correct_option
        string correct_fix_text
        text explanation
        string trap_type
    }

    toefl_question_dissections {
        bigint id PK
        bigint toefl_question_id FK
        int token_index
        string word_token
        string role_type
    }

    user_toefl_progress {
        bigint id PK
        bigint user_id FK
        bigint toefl_checkpoint_id FK
        string status
        int best_score
        int attempts_count
        timestamp passed_at
    }

    user_toefl_trap_vault {
        bigint id PK
        bigint user_id FK
        bigint toefl_question_id FK
        int mistake_count
        int srs_box_level
        timestamp next_review_at
        string status
    }
```

---

## 5. Kamus Data Rinci (Data Dictionary)

### A. Tabel `toefl_checkpoints`
Menyimpan 100 checkpoint atomik yang harus dilewati pengguna secara berurutan.
| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | BIGSERIAL PK | Primary key |
| `toefl_module_id` | INT FK | Foreign key ke `toefl_modules.id` |
| `sequence_order` | INT | Urutan linier belajar (1 hingga 100) |
| `code` | VARCHAR(20) | Kode unik, misal: `CHK-1.1`, `CHK-4.3` |
| `title` | VARCHAR(255) | Judul aturan, misal: *Objects of Prepositions Trap* |
| `formula_summary` | TEXT | Cuplikan rumus ringkas untuk kartu teori |
| `codex_link` | VARCHAR(255) | Anchor link ke `docs/TOEFL_THEORY_CODEX.md#anchor` |
| `passing_accuracy_percentage` | INT DEFAULT 90 | Ambang batas akurasi kelulusan (standar: 90%) |

---

### B. Tabel `toefl_questions`
Menyimpan bank soal latihan dan drill.
| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | BIGSERIAL PK | Primary key |
| `toefl_checkpoint_id` | BIGINT FK | Foreign key ke checkpoint |
| `question_type` | VARCHAR(30) | `completion` (Part A), `error_recognition` (Part B), `dissection` (X-Ray) |
| `sentence_text` | TEXT | Kalimat soal lengkap |
| `options` | JSONB | Pilihan ganda `[{"id":"A","text":"..."},{"id":"B","text":"..."}]` |
| `correct_option` | VARCHAR(5) | Opsi benar: `'A'`, `'B'`, `'C'`, atau `'D'` |
| `correct_fix_text` | VARCHAR(100) | Teks koreksi untuk Part B (misal: `"rapidly"`) |
| `explanation` | TEXT | Pembahasan terstruktur (Analisis 5 detik) |
| `trap_type` | VARCHAR(50) | `double_subject`, `word_form`, `wrong_tense`, `intransitive_passive` |

---

### C. Tabel `toefl_question_dissections`
Menyimpan tokenisasi kata untuk interaksi *Sentence Dissection*.
| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | BIGSERIAL PK | Primary key |
| `toefl_question_id` | BIGINT FK | Foreign key ke soal |
| `token_index` | INT | Urutan kata dalam kalimat (0, 1, 2...) |
| `word_token` | VARCHAR(50) | Kata individual, misal: `"Dr."`, `"Smith"`, `"in"` |
| `role_type` | VARCHAR(30) | `subject`, `verb`, `connector`, `preposition`, `object_prep`, `none` |

---

### D. Tabel `user_toefl_progress`
Mencatat status buka/kunci checkpoint pengguna.
| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | BIGSERIAL PK | Primary key |
| `user_id` | BIGINT FK | Relasi ke `users.id` |
| `toefl_checkpoint_id` | BIGINT FK | Relasi ke checkpoint |
| `status` | VARCHAR(20) | `'locked'`, `'unlocked'`, `'mastered'` |
| `best_score` | INT | Skor tertinggi yang pernah dicapai (0-100) |
| `attempts_count` | INT | Berapa kali user mengulang drill ini |
| `passed_at` | TIMESTAMP | Waktu user pertama kali berhasil lulus gate $\ge 90\%$ |

---

### E. Tabel `user_toefl_trap_vault`
Jurnal kesalahan grammar yang dikelola dengan algoritma Spaced Repetition (SRS Modified Leitner).
| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | BIGSERIAL PK | Primary key |
| `user_id` | BIGINT FK | Relasi ke user |
| `toefl_question_id` | BIGINT FK | Relasi ke soal yang pernah dijawab salah |
| `mistake_count` | INT | Berapa kali salah menjawab konsep serupa |
| `srs_box_level` | SMALLINT | Level kotak Leitner (Box 1: H+1, Box 2: H+3, Box 3: H+7) |
| `next_review_at` | TIMESTAMP | Tanggal soal ini wajib diujikan kembali |
| `status` | VARCHAR(20) | `'active'` (masih bermasalah), `'resolved'` (sudah dikuasai) |

---

## 6. Pemetaan 100 Granular Checkpoints (Syllabus Roadmap)

Kurikulum dipecah menjadi **3 Tier Linier**:

```
[ TIER 1: THE FOUNDATION (Checkpoint 1 - 30) ]
Target Skor: 400 - 480
├── Modul 1: Word Classes & Morfologi Dasar (CHK 1 - 5)
├── Modul 2: Pola Satu Klausa (Missing S/V, Preposition, Appositive) (CHK 6 - 15)
├── Modul 3: Kesesuaian Subjek & Kata Kerja (S-V Agreement) (CHK 16 - 22)
└── Modul 4: High-Yield Tenses & Basic Passive (CHK 23 - 30)

[ TIER 2: CLAUSES & WORD FORMS (Checkpoint 31 - 70) ]
Target Skor: 480 - 540
├── Modul 5: Articles, Quantifiers & Determiners (CHK 31 - 38)
├── Modul 6: Preposisi & Dependent Collocations (CHK 39 - 46)
├── Modul 7: Complex Clauses (Coordinate, Adverbial, Noun, Relative) (CHK 47 - 58)
└── Modul 8: Written Expression Word Form Traps & Parallelism (CHK 59 - 70)

[ TIER 3: ADVANCED STRUCTURE & INVERSIONS (Checkpoint 71 - 100) ]
Target Skor: 540 - 650+
├── Modul 9: Conditionals Lengkap & Inversi Tanpa "IF" (CHK 71 - 78)
├── Modul 10: Negative Inversion & Place Inversions (CHK 79 - 85)
├── Modul 11: Reduced Clauses & Dangling Modifier Traps (CHK 86 - 92)
└── Modul 12: Subjunctive, Causative & Advanced Comparisons (CHK 93 - 100)
```

---

## 7. Arsitektur Komponen Frontend & API Endpoints

### A. Rute Controller & Endpoints (Laravel + Inertia.js)

| Method | URI Endpoint | Controller Method | Fungsi |
| :--- | :--- | :--- | :--- |
| `GET` | `/toefl` | `ToeflDashboardController@index` | Dashboard progres skill tree, status 100 checkpoint, & widget Trap Vault |
| `GET` | `/toefl/checkpoint/{id}` | `ToeflDrillController@show` | Menampilkan kartu rumus & arena drill checkpoint |
| `POST` | `/toefl/checkpoint/{id}/dissect` | `ToeflDrillController@verifyDissection` | Validasi penandaan token Subject/Verb/Connector |
| `POST` | `/toefl/checkpoint/{id}/submit` | `ToeflDrillController@submitMasteryDrill` | Evaluasi 10 soal drill, kalkulasi akurasi gate, update progress & SRS |
| `GET` | `/toefl/trap-vault` | `ToeflTrapVaultController@index` | Sesi review khusus soal-soal yang pernah dijawab salah |
| `GET` | `/toefl/codex` | `ToeflCodexController@index` | Membaca basis teori utuh dengan fitur pencarian instan |

### B. Komponen Vue 3 yang Dibutuhkan
1. `ToeflSkillTree.vue`: Visualisasi grafik cabang 100 checkpoint (hijau = *mastered*, biru = *unlocked*, abu-abu = *locked*).
2. `XRayDissector.vue`: Komponen interaktif per kata dengan highlight warna token (Kuning = Subject, Hijau = Verb, Biru = Connector).
3. `SpotAndFixCard.vue`: Komponen soal Part B yang membuka field teks untuk mengetik perbaikan kata.
4. `ToeflTimerHUD.vue`: Countdown 35 detik per soal dengan animasi detak jantung saat waktu tersisa 10 detik.
5. `GateResultModal.vue`: Modal evaluasi kelulusan checkpoint (menampilkan persentase akurasi, perolehan XP, atau peringatan masuk Trap Vault).

---

## 8. Strategi Optimasi Resource Server (VPS 2C / 2GB)

Sesuai filosofi efisiensi arsitektur di [docs/ARCHITECTURE.md](file:///d:/Coding/Project/oxford_3000/docs/ARCHITECTURE.md):

1. **Lazy Progress Row Creation**: Baris `user_toefl_progress` dan `user_toefl_trap_vault` dibuat secara *on-demand* hanya ketika user membuka checkpoint tersebut untuk pertama kali.
2. **Pre-Seeded Question Bank**: 1.000+ soal TOEFL disimpan secara statis di PostgreSQL lengkap dengan koordinat token diseksi.
3. **Sub-Milidetik Query**: Query antrean soal menggunakan index komposit `(toefl_checkpoint_id, id)` dan `(user_id, next_review_at)` yang mengeksekusi dalam $< 3\text{ ms}$.

---

## 9. Indikator Keberhasilan (KPIs & Acceptance Criteria)

| Parameter | Target Pengujian | Metrik |
| :--- | :--- | :--- |
| **Pencegahan Lucky Guessing** | 100% soal Part B pada checkpoint wajib lolos verifikasi teks perbaikan kata | Bebas tebak kancing |
| **Kecepatan Respons Sistem** | Pemuatan soal dan evaluasi jawaban $< 50\text{ ms}$ di jaringan lokal | Bebas jeda latensi |
| **Kepatuhan Alur Gate** | Checkpoint ke-$N+1$ tidak dapat diakses sebelum checkpoint ke-$N$ mencapai status `passed_at` | Gating absolut |
| **Retensi Memori (SRS)** | Soal salah di Trap Vault berkurang $\ge 70\%$ setelah 3 siklus review | Konsep terserap permanen |
