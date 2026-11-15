#!/usr/bin/env bash
# Одноразовая MySQL только в GitHub Actions. Пароль создаётся на время задания.
set -euo pipefail
test "${GITHUB_ACTIONS:-}" = true
test -n "${GITHUB_ENV:-}"
password=$(openssl rand -hex 32)
echo "::add-mask::$password"
printf 'CHECK_DB_NAME=qa_ci
CHECK_RESTORE_DB_NAME=qa_ci_restore
CHECK_DB_USER=root
CHECK_DB_PASSWORD=%s
TORGIZEMLEY_TEST_PASSWORD=%s
' "$password" "$password" >> "$GITHUB_ENV"
docker run --detach --name qa-ci-mysql --publish 127.0.0.1:3306:3306 --env MYSQL_ROOT_PASSWORD="$password" --env MYSQL_DATABASE=qa_ci mysql:8.0 > /dev/null
ready=false
for attempt in $(seq 1 90); do
  if docker exec --env MYSQL_PWD="$password" qa-ci-mysql mysql --host=127.0.0.1 --user=root --execute='SELECT 1' > /dev/null 2>&1; then ready=true; break; fi
  sleep 2
done
test "$ready" = true
docker exec --env MYSQL_PWD="$password" qa-ci-mysql mysql --host=127.0.0.1 --user=root --execute='CREATE DATABASE qa_ci_restore CHARACTER SET utf8mb4; CREATE DATABASE torgizemley_ci CHARACTER SET utf8mb4;'
unset password
