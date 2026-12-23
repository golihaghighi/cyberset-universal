#!/usr/bin/env bash
# Run only in the isolated GitHub job against its disposable MySQL service.
# Optional: WP_VERSION with PHP_VERSION installs and requires those versions. DB_PREFIX separates a second run.
set -euo pipefail
test "${GITHUB_ACTIONS:-}" = true
case "$PROVIDER" in core|wordpress-seo|seo-by-rank-math) ;; *) exit 2 ;; esac
ROOT="$PWD"
SITE="$(mktemp -d "$RUNNER_TEMP/cs-wp.XXXXXXXX")"
CLI="$SITE/../wp-cli.phar"
BASE=http://127.0.0.1:8899
curl --fail --silent --show-error --location --retry 3 https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar -o "$CLI"
cd "$SITE"
wp() { php "$CLI" "$@"; }
wp core download ${WP_VERSION:+--version="$WP_VERSION"}
wp core verify-checksums
wp config create --dbname=cs_test --dbuser=cs_smoke --dbpass="$MYSQL_PASSWORD" --dbhost=127.0.0.1:3306 --dbprefix="${DB_PREFIX:-wp_}"
wp config set DISABLE_WP_CRON true --raw
wp core install --url="$BASE" --title='Theme Smoke Test' --admin_user=local_editor --admin_password="$(openssl rand -hex 24)" --admin_email='qa@example.org' --skip-email
wp theme install "$ROOT/dist/cyberset-universal.zip" --activate
wp plugin install classic-editor --activate
wp plugin install "$ROOT/dist/cyberset-dashboard.zip" --activate
wp plugin is-active cyberset-dashboard
if [ "$PROVIDER" != core ]; then
  wp plugin install "$PROVIDER" --activate
  wp plugin is-active "$PROVIDER"
fi
wp rewrite structure '/%postname%/'
wp option update blog_public 1
wp core version
if [ -n "${WP_VERSION:-}" ]; then
  test "$(wp core version)" = "$WP_VERSION"
  test "$(php -r 'echo PHP_MAJOR_VERSION, ".", PHP_MINOR_VERSION;')" = "$PHP_VERSION"
fi
wp plugin list --fields=name,status,version
provider="$(wp eval 'echo csu_search_provider();')"
case "$PROVIDER:$provider" in
  core:core|wordpress-seo:yoast|seo-by-rank-math:rank-math) ;;
  *) echo "Provider mismatch: $provider"; exit 1 ;;
esac
php -S 127.0.0.1:8899 index.php > "$RUNNER_TEMP/cs-http.log" 2>&1 &
PID=$!
trap 'kill "$PID" 2>/dev/null || true' EXIT
for kind in post page; do
  wp post create "$ROOT/examples/answer-fragment.html" --post_type="$kind" --post_name="contrast-$kind" --post_title="Contrast $kind" --post_status=publish --post_author=1
  url="$BASE/contrast-$kind/"
  curl --silent --show-error --fail --retry 2 --retry-connrefused --max-time 60 "$url" -o "$RUNNER_TEMP/$kind.html"
  python3 "$ROOT/tests/check_page.py" "$RUNNER_TEMP/$kind.html" "$url" "$kind"
done

wp eval-file "$ROOT/tests/dashboard.php" --user=1
