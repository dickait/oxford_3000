# Implementation Roadmap & Sprint Plan
## Oxford 3000 Vocabulary App

---

## 🗺️ Gambaran Fase Pengembangan

```mermaid
gantt
    title Roadmap Pengembangan Oxford 3000
    dateFormat  YYYY-MM-DD
    section Sprint 1
    Data Pipeline & PDF Extraction      :done, s1, 2026-09-01, 2d
    Engineering Docs & Specifications   :done, s2, 2026-09-03, 1d
    Setup Laravel + Inertia + Database  :active, s3, 2026-09-04, 2d
    Artisan Vocab Importer              :s4, 2026-09-05, 1d
    section Sprint 2
    User Auth & Profile                 :s5, 2026-09-06, 2d
    SRS Service & TDD Unit Tests        :s6, 2026-09-08, 2d
    Learn Mode (Flashcard UI)           :s7, 2026-09-10, 2d
    Daily Review Session (SRS UI)       :s8, 2026-09-12, 2d
    section Sprint 3
    Translate Blitz Game Engine         :s9, 2026-09-14, 3d
    Streak & XP Progression System      :s10, 2026-09-17, 2d
    Vocabulary Pokédex (Katalog 3.000)  :s11, 2026-09-19, 2d
    section Sprint 4
    Audio Pronunciation Integration     :s12, 2026-09-21, 2d
    Deployment ke VPS 2C/2GB            :s13, 2026-09-23, 2d
```

---

## 📋 Rincian Sprint & Task Checklist

### Sprint 1: Foundation & Data Layer (Status: IN PROGRESS)
- [x] Ekstraksi PDF `American_Oxford_3000.pdf` $\rightarrow$ JSON & CSV (3.000 kata, 3.806 senses).
- [x] Script Batch Enrichment LLM (Dukungan Ollama offline, Gemini, OpenAI, Groq).
- [x] Dokumen Engineering Lengkap (`PRD`, `ARCHITECTURE`, `DATABASE_SCHEMA`, `SRS_ALGORITHM`, `TESTING_STRATEGY`).
- [ ] Inisialisasi Proyek Laravel 11 + Inertia.js + Vue 3.
- [ ] Buat Migrasi Database (`words`, `word_senses`, `user_word_progress`, `game_sessions`).
- [ ] Buat Artisan Command `php artisan vocabulary:import` untuk mengimpor JSON ke PostgreSQL/MySQL.

---

### Sprint 2: Core Learning Engine & SRS
- [ ] Setup Laravel Breeze / Auth (Login, Register, Dashboard).
- [ ] TDD: Buat Unit Test untuk `SpacedRepetitionService`.
- [ ] Implementasi `SpacedRepetitionService` (Box 1–5 Leitner algorithm).
- [ ] Halaman **Learn Mode** (Vue 3 Flashcard):
  - Menampilkan kata baru berdasarkan CEFR.
  - Kartu bolak-balik: Kata, audio pelafalan, arti Indonesia, contoh kalimat.
  - Tombol "Paham" (*Mark as Learned*) yang membuat entri `user_word_progress`.
- [ ] Halaman **Daily Review** (Vue 3 SRS Session):
  - Mengambil daftar kata yang `next_review_at <= NOW()`.
  - Pilihan ganda atau ketik jawaban untuk menguji ingatan.
  - Update box level dan tanggal review berikutnya di backend.

---

### Sprint 3: Game Center & Gamifikasi
- [ ] TDD: Buat Unit Test untuk `GameScoringCalculator` & `GamificationService`.
- [ ] Halaman **Translate Blitz ⚡**:
  - Timer countdown 60 detik.
  - Soal pilihan ganda super cepat (EN $\rightarrow$ ID & ID $\rightarrow$ EN).
  - Tampilan visual Combo Streak (Combo x2, x5, x10) dan sound effect.
  - Tampilan Game Over / Summary Score modal.
- [ ] Integrasi Daily Streak & Streak Freeze:
  - Widget kalender streak di Dashboard.
- [ ] Integrasi XP, Level Progress Bar, dan Badge Achievement.

---

### Sprint 4: Pokédex & Refinement
- [ ] Halaman **Vocabulary Pokédex**:
  - Tampilan grid 3.000 kata Oxford dengan filter level CEFR (A1, A2, B1, B2).
  - Indikator warna status: 🟢 Mastered, 🔵 Learning, 🟡 Weak, ⚪ Unknown.
  - Fitur pencarian instan (*instant search*).
- [ ] Halaman **Weak Words Remedial**:
  - Latihan fokus untuk kata-kata dengan `mistake_count >= 3`.
- [ ] Audio Pronunciation (Web Speech Synthesis API bawaan browser untuk offline audio pelafalan kata).

---

### Sprint 5: Production Deployment (VPS 2C / 2GB RAM)
- [ ] Setup Ubuntu Server, Nginx, PHP 8.3-FPM, PostgreSQL, Redis.
- [ ] Konfigurasi `pm.max_children = 10` dan OPcache untuk efisiensi RAM 2 GB.
- [ ] Setup SSL gratis via Let's Encrypt (Certbot).
- [ ] Setup GitHub Actions CI/CD untuk auto-deploy saat git push ke branch `main`.
