<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>باکئەپەکان</title>
    @vite(['resources/js/app.ts'])
</head>
<body class="bg-slate-100 text-slate-900">
    <main class="mx-auto max-w-4xl px-4 py-8">
        <section class="rounded-lg bg-white p-6 shadow">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold">بەڕێوەبردنی باکئەپ</h1>
                    <p class="mt-1 text-sm text-slate-600">باکئەپی داتابەیس کە تەنها بۆ ئەدمینەکانە و بە نهێنی دەنێردرێت لە ڕێگەی بۆتی تێلێگرام.</p>
                </div>

                <div class="flex flex-col gap-3 sm:items-end">
                <form method="POST" action="{{ route('backups.toggle') }}">
                    @csrf
                    <input type="hidden" name="enabled" value="{{ $backupEnabled ? 0 : 1 }}">
                    <button class="rounded border px-4 py-2 font-semibold {{ $backupEnabled ? 'border-green-200 bg-green-50 text-green-700' : 'border-red-200 bg-red-50 text-red-700' }}">
                        {{ $backupEnabled ? 'Backup ON' : 'Backup OFF' }}
                    </button>
                </form>

                <form method="POST" action="{{ route('backups.telegram.run') }}">
                    @csrf
                    <button @disabled(! $backupEnabled) class="rounded bg-blue-700 px-4 py-2 font-semibold text-white hover:bg-blue-800 disabled:cursor-not-allowed disabled:bg-slate-400">
                        ئێستا باکئەپ بنێرە بۆ تێلێگرام
                    </button>
                </form>
                </div>
            </div>

            @if (session('success'))
                <div class="mt-5 rounded border border-green-200 bg-green-50 p-3 text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mt-5 rounded border border-red-200 bg-red-50 p-3 text-red-800">
                    {{ session('error') }}
                </div>
            @endif

            <dl class="mt-6 grid gap-4 sm:grid-cols-3">
                <div class="rounded border border-slate-200 p-4">
                    <dt class="text-sm text-slate-500">دیسکی باکئەپ</dt>
                    <dd class="mt-1 font-semibold">{{ $backupDisk }}</dd>
                </div>
                <div class="rounded border border-slate-200 p-4">
                    <dt class="text-sm text-slate-500">شوێنی ناردن</dt>
                    <dd class="mt-1 font-semibold">{{ $destination }}</dd>
                </div>
                <div class="rounded border border-slate-200 p-4">
                    <dt class="text-sm text-slate-500">دوا باکئەپ</dt>
                    <dd class="mt-1 font-semibold">
                        {{ $lastBackup ? $lastBackup['name'] : 'هێشتا هیچ باکئەپێک نەدۆزرایەوە' }}
                    </dd>
                </div>
            </dl>

            <p class="mt-6 text-sm text-slate-600">
                باکئەپە ئۆتۆماتیکییەکان هەموو ڕۆژێک کاتژمێر 2:00 دەست پێدەکەن و دەنێردرێن بۆ تێلێگرام. پاککردنەوە هەموو ڕۆژێک لە 2:30 ئەنجام دەدرێت. باکئەپەکان نهێنین و لە `public_html` خزمەتگوزاری ناکرێن.
            </p>
        </section>
    </main>
</body>
</html>
