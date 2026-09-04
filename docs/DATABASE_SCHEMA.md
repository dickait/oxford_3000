# Database Schema & Data Dictionary
## Oxford 3000 Vocabulary App

---

## 1. Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    users ||--o{ user_word_progress : tracks
    users ||--o{ game_sessions : plays
    users ||--o{ user_achievements : unlocks
    words ||--|{ word_senses : has
    word_senses ||--o{ user_word_progress : monitored_in
    achievements ||--o{ user_achievements : awarded_to

    users {
        bigint id PK
        string name
        string email UK
        string password
        int xp
        int level
        int streak_count
        int best_streak
        date last_study_date
        int streak_freeze_count
        timestamp created_at
        timestamp updated_at
    }

    words {
        bigint id PK
        string headword
        string clean_word
        string clarification
        string raw_text
        timestamp created_at
        timestamp updated_at
    }

    word_senses {
        bigint id PK
        bigint word_id FK
        string pos
        string cefr
        string meaning_id
        text definition_id
        text example_en
        text example_id
        timestamp created_at
        timestamp updated_at
    }

    user_word_progress {
        bigint id PK
        bigint user_id FK
        bigint word_sense_id FK
        int box_level
        int interval_days
        timestamp next_review_at
        timestamp last_reviewed_at
        int review_count
        int mistake_count
        int correct_streak
        string status
        timestamp created_at
        timestamp updated_at
    }

    game_sessions {
        bigint id PK
        bigint user_id FK
        string game_type
        int score
        int correct_count
        int total_questions
        decimal accuracy
        int max_combo
        int duration_seconds
        int xp_earned
        timestamp created_at
    }

    achievements {
        bigint id PK
        string slug UK
        string name
        text description
        string icon
        int xp_reward
    }

    user_achievements {
        bigint id PK
        bigint user_id FK
        bigint achievement_id FK
        timestamp unlocked_at
    }
```

---

## 2. Rincian Kamus Data (Data Dictionary)

### A. Tabel `words` (Data Kosakata Induk)
Menyimpan 3.000 kata dasar dari Oxford 3000.
| Kolom | Tipe | Nullable | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | BIGSERIAL | NO | Primary Key |
| `headword` | VARCHAR(100) | NO | Kata asli termasuk anotasi (misal: `bank (money)`) |
| `clean_word` | VARCHAR(100) | NO | Kata bersih untuk pencarian / kuis (misal: `bank`) |
| `clarification` | VARCHAR(100) | YES | Pembeda homonim (misal: `money`, `river`, `animal`) |
| `raw_text` | VARCHAR(255) | YES | Teks mentah asli dari dokumen Oxford |

*Index:*
- `clean_word` (B-Tree): untuk pencarian cepat kata di kamus/pokedex.

---

### B. Tabel `word_senses` (Data Makna & Contoh)
Menyimpan makna detail, kelas kata (*Part of Speech*), level CEFR, dan contoh kalimat. Satu kata bisa memiliki 1–4 senses.
| Kolom | Tipe | Nullable | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | BIGSERIAL | NO | Primary Key |
| `word_id` | BIGINT | NO | Foreign Key ke `words.id` (ON DELETE CASCADE) |
| `pos` | VARCHAR(50) | NO | Kelas kata: `noun`, `verb`, `adjective`, dll. |
| `cefr` | VARCHAR(10) | NO | Level CEFR: `A1`, `A2`, `B1`, `B2` |
| `meaning_id` | VARCHAR(255) | NO | Terjemahan makna bahasa Indonesia |
| `definition_id`| TEXT | YES | Definisi ringkas bahasa Indonesia |
| `example_en` | TEXT | NO | Contoh kalimat bahasa Inggris |
| `example_id` | TEXT | NO | Terjemahan contoh kalimat |

*Index:*
- `word_id`: relasi foreign key
- `cefr`: filter materi belajar berdasarkan tingkat kemahiran user

---

### C. Tabel `user_word_progress` (State Spaced Repetition)
Mencatat kurva ingatan masing-masing user terhadap setiap kata yang sudah dipelajari.
| Kolom | Tipe | Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | BIGSERIAL | | Primary Key |
| `user_id` | BIGINT | | Foreign Key ke `users.id` |
| `word_sense_id` | BIGINT | | Foreign Key ke `word_senses.id` |
| `box_level` | SMALLINT | 1 | Level kotak Leitner (1 = Baru, 5 = Sangat Menguasai) |
| `interval_days` | INT | 1 | Jarak pengulangan berikutnya (dalam hari) |
| `next_review_at`| TIMESTAMP | NOW() | Tanggal & jam kata harus di-review lagi |
| `last_reviewed_at`| TIMESTAMP | NULL | Waktu terakhir kali di-review |
| `review_count` | INT | 0 | Total berapa kali kata ini di-review |
| `mistake_count` | INT | 0 | Total berapa kali user salah menjawab kata ini |
| `correct_streak`| INT | 0 | Berapa kali berturut-turut dijawab benar |
| `status` | VARCHAR(20) | 'learning' | `'learning'`, `'weak'`, `'mastered'` |

*Index Komposit Kritis:*
- `(user_id, next_review_at)`: Query harian review user (misal: ambil kata yang `next_review_at <= NOW()`) dieksekusi secara instan.
- Unique Index `(user_id, word_sense_id)`: Memastikan 1 user hanya memiliki 1 baris progres per makna kata.

---

### D. Tabel `game_sessions` (Riwayat Sesi Game)
Mencatat hasil permainan (Translate Blitz, Word Match, dll.).
| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | BIGSERIAL | Primary Key |
| `user_id` | BIGINT | Foreign Key ke `users.id` |
| `game_type` | VARCHAR(50) | `translate_blitz`, `context_detective` |
| `score` | INT | Total skor permainan |
| `correct_count` | INT | Jumlah jawaban benar |
| `total_questions`| INT | Jumlah total soal yang sempat dijawab |
| `accuracy` | DECIMAL(5,2) | Persentase akurasi (misal: 92.50%) |
| `max_combo` | INT | Kombo beruntun tertinggi dalam 1 sesi |
| `duration_seconds`| INT | Durasi bermain (misal: 60 detik) |
| `xp_earned` | INT | Bonus XP yang ditambahkan ke akun user |
| `created_at` | TIMESTAMP | Waktu permainan selesai |

---

## 3. Query Pola Utama (Query Pattern Samples)

#### 1. Mengambil Kata yang Harus Di-Review Hari Ini (Due SRS Review):
```sql
SELECT ws.id, w.clean_word, ws.pos, ws.cefr, ws.meaning_id, ws.example_en, p.box_level
FROM user_word_progress p
JOIN word_senses ws ON p.word_sense_id = ws.id
JOIN words w ON ws.word_id = w.id
WHERE p.user_id = :user_id 
  AND p.next_review_at <= CURRENT_TIMESTAMP
ORDER BY p.next_review_at ASC
LIMIT 20;
```

#### 2. Mengambil Kosakata Baru untuk Dipelajari (Unseen Words):
```sql
SELECT ws.id, w.clean_word, ws.pos, ws.cefr, ws.meaning_id, ws.definition_id, ws.example_en, ws.example_id
FROM word_senses ws
JOIN words w ON ws.word_id = w.id
LEFT JOIN user_word_progress p 
  ON p.word_sense_id = ws.id AND p.user_id = :user_id
WHERE p.id IS NULL 
  AND ws.cefr = :target_cefr
ORDER BY w.id ASC
LIMIT 10;
```
