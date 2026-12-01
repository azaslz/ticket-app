<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 役職チェック（決められた役職の人だけ画面を開けるようにする）
 *
 * routes/web.php でルートのグループに付けて使う。
 *   Route::middleware('position:企業')->group(...)          … 企業の人だけ
 *   Route::middleware('position:企業,管理者')->group(...)   … 企業か管理者
 *
 * 役職は、ログイン画面がセッションに保存した position_name（POSITION.Position_name）で判定する。
 * - ログインしていない → ログイン画面へ（「ログインしてください。」）
 * - 役職が違う         → トップへ（「このページは企業の方専用です。」など）
 */
class EnsurePosition
{
    public function handle(Request $request, Closure $next, string ...$positions): Response
    {
        if (!$request->session()->has('acount_id')) {
            return redirect()->route('login')->with('error', 'ログインしてください。');
        }

        if (!in_array($request->session()->get('position_name'), $positions, true)) {
            return redirect('/')->with('error', 'このページは' . implode('・', $positions) . 'の方専用です。');
        }

        return $next($request);
    }
}
