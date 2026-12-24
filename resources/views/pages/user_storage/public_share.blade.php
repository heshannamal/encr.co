<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $item->name }} — Encore Cloud</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:#f5f7fb;color:#172033;font-family:Arial,sans-serif}.share-card{width:min(480px,100%);padding:32px;border:1px solid #e0e5ef;border-radius:18px;background:#fff;box-shadow:0 18px 50px rgba(28,36,58,.12);text-align:center}.brand{color:#5144df;font-size:13px;font-weight:800;text-transform:uppercase}.icon{display:grid;place-items:center;width:72px;height:72px;margin:24px auto;border-radius:18px;background:#efedff;color:#5144df;font-size:32px}.name{margin:0 0 8px;font-size:22px;word-break:break-word}.meta{margin:0 0 24px;color:#7d879c;font-size:13px}.field{width:100%;height:44px;margin-bottom:12px;padding:0 13px;border:1px solid #dfe4ef;border-radius:10px}.button{display:inline-flex;align-items:center;justify-content:center;width:100%;height:44px;border:0;border-radius:10px;background:#5144df;color:#fff;font-weight:800;text-decoration:none}.error{margin-bottom:12px;color:#bd3f4d;font-size:13px}.owner{margin-top:20px;color:#9199aa;font-size:12px}
    </style>
</head>
<body>
    <main class="share-card">
        <div class="brand">Encore Cloud</div>
        <div class="icon">☁</div>
        <h1 class="name">{{ $item->name }}</h1>
        <p class="meta">{{ $item->is_directory ? __('Shared folder') : strtoupper($item->extension ?: __('File')) }}</p>

        @if (!$unlocked)
            @if ($errors->any())<div class="error">{{ $errors->first() }}</div>@endif
            <form method="POST" action="{{ route('user-storage.public.unlock', $share->public_token) }}">
                @csrf
                <input class="field" type="password" name="password" placeholder="{{ __('Enter share password') }}" required autofocus>
                <button class="button" type="submit">{{ __('Unlock') }}</button>
            </form>
        @else
            <a class="button" href="{{ route('user-storage.public.download', $share->public_token) }}">{{ $item->is_directory ? __('Download ZIP') : __('Download file') }}</a>
        @endif

        <div class="owner">{{ __('Shared by') }} {{ optional($share->owner)->name }}</div>
    </main>
</body>
</html>
