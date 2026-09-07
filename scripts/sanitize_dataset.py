"""
Script untuk memvalidasi dan merapikan (sanitasi) dataset oxford_3000_enriched.json.
Memastikan semua 3.000 kata memiliki struktur leksikal standar yang bersih:
- pos
- cefr (A1, A2, B1, B2)
- meaning_id
- definition_id
- example_en
- example_id
"""

import os
import json
import re

BASE_DIR = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
ENRICHED_PATH = os.path.join(BASE_DIR, "data", "oxford_3000_enriched.json")
EXTRACTED_PATH = os.path.join(BASE_DIR, "data", "oxford_3000_extracted.json")

def sanitize():
    with open(EXTRACTED_PATH, "r", encoding="utf-8") as f:
        extracted = {w["id"]: w for w in json.load(f)}

    with open(ENRICHED_PATH, "r", encoding="utf-8") as f:
        enriched = json.load(f)

    cleaned_words = []
    
    for word in sorted(enriched, key=lambda x: x["id"]):
        word_id = word["id"]
        ext_w = extracted.get(word_id, {})
        ext_senses = ext_w.get("senses", [])
        
        clean_entry = {
            "id": word_id,
            "headword": word.get("headword", ext_w.get("headword")),
            "clean_word": word.get("clean_word", ext_w.get("clean_word")),
            "clarification": word.get("clarification", ext_w.get("clarification")),
            "senses": []
        }
        
        for idx, sense in enumerate(word.get("senses", [])):
            # Fallback values from ground truth extracted
            fallback_pos = ext_senses[idx]["pos"] if idx < len(ext_senses) else (ext_senses[0]["pos"] if ext_senses else "noun")
            fallback_cefr = ext_senses[idx]["cefr"] if idx < len(ext_senses) else (ext_senses[0]["cefr"] if ext_senses else "A1")
            
            # Resolve POS
            pos_val = sense.get("pos") or fallback_pos
            
            # Resolve CEFR
            cefr_val = sense.get("cefr")
            if not cefr_val:
                for k, v in sense.items():
                    if any(sub in k.lower() for sub in ["ce", "fr", "level"]):
                        m = re.search(r"\b([A-B][1-2])\b", str(v).upper())
                        if m:
                            cefr_val = m.group(1)
                            break
            if not cefr_val:
                cefr_val = fallback_cefr
                
            # Resolve meaning_id
            meaning_val = sense.get("meaning_id")
            if not meaning_val:
                for k, v in sense.items():
                    if "meaning" in k.lower() or "arti" in k.lower():
                        meaning_val = str(v).strip()
                        break
                        
            # Resolve definition_id
            def_val = sense.get("definition_id")
            if not def_val:
                for k, v in sense.items():
                    if "def" in k.lower() or "penjelasan" in k.lower():
                        def_val = str(v).strip()
                        break
                        
            # Resolve example_en
            ex_en_val = sense.get("example_en")
            if not ex_en_val:
                for k, v in sense.items():
                    if "example" in k.lower() and not any(id_tag in k.lower() for id_tag in ["id", "indo", ","]):
                        ex_en_val = str(v).strip()
                        break
                        
            # Resolve example_id
            ex_id_val = sense.get("example_id")
            if not ex_id_val:
                for k, v in sense.items():
                    if ("example" in k.lower() and any(id_tag in k.lower() for id_tag in ["id", "indo", ","])) or "terjemahan" in k.lower():
                        ex_id_val = str(v).strip()
                        break
                        
            clean_entry["senses"].append({
                "pos": str(pos_val).strip(),
                "cefr": str(cefr_val).strip().upper(),
                "meaning_id": str(meaning_val).strip() if meaning_val else "",
                "definition_id": str(def_val).strip() if def_val else "",
                "example_en": str(ex_en_val).strip() if ex_en_val else "",
                "example_id": str(ex_id_val).strip() if ex_id_val else ""
            })
            
        cleaned_words.append(clean_entry)

    # Simpan kembali format bersih
    with open(ENRICHED_PATH, "w", encoding="utf-8") as f:
        json.dump(cleaned_words, f, ensure_ascii=False, indent=2)

    print(f"Sanitasi sukses! Total {len(cleaned_words)} kata tersimpan dengan format standar leksikal.")

if __name__ == "__main__":
    sanitize()
