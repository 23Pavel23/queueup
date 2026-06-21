#!/bin/sh
set -e

DOMAIN1="pablo52.ai-info.ru"
DOMAIN2="api.pablo52.ai-info.ru"
DAYS=825

cd "$(dirname "$0")"

for DOMAIN in "$DOMAIN1" "$DOMAIN2"; do
    if [ -f "$DOMAIN.crt" ]; then
        echo "Сертификат для $DOMAIN уже существует, пропускаю."
        continue
    fi

    echo "Генерирую самоподписанный сертификат для $DOMAIN..."
    openssl req -x509 -nodes -days "$DAYS" -newkey rsa:2048 \
        -keyout "$DOMAIN.key" \
        -out "$DOMAIN.crt" \
        -subj "/C=RU/ST=Sverdlovsk/L=Yekaterinburg/O=QueueUp/CN=$DOMAIN"
done

echo "Готово."
