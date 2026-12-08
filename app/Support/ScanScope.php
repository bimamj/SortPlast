<?php

namespace App\Support;

use App\Models\PlasticType;
use App\Models\Scan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ScanScope
{
    public static function plasticCatalog(): array
    {
        $rows = PlasticType::orderBy('resin_number')->get();
        if ($rows->isEmpty()) {
            return config('plastics.classes', []);
        }

        return $rows->mapWithKeys(fn (PlasticType $plastic) => [
            $plastic->code => $plastic->toFrontendArray(),
        ])->all();
    }

    public static function queryForActor(Request $request): Builder
    {
        if ($user = $request->user()) {
            return Scan::query()->where('user_id', $user->id);
        }

        $guestIds = self::guestScanIds($request);
        if (empty($guestIds)) {
            return Scan::query()->whereRaw('1 = 0');
        }

        return Scan::query()
            ->whereNull('user_id')
            ->whereIn('id', $guestIds);
    }

    public static function ownsScan(Request $request, Scan $scan): bool
    {
        if ($user = $request->user()) {
            return $scan->user_id !== null && (int) $scan->user_id === (int) $user->id;
        }

        return $scan->user_id === null
            && in_array((int) $scan->id, self::guestScanIds($request), true);
    }

    public static function guestScanIds(Request $request): array
    {
        $raw = (array) $request->session()->get('guest_scan_ids', []);

        return array_values(array_unique(array_map('intval', array_filter($raw, 'is_numeric'))));
    }

    public static function rememberGuestScan(Request $request, int $scanId): void
    {
        if ($request->user()) {
            return;
        }

        $ids = self::guestScanIds($request);
        if (! in_array($scanId, $ids, true)) {
            $ids[] = $scanId;
            $request->session()->put('guest_scan_ids', $ids);
        }
    }

    public static function forgetGuestScan(Request $request, int $scanId): void
    {
        $ids = array_values(array_filter(
            self::guestScanIds($request),
            fn (int $id) => $id !== $scanId
        ));

        $request->session()->put('guest_scan_ids', $ids);
    }

    public static function claimGuestScansForUser(Request $request, User $user): int
    {
        $ids = self::guestScanIds($request);
        if (empty($ids)) {
            return 0;
        }

        $moved = Scan::query()
            ->whereNull('user_id')
            ->whereIn('id', $ids)
            ->update(['user_id' => $user->id]);

        $request->session()->forget('guest_scan_ids');

        return $moved;
    }
}
