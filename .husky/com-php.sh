#!/usr/bin/env sh
# Roda um comando PHP do projeto no PHP da máquina ou, se não der, na imagem Docker de cobertura.
# Uso: .husky/com-php.sh composer lint
imagem=boilerplate-inertia-cobertura

# Cobertura precisa de pcov ou xdebug; o resto roda em qualquer PHP.
case "$*" in
  *coverage*) teste='exit(extension_loaded("pcov") || extension_loaded("xdebug") ? 0 : 1);' ;;
  *) teste='exit(0);' ;;
esac

if command -v php >/dev/null 2>&1 && command -v composer >/dev/null 2>&1 && php -r "$teste"; then
  exec "$@"
fi

if docker image inspect "$imagem" >/dev/null 2>&1; then
  exec docker run --rm --cpus 2 --user "$(id -u):$(id -g)" -e HOME=/tmp -v "$PWD":/app -w /app "$imagem" "$@"
fi

echo "Não consegui rodar \"$*\": falta PHP com Composer (e pcov ou xdebug, para a cobertura) nesta máquina" >&2
echo "e também não achei a imagem Docker \"$imagem\". Com o Docker ligado, crie a imagem e tente de novo:" >&2
echo "  docker build -t $imagem -f Dockerfile.coverage ." >&2
echo "  docker run --rm -v \"\$PWD\":/app $imagem composer install" >&2
exit 1
