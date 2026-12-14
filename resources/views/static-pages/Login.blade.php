<!doctype html>
<html lang="ja">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="description" content="株式会社ハイクラスの業務管理システム">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="HIKARAS">
  <meta property="og:title" content="HIKARAS | ログイン">
  <meta property="og:description" content="株式会社ハイクラスの業務管理システム">
  <meta property="og:url" content="{{ route('login') }}">
  <meta property="og:image" content="{{ asset('images/hikaras-logo.jpeg') }}">
  <meta property="og:image:width" content="1408">
  <meta property="og:image:height" content="768">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="HIKARAS | ログイン">
  <meta name="twitter:description" content="株式会社ハイクラスの業務管理システム">
  <meta name="twitter:image" content="{{ asset('images/hikaras-logo.jpeg') }}">
  <title>HIKARAS | ログイン</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+JP:wght@400;500;700&display=swap" rel="stylesheet">
  @vite(['resources/css/static-design.css', 'resources/js/static-design.js'])
</head>
<body class="page page--login" data-static-screen="Login">
    <div class="app-root">
      <div class="screen">
        <div class="layout-072">
          <div class="utility-006">
            <img src="{{ asset('images/hikaras-logo.jpeg') }}" alt="HIKARAS 業務管理システム" class="hikaras-login-logo">
            <h1 class="text-155">HIKARAS</h1>
            <div class="text-075">業務管理システム</div>
          </div>
          <form method="POST" action="{{ route('login.store') }}" class="layout-158">
            @csrf
            <div class="layout-055"><label for="lg-mail" class="text-042">メールアドレス</label><input id="lg-mail" name="email" type="email" value="{{ old('email') }}" autocomplete="username" placeholder="例:hanako@example.com" required="" class="text-076"></div>
            <div class="layout-055"><label for="lg-pass" class="text-042">パスワード</label><input id="lg-pass" name="password" type="password" autocomplete="current-password" required="" class="text-076"></div>
            @if (session('status'))<p role="status" class="text-157">{{ session('status') }}</p>@endif
            @error('email')<p role="alert" class="text-157">{{ $message }}</p>@enderror
            <label class="control-048"><input name="remember" value="1" type="checkbox" checked="" class="space-009">ログインしたままにする</label><button type="submit" class="control-004">ログイン</button><a href="{{ route('password.request') }}" class="text-156">パスワードを忘れた方</a></form>
          <p class="text-157">アカウントは社員からの招待で作成されます。<br>依頼や出勤確認は、メール・LINEのリンクから<br>ログインせずに回答できます。</p></div>
      </div>
    </div>
    
    
    <x-page-utilities />
  </body>
</html>
