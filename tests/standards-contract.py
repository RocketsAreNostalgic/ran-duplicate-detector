#!/usr/bin/env python3
"""Prove the single formatter retains intended checks on disposable PHP."""
import hashlib
from pathlib import Path
import shutil
import subprocess
import tempfile

def require(condition, message):
    if not condition:
        raise RuntimeError(message)


ROOT = Path(__file__).resolve().parents[1]
with tempfile.TemporaryDirectory(prefix="duplicate-standards-") as directory:
    root = Path(directory)
    shutil.copy2(ROOT / ".phpcs.xml", root / ".phpcs.xml")
    shutil.copy2(ROOT / "composer.json", root / "composer.json")
    (root / "vendor").symlink_to(ROOT / "vendor", target_is_directory=True)
    (root / "scripts").mkdir()
    shutil.copy2(ROOT / "scripts/fix-standards.sh", root / "scripts/fix-standards.sh")
    tracked = subprocess.check_output(["git", "ls-files", "-z", "--", "*.php"], cwd=ROOT).decode().split("\0")
    for name in tracked:
        if not name or not (ROOT / name).is_file():
            continue
        target = root / name
        target.parent.mkdir(parents=True, exist_ok=True)
        shutil.copy2(ROOT / name, target)

    def run(tool="phpcs", *extra):
        if tool == "phpcbf":
            return subprocess.run(["composer", "--no-plugins", "--no-interaction", "standards:fix"], cwd=root, capture_output=True, text=True, timeout=120)
        return subprocess.run(["php", str(ROOT / "vendor/bin" / tool),
            "--standard=" + str(root / ".phpcs.xml"), *extra], cwd=root,
            capture_output=True, text=True, timeout=120)

    def snapshot():
        return {str(p.relative_to(root)): hashlib.sha256(p.read_bytes()).hexdigest()
                for p in root.rglob("*.php")}

    result = run()
    require(result.returncode == 0, result.stdout + result.stderr)
    original = snapshot()
    for _ in range(2):
        result = run("phpcbf")
        require(result.returncode == 0, result.stdout + result.stderr)
        require(snapshot() == original, "Quality contract failed")

    prefix = "<?php\n/**\n * Formatter regression fixture.\n *\n * @package RAN_Duplicate_Detector\n */\n\n"
    clean = prefix + "$ran_duplicate_detector_suffix = 'world';\n$ran_duplicate_detector_probe = array( 'hello' . $ran_duplicate_detector_suffix );\n"
    cases = {
        "line endings": clean.replace("\n", "\r\n"),
        "trailing code whitespace": clean.replace(";\n", ";  \n"),
        "trailing comment whitespace": clean.replace("fixture.\n", "fixture.  \n"),
        "single quotes": clean.replace("'hello'", '"hello"'),
        "long arrays": clean.replace("array( 'hello' . $ran_duplicate_detector_suffix )", "[ 'hello' . $ran_duplicate_detector_suffix ]"),
        "concatenation spacing": clean.replace("'hello' . $ran_duplicate_detector_suffix", "'hello'.$ran_duplicate_detector_suffix"),
    }
    for relative in ("includes/formatter-contract-fixture.php", "scripts/formatter-contract-fixture.php", "tests/formatter-contract-fixture.php"):
        path = root / relative
        for label, invalid in (cases.items() if relative.startswith("includes/") else [("scope", cases["long arrays"])]):
            path.write_bytes(invalid.encode())
            result = run()
            require(result.returncode != 0, (relative, label, "not detected"))
            result = run("phpcbf")
            require(result.returncode == 0, result.stdout + result.stderr)
            result = run()
            require(result.returncode == 0, result.stdout + result.stderr)
            # Formatting must preserve the value of the fixture expression.
            value = subprocess.check_output(["php", "-r", "include $argv[1]; echo json_encode($ran_duplicate_detector_probe);", str(path)], text=True)
            require(value == '["helloworld"]', (label, value))
            first = path.read_bytes()
            result = run("phpcbf")
            require(result.returncode == 0, result.stdout + result.stderr)
            require(path.read_bytes() == first, "Quality contract failed")
        path.unlink()
    # Three existing API/error-boundary fallbacks are line-scoped exceptions;
    # newly introduced short ternaries must still be rejected by shared rules.
    path = root / "tests/formatter-contract-fixture.php"
    path.write_text(prefix + "$ran_duplicate_detector_probe = '' ?: 'fallback';\n")
    result = run("phpcs", "--report=json")
    require(result.returncode != 0 and "Universal.Operators.DisallowShortTernary.Found" in result.stdout, result.stdout + result.stderr)
    path.unlink()
print("Six retained formatting rules pass negative/fix/repeatability controls in runtime, scripts and tests.")

# Exercise both documented Composer entrypoints without touching shared vendor.
with tempfile.TemporaryDirectory(prefix="duplicate-fixer-status-") as directory:
    fixture = Path(directory)
    (fixture / "scripts").mkdir()
    (fixture / "vendor/bin").mkdir(parents=True)
    shutil.copy2(ROOT / "composer.json", fixture / "composer.json")
    shutil.copy2(ROOT / "scripts/fix-standards.sh", fixture / "scripts/fix-standards.sh")
    for command in ("standards:fix", "format"):
        result = subprocess.run(["composer", "--no-plugins", "--no-interaction", command], cwd=fixture, capture_output=True, text=True, timeout=120)
        require(result.returncode != 0 and "PHPCBF launcher is missing" in result.stderr, (command, result.returncode, result.stdout, result.stderr))
    for code in (0, 1, 2, 3):
        (fixture / "vendor/bin/phpcbf").write_text("<?php exit(" + str(code) + ");\n")
        for command in ("standards:fix", "format"):
            result = subprocess.run(["composer", "--no-plugins", "--no-interaction", command], cwd=fixture, capture_output=True, text=True, timeout=120)
            expected = 0 if code in (0, 1) else code
            require(result.returncode == expected, (command, code, result.returncode, result.stdout, result.stderr))
print("Composer fixer aliases normalize successful fixes and preserve failures.")
