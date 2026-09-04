# Data Pipeline Oxford 3000 (Ekstraksi & Batch Enrichment)

Pipeline ini dirancang untuk menyiapkan dataset kosakata bahasa Inggris Oxford 3000 lengkap dengan terjemahan bahasa Indonesia, definisi singkat, part of speech, tingkat CEFR (A1–B2), dan contoh kalimat dwibahasa sebelum diimpor ke database PostgreSQL aplikasi.

---

## 📁 Struktur Direktori

```text
oxford_3000/
├── assets/
│   └── American_Oxford_3000.pdf      # Sumber resmi PDF Oxford 3000
├── data/
│   ├── oxford_3000_extracted.json    # Hasil Langkah 1 (3.000 kata terstruktur)
│   ├── oxford_3000_extracted.csv     # Hasil Langkah 1 versi CSV
│   ├── oxford_3000_sample_enriched.json # Contoh hasil golden enrichment
│   ├── oxford_3000_enriched.json     # Hasil lengkap setelah script enrichment selesai
│   └── checkpoints/                  # File cache per-batch (agar bisa di-resume)
├── scripts/
│   ├── extract_oxford.py             # Script ekstraksi PDF ke JSON & CSV
│   ├── enrich_vocabulary.py          # Script batch enrichment via LLM
│   ├── requirements.txt              # Daftar dependensi Python
│   └── README.md                     # Panduan penggunaan
└── .env.example                      # Template konfigurasi API Key
```

---

## 🚀 Langkah 1: Ekstraksi Kosakata dari PDF

Script `extract_oxford.py` membaca `American_Oxford_3000.pdf`, menggabungkan baris yang terputus (*wrapped lines*), memisahkan *disambiguation* (contoh: `bank (money)` vs `bank (river)`), dan menguraikan setiap part of speech beserta level CEFR.

### Cara Menjalankan:
```bash
python scripts/extract_oxford.py
```

### Hasil yang Diperoleh:
- **Total Kata:** 3.000 kata
- **Total Senses:** 3.806 makna
- **Distribusi CEFR:**
  - **A1:** 1.078 makna
  - **A2:** 987 makna
  - **B1:** 904 makna
  - **B2:** 837 makna
- File output tersimpan di `data/oxford_3000_extracted.json` dan `data/oxford_3000_extracted.csv`.

---

## 🤖 Langkah 2: Batch Enrichment via AI (LLM)

Script `enrich_vocabulary.py` mengirim kata-kata ke AI secara berkelompok (*batch*) untuk menghasilkan arti bahasa Indonesia, definisi kontekstual, dan kalimat contoh dwibahasa.

### Fitur Utama:
1. **Dukungan Offline via Ollama:** Bisa berjalan 100% lokal tanpa koneksi internet, tanpa API key, dan tanpa biaya token.
2. **Dukungan Cloud Provider:** Google Gemini (`gemini-1.5-flash`), OpenAI (`gpt-4o-mini`), Groq (`llama-3.3-70b-versatile`), dan OpenRouter.
3. **Auto-Checkpointing:** Setiap batch yang selesai otomatis disimpan di `data/checkpoints/`. Jika proses terputus, script akan melanjutkan dari titik terakhir tanpa mengulang kata yang sudah selesai.
4. **Hemat & Efisien:** Mengirim 20–30 kata sekaligus per prompt.

---

### Cara Menggunakan OLLAMA (100% Offline & Gratis)

Jika ingin menjalankan tanpa API key secara offline:

1. **Install Ollama** dari situs resminya [ollama.com](https://ollama.com) (jika belum ada).
2. **Tarik model** yang sangat bagus untuk bahasa Indonesia & format JSON:
   ```bash
   # Rekomendasi utama (kualitas terjemahan Indonesia & JSON sangat bagus):
   ollama run qwen2.5:7b

   # Atau versi lebih ringan (super cepat):
   ollama run qwen2.5:3b
   # atau
   ollama run llama3.2:3b
   ```
3. **Jalankan script enrichment:**
   ```bash
   # Uji coba 10 kata pertama dengan Ollama
   python scripts/enrich_vocabulary.py --provider ollama --model qwen2.5:7b --limit 10

   # Jalankan batch penuh
   python scripts/enrich_vocabulary.py --provider ollama --model qwen2.5:7b --batch-size 20
   ```

---

### Cara Menggunakan Cloud Provider (Gemini / OpenAI / Groq)

#### 1. Uji Coba Cepat (Misal 10 kata pertama):
```bash
python scripts/enrich_vocabulary.py --limit 10
```

#### 2. Menjalankan Penuh untuk 3.000 Kata:
```bash
python scripts/enrich_vocabulary.py --batch-size 30 --delay 1.5
```

#### 3. Menggunakan Provider Tertentu:
```bash
# Menggunakan Gemini
python scripts/enrich_vocabulary.py --provider gemini --model gemini-1.5-flash

# Menggunakan OpenAI
python scripts/enrich_vocabulary.py --provider openai --model gpt-4o-mini

# Menggunakan Groq
python scripts/enrich_vocabulary.py --provider groq
```

---

## 📊 Contoh Format Data Hasil Enrichment

Setiap item dalam `data/oxford_3000_sample_enriched.json` memiliki skema berikut:

```json
{
  "id": 17,
  "headword": "account",
  "clean_word": "account",
  "clarification": null,
  "raw_text": "account n. B1, v. B2",
  "senses": [
    {
      "pos": "noun",
      "cefr": "B1",
      "meaning_id": "rekening, akun, laporan",
      "definition_id": "catatan transaksi keuangan di bank atau akun di platform digital",
      "example_en": "She opened a new savings account at the bank.",
      "example_id": "Dia membuka rekening tabungan baru di bank."
    },
    {
      "pos": "verb",
      "cefr": "B2",
      "meaning_id": "menjelaskan, memperhitungkan",
      "definition_id": "menjadi penyebab atau memberikan penjelasan tentang suatu hal",
      "example_en": "How do you account for your absence yesterday?",
      "example_id": "Bagaimana Anda menjelaskan ketidakhadiran Anda kemarin?"
    }
  ]
}
```

Format data ini sudah siap 100% untuk diimpor ke tabel `words` dan `word_senses` di database PostgreSQL.
