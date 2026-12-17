#!/bin/sh
# SPMB container entrypoint.
#
# 1. Caches config, routes, events and views from the runtime environment (`php artisan optimize`); the build
#    cannot do it because the environment (app.env on the server) only exists at runtime. SPMB_OPTIMIZE=false skips it.
# 2. `octane` (the default command) starts Laravel Octane on FrankenPHP in worker mode, HTTP only on :8000.
#    OCTANE_WORKERS: number of PHP workers; default = CPUs available to the container (cgroup CPU limit if set).
#    OCTANE_MAX_REQUESTS: requests per worker before it is recycled (default 500).
#    Anything else is executed as given, e.g. `php artisan horizon` or `php artisan schedule:work`.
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

if [ "${SPMB_OPTIMIZE:-true}" = "true" ]; then
    php artisan optimize --no-interaction
fi

if [ "${1:-octane}" = "octane" ]; then
    [ "$#" -gt 0 ] && shift
    workers="${OCTANE_WORKERS:-auto}"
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
fi

exec "$@"
