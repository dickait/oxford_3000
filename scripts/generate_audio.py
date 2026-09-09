"""
Script Generator Audio Offline Oxford 3000 & 5000 (Kosakata + Kalimat Contoh)
Men-generate file audio MP3 berkualitas studio (Microsoft Neural HD)
untuk seluruh kosakata DAN seluruh kalimat contoh bahasa Inggris ke
storage lokal Laravel (storage/app/private/audio/) agar siap diputar instan 0ms tanpa DB.

Mendukung:
- Kosakata (headwords) dan Kalimat Contoh (example_en)
- Aksen US (en-US-JennyNeural) dan UK (en-GB-SoniaNeural)
- Format penamaan file 1-to-1 sinkron dengan AudioProxyController.php
- Eksekusi Asynchronous berkecepatan tinggi (~50-80 audio/detik)
- Resume otomatis & Skip file yang sudah ada (Idempotent)
"""

import os
import sys
import json
import re
import asyncio
import hashlib
import argparse
import edge_tts
from tqdm.asyncio import tqdm_asyncio

BASE_DIR = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OXFORD_3000_FILE = os.path.join(BASE_DIR, "data", "oxford_3000_enriched.json")
OXFORD_5000_FILE = os.path.join(BASE_DIR, "data", "oxford_5000_enriched.json")
OXFORD_C2_FILE = os.path.join(BASE_DIR, "data", "c2_enriched.json")
OUTPUT_AUDIO_DIR = os.path.join(BASE_DIR, "storage", "app", "private", "audio")

VOICES = {
    "us": "en-US-JennyNeural",
    "uk": "en-GB-SoniaNeural"
}

def get_audio_filename(text: str, accent: str) -> str:
    """
    Menghasilkan nama file yang 100% identik dengan algoritma sanitasi di AudioProxyController.php
    """
    text_clean = text.lower().strip()
    clean_text = re.sub(r"[^a-z0-9_\-]", "_", text_clean)
    if len(clean_text) > 40:
        prefix = clean_text[:40]
        h = hashlib.md5(text_clean.encode("utf-8")).hexdigest()
        return f"{accent}_{prefix}_{h}.mp3"
    else:
        return f"{accent}_{clean_text}.mp3"

def collect_items(dataset_choice="all", type_choice="all"):
    words_set = set()
    sentences_set = set()
    
    files_to_read = []
    if dataset_choice in ["3000", "all"]:
        if os.path.exists(OXFORD_3000_FILE):
            files_to_read.append(OXFORD_3000_FILE)
        elif os.path.exists(os.path.join(BASE_DIR, "data", "oxford_3000_extracted.json")):
            files_to_read.append(os.path.join(BASE_DIR, "data", "oxford_3000_extracted.json"))
            
    if dataset_choice in ["5000", "all"]:
        if os.path.exists(OXFORD_5000_FILE):
            files_to_read.append(OXFORD_5000_FILE)
        elif os.path.exists(os.path.join(BASE_DIR, "data", "oxford_5000_extracted.json")):
            files_to_read.append(os.path.join(BASE_DIR, "data", "oxford_5000_extracted.json"))

    if dataset_choice in ["c2", "all"]:
        if os.path.exists(OXFORD_C2_FILE):
            files_to_read.append(OXFORD_C2_FILE)
        elif os.path.exists(os.path.join(BASE_DIR, "data", "c2_extracted.json")):
            files_to_read.append(os.path.join(BASE_DIR, "data", "c2_extracted.json"))
            
    for fpath in files_to_read:
        try:
            with open(fpath, "r", encoding="utf-8") as f:
                data = json.load(f)
                for item in data:
                    w = item.get("clean_word") or item.get("headword")
                    if w and w.strip():
                        words_set.add(w.strip())
                    for s in item.get("senses", []):
                        ex = s.get("example_en")
                        if ex and ex.strip():
                            sentences_set.add(ex.strip())
        except Exception as e:
            print(f"Warning: Gagal membaca {fpath}: {e}")
            
    if type_choice == "words":
        selected = words_set
    elif type_choice == "sentences":
        selected = sentences_set
    else:
        selected = words_set.union(sentences_set)
        
    return sorted(list(selected)), len(words_set), len(sentences_set)

async def generate_single_audio(semaphore, text, accent, voice_name, output_dir, retries=3):
    filename = get_audio_filename(text, accent)
    filepath = os.path.join(output_dir, filename)
    
    # Lewatkan jika file sudah ada dan ukurannya valid (> 500 bytes)
    if os.path.exists(filepath) and os.path.getsize(filepath) > 500:
        return "skipped"
        
    async with semaphore:
        for attempt in range(retries):
            try:
                communicate = edge_tts.Communicate(text, voice_name)
                await asyncio.wait_for(communicate.save(filepath), timeout=15.0)
                if os.path.exists(filepath) and os.path.getsize(filepath) > 500:
                    return "generated"
            except Exception as e:
                if os.path.exists(filepath) and os.path.getsize(filepath) <= 500:
                    try:
                        os.remove(filepath)
                    except OSError:
                        pass
                if attempt == retries - 1:
                    return f"failed: {e}"
                await asyncio.sleep(1.0 * (attempt + 1))
        return "failed"

async def run_batch_generation(items, accents, concurrency=25):
    os.makedirs(OUTPUT_AUDIO_DIR, exist_ok=True)
    semaphore = asyncio.Semaphore(concurrency)
    
    tasks = []
    task_metadata = []
    
    for text in items:
        for accent in accents:
            voice_name = VOICES[accent]
            task = generate_single_audio(semaphore, text, accent, voice_name, OUTPUT_AUDIO_DIR)
            tasks.append(task)
            task_metadata.append((text, accent))
            
    print(f"\nMemulai proses generate {len(tasks)} file audio MP3 (Konkurensi: {concurrency})...", flush=True)
    
    results = await tqdm_asyncio.gather(*tasks, desc="Generating Audio MP3")
    
    generated_count = sum(1 for r in results if r == "generated")
    skipped_count = sum(1 for r in results if r == "skipped")
    failed_count = sum(1 for r in results if str(r).startswith("failed"))
    
    print("\n==========================================", flush=True)
    print("HASIL GENERASI AUDIO:", flush=True)
    print(f"  ✓ Berhasil di-generate : {generated_count}", flush=True)
    print(f"  ⏭ Dilewati (Sudah ada) : {skipped_count}", flush=True)
    print(f"  ❌ Gagal               : {failed_count}", flush=True)
    print(f"  📁 Folder Penyimpanan  : {OUTPUT_AUDIO_DIR}", flush=True)
    print("==========================================", flush=True)

def main():
    if hasattr(sys.stdout, "reconfigure"):
        try:
            sys.stdout.reconfigure(encoding="utf-8")
        except Exception:
            pass

    parser = argparse.ArgumentParser(description="Generate offline audio pronunciation files for Oxford vocabulary and example sentences.")
    parser.add_argument("--dataset", choices=["3000", "5000", "c2", "all"], default="all",
                        help="Pilih dataset: '3000' (Oxford 3000), '5000' (Oxford 5000), 'c2' (Oxford C2), atau 'all' (semua). Default: all.")
    parser.add_argument("--type", choices=["words", "sentences", "all"], default="all",
                        help="Pilih tipe konten: 'words' (kata saja), 'sentences' (kalimat contoh saja), atau 'all' (keduanya). Default: all.")
    parser.add_argument("--accent", choices=["us", "uk", "both"], default="both",
                        help="Pilih aksen: 'us', 'uk', atau 'both'. Default: both.")
    parser.add_argument("--concurrency", type=int, default=25,
                        help="Jumlah koneksi paralel asynchronous (default: 25).")
    parser.add_argument("--limit", type=int, default=None,
                        help="Batasi jumlah teks yang diproses (untuk testing).")
                        
    args = parser.parse_args()
    
    accents = ["us", "uk"] if args.accent == "both" else [args.accent]
    
    print(f"Mengumpulkan daftar konten audio (Dataset: {args.dataset}, Tipe: {args.type})...", flush=True)
    items, total_words, total_sentences = collect_items(args.dataset, args.type)
    print(f"Total dataset: {total_words} kata kosakata dan {total_sentences} kalimat contoh", flush=True)
    print(f"Total target yang akan diproses: {len(items)} teks unik", flush=True)
    
    if args.limit:
        items = items[:args.limit]
        print(f"Dibatasi untuk pengujian: {len(items)} teks", flush=True)
        
    if not items:
        print("Tidak ada konten yang ditemukan untuk diproses!", flush=True)
        return
        
    asyncio.run(run_batch_generation(items, accents, concurrency=args.concurrency))

if __name__ == "__main__":
    main()
