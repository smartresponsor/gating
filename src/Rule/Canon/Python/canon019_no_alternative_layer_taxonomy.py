"""Independent Canon019 path-only check of declared Python package roots."""

import json
from pathlib import Path
import sys

sys.dont_write_bytecode = True
sys.path.insert(0, str(Path(__file__).resolve().parent))
from python_source_inventory import source_files

LAYER_NAMES = ("domain", "application", "infrastructure", "port", "adapter", "adaptor")
FORBIDDEN = frozenset(LAYER_NAMES) | frozenset(name + "s" for name in LAYER_NAMES)


def scan(target: Path, roots: list[str]) -> dict:
    files = source_files(target, roots)
    directories = [target / name for name in roots]
    hard: list[str] = []
    for index, directory in enumerate(directories):
        for other in directories[index + 1:]:
            if directory == other or directory in other.parents or other in directory.parents:
                raise ValueError("Overlapping Python production package roots.")
        if not any(directory in path.parents for path in files):
            raise ValueError("Declared Python package root contains no Python source: " + directory.relative_to(target).as_posix())
        for child in sorted(directory.iterdir()):
            if child.is_dir() and child.name.casefold() in FORBIDDEN:
                hard.append(child.relative_to(target).as_posix() + "/ is a competing architecture layer root.")
            if len(hard) > 1000:
                raise ValueError("Python layer finding limit exceeded; review declared source scope.")
    return {"files": len(files), "hard": sorted(hard)}


def main() -> None:
    try:
        result = scan(Path(sys.argv[1]).resolve(strict=True), json.loads(sys.argv[2]))
    except (OSError, ValueError, RecursionError) as error:
        result = {"error": str(error)}
    print(json.dumps(result, ensure_ascii=True))


if __name__ == "__main__":
    main()
