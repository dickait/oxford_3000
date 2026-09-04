# Spaced Repetition (SRS) & Gamification Algorithm Specification
## Oxford 3000 Vocabulary App

---

## 1. Algoritma Spaced Repetition (Modified Leitner System)

Untuk aplikasi kosa kata Oxford 3000, kita menerapkan **Modified Leitner System 5 Kotak** dengan interval eksponensial. Sistem ini dipilih karena jauh lebih deterministik, mudah dimengerti pengguna, dan hemat kalkulasi database dibanding full SuperMemo SM-2.

```text
Jawaban Benar ─────────────────────────────────────────────►
┌──────────┐     ┌──────────┐     ┌──────────┐     ┌──────────┐     ┌──────────┐
│  BOX 1   │ ──► │  BOX 2   │ ──► │  BOX 3   │ ──► │  BOX 4   │ ──► │  BOX 5   │
│  (1 Hari)│     │ (3 Hari) │     │ (7 Hari) │     │(14 Hari) │     │(30 Hari) │
└──────────┘     └──────────┘     └──────────┘     └──────────┘     └──────────┘
      ▲                │                │                │                │
      └────────────────┴────────────────┴────────────────┴────────────────┘
                              Jawaban Salah (Reset ke Box 1)
```

### Tabel Interval Pengulangan:
| Level Kotak | Interval Hari | Status Kata | Keterangan |
| :--- | :---: | :---: | :--- |
| **Box 1** | 1 hari | `learning` | Baru dipelajari / baru saja salah |
| **Box 2** | 3 hari | `learning` | Mulai ingat jangka pendek |
| **Box 3** | 7 hari | `learning` | Mengendap di ingatan mingguan |
| **Box 4** | 14 hari | `learning` | Menuju ingatan jangka panjang |
| **Box 5** | 30 hari | `mastered` | **Dikuasai (*Mastered*)** |

---

### Aturan Transisi Jawaban:

1. **Jika User Menjawab Benar (`is_correct = true`)**:
   - Jika `box_level < 5`:
     $$\text{box\_level} = \text{box\_level} + 1$$
   - `interval_days` disesuaikan dengan tabel di atas.
   - $$\text{next\_review\_at} = \text{NOW}() + \text{interval\_days}$$
   - `correct_streak = correct_streak + 1`
   - Jika `box_level == 5`, ubah `status = 'mastered'`.

2. **Jika User Menjawab Salah (`is_correct = false`)**:
   - Kata langsung turun kembali ke **Box 1** (`box_level = 1`).
   - `interval_days = 1`
   - `next_review_at = NOW() + 1 \text{ hari}`
   - `correct_streak = 0`
   - `mistake_count = mistake_count + 1`
   - Jika `mistake_count >= 3`, ubah `status = 'weak'` (otomatis masuk ke daftar *Weak Words Remedial*).

---

## 2. Rumus Skoring Game (Translate Blitz ⚡)

Game Translate Blitz berlangsung selama **60 detik**. Tujuannya menguji kecepatan recall kosakata.

### Komponen Skor per Soal:
$$\text{Score} = \left( \text{Base Points} + \text{Speed Bonus} \right) \times \text{Combo Multiplier}$$

1. **Base Points:**
   - Jawaban benar: $+100$ poin
   - Jawaban salah: $0$ poin (kombo reset ke 0)
2. **Speed Bonus (untuk jawaban cepat):**
   - Waktu jawab $< 1.5$ detik: $+50$ poin
   - Waktu jawab $1.5 - 3.0$ detik: $+25$ poin
   - Waktu jawab $> 3.0$ detik: $+0$ poin
3. **Combo Multiplier:**
   - Kombo bertambah $+1$ setiap kali menjawab benar berturut-turut.
   - Formula pengali:
     $$\text{Multiplier} = 1.0 + \min\left(\lfloor \text{Combo} / 5 \rfloor \times 0.25, \, 2.0\right)$$
   - *(Contoh: Combo 5 = 1.25x, Combo 10 = 1.5x, Combo 15 = 1.75x, Combo 20+ = 2.0x Maksimum).*

---

## 3. Sistem Gamifikasi (Streak & Level Progression)

### A. Perhitungan Daily Streak 🔥
- Setiap hari user menyelesaikan minimal **1 sesi belajar baru** atau **1 sesi review SRS** atau **1 game Blitz**, tanggal dicatat di `last_study_date`.
- **Kondisi:**
  - Jika `last_study_date == TODAY()`: Streak tetap sama (sudah aktif hari ini).
  - Jika `last_study_date == YESTERDAY()`: `streak_count = streak_count + 1`.
  - Jika `last_study_date < YESTERDAY()`:
    - Jika user memiliki `streak_freeze_count > 0`: Gunakan 1 freeze! `streak_freeze_count = streak_freeze_count - 1` (Streak terselamatkan).
    - Jika tidak ada freeze: `streak_count = 1` (Reset).

### B. Rumus Level & XP
User mendapatkan XP dari:
- Jawaban benar saat review/belajar: $+10$ XP
- Menyelesaikan sesi belajar harian: $+50$ XP
- Sesi Translate Blitz: $+1$ XP per 50 skor game

**Formula Naik Level (Level Cap: 50):**
$$\text{XP Required}(\text{level}) = 100 \times (\text{level})^{1.5}$$

| Level | Total XP Dibutuhkan | Gelar (*Title*) |
| :---: | :---: | :--- |
| **1** | 0 XP | Word Novice |
| **5** | 1.118 XP | Vocabulary Explorer |
| **10** | 3.162 XP | Lexicon Apprentice |
| **25** | 12.500 XP | Vocab Master |
| **50** | 35.355 XP | Oxford Grandmaster |
