"""Render PNG evidence from the actual UTF-8 SQL*Plus, RMAN and Data Pump logs."""

from pathlib import Path
import hashlib
import re
import textwrap

from PIL import Image, ImageDraw, ImageFont


ROOT = Path(__file__).resolve().parents[1]
EVIDENCE = ROOT / "docs" / "oracle" / "evidence"
IMAGES = EVIDENCE / "images"
IMAGES.mkdir(parents=True, exist_ok=True)
BODY = ImageFont.truetype("C:/Windows/Fonts/consola.ttf", 18)
TITLE = ImageFont.truetype("C:/Windows/Fonts/arial.ttf", 27)
META = ImageFont.truetype("C:/Windows/Fonts/arial.ttf", 17)


def render(name, title, entries):
    lines = []
    origins = []
    for filename, content in entries:
        log_path = EVIDENCE / filename
        origins.append(f"{filename}  SHA256 {hashlib.sha256(log_path.read_bytes()).hexdigest()}")
        lines.append(filename)
        content = re.sub(r"\n[ \t]*\n(?:[ \t]*\n)+", "\n\n", content.strip())
        for line in content.expandtabs(8).splitlines():
            lines.extend(textwrap.wrap(line, width=138, replace_whitespace=False,
                                       drop_whitespace=False) or [""])
        lines.append("")

    width = max(1100, int(max((BODY.getlength(line) for line in lines), default=0)) + 64)
    height = 136 + len(lines) * 25
    canvas = Image.new("RGB", (width, height), "#ffffff")
    draw = ImageDraw.Draw(canvas)
    draw.rectangle((0, 0, width, 100), fill="#edf2f0")
    draw.text((28, 18), title, font=TITLE, fill="#173c2f")
    draw.text((28, 58), "Kết quả từ log chạy Oracle thật · nguồn ghi bên dưới", font=META, fill="#40564c")
    for index, line in enumerate(lines):
        draw.text((28, 116 + index * 25), line, font=BODY, fill="#19231e")
    canvas.save(IMAGES / f"{name}.png")
    return name, origins


def log(filename):
    return (EVIDENCE / filename).read_text(encoding="utf-8")


manifest = []
query_file = "phase-03-queries.txt"
query_log = log(query_file)
for index, (first, last) in enumerate(((1, 4), (5, 8), (9, 12), (13, 15)), start=1):
    start = query_log.index(f"=== Q{first:02d}.")
    stop = query_log.index(f"=== Q{last + 1:02d}.") if last < 15 else len(query_log)
    manifest.append(render(
        f"phase-03-queries-{index}", f"Truy vấn Q{first:02d} đến Q{last:02d}",
        [(query_file, query_log[start:stop])]
    ))

groups = [
    ("phase-04-instance", "Instance và chế độ chỉ đọc",
     ["phase-04-01-instance.txt"]),
    ("phase-04-tablespace", "Tablespace, autoextend và di chuyển datafile",
     ["phase-04-02-tablespace.txt", "phase-04-02-datafile-move.txt", "phase-04-02-tablespace-online.txt"]),
    ("phase-04-role", "Role và kiểm tra quyền bằng tài khoản thật",
     ["phase-04-03-role-access.txt", "phase-04-03-role-denied.txt"]),
    ("phase-04-restricted", "Restricted session và kiểm tra đăng nhập",
     ["phase-04-03-restricted-on.txt", "phase-04-03-restricted-denied.txt", "phase-04-03-restricted-off.txt"]),
    ("phase-04-backup", "RMAN sao lưu datafile thực hành",
     ["phase-04-04-rman-backup.txt"]),
    ("phase-04-recovery", "Mất datafile, RMAN restore và recover",
     ["phase-04-04-datafile-missing.txt", "phase-04-04-unavailable.txt",
      "phase-04-04-rman-restore.txt", "phase-04-04-recovered.txt"]),
    ("phase-04-export", "Data Pump export schema",
     ["phase-04-05-export.txt"]),
    ("phase-04-import", "Data Pump import và đối chiếu dữ liệu",
     ["phase-04-05-import.txt", "phase-04-05-import-verified.txt"]),
]

for name, title, filenames in groups:
    manifest.append(render(name, title, [(filename, log(filename)) for filename in filenames]))

manifest_text = "\n\n".join(
    f"{name}.png\n" + "\n".join(origins) for name, origins in manifest
)
(IMAGES / "sources.txt").write_text(manifest_text + "\n", encoding="utf-8")
print(f"Rendered {len(manifest)} PNGs from the actual execution logs.")
