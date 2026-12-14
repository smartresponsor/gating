"""Inspect explicit Python import syntax without importing target code."""

import ast
import json
from pathlib import Path
import sys

sys.dont_write_bytecode = True
sys.path.insert(0, str(Path(__file__).resolve().parent))
from python_source_inventory import source_files


def scan(target: Path, roots: list[str], prefixes: list[str]) -> dict:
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

    def matches(name: str) -> bool:
        return any(name == prefix or name.startswith(prefix + ".") for prefix in prefixes)

    for path in files:
        relative = path.relative_to(target).as_posix()
        try:
            tree = ast.parse(path.read_bytes(), filename=relative)
        except (OSError, SyntaxError, ValueError, UnicodeError) as error:
            raise ValueError(f"Cannot parse {relative}: {type(error).__name__}") from error
        for node in ast.walk(tree):
            names = []
            candidates = hard
            if isinstance(node, ast.Import):
                names = [alias.name for alias in node.names]
            elif isinstance(node, ast.ImportFrom) and node.level == 0 and node.module:
                names = [node.module] if matches(node.module) else [
                    node.module + "." + alias.name for alias in node.names if alias.name != "*"
                ]
            elif isinstance(node, ast.Call) and node.args:
                callee = node.func
                if ((isinstance(callee, ast.Name) and callee.id == "__import__") or
                    (isinstance(callee, ast.Attribute) and callee.attr == "import_module"
                     and isinstance(callee.value, ast.Name) and callee.value.id == "importlib")):
                    if isinstance(node.args[0], ast.Constant) and isinstance(node.args[0].value, str):
                        names = [node.args[0].value]
                        candidates = semantic
            for name in names:
                if matches(name):
                    candidates.append(f"{relative}:{node.lineno} references private Host module {name}.")
            if len(hard) + len(semantic) > 1000:
                raise ValueError("Python Host-boundary candidate limit exceeded.")
    return {"files": len(files), "hard": hard, "semantic": semantic}


if __name__ == "__main__":
    try:
        result = scan(Path(sys.argv[1]).resolve(strict=True), json.loads(sys.argv[2]), json.loads(sys.argv[3]))
    except (OSError, ValueError, RecursionError) as error:
        result = {"error": str(error)}
    print(json.dumps(result, ensure_ascii=True))
