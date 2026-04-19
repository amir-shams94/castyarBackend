<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مستندات API — Castyar</title>
    <style>
        :root {
            --bg: #0f1419;
            --card: #1a2332;
            --text: #e6edf3;
            --muted: #8b949e;
            --accent: #58a6ff;
            --get: #3fb950;
            --post: #d29922;
            --patch: #a371f7;
            --delete: #f85149;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, sans-serif;
            background: var(--bg);
            color: var(--text);
            margin: 0;
            padding: 1rem 2rem 3rem;
            line-height: 1.6;
        }
        h1 {
            font-size: 1.75rem;
            margin-bottom: 0.5rem;
        }
        .subtitle {
            color: var(--muted);
            margin-bottom: 2rem;
        }
        .group {
            margin-bottom: 2.5rem;
        }
        .group-title {
            font-size: 1.25rem;
            color: var(--accent);
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid var(--card);
        }
        .endpoint {
            background: var(--card);
            border-radius: 8px;
            padding: 0.75rem 1rem;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .method {
            font-weight: 700;
            min-width: 4rem;
            text-align: center;
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
        }
        .method-get { background: rgba(63, 185, 80, 0.2); color: var(--get); }
        .method-post { background: rgba(210, 153, 34, 0.2); color: var(--post); }
        .method-patch { background: rgba(163, 113, 247, 0.2); color: var(--patch); }
        .method-delete { background: rgba(248, 81, 73, 0.2); color: var(--delete); }
        .method-any { background: rgba(139, 148, 158, 0.2); color: var(--muted); }
        .uri {
            font-family: ui-monospace, monospace;
            font-size: 0.95rem;
        }
        .auth-badge {
            font-size: 0.75rem;
            background: rgba(88, 166, 255, 0.2);
            color: var(--accent);
            padding: 0.15rem 0.5rem;
            border-radius: 4px;
        }
        .subtitle code {
            background: var(--card);
            padding: 0.1rem 0.4rem;
            border-radius: 4px;
            font-size: 0.9em;
        }
    </style>
</head>
<body>
    <h1>مستندات API</h1>
    <p class="subtitle">Castyar Backend — به‌روزرسانی خودکار از روی routes (هر بار با افزودن endpoint جدید در <code>routes/api.php</code> این صفحه به‌روز می‌شود)</p>

    @foreach($routesByGroup as $group => $items)
        <section class="group">
            <h2 class="group-title">{{ $group }}</h2>
            @foreach($items as $r)
                <div class="endpoint">
                    @php
                        $methods = explode('|', $r['method']);
                        $main = $methods[0];
                        $isAuth = in_array('auth:sanctum', $r['middleware'] ?? []);
                    @endphp
                    <span class="method method-{{ strtolower($main) }}">{{ $main }}</span>
                    <span class="uri">/{{ $r['uri'] }}</span>
                    @if($isAuth)
                        <span class="auth-badge">نیاز به لاگین</span>
                    @endif
                </div>
            @endforeach
        </section>
    @endforeach
</body>
</html>
