#!/bin/sh
set -e
cd /var/www/html

[ -f .env ] || cp .env.example .env

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/fonts storage/logs storage/app/private storage/app/public storage/app/backups bootstrap/cache

# Saglik kayitlari APP_KEY ile sifrelenir: anahtar kalici birimde tutulur ve tum kutular aynisini kullanir.
# Bu dosya kaybolursa eski kayitlar bir daha okunamaz.
KEY_FILE=storage/app/private/docker-app.key

if [ -z "${APP_KEY:-}" ]; then
    if [ "${PRIMARY:-1}" = "1" ] && [ ! -s "$KEY_FILE" ]; then
        (umask 077 && php artisan key:generate --show > "$KEY_FILE")
    fi

    APP_KEY="$(cat "$KEY_FILE")"
    export APP_KEY
fi

# Veritabanini yalnizca ana kutu hazirlar; ilk acilista demo verisi yuklenir.
if [ "${PRIMARY:-1}" = "1" ]; then
    php artisan migrate --force

    if [ "$(php artisan tinker --execute='echo App\Models\User::count();' | tail -n 1)" = "0" ]; then
        php artisan db:seed --force
    fi

    php artisan storage:link || true
fi

exec "$@"
