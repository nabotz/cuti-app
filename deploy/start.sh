#!/bin/sh
set -eu

storage_dir=$(dirname "$CUTI_DB_PATH")
install -d -m 750 -o www-data -g www-data "$storage_dir"
exec apache2-foreground
