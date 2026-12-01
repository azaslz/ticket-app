{{--
    共通レイアウト（全画面これを使う）

    <x-layout title="マイチケット">
        <x-slot:sidebar> 左側のパネル </x-slot:sidebar>
        メインの内容
    </x-layout>

    props:
      title  … タブのタイトル & 画面名
      back   … 戻るリンク ['url' => ..., 'label' => ...]（任意。メイン上部に表示）
      width  … 画面の横幅（サイドバーがあるときは常に wide）
               wide   … サイドバーあり・表（標準）
               medium … 縦に並ぶ一覧・詳細
               narrow … フォーム・完了・メニュー・ログイン
    slots:
      sidebar … 左カラム（省略すると1カラム表示）
--}}
@props([
    'title' => '',
    'back'  => null,
    'width' => 'wide',
])

@php
    $widths = ['wide' => 'max-w-6xl', 'medium' => 'max-w-3xl', 'narrow' => 'max-w-xl'];
    $container = isset($sidebar) ? 'max-w-6xl' : ($widths[$width] ?? 'max-w-6xl');
@endphp

<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ? $title . ' | ' : '' }}TICKET HUB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Zen+Kaku+Gothic+New:wght@400;500;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">

    {{-- ── メニューの中身（ログイン状態・役職で切り替え） ──
         ・ルートがまだ無い画面は自動で非表示。担当者が下のルート名でルートを作ると自動で出る
         ・項目を足すときは $add('表示名', 'ルート名', '現在地として光らせるルートのパターン') を1行足す --}}
    @php
        $loggedIn  = session()->has('acount_id');
        $position  = session('position_name');
        $menuItems = [['label' => 'トップ', 'url' => url('/'), 'active' => request()->is('/')]];
        $add = function (string $label, string $route, array|string|null $active = null) use (&$menuItems) {
            if (Route::has($route)) {
                $menuItems[] = [
                    'label'  => $label,
                    'url'    => route($route),
                    'active' => request()->routeIs(...(array) ($active ?? $route)),
                ];
            }
        };

        if (!$loggedIn) {
            $add('イベント一覧', 'events.index', 'events.*');
            $add('ログイン', 'login');
            $add('アカウント登録', 'register');
        } elseif ($position === '企業') {
            $add('企業ページ', 'company.index', 'company.*');
        } elseif ($position === '管理者') {
            $add('管理者ページ', 'admin.index', 'admin.*');
        } else {
            $add('イベント一覧', 'events.index', 'events.*');
            $add('マイページ', 'mypage');
            $add('マイチケット', 'myticket.index', ['myticket.*', 'myqr.*']);
            $add('マイメール', 'mymail.index', 'mymail.*');
            $add('マイファンクラブ', 'myfanclub.index', ['myfanclub.*', 'fanclub.*']);
            $add('パスワード変更', 'password.change', 'password.*');
        }
    @endphp

    {{-- ── ヘッダー ── --}}
    <header class="sticky top-0 z-10 border-b border-line bg-surface/90 backdrop-blur">
        <div class="relative mx-auto flex h-16 max-w-6xl items-center justify-center px-4">
            {{-- 左端：メニューボタン --}}
            <button type="button" data-menu-open
                    class="absolute left-4 rounded-full p-1 text-muted transition-colors hover:text-ink focus-visible:outline-2 focus-visible:outline-primary"
                    aria-label="メニューを開く" aria-controls="site-menu" aria-expanded="false" title="メニュー">
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h16"/>
                </svg>
            </button>

            <a href="{{ url('/') }}" class="flex items-center gap-2 text-ink">
                {{-- チケット型のロゴマーク --}}
                <svg class="h-5 w-5 text-primary" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M3 6.5A1.5 1.5 0 0 1 4.5 5h15A1.5 1.5 0 0 1 21 6.5V9a2 2 0 0 0 0 4v2.5a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 15.5V13a2 2 0 0 0 0-4V6.5Zm11 .5v1.5h1.5V7H14Zm0 3.25v1.5h1.5v-1.5H14Zm0 3.25v1.5h1.5V13.5H14Z" transform="translate(0 1)"/>
                </svg>
                <span class="text-base font-bold tracking-[0.2em]">TICKET HUB</span>
            </a>

            {{-- 右端：マイメール・マイページ --}}
            <div class="absolute right-4 flex items-center gap-1">
                <a href="{{ Route::has('mymail.index') ? route('mymail.index') : '#' }}"
                   class="rounded-full p-1 transition-colors hover:text-ink focus-visible:outline-2 focus-visible:outline-primary {{ request()->routeIs('mymail.*') ? 'text-primary' : 'text-muted' }}"
                   aria-label="マイメール" title="マイメール">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M1.5 8.67v8.58a3 3 0 0 0 3 3h15a3 3 0 0 0 3-3V8.67l-8.928 5.493a3 3 0 0 1-3.144 0L1.5 8.67Z"/>
                        <path d="M22.5 6.908V6.75a3 3 0 0 0-3-3h-15a3 3 0 0 0-3 3v.158l9.714 5.978a1.5 1.5 0 0 0 1.572 0L22.5 6.908Z"/>
                    </svg>
                </a>

                <a href="{{ Route::has('mypage') ? route('mypage') : '#' }}"
                   class="rounded-full p-1 text-muted transition-colors hover:text-ink focus-visible:outline-2 focus-visible:outline-primary"
                   aria-label="マイページ" title="マイページ">
                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M18.685 19.097A9.723 9.723 0 0 0 21.75 12c0-5.385-4.365-9.75-9.75-9.75S2.25 6.615 2.25 12a9.723 9.723 0 0 0 3.065 7.097A9.716 9.716 0 0 0 12 21.75a9.716 9.716 0 0 0 6.685-2.653Zm-12.54-1.285A7.486 7.486 0 0 1 12 15a7.486 7.486 0 0 1 5.855 2.812A8.224 8.224 0 0 1 12 20.25a8.224 8.224 0 0 1-5.855-2.438ZM15.75 9a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" clip-rule="evenodd"/>
                    </svg>
                </a>
            </div>
        </div>
    </header>

    {{-- ── メニュー（左から出るパネル） ── --}}
    <dialog id="site-menu" aria-label="メニュー"
            class="m-0 h-dvh max-h-dvh w-72 max-w-full bg-surface p-0 text-ink shadow-xl backdrop:bg-ink/40">
        <div class="flex h-full flex-col">
            <div class="flex h-16 items-center justify-between border-b border-line px-4">
                <span class="text-sm text-muted">{{ $loggedIn ? session('acount_name') . ' さん' : 'ゲスト' }}</span>
                <button type="button" data-menu-close
                        class="rounded-full p-1 text-muted transition-colors hover:text-ink focus-visible:outline-2 focus-visible:outline-primary"
                        aria-label="メニューを閉じる">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                        <path d="M6 6l12 12M18 6L6 18"/>
                    </svg>
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto py-2" aria-label="サイト内メニュー">
                <ul>
                    @foreach ($menuItems as $item)
                        <li>
                            <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif
                               class="block px-5 py-3 text-sm transition-colors hover:bg-page focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary {{ $item['active'] ? 'bg-primary-light font-bold text-primary' : 'text-ink' }}">
                                {{ $item['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            @if ($loggedIn && Route::has('logout'))
                <form method="POST" action="{{ route('logout') }}" class="border-t border-line p-3">
                    @csrf
                    <button type="submit"
                            class="w-full rounded-md px-3 py-2 text-left text-sm text-danger transition-colors hover:bg-danger-light focus-visible:outline-2 focus-visible:outline-primary">
                        ログアウト
                    </button>
                </form>
            @endif
        </div>
    </dialog>

    {{-- ── コンテンツ ── --}}
    <div class="mx-auto {{ $container }} px-4 py-8
                {{ isset($sidebar) ? 'grid gap-8 md:grid-cols-[232px_1fr]' : '' }}">

        @isset($sidebar)
            <aside class="space-y-4 md:sticky md:top-24 md:self-start">
                @if ($title)
                    <h1 class="text-2xl font-bold tracking-wide text-ink">{{ $title }}</h1>
                @endif
                {{ $sidebar }}
            </aside>
        @endisset

        <main class="min-w-0 space-y-5">
            @if (!isset($sidebar) && $title)
                <h1 class="text-2xl font-bold tracking-wide text-ink">{{ $title }}</h1>
            @endif

            @if ($back)
                <a href="{{ $back['url'] }}" class="inline-flex items-center gap-1 text-sm text-muted transition-colors hover:text-primary">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M17 10a.75.75 0 0 1-.75.75H5.612l4.158 3.96a.75.75 0 1 1-1.04 1.08l-5.5-5.25a.75.75 0 0 1 0-1.08l5.5-5.25a.75.75 0 1 1 1.04 1.08L5.612 9.25H16.25A.75.75 0 0 1 17 10Z" clip-rule="evenodd"/>
                    </svg>
                    {{ $back['label'] ?? '戻る' }}
                </a>
            @endif

            {{-- 他画面からのメッセージ（->with('error'|'success', '...')）を自動表示 --}}
            @if (session('error'))
                <x-alert type="error">{{ session('error') }}</x-alert>
            @endif
            @if (session('success'))
                <x-alert type="success">{{ session('success') }}</x-alert>
            @endif

            {{ $slot }}
        </main>
    </div>
    <script>
        // メニューの開閉（Esc キーと、パネルの外側クリックでも閉じる）
        (function () {
            const menu = document.getElementById('site-menu');
            const openButton = document.querySelector('[data-menu-open]');
            if (!menu || !openButton) return;
            openButton.addEventListener('click', function () {
                menu.showModal();
                openButton.setAttribute('aria-expanded', 'true');
            });
            menu.querySelector('[data-menu-close]').addEventListener('click', function () { menu.close(); });
            menu.addEventListener('click', function (e) { if (e.target === menu) menu.close(); });
            menu.addEventListener('close', function () { openButton.setAttribute('aria-expanded', 'false'); });
        })();
    </script>
</body>
</html>
