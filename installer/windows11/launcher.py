from __future__ import annotations

import argparse
import base64
import os
from pathlib import Path
import secrets
import shutil
import subprocess
import sys
import time
import urllib.request
import webbrowser


APP_PORT = 8088
CREATE_NO_WINDOW = 0x08000000


def app_root() -> Path:
    if getattr(sys, "frozen", False):
        return Path(sys.executable).resolve().parent
    return Path(__file__).resolve().parents[2]


def local_root() -> Path:
    return Path(os.environ.get("LOCALAPPDATA", Path.home())) / "NeniFix" / "AsafoPrintPOS"


def healthy() -> bool:
    try:
        with urllib.request.urlopen(f"http://127.0.0.1:{APP_PORT}/up", timeout=2) as response:
            return response.status == 200
    except Exception:
        return False


def process(command: list[str], cwd: Path, log_name: str) -> subprocess.Popen:
    logs = local_root() / "logs"
    logs.mkdir(parents=True, exist_ok=True)
    output = open(logs / f"{log_name}.log", "ab", buffering=0)
    errors = open(logs / f"{log_name}-error.log", "ab", buffering=0)
    return subprocess.Popen(
        command,
        cwd=cwd,
        stdin=subprocess.DEVNULL,
        stdout=output,
        stderr=errors,
        creationflags=CREATE_NO_WINDOW,
    )


def prepare(backend: Path, php: Path) -> None:
    state = local_root()
    data = state / "data"
    data.mkdir(parents=True, exist_ok=True)
    (state / "logs").mkdir(parents=True, exist_ok=True)
    database = data / "database.sqlite"
    if not database.exists():
        shutil.copy2(backend / "database" / "seed.sqlite", database)

    env_file = backend / ".env"
    if not env_file.exists():
        key = base64.b64encode(secrets.token_bytes(32)).decode("ascii")
        template = (backend / ".env.windows").read_text(encoding="utf-8")
        template = template.replace("__APP_KEY__", f"base64:{key}")
        template = template.replace("__DATABASE_PATH__", database.as_posix())
        env_file.write_text(template, encoding="utf-8")

    result = subprocess.run(
        [str(php), "artisan", "migrate", "--force"],
        cwd=backend,
        stdin=subprocess.DEVNULL,
        stdout=subprocess.DEVNULL,
        stderr=subprocess.DEVNULL,
        creationflags=CREATE_NO_WINDOW,
        timeout=120,
    )
    if result.returncode != 0:
        raise RuntimeError("The local POS database could not be prepared.")


def main() -> int:
    parser = argparse.ArgumentParser(add_help=False)
    parser.add_argument("--background", action="store_true")
    args, _ = parser.parse_known_args()
    root = app_root()
    backend = root / "backend"
    php = root / "php" / "php.exe"
    if not backend.exists() or not php.exists():
        return 2

    if healthy():
        if not args.background:
            webbrowser.open(f"http://127.0.0.1:{APP_PORT}/sale")
        return 0

    prepare(backend, php)
    workers: dict[str, subprocess.Popen] = {}

    def start_workers() -> None:
        commands = {
            "server": [str(php), "artisan", "serve", "--host=127.0.0.1", f"--port={APP_PORT}"],
            "scheduler": [str(php), "artisan", "schedule:work"],
            "telegram": [str(php), "artisan", "asafo:telegram-bot"],
        }
        for name, command in commands.items():
            if name not in workers or workers[name].poll() is not None:
                workers[name] = process(command, backend, name)

    start_workers()
    for _ in range(60):
        if healthy():
            break
        time.sleep(1)
    if not healthy():
        return 3
    if not args.background:
        webbrowser.open(f"http://127.0.0.1:{APP_PORT}/sale")

    while True:
        start_workers()
        time.sleep(10)


if __name__ == "__main__":
    raise SystemExit(main())
