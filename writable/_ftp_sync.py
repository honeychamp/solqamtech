#!/usr/bin/env python3
"""Owner-authorized FTP sync for SolqamTech live. Does not touch remote .env."""

from __future__ import annotations

import ftplib
import os
import sys
from pathlib import Path

HOST = "solqamtech.com"
USER = "solqamtech"
PASS = os.environ.get("FTP_PASS", "")
LOCAL = Path(r"C:\xampp\htdocs\Solqam")

# (local relative path, remote FTP path, recursive?)
JOBS = [
    # Core CI4 app (Institute + edits)
    ("app/Config", "/app/Config", True),
    ("app/Controllers", "/app/Controllers", True),
    ("app/Database", "/app/Database", True),
    ("app/Filters", "/app/Filters", True),
    ("app/Helpers", "/app/Helpers", True),
    ("app/Language", "/app/Language", True),
    ("app/Libraries", "/app/Libraries", True),
    ("app/Models", "/app/Models", True),
    ("app/Views", "/app/Views", True),
    # Public web root maps to public_html
    ("public/.htaccess", "/public_html/.htaccess", False),
    ("public/robots.txt", "/public_html/robots.txt", False),
    ("public/index.php", "/public_html/index.php", False),
    ("public/assets/css", "/public_html/assets/css", True),
    ("public/assets/js", "/public_html/assets/js", True),
    ("public/assets/img", "/public_html/assets/img", True),
    ("public/assets/video", "/public_html/assets/video", True),
    # Writable structure (keep remote leads/sessions; add institute)
    ("writable/institute", "/writable/institute", True),
    ("writable/site.json", "/writable/site.json", False),
    ("writable/institute.json", "/writable/institute.json", False),
    # Root helpers
    ("spark", "/spark", False),
    ("composer.json", "/composer.json", False),
    ("composer.lock", "/composer.lock", False),
    ("preload.php", "/preload.php", False),
]

SKIP_NAMES = {".DS_Store", "Thumbs.db", ".gitkeep"}


def ensure_dir(ftp: ftplib.FTP, remote: str) -> None:
    parts = [p for p in remote.strip("/").split("/") if p]
    path = ""
    for part in parts:
        path += "/" + part
        try:
            ftp.mkd(path)
        except ftplib.error_perm:
            pass


def upload_file(ftp: ftplib.FTP, local: Path, remote: str) -> None:
    ensure_dir(ftp, str(Path(remote).parent).replace("\\", "/"))
    with local.open("rb") as fh:
        ftp.storbinary(f"STOR {remote}", fh)
    print(f"OK  {remote}")


def upload_tree(ftp: ftplib.FTP, local_dir: Path, remote_dir: str) -> None:
    ensure_dir(ftp, remote_dir)
    for root, dirs, files in os.walk(local_dir):
        rel = Path(root).relative_to(local_dir)
        remote_root = remote_dir if str(rel) == "." else f"{remote_dir}/{rel.as_posix()}"
        ensure_dir(ftp, remote_root)
        for name in files:
            if name in SKIP_NAMES:
                continue
            local = Path(root) / name
            remote = f"{remote_root}/{name}"
            upload_file(ftp, local, remote)


def main() -> int:
    if not PASS:
        print("FTP_PASS missing", file=sys.stderr)
        return 1
    ftp = ftplib.FTP(HOST, timeout=120)
    ftp.login(USER, PASS)
    ftp.set_pasv(True)
    print("FTP connected")
    for local_rel, remote, recursive in JOBS:
        local = LOCAL / local_rel
        if not local.exists():
            print(f"SKIP missing {local_rel}")
            continue
        if recursive and local.is_dir():
            upload_tree(ftp, local, remote)
        elif local.is_file():
            upload_file(ftp, local, remote)
        else:
            print(f"SKIP {local_rel}")
    ftp.quit()
    print("DONE")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
