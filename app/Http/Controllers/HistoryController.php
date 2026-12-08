<?php

namespace App\Http\Controllers;

use App\Support\ScanScope;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function index(Request $request): View
    {
        $selectedType = strtoupper((string) $request->query('type', 'ALL'));
        $plastics = ScanScope::plasticCatalog();
        $allowedFilters = array_merge(['ALL', 'NOT_FOUND'], array_keys($plastics));

        if (! in_array($selectedType, $allowedFilters, true)) {
            $selectedType = 'ALL';
        }

        $baseQuery = ScanScope::queryForActor($request);
        $totalUserScans = (clone $baseQuery)->count();

        $filteredQuery = (clone $baseQuery)->with('plasticType')->latest();
        if ($selectedType === 'NOT_FOUND') {
            $filteredQuery->where('status', '!=', 'detected');
        } elseif ($selectedType !== 'ALL') {
            $filteredQuery->where('status', 'detected')
                ->whereHas('plasticType', fn ($q) => $q->where('code', $selectedType));
        }

        $scans = $filteredQuery->paginate(6)->withQueryString();

        return view('history', [
            'plastics' => $plastics,
            'selectedType' => $selectedType,
            'scans' => $scans,
            'totalUserScans' => $totalUserScans,
        ]);
    }
}
