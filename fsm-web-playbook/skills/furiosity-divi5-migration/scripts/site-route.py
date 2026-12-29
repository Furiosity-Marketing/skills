#!/usr/bin/env python3
"""Find literal SSH aliases and cache validated site routing facts; never connect."""

from __future__ import annotations

import argparse
from contextlib import contextmanager
from datetime import datetime, timezone
import fcntl
import json
import os
from pathlib import Path, PurePosixPath
import re
import shlex
import sys
import tempfile
from urllib.parse import urlsplit


ALIAS_RE = re.compile(r"[A-Za-z0-9][A-Za-z0-9._-]{0,199}\Z")
FIELDS = {"alias", "root", "home_url", "builder", "validated_at"}


def aliases_from(path: Path) -> list[str]:
    aliases: set[str] = set()
    for line in path.read_text(encoding="utf-8").splitlines():
        match = re.match(r"^\s*Host(?:\s+|\s*=\s*)(.*)$", line, re.IGNORECASE)
        if not match:
            continue
        try:
            words = shlex.split(match.group(1), comments=True)
        except ValueError:
            continue
        aliases.update(word for word in words if ALIAS_RE.fullmatch(word))
    return sorted(aliases, key=str.casefold)


def require_alias(alias: str, aliases: list[str]) -> None:
    if not ALIAS_RE.fullmatch(alias) or alias not in aliases:
        raise ValueError("Use an exact literal alias returned by lookup; alias not found.")


def validate_root(root: str) -> str:
    path = PurePosixPath(root)
    if (not path.is_absolute() or str(path) == "/" or ".." in path.parts
            or any(ord(char) < 32 for char in root) or "\\" in root):
        raise ValueError("Document root must be an absolute Unix directory without traversal or control characters.")
    return str(path)


def validate_url(value: str) -> str:
    try:
        parsed = urlsplit(value)
        _ = parsed.port
    except ValueError as exc:
        raise ValueError("Home URL must be a valid http(s) URL.") from exc
    if (parsed.scheme not in {"https", "http"} or not parsed.hostname
            or parsed.username is not None or parsed.password is not None
            or parsed.query or parsed.fragment or any(char.isspace() for char in value)):
        raise ValueError("Home URL must be http(s), with no credentials, query, fragment, or whitespace.")
    return value


def validate_record(record: object, alias: str) -> dict:
    if not isinstance(record, dict) or set(record) != FIELDS or record.get("alias") != alias:
        raise ValueError("Site cache record has an unsupported shape.")
    if not ALIAS_RE.fullmatch(alias):
        raise ValueError("Site cache contains an invalid alias.")
    if not all(isinstance(record[field], str) for field in FIELDS):
        raise ValueError("Site cache fields must be strings.")
    validate_root(record["root"])
    validate_url(record["home_url"])
    builder = record["builder"]
    if not re.fullmatch(r"[A-Za-z0-9][A-Za-z0-9 ._/-]{0,79}", builder):
        raise ValueError("Builder must be a short label, such as divi5, divi4, block-editor, or unknown.")
    try:
        stamp = datetime.fromisoformat(record["validated_at"].replace("Z", "+00:00"))
    except ValueError as exc:
        raise ValueError("Cache validation date must be an ISO timestamp.") from exc
    if stamp.tzinfo is None:
        raise ValueError("Cache validation date must include a timezone.")
    return record


def read_cache(path: Path) -> dict:
    if path.is_symlink():
        raise ValueError("Refusing a symlinked site cache.")
    if not path.exists():
        return {"version": 1, "sites": {}}
    if path.stat().st_size > 1024 * 1024:
        raise ValueError("Site cache exceeds the expected size.")
    data = json.loads(path.read_text(encoding="utf-8"))
    if (not isinstance(data, dict) or set(data) != {"version", "sites"}
            or data["version"] != 1 or not isinstance(data["sites"], dict)):
        raise ValueError("Site cache has an unsupported schema; it was not modified.")
    for alias, record in data["sites"].items():
        validate_record(record, alias)
    return data


@contextmanager
def cache_lock(path: Path):
    path.parent.mkdir(parents=True, exist_ok=True, mode=0o700)
    lock_path = path.with_name(path.name + ".lock")
    flags = os.O_CREAT | os.O_RDWR | getattr(os, "O_NOFOLLOW", 0)
    fd = os.open(lock_path, flags, 0o600)
    with os.fdopen(fd, "a") as lock:
        fcntl.flock(lock, fcntl.LOCK_EX)
        yield


def write_cache(path: Path, data: dict) -> None:
    fd, temporary = tempfile.mkstemp(prefix=".sites-", suffix=".json", dir=path.parent)
    try:
        with os.fdopen(fd, "w", encoding="utf-8") as stream:
            json.dump(data, stream, indent=2, sort_keys=True)
            stream.write("\n")
            stream.flush()
            os.fsync(stream.fileno())
        os.replace(temporary, path)
    finally:
        if os.path.exists(temporary):
            os.unlink(temporary)


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--aliases-path", type=Path, default=Path.home() / ".ssh/kinsta_config",
                        help="SSH alias source; override only for tests or a known alternate source")
    parser.add_argument("--cache-path", type=Path, default=Path.home() / ".config/devin/context/sites.json",
                        help="Route cache; override for isolated testing")
    commands = parser.add_subparsers(dest="command", required=True)
    lookup = commands.add_parser("lookup", help="Case-insensitive substring match of literal aliases")
    lookup.add_argument("query", help="Client/domain/environment fragment, not a wildcard")
    get = commands.add_parser("get", help="Read cached routing facts for an exact existing alias")
    get.add_argument("alias")
    put = commands.add_parser("set", help="Record facts only after a successful live identity check")
    put.add_argument("alias")
    put.add_argument("--root", required=True)
    put.add_argument("--home-url", required=True)
    put.add_argument("--builder", default="unknown")
    args = parser.parse_args(argv)
    try:
        aliases = aliases_from(args.aliases_path)
        if args.command == "lookup":
            query = args.query.strip().casefold()
            if not query or len(query) > 200 or any(ord(char) < 32 for char in query):
                raise ValueError("Provide a nonempty client/domain/environment fragment.")
            result = {"matches": [alias for alias in aliases if query in alias.casefold()]}
        else:
            require_alias(args.alias, aliases)
            if args.command == "get":
                record = read_cache(args.cache_path)["sites"].get(args.alias)
                result = {"alias": args.alias, "cached": record is not None, "site": record}
            else:
                record = validate_record({
                    "alias": args.alias,
                    "root": validate_root(args.root),
                    "home_url": validate_url(args.home_url),
                    "builder": args.builder,
                    "validated_at": datetime.now(timezone.utc).isoformat(timespec="seconds").replace("+00:00", "Z"),
                }, args.alias)
                with cache_lock(args.cache_path):
                    data = read_cache(args.cache_path)
                    data["sites"][args.alias] = record
                    write_cache(args.cache_path, data)
                result = {"saved": True, "site": record}
        print(json.dumps(result, indent=2))
        return 0
    except (OSError, ValueError) as exc:
        print(json.dumps({"error": str(exc)}), file=sys.stderr)
        return 2


if __name__ == "__main__":
    raise SystemExit(main())
