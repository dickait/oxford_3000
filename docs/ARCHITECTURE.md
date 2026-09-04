# Architecture Design Document (ADD)
## Oxford 3000 Vocabulary App

---

## 1. Arsitektur Sistem Global

Aplikasi menggunakan pola **Modern Monolith** berbasis **Laravel + Inertia.js + Vue 3**. 
Arsitektur ini memberikan pengalaman pengguna seperti Single Page Application (SPA) yang interaktif, tanpa kerumitan memelihara dua repositori terpisah atau mengelola endpoint API REST/GraphQL yang redundan.

```text
┌────────────────────────────────────────────────────────┐
│                   BROWSER / CLIENT                     │
│  Vue 3 (Composition API) + Inertia Client + Tailwind  │
│  - State reaktif (Timer, Quiz Options, Animations)     │
│  - Instant page transitions via Inertia Router         │
└───────────────────────────┬────────────────────────────┘
                            │ HTTPS / Inertia Requests
                            ▼
┌────────────────────────────────────────────────────────┐
│                   NGINX WEB SERVER                     │
│  - Reverse proxy & SSL termination                     │
│  - Static asset caching (Vite build output: JS/CSS)    │
│  - Gzip / Brotli compression                           │
└───────────────────────────┬────────────────────────────┘
                            │ FastCGI
                            ▼
┌────────────────────────────────────────────────────────┐
│                   LARAVEL 11 BACKEND                   │
│  - Authentication & Authorization                      │
│  - Inertia Page Controller (SSR/Props Hydration)       │
│  - Spaced Repetition (SRS) Engine Service              │
│  - Game Scoring & Streak Calculation Service           │
│  - Artisan CLI Commands (Data Importer)                │
└───────────────────────────┬────────────────────────────┘
                            │ TCP / UNIX Socket
                            ▼
┌────────────────────────────────────────────────────────┐
│                 POSTGRESQL DATABASE                    │
│  - Static vocab repository (words, word_senses)        │
│  - User data & progress (users, user_word_progress)    │
│  - Game records (game_sessions)                        │
└────────────────────────────────────────────────────────┘
```

---

## 2. Tech Stack Detail

| Komponen | Pilihan Teknologi | Alasan Pemilihan |
| :--- | :--- | :--- |
| **Backend** | Laravel 11 (PHP 8.3 / 8.4) | Ekosistem matang, ORM Eloquent yang intuitif, migrasi bawaan, command scheduler, dan auth scaffolding handal. |
| **Frontend Integration** | Inertia.js v1/v2 | Menghubungkan Laravel & Vue secara native tanpa perlu membangun REST API terpisah; props di-pass langsung dari controller. |
| **Frontend Framework** | Vue 3 (Composition API, `<script setup>`) | Reaktivitas tinggi, ringan, ideal untuk game kuis interaktif, timer, dan animasi drag-and-drop. |
| **Styling** | Vanilla CSS / Modern Tailwind CSS | Desain modern, dark mode, animasi micro-interaction halus. |
| **Database** | PostgreSQL 16 (atau MySQL 8) | Dukungan JSON querying, indexing B-Tree & GIN cepat, integritas relasional kuat. |
| **Build Tool** | Vite | Kompilasi ultra-cepat dengan Hot Module Replacement (HMR) bawaan Laravel. |
| **Server Target** | VPS 2 vCPU / 2 GB RAM (Ubuntu) | Efisien, biaya terjangkau ($5–$10/bulan), mampu menangani ribuan user harian jika dituning dengan tepat. |

---

## 3. Strategi Efisiensi Resource (VPS 2 Core / 2 GB RAM)

Sesuai analisa di [brainstorming/convo2.txt](file:///c:/Users/dicka/Documents/Code/oxford_3000/brainstorming/convo2.txt), VPS 2 GB RAM membutuhkan disiplin arsitektur:

1. **Lazy Progress Row Creation (Sangat Krusial)**:
   - ❌ **DILARANG:** Saat user baru mendaftar, langsung men-generate 3.000 baris di tabel `user_word_progress`. (10.000 user $\times$ 3.000 = 30 juta baris seketika).
   - ✅ **DITERAPKAN:** Baris `user_word_progress` hanya dibuat saat user pertama kali mempelajari atau menjawab kata tersebut (*on-demand insert*).
2. **Pre-Generated Dataset (Zero AI Overhead at Runtime)**:
   - Server produksi tidak memanggil API AI eksternal atau menjalankan model LLM lokal. Seluruh data 3.000 kata sudah berupa static data di database PostgreSQL. Query membaca data ini berkecepatan sub-milidetik (<5ms).
3. **Optimasi PHP-FPM**:
   - Membatasi `pm.max_children = 10-15` agar konsumsi RAM PHP-FPM tidak melebihi 600 MB saat ada lonjakan traffic.
   - Mengaktifkan OPcache untuk performa eksekusi PHP maksimal.

---

## 4. Struktur Direktori Proyek

```text
app/
├── Console/Commands/
│   └── ImportVocabularyCommand.php   # Artisan: php artisan vocabulary:import
├── Http/Controllers/
│   ├── Auth/                         # Login, Register, Profile
│   ├── DashboardController.php       # Ringkasan streak, daily review count, XP
│   ├── LearnController.php           # Flashcard mode (kosakata baru)
│   ├── ReviewController.php          # Sesi Spaced Repetition harian
│   ├── GameController.php            # Translate Blitz & Game sessions
│   └── PokedexController.php         # Katalog koleksi 3.000 kata
├── Models/
│   ├── Word.php
│   ├── WordSense.php
│   ├── User.php
│   ├── UserWordProgress.php
│   └── GameSession.php
├── Services/
│   ├── SpacedRepetitionService.php   # Algoritma interval SRS Leitner/SM-2
│   ├── GamificationService.php       # Kalkulasi XP, Level, Streak & Badges
│   └── GameSessionService.php        # Validasi jawaban kuis & scoring
resources/
├── js/
│   ├── Components/                   # Reusable UI (Card, Timer, Badge, Modal)
│   ├── Layouts/                      # AppLayout.vue, GameLayout.vue
│   └── Pages/                        # Halaman Inertia (Dashboard, Learn, Blitz, Pokédex)
database/
├── migrations/                       # Skema database
└── seeders/                          # Seeder data
```
