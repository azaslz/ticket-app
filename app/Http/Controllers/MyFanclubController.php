<?php

namespace App\Http\Controllers;

use App\Support\FanclubStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View as ViewFinder;
use Illuminate\View\View;

/**
 * マイファンクラブ・ファンクラブ加入・退会（設計者：K）
 *
 * 統合時の変更（F）
 * - ログイン中のユーザーは auth() ではなく、ログイン画面がセッションに入れた acount_id を使う
 * - テーブル・列名を本番 DB（FANCLUB / JOINFC）に合わせ、読み書きは App\Support\FanclubStore にまとめた
 *   （ダミーモードでも動く）
 * - 加入・退会の画面（fanclubs/join, fanclubs/leave）がまだ無いあいだは「準備中」でマイファンクラブに戻す
 */
class MyFanclubController extends Controller
{
    /** マイファンクラブ（加入中の一覧） */
    public function index(Request $request): View|RedirectResponse
    {
        $acountId = MyTicketController::currentAcountId($request);
        if (!$acountId) {
            return redirect()->route('login')->with('error', 'ログインしてください。');
        }

        return view('myfanclub', [
            'memberships' => FanclubStore::activeMemberships($acountId),
            'canJoin'     => ViewFinder::exists('fanclubs.join'),
            'canLeave'    => ViewFinder::exists('fanclubs.leave'),
        ]);
    }

    /** ファンクラブ加入（選ぶ画面） */
    public function joinForm(Request $request): View|RedirectResponse
    {
        $acountId = MyTicketController::currentAcountId($request);
        if (!$acountId) {
            return redirect()->route('login')->with('error', 'ログインしてください。');
        }
        if (!ViewFinder::exists('fanclubs.join')) {
            return $this->notReady();
        }

        $joinedIds = FanclubStore::activeMemberships($acountId)->pluck('Fanclub_id')->all();

        return view('fanclubs.join', [
            'fanclubs'          => FanclubStore::fanclubs()->whereNotIn('Fanclub_id', $joinedIds)->values(),
            'selectedFanclubId' => $request->integer('fanclub_id'),
        ]);
    }

    /** ファンクラブ加入（選んで「加入する」） */
    public function joinSelected(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'fanclub_id' => ['required', 'integer'],
        ]);

        return $this->join($request, (int) $data['fanclub_id']);
    }

    /** ファンクラブ退会（確認画面） */
    public function leaveForm(Request $request, int $fanclub): View|RedirectResponse
    {
        $acountId = MyTicketController::currentAcountId($request);
        if (!$acountId) {
            return redirect()->route('login')->with('error', 'ログインしてください。');
        }
        if (!ViewFinder::exists('fanclubs.leave')) {
            return $this->notReady();
        }

        $membership = FanclubStore::activeMemberships($acountId)->firstWhere('Fanclub_id', $fanclub);
        abort_unless($membership, 404);

        return view('fanclubs.leave', [
            'fanclub'    => FanclubStore::findFanclub($fanclub),
            'fanclubId'  => $fanclub,
            'membership' => $membership,
        ]);
    }

    /** 加入する */
    public function join(Request $request, int $fanclub): RedirectResponse
    {
        $acountId = MyTicketController::currentAcountId($request);
        if (!$acountId) {
            return redirect()->route('login')->with('error', 'ログインしてください。');
        }

        $club = FanclubStore::findFanclub($fanclub);
        abort_unless($club, 404);

        if (FanclubStore::isMember($acountId, $fanclub)) {
            return back()->withInput()->with('error', 'このファンクラブには既に加入しています。');
        }

        FanclubStore::join($acountId, $fanclub);

        return redirect()->route('myfanclub.index')->with('success', $club->Fanclub_name . 'に加入しました。');
    }

    /** 退会する */
    public function leave(Request $request, int $fanclub): RedirectResponse
    {
        $acountId = MyTicketController::currentAcountId($request);
        if (!$acountId) {
            return redirect()->route('login')->with('error', 'ログインしてください。');
        }

        abort_unless(FanclubStore::findFanclub($fanclub), 404);

        if (!FanclubStore::leave($acountId, $fanclub)) {
            return redirect()->route('myfanclub.index')->with('error', '選択されたユーザーは既にこのファンクラブを退会しています。');
        }

        return redirect()->route('myfanclub.index')->with('success', 'ファンクラブへの退会が完了しました。');
    }

    private function notReady(): RedirectResponse
    {
        return redirect()->route('myfanclub.index')->with('error', 'この画面は準備中です。');
    }
}
