# Oxford 3000 Vocabulary App (Indonesian Learner Edition)

Platform web pembelajaran dan gamifikasi kosakata bahasa Inggris (Oxford 3000) berbasis Spaced Repetition System (SRS) untuk pembelajar Indonesia.

---

## 📂 Struktur Repositori

- **`assets/`**: Sumber file PDF resmi `American_Oxford_3000.pdf`.
- **`brainstorming/`**: Catatan arsitektur dan ide produk:
  - `convo1.txt`: Arsitektur konten (Hybrid pre-generated database vs real-time AI).
  - `convo2.txt`: Tech stack (Laravel + Inertia.js + Vue 3 + PostgreSQL di VPS 2C/2GB).
  - `convo3.txt`: Game modes, spaced repetition, dan gamifikasi (Streak, XP, Pokédex 3.000 kata).
- **`data/`**:
  - `oxford_3000_extracted.json`: Hasil ekstraksi 3.000 kata dan 3.806 senses (A1-B2).
  - `oxford_3000_extracted.csv`: Format spreadsheet dari data hasil ekstraksi.
  - `oxford_3000_sample_enriched.json`: Contoh golden format hasil enrichment.
  - `checkpoints/`: Cache batch hasil enrichment saat proses berjalan.
- **`scripts/`**:
  - `extract_oxford.py`: Parser PDF Oxford 3000.
  - `enrich_vocabulary.py`: Script batch enrichment (mendukung Ollama offline, Gemini, OpenAI, Groq).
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
