<?php

namespace App\Http\Controllers;

use App\Support\ScanScope;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $plastics = ScanScope::plasticCatalog();

        $baseQuery = ScanScope::queryForActor($request);
        $totalScans = (clone $baseQuery)->count();
        $detectedScans = (clone $baseQuery)
            ->with('plasticType')
            ->where('status', 'detected')
            ->whereNotNull('plastic_type_id')
            ->get();

        $detectedCount = $detectedScans->count();
        $unrecognizedCount = max(0, $totalScans - $detectedCount);

        $topPlastic = null;
        $recyclableRatio = null;
        $recyclableCount = 0;

        if ($detectedCount > 0) {
            $counts = [];
            foreach ($detectedScans as $scan) {
                $code = $scan->plasticType?->code;
                if ($code) {
                    $counts[$code] = ($counts[$code] ?? 0) + 1;
                }
                if ($scan->plasticType?->is_recyclable) {
                    $recyclableCount++;
                }
            }

            if (! empty($counts)) {
                arsort($counts);
                $topCode = (string) array_key_first($counts);
                $topPlastic = [
                    'code' => $topCode,
                    'resin_number' => $plastics[$topCode]['resin_number'] ?? null,
                    'count' => $counts[$topCode],
                ];
            }

            $recyclableRatio = (int) round(($recyclableCount / $detectedCount) * 100);
        }

        $recentScans = (clone $baseQuery)
            ->with('plasticType')
            ->latest()
            ->limit(5)
            ->get();

        return view('home', [
            'plastics' => $plastics,
            'totalScans' => $totalScans,
            'detectedCount' => $detectedCount,
            'unrecognizedCount' => $unrecognizedCount,
            'topPlastic' => $topPlastic,
            'recyclableRatio' => $recyclableRatio,
            'recyclableCount' => $recyclableCount,
            'recentScans' => $recentScans,
        ]);
    }
}
