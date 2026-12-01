{{--
    マイファンクラブ（設計者：K）
    パターン：表（ui/table）。統合時に F が x-layout と部品に置き換え、本番 DB の列名に合わせた
    加入・退会のボタンは、その画面（fanclubs/join, fanclubs/leave）ができると自動で表示される
--}}
<x-layout title="マイファンクラブ">

    <x-section title="加入中のファンクラブ" description="あなたのファンクラブ加入状況を確認できます">
        @if ($canJoin)
            <x-slot:action><x-button size="sm" href="{{ route('myfanclub.join.form') }}">ファンクラブ加入</x-button></x-slot:action>
        @endif

        @if ($memberships->isEmpty())
            <x-empty>
                加入しているファンクラブはありません
                @if ($canJoin)
                    <x-slot:hint>「ファンクラブ加入」から加入手続きを行えます</x-slot:hint>
                @endif
            </x-empty>
        @else
            <x-table>
                <thead>
                    <tr>
                        <th>ファンクラブ名</th>
                        <th>加入日</th>
                        <th>有効期限</th>
                        <th>加入状態</th>
                        @if ($canLeave)<th></th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($memberships as $membership)
                        <tr>
                            <td class="font-medium">{{ $membership->Fanclub_name ?? 'ファンクラブ ' . $membership->Fanclub_id }}</td>
                            <td class="whitespace-nowrap tabular-nums">{{ Format::date($membership->Joinfc_join_day) }}</td>
                            <td class="whitespace-nowrap tabular-nums">{{ Format::date($membership->Joinfc_limit) }}</td>
                            <td><x-badge color="success">{{ $membership->Joinfc_status }}</x-badge></td>
                            @if ($canLeave)
                                <td class="text-right">
                                    <x-button size="sm" variant="outline" href="{{ route('myfanclub.leave.form', $membership->Fanclub_id) }}">退会手続き</x-button>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
    </x-section>

    <p class="text-center text-xs text-muted">加入情報はログイン中のアカウントに紐づいています。</p>
</x-layout>
