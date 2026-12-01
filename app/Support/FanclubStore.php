<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * ファンクラブ（FANCLUB）と加入状況（JOINFC）の読み書き
 *
 * K が作ったマイファンクラブ・加入・退会の処理を、本番 DB（database/sql/schema.sql）の
 * テーブル名・列名に合わせてまとめたもの。ダミーモードのときは DummyData とセッションを使う。
 *
 * 「加入中」とみなす条件：Joinfc_status が「加入中」かつ Joinfc_limit（有効期限）が今日以降
 * 退会したときは行を消さず、Joinfc_status を「退会」にする（再加入は同じ行を「加入中」に戻す）
 */
class FanclubStore
{
    public const ACTIVE = '加入中';
    public const LEFT   = '退会';

    /** ダミーモードで加入・退会した結果を入れておくセッションのキー */
    private const DUMMY_KEY = 'dummy_joinfc';

    /** すべてのファンクラブ（名前順）。各要素は Fanclub_id, Fanclub_name */
    public static function fanclubs(): Collection
    {
        if (config('ticket.use_dummy')) {
            return collect(DummyData::fanclubs())->map(fn ($r) => (object) $r)->sortBy('Fanclub_name')->values();
        }

        return DB::table('FANCLUB')->orderBy('Fanclub_name')->get();
    }

    /** 1件（無ければ null） */
    public static function findFanclub(int $fanclubId): ?object
    {
        return self::fanclubs()->firstWhere('Fanclub_id', $fanclubId);
    }

    /**
     * 指定ユーザーが今加入しているファンクラブ（加入日の新しい順）
     * 各要素は Acount_id, Fanclub_id, Fanclub_name, Joinfc_join_day, Joinfc_limit, Joinfc_status
     */
    public static function activeMemberships(int $acountId): Collection
    {
        $today = today()->format('Y-m-d');

        if (config('ticket.use_dummy')) {
            $names = self::fanclubs()->keyBy('Fanclub_id');

            return self::dummyRows()
                ->where('Acount_id', $acountId)
                ->where('Joinfc_status', self::ACTIVE)
                ->filter(fn ($r) => $r['Joinfc_limit'] >= $today)
                ->map(fn ($r) => (object) ($r + ['Fanclub_name' => $names->get($r['Fanclub_id'])->Fanclub_name ?? null]))
                ->sortByDesc('Joinfc_join_day')
                ->values();
        }

        return DB::table('JOINFC')
            ->leftJoin('FANCLUB', 'JOINFC.Fanclub_id', '=', 'FANCLUB.Fanclub_id')
            ->where('JOINFC.Acount_id', $acountId)
            ->where('JOINFC.Joinfc_status', self::ACTIVE)
            ->where('JOINFC.Joinfc_limit', '>=', $today)
            ->orderByDesc('JOINFC.Joinfc_join_day')
            ->select(['JOINFC.*', 'FANCLUB.Fanclub_name'])
            ->get();
    }

    /** 加入中か */
    public static function isMember(int $acountId, int $fanclubId): bool
    {
        return self::activeMemberships($acountId)->contains('Fanclub_id', $fanclubId);
    }

    /** 加入（同じファンクラブの行があれば「加入中」に戻し、期限を延ばす） */
    public static function join(int $acountId, int $fanclubId): void
    {
        $values = [
            'Joinfc_join_day' => today()->format('Y-m-d'),
            'Joinfc_limit'    => today()->addMonths(config('ticket.fanclub_months', 12))->format('Y-m-d'),
            'Joinfc_status'   => self::ACTIVE,
        ];

        if (config('ticket.use_dummy')) {
            $rows = self::dummyRows()
                ->reject(fn ($r) => $r['Acount_id'] === $acountId && $r['Fanclub_id'] === $fanclubId)
                ->push(['Acount_id' => $acountId, 'Fanclub_id' => $fanclubId] + $values);
            session()->put(self::DUMMY_KEY, $rows->values()->all());
            return;
        }

        DB::table('JOINFC')->updateOrInsert(['Acount_id' => $acountId, 'Fanclub_id' => $fanclubId], $values);
    }

    /** 退会（行は残して「退会」にする）。退会できたら true、もともと加入していなければ false */
    public static function leave(int $acountId, int $fanclubId): bool
    {
        if (!self::isMember($acountId, $fanclubId)) {
            return false;
        }

        if (config('ticket.use_dummy')) {
            $rows = self::dummyRows()->map(function ($r) use ($acountId, $fanclubId) {
                if ($r['Acount_id'] === $acountId && $r['Fanclub_id'] === $fanclubId) {
                    $r['Joinfc_status'] = self::LEFT;
                }
                return $r;
            });
            session()->put(self::DUMMY_KEY, $rows->all());
            return true;
        }

        DB::table('JOINFC')
            ->where('Acount_id', $acountId)
            ->where('Fanclub_id', $fanclubId)
            ->update(['Joinfc_status' => self::LEFT]);
        return true;
    }

    /** ダミーの JOINFC（加入・退会した結果があればそちら） */
    private static function dummyRows(): Collection
    {
        return collect(session()->get(self::DUMMY_KEY, DummyData::joinfcs()));
    }
}
