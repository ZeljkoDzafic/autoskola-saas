#!/usr/bin/env bash
# Smoke test protiv deploy-ovanog domena. Upotreba: scripts/smoke.sh https://vozacka.net
# Samo GET zahtjevi, bez prijave i bez podataka. Izlazni kod 1 ako ijedna provjera padne.
set -u
BASE="${1:-https://vozacka.net}"
BASE="${BASE%/}"
fail=0
check() { # opis, putanja, ocekivani status
  local code
  code=$(curl -s -o /dev/null -m 15 -w '%{http_code}' "$BASE$2")
  if [ "$code" = "$3" ]; then echo "OK   $1 ($2 -> $code)"; else echo "FAIL $1 ($2 -> $code, ocekivano $3)"; fail=1; fi
}
check "health" /up 200
check "glavna stranica" / 200
check "student manifest" /student-manifest.webmanifest 200
check "instructor manifest" /instructor-manifest.webmanifest 200
check "student prijava" /student/prijava 200
hdr=$(curl -sI -m 15 "$BASE/")
for h in strict-transport-security x-content-type-options; do
  if echo "$hdr" | grep -qi "^$h:"; then echo "OK   zaglavlje $h"; else echo "WARN zaglavlje $h nije pronadjeno"; fi
done
if [ "${BASE#https://}" != "$BASE" ]; then
  loc=$(curl -s -o /dev/null -m 15 -w '%{http_code} %{redirect_url}' "http://${BASE#https://}/")
  echo "INFO http -> $loc"
fi
exit $fail
