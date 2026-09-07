"""
Script untuk mengekstrak 2.000 kata tambahan Oxford 5000 (level B2 - C1)
dari assets/The_Oxford_5000_by_CEFR_level.pdf menjadi format terstruktur JSON dan CSV.
"""

import os
import re
import json
import csv
from pypdf import PdfReader

BASE_DIR = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
PDF_PATH = os.path.join(BASE_DIR, "assets", "The_Oxford_5000_by_CEFR_level.pdf")
OUTPUT_JSON = os.path.join(BASE_DIR, "data", "oxford_5000_extracted.json")
OUTPUT_CSV = os.path.join(BASE_DIR, "data", "oxford_5000_extracted.csv")

POS_MAP = {
    "v.": "verb",
    "v": "verb",
    "n.": "noun",
    "n": "noun",
    "adj.": "adjective",
    "adj": "adjective",
    "adv.": "adverb",
    "adv": "adverb",
    "prep.": "preposition",
    "prep": "preposition",
    "conj.": "conjunction",
    "conj": "conjunction",
    "det.": "determiner",
    "det": "determiner",
    "pron.": "pronoun",
    "pron": "pronoun",
    "number": "number",
}

HEADER_PATTERNS = [
    "Oxford University Press",
    "The Oxford 5000",
    "expanded core word list",
    "which are listed here",
]

def extract_oxford_5000(pdf_path: str):
    reader = PdfReader(pdf_path)
    current_cefr = None
    entries = []
    entry_id = 1
    
    for page_idx, page in enumerate(reader.pages):
        raw_lines = [l.strip() for l in page.extract_text().split("\n") if l.strip()]
        for l in raw_lines:
            if any(h in l for h in HEADER_PATTERNS):
                continue
            if l in ["B2", "C1"]:
                current_cefr = l
                continue
                
            norm = re.sub(r"\s+", " ", l).strip()
            norm = norm.replace("adj./adv.", "adj., adv.")
            norm = re.sub(r"\s*,\s*", ", ", norm)
            
            # Pattern: <headword_part> <pos_part>
            # pos_part: e.g. "v.", "n., v.", "adj., adv.", "number"
            m = re.match(
                r"^(.*?)\s+((?:(?:v|n|adj|adv|prep|conj|det|pron|number)\.?)(?:\s*,\s*(?:v|n|adj|adv|prep|conj|det|pron|number)\.?)*)$",
                norm
            )
            if not m:
                print(f"Warning: Format baris tidak dikenal pada halaman {page_idx + 1}: {repr(l)}")
                continue
                
            hw_part = m.group(1).strip()
            pos_part = m.group(2).strip()
            
            # Disambiguation check: e.g. counter (argue against)
            clarification = None
            m_paren = re.match(r"^([^\s(]+)\s*\(([^)]+)\)$", hw_part)
            if m_paren:
                headword = m_paren.group(1).strip()
                clarification = m_paren.group(2).strip()
            else:
                headword = hw_part
                
            clean_word = re.sub(r"\d+$", "", headword).strip()
            
            senses = []
            for p in pos_part.split(","):
                p_clean = p.strip()
                mapped_pos = POS_MAP.get(p_clean, p_clean)
                senses.append({
                    "pos": mapped_pos,
                    "cefr": current_cefr
                })
                
            entries.append({
                "id": entry_id,
                "headword": headword,
                "clean_word": clean_word,
                "clarification": clarification,
                "raw_text": l,
                "senses": senses
            })
            entry_id += 1
            
    return entries

def main():
    if not os.path.exists(PDF_PATH):
        raise FileNotFoundError(f"File PDF tidak ditemukan: {PDF_PATH}")
        
    os.makedirs(os.path.dirname(OUTPUT_JSON), exist_ok=True)
    
    print(f"Mengekstrak Oxford 5000 dari: {PDF_PATH}")
    entries = extract_oxford_5000(PDF_PATH)
    print(f"Total entri yang berhasil diekstrak: {len(entries)}")
    
    # Statistik CEFR & Senses
    cefr_counts = {}
    total_senses = 0
    for e in entries:
        for s in e["senses"]:
            c = s["cefr"]
            cefr_counts[c] = cefr_counts.get(c, 0) + 1
            total_senses += 1
            
    print(f"Total Senses Leksikal: {total_senses}")
    print(f"Distribusi CEFR Senses: {cefr_counts}")
    
    # Simpan ke JSON
    with open(OUTPUT_JSON, "w", encoding="utf-8") as f:
        json.dump(entries, f, ensure_ascii=False, indent=2)
    print(f"Hasil JSON disimpan di: {OUTPUT_JSON}")
    
    # Simpan ke CSV
    with open(OUTPUT_CSV, "w", encoding="utf-8", newline="") as f:
        writer = csv.writer(f)
        writer.writerow(["ID", "Headword", "Clean Word", "Clarification", "Senses (POS:CEFR)", "Raw Text"])
        for e in entries:
            senses_str = "; ".join([f"{s['pos']} ({s['cefr']})" for s in e["senses"]])
            writer.writerow([e["id"], e["headword"], e["clean_word"], e["clarification"] or "", senses_str, e["raw_text"]])
    print(f"Hasil CSV disimpan di: {OUTPUT_CSV}")
    print("Ekstraksi Oxford 5000 Selesai 100%!")

if __name__ == "__main__":
    main()
