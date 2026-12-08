#!/bin/bash
# usage: run.sh <name> <url> <mobile|desktop>
cd "$(dirname "$0")"
extra=""; [ "$3" = desktop ] && extra="--preset=desktop"
node node_modules/lighthouse/cli/index.js "$2" $extra --output=json --output-path="./$1.json" --quiet --chrome-flags="--headless=new --no-sandbox --disable-gpu" --only-categories=performance,accessibility,best-practices,seo > "$1.log" 2>&1
