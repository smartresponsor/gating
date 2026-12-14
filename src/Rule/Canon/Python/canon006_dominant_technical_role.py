"""Extract module-name and top-level class role evidence without target execution."""

import ast
import json
from pathlib import Path
import re
import sys

sys.dont_write_bytecode = True
sys.path.insert(0, str(Path(__file__).resolve().parent))
from python_source_inventory import source_files

ROLES = frozenset({
    "builder", "responder", "policy", "repository", "service", "controller",
    "provider", "factory", "recorder", "verifier", "authenticator", "codec",
    "resolver", "command", "handler", "validator", "parser", "renderer",
    "reader", "writer", "serializer", "client", "server", "facade",
    "router", "middleware", "schema", "entity", "dto",
})


def tokens(name: str) -> list[str]:
    name = re.sub(r"([A-Z]+)([A-Z][a-z])", r"\1_\2", name)
    name = re.sub(r"([a-z0-9])([A-Z])", r"\1_\2", name)
    return [part.lower() for part in re.split(r"[_\-.]+", name) if part]


def collect_name(name: str, root: str | None, location: str,
                 hard: list[str], semantic: list[str], *, module: bool = False) -> None:
    parts = tokens(name)
    if module and parts and parts[-1] in ROLES and any(part not in ROLES for part in parts[:-1]):
        hard.append(f"{location} places role after context in module name {name}; role must come first.")
        return
    declared: list[str] = []
    for token in (parts if module else reversed(parts)):
        if token not in ROLES:
            break
        declared.append(token)
    if not declared:
        return
    if len(set(declared)) > 1:
        semantic.append(f"{location} declares compound role name {name}; review dominant responsibility.")
    elif root is not None and root != declared[0]:
        if root in ROLES:
            hard.append(f"{location} declares role {declared[0]} under {root}/.")
        else:
            semantic.append(f"{location} declares role {declared[0]} under unrecognized role root {root}/.")


def scan(target: Path, roots: list[str]) -> dict:
    files = source_files(target, roots)
    directories = [target / name for name in roots]
    for index, directory in enumerate(directories):
        if any(directory == other or directory in other.parents or other in directory.parents
               for other in directories[index + 1:]):
            raise ValueError("Overlapping Python production package roots.")
        if not any(directory in path.parents for path in files):
            raise ValueError("Declared Python package root contains no Python source: " + directory.relative_to(target).as_posix())
    hard: list[str] = []
    semantic: list[str] = []
    for path in files:
        directory = next(root for root in directories if root in path.parents)
        parts = path.relative_to(directory).parts
        root = parts[0].lower() if len(parts) > 1 else None
        relative = path.relative_to(target).as_posix()
        collect_name(path.stem, root, relative, hard, semantic, module=True)
        try:
            tree = ast.parse(path.read_bytes(), filename=relative)
        except (OSError, SyntaxError, ValueError, UnicodeError) as error:
            raise ValueError(f"Cannot parse {relative}: {type(error).__name__}") from error
        for node in tree.body:
            if isinstance(node, ast.ClassDef):
                collect_name(node.name, root, f"{relative}:{node.lineno}", hard, semantic)
        if len(hard) + len(semantic) > 1000:
            raise ValueError("Python dominant-role candidate limit exceeded.")
    return {"files": len(files), "hard": hard, "semantic": semantic}


def main() -> None:
    try:
        result = scan(Path(sys.argv[1]).resolve(strict=True), json.loads(sys.argv[2]))
    except (OSError, ValueError, RecursionError) as error:
        result = {"error": str(error)}
    print(json.dumps(result, ensure_ascii=True))


if __name__ == "__main__":
    main()
