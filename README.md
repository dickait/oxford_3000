# Oxford 3000 Vocabulary App (Indonesian Learner Edition)

Platform web pembelajaran dan gamifikasi kosakata bahasa Inggris (Oxford 3000) berbasis Spaced Repetition System (SRS) untuk pembelajar Indonesia.

---

## 📂 Struktur Repositori

- **`assets/`**: Sumber file PDF resmi `American_Oxford_3000.pdf`.
- **`docs/`**: **Dokumentasi Engineering Lengkap**:
  - [PRD.md](docs/PRD.md): Product Requirements, User Persona, MVP Scope & KPIs.
  - [ARCHITECTURE.md](docs/ARCHITECTURE.md): Arsitektur Laravel 11 + Inertia.js + Vue 3, optimasi VPS 2GB.
  - [DATABASE_SCHEMA.md](docs/DATABASE_SCHEMA.md): ERD visual, data dictionary, indexing, query samples.
  - [SRS_ALGORITHM.md](docs/SRS_ALGORITHM.md): Spesifikasi Leitner 5-Box SRS, formula skoring Blitz, streak, dan XP.
  - [TESTING_STRATEGY.md](docs/TESTING_STRATEGY.md): Strategi TDD (Red-Green-Refactor) & daftar unit test Pest PHP.
  - [ROADMAP.md](docs/ROADMAP.md): Sprint plan & checklist pengembangan dari MVP hingga deploy.
- **`brainstorming/`**: Catatan arsitektur dan ide produk awal (`convo1.txt`, `convo2.txt`, `convo3.txt`).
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
