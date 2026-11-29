@props(['code', 'title', 'message'])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..600;1,9..40,400..600&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen flex items-center justify-center bg-canvas px-5 text-ink">
    <main class="py-8 text-center">
        <p class="font-display text-5xl font-extrabold text-accent tabular-nums">{{ $code }}</p>
        <h1 class="mt-3 font-display text-2xl font-extrabold text-ink">{{ $title }}</h1>
        <p class="mt-2 text-sm text-ink-muted">{{ $message }}</p>
        <a href="/" class="transition-control mt-6 inline-flex min-h-11 items-center justify-center rounded-full bg-ink px-5 text-sm font-medium text-white hover:bg-ink-hover">Kembali ke Beranda</a>
    </main>
</body>
</html>
