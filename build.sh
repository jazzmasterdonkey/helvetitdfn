#!/bin/sh
# Builds module_helvetitdfn-<version>.zip (folder "helvetitdfn" at the zip root; no tests, no dev files).
set -e
cd "$(dirname "$0")"
V=$(sed -n "s/.*\$this->version = '\([^']*\)'.*/\1/p" core/modules/modHelvetiTDFN.class.php)
[ -n "$V" ] || { echo "version not found"; exit 1; }
T=$(mktemp -d); mkdir "$T/helvetitdfn"
cp -r admin class core langs lib ChangeLog.md LICENSE README.md README-*.md "$T/helvetitdfn/"
# Dolibarr reads README-fr_CH.md, then README-fr.md: short names are for the Swiss locales
for l in fr_FR de_DE it_IT; do cp "README-$l.md" "$T/helvetitdfn/README-${l%_*}.md"; done
(cd "$T" && zip -qr "module_helvetitdfn-$V.zip" helvetitdfn)
mv "$T/module_helvetitdfn-$V.zip" .
rm -rf "$T"
echo "module_helvetitdfn-$V.zip"
