# Product Requirements Document (PRD)
## Independent Audio System: Pre-generated Local Library & Client In-Memory Caching
### Oxford 3000 Vocabulary App (Indonesian Learner Edition)

---

## 1. Executive Summary & Visi Sistem

Fitur audio pengucapan kata (*pronunciation*) adalah pilar krusial dalam aplikasi pembelajaran bahasa Inggris. Keterlambatan (*latency*) saat memutar suara merusak alur belajar cepat (*fast-paced learning* & game blitz). 

Dokumen ini mendefinisikan arsitektur audio independen berkecepatan tinggi yang menggabungkan:
1. **Opsi 1 (Server-side Pre-generated Audio Cache)**: 100% kata (3.000 kata Oxford) diproses dan disimpan secara lokal di storage server sebelum aplikasi diakses pengguna (*zero external network dependency* saat runtime).
2. **Opsi 4 (Frontend In-Memory Audio Cache)**: Manajemen audio in-memory pada sisi client (Vue 3) untuk memutar ulang audio secara instan (**0ms latency**) tanpa request berulang ke network.
3. **4 Karakter Suara Resmi**: Menyediakan pilihan aksen American (US) dan British (UK) dengan variasi gender (Pria dan Wanita).

> **Prasyarat Implementasi**: Seluruh proses eksekusi batch audio generation pada PRD ini akan dijalankan setelah Workstation B menyelesaikan ekstraksi dan pengkayaan 3.000 data kosakata Oxford secara lengkap.

---

## 2. Latar Belakang & Masalah (Problem Statement)

Dalam iterasi sebelumnya, beberapa kendala teknis ditemukan:
1. **Keterbatasan Web Speech API**:
   - Terikat langsung pada suara yang terpasang di OS pengguna. Pada OS Windows default, suara American English (US) sering kali tidak terpasang secara bawaan (hanya ada suara UK), sehingga opsi US tidak dapat diputar.
   - Inkonsistensi rendering visual: Browser Windows tidak dapat merender emoji bendera (🇺🇸/🇬🇧) di dalam tag `<select><option>`.
2. **Keterbatasan Client-side Direct Third-Party TTS**:
   - Pemanggilan audio langsung dari JavaScript ke third-party TTS (seperti Google Translate / eksternal) diblokir oleh browser karena kebijakan CORS dan pemblokir pelacak (*content/ad-blockers*).
3. **Network Latency pada Dynamic Proxy**:
   - Jika audio di-fetch secara on-demand per klik pengguna dari server eksternal, terdapat jeda latensi sekitar **700ms – 1000ms** pada klik pertama sebelum suara terdengar. Jeda ini sangat mengganggu pengalaman pengguna pada sesi cepat *Translate Blitz*.

---

## 3. Spesifikasi Karakter Suara (4 Voice Personas)

Sistem akan menyediakan 4 profil suara baku berkualitas tinggi (*natural, clear enunciation*):

| Voice ID | Kode Aksen | Gender | Label Tampilan UI | Karakter Suara & Target Kegunaan |
|---|---|---|---|---|
| `us_female` | `en-US` | Wanita | `[US] American Female (Jenny)` | Artikulasi ramah, intonasi jelas, standar General American (GenAm). |
| `us_male` | `en-US` | Pria | `[US] American Male (Guy)` | Vokal bariton hangat, tegas, pelafalan natural untuk aksen US. |
| `uk_female` | `en-GB` | Wanita | `[UK] British Female (Sonia)` | Aksen Received Pronunciation (RP) baku, elegan dan teratur. |
| `uk_male` | `en-GB` | Pria | `[UK] British Male (Ryan)` | Aksen British natural, artikulasi fonetik Oxford presisi. |

### Aturan UI & Preferensi:
- Label dropdown **tidak boleh menggunakan emoji bendera** (untuk mencegah *missing glyph* kotak/tanda tanya di Windows). Gunakan prefiks teks baku seperti `[US]` dan `[UK]`.
- Pilihan suara pengguna disimpan secara persisten di `localStorage` (`oxford_preferred_voice`) dan disinkronkan ke profil user jika terautentikasi.

---

## 4. Arsitektur Teknis: Two-Tier Caching System

Arsitektur menggabungkan kekuatan **Server Storage** (Opsi 1) dan **Client Memory** (Opsi 4) untuk mencapai performa **sub-10ms** pada klik pertama dan **0ms** pada klik berikutnya.

```
+-------------------------------------------------------------------------+
|                        WORKSTATION B (Extraction)                       |
|   3.000 Kata Oxford 3000 (Headwords, CEFR, Part of Speech, Senses)      |
+-------------------------------------------------------------------------+
                                    |
                                    v (Database Seeded)
+-------------------------------------------------------------------------+
|                       TIER 1: BATCH PRE-GENERATION                      |
|                  (php artisan audio:pregenerate / CLI)                  |
|                                                                         |
|   3.000 Kata x 4 Suara = 12.000 File MP3                                |
|   Ukuran rata-rata: ~7 KB per file                                      |
|   Total Kapasitas: ~84 MB - 96 MB                                       |
|   Direktori: storage/app/audio/{voice_id}/{word_slug}.mp3               |
+-------------------------------------------------------------------------+
                                    |
                                    v (HTTP Stream / Static Serve)
+-------------------------------------------------------------------------+
|                   TIER 2: FRONTEND CLIENT-SIDE CACHING                  |
|                 (Vue 3 Composable: useSpeechVoice.js)                   |
|                                                                         |
|   1. In-Memory Map (Map<string, HTMLAudioElement>)                      |
|      - First Click   : Fetch dari Server Disk (~10 - 25ms)              |
|      - Repeat Clicks : Putar langsung dari Memory (0ms Instant)         |
|                                                                         |
|   2. Predictive Pre-loading (Batch Session / Card Queue)                |
|      - Saat kartu belajar dibuka, 5-10 kata berikutnya di-preload       |
|        secara background ke in-memory cache                             |
+-------------------------------------------------------------------------+
```

---

## 5. Rincian Desain Komponen

### A. Tier 1: Server-side Pre-generated Audio (Opsi 1)

#### 1. Perhitungan Kapasitas Penyimpanan:
- **Total Kata**: 3.000 *headwords*.
- **Jumlah Profil Suara**: 4 varian.
- **Total File Audio**: $3.000 \times 4 = 12.000\text{ file MP3}$.
- **Durasi rata-rata per kata**: 0,8 – 1,5 detik (CBR/VBR 64kbps mono MP3).
- **Estimasi ukuran per file**: ~7 KB.
- **Total Footprint di Storage**:
  $$12.000 \times 7\text{ KB} \approx 84.000\text{ KB} \approx 82\text{ MB} - 96\text{ MB}$$
- *Kesimpulan*: Ukuran total < 100 MB sangat ringan, dapat disimpan permanen di SSD server lokal maupun object storage/CDN.

#### 2. Struktur Direktori File:
```
storage/app/audio/
├── us_female/
│   ├── abandon.mp3
│   ├── ability.mp3
│   └── ... (3.000 file)
├── us_male/
│   ├── abandon.mp3
│   └── ... (3.000 file)
├── uk_female/
│   ├── abandon.mp3
│   └── ... (3.000 file)
└── uk_male/
    ├── abandon.mp3
    └── ... (3.000 file)
```

#### 3. Pipeline Generator (`php artisan audio:pregenerate`):
- Membaca seluruh kosakata dari database `words` (`headword`).
- Melakukan looping untuk ke-4 profil suara.
- Fitur keselamatan generator:
  - **Idempotent**: Melewati (*skip*) file yang sudah ada dan valid (ukuran > 0 byte).
  - **Rate Limiting & Delay**: Jeda 100ms - 250ms antar request untuk menghindari pembatasan rate limit provider TTS.
  - **Error Retry**: Mencatat kegagalan ke file log `storage/logs/audio_generation_failed.log` dan mencoba kembali hingga 3x (*exponential backoff*).
  - **Progress Bar**: Menggunakan Laravel Console ProgressBar untuk memantau status generasi secara real-time.

#### 4. Delivery Protocol:
- Disajikan melalui route backend yang efisien atau direct static serving:
  - Header `Content-Type: audio/mpeg`
  - Header `Cache-Control: public, max-age=31536000, immutable` (File audio kata tidak akan pernah berubah).
  - Header `Accept-Ranges: bytes` untuk mendukung audio streaming instan di browser mobile/desktop.

---

### B. Tier 2: Frontend In-Memory Cache (Opsi 4)

#### 1. In-Memory Registry (`useSpeechVoice.js`):
Menggunakan struktur data `Map` global pada composable Vue:
```javascript
// Struktur Cache In-Memory
const audioCache = new Map(); // Key: `${voiceId}:${wordSlug}`, Value: HTMLAudioElement
```

#### 2. Mekanisme Pemutaran Suara:
1. Ketika fungsi `speak(word, voiceId)` dipanggil:
   - Normalisasi kata: `cleanWord = word.trim().toLowerCase()`.
   - Cek `audioCache.has(cacheKey)`:
     - **HIT**: Panggil `audio.currentTime = 0; audio.play();` $\rightarrow$ **0ms latency, instan**.
     - **MISS**: 
       - Buat instance `new Audio(url)`.
       - Dengarkan event `canplaythrough` untuk mulai memutar.
       - Simpan instance ke `audioCache`.
       - Putar audio segera.

#### 3. Predictive Pre-loading (SRS & Learning Sessions):
- Pada mode **Learn New Words** (batch 5–10 kata per sesi) dan **SRS Review**:
  - Saat sesi dimuat, composable memanggil fungsi `preloadWords(wordsList, activeVoice)`.
  - Browser secara senyap (*background*) mengunduh audio untuk kata-kata dalam antrean sesi tersebut.
  - Saat user menekan tombol speaker pada kartu atau saat kartu terbuka otomatis, audio sudah 100% berada di RAM browser (0ms delay).

---

## 6. Penanganan Edge Cases & Fallback Strategy

1. **Karakter Khusus dalam Kata**:
   - Kata dengan spasi atau tanda hubung (misal: *get up*, *ice cream*, *mother-in-law*) dinormalisasi menjadi slug URL-friendly (`get-up`, `ice-cream`).
2. **Network Offline / Disk Error**:
   - Jika file audio lokal gagal diakses (HTTP status 404/500), sistem memiliki fallback terstruktur:
     1. Coba fetch on-demand secara real-time dari proxy backend.
     2. Jika tetap gagal, berikan notifikasi toast halus tanpa menghentikan alur kuis/game.
3. **Manajemen Memori Browser**:
   - Kapasitas 1 kata audio hanya ~7 KB.
   - 100 kata yang di-cache di in-memory client hanya menggunakan ~700 KB RAM browser, sehingga tidak memerlukan eviksi agresif. Cache dapat dipertahankan selama sesi tab browser aktif.

---

## 7. Rencana Eksekusi & Tahapan Implementasi

```
[Tahap 0: Dependency] 
   └── Selesaikan ekstraksi 3.000 kata Oxford dari Workstation B.
         │
[Tahap 1: Backend Storage & Generator]
   ├── Siapkan direktori `storage/app/audio/{voice_id}/`
   ├── Buat command `php artisan audio:pregenerate` (mendukung 4 suara)
   └── Jalankan batch generator untuk 12.000 file audio
         │
[Tahap 2: Backend Streaming Controller]
   ├── Optimasi AudioProxyController / Static Audio Route
   └── Pasang header cache `immutable` & validasi 100% file coverage
         │
[Tahap 3: Frontend In-Memory Caching & Preloader]
   ├── Perbarui `useSpeechVoice.js` dengan Map cache (Opsi 4)
   ├── Implementasikan `preloadBatch(words)` di modul SRS & Learn Card
   └── Sempurnakan `AudioSettingsModal.vue` untuk pemilihan 4 suara
         │
[Tahap 4: Verifikasi & Benchmark]
   ├── Test otomatis (Pest Feature Tests)
   ├── Verifikasi audit integritas 12.000 file (0 file corrupt)
   └── Uji benchmark latensi (Target: 0ms repeat, <25ms initial)
```

---

## 8. Indikator Keberhasilan (KPIs & Acceptance Criteria)

| Parameter | Target Kinerja | Metode Pengujian |
|---|---|---|
| **Kelengkapan File Audio** | 100% (12.000 dari 12.000 file tersedia) | Script verifikasi integritas file di storage backend |
| **Repeat Play Latency** | **0 ms** (Instan) | Browser Performance API (`performance.now()`) |
| **Initial Play Latency** | **< 30 ms** (Lokal disk fetch) | Network tab inspection (Local disk streaming) |
| **Dukungan Suara** | 4 Suara lengkap (2 US, 2 UK) | Pengecekan pada dropdown pengaturan audio |
| **Stabilitas & Keandalan** | 0% CORS error, 0% Ad-blocker issue | Pengujian di browser Opera, Chrome, Safari, dan Firefox |
| **Kesiapan Offline (PWA Ready)** | Audio tetap bersuara tanpa koneksi internet luar | Pemutusan jaringan WAN/internet pada server lokal |

---

## 9. Penanggung Jawab & Persetujuan
- **Status PRD**: Final Draft (Approved for Post-Extraction Implementation)
- **Target Mulai Implementasi**: Segera setelah database 3.000 kata di-seed dari Workstation B.
