#!/usr/bin/env bash
# Measure server response time for arrivalcards.com pages.
# Usage: scripts/measure-speed.sh [runs] [base-url]
# ttfb = server time to first byte (what the fixes target); total = full download.
RUNS="${1:-5}"
BASE="${2:-https://www.arrivalcards.com}"
PAGES=("/" "/en/about" "/en/country/usa" "/assets/css/style.css")

for page in "${PAGES[@]}"; do
  echo "== $BASE$page"
  sum=0
  for i in $(seq 1 "$RUNS"); do
    read -r ttfb total code < <(curl -s -o /dev/null -A "Mozilla/5.0" \
      -w "%{time_starttransfer} %{time_total} %{http_code}\n" "$BASE$page")
    printf "  run %d: ttfb=%.2fs total=%.2fs http=%s\n" "$i" "$ttfb" "$total" "$code"
    sum=$(awk -v s="$sum" -v t="$ttfb" 'BEGIN{print s+t}')
  done
  awk -v s="$sum" -v n="$RUNS" 'BEGIN{printf "  avg ttfb: %.2fs\n", s/n}'
done
