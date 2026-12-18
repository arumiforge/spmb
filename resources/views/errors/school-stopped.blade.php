{{-- The school's pages are stopped by its subscription (D-232): no school data, plain Indonesian. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title ?? __('BillingSekolah.stopped.title') }}</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; font-family: system-ui, sans-serif;
               background: #f8fafc; color: #1e293b; padding: 1rem; box-sizing: border-box; }
        main { max-width: 32rem; text-align: center; }
        h1 { font-size: 1.5rem; margin: 0 0 .75rem; }
        p { margin: 0; line-height: 1.6; color: #475569; }
        .actions { margin-top: 1.5rem; display: flex; flex-wrap: wrap; gap: .75rem; justify-content: center; }
        .actions a, .actions button { font: inherit; font-size: .95rem; padding: .6rem 1rem; border-radius: .5rem;
               border: 1px solid #cbd5e1; background: #fff; color: #1e293b; text-decoration: none; cursor: pointer; }
        .actions a { background: #1e293b; border-color: #1e293b; color: #fff; }
        form { margin: 0; }
    </style>
</head>
<body>
<main>
    <h1>{{ $title ?? __('BillingSekolah.stopped.title') }}</h1>
    <p>{{ $message ?? __('BillingSekolah.stopped.message') }}</p>
    @if (! empty($payUrl))
        <p style="margin-top: .75rem">{{ __('BillingSekolah.stopped.pay') }}</p>
    @endif
    @if (! empty($payUrl) || ! empty($signedIn))
        <div class="actions">
            @if (! empty($payUrl))
                <a href="{{ $payUrl }}">{{ __('BillingSekolah.banner.action') }}</a>
            @endif
            @if (! empty($signedIn))
                <form method="post" action="{{ route('keluar', absolute: false) }}">
                    @csrf
                    <button type="submit">{{ __('BillingSekolah.stopped.signOut') }}</button>
                </form>
            @endif
        </div>
    @endif
</main>
</body>
</html>
