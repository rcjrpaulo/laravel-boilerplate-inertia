#!/usr/bin/env sh
# Runs a PHP command of the project with the PHP on this machine or, when that is not possible, in the coverage Docker image.
# Usage: .husky/with-php.sh composer lint
image=boilerplate-inertia-coverage

# Coverage needs pcov or xdebug; everything else runs on any PHP.
case "$*" in
  *coverage*) check='exit(extension_loaded("pcov") || extension_loaded("xdebug") ? 0 : 1);' ;;
  *) check='exit(0);' ;;
esac

if command -v php >/dev/null 2>&1 && command -v composer >/dev/null 2>&1 && php -r "$check"; then
  exec "$@"
fi

if docker image inspect "$image" >/dev/null 2>&1; then
  exec docker run --rm --cpus 2 --user "$(id -u):$(id -g)" -e HOME=/tmp -v "$PWD":/app -w /app "$image" "$@"
fi

echo "Could not run \"$*\": this machine has no PHP with Composer (and pcov or xdebug, for coverage)" >&2
echo "and the Docker image \"$image\" was not found either. With Docker running, build the image and try again:" >&2
echo "  docker build -t $image -f Dockerfile.coverage ." >&2
echo "  docker run --rm -v \"\$PWD\":/app $image composer install" >&2
exit 1
