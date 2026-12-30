#!/usr/bin/env bash
set -euo pipefail

version="${1:-}"

if [[ -z "$version" ]]; then
    echo "Usage: $0 <version>" >&2
    echo "Example: $0 v1.0.0" >&2
    exit 1
fi

if [[ ! "$version" =~ ^v[0-9]+\.[0-9]+\.[0-9]+(-[0-9A-Za-z.-]+)?(\+[0-9A-Za-z.-]+)?$ ]]; then
    echo "Version must look like v1.0.0 (for example v1.0.0 or v1.0.0-beta.1)." >&2
    exit 1
fi

root_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$root_dir"

for required in vendor/autoload.php public/build/manifest.json; do
    if [[ ! -f "$required" ]]; then
        echo "Missing $required. Run 'composer install --no-dev --optimize-autoloader' and 'npm ci && npm run build' first." >&2
        exit 1
    fi
done

dist_dir="$root_dir/dist"
archive="$dist_dir/rbvams-$version.zip"
staging="$(mktemp -d)"
trap 'rm -rf "$staging"' EXIT

rsync -a \
    --exclude='.git' \
    --exclude='.github' \
    --exclude='.pack' \
    --exclude='dist' \
    --exclude='.env' \
    --exclude='.env.backup' \
    --exclude='.env.production' \
    --exclude='.env.local' \
    --exclude='.phpunit.result.cache' \
    --exclude='.phpunit.cache' \
    --exclude='node_modules/' \
    --exclude='rbvams-platform.zip' \
    --exclude='*.pid' \
    --exclude='storage/logs/*' \
    --exclude='storage/framework/cache/*' \
    --exclude='storage/framework/sessions/*' \
    --exclude='storage/framework/views/*' \
    --exclude='storage/framework/testing/*' \
    --exclude='storage/app/installed.lock' \
    --exclude='storage/app/public/*' \
    --exclude='storage/app/private/*' \
    --exclude='bootstrap/cache/*.php' \
    --exclude='public/hot' \
    --exclude='public/storage' \
    --exclude='*.log' \
    ./ "$staging/rbvams/"

# Keep the empty runtime folders in the archive.
while IFS= read -r file; do
    if [[ -f "$file" ]]; then
        mkdir -p "$staging/rbvams/$(dirname "$file")"
        cp "$file" "$staging/rbvams/$file"
    fi
done < <(git ls-files 'storage/**/.gitignore' 'storage/.gitignore' 'bootstrap/cache/.gitignore' | sort -u)

printf '%s\n' "$version" > "$staging/rbvams/VERSION"

# Match the permissions of a fresh Linux checkout so shared hosts can read the files.
find "$staging/rbvams" -type d -exec chmod 755 {} +
find "$staging/rbvams" -type f -exec chmod 644 {} +
while IFS= read -r file; do
    if [[ -f "$staging/rbvams/$file" ]]; then
        chmod 755 "$staging/rbvams/$file"
    fi
done < <(git ls-files -s | awk '$1 == "100755" { print $4 }')

mkdir -p "$dist_dir"
rm -f "$archive" "$archive.sha256"
(cd "$staging" && zip -r -q -9 -X "$archive" rbvams)
(cd "$dist_dir" && sha256sum "$(basename "$archive")" > "$(basename "$archive").sha256")

echo "Built $archive"
cat "$archive.sha256"
