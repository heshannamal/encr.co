<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Sign in · Encore Web Disk</title>
    @include('pages.web_disk.styles')
</head>
<body>
<main class="login-shell">
    <section class="login-card" aria-labelledby="loginTitle">
        <div class="brand"><span class="brand-mark">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 18a5 5 0 0 1-1-9.9A7 7 0 0 1 18.5 9 4.5 4.5 0 0 1 18 18z"/><path d="M9 14h6m-3-3v6"/></svg>
        </span><span>Encore Web Disk<small>Encore Cloud storage</small></span></div>
        <h1 id="loginTitle">Welcome back</h1>
        <p class="muted">Sign in with your dedicated Web Disk credentials to access your files.</p>
        @if (!empty($error))
            <div class="error" role="alert">{{ $error }}</div>
        @endif
        <form method="POST" action="{{ route('web-disk.login') }}">
            @csrf
            <div class="field"><label for="username">Web Disk username</label>
                <input id="username" name="username" type="text" autocomplete="username" maxlength="64" placeholder="Your Web Disk username" required autofocus></div>
            <div class="field"><label for="password">Web Disk password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" maxlength="72" placeholder="Enter your password" required></div>
            <button type="submit" class="btn primary">Sign in securely</button>
        </form>
        <div class="login-footer">Use the username and password issued by your storage administrator, not your regular Encore website login. Contact your administrator to create or reset a Web Disk account.<p><a href="{{ url('/user-storage') }}">Open Encore Cloud</a></p></div>
    </section>
</main>
</body>
</html>
