"""
Script Batch Enrichment Kosakata Oxford 3000 & 5000
Menambahkan arti Indonesia, definisi singkat, contoh kalimat (EN + ID),
serta opsi transkripsi fonetik (IPA & cara baca Indonesia).

Mendukung:
- Oxford 3000 (--dataset 3000) dan Oxford 5000 (--dataset 5000)
- Opsi fonetik langsung (--with-phonetics)
- Ollama lokal (qwen3:8b) dengan think=False untuk kecepatan maksimal
- Cloud providers (Gemini, OpenAI, Groq, OpenRouter)
- Checkpointing otomatis per batch agar bisa di-resume kapan saja
"""

import os
import sys
import json
import time
import argparse
import requests
from dotenv import load_dotenv

BASE_DIR = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
load_dotenv(os.path.join(BASE_DIR, ".env"))

SYSTEM_PROMPT_STANDARD = """Anda adalah ahli leksikografi dwibahasa (Inggris - Indonesia).
Tugas Anda adalah memperkaya data kosakata Oxford untuk aplikasi pembelajaran kosakata bagi pengguna Indonesia.

Untuk setiap kata dan setiap 'sense' (part of speech dan tingkat CEFR), berikan:
1. meaning_id: Terjemahan kata yang paling umum, alami, dan akurat dalam bahasa Indonesia baku (pisahkan dengan koma jika ada 2-3 padanan kata yang lazim).
   PENTING: Gunakan kosakata bahasa Indonesia yang benar dan wajar. JANGAN membuat kata serapan buatan seperti mencampur imbuhan me- dengan kata Inggris (contoh salah: 'mengabandon' -> salah! yang benar: 'meninggalkan, menelantarkan').
2. definition_id: Penjelasan atau definisi ringkas dalam bahasa Indonesia yang mudah dipahami pembelajar sesuai konteks dan part of speech kata tersebut.
3. example_en: Satu contoh kalimat bahasa Inggris yang alami, ringkas, dan relevan dengan part of speech serta tingkat CEFR tersebut.
4. example_id: Terjemahan bahasa Indonesia yang wajar dan akurat dari kalimat contoh tersebut.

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

SYSTEM_PROMPT_WITH_PHONETICS = """Anda adalah ahli leksikografi dwibahasa (Inggris - Indonesia) dan fonetik Oxford.
Tugas Anda adalah memperkaya data kosakata Oxford untuk aplikasi pembelajaran kosakata bagi pengguna Indonesia.

Untuk setiap kata:
- ipa: Transkripsi fonetik IPA (International Phonetic Alphabet) standar Oxford (General American / British), diapit tanda slash (/.../). Perhatikan huruf bisu dan vokal (contoh: 'absorb' -> /əbˈzɔːrb/, 'chaos' -> /ˈkeɪɑːs/).
- pronunciation_id: Panduan cara baca fonetik praktis yang mudah dibaca oleh lidah orang Indonesia (contoh: 'absorb' -> 'eb-zorb', 'chaos' -> 'ke-os', 'knight' -> 'nait').

Untuk setiap 'sense' (part of speech dan tingkat CEFR), berikan:
1. meaning_id: Terjemahan kata yang paling umum, alami, dan akurat dalam bahasa Indonesia baku (pisahkan koma jika ada 2-3 padanan kata yang lazim). JANGAN membuat kata serapan buatan dengan imbuhan me- (contoh: 'mengabandon' -> salah!).
2. definition_id: Penjelasan ringkas dalam bahasa Indonesia sesuai konteks dan part of speech.
3. example_en: Satu contoh kalimat bahasa Inggris yang alami, ringkas, dan relevan.
4. example_id: Terjemahan bahasa Indonesia yang wajar dan akurat dari kalimat contoh tersebut.

Output WAJIB berupa JSON valid dengan format:
{
  "words": [
    {
      "id": 1,
      "headword": "absorb",
      "clean_word": "absorb",
      "clarification": null,
      "ipa": "/əbˈzɔːrb/",
      "pronunciation_id": "eb-zorb",
      "senses": [
        {
          "pos": "verb",
          "cefr": "B2",
          "meaning_id": "menyerap",
          "definition_id": "mengambil atau menyerap zat, cairan, atau informasi",
          "example_en": "Plants absorb water from the soil.",
          "example_id": "Tumbuhan menyerap air dari dalam tanah."
        }
      ]
    }
  ]
}
Pastikan ID, headword, clean_word, dan clarification tetap sama persis dengan input.
"""

def detect_provider():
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

def call_ollama(batch_words, model="qwen3:8b", host="http://localhost:11434", system_prompt=SYSTEM_PROMPT_STANDARD):
    url = f"{host}/api/chat"
    user_content = f"Input kosakata yang harus diperkaya:\n{json.dumps(batch_words, ensure_ascii=False, indent=2)}"
    
    payload = {
        "model": model,
        "messages": [
            {"role": "system", "content": system_prompt},
            {"role": "user", "content": user_content}
        ],
        "format": "json",
        "think": False,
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

def call_gemini(batch_words, model="gemini-1.5-flash", api_key=None, system_prompt=SYSTEM_PROMPT_STANDARD):
    api_key = api_key or os.environ.get("GEMINI_API_KEY") or os.environ.get("GOOGLE_API_KEY")
    if not api_key:
        raise ValueError("GEMINI_API_KEY tidak ditemukan di environment atau .env")
    
    url = f"https://generativelanguage.googleapis.com/v1beta/models/{model}:generateContent?key={api_key}"
    user_content = f"Input kosakata yang harus diperkaya:\n{json.dumps(batch_words, ensure_ascii=False, indent=2)}"
    
    payload = {
        "systemInstruction": {
            "parts": [{"text": system_prompt}]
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

def call_openai_compatible(batch_words, api_key, base_url, model, system_prompt=SYSTEM_PROMPT_STANDARD):
    user_content = f"Input kosakata yang harus diperkaya:\n{json.dumps(batch_words, ensure_ascii=False, indent=2)}"
    
    headers = {
        "Authorization": f"Bearer {api_key}",
        "Content-Type": "application/json"
    }
    
    payload = {
        "model": model,
        "messages": [
            {"role": "system", "content": system_prompt},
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

def generate_mock_enrichment(batch_words, with_phonetics=False):
    enriched = []
    for item in batch_words:
        item_copy = json.loads(json.dumps(item))
        if with_phonetics:
            item_copy["ipa"] = f"/{item_copy['clean_word']}/"
            item_copy["pronunciation_id"] = item_copy["clean_word"]
        for sense in item_copy["senses"]:
            pos = sense["pos"]
            word = item_copy["clean_word"]
            sense["meaning_id"] = f"arti {word} ({pos})"
            sense["definition_id"] = f"definisi leksikal untuk kata {word}"
            sense["example_en"] = f"This is an example sentence for {word}."
            sense["example_id"] = f"Ini adalah contoh kalimat untuk {word}."
        enriched.append(item_copy)
    return enriched

def load_checkpoints(checkpoints_dir, output_file):
    os.makedirs(checkpoints_dir, exist_ok=True)
    enriched_dict = {}
    if os.path.exists(output_file):
        try:
            with open(output_file, "r", encoding="utf-8") as f:
                data = json.load(f)
                for item in data:
                    try:
                        item_id = int(item["id"])
                        item["id"] = item_id
                    except (ValueError, TypeError):
                        item_id = item["id"]
                    enriched_dict[item_id] = item
        except Exception as e:
            print(f"Warning: Gagal membaca existing {output_file}: {e}")
            
    checkpoint_files = [f for f in os.listdir(checkpoints_dir) if f.endswith(".json")]
    for cf in checkpoint_files:
        path = os.path.join(checkpoints_dir, cf)
        try:
            with open(path, "r", encoding="utf-8") as f:
                batch_data = json.load(f)
                for item in batch_data:
                    try:
                        item_id = int(item["id"])
                        item["id"] = item_id
                    except (ValueError, TypeError):
                        item_id = item["id"]
                    enriched_dict[item_id] = item
        except Exception as e:
            print(f"Warning: Gagal membaca checkpoint {cf}: {e}")
            
    return enriched_dict

def save_batch_checkpoint(checkpoints_dir, batch_num, start_id, end_id, batch_data):
    os.makedirs(checkpoints_dir, exist_ok=True)
    for item in batch_data:
        try:
            item["id"] = int(item["id"])
        except (ValueError, TypeError):
            pass
    filename = f"batch_{batch_num:04d}_{start_id:04d}_to_{end_id:04d}.json"
    filepath = os.path.join(checkpoints_dir, filename)
    with open(filepath, "w", encoding="utf-8") as f:
        json.dump(batch_data, f, ensure_ascii=False, indent=2)

def save_consolidated_output(output_file, enriched_dict):
    def sort_key(x):
        try:
            return int(x.get("id", 0))
        except (ValueError, TypeError):
            return 999999
    sorted_items = sorted(enriched_dict.values(), key=sort_key)
    with open(output_file, "w", encoding="utf-8") as f:
        json.dump(sorted_items, f, ensure_ascii=False, indent=2)

def main():
    if hasattr(sys.stdout, "reconfigure"):
        try:
            sys.stdout.reconfigure(encoding="utf-8")
        except Exception:
            pass

    parser = argparse.ArgumentParser(description="Enrich dataset Oxford 3000 / 5000 dengan terjemahan dan contoh kalimat.")
    parser.add_argument("--dataset", choices=["3000", "5000"], default="3000",
                        help="Pilih dataset target: '3000' (Oxford 3000) atau '5000' (Oxford 5000). Default: 3000.")
    parser.add_argument("--input", type=str, default=None, help="File input custom (opsional).")
    parser.add_argument("--output", type=str, default=None, help="File output custom (opsional).")
    parser.add_argument("--checkpoints-dir", type=str, default=None, help="Folder checkpoint custom (opsional).")
    parser.add_argument("--with-phonetics", action="store_true", help="Sertakan sekaligus IPA dan pronunciation_id cara baca Indonesia.")
    parser.add_argument("--provider", choices=["auto", "ollama", "gemini", "openai", "groq", "openrouter", "mock"], default="auto",
                        help="Provider AI yang digunakan. Default: auto (otomatis deteksi).")
    parser.add_argument("--model", type=str, default=None, help="Nama model LLM spesifik (misal: qwen3:8b).")
    parser.add_argument("--ollama-host", type=str, default="http://localhost:11434", help="URL Host Ollama (default: http://localhost:11434).")
    parser.add_argument("--batch-size", type=int, default=15, help="Jumlah kata per batch (default: 15).")
    parser.add_argument("--limit", type=int, default=None, help="Batasi jumlah kata yang diproses (untuk testing).")
    parser.add_argument("--start-id", type=int, default=1, help="ID kata awal yang diproses (default: 1).")
    parser.add_argument("--delay", type=float, default=0.5, help="Jeda waktu (detik) antar batch call.")
    parser.add_argument("--force", action="store_true", help="Proses ulang meskipun sudah ada di checkpoint.")
    
    args = parser.parse_args()
    
    # 1. Resolusi File Input, Output, dan Checkpoints
    if args.dataset == "5000":
        input_file = args.input or os.path.join(BASE_DIR, "data", "oxford_5000_extracted.json")
        output_file = args.output or os.path.join(BASE_DIR, "data", "oxford_5000_enriched.json")
        checkpoints_dir = args.checkpoints_dir or os.path.join(BASE_DIR, "data", "checkpoints_5000")
    else:
        input_file = args.input or os.path.join(BASE_DIR, "data", "oxford_3000_extracted.json")
        output_file = args.output or os.path.join(BASE_DIR, "data", "oxford_3000_enriched.json")
        checkpoints_dir = args.checkpoints_dir or os.path.join(BASE_DIR, "data", "checkpoints")

    # 2. Tentukan Provider & System Prompt
    provider = args.provider
    if provider == "auto":
        provider = detect_provider()
        
    system_prompt = SYSTEM_PROMPT_WITH_PHONETICS if args.with_phonetics else SYSTEM_PROMPT_STANDARD
    
    print(f"Target Dataset: Oxford {args.dataset}", flush=True)
    print(f"File Input: {input_file}", flush=True)
    print(f"File Output: {output_file}", flush=True)
    print(f"Folder Checkpoint: {checkpoints_dir}", flush=True)
    print(f"Fitur Fonetik: {'AKTIF (IPA + cara baca)' if args.with_phonetics else 'Non-aktif'}", flush=True)
    print(f"Provider AI: {provider.upper()}", flush=True)
    
    if not os.path.exists(input_file):
        print(f"Error: File input {input_file} tidak ditemukan!", flush=True)
        sys.exit(1)
        
    with open(input_file, "r", encoding="utf-8") as f:
        all_words = json.load(f)
        
    print(f"Total kata dalam dataset: {len(all_words)}", flush=True)
    
    words_to_process = [w for w in all_words if w["id"] >= args.start_id]
    enriched_dict = load_checkpoints(checkpoints_dir, output_file)
    print(f"Kata yang sudah diperkaya di checkpoint sebelumnya: {len(enriched_dict)}", flush=True)
    
    if not args.force:
        words_to_process = [w for w in words_to_process if w["id"] not in enriched_dict]
        
    if args.limit:
        words_to_process = words_to_process[:args.limit]
        
    print(f"Kata yang akan diproses pada sesi ini: {len(words_to_process)}", flush=True)
    if not words_to_process:
        print("Semua kata yang diminta sudah selesai diperkaya!", flush=True)
        return

    batch_size = args.batch_size
    batches = [words_to_process[i:i + batch_size] for i in range(0, len(words_to_process), batch_size)]
    print(f"Jumlah batch yang akan dijalankan: {len(batches)} (Ukuran per batch: {batch_size})", flush=True)
    
    for batch_idx, batch in enumerate(batches, 1):
        start_id = batch[0]["id"]
        end_id = batch[-1]["id"]
        words_preview = ", ".join([w["clean_word"] for w in batch[:5]])
        if len(batch) > 5:
            words_preview += "..."
        print(f"\n[Batch {batch_idx}/{len(batches)}] Memproses ID {start_id}..{end_id} ({words_preview})", flush=True)
        
        retries = 3
        success = False
        enriched_batch = None
        
        while retries > 0 and not success:
            try:
                if provider == "mock":
                    enriched_batch = generate_mock_enrichment(batch, with_phonetics=args.with_phonetics)
                    success = True
                elif provider == "ollama":
                    model_name = args.model or os.environ.get("OLLAMA_MODEL") or "qwen3:8b"
                    host = args.ollama_host or os.environ.get("OLLAMA_HOST") or "http://localhost:11434"
                    enriched_batch = call_ollama(batch, model=model_name, host=host, system_prompt=system_prompt)
                    success = True
                elif provider == "gemini":
                    model_name = args.model or os.environ.get("GEMINI_MODEL") or "gemini-1.5-flash"
                    enriched_batch = call_gemini(batch, model=model_name, system_prompt=system_prompt)
                    success = True
                elif provider == "openai":
                    model_name = args.model or os.environ.get("OPENAI_MODEL") or "gpt-4o-mini"
                    api_key = os.environ.get("OPENAI_API_KEY")
                    enriched_batch = call_openai_compatible(batch, api_key, "https://api.openai.com/v1", model_name, system_prompt=system_prompt)
                    success = True
                elif provider == "groq":
                    model_name = args.model or os.environ.get("GROQ_MODEL") or "llama-3.3-70b-versatile"
                    api_key = os.environ.get("GROQ_API_KEY")
                    enriched_batch = call_openai_compatible(batch, api_key, "https://api.groq.com/openai/v1", model_name, system_prompt=system_prompt)
                    success = True
                elif provider == "openrouter":
                    model_name = args.model or os.environ.get("OPENROUTER_MODEL") or "meta-llama/llama-3.1-8b-instruct"
                    api_key = os.environ.get("OPENROUTER_API_KEY")
                    enriched_batch = call_openai_compatible(batch, api_key, "https://openrouter.ai/api/v1", model_name, system_prompt=system_prompt)
                    success = True
                else:
                    raise ValueError(f"Provider {provider} belum diimplementasikan.")
            except Exception as e:
                retries -= 1
                print(f"  Peringatan: Gagal memproses batch (sisa percobaan: {retries}): {e}", flush=True)
                if retries > 0:
                    time.sleep(3)
                    
        if success and enriched_batch:
            for item in enriched_batch:
                try:
                    item["id"] = int(item["id"])
                except (ValueError, TypeError):
                    pass
            save_batch_checkpoint(checkpoints_dir, batch_idx, start_id, end_id, enriched_batch)
            for item in enriched_batch:
                enriched_dict[item["id"]] = item
            save_consolidated_output(output_file, enriched_dict)
            print(f"  [BERHASIL] Batch {batch_idx} tersimpan ({len(enriched_batch)} kata). Total diperkaya: {len(enriched_dict)}/{len(all_words)}", flush=True)
        else:
            print(f"  [GAGAL] Batch {batch_idx} dilewati karena melebihi batas retry.", flush=True)
            
        if batch_idx < len(batches) and args.delay > 0:
            time.sleep(args.delay)
            
    print("\n==========================================", flush=True)
    print("PROSES SELESAI!", flush=True)
    print(f"Total kata yang berhasil diperkaya: {len(enriched_dict)}/{len(all_words)}", flush=True)
    print(f"File output disimpan di: {output_file}", flush=True)
    print("==========================================", flush=True)

if __name__ == "__main__":
    main()
