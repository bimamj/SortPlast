<?php

namespace App\Http\Controllers;

use App\Models\PlasticType;
use App\Models\Scan;
use App\Services\PlasticDetectorClient;
use App\Support\ScanScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ScanController extends Controller
{
    public function create(): View
    {
        return view('scan', [
            'plastics' => ScanScope::plasticCatalog(),
            'confThreshold' => config('services.django_ml.threshold', 0.78),
        ]);
    }

    public function store(Request $request, PlasticDetectorClient $detector): JsonResponse
    {
        $validated = $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $file = $validated['image'];
        $path = $file->store('scans', 'public');
        $absolutePath = Storage::disk('public')->path($path);

        $result = $detector->detect($absolutePath, $file->getClientOriginalName() ?: 'scan.jpg');

        if (! ($result['ok'] ?? false)) {
            Storage::disk('public')->delete($path);

            return response()->json([
                'status' => 'failed',
                'message' => $result['error'] ?? 'Could not reach the detection service.',
            ], (int) ($result['status'] ?? 503));
        }

        $detections = $result['detections'] ?? [];
        if (empty($detections)) {
            $scan = Scan::create([
                'user_id' => $request->user()?->id,
                'plastic_type_id' => null,
                'image_path' => $path,
                'confidence' => 0.0,
                'bbox_json' => null,
                'status' => 'not_found',
            ]);

            ScanScope::rememberGuestScan($request, $scan->id);

            return response()->json([
                'status' => 'not_found',
                'scan_id' => $scan->id,
                'scan_url' => route('scans.show', $scan),
                'message' => 'No recycling sign detected at or above the 0.78 confidence threshold.',
            ]);
        }

        $top = $detections[0];
        $label = strtoupper((string) ($top['label'] ?? ''));
        $plasticType = PlasticType::where('code', $label)->first();

        $scan = Scan::create([
            'user_id' => $request->user()?->id,
            'plastic_type_id' => $plasticType?->id,
            'image_path' => $path,
            'confidence' => (float) ($top['confidence'] ?? 0.0),
            'bbox_json' => is_array($top['bbox'] ?? null) ? array_values($top['bbox']) : null,
            'status' => $plasticType ? 'detected' : 'not_found',
        ]);

        ScanScope::rememberGuestScan($request, $scan->id);

        return response()->json([
            'status' => $scan->status,
            'scan_id' => $scan->id,
            'redirect_url' => route('scans.show', $scan),
        ]);
    }

    public function show(Request $request, string $scan): View
    {
        $record = ctype_digit($scan)
            ? Scan::with('plasticType')->find((int) $scan)
            : null;

        if ($record && ! ScanScope::ownsScan($request, $record)) {
            abort(404);
        }

        return view('scans.show', [
            'scanId' => $scan,
            'scan' => $record,
            'plastics' => ScanScope::plasticCatalog(),
        ]);
    }

    public function destroy(Request $request, Scan $scan): RedirectResponse
    {
        if (! ScanScope::ownsScan($request, $scan)) {
            abort(404);
        }

        Storage::disk('public')->delete($scan->image_path);
        $scanId = $scan->id;
        $scan->delete();

        ScanScope::forgetGuestScan($request, $scanId);

        return redirect()
            ->route('history.index')
            ->with('status', 'Scan record deleted.');
    }
}
