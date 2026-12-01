<?php

namespace App\Http\Controllers;

use App\Support\FanclubStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View as ViewFinder;
use Illuminate\View\View;

/**
 * 加入・退会のときのユーザー検索・アーティスト（ファンクラブ）検索（設計者：K）
 *
 * 統合時の変更（F）：auth() → セッションの acount_id、本番 DB（FANCLUB / JOINFC）の列名、
 * 画面（search/users, search/artists）がまだ無いあいだは「準備中」でマイファンクラブに戻す
 */
class FanclubSearchController extends Controller
{
    public function users(Request $request): View|RedirectResponse
    {
        $acountId = MyTicketController::currentAcountId($request);
        if (!$acountId) {
            return redirect()->route('login')->with('error', 'ログインしてください。');
        }
        if (!ViewFinder::exists('search.users')) {
            return redirect()->route('myfanclub.index')->with('error', 'この画面は準備中です。');
        }

        $flow = $request->query('flow', 'join');
        abort_unless(in_array($flow, ['join', 'leave'], true), 404);

        $fanclubId = $request->integer('fanclub_id');
        if ($flow === 'leave') {
            abort_unless($fanclubId > 0 && FanclubStore::isMember($acountId, $fanclubId), 404);
        }

        $selectionUrl = $flow === 'join'
            ? route('myfanclub.join.form', array_filter(['fanclub_id' => $fanclubId ?: null]))
            : route('myfanclub.leave.form', $fanclubId);

        return view('search.users', [
            'user' => (object) [
                'Acount_id'   => $acountId,
                'Acount_name' => $request->session()->get('acount_name'),
            ],
            'flow'         => $flow,
            'selectionUrl' => $selectionUrl,
        ]);
    }

    public function artists(Request $request): View|RedirectResponse
    {
        $acountId = MyTicketController::currentAcountId($request);
        if (!$acountId) {
            return redirect()->route('login')->with('error', 'ログインしてください。');
        }
        if (!ViewFinder::exists('search.artists')) {
            return redirect()->route('myfanclub.index')->with('error', 'この画面は準備中です。');
        }

        $flow = $request->query('flow', 'join');
        abort_unless(in_array($flow, ['join', 'leave'], true), 404);

        $memberships = FanclubStore::activeMemberships($acountId);
        $fanclubs = $flow === 'join'
            ? FanclubStore::fanclubs()->whereNotIn('Fanclub_id', $memberships->pluck('Fanclub_id')->all())->values()
            : $memberships;

        return view('search.artists', [
            'fanclubs' => $fanclubs,
            'flow'     => $flow,
        ]);
    }
}
