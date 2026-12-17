{{--
    Every 5xx (500, 503 during maintenance…). Deliberately standalone: no
    layout, no settings, no @vite — whatever broke may be exactly the database
    or the build manifest, and the error page must not fail the same way.
--}}
<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Временен проблем — РАТО</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f4f8f2;
               color: #164a41; font-family: ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif; }
        main { max-width: 32rem; padding: 2rem; text-align: center; }
        h1 { font-size: 1.75rem; margin: 0.5rem 0 1rem; }
        p { line-height: 1.6; opacity: 0.8; }
        a { color: #164a41; font-weight: 600; }
    </style>
</head>
<body>
    <main>
        <p>Грешка {{ $exception->getStatusCode() }}</p>
        <h1>Сайтът временно не отговаря</h1>
        <p>Опитайте отново след малко. Ако бързате, обадете ни се — магазинът работи нормално.</p>
        <p><a href="/">Към началната страница</a></p>
    </main>
</body>
</html>
