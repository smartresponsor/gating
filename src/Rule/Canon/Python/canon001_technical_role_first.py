"""Path-only Canon001 check; never opens or imports consumer source bodies."""
import json
from pathlib import Path
import sys

sys.dont_write_bytecode = True
sys.path.insert(0, str(Path(__file__).resolve().parent))
from python_source_inventory import source_files

# Python-native spelling of technical responsibilities, not a closed ontology.
ROLES = frozenset(['accessor', 'authenticator', 'builder', 'builder_interface', 'cache', 'calculator', 'calculator_interface', 'client', 'clock', 'codec', 'command', 'configurator', 'connection', 'console', 'context', 'contract', 'controller', 'decoder', 'discovery', 'dto', 'encoder', 'entity', 'enum', 'event', 'event_subscriber', 'exception', 'extractor', 'facade', 'factory', 'factory_interface', 'filter', 'filter_interface', 'form', 'formatter', 'generator', 'guard', 'handler', 'handler_interface', 'inspector', 'inspector_interface', 'instantiator', 'inventory', 'invoker', 'kernel', 'labeler', 'message', 'middleware', 'migration', 'model', 'normalizer', 'parser', 'policy', 'profile', 'projection', 'projection_interface', 'protocol', 'provider', 'provider_interface', 'reader', 'reader_interface', 'recorder', 'recorder_interface', 'registry', 'registry_interface', 'renderer', 'reporter', 'repository', 'repository_interface', 'resolver', 'resolver_interface', 'responder', 'responder_interface', 'router', 'rule', 'runner', 'scheduler', 'schema', 'scorer', 'serializer', 'server', 'service', 'service_interface', 'snapshot', 'stringifier', 'target', 'task', 'transport', 'validator', 'validator_interface', 'value', 'value_object', 'value_object_interface', 'verifier', 'verifier_interface', 'voter', 'voter_interface', 'workflow', 'writer', 'writer_interface'])
STRUCTURAL = frozenset(("__init__.py", "__main__.py", "__version__.py"))


def scan(target: Path, roots: list[str]) -> dict:
    directories = [target / name for name in roots]
    files = source_files(target, roots)
    for index, directory in enumerate(directories):
        for other in directories[index + 1:]:
            if directory == other or directory in other.parents or other in directory.parents:
                raise ValueError("Overlapping Python production package roots.")
        if not any(directory in path.parents for path in files):
            raise ValueError("Declared Python package root contains no Python source: " + directory.relative_to(target).as_posix())
    hard: list[str] = []
    semantic: list[str] = []
    for path in files:
        root = next(directory for directory in directories if directory in path.parents)
        parts = path.relative_to(root).parts
        if len(parts) == 1 and parts[0] in STRUCTURAL:
            continue
        tokens = (*parts[:-1], path.stem)
        if tokens[0] in ROLES:
            continue
        location = path.relative_to(target).as_posix()
        if any(token in ROLES for token in tokens[1:]):
            hard.append(f"{location} hides a known technical role after {tokens[0]}.")
        else:
            semantic.append(f"{location} has an unrecognized first role token: {tokens[0]}.")
        if len(hard) + len(semantic) > 1000:
            raise ValueError("Python role candidate limit exceeded; review declared source scope.")
    return {"files": len(files), "hard": hard, "semantic": semantic}


def main() -> None:
    try:
        result = scan(Path(sys.argv[1]).resolve(strict=True), json.loads(sys.argv[2]))
    except (OSError, ValueError, RecursionError) as error:
        result = {"error": str(error)}
    print(json.dumps(result, ensure_ascii=True))


if __name__ == "__main__":
    main()
