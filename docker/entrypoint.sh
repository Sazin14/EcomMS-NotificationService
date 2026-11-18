#!/bin/sh
set -eu

cd /var/www/html

mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_FILE="${DB_DATABASE:-database/database.sqlite}"

    case "$DB_FILE" in
        /*) ;;
        *) DB_FILE="/var/www/html/$DB_FILE" ;;
    esac

    mkdir -p "$(dirname "$DB_FILE")"
    touch "$DB_FILE"
    chown www-data:www-data "$DB_FILE"
fi

chown -R www-data:www-data storage bootstrap/cache

php artisan package:discover --ansi

case "${1:-api}" in
    worker)
        # One RabbitMQ consumer. NOTIFICATION_QUEUE=notification.order | notification.inventory
        # (the old NOTIFICATION_SOURCE=order | inventory is still understood).
        QUEUE="${NOTIFICATION_QUEUE:-}"

        if [ -z "$QUEUE" ]; then
            case "${NOTIFICATION_SOURCE:-order}" in
                order) QUEUE="notification.order" ;;
                inventory) QUEUE="notification.inventory" ;;
                *)
                    echo "Invalid NOTIFICATION_SOURCE: ${NOTIFICATION_SOURCE}. Use order or inventory, or set NOTIFICATION_QUEUE." >&2
                    exit 2
                    ;;
            esac
        fi

        exec su -s /bin/sh www-data -c "exec php artisan rabbitmq:consume $QUEUE"
        ;;
    queue)
        # The e-mail sender (Laravel queue worker).
        exec su -s /bin/sh www-data -c "exec php artisan queue:work --queue=notifications --sleep=3 --tries=4 --max-time=3600"
        ;;
    scheduler)
        exec su -s /bin/sh www-data -c "exec php artisan schedule:work"
        ;;
    api)
        # php-fpm + nginx + every worker above (docker/supervisord.conf)
        export RUN_WORKERS="${RUN_WORKERS:-true}"   # false = API only (php-fpm + nginx), see docker/supervisord.conf
        exec supervisord -c /etc/supervisord.conf
        ;;
    *)
        exec "$@"
        ;;
esac
