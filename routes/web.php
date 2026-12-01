<?php

use Illuminate\Support\Facades\Route;

// トップ（ヘッダーの「TICKET HUB」もここに来る）
// ※ トップページができるまでは、マイチケットへ移動させる。できたらこの1行を差し替える
Route::get('/', function () {
    session()->reflash();   // 移動先でもメッセージ（「このページは企業の方専用です。」など）を表示できるように残す
    return redirect()->route('myticket.index');
});

// ログイン（画面 ／ ログインボタン ／ ログアウト）
Route::get('/login', [\App\Http\Controllers\LoginController::class, 'show'])
    ->name('login');
Route::post('/login', [\App\Http\Controllers\LoginController::class, 'login'])
    ->name('login.attempt');
Route::post('/logout', [\App\Http\Controllers\LoginController::class, 'logout'])
    ->name('logout');

// マイチケット一覧（フィルタ・ソートは GET パラメータで受け取る）
Route::get('/myticket', [\App\Http\Controllers\MyTicketController::class, 'index'])
    ->name('myticket.index');

// マイQR（表示：/myqr?ticket_id=… ／ 更新ボタン：POST）
Route::get('/myqr', [\App\Http\Controllers\MyQrController::class, 'show'])
    ->name('myqr.show');
Route::post('/myqr/refresh', [\App\Http\Controllers\MyQrController::class, 'refresh'])
    ->name('myqr.refresh');

// マイメール（一覧 ／ 本文：/mymail/{Email_id}）
Route::get('/mymail', [\App\Http\Controllers\MyMailController::class, 'index'])
    ->name('mymail.index');
Route::get('/mymail/{emailId}', [\App\Http\Controllers\MyMailController::class, 'show'])
    ->whereNumber('emailId')
    ->name('mymail.show');

// マイファンクラブ・加入・退会（設計者：K）
// ※ 加入・退会・検索の画面（fanclubs/*, search/*）が無いあいだは「準備中」でマイファンクラブに戻る
Route::get('/myfanclub', [\App\Http\Controllers\MyFanclubController::class, 'index'])
    ->name('myfanclub.index');
Route::get('/myfanclub/join', [\App\Http\Controllers\MyFanclubController::class, 'joinForm'])
    ->name('myfanclub.join.form');
Route::post('/myfanclub/join', [\App\Http\Controllers\MyFanclubController::class, 'joinSelected'])
    ->name('myfanclub.join.selected');
Route::post('/myfanclub/{fanclub}/join', [\App\Http\Controllers\MyFanclubController::class, 'join'])
    ->whereNumber('fanclub')
    ->name('myfanclub.join');
Route::get('/myfanclub/{fanclub}/leave', [\App\Http\Controllers\MyFanclubController::class, 'leaveForm'])
    ->whereNumber('fanclub')
    ->name('myfanclub.leave.form');
Route::post('/myfanclub/{fanclub}/leave', [\App\Http\Controllers\MyFanclubController::class, 'leave'])
    ->whereNumber('fanclub')
    ->name('myfanclub.leave');
Route::get('/myfanclub/search/users', [\App\Http\Controllers\FanclubSearchController::class, 'users'])
    ->name('myfanclub.search.users');
Route::get('/myfanclub/search/artists', [\App\Http\Controllers\FanclubSearchController::class, 'artists'])
    ->name('myfanclub.search.artists');

// ───────────────────────────────────────────────
// 企業の画面（企業の人だけ開ける。URL は /company/...、ルート名は company.〇〇 になる）
// ※ 企業画面のルートは、必ずこのグループの中に書く。外に書くと一般ユーザーも開けてしまう
// ※ ルート名は ->name('index') のように「company.」を付けずに書く（自動で company.index になる）
// 例：
//   Route::get('/', [\App\Http\Controllers\CompanyController::class, 'index'])->name('index');               // /company        → company.index（企業ページ）
//   Route::get('/events', [\App\Http\Controllers\CompanyEventController::class, 'index'])->name('events.index'); // /company/events → company.events.index
// ───────────────────────────────────────────────
Route::middleware('position:企業')->prefix('company')->name('company.')->group(function () {
    // ここに企業画面のルートを書く
});

// UI 見本ページ・開発用の操作（開発中だけ表示。本番 APP_ENV=production では 404 になる）
if (app()->environment('local')) {
    // ダミーのメールをすべて未読に戻す
    Route::get('/mymail/reset', [\App\Http\Controllers\MyMailController::class, 'resetDummy'])
        ->name('mymail.reset');

    Route::view('/ui', 'ui.index');
    Route::get('/ui/{pattern}', fn (string $pattern) => view('ui.' . $pattern))
        ->whereIn('pattern', ['list', 'detail', 'form', 'complete', 'menu', 'table']);
}
