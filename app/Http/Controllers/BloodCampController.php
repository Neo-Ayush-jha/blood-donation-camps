<?php

namespace App\Http\Controllers;

use App\Models\BloodCamp;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BloodCampController extends Controller
{
    /**
     * Display the dashboard home page.
     */
    public function index()
    {
        $today = Carbon::today()->format('Y-m-d');

        // Gathers metrics for dashboard cards
        $totalCamps = BloodCamp::count();
        $upcomingCamps = BloodCamp::where('camp_date', '>=', $today)->count();
        $todayCamps = BloodCamp::where('camp_date', '=', $today)->count();
        $statesCount = BloodCamp::distinct()->count('state');

        // State wise distribution for the visual bar chart
        $stateDistribution = BloodCamp::select('state')
            ->selectRaw('count(*) as count')
            ->groupBy('state')
            ->orderBy('count', 'desc')
            ->limit(8)
            ->get();

        // Fetch master list of states from eRaktKosh for the filter dropdown
        $statesList = [];
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            ])->timeout(5)->get('https://eraktkosh.mohfw.gov.in/BLDAHIMS/bloodbank/nearbyBB.cnt?hmode=GETSTATELIST&statetype=1');
            
            if ($response->successful()) {
                $statesList = $response->json();
            }
        } catch (\Exception $e) {
            Log::warning("Failed to fetch states from eRaktKosh API in controller: " . $e->getMessage());
        }

        // If eRaktKosh API failed, fallback to states currently present in database
        if (empty($statesList)) {
            $dbStates = BloodCamp::distinct()->pluck('state')->sort();
            foreach ($dbStates as $state) {
                if ($state) {
                    $statesList[] = [
                        'value' => $state,
                        'label' => $state
                    ];
                }
            }
        }

        return view('welcome', compact(
            'totalCamps',
            'upcomingCamps',
            'todayCamps',
            'statesCount',
            'stateDistribution',
            'statesList'
        ));
    }

    /**
     * Fetch camps JSON list with search filters.
     */
    public function getCamps(Request $request)
    {
        $query = BloodCamp::query();

        // Filter: Search query
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function($q) use ($search) {
                $q->where('camp_name', 'like', "%{$search}%")
                  ->orWhere('venue', 'like', "%{$search}%")
                  ->orWhere('blood_bank', 'like', "%{$search}%")
                  ->orWhere('organizer', 'like', "%{$search}%");
            });
        }

        // Filter: State
        if ($request->filled('state')) {
            $state = $request->input('state');
            // Check if state matches by label/name or value (eRaktKosh returns state names in row data, e.g. "Delhi")
            $query->where('state', '=', $state);
        }

        // Filter: District
        if ($request->filled('district')) {
            $district = $request->input('district');
            $query->where('district', '=', $district);
        }

        // Filter: Date
        if ($request->filled('date')) {
            $date = $request->input('date');
            $query->whereDate('camp_date', '=', $date);
        }

        // Filter: Date Scope (Default shows upcoming & recent, but can query history)
        if ($request->input('scope') === 'upcoming') {
            $query->where('camp_date', '>=', Carbon::today()->format('Y-m-d'));
        } elseif ($request->input('scope') === 'past') {
            $query->where('camp_date', '<', Carbon::today()->format('Y-m-d'));
        }

        // Order camps: upcoming camps sorted ascending, past camps sorted descending
        // For general display, sort by date ascending (closest first)
        $camps = $query->orderBy('camp_date', 'asc')
            ->orderBy('camp_time', 'asc')
            ->paginate(9);

        // Map paginated results to format nicely
        return response()->json([
            'camps' => $camps->items(),
            'current_page' => $camps->currentPage(),
            'last_page' => $camps->lastPage(),
            'total' => $camps->total()
        ]);
    }

    /**
     * Fetch unique districts currently saved in the database for a given state.
     */
    public function getDistricts(Request $request)
    {
        $state = $request->input('state');
        if (empty($state)) {
            return response()->json([]);
        }

        $districts = BloodCamp::where('state', '=', $state)
            ->distinct()
            ->orderBy('district')
            ->pluck('district')
            ->filter()
            ->values();

        return response()->json($districts);
    }

    /**
     * Trigger synchronization dynamically.
     */
    public function sync(Request $request)
    {
        $daysBack = $request->input('days_back', 1);
        $daysForward = $request->input('days_forward', 3);
        $state = $request->input('state');

        // Prepare Artisan parameters
        $params = [
            '--days-back' => $daysBack,
            '--days-forward' => $daysForward,
        ];

        if ($state) {
            // Find if the passed state value matches a state code or state label
            // We need the numeric state code to query eRaktKosh API
            $stateCode = $this->resolveStateCode($state);
            if ($stateCode) {
                $params['--state'] = $stateCode;
            }
        }

        try {
            // Call the sync camps console command
            $exitCode = Artisan::call('app:sync-camps', $params);
            $output = Artisan::output();

            // Extract numbers from console command output if possible
            preg_match('/Added: (\d+), Updated: (\d+)/', $output, $matches);
            $added = isset($matches[1]) ? (int) $matches[1] : 0;
            $updated = isset($matches[2]) ? (int) $matches[2] : 0;

            return response()->json([
                'success' => $exitCode === 0,
                'message' => 'Sync completed successfully.',
                'added' => $added,
                'updated' => $updated,
                'details' => trim($output)
            ]);
        } catch (\Exception $e) {
            Log::error("Manual sync failed: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to synchronize camps: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Helper to resolve a state name (e.g. "Delhi") to its state code (e.g. "97").
     */
    private function resolveStateCode($stateIdentifier)
    {
        // If it is already numeric, return it
        if (is_numeric($stateIdentifier)) {
            return $stateIdentifier;
        }

        // Fetch state list mapping
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
            ])->get('https://eraktkosh.mohfw.gov.in/BLDAHIMS/bloodbank/nearbyBB.cnt?hmode=GETSTATELIST&statetype=1');
            
            if ($response->successful()) {
                $states = $response->json();
                foreach ($states as $s) {
                    if (strcasecmp($s['label'], $stateIdentifier) === 0 || strcasecmp($s['value'], $stateIdentifier) === 0) {
                        return $s['value'];
                    }
                }
            }
        } catch (\Exception $e) {
            Log::warning("Failed to resolve state code: " . $e->getMessage());
        }

        return null;
    }
}
