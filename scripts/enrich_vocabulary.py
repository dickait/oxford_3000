"""
Script Batch Enrichment Kosakata Oxford 3000
Menambahkan arti Indonesia, definisi singkat, dan contoh kalimat (EN + ID)
untuk setiap kata dan sense (POS & CEFR).

Mendukung:
- Google Gemini API (gemini-1.5-flash / gemini-2.0-flash)
- OpenAI API (gpt-4o-mini)
- Groq / OpenRouter
- Mock / Demo mode (untuk pengujian tanpa API key)
- Checkpointing otomatis per batch agar bisa di-resume kapan saja
"""

import os
import sys
import json
import time
import argparse
import requests
from dotenv import load_dotenv

# Load environment variables dari file .env jika ada
BASE_DIR = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
load_dotenv(os.path.join(BASE_DIR, ".env"))

INPUT_FILE = os.path.join(BASE_DIR, "data", "oxford_3000_extracted.json")
OUTPUT_FILE = os.path.join(BASE_DIR, "data", "oxford_3000_enriched.json")
CHECKPOINTS_DIR = os.path.join(BASE_DIR, "data", "checkpoints")

SYSTEM_PROMPT = """Anda adalah ahli leksikografi dwibahasa (Inggris - Indonesia).
Tugas Anda adalah memperkaya data kosakata Oxford 3000 untuk aplikasi pembelajaran kosakata bagi pengguna Indonesia.

Untuk setiap kata dan setiap 'sense' (part of speech dan tingkat CEFR), berikan:
1. meaning_id: Terjemahan kata yang paling umum dan akurat dalam bahasa Indonesia (pisahkan dengan koma jika ada 2-3 padanan kata yang lazim).
2. definition_id: Penjelasan atau definisi ringkas dalam bahasa Indonesia yang mudah dipahami pembelajar.
3. example_en: Satu contoh kalimat bahasa Inggris yang alami, ringkas, dan relevan dengan sense serta tingkat CEFR tersebut.
4. example_id: Terjemahan bahasa Indonesia yang wajar dari kalimat contoh tersebut.

Output WAJIB berupa JSON valid dengan format:
{
  "words": [
    {
      "id": 1,
      "headword": "achieve",
      "clean_word": "achieve",
      "clarification": null,
      "senses": [
        {
          "pos": "verb",
          "cefr": "A2",
          "meaning_id": "mencapai, meraih",
          "definition_id": "berhasil mendapatkan sesuatu setelah berusaha keras",
          "example_en": "She worked hard to achieve her goal.",
          "example_id": "Dia bekerja keras untuk mencapai tujuannya."
        }
      ]
    }
  ]
}
Pastikan ID, headword, clean_word, dan clarification tetap sama persis dengan input.
"""

def detect_provider():
    # Cek apakah Ollama sedang berjalan di localhost:11434
    try:
        r = requests.get("http://localhost:11434/api/tags", timeout=0.8)
        if r.status_code == 200:
            return "ollama"
    except Exception:
        pass

    if os.environ.get("GEMINI_API_KEY") or os.environ.get("GOOGLE_API_KEY"):
        return "gemini"
    elif os.environ.get("OPENAI_API_KEY"):
        return "openai"
    elif os.environ.get("GROQ_API_KEY"):
        return "groq"
    elif os.environ.get("OPENROUTER_API_KEY"):
        return "openrouter"
    return "mock"

def call_ollama(batch_words, model="qwen2.5:7b", host="http://localhost:11434"):
    url = f"{host}/api/chat"
    user_content = f"Input kosakata yang harus diperkaya:\n{json.dumps(batch_words, ensure_ascii=False, indent=2)}"
    
    payload = {
        "model": model,
        "messages": [
            {"role": "system", "content": SYSTEM_PROMPT},
            {"role": "user", "content": user_content}
        ],
        "format": "json",
        "stream": False,
        "options": {
            "temperature": 0.2
        }
    }
    
    resp = requests.post(url, json=payload, timeout=180)
    resp.raise_for_status()
    data = resp.json()
    
    raw_text = data.get("message", {}).get("content", "")
    result_json = json.loads(raw_text)
    if isinstance(result_json, dict) and "words" in result_json:
        return result_json["words"]
    elif isinstance(result_json, list):
        return result_json
    else:
        raise ValueError(f"Format output tidak dikenal dari Ollama: {list(result_json.keys())}")

def call_gemini(batch_words, model="gemini-1.5-flash", api_key=None):
    api_key = api_key or os.environ.get("GEMINI_API_KEY") or os.environ.get("GOOGLE_API_KEY")
    if not api_key:
        raise ValueError("GEMINI_API_KEY tidak ditemukan di environment atau .env")
    
    url = f"https://generativelanguage.googleapis.com/v1beta/models/{model}:generateContent?key={api_key}"
    
    user_content = f"Input kosakata yang harus diperkaya:\n{json.dumps(batch_words, ensure_ascii=False, indent=2)}"
    
    payload = {
        "systemInstruction": {
            "parts": [{"text": SYSTEM_PROMPT}]
        },
        "contents": [
            {"parts": [{"text": user_content}]}
        ],
        "generationConfig": {
            "responseMimeType": "application/json",
            "temperature": 0.2
        }
    }
    
    resp = requests.post(url, json=payload, timeout=60)
    resp.raise_for_status()
    data = resp.json()
    
    raw_text = data["candidates"][0]["content"]["parts"][0]["text"]
    result_json = json.loads(raw_text)
    if isinstance(result_json, dict) and "words" in result_json:
        return result_json["words"]
    elif isinstance(result_json, list):
        return result_json
    else:
        raise ValueError(f"Format output tidak dikenal dari Gemini: {result_json.keys()}")

def call_openai_compatible(batch_words, api_key, base_url, model):
    user_content = f"Input kosakata yang harus diperkaya:\n{json.dumps(batch_words, ensure_ascii=False, indent=2)}"
    
    headers = {
        "Authorization": f"Bearer {api_key}",
        "Content-Type": "application/json"
    }
    
    payload = {
        "model": model,
        "messages": [
            {"role": "system", "content": SYSTEM_PROMPT},
            {"role": "user", "content": user_content}
        ],
        "response_format": {"type": "json_object"},
        "temperature": 0.2
    }
    
    resp = requests.post(f"{base_url}/chat/completions", headers=headers, json=payload, timeout=60)
    resp.raise_for_status()
    data = resp.json()
    raw_text = data["choices"][0]["message"]["content"]
    result_json = json.loads(raw_text)
    if isinstance(result_json, dict) and "words" in result_json:
        return result_json["words"]
    elif isinstance(result_json, list):
        return result_json
    else:
        raise ValueError("Key 'words' tidak ditemukan dalam respon OpenAI")

def generate_mock_enrichment(batch_words):
    """
    Mock generator untuk testing pipeline tanpa memakan kuota/API key.
    """
    enriched = []
    # Template fallback per POS
    pos_samples = {
        "verb": ("melakukan tindakan", "berhasil melakukan tindakan tertentu", "They decided to {} together.", "Mereka memutuskan untuk {} bersama."),
        "noun": ("benda / hal", "suatu hal, entitas, atau konsep", "This is an important {}.", "Ini adalah {} yang penting."),
        "adjective": ("sifat / keadaan", "menggambarkan kondisi atau ciri khusus", "It looks very {}.", "Itu terlihat sangat {}."),
        "adverb": ("dengan cara tertentu", "menjelaskan bagaimana sesuatu terjadi", "He did it {}.", "Dia melakukannya secara {}."),
        "preposition": ("kata depan penunjuk relasi", "menunjukkan hubungan waktu, tempat, atau arah", "Placed {} the table.", "Diletakkan {} meja."),
        "conjunction": ("kata hubung", "menghubungkan klausa atau kalimat", "We stayed {} it was nice.", "Kami tinggal {} itu menyenangkan."),
    }

    for item in batch_words:
        item_copy = json.loads(json.dumps(item))
        for sense in item_copy["senses"]:
            pos = sense["pos"]
            word = item_copy["clean_word"]
            tmpl = pos_samples.get(pos, ("makna dasar", "definisi umum", f"Example with {word}.", f"Contoh dengan {word}."))
            sense["meaning_id"] = f"arti {word} ({pos})"
            sense["definition_id"] = f"{tmpl[1]} untuk kata {word}"
            sense["example_en"] = tmpl[2].replace("{}", word)
            sense["example_id"] = tmpl[3].replace("{}", word)
        enriched.append(item_copy)
    return enriched

def load_checkpoints():
    os.makedirs(CHECKPOINTS_DIR, exist_ok=True)
    enriched_dict = {}
    if os.path.exists(OUTPUT_FILE):
        try:
            with open(OUTPUT_FILE, "r", encoding="utf-8") as f:
                data = json.load(f)
                for item in data:
                    enriched_dict[item["id"]] = item
        except Exception as e:
            print(f"Warning: Gagal membaca existing {OUTPUT_FILE}: {e}")
            
    # Baca juga file-file checkpoint jika ada yang belum tergabung
    checkpoint_files = [f for f in os.listdir(CHECKPOINTS_DIR) if f.endswith(".json")]
    for cf in checkpoint_files:
        path = os.path.join(CHECKPOINTS_DIR, cf)
        try:
            with open(path, "r", encoding="utf-8") as f:
                batch_data = json.load(f)
                for item in batch_data:
                    enriched_dict[item["id"]] = item
        except Exception as e:
            print(f"Warning: Gagal membaca checkpoint {cf}: {e}")
            
    return enriched_dict

def save_batch_checkpoint(batch_num, start_id, end_id, batch_data):
    os.makedirs(CHECKPOINTS_DIR, exist_ok=True)
    filename = f"batch_{batch_num:04d}_{start_id:04d}_to_{end_id:04d}.json"
    filepath = os.path.join(CHECKPOINTS_DIR, filename)
    with open(filepath, "w", encoding="utf-8") as f:
        json.dump(batch_data, f, ensure_ascii=False, indent=2)

def save_consolidated_output(enriched_dict):
    sorted_items = sorted(enriched_dict.values(), key=lambda x: x["id"])
    with open(OUTPUT_FILE, "w", encoding="utf-8") as f:
        json.dump(sorted_items, f, ensure_ascii=False, indent=2)

def main():
    global INPUT_FILE, OUTPUT_FILE, CHECKPOINTS_DIR

    # Reconfigure output to utf-8 if supported
    if hasattr(sys.stdout, "reconfigure"):
        try:
            sys.stdout.reconfigure(encoding="utf-8")
        except Exception:
            pass

    parser = argparse.ArgumentParser(description="Enrich dataset Oxford 3000 dengan terjemahan dan contoh kalimat.")
    parser.add_argument("--input", type=str, default=None, help=f"Path ke file JSON input ekstraksi (default: {INPUT_FILE}).")
    parser.add_argument("--output", type=str, default=None, help=f"Path ke file JSON output hasil enrich (default: {OUTPUT_FILE}).")
    parser.add_argument("--checkpoint-dir", type=str, default=None, help=f"Direktori checkpoint batch (default: {CHECKPOINTS_DIR}).")
    parser.add_argument("--provider", choices=["auto", "ollama", "gemini", "openai", "groq", "openrouter", "mock"], default="auto",
                        help="Provider AI yang digunakan. Default: auto (otomatis deteksi).")
    parser.add_argument("--model", type=str, default=None, help="Nama model LLM spesifik (misal: qwen2.5:7b, gemma2:2b, llama3.1:8b).")
    parser.add_argument("--ollama-host", type=str, default="http://localhost:11434", help="URL Host Ollama (default: http://localhost:11434).")
    parser.add_argument("--batch-size", type=int, default=20, help="Jumlah kata per batch API call (default: 20).")
    parser.add_argument("--limit", type=int, default=None, help="Batasi jumlah kata yang diproses (untuk pengujian).")
    parser.add_argument("--start-id", type=int, default=1, help="ID kata awal yang diproses (default: 1).")
    parser.add_argument("--delay", type=float, default=1.0, help="Jeda waktu (detik) antar batch call.")
    parser.add_argument("--force", action="store_true", help="Proses ulang meskipun sudah ada di checkpoint.")
    
    args = parser.parse_args()

    if args.input:
        INPUT_FILE = os.path.abspath(args.input) if not os.path.isabs(args.input) else args.input
    if args.output:
        OUTPUT_FILE = os.path.abspath(args.output) if not os.path.isabs(args.output) else args.output
    if args.checkpoint_dir:
        CHECKPOINTS_DIR = os.path.abspath(args.checkpoint_dir) if not os.path.isabs(args.checkpoint_dir) else args.checkpoint_dir
    
    # 1. Tentukan Provider
    provider = args.provider
    if provider == "auto":
        provider = detect_provider()
    print(f"Menggunakan Provider: {provider.upper()}")
    
    # 2. Baca file ekstraksi input
    if not os.path.exists(INPUT_FILE):
        print(f"Error: File input {INPUT_FILE} tidak ditemukan.")
        sys.exit(1)
        
    with open(INPUT_FILE, "r", encoding="utf-8") as f:
        all_words = json.load(f)
        
    print(f"Total kata dalam dataset: {len(all_words)}")
    
    # Filter berdasarkan start-id dan limit jika ada
    words_to_process = [w for w in all_words if w["id"] >= args.start_id]
    if args.limit:
        words_to_process = words_to_process[:args.limit]
        
    # 3. Cek checkpoint
    enriched_dict = load_checkpoints()
    print(f"Kata yang sudah diperkaya di checkpoint sebelumnya: {len(enriched_dict)}")
    
    if not args.force:
        words_to_process = [w for w in words_to_process if w["id"] not in enriched_dict]
        
    print(f"Kata yang akan diproses pada sesi ini: {len(words_to_process)}")
    if not words_to_process:
        print("Semua kata yang diminta sudah selesai diperkaya!")
        return

    # 4. Bagi menjadi batch
    batch_size = args.batch_size
    batches = [words_to_process[i:i + batch_size] for i in range(0, len(words_to_process), batch_size)]
    print(f"Jumlah batch yang akan dijalankan: {len(batches)} (Ukuran per batch: {batch_size})")
    
    # 5. Proses batch
    for batch_idx, batch in enumerate(batches, 1):
        start_id = batch[0]["id"]
        end_id = batch[-1]["id"]
        words_preview = ", ".join([w["clean_word"] for w in batch[:5]])
        if len(batch) > 5:
            words_preview += "..."
        print(f"\n[Batch {batch_idx}/{len(batches)}] Memproses ID {start_id}..{end_id} ({words_preview})")
        
        retries = 3
        success = False
        enriched_batch = None
        
        while retries > 0 and not success:
            try:
                if provider == "mock":
                    enriched_batch = generate_mock_enrichment(batch)
                    success = True
                elif provider == "ollama":
                    model_name = args.model or os.environ.get("OLLAMA_MODEL") or "qwen2.5:7b"
                    host = args.ollama_host or os.environ.get("OLLAMA_HOST") or "http://localhost:11434"
                    enriched_batch = call_ollama(batch, model=model_name, host=host)
                    success = True
                elif provider == "gemini":
                    model_name = args.model or os.environ.get("GEMINI_MODEL") or "gemini-1.5-flash"
                    enriched_batch = call_gemini(batch, model=model_name)
                    success = True
                elif provider == "openai":
                    model_name = args.model or os.environ.get("OPENAI_MODEL") or "gpt-4o-mini"
                    api_key = os.environ.get("OPENAI_API_KEY")
                    enriched_batch = call_openai_compatible(batch, api_key, "https://api.openai.com/v1", model_name)
                    success = True
                elif provider == "groq":
                    model_name = args.model or os.environ.get("GROQ_MODEL") or "llama-3.3-70b-versatile"
                    api_key = os.environ.get("GROQ_API_KEY")
                    enriched_batch = call_openai_compatible(batch, api_key, "https://api.groq.com/openai/v1", model_name)
                    success = True
                elif provider == "openrouter":
                    model_name = args.model or os.environ.get("OPENROUTER_MODEL") or "meta-llama/llama-3.1-8b-instruct"
                    api_key = os.environ.get("OPENROUTER_API_KEY")
                    enriched_batch = call_openai_compatible(batch, api_key, "https://openrouter.ai/api/v1", model_name)
                    success = True
                else:
                    raise ValueError(f"Provider {provider} belum diimplementasikan.")
            except Exception as e:
                retries -= 1
                print(f"  Peringatan: Gagal memproses batch (sisa percobaan: {retries}): {e}")
                if retries > 0:
                    time.sleep(3)
                    
        if success and enriched_batch:
            # Validasi dan simpan ke checkpoint
            save_batch_checkpoint(batch_idx, start_id, end_id, enriched_batch)
            for item in enriched_batch:
                enriched_dict[item["id"]] = item
            save_consolidated_output(enriched_dict)
            print(f"  [BERHASIL] Batch {batch_idx} tersimpan ({len(enriched_batch)} kata). Total diperkaya: {len(enriched_dict)}/{len(all_words)}")
        else:
            print(f"  [GAGAL] Batch {batch_idx} dilewati karena melebihi batas retry.")
            
        if batch_idx < len(batches) and args.delay > 0:
            time.sleep(args.delay)
            
    print("\n==========================================")
    print("PROSES SELESAI!")
    print(f"Total kata yang berhasil diperkaya: {len(enriched_dict)}/{len(all_words)}")
    print(f"File output disimpan di: {OUTPUT_FILE}")
    print("==========================================")

if __name__ == "__main__":
    main()
