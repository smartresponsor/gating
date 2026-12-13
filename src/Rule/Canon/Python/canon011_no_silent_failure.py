"""Extract Canon011 Python exception-handler evidence without executing target code."""

import ast
import json
import os
from pathlib import Path, PurePosixPath
import sys


def reject_walk_error(error: OSError) -> None:
    raise error


def source_files(target: Path, roots: list[str]) -> list[Path]:
    files: set[Path] = set()
    for name in roots:
        relative = PurePosixPath(name)
        if (
            not name
            or relative.is_absolute()
            or not relative.parts
            or relative.as_posix() != name
            or any(part in (".", "..") for part in relative.parts)
            or "\\" in name
            or ":" in name
        ):
            raise ValueError("Invalid production source root: " + name)
        directory = target
        for part in relative.parts:
            directory = directory / part
            if directory.is_symlink() or directory.resolve(strict=True) != directory:
                raise ValueError("Aliased production source root: " + name)
        if not directory.is_dir():
            raise ValueError("Production source root is not a directory: " + name)
        for current, subdirs, names in os.walk(directory, onerror=reject_walk_error):
            parent = Path(current)
            for child in sorted(subdirs):
                path = parent / child
                if path.is_symlink() or path.resolve(strict=True) != path:
                    raise ValueError("Aliased source directory: " + path.relative_to(target).as_posix())
            for child in sorted(names):
                if not child.endswith(".py"):
                    continue
                path = parent / child
                if path.is_symlink() or path.resolve(strict=True) != path or not path.is_file():
                    raise ValueError("Nonregular or aliased Python source: " + path.relative_to(target).as_posix())
                files.add(path)
    if not files:
        raise ValueError("Declared Python production roots contain no Python source files.")
    return sorted(files)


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
