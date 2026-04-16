#!/bin/bash

set -euo pipefail

if [ -t 1 ]; then
    ESC="$(printf '\033')"
    RED="${ESC}[0;31m"
    GREEN="${ESC}[0;32m"
    YELLOW="${ESC}[1;33m"
    BLUE="${ESC}[0;34m"
    NC="${ESC}[0m"
else
    RED=''
    GREEN=''
    YELLOW=''
    BLUE=''
    NC=''
fi

print_header() {
    echo ""
    echo -e "${BLUE}===============================================${NC}"
    echo -e "${BLUE} $1${NC}"
    echo -e "${BLUE}===============================================${NC}"
    echo ""
}

print_success() {
    echo -e "${GREEN}✓ $1${NC}"
}

print_warning() {
    echo -e "${YELLOW}⚠ $1${NC}"
}

print_error() {
    echo -e "${RED}✗ $1${NC}"
}

get_env_value() {
    local key="$1"
    local value

    value=$(grep -E "^${key}=" .env 2>/dev/null | tail -n1 | cut -d= -f2- || true)
    value="${value%\"}"
    value="${value#\"}"
    value="${value%\'}"
    value="${value#\'}"

    echo "$value"
}

set_env_value() {
    local key="$1"
    local value="$2"

    if grep -q "^${key}=" .env 2>/dev/null; then
        if [[ "$OSTYPE" == "darwin"* ]]; then
            sed -i '' "s|^${key}=.*|${key}=${value}|" .env
        else
            sed -i "s|^${key}=.*|${key}=${value}|" .env
        fi
    else
        echo "${key}=${value}" >> .env
    fi
}

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

print_header "🚀 Bitrix24 BI Connector - CloudPub init"

if [ ! -f ".env" ]; then
    if [ -f ".env.example" ]; then
        cp .env.example .env
        print_success "Создан .env из .env.example"
    else
        print_error "Файл .env.example не найден"
        exit 1
    fi
fi

CLOUDPUB_TOKEN="$(get_env_value "CLOUDPUB_TOKEN")"
if [ -z "$CLOUDPUB_TOKEN" ] || [ "$CLOUDPUB_TOKEN" = "your_cloudpub_token_here" ]; then
    print_error "Заполни CLOUDPUB_TOKEN в .env перед запуском make dev-init"
    exit 1
fi

CLOUDPUB_IMAGE="$(get_env_value "CLOUDPUB_IMAGE")"
if [ -z "$CLOUDPUB_IMAGE" ]; then
    CLOUDPUB_IMAGE="cloudpub/cloudpub:latest"
fi

if [[ "$(uname -s)" = "Darwin" && "$(uname -m)" = "arm64" && "$CLOUDPUB_IMAGE" = "cloudpub/cloudpub:latest" ]]; then
    CLOUDPUB_IMAGE="cloudpub/cloudpub:latest-arm64"
    set_env_value "CLOUDPUB_IMAGE" "'$CLOUDPUB_IMAGE'"
    print_warning "Обнаружен Apple Silicon, переключаю CLOUDPUB_IMAGE на $CLOUDPUB_IMAGE"
fi

print_header "🌐 Подготовка Docker"
docker network inspect shared_db_network >/dev/null 2>&1 || docker network create shared_db_network >/dev/null
print_success "Сеть shared_db_network готова"

print_header "🐳 Первый запуск app + cloudpub"
COMPOSE_PROFILES=cloudpub docker-compose up -d --build app cloudpub

print_warning "Жду запуска CloudPub и получения внешнего домена..."

CLOUDPUB_DOMAIN=""
for i in {1..30}; do
    if docker ps --filter "name=cloudpubFront" --format "{{.Names}}" | grep -q "^cloudpubFront$"; then
        CLOUDPUB_DOMAIN=$(COMPOSE_PROFILES=cloudpub docker-compose logs cloudpub 2>&1 \
            | grep -Eo 'https://[A-Za-z0-9.-]+\.cloudpub\.[A-Za-z]+' \
            | head -n 1 || true)

        if [ -n "$CLOUDPUB_DOMAIN" ]; then
            break
        fi
    fi

    sleep 2
done

if [ -z "$CLOUDPUB_DOMAIN" ]; then
    print_error "Не удалось получить внешний домен CloudPub из логов"
    echo ""
    echo "Последние логи cloudpub:"
    COMPOSE_PROFILES=cloudpub docker-compose logs --tail=50 cloudpub || true
    exit 1
fi

print_success "Получен внешний домен: $CLOUDPUB_DOMAIN"

print_header "⚙ Обновление .env"
set_env_value "APP_DOMAIN" "$CLOUDPUB_DOMAIN"
print_success "APP_DOMAIN обновлен"

print_header "🔄 Перезапуск app c новым APP_DOMAIN"
docker-compose restart app
print_success "Контейнер app перезапущен"

print_header "✅ Готово"
echo "1. Внешний URL для Bitrix24:"
echo "   $CLOUDPUB_DOMAIN"
echo ""
echo "2. Для локального приложения в Bitrix24 укажи:"
echo "   Handler path: $CLOUDPUB_DOMAIN/"
echo "   Initial installation path: $CLOUDPUB_DOMAIN/install.php"
echo ""
echo "3. Нужный scope:"
echo "   biconnector"
echo ""
echo "4. Полезные команды:"
echo "   make logs"
echo "   make logs-cloudpub"
echo "   make status"
