"""Trusted source inventory shared by independent Python checks."""

import os
from pathlib import Path, PurePosixPath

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
