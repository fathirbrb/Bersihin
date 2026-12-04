#!/bin/sh
set -eu

mkdir -p vercel-static
cp -R public/css public/img vercel-static/
cp public/favicon.ico public/robots.txt vercel-static/
