# Oxford 3000 Vocabulary App (Indonesian Learner Edition)

Platform web pembelajaran dan gamifikasi kosakata bahasa Inggris (Oxford 3000) berbasis Spaced Repetition System (SRS) untuk pembelajar Indonesia.

---

## 📂 Struktur Repositori

- **`assets/`**: Sumber file PDF resmi:
  - `American_Oxford_3000.pdf`: Daftar 3.000 kata Oxford American dasar (A1-B2).
  - `The_Oxford_5000_by_CEFR_level.pdf`: Daftar 2.000 kata tambahan tingkat lanjut (B2-C1).
- **`brainstorming/`**: Catatan arsitektur dan ide produk:
  - `convo1.txt`: Arsitektur konten (Hybrid pre-generated database vs real-time AI).
  - `convo2.txt`: Tech stack (Laravel + Inertia.js + Vue 3 + PostgreSQL di VPS 2C/2GB).
  - `convo3.txt`: Game modes, spaced repetition, dan gamifikasi (Streak, XP, Pokédex 3.000 kata).
- **`data/`**:
  - `oxford_3000_extracted.json` & `.csv`: Hasil ekstraksi 3.000 kata dan 3.806 senses (A1-B2).
  - `oxford_3000_enriched.json`: Hasil enrichment 100% 3.000 kata Oxford 3000 lengkap dengan arti, definisi, dan contoh kalimat EN-ID.
  - `oxford_5000_extracted.json` & `.csv`: Hasil ekstraksi 2.015 kata tambahan dan 2.138 senses (B2-C1).
  - `checkpoints/`: Cache batch hasil enrichment saat proses berjalan.
- **`scripts/`**:
  - `extract_oxford.py`: Parser PDF Oxford 3000.
  - `extract_oxford_5000.py`: Parser PDF Oxford 5000 (B2 & C1).
  - `enrich_vocabulary.py`: Script batch enrichment (mendukung Ollama offline qwen3:8b, Gemini, OpenAI, Groq).
  - `sanitize_dataset.py`: Script pembersihan dan standardisasi leksikal dataset.
  - `README.md`: Dokumentasi detail cara menjalankan enrichment.

---

## 🚀 Menjalankan Batch Enrichment di Workstation (Ollama Offline)

Di komputer workstation Anda yang sudah terpasang Ollama:

```bash
# 1. Install dependensi
pip install -r scripts/requirements.txt

# 2. Pastikan model Ollama sudah ditarik
ollama run qwen2.5:7b

# 3. Jalankan script enrichment (batch 20 kata per prompt)
python scripts/enrich_vocabulary.py --provider ollama --model qwen2.5:7b --batch-size 20
```
