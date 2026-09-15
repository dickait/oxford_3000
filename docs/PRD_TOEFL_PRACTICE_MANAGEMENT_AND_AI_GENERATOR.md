# Product Requirement Document (PRD) & Architecture Design
# TOEFL Practice Management, Progress Analytics & AI Question Generator Engine

**Platform:** VOCAB (`vocab.my.id`) — **Pilar Master: TOEFL ITP Prep**  
**Module:** Section 2: Structure & Written Expression (Management, Dashboard & AI Drill)  
**Status:** Approved for Implementation  
**Version:** 1.0.0  

---

## 1. Executive Summary & Visi Produk

### 1.1 Latar Belakang
Modul TOEFL ITP pada platform **VOCAB** saat ini telah memiliki konten teori yang lengkap (*TOEFL Theory Codex*) dan paket soal latihan dasar. Namun, sistem latihan masih bersifat **statis (JSON file-based)** dan state sesi hanya tersimpan di memori browser pengguna tanpa persistensi database.

Untuk membantu pengguna mencapai target skor TOEFL $\ge 550$, platform memerlukan **Sistem Manajemen Latihan Terintegrasi** yang mencakup:
1. **Perekaman Progres Terpusat (*Persistent Learning Logs*)**: Menyimpan setiap sesi latihan, akurasi, waktu pengerjaan, dan analisis jawaban.
2. **Dashboard Analitik & Visualisasi Kemajuan**: Menghitung estimasi *scaled score* TOEFL (31–68), tren performa, dan radar penguasaan pada **12 Skill Kunci TOEFL Structure**.
3. **AI-Powered Infinite Drill Generator**: Generator paket soal otomatis berbasis AI LLM yang mendukung **Ollama Lokal (`localhost:11434`)** (gratis, tanpa batas kuota, offline) serta Cloud LLM (Gemini, OpenAI, Groq), memungkinkan latihan tanpa batas (*endless targeted drilling*) pada skill yang paling lemah.

---

## 2. User Personas & Core Workflows

### 2.1 Target Pengguna
- **Pencari Beasiswa / Pelamar Kerja**: Membutuhkan simulasi terukur dengan skor estimasi nyata untuk memantau kesiapan ujian resmi TOEFL ITP.
- **Learner dengan Kelemahan Spesifik**: Membutuhkan latihan intensif terfokus (*targeted drill*) pada skill tertentu (misal: *Noun Clause Connectors* atau *Inversion*).
- **Power User / Developer Workstation**: Memiliki GPU/komputer dengan Ollama lokal dan ingin melakukan generate ratusan soal tanpa biaya API.

### 2.2 Core User Journey
```
┌─────────────────────────────────────────────────────────────────────────────┐
│                          USER PRACTICE JOURNEY                              │
├─────────────────────────────────────────────────────────────────────────────┤
│                                                                             │
│ 1. DASHBOARD OVERVIEW                                                       │
│    User membuka `/toefl/practice/structure` -> Melihat skor estimasi,       │
│    grafik tren akurasi, dan radar skill paling lemah (Weak Skills).        │
│                                                                             │
│ 2. PILIH METODE LATIHAN                                                     │
│    ┌──────────────────────────────────┬──────────────────────────────────┐  │
│    │ Mode A: Standard Question Bank   │ Mode B: AI Dynamic Drill         │  │
│    │ - 15/40 Soal Terstandar          │ - Pilih Model AI (Ollama Local)  │  │
│    │ - Kurasi Kurikulum Resmi         │ - Pilih Skill Target / Acak      │  │
│    │                                  │ - Generate 5 / 10 / 15 Soal      │  │
│    └──────────────────────────────────┴──────────────────────────────────┘  │
│                                       │                                     │
│ 3. INTERACTIVE PRACTICE ENGINE        ▼                                     │
│    - Timer adaptif per soal & full session.                                 │
│    - Question palette navigator.                                            │
│    - Mode Structure Part A (1-15) & Written Expression Part B (16-40).      │
│                                       │                                     │
│ 4. SUBMISSION & RESULT BREAKDOWN      ▼                                     │
│    - Hasil tersimpan ke database (`toefl_practice_sessions`).                │
│    - Skor akurasi & konversi Scaled Score ETS (31-68).                      │
│    - Analisis detail per nomor + tombol "Lihat Teori Terkait".              │
│    - Update otomatis grafik progress di Dashboard.                          │
└─────────────────────────────────────────────────────────────────────────────┘
```

---

## 3. Arsitektur Data & Skema Database

```
┌─────────────────┐       1:N       ┌─────────────────────┐
│   users         ├─────────────────┤ toefl_practice_     │
│                 │                 │ sessions            │
└─────────────────┘                 └──────────┬──────────┘
                                               │ 1:N
┌─────────────────┐       1:N       ┌──────────┴──────────┐
│   toefl_skills  ├─────────────────┤ toefl_practice_     │
│                 │                 │ answers             │
└────────┬────────┘                 └──────────┬──────────┘
         │ 1:N                                 │
┌────────┴────────┐                 ┌──────────┘
│ toefl_questions ├─────────────────┘ (N:1)
│                 │
└─────────────────┘
```

### 3.1 Tabel `toefl_skills`
Menyimpan taksonomi 12 skill resmi Section 2 Structure & Written Expression.

| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED (PK)` | Auto increment |
| `section` | `VARCHAR(32)` | Default: `'structure'` (siap untuk `'listening'` & `'reading'`) |
| `skill_number` | `INT` | 1 s.d. 12 |
| `chapter_title` | `VARCHAR(255)` | Contoh: *Sentences with One Clause* |
| `title` | `VARCHAR(255)` | Contoh: *Skill 1: Be Sure the Sentence Has a Subject and a Verb* |
| `description` | `TEXT` | Ringkasan konsep |
| `created_at` / `updated_at` | `TIMESTAMP` | Timestamps |

### 3.2 Tabel `toefl_questions`
Menyimpan bank soal kurasi dan soal hasil generate AI.

| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED (PK)` | Auto increment |
| `skill_id` | `BIGINT UNSIGNED (FK)` | Relasi ke `toefl_skills.id` (nullable untuk general mix) |
| `type` | `ENUM` | `'structure'` (Part A) / `'written_expression'` (Part B) |
| `question_text` | `TEXT` | Teks soal (mendukung format underline untuk Part B) |
| `options` | `JSON` | Format: `{"A": "...", "B": "...", "C": "...", "D": "..."}` |
| `correct_answer` | `VARCHAR(4)` | `'A'`, `'B'`, `'C'`, atau `'D'` |
| `explanation` | `TEXT` | Pembahasan mengapa jawaban benar dan analisis jebakan |
| `is_ai_generated` | `BOOLEAN` | `true` jika digenerate oleh AI, `false` jika kurasi bawaan |
| `ai_provider` | `VARCHAR(50)` | Nullable (contoh: `'ollama'`, `'gemini'`, `'openai'`) |
| `ai_model` | `VARCHAR(100)` | Nullable (contoh: `'qwen2.5:7b'`, `'llama3.2:3b'`) |
| `created_by_user_id`| `BIGINT UNSIGNED (FK)` | Nullable (User pemilik jika private drill) |
| `created_at` / `updated_at` | `TIMESTAMP` | Timestamps |

### 3.3 Tabel `toefl_practice_sessions`
Merekam setiap kali pengguna menyelesaikan 1 sesi latihan atau drill.

| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED (PK)` | Auto increment |
| `user_id` | `BIGINT UNSIGNED (FK)` | Relasi ke `users.id` |
| `section` | `VARCHAR(32)` | `'structure'` |
| `session_type` | `ENUM` | `'standard'` (Bank Kurasi), `'ai_drill'` (AI Targeted), `'custom'` |
| `target_skill_id` | `BIGINT UNSIGNED (FK)` | Nullable (Jika drill fokus 1 skill spesifik) |
| `total_questions` | `INT` | Total soal pada sesi |
| `correct_count` | `INT` | Jumlah jawaban benar |
| `accuracy_percentage`| `DECIMAL(5,2)` | Persentase benar (0.00 - 100.00) |
| `toefl_scaled_score` | `INT` | Estimasi Scaled Score TOEFL ITP Section 2 (31 - 68) |
| `time_spent_seconds` | `INT` | Durasi pengerjaan total |
| `ai_model_used` | `VARCHAR(100)` | Model LLM yang digunakan saat generate (jika drill) |
| `completed_at` | `TIMESTAMP` | Waktu sesi selesai disubmit |
| `created_at` / `updated_at` | `TIMESTAMP` | Timestamps |

### 3.4 Tabel `toefl_practice_answers`
Merekam detail jawaban per soal pada tiap sesi latihan untuk analisis kesalahan.

| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED (PK)` | Auto increment |
| `session_id` | `BIGINT UNSIGNED (FK)` | Relasi ke `toefl_practice_sessions.id` (Cascade delete) |
| `question_id` | `BIGINT UNSIGNED (FK)` | Relasi ke `toefl_questions.id` |
| `user_answer` | `VARCHAR(4)` | Pilihan user (`'A'`, `'B'`, `'C'`, `'D'`, atau `null`) |
| `is_correct` | `BOOLEAN` | `true` jika benar, `false` jika salah |
| `time_taken_seconds` | `INT` | Waktu pengerjaan untuk butir soal tersebut |
| `created_at` | `TIMESTAMP` | Timestamp pengerjaan |

---

## 4. Konversi Skor Estimasi TOEFL ITP (Section 2)

Perhitungan *Scaled Score* Section 2 Structure & Written Expression didasarkan pada kurva standar konversi ETS TOEFL ITP:

$$\text{Scaled Score} = f(\text{Akurasi} \times 40)$$

| Raw Score (Skala 40) | Persentase Akurasi | Estimasi TOEFL Section 2 Scaled Score |
| :---: | :---: | :---: |
| 38 – 40 | 95% – 100% | **65 – 68** (Expert / Near Native) |
| 34 – 37 | 85% – 94% | **58 – 64** (Advanced Master) |
| 28 – 33 | 70% – 84% | **50 – 57** (Upper Intermediate) |
| 20 – 27 | 50% – 69% | **42 – 49** (Intermediate) |
| 12 – 19 | 30% – 49% | **35 – 41** (Elementary) |
| 0 – 11 | 0% – 29% | **31 – 34** (Novice) |

Formula Helper Laravel:
```php
public static function calculateScaledScore(int $correct, int $total): int
{
    if ($total <= 0) return 31;
    $scaledRaw = round(($correct / $total) * 40);
    
    return match (true) {
        $scaledRaw >= 39 => 68,
        $scaledRaw >= 37 => 65,
        $scaledRaw >= 34 => 60,
        $scaledRaw >= 30 => 55,
        $scaledRaw >= 25 => 50,
        $scaledRaw >= 20 => 45,
        $scaledRaw >= 15 => 40,
        $scaledRaw >= 10 => 35,
        default => 31,
    };
}
```

---

## 5. Spesifikasi AI LLM Drill Generator (Ollama & Cloud)

### 5.1 Arsitektur Generator
```
┌────────────────────────────────────────────────────────────────────────┐
│                        AI DRILL GENERATOR SERVICE                      │
├────────────────────────────────────────────────────────────────────────┤
│                                                                        │
│ 1. Auto-Discovery Provider                                             │
│    - Ping `http://localhost:11434/api/tags`                           │
│    - Jika Ollama aktif: Ambil list model lokal (qwen2.5:7b, dll.)      │
│    - Jika tidak: Berikan opsi manual host atau Cloud API               │
│                                                                        │
│ 2. Parameter Request                                                   │
│    - `skill_id`: ID spesifik (1-12) atau 0 (Campuran Semua Skill)      │
│    - `type`: 'structure' (Part A) / 'written_expression' (Part B) / 'mix'│
│    - `count`: 5, 10, atau 15 butir soal                                │
│    - `provider`: 'ollama' | 'gemini' | 'openai'                        │
│    - `model`: 'qwen2.5:7b' (default)                                   │
│    - `host`: 'http://localhost:11434' (konfigurasi per user/request)   │
│                                                                        │
│ 3. Structured Prompt Template (JSON Output Guarantee)                  │
│    - System Prompt menjamin soal berstandar otentik TOEFL ITP          │
│    - Menghasilkan opsi pengecoh (distractors) yang realistis           │
│    - Format output 100% JSON valid tanpa teks pengantar / markdown     │
│                                                                        │
│ 4. Validation & Ingestion                                              │
│    - Validasi struktur JSON (question, options A-D, answer, explain)  │
│    - Bulk insert ke tabel `toefl_questions` (`is_ai_generated = true`) │
│    - Inisialisasi sesi latihan baru dan return data ke frontend Vue    │
└────────────────────────────────────────────────────────────────────────┘
```

### 5.2 Structured Prompt Template
```text
You are an expert ETS TOEFL ITP question creator and English linguistics professor.
Your task is to generate {count} authentic, challenging TOEFL ITP Section 2: Structure & Written Expression questions focusing strictly on:
Target Skill: {skill_title}
Skill Concept: {skill_description}

FORMAT REQUIREMENTS:
Generate ONLY valid JSON matching this exact JSON schema. Do not include markdown codeblocks or commentary.

{
  "questions": [
    {
      "type": "structure" | "written_expression",
      "question_text": "Sentence with blank _____ (for structure) OR sentence with 4 underlined parts labeled [A], [B], [C], [D] (for written expression)",
      "options": {
        "A": "Option text A",
        "B": "Option text B",
        "C": "Option text C",
        "D": "Option text D"
      },
      "correct_answer": "A" | "B" | "C" | "D",
      "explanation": "Detailed explanation in Indonesian analyzing why the answer is correct and why other choices are typical TOEFL traps."
    }
  ]
}
```

### 5.3 Auto-Discovery API Endpoint
- **Endpoint**: `GET /toefl/api/llm/models`
- **Tujuan**: Memeriksa ketersediaan server Ollama di `http://localhost:11434` dan mengambil daftar model yang siap pakai.
- **Respon**:
```json
{
  "status": "connected",
  "provider": "ollama",
  "host": "http://localhost:11434",
  "models": [
    {"name": "qwen2.5:7b", "size": "4.7 GB", "modified_at": "2026-03-01"},
    {"name": "llama3.2:3b", "size": "2.0 GB", "modified_at": "2026-02-15"},
    {"name": "qwen3:8b", "size": "5.2 GB", "modified_at": "2026-03-10"}
  ],
  "default_model": "qwen2.5:7b"
}
```

---

## 6. Desain Dashboard & Visualisasi Frontend

### 6.1 Struktur Halaman `/toefl/practice/structure`
Halaman latihan dilengkapi tab bar atas:
1. **Tab 1: 📊 Dashboard & Statistik Progres**
   - **Kartu Ringkasan KPI**:
     - *Estimasi Skor TOEFL ITP*: Nilai Scaled (misal: 58 / 68) dengan badge level (Advanced Master).
     - *Akurasi Keseluruhan*: Persentase rata-rata dari seluruh sesi.
     - *Total Sesi & Soal*: Jumlah sesi selesai dan total soal terjawab.
     - *Total Jam Belajar*: Akumulasi waktu latihan.
   - **Radar / Bar Chart 12 Skill Mastery**:
     - Memetakan performa pengguna pada masing-masing 12 skill.
     - Penanda visual warna: Hijau ($\ge 80\%$), Kuning ($60-79\%$), Merah ($< 60\%$).
     - Tombol cepat: *"Latih Skill Ini Sekarang"* di samping skill berstatus merah/kuning.
   - **Grafik Tren Skor (Line Chart)**:
     - Riwayat skor 10 sesi terakhir untuk melihat laju peningkatan kemampuan.
   - **Tabel Riwayat Sesi (Recent History)**:
     - Tanggal, Tipe Sesi (Standard / AI Drill), Jumlah Soal, Skor, Durasi, dan Tombol **Review Jawaban**.

2. **Tab 2: 🎯 Mulai Latihan (Practice Hub)**
   - **Card Mode A: Standard Practice Pack (Bank Soal Kurasi)**:
     - Sesi Latihan Kurikulum 15 Soal / 40 Soal Penuh.
   - **Card Mode B: AI Infinite Drill Generator (Ollama Local)**:
     - Form ringkas: Pilih Skill Target, Jumlah Soal, Pilih Model AI Lokal, dan tombol aksi *"⚡ Generate & Start Drill"*.

3. **Tab 3: 📝 Sesi Aktif / Review Soal**
   - Tampilan interaktif pengerjaan soal dengan navigasi nomor, timer, opsi A-D, dan review pembahasan komprehensif setelah submit.

---

## 7. Rencana Tahapan Eksekusi (Roadmap Implementasi)

| Fase | Scope Kerja | Output Kunci |
| :--- | :--- | :--- |
| **Fase 1: Database & Seeding** | Buat migration `toefl_skills`, `toefl_questions`, `toefl_practice_sessions`, `toefl_practice_answers`. Seeder 12 skill & bank soal awal. | Schema DB lengkap & data siap pakai. |
| **Fase 2: Controller & Session Engine** | Endpoint start session, submit answers, perhitungan score ETS, dan penyimpanan ke database. | Pengerjaan latihan tersimpan secara persisten. |
| **Fase 3: Dashboard & Chart Visualizer** | Halaman analitik dengan KPI cards, Skill Mastery Radar / Bar Chart, tren skor, dan riwayat sesi. | Visualisasi kemajuan belajar interaktif. |
| **Fase 4: Ollama Local LLM Generator** | Service backend integrasi Ollama (`/api/tags` & `/api/generate`), modal konfigurasi drill, dan prompt validation. | Kemampuan generate soal tanpa batas secara lokal dan gratis. |

---

## 8. Persetujuan & Langkah Lanjutan

Dokumen PRD & Arsitektur ini menjadi landasan implementasi fitur **TOEFL Practice Management & AI Drill Generator**. Langkah berikutnya adalah memulai **Fase 1 (Database Migrations & Seeders)**.
