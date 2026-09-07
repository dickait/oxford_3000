"""
Script untuk menambahkan fonetik (IPA) dan panduan cara baca (pronunciation_id)
ke dalam dataset kosakata yang sudah diperkaya (oxford_3000_enriched.json).

Mendukung:
- Ollama lokal (qwen3:8b)
- Checkpointing otomatis per batch
- Resume otomatis (melewatkan kata yang sudah memiliki fonetik)
"""

import os
import sys
import json
import time
import shutil
import argparse
import requests
from dotenv import load_dotenv

BASE_DIR = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
load_dotenv(os.path.join(BASE_DIR, ".env"))

DATA_FILE = os.path.join(BASE_DIR, "data", "oxford_3000_enriched.json")
BACKUP_FILE = os.path.join(BASE_DIR, "data", "oxford_3000_enriched.backup.json")
CHECKPOINTS_DIR = os.path.join(BASE_DIR, "data", "checkpoints_phonetics")

SYSTEM_PROMPT = """Anda adalah ahli fonetik leksikografi bahasa Inggris (Oxford Learner's Dictionaries).
Tugas Anda adalah memberikan transkripsi fonetik akurat untuk setiap kata bahasa Inggris:
1. ipa: Transkripsi fonetik IPA (International Phonetic Alphabet) standar Oxford (General American / British), diapit tanda slash (/.../). Perhatikan huruf bisu dan vokal panjang/diftong (contoh: 'able' -> /ˈeɪbl/, 'achieve' -> /əˈtʃiːv/, 'chaos' -> /ˈkeɪɑːs/, 'knight' -> /naɪt/).
2. pronunciation_id: Panduan cara baca fonetik sederhana dan intuitif yang mudah dibaca oleh lidah orang Indonesia (contoh: 'able' -> 'ei-bel', 'achieve' -> 'e-chiv', 'chaos' -> 'ke-os', 'knight' -> 'nait', 'colonel' -> 'ker-nel').

Output WAJIB berupa format JSON valid:
{
  "phonetics": [
    {
      "id": 1,
      "ipa": "/.../",
      "pronunciation_id": "..."
    }
  ]
}
Pastikan setiap ID sama persis dengan ID kata pada input.
"""

def call_ollama_phonetics(batch_words, model="qwen3:8b", host="http://localhost:11434"):
    url = f"{host}/api/chat"
    input_items = [
        {"id": w["id"], "word": w.get("clean_word") or w["headword"]}
        for w in batch_words
    ]
    user_content = f"Input kata-kata yang harus diberikan fonetik dan cara baca:\n{json.dumps(input_items, ensure_ascii=False, indent=2)}"
    
    payload = {
        "model": model,
        "messages": [
            {"role": "system", "content": SYSTEM_PROMPT},
            {"role": "user", "content": user_content}
        ],
        "format": "json",
        "think": False,
        "stream": False,
        "options": {
            "temperature": 0.1
        }
    }
    
    resp = requests.post(url, json=payload, timeout=120)
    resp.raise_for_status()
    data = resp.json()
    raw_text = data.get("message", {}).get("content", "")
    
    result_json = json.loads(raw_text)
    if isinstance(result_json, dict) and "phonetics" in result_json:
        return result_json["phonetics"]
    elif isinstance(result_json, list):
        return result_json
    else:
        raise ValueError(f"Format respon tidak dikenal dari Ollama: {list(result_json.keys())}")

def save_checkpoint(batch_idx, batch_results):
    os.makedirs(CHECKPOINTS_DIR, exist_ok=True)
    chk_file = os.path.join(CHECKPOINTS_DIR, f"batch_{batch_idx:04d}.json")
    with open(chk_file, "w", encoding="utf-8") as f:
        json.dump(batch_results, f, ensure_ascii=False, indent=2)

def main():
    if hasattr(sys.stdout, "reconfigure"):
        try:
            sys.stdout.reconfigure(encoding="utf-8")
        except Exception:
            pass

    parser = argparse.ArgumentParser(description="Enrich phonetics (IPA & cara baca) pada dataset kosakata.")
    parser.add_argument("--model", type=str, default=None, help="Nama model Ollama (default: qwen3:8b).")
    parser.add_argument("--host", type=str, default=None, help="Host Ollama (default: http://localhost:11434).")
    parser.add_argument("--batch-size", type=int, default=25, help="Jumlah kata per batch (default: 25).")
    parser.add_argument("--limit", type=int, default=None, help="Batasi jumlah kata (untuk testing).")
    parser.add_argument("--delay", type=float, default=0.3, help="Jeda antar batch (detik).")
    parser.add_argument("--force", action="store_true", help="Paksa generate ulang meskipun sudah ada fonetik.")
    
    args = parser.parse_args()
    
    model = args.model or os.environ.get("OLLAMA_MODEL") or "qwen3:8b"
    host = args.host or os.environ.get("OLLAMA_HOST") or "http://localhost:11434"
    
    if not os.path.exists(DATA_FILE):
        print(f"Error: File {DATA_FILE} tidak ditemukan!")
        sys.exit(1)
        
    # Buat backup jika belum ada
    if not os.path.exists(BACKUP_FILE):
        print(f"Membuat backup dataset ke: {BACKUP_FILE}")
        shutil.copy2(DATA_FILE, BACKUP_FILE)
        
    with open(DATA_FILE, "r", encoding="utf-8") as f:
        all_words = json.load(f)
        
    word_dict = {w["id"]: w for w in all_words}
    print(f"Total kosakata dalam dataset: {len(all_words)}", flush=True)
    
    # Filter kata yang perlu diproses
    if args.force:
        words_to_process = all_words[:]
    else:
        words_to_process = [
            w for w in all_words
            if not w.get("ipa") or not w.get("pronunciation_id")
        ]
        
    if args.limit:
        words_to_process = words_to_process[:args.limit]
        
    already_done = len(all_words) - len(words_to_process)
    print(f"Kata yang sudah memiliki fonetik: {already_done}", flush=True)
    print(f"Kata yang akan diproses sesi ini: {len(words_to_process)}", flush=True)
    
    if not words_to_process:
        print("Semua kata sudah memiliki fonetik lengkap!", flush=True)
        return
        
    batch_size = args.batch_size
    batches = [words_to_process[i:i + batch_size] for i in range(0, len(words_to_process), batch_size)]
    print(f"Total batch yang akan dijalankan: {len(batches)} (Ukuran per batch: {batch_size})", flush=True)
    
    for batch_idx, batch in enumerate(batches, 1):
        start_id = batch[0]["id"]
        end_id = batch[-1]["id"]
        preview = ", ".join([w.get("clean_word") or w["headword"] for w in batch[:5]])
        if len(batch) > 5:
            preview += "..."
        print(f"\n[Batch {batch_idx}/{len(batches)}] Memproses ID {start_id}..{end_id} ({preview})", flush=True)
        
        retries = 3
        success = False
        phonetic_results = None
        
        while retries > 0 and not success:
            try:
                phonetic_results = call_ollama_phonetics(batch, model=model, host=host)
                success = True
            except Exception as e:
                retries -= 1
                print(f"  Peringatan: Gagal memproses batch (sisa retry: {retries}): {e}", flush=True)
                if retries > 0:
                    time.sleep(3)
                    
        if success and phonetic_results:
            res_map = {}
            for item in phonetic_results:
                if "id" in item:
                    try:
                        res_map[int(item["id"])] = item
                    except (ValueError, TypeError):
                        pass
            applied_count = 0
            for w in batch:
                w_id = int(w["id"])
                if w_id in res_map:
                    ph = res_map[w_id]
                    # Update word structure with phonetic attributes
                    target = word_dict[w_id]
                    target["ipa"] = str(ph.get("ipa", "")).strip()
                    target["pronunciation_id"] = str(ph.get("pronunciation_id", "")).strip()
                    applied_count += 1
                    
            save_checkpoint(batch_idx, phonetic_results)
            
            # Simpan konsolidasi ke file utama
            sorted_words = sorted(word_dict.values(), key=lambda x: int(x.get("id", 0)))
            with open(DATA_FILE, "w", encoding="utf-8") as f:
                json.dump(sorted_words, f, ensure_ascii=False, indent=2)
                
            total_now = sum(1 for w in word_dict.values() if w.get("ipa") and w.get("pronunciation_id"))
            print(f"  [BERHASIL] Batch {batch_idx} tersimpan ({applied_count}/{len(batch)} kata). Total berfonetik: {total_now}/{len(all_words)}", flush=True)
        else:
            print(f"  [GAGAL] Batch {batch_idx} dilewati karena error.", flush=True)
            
        if batch_idx < len(batches) and args.delay > 0:
            time.sleep(args.delay)
            
    print("\n==========================================", flush=True)
    total_finished = sum(1 for w in word_dict.values() if w.get("ipa") and w.get("pronunciation_id"))
    print(f"SELESAI! Total kosakata berfonetik: {total_finished}/{len(all_words)}", flush=True)
    print(f"Dataset disimpan di: {DATA_FILE}", flush=True)
    print("==========================================", flush=True)

if __name__ == "__main__":
    main()
