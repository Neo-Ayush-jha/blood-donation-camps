<?php

namespace App\Console\Commands;

use App\Models\BloodCamp;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SyncCamps extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:sync-camps 
                            {--days-back=1 : Number of days back to sync} 
                            {--days-forward=7 : Number of days forward to sync} 
                            {--state= : Specific state code to sync}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync blood donation camps from eRaktKosh portal';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $daysBack = (int) $this->option('days-back');
        $daysForward = (int) $this->option('days-forward');
        $specificState = $this->option('state');

        $this->info("Starting blood donation camps sync...");
        $this->info("Range: -{$daysBack} to +{$daysForward} days.");

        // Step 1: Fetch state list
        $this->info("Fetching state list from eRaktKosh...");
        try {
            $statesResponse = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            ])->get('https://eraktkosh.mohfw.gov.in/BLDAHIMS/bloodbank/nearbyBB.cnt?hmode=GETSTATELIST&statetype=1');

            if ($statesResponse->failed()) {
                $this->error("Failed to fetch state list from eRaktKosh.");
                return 1;
            }

            $states = $statesResponse->json();
        } catch (\Exception $e) {
            $this->error("Error fetching state list: " . $e->getMessage());
            return 1;
        }

        if (empty($states)) {
            $this->error("No states found.");
            return 1;
        }

        // Filter states if a specific state is requested
        if ($specificState) {
            $states = array_filter($states, function ($s) use ($specificState) {
                return $s['value'] == $specificState;
            });
            if (empty($states)) {
                $this->error("Requested state code {$specificState} not found in the state list.");
                return 1;
            }
        }

        // Step 2: Generate date list
        $dates = [];
        for ($i = -$daysBack; $i <= $daysForward; $i++) {
            $dates[] = Carbon::now()->addDays($i)->format('Y-m-d');
        }

        $totalAdded = 0;
        $totalUpdated = 0;

        // Step 3: Loop states and dates
        foreach ($states as $state) {
            $stateCode = $state['value'];
            $stateName = $state['label'];
            $this->info("Syncing camps for state: {$stateName} ({$stateCode})...");

            foreach ($dates as $date) {
                $this->line("  Querying date: {$date}...");
                try {
                    $url = "https://eraktkosh.mohfw.gov.in/BLDAHIMS/bloodbank/nearbyBB.cnt?hmode=GETNEARBYCAMPS&stateCode={$stateCode}&districtCode=-1&campDate={$date}";
                    $response = Http::withHeaders([
                        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                    ])->get($url);

                    if ($response->failed()) {
                        $this->warn("    Failed query for state {$stateCode} on {$date}");
                        continue;
                    }

                    $json = $response->json();
                    if (!isset($json['data']) || !is_array($json['data'])) {
                        continue;
                    }

                    $campsData = $json['data'];
                    foreach ($campsData as $row) {
                        if (count($row) < 11) {
                            continue;
                        }

                        // Parse Date
                        $rawDateHtml = $row[1];
                        $dateStr = trim(explode('<br/>', $rawDateHtml)[0]);
                        $campDateFormatted = Carbon::parse($dateStr)->format('Y-m-d');

                        $campName = trim(strip_tags($row[2]));
                        $venue = trim(strip_tags($row[3]));
                        $stateVal = trim(strip_tags($row[4]));
                        $districtVal = trim(strip_tags($row[5]));
                        $contact = trim(strip_tags($row[6]));
                        $bloodBank = trim(strip_tags($row[7]));
                        $organizer = trim(strip_tags($row[8]));
                        
                        // Parse Registration Link & Camp ID
                        $regLinkHtml = $row[9];
                        $registerUrl = null;
                        $campId = null;
                        
                        if (preg_match('/href=[\'"]([^\'"]+)[\'"]/', $regLinkHtml, $matches)) {
                            $registerUrl = $matches[1];
                            if (str_starts_with($registerUrl, '/')) {
                                $registerUrl = 'https://eraktkosh.mohfw.gov.in' . $registerUrl;
                            }
                            
                            if (preg_match('/campid=([0-9]+)/', $registerUrl, $campMatches)) {
                                $campId = $campMatches[1];
                            }
                        }

                        if (!$campId) {
                            $campId = md5($campName . $campDateFormatted . $venue);
                        }

                        $campTime = trim(strip_tags($row[10]));

                        // Save or Update in DB
                        $camp = BloodCamp::updateOrCreate(
                            ['source_camp_id' => $campId],
                            [
                                'source' => 'eRaktKosh',
                                'camp_name' => $campName,
                                'camp_date' => $campDateFormatted,
                                'camp_time' => $campTime,
                                'venue' => $venue,
                                'state' => $stateVal ?: $stateName,
                                'district' => $districtVal,
                                'contact_number' => $contact ?: null,
                                'blood_bank' => $bloodBank,
                                'organizer' => $organizer ?: null,
                                'register_link' => $registerUrl ?: null,
                            ]
                        );

                        if ($camp->wasRecentlyCreated) {
                            $totalAdded++;
                        } else {
                            $totalUpdated++;
                        }
                    }
                } catch (\Exception $e) {
                    $this->error("    Error parsing state {$stateCode} on {$date}: " . $e->getMessage());
                }

                // Small delay to respect server rate limits (100ms)
                usleep(100000);
            }
        }

        $this->info("Sync completed! Added: {$totalAdded}, Updated: {$totalUpdated}");
        return 0;
    }
}
