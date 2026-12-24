<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'طباعة')</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            @page { margin: 4mm; }
        }
    </style>
</head>
<body class="bg-slate-100 py-6">
    <div class="no-print mx-auto mb-4 flex max-w-[80mm] justify-center gap-2">
        <button type="button" onclick="window.print()" class="btn btn-primary btn-sm">طباعة</button>
        <button type="button" onclick="window.close()" class="btn btn-ghost btn-sm">إغلاق</button>
    </div>
    @yield('content')
</body>
</html>