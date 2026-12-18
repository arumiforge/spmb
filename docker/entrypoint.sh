#!/bin/sh
# SPMB container entrypoint: one image, the role is the command (D-200).
#
#   web (default; `octane` is the same)  Laravel Octane on FrankenPHP in worker mode, HTTP only on :8000
#   horizon                              queue workers: Laravel Horizon, or `queue:work` on every queue while
#                                        Horizon is not installed yet (it arrives in a later stage)
#   scheduler                            `php artisan schedule:work`
#   migrate                              central and reference migrations, then every school database
#   anything else                        executed as given
#
# The container runs read-only on the servers: bootstrap/cache, storage/framework and storage/logs are tmpfs, so the
# caches are rebuilt from the runtime environment (app.env) at every start. SPMB_OPTIMIZE=false skips that.
#
# Workers (web): OCTANE_WORKERS, a fixed number (default 4). Do not count the host's cores: on a shared server
# `web` has no CPU limit ("users first", D-200), so `auto` would start one worker per host core. `auto` is still
# accepted and uses the container's CPU limit when one is set. OCTANE_MAX_REQUESTS recycles a worker (default 500).
set -eu

cd /app

cpu_count() {
    quota=max
    period=0
    if [ -r /sys/fs/cgroup/cpu.max ]; then
        # cgroup v2: `200000 100000` means 2 CPUs, `max 100000` means no limit.
        read -r quota period < /sys/fs/cgroup/cpu.max || true
    elif [ -r /sys/fs/cgroup/cpu/cpu.cfs_quota_us ]; then
        # cgroup v1: a quota of -1 means no limit.
        quota="$(cat /sys/fs/cgroup/cpu/cpu.cfs_quota_us)"
        period="$(cat /sys/fs/cgroup/cpu/cpu.cfs_period_us)"
        [ "$quota" -gt 0 ] || quota=max
    fi
    cpus="$(nproc)"
    if [ "$quota" != "max" ] && [ "$period" -gt 0 ]; then
        limit=$(( (quota + period - 1) / period ))
        [ "$limit" -lt "$cpus" ] && cpus="$limit"
    fi
    echo "$cpus"
}

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

if [ "${SPMB_OPTIMIZE:-true}" = "true" ]; then
    php artisan optimize --no-interaction >/dev/null
fi

role="${1:-web}"
[ "$#" -gt 0 ] && shift

case "$role" in
    web | octane)
        workers="${OCTANE_WORKERS:-4}"
        if [ "$workers" = "auto" ]; then
            workers="$(cpu_count)"
        fi
        exec php artisan octane:frankenphp \
            --host=0.0.0.0 \
            --port=8000 \
            --admin-host=127.0.0.1 \
            --workers="$workers" \
            --max-requests="${OCTANE_MAX_REQUESTS:-500}" \
            "$@"
        ;;
    horizon)
        if [ -d vendor/laravel/horizon ]; then
            exec php artisan horizon "$@"
        fi
        # The queues of rewrite plan §2.4 in priority order, with `high` first and `low` last.
        echo "spmb-entrypoint: Horizon is not installed; running queue:work on every queue instead" >&2
        exec php artisan queue:work redis \
            --queue=high,default,messages,pdf,provisioning,maintenance,low \
            --sleep=3 --tries=3 --max-time=3600 \
            "$@"
        ;;
    scheduler)
        exec php artisan schedule:work "$@"
        ;;
    migrate)
        php artisan migrate --force --no-interaction
        php artisan migrate --force --no-interaction --database=reference --path=database/migrations/reference
        exec php artisan spmb:school:migrate --no-interaction "$@"
        ;;
    *)
        exec "$role" "$@"
        ;;
esac
