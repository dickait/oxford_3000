"""
Script Ekstraksi Kosakata CEFR C2 dari data/C2_reference.txt
Membersihkan format mentah (.txt), memisahkan tab, membersihkan prefix 'to',
menghilangkan baris header alfabet & iklan web, serta memetakan Part of Speech.

Output:
- data/c2_extracted.json (Kompatibel penuh dengan scripts/enrich_vocabulary.py)
- data/c2_extracted.csv
"""

import os
import re
import json
import csv

BASE_DIR = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
INPUT_FILE = os.path.join(BASE_DIR, "data", "C2_reference.txt")
OUTPUT_JSON = os.path.join(BASE_DIR, "data", "c2_extracted.json")
OUTPUT_CSV = os.path.join(BASE_DIR, "data", "c2_extracted.csv")

POS_MAP = {
    "n": "noun",
    "v": "verb",
    "adj": "adjective",
    "adv": "adverb",
    "conj": "conjunction",
    "idiom": "idiom",
    "phr v": "phrasal verb",
}

def extract_c2_entries(input_path: str):
    with open(input_path, "r", encoding="utf-8") as f:
        content = f.read()

    # 1. Pisahkan baris dan pisahkan tab (\t) menjadi baris terpisah
    raw_items = []
    for line in content.splitlines():
        for chunk in line.split("\t"):
            cleaned = chunk.strip()
            if cleaned:
                raw_items.append(cleaned)

    # 2. Regex untuk mendeteksi entri kosakata valid dengan penanda POS
    pos_detector = re.compile(r"\((adj|n|v|adv|conj|idiom|phr v|adj / n|n / adj)\)")
    
    entries = []
    excluded = []

    for item in raw_items:
        if not pos_detector.search(item):
            excluded.append(item)
            continue

        clarification = None
        work_item = item

        # Tangani flag tambahan seperti (US specific)
        if "(US specific)" in work_item:
            clarification = "US specific"
            work_item = work_item.replace("(US specific)", "").strip()

        headword = None
        senses = []

        # Kasus A: Entri ganda dipisahkan slash, contoh: censure (n) / to censure (v)
        if " / to " in work_item or " / " in work_item and "(" in work_item.split(" / ")[0] and "(" in work_item.split(" / ")[1]:
            parts = work_item.split(" / ")
            for p in parts:
                p = p.strip()
                m = re.match(r"^(?:to\s+)?(.*?)\s*\(([^)]+)\)$", p)
                if m:
                    hw = m.group(1).strip()
                    if not headword:
                        headword = hw
                    pos_str = m.group(2).strip()
                    for sp in pos_str.split(" / "):
                        mapped_pos = POS_MAP.get(sp.strip(), sp.strip())
                        senses.append({"pos": mapped_pos, "cefr": "C2"})
        else:
            # Kasus B: Standar atau POS ganda dalam kurung, contoh: mortal (adj / n) atau to abate (v)
            m = re.match(r"^(?:to\s+)?(.*?)\s*\(([^)]+)\)$", work_item)
            if m:
                headword = m.group(1).strip()
                pos_str = m.group(2).strip()
                for sp in pos_str.split(" / "):
                    mapped_pos = POS_MAP.get(sp.strip(), sp.strip())
                    senses.append({"pos": mapped_pos, "cefr": "C2"})
            else:
                print(f"[WARN] Gagal parse entri: {item}")
                continue

        clean_word = re.sub(r"\d+$", "", headword).strip()

        # Format grammar string untuk CSV
        grammar_parts = [f"{s['pos']} (C2)" for s in senses]
        grammar_str = "; ".join(grammar_parts)

        entries.append({
            "headword": headword,
            "clean_word": clean_word,
            "clarification": clarification,
            "senses": senses,
            "raw": item,
            "grammar_str": grammar_str,
        })

    return entries, excluded

def save_outputs(entries, json_path: str, csv_path: str):
    # Simpan JSON
    json_data = []
    for idx, e in enumerate(entries, 1):
        json_data.append({
            "id": idx,
            "headword": e["headword"],
            "clean_word": e["clean_word"],
            "clarification": e["clarification"],
            "senses": e["senses"]
        })

    with open(json_path, "w", encoding="utf-8") as f:
        json.dump(json_data, f, ensure_ascii=False, indent=2)

    # Simpan CSV
    with open(csv_path, "w", encoding="utf-8", newline="") as f:
        writer = csv.writer(f)
        writer.writerow(["id", "headword", "clean_word", "clarification", "senses_summary", "raw_entry"])
        for idx, e in enumerate(entries, 1):
            writer.writerow([
                idx,
                e["headword"],
                e["clean_word"],
                e["clarification"] or "",
                e["grammar_str"],
                e["raw"]
            ])

if __name__ == "__main__":
    print(f"Mengekstrak data dari: {INPUT_FILE}")
    entries, excluded = extract_c2_entries(INPUT_FILE)
    print(f"Total entri C2 valid berhasil diekstrak: {len(entries)}")
    print(f"Total baris non-kata yang diabaikan (header/iklan): {len(excluded)}")

    save_outputs(entries, OUTPUT_JSON, OUTPUT_CSV)
    print(f"Disimpan ke JSON: {OUTPUT_JSON}")
    print(f"Disimpan ke CSV: {OUTPUT_CSV}")
