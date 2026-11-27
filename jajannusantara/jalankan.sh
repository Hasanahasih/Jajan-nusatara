#!/bin/sh
cd "$(dirname "$0")"
echo "Website berjalan di http://localhost:8000 (Ctrl+C untuk berhenti)"
php -S localhost:8000 -t .
