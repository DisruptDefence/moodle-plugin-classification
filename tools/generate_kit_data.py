#!/usr/bin/env python3
"""Writes data/kit.json for local_classification FROM app-skeleton-kit (the single source of labels, levels,
colours, policies and popover words). Never edit data/kit.json by hand.

    <kit>/.venv/bin/python tools/generate_kit_data.py            # write
    <kit>/.venv/bin/python tools/generate_kit_data.py --check    # exit 1 when data/kit.json is stale

KIT=/path/to/app-skeleton-kit overrides the default location. The kit is only read.
"""
import json
import os
import re
import sys
from pathlib import Path

sys.dont_write_bytecode = True  # nothing is written into the kit
KIT = Path(os.environ.get("KIT", "/home/netrunner/products/app-skeleton-kit"))
OUT = Path(__file__).resolve().parent.parent / "data" / "kit.json"
sys.path.insert(0, str(KIT / "src"))

from skeleton import classification as C  # noqa: E402
from skeleton import nation_profile as N  # noqa: E402


def ts_block(text: str, start: str) -> str:
    """The body of the object literal that follows ``start``."""
    at = text.index(start)
    at = text.index("= {", at) + 3
    return text[at:text.index("\n};", at)]


def ts_map(text: str, start: str) -> dict:
    body = re.sub(r"//[^\n]*", "", ts_block(text, start))
    pairs = re.findall(r'(?:"([^"]+)"|\b([A-Za-z_]\w*))\s*:\s*"([^"]*)"', body)
    if not pairs:
        raise SystemExit(f"could not read {start} from the kit: its shape changed")
    return {quoted or bare: value for quoted, bare, value in pairs}


def build() -> dict:
    ts = (KIT / "frontend" / "classification.ts").read_text(encoding="utf-8")
    pill = (KIT / "frontend" / "ClassificationPill.tsx").read_text(encoding="utf-8")
    tones = ts_map(ts, "const TONES")
    display = ts_map(ts, "const CANONICAL_LABEL")
    colours = {tone: {"background": bg, "foreground": fg} for tone, (bg, fg) in C.TACCIS_COLOURS.items()}
    unknown = set(tones.values()) - set(colours)
    if unknown:
        raise SystemExit(f"tones without a colour: {sorted(unknown)}")

    profiles = {}
    for pid in sorted(set(N.POLICY_PROFILE.values()) | {"generic"}):
        with N.use(pid) as p:
            offered = list(p.policies)
            shown = list(offered)
            for eq in p.equivalences():
                shown += [x for x in eq["policies"] if x not in shown]
            entries = {}
            for name in shown:
                pol = C.catalogue()[name]
                entries[name] = {"prefix": pol.prefix, "label_heads": list(pol.label_heads), "name": dict(pol.name)}
            domains = {}
            for name in offered:
                pol = C.catalogue()[name]
                d = C.comparison_domain(name)
                domains[name] = {"codes": dict(sorted(d.codes.items())),
                                 "default_level": C._default(name).level,
                                 "levels": [lv.label for lv in pol.levels]}
            profiles[pid] = {"default_policy": p.default_policy, "policies": offered,
                             "catalogue": entries, "domains": domains}

    labels = {}
    for lang, const in (("en", "export const CLASSIFICATION_DETAIL_LABELS:"),
                        ("fr", "export const CLASSIFICATION_DETAIL_LABELS_FR:")):
        labels[lang] = ts_map(pill, const)

    return {
        "_generated": "by tools/generate_kit_data.py from app-skeleton-kit. Do not edit.",
        "policy_profile": dict(N.POLICY_PROFILE),
        "default_profile": N.DEFAULT_PROFILE,
        "default_level": C.DEFAULT_LEVEL,
        "stated_sources": dict(C._STATED_SOURCES),
        "profiles": profiles,
        "tones": tones,
        "display": display,
        "colours": colours,
        "labels": labels,
    }


def main() -> int:
    text = json.dumps(build(), ensure_ascii=False, indent=1, sort_keys=True) + "\n"
    if "--check" in sys.argv:
        if not OUT.exists() or OUT.read_text(encoding="utf-8") != text:
            print(f"STALE: {OUT} differs from the kit. Run tools/generate_kit_data.py and bump version.php.")
            return 1
        print("data/kit.json matches the kit")
        return 0
    OUT.write_text(text, encoding="utf-8")
    print(f"wrote {OUT}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
