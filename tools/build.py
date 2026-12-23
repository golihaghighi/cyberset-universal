"""Build the four GitHub assets with just Python 3.10+ and its standard library."""
import hashlib
import json
import re
import sys
import zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
OUT = ROOT / "dist"
SLUG = "cyberset-universal"
PLUGIN = "cyberset-theme-updater"
MARKER = b"__CS_REPOSITORY__"
if len(sys.argv) not in (2, 3):
    sys.exit("Usage: python tools/build.py OWNER/REPO [v0.3.0]")
repo = sys.argv[1]
if not re.fullmatch(r"[a-zA-Z0-9][a-zA-Z0-9-]{0,38}/[a-zA-Z0-9][a-zA-Z0-9_.-]{0,99}", repo):
    sys.exit("Invalid GitHub repository")
url = "https://github.com/" + repo
style = (ROOT / "theme/style.css").read_text(encoding="utf-8").split("*/", 1)[0]

def field(key, pattern):
    match = re.findall("^" + re.escape(key) + r":[ \t]*(" + pattern + r")[ \t]*$", style, re.M)
    if len(match) != 1:
        sys.exit("Invalid or missing " + key)
    return match[0]

ver = field("Version", r"(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)")
wp = field("Requires at least", r"[0-9]+\.[0-9]+(?:\.[0-9]+)?")
php = field("Requires PHP", r"[0-9]+\.[0-9]+(?:\.[0-9]+)?")
field("Update URI", r"https://github\.com/__CS_REPOSITORY__")
if len(sys.argv) == 3 and sys.argv[2] != "v" + ver:
    sys.exit("Tag and theme/style.css Version differ")
OUT.mkdir(exist_ok=True)

def build(source, name, mandatory):
    folder = ROOT / source
    target = OUT / (name + ".zip")
    paths = sorted(folder.rglob("*"))
    if folder.is_symlink() or any(p.is_symlink() for p in paths):
        sys.exit("Symlinks are not allowed")
    if any(not (folder / f).is_file() for f in mandatory):
        sys.exit("Missing required files in " + source)
    with zipfile.ZipFile(target, "w", compression=zipfile.ZIP_DEFLATED) as z:
        for p in paths:
            if not p.is_file():
                continue
            rel = p.relative_to(folder)
            if any(part.startswith(".") for part in rel.parts) or p.suffix.lower() not in {
                ".php", ".css", ".js", ".svg", ".jpg", ".jpeg", ".png", ".webp", ".avif",
                ".woff2", ".po", ".mo", ".pot", ".json", ".txt"
            }:
                sys.exit("Review unexpected file in distributable directory: " + str(rel))
            data = p.read_bytes()
            if p.suffix in (".php", ".css"):
                data = data.replace(MARKER, repo.encode("ascii"))
            info = zipfile.ZipInfo(name + "/" + rel.as_posix(), (2020, 1, 1, 0, 0, 0))
            info.create_system = 3
            info.external_attr = 0o100644 << 16
            z.writestr(info, data, compress_type=zipfile.ZIP_DEFLATED)
    with zipfile.ZipFile(target) as z:
        if z.testzip() is not None:
            sys.exit("Damaged archive")
        if source in ("theme", "updater") and url.encode() not in z.read(name + "/" + mandatory[0]):
            sys.exit("Missing repository in " + name)
    return hashlib.sha256(target.read_bytes()).hexdigest()

digest = build("theme", SLUG, ["style.css", "functions.php", "index.php", "inc/search.php"])
build("updater", PLUGIN, [PLUGIN + ".php"])
build("dashboard", "cyberset-dashboard", ["cyberset-dashboard.php", "dashboard.css", "license.txt"])
manifest = dict(schema=1, theme=SLUG, version=ver, repository=url, requires=wp,
                requires_php=php, sha256=digest)
(OUT / "update.json").write_text(json.dumps(manifest, indent=2) + "\n", encoding="utf-8")
print("Packaged", repo, ver, digest)
