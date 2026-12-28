#!/usr/bin/env bash
# The package for WordPress.org: bash wordpress-org.sh <folder>. Translations come from translate.wordpress.org there, so
# our Arabic files and the line that loads them stay out. The package on GitHub keeps both.
set -euo pipefail
from="$(cd "$(dirname "$0")" && pwd)/arabyhost-wallet-transfers"; to="$1/arabyhost-wallet-transfers"
mkdir -p "$1"; cp -r "$from" "$to"; rm -r "$to/languages"
python3 - "$to" <<'P'
import re, sys
def change(name, pattern, new):
    path = sys.argv[1] + "/" + name
    text = open(path, encoding="utf-8").read()
    text, times = re.subn(pattern, new, text, flags=re.S)
    assert times == 1, (name, pattern, times)
    open(path, "w", encoding="utf-8").write(text)
change("arabyhost-wallet-transfers.php", r" \* Domain Path:[^\n]*\n", "")
change("arabyhost-wallet-transfers.php", r"add_action\(\n\t'init',\n\tstatic function \(\) \{\n\t\t// The Arabic texts.*?\n\);\n\n", "")
change("readme.txt", r" Arabic is included\.", " Every text can be translated on translate.wordpress.org.")
P
