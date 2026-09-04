"""
Script untuk mengekstrak 3.000 kata Oxford American dari file PDF
assets/American_Oxford_3000.pdf menjadi format terstruktur JSON dan CSV.
"""

import os
import re
import json
import csv
from pypdf import PdfReader

BASE_DIR = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
PDF_PATH = os.path.join(BASE_DIR, "assets", "American_Oxford_3000.pdf")
OUTPUT_JSON = os.path.join(BASE_DIR, "data", "oxford_3000_extracted.json")
OUTPUT_CSV = os.path.join(BASE_DIR, "data", "oxford_3000_extracted.csv")

KNOWN_MULTI_WORDS = [
    "a, an",
    "according to",
    "all right",
    "have to",
    "ice cream",
    "next to",
    "no one",
    "used to"
]

POS_MAP = {
    "v.": "verb",
    "n.": "noun",
    "noun.": "noun",
    "adj.": "adjective",
    "adv.": "adverb",
    "prep.": "preposition",
    "conj.": "conjunction",
    "det.": "determiner",
    "pron.": "pronoun",
    "modal v.": "modal verb",
    "number": "number",
    "indefinite article": "indefinite article",
    "definite article": "definite article",
    "exclam.": "exclamation",
    "auxiliary v.": "auxiliary verb",
    "infinitive marker": "infinitive marker",
}

def extract_raw_lines_from_pdf(pdf_path: str):
    reader = PdfReader(pdf_path)
    raw_lines = []
    for i, page in enumerate(reader.pages):
        lines = [line.strip() for line in page.extract_text().split("\n") if line.strip()]
        # Skip header lines
        if i == 0:
            lines = lines[3:]
        else:
            lines = lines[1:]
        raw_lines.extend(lines)
    return raw_lines

def merge_continuation_lines(raw_lines):
    cefr_end = re.compile(r"\b(A1|A2|B1|B2)$")
    merged = []
    i = 0
    while i < len(raw_lines):
        curr = raw_lines[i]
        while (curr.endswith(",") or curr.endswith("/") or not cefr_end.search(curr)) and (i + 1 < len(raw_lines)):
            i += 1
            curr = curr + " " + raw_lines[i]
        merged.append(curr)
        i += 1
    return merged

def parse_entry(idx: int, raw_line: str):
    norm = re.sub(r"\s+", " ", raw_line).strip()
    norm = re.sub(r"(\b(?:v|n|adj|adv|prep|conj|det|pron)\.)([A-B][1-2])", r"\1 \2", norm)
    
    headword = None
    grammar_str = None
    clarification = None
    
    # 1. Check known multi-word expressions
    for mw in KNOWN_MULTI_WORDS:
        if norm.startswith(mw + " "):
            headword = mw
            grammar_str = norm[len(mw):].strip()
            break
            
    # 2. Check parenthesized disambiguation, e.g. bank (money)
    if not headword:
        m_paren = re.match(r"^([^\s(]+)\s*\(([^)]+)\)\s*(.*)$", norm)
        if m_paren:
            headword = m_paren.group(1).strip()
            clarification = m_paren.group(2).strip()
            grammar_str = m_paren.group(3).strip()
        else:
            parts = norm.split(" ", 1)
            headword = parts[0]
            grammar_str = parts[1] if len(parts) > 1 else ""

    # Clean word without numeric suffixes (e.g. second1 -> second, lie2 -> lie)
    clean_word = re.sub(r"\d+$", "", headword).strip()
    
    # Parse senses (part of speech and CEFR)
    tokens = re.split(r"([A-B][1-2])", grammar_str)
    senses = []
    j = 0
    while j < len(tokens) - 1:
        raw_pos_chunk = tokens[j].strip(" ,/")
        cefr = tokens[j+1].strip()
        sub_pos_list = [p.strip(" ,/") for p in re.split(r"[,/]", raw_pos_chunk) if p.strip(" ,/")]
        for sp in sub_pos_list:
            mapped_pos = POS_MAP.get(sp, sp)
            senses.append({
                "pos": mapped_pos,
                "cefr": cefr
            })
        j += 2
        
    return {
        "id": idx + 1,
        "headword": headword,
        "clean_word": clean_word,
        "clarification": clarification,
        "raw_text": raw_line,
        "senses": senses
    }

def main():
    if not os.path.exists(PDF_PATH):
        raise FileNotFoundError(f"File PDF tidak ditemukan: {PDF_PATH}")
        
    os.makedirs(os.path.dirname(OUTPUT_JSON), exist_ok=True)
    
    print(f"Reading PDF from: {PDF_PATH}")
    raw_lines = extract_raw_lines_from_pdf(PDF_PATH)
    print(f"Total raw lines: {len(raw_lines)}")
    
    merged_lines = merge_continuation_lines(raw_lines)
    print(f"Total merged entries: {len(merged_lines)}")
    
    entries = []
    cefr_stats = {"A1": 0, "A2": 0, "B1": 0, "B2": 0}
    
    for idx, line in enumerate(merged_lines):
        entry = parse_entry(idx, line)
        entries.append(entry)
        for sense in entry["senses"]:
            cefr = sense["cefr"]
            cefr_stats[cefr] = cefr_stats.get(cefr, 0) + 1
            
    # Save JSON
    with open(OUTPUT_JSON, "w", encoding="utf-8") as f:
        json.dump(entries, f, ensure_ascii=False, indent=2)
    print(f"Successfully saved JSON to: {OUTPUT_JSON}")
    
    # Save CSV for easy inspection / spreadsheet
    with open(OUTPUT_CSV, "w", encoding="utf-8", newline="") as f:
        writer = csv.writer(f)
        writer.writerow(["ID", "Headword", "Clean Word", "Clarification", "Senses (POS:CEFR)", "Raw Text"])
        for e in entries:
            senses_str = "; ".join([f"{s['pos']} ({s['cefr']})" for s in e["senses"]])
            writer.writerow([
                e["id"],
                e["headword"],
                e["clean_word"],
                e["clarification"] or "",
                senses_str,
                e["raw_text"]
            ])
    print(f"Successfully saved CSV to: {OUTPUT_CSV}")
    
    print("\nExtraction Summary:")
    print(f"- Total words: {len(entries)}")
    print(f"- Senses distribution: {cefr_stats}")
    print(f"- Total senses: {sum(cefr_stats.values())}")

if __name__ == "__main__":
    main()
