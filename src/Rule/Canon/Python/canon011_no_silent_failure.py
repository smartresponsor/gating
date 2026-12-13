"""Extract Canon011 Python exception-handler evidence without executing target code."""

import ast
import json
from pathlib import Path
import sys

# Import only the trusted Gating helper, never a target module.
sys.dont_write_bytecode = True
sys.path.insert(0, str(Path(__file__).resolve().parent))
from python_source_inventory import source_files


def inert_statement(node: ast.stmt) -> bool:
    return isinstance(node, ast.Pass) or (
        isinstance(node, ast.Expr)
        and isinstance(node.value, ast.Constant)
        and (isinstance(node.value.value, str) or node.value.value is Ellipsis)
    )


def empty_return(node: ast.stmt) -> bool:
    if not isinstance(node, ast.Return):
        return False
    value = node.value
    return (
        value is None
        or (isinstance(value, ast.Constant) and (value.value is None or value.value is False))
        or (isinstance(value, (ast.List, ast.Tuple)) and not value.elts)
        or (isinstance(value, ast.Dict) and not value.keys)
    )


def scan(target: Path, roots: list[str]) -> dict:
    files = source_files(target, roots)
    hard: list[str] = []
    semantic: list[str] = []
    for path in files:
        relative = path.relative_to(target).as_posix()
        try:
            tree = ast.parse(path.read_bytes(), filename=relative)
        except (OSError, SyntaxError, ValueError, UnicodeError) as error:
            raise ValueError(f"Cannot parse {relative}: {type(error).__name__}") from error
        for node in ast.walk(tree):
            if not isinstance(node, ast.ExceptHandler):
                continue
            active = [statement for statement in node.body if not inert_statement(statement)]
            if not active:
                hard.append(f"{relative}:{node.lineno} contains an inert Python exception handler.")
            elif len(active) == 1 and empty_return(active[0]):
                semantic.append(f"{relative}:{node.lineno} returns an empty success-like value from a Python exception handler.")
            if len(hard) + len(semantic) > 1000:
                raise ValueError("Python candidate evidence limit exceeded; review the declared source scope.")
    return {"files": len(files), "hard": hard, "semantic": semantic}


def main() -> None:
    try:
        result = scan(Path(sys.argv[1]).resolve(strict=True), json.loads(sys.argv[2]))
    except (OSError, ValueError, RecursionError) as error:
        result = {"error": str(error)}
    print(json.dumps(result, ensure_ascii=True))


if __name__ == "__main__":
    main()
