"""Check that the theme and both plugins declare the same minimum versions, and print them."""
import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
FILES = ("theme/style.css", "updater/cyberset-theme-updater.php", "dashboard/cyberset-dashboard.php")
KEYS = {"wp": "Requires at least", "php": "Requires PHP"}

found = {}
for name in FILES:
    header = (ROOT / name).read_text(encoding="utf-8").split("*/", 1)[0]
    values = []
    for key in KEYS.values():
        match = re.findall(r"^[ \t*]*" + re.escape(key) + r":[ \t]*([0-9]+\.[0-9]+)[ \t]*$", header, re.M)
        if len(match) != 1:
            sys.exit("Invalid or missing " + key + " in " + name)
        values.append(match[0])
    found[name] = tuple(values)
if len(set(found.values())) != 1:
    sys.exit("The declared minimums differ: " + repr(found))
for key, value in zip(KEYS, found[FILES[0]]):
    print(key + "=" + value)
