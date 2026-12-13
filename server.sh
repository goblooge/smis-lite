#!/bin/bash

PORT=${1:-8000}

DIR="$(cd "$(dirname "$0")" && pwd)"

echo "Starting PHP server..."

echo "http://localhost:$PORT"

php -S 0.0.0.0:$PORT -t "$DIR" "$DIR/index.php"