# Product Requirements Document (PRD)
## Oxford 3000 Vocabulary App (Indonesian Learner Edition)

---

## 1. Executive Summary & Visi Produk
Platform web gamifikasi pembelajaran kosakata bahasa Inggris (Oxford 3000) yang dirancang khusus untuk pembelajar Indonesia. Menggabungkan efisiensi **Spaced Repetition System (SRS)** dengan mekanik game berkecepatan tinggi (*fast-paced casual games*), koleksi kosakata (*Pokédex style*), dan motivasi harian (*streak & XP*).

---

## 2. Target Pengguna (User Persona)
- **Primary Persona:** Pelajar, mahasiswa, dan profesional muda Indonesia (level Bahasa Inggris pemula hingga menengah: CEFR A1–B2) yang ingin memperkaya kosakata aktif untuk percakapan harian, tes (TOEFL/IELTS), atau pekerjaan.
- **Pain Points Utama:**
  - Menghafal kata dengan terjemahan tunggal tanpa memahami konteks (*part of speech*).
  - Cepat lupa kosakata baru karena tidak ada jadwal review berkala (*forgetting curve*).
  - Aplikasi belajar yang membosankan atau terlalu bertele-tele.
  - Aplikasi yang mahal dengan biaya langganan tinggi karena ketergantungan API AI real-time.

---

## 3. Scope Fitur MVP (Fase 1 & 2)

### A. Core Vocabulary & Learning Engine
1. **Dataset Oxford 3000**:
   - 3.000 kata kepala (*headwords*) dan 3.806 makna (*senses*) terstruktur dari level A1 hingga B2.
   - Detail per sense: Part of Speech, CEFR Level, Arti Indonesia yang lazim, Definisi ringkas bahasa Indonesia, Kalimat contoh (EN) + Terjemahan (ID).
2. **Mode Belajar Kosakata Baru (Learn New Words)**:
   - Batch harian (5–10 kata per sesi).
   - Tampilan kartu interaktif: kata, pengucapan (phonetics/audio), part of speech, arti, dan contoh kalimat.
3. **Daily Review (Spaced Repetition System / SRS)**:
   - Algoritma jadwal pengulangan otomatis (interval Box 1 hingga Box 5).
   - Menghitung tanggal review berikutnya berdasarkan akurasi jawaban user.
4. **Weak Words Remedial**:
   - Deteksi otomatis kata-kata yang paling sering salah dijawab pengguna untuk latihan khusus.

### B. Game Modes (MVP)
1. **Translate Blitz ⚡ (Core MVP Game)**:
   - Sesi cepat 60 detik.
   - Pilihan ganda bolak-balik: English $\rightarrow$ Indonesia dan Indonesia $\rightarrow$ English.
   - Sistem kombo (*Combo Streak multiplier*): semakin cepat dan konsisten menjawab, skor semakin berlipat ganda.
2. **Context Detective 🕵️ (Fase 2 Game)**:
   - Menebak arti kata yang tepat berdasarkan kalimat rumpang atau konteks kalimat lengkap.

### C. Gamifikasi & Retensi Pengguna
1. **Vocabulary Pokédex / Collection Book**:
   - Katalog progres penguasaan 3.000 kata dengan visualisasi persentase per CEFR (A1, A2, B1, B2).
   - Status kata: `Unknown` $\rightarrow$ `Learning` $\rightarrow$ `Mastered`.
2. **Daily Streak System 🔥**:
   - Pencatat hari beruntun belajar minimal 1 sesi per hari.
   - Fitur *Streak Freeze* untuk toleransi absen 1 hari tanpa merusak motivasi.
3. **Level, XP, & Badges 🏆**:
   - Perolehan XP dari setiap jawaban benar, penyelesaian sesi review, dan permainan Blitz.
   - Tingkatan level (Level 1 Novice hingga Level 50 Vocab Master).

---

## 4. Non-Goals (Bukan Bagian dari MVP)
- Fitur AI chat real-time atau live voice conversation (AI hanya digunakan di laptop/workstation untuk batch generating data statis awal).
- Real-time multiplayer WebSocket (multiplayer dapat dilakukan via asynchronous challenge / leaderboard di fase mendatang).
- Vocab tingkat lanjutan C1/C2 (fokus ketat di Oxford 3000: A1–B2).

---

## 5. Key Success Metrics (KPI)
1. **D1, D7, D30 User Retention Rate**: Mengukur konsistensi user kembali membuka aplikasi berkat streak & SRS.
2. **Words Mastered per Active User**: Rata-rata kata yang berhasil mencapai status `Mastered` (Box 4–5) per bulan.
3. **Game Sessions per Active Day**: Rata-rata permainan Translate Blitz yang dimainkan user per hari (target: >3 sesi/hari).
