<!DOCTYPE html>
<html lang="en" class="h-full bg-gray-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>RaktSeva - Blood Donation Camps India Aggregator</title>
    
    <!-- SEO Meta Tags -->
    <meta name="description" content="Find upcoming and active voluntary blood donation camps across India. Sync real-time schedules, search by state, district, or keyword, and register to donate.">
    <meta name="keywords" content="blood donation, blood camps india, eRaktKosh, red cross, save lives, blood bank schedules">
    
    <!-- Google Fonts & FontAwesome -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Outfit', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#fef2f2',
                            100: '#fee2e2',
                            200: '#fecaca',
                            300: '#fca5a5',
                            400: '#f87171',
                            500: '#ef4444',
                            600: '#dc2626',
                            700: '#b91c1c',
                            800: '#991b1b',
                            950: '#c52228',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="flex flex-col min-h-screen text-gray-800 bg-gray-50">

    <!-- Navigation Header -->
    <header class="bg-white border-b border-gray-200 sticky top-0 z-50 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2 text-xl font-extrabold text-gray-900 tracking-tight">
                <i class="fa-solid fa-droplet text-brand-600 text-2xl animate-bounce"></i>
                <span>RaktSeva</span>
            </a>
            <div class="flex items-center gap-3">
                <button id="btn-sync-trigger" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold px-4 py-2 rounded-lg text-sm transition-all duration-200 shadow-sm flex items-center gap-2">
                    <i class="fa-solid fa-arrows-rotate"></i> Sync Camps
                </button>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-col gap-8">
        
        <!-- Welcome banner -->
        <div class="border-b border-gray-200 pb-5">
            <h1 class="text-3xl font-extrabold text-gray-900 tracking-tight">Voluntary Blood Donation Camps India</h1>
            <p class="text-sm text-gray-500 mt-1">Real-time listing of voluntary blood donation camps synced dynamically from eRaktKosh.</p>
        </div>

        <!-- Metrics Grid -->
        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <!-- Metric Card 1 -->
            <div class="bg-white border border-gray-200 rounded-xl p-6 flex justify-between items-center shadow-sm hover:shadow-md transition duration-200">
                <div>
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">Total Aggregated</span>
                    <span class="text-3xl font-extrabold text-gray-900 mt-1 block" id="count-total">{{ $totalCamps }}</span>
                </div>
                <div class="bg-red-50 text-brand-600 w-12 h-12 rounded-xl flex items-center justify-center text-xl">
                    <i class="fa-solid fa-database"></i>
                </div>
            </div>
            <!-- Metric Card 2 -->
            <div class="bg-white border border-gray-200 rounded-xl p-6 flex justify-between items-center shadow-sm hover:shadow-md transition duration-200">
                <div>
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">Upcoming Camps</span>
                    <span class="text-3xl font-extrabold text-gray-900 mt-1 block" id="count-upcoming">{{ $upcomingCamps }}</span>
                </div>
                <div class="bg-red-50 text-brand-600 w-12 h-12 rounded-xl flex items-center justify-center text-xl">
                    <i class="fa-solid fa-calendar-days"></i>
                </div>
            </div>
            <!-- Metric Card 3 -->
            <div class="bg-white border border-gray-200 rounded-xl p-6 flex justify-between items-center shadow-sm hover:shadow-md transition duration-200">
                <div>
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">Today's Drives</span>
                    <span class="text-3xl font-extrabold text-gray-900 mt-1 block" id="count-today">{{ $todayCamps }}</span>
                </div>
                <div class="bg-red-50 text-brand-600 w-12 h-12 rounded-xl flex items-center justify-center text-xl">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </div>
            <!-- Metric Card 4 -->
            <div class="bg-white border border-gray-200 rounded-xl p-6 flex justify-between items-center shadow-sm hover:shadow-md transition duration-200">
                <div>
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">Active States</span>
                    <span class="text-3xl font-extrabold text-gray-900 mt-1 block" id="count-states">{{ $statesCount }}</span>
                </div>
                <div class="bg-red-50 text-brand-600 w-12 h-12 rounded-xl flex items-center justify-center text-xl">
                    <i class="fa-solid fa-map-location-dot"></i>
                </div>
            </div>
        </section>

        <!-- Visual Distribution & Quick Control Section -->
        <section class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- State Bar Chart Card -->
            <div class="bg-white border border-gray-200 rounded-xl p-6 shadow-sm lg:col-span-2 flex flex-col justify-between">
                <div class="border-b border-gray-100 pb-3 flex items-center justify-between">
                    <h3 class="font-bold text-gray-800 text-md flex items-center gap-2">
                        <i class="fa-solid fa-chart-simple text-brand-600"></i> State-wise Distribution
                    </h3>
                    <span class="text-xs text-gray-400">Top active regions</span>
                </div>
                <div class="space-y-3.5 mt-5 flex-1 flex flex-col justify-center">
                    @forelse($stateDistribution as $row)
                        @php
                            $percentage = $totalCamps > 0 ? ($row->count / $totalCamps) * 100 : 0;
                        @endphp
                        <div class="grid grid-cols-12 items-center gap-4">
                            <span class="col-span-3 text-xs font-semibold text-gray-600 truncate" title="{{ $row->state }}">{{ $row->state }}</span>
                            <div class="col-span-8 bg-gray-100 h-3 rounded-full overflow-hidden">
                                <div class="bg-gradient-to-r from-brand-500 to-brand-600 h-full rounded-full" style="width: {{ $percentage }}%"></div>
                            </div>
                            <span class="col-span-1 text-xs font-bold text-gray-900 text-right">{{ $row->count }}</span>
                        </div>
                    @empty
                        <div class="text-center py-6 text-sm text-gray-400">
                            No distribution data. Click sync to retrieve camps.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Sync Crawler Engine Panel -->
            <div class="bg-white border border-gray-200 rounded-xl p-6 shadow-sm flex flex-col justify-between items-center text-center">
                <div class="w-full border-b border-gray-100 pb-3 text-left">
                    <h3 class="font-bold text-gray-800 text-md flex items-center gap-2">
                        <i class="fa-solid fa-satellite-dish text-brand-600"></i> Crawler Engine
                    </h3>
                </div>
                <div class="py-6 flex flex-col items-center gap-3">
                    <div class="text-5xl text-brand-600"><i class="fa-solid fa-shield-heart"></i></div>
                    <p class="text-xs text-gray-500 max-w-[240px] leading-relaxed mt-2">Imports active blood camps dynamically from eRaktKosh government database registers.</p>
                </div>
                <button id="btn-sync-now" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-bold py-2.5 px-4 rounded-lg text-sm transition-all duration-200 shadow-sm flex items-center justify-center gap-2">
                    <i class="fa-solid fa-sync"></i> Run Crawler Now
                </button>
            </div>
        </section>

        <!-- Filters Section -->
        <section class="bg-white border border-gray-200 rounded-xl p-6 shadow-sm flex flex-col gap-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Search text -->
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-bold text-gray-500 uppercase tracking-wide" for="search-input">Keyword Search</label>
                    <input type="text" id="search-input" class="bg-gray-50 border border-gray-200 rounded-lg px-3 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-red-100 transition" placeholder="Search camp, bank, venue...">
                </div>
                <!-- State selector -->
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-bold text-gray-500 uppercase tracking-wide" for="state-select">Select State</label>
                    <select id="state-select" class="bg-gray-50 border border-gray-200 rounded-lg px-3 py-2.5 text-sm text-gray-800 focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-red-100 transition cursor-pointer">
                        <option value="">All States</option>
                        @foreach($statesList as $state)
                            <option value="{{ $state['label'] }}" data-code="{{ $state['value'] }}">{{ $state['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <!-- District selector -->
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-bold text-gray-500 uppercase tracking-wide" for="district-select">Select District</label>
                    <select id="district-select" class="bg-gray-50 border border-gray-200 rounded-lg px-3 py-2.5 text-sm text-gray-800 focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-red-100 transition cursor-pointer disabled:opacity-50" disabled>
                        <option value="">All Districts</option>
                    </select>
                </div>
                <!-- Date select -->
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-bold text-gray-500 uppercase tracking-wide" for="date-select">Camp Date</label>
                    <input type="date" id="date-select" class="bg-gray-50 border border-gray-200 rounded-lg px-3 py-2.5 text-sm text-gray-800 focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-red-100 transition">
                </div>
            </div>

            <!-- Scope Tabs -->
            <div class="flex bg-gray-100 p-1 rounded-lg border border-gray-200 gap-1 mt-2">
                <button type="button" class="scope-tab flex-1 py-2 text-center text-xs font-bold rounded-md transition duration-200 text-gray-500 hover:text-gray-800 active" data-scope="all">All Camps</button>
                <button type="button" class="scope-tab flex-1 py-2 text-center text-xs font-bold rounded-md transition duration-200 text-gray-500 hover:text-gray-800" data-scope="upcoming">Upcoming Camps</button>
                <button type="button" class="scope-tab flex-1 py-2 text-center text-xs font-bold rounded-md transition duration-200 text-gray-500 hover:text-gray-800" data-scope="past">Completed Camps</button>
            </div>
        </section>

        <!-- Camps Results Listing -->
        <section class="flex flex-col gap-4">
            <div class="flex justify-between items-center px-1">
                <h3 class="font-extrabold text-gray-900 text-lg">Available Schedules</h3>
                <span class="text-xs text-gray-500 font-medium">Showing <strong class="text-brand-600 font-bold" id="span-results-count">0</strong> camps found</span>
            </div>

            <!-- Cards Grid -->
            <div id="camps-list" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <!-- Fallback skeleton loading -->
                <div class="col-span-full bg-white border border-gray-200 rounded-xl p-12 text-center shadow-sm flex flex-col items-center justify-center gap-3">
                    <i class="fa-solid fa-spinner fa-spin text-3xl text-brand-600"></i>
                    <h4 class="font-bold text-gray-800 text-md">Retrieving schedules</h4>
                    <p class="text-sm text-gray-400">Loading camps databases...</p>
                </div>
            </div>

            <!-- Pagination buttons -->
            <div id="pagination" class="flex justify-center items-center gap-2 mt-6">
                <!-- Rendered dynamically -->
            </div>
        </section>

    </main>

    <!-- Sync Status Overlay Modal -->
    <div id="sync-modal-overlay" class="fixed inset-0 bg-gray-900 bg-opacity-75 backdrop-blur-sm z-50 flex items-center justify-center opacity-0 pointer-events-none transition-opacity duration-300">
        <div class="bg-white rounded-2xl w-[90%] max-w-md p-8 shadow-2xl flex flex-col items-center gap-6 border border-gray-100 transform translate-y-4 transition-transform duration-300">
            <!-- Blood Drop Animation -->
            <div class="relative w-20 h-20">
                <div class="absolute inset-0 border-4 border-red-100 border-t-brand-600 rounded-full animate-spin"></div>
                <div class="absolute top-[40%] left-[50%] -translate-x-[50%] -translate-y-[50%] w-10 h-10 bg-brand-500 rounded-bl-[50%] rounded-tr-[50%] rounded-br-[50%] rotate-45 animate-pulse shadow-md"></div>
            </div>
            
            <div class="text-center">
                <h4 class="text-lg font-bold text-gray-900" id="sync-modal-title">Synchronizing Portal</h4>
                <p class="text-xs text-gray-500 leading-relaxed mt-2" id="sync-modal-desc">Connecting to government portal database, extracting active list schedules. This may take up to 30 seconds. Please keep this tab open.</p>
            </div>

            <!-- Console Log Box -->
            <div class="bg-gray-950 border border-gray-800 rounded-lg w-full h-28 p-3 font-mono text-[10px] text-emerald-400 overflow-y-auto whitespace-pre-wrap" id="sync-console-output">
                Initializing connection...
            </div>

            <button id="btn-sync-close" class="w-full bg-gray-100 hover:bg-gray-200 text-gray-800 font-bold py-2.5 rounded-lg text-sm transition" style="display: none;">Close Panel</button>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-white border-t border-gray-200 py-6 px-4 sm:px-6 lg:px-8 mt-12">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-gray-400">
            <span>&copy; 2026 RaktSeva Aggregator. Built in Laravel & Tailwind CSS. All Rights Reserved.</span>
            <div class="flex gap-4">
                <a href="https://eraktkosh.mohfw.gov.in" target="_blank" rel="noopener" class="hover:text-brand-600 transition">Source (eRaktKosh)</a>
                <a href="#" class="hover:text-brand-600 transition">Privacy Policy</a>
                <a href="#" class="hover:text-brand-600 transition">Terms of Use</a>
            </div>
        </div>
    </footer>

    <!-- CSS Helpers (Scope Tab Active Style Override) -->
    <style>
        .scope-tab.active {
            background-color: #dc2626 !important;
            color: #ffffff !important;
            box-shadow: 0 2px 4px rgba(220, 38, 38, 0.2);
        }
    </style>

    <!-- AJAX Scripts -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            let currentPage = 1;
            let currentScope = 'all';
            
            const searchInput = document.getElementById('search-input');
            const stateSelect = document.getElementById('state-select');
            const districtSelect = document.getElementById('district-select');
            const dateSelect = document.getElementById('date-select');
            const scopeTabs = document.querySelectorAll('.scope-tab');
            const campsList = document.getElementById('camps-list');
            const paginationContainer = document.getElementById('pagination');
            const resultsCountSpan = document.getElementById('span-results-count');
            
            const btnSyncTrigger = document.getElementById('btn-sync-trigger');
            const btnSyncNow = document.getElementById('btn-sync-now');
            const syncModalOverlay = document.getElementById('sync-modal-overlay');
            const syncModalBox = syncModalOverlay.querySelector('div');
            const syncModalTitle = document.getElementById('sync-modal-title');
            const syncModalDesc = document.getElementById('sync-modal-desc');
            const syncConsoleOutput = document.getElementById('sync-console-output');
            const btnSyncClose = document.getElementById('btn-sync-close');

            // Trigger fetch on load
            fetchCamps();

            // Setup listeners
            searchInput.addEventListener('input', debounce(function() {
                currentPage = 1;
                fetchCamps();
            }, 400));

            stateSelect.addEventListener('change', function() {
                currentPage = 1;
                fetchDistricts(this.value);
                fetchCamps();
            });

            districtSelect.addEventListener('change', function() {
                currentPage = 1;
                fetchCamps();
            });

            dateSelect.addEventListener('change', function() {
                currentPage = 1;
                fetchCamps();
            });

            scopeTabs.forEach(tab => {
                tab.addEventListener('click', function() {
                    scopeTabs.forEach(t => t.classList.remove('active'));
                    this.classList.add('active');
                    currentScope = this.getAttribute('data-scope');
                    currentPage = 1;
                    fetchCamps();
                });
            });

            btnSyncTrigger.addEventListener('click', () => runSync());
            btnSyncNow.addEventListener('click', () => runSync());
            btnSyncClose.addEventListener('click', () => {
                syncModalOverlay.classList.remove('opacity-100', 'pointer-events-auto');
                syncModalOverlay.classList.add('opacity-0', 'pointer-events-none');
                syncModalBox.classList.remove('translate-y-0');
                syncModalBox.classList.add('translate-y-4');
                window.location.reload();
            });

            function debounce(func, wait) {
                let timeout;
                return function(...args) {
                    clearTimeout(timeout);
                    timeout = setTimeout(() => func.apply(this, args), wait);
                };
            }

            function fetchDistricts(stateName) {
                if (!stateName) {
                    districtSelect.innerHTML = '<option value="">All Districts</option>';
                    districtSelect.disabled = true;
                    return;
                }

                districtSelect.disabled = true;
                districtSelect.innerHTML = '<option value="">Loading...</option>';

                fetch(`/api/districts?state=${encodeURIComponent(stateName)}`)
                    .then(res => res.json())
                    .then(districts => {
                        let html = '<option value="">All Districts</option>';
                        districts.forEach(dist => {
                            html += `<option value="${dist}">${dist}</option>`;
                        });
                        districtSelect.innerHTML = html;
                        districtSelect.disabled = false;
                    })
                    .catch(err => {
                        console.error('Error fetching districts:', err);
                        districtSelect.innerHTML = '<option value="">All Districts</option>';
                        districtSelect.disabled = true;
                    });
            }

            function fetchCamps() {
                campsList.innerHTML = `
                    <div class="col-span-full bg-white border border-gray-200 rounded-xl p-12 text-center shadow-sm flex flex-col items-center justify-center gap-3">
                        <i class="fa-solid fa-spinner fa-spin text-3xl text-brand-600"></i>
                        <h4 class="font-bold text-gray-800 text-md">Retrieving schedules</h4>
                        <p class="text-sm text-gray-400">Filtering database schedules...</p>
                    </div>
                `;
                paginationContainer.innerHTML = '';

                const params = new URLSearchParams();
                params.append('page', currentPage);
                params.append('scope', currentScope);
                
                if (searchInput.value.trim()) params.append('search', searchInput.value.trim());
                if (stateSelect.value) params.append('state', stateSelect.value);
                if (districtSelect.value) params.append('district', districtSelect.value);
                if (dateSelect.value) params.append('date', dateSelect.value);

                fetch(`/api/camps?${params.toString()}`)
                    .then(res => res.json())
                    .then(data => {
                        resultsCountSpan.textContent = data.total;
                        renderCamps(data.camps);
                        renderPagination(data.current_page, data.last_page);
                    })
                    .catch(err => {
                        console.error('Error loading camps:', err);
                        campsList.innerHTML = `
                            <div class="col-span-full bg-white border border-gray-200 rounded-xl p-12 text-center shadow-sm flex flex-col items-center justify-center gap-3">
                                <i class="fa-solid fa-triangle-exclamation text-3xl text-brand-600"></i>
                                <h4 class="font-bold text-gray-800 text-md">Database Error</h4>
                                <p class="text-sm text-gray-400">Failed to connect to local SQLite database.</p>
                            </div>
                        `;
                    });
            }

            function renderCamps(camps) {
                if (camps.length === 0) {
                    campsList.innerHTML = `
                        <div class="col-span-full bg-white border border-gray-200 rounded-xl p-12 text-center shadow-sm flex flex-col items-center justify-center gap-3">
                            <i class="fa-solid fa-circle-exclamation text-3xl text-gray-300"></i>
                            <h4 class="font-bold text-gray-800 text-md">No Donation Camps Found</h4>
                            <p class="text-sm text-gray-400 max-w-sm leading-relaxed">No camps found matching criteria. Adjust filters or run **Sync Camps** to update listings.</p>
                        </div>
                    `;
                    return;
                }

                let html = '';
                camps.forEach(camp => {
                    const d = new Date(camp.camp_date);
                    const day = d.getDate();
                    const month = d.toLocaleString('en-US', { month: 'short' });
                    const year = d.getFullYear();

                    const contactVal = camp.contact_number || 'N/A';
                    const organizerVal = camp.organizer || 'N/A';
                    const timeVal = camp.camp_time || 'Contact Organizer';
                    const registerUrl = camp.register_link;

                    let actionHtml = '';
                    if (registerUrl) {
                        actionHtml = `<a href="${registerUrl}" target="_blank" rel="noopener" class="flex-1 bg-brand-600 hover:bg-brand-700 text-white font-bold py-2 px-3 rounded-lg text-xs transition flex items-center justify-center gap-1.5"><i class="fa-solid fa-pen-to-square"></i> Register Now</a>`;
                    } else {
                        actionHtml = `<button class="flex-1 bg-gray-100 text-gray-400 font-semibold py-2 px-3 rounded-lg text-xs cursor-not-allowed flex items-center justify-center gap-1.5" disabled><i class="fa-solid fa-lock"></i> Walk-in Only</button>`;
                    }

                    const telAction = camp.contact_number ? `onclick="window.open('tel:${camp.contact_number}')"` : `onclick="copyToClipboard('${contactVal}')"`;
                    const contactIcon = camp.contact_number ? 'fa-phone' : 'fa-copy';
                    const contactTitle = camp.contact_number ? 'Call Center' : 'Copy Contact';

                    html += `
                        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm hover:shadow-md transition duration-200 flex flex-col gap-4">
                            <div class="flex justify-between items-start gap-4">
                                <div class="bg-red-50 border border-red-100 text-brand-600 rounded-lg p-2.5 flex flex-col items-center justify-center min-w-[55px] text-center">
                                    <span class="text-lg font-extrabold leading-none">${day}</span>
                                    <span class="text-[9px] font-bold uppercase tracking-wider mt-1">${month}</span>
                                </div>
                                <div class="flex flex-wrap gap-1 justify-end">
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-blue-50 text-blue-600 border border-blue-100">${camp.state}</span>
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-gray-50 text-gray-500 border border-gray-100">${camp.district}</span>
                                </div>
                            </div>
                            
                            <div>
                                <h4 class="font-bold text-gray-900 leading-snug text-sm tracking-tight line-clamp-2" title="${camp.camp_name}">${camp.camp_name}</h4>
                            </div>
                            
                            <div class="flex flex-col gap-2 text-xs text-gray-500 flex-grow border-t border-gray-50 pt-3">
                                <div class="flex gap-2 items-start">
                                    <i class="fa-solid fa-map-marker-alt text-brand-600 w-4 mt-0.5 text-center"></i>
                                    <span class="leading-relaxed"><strong>Venue:</strong> ${camp.venue}</span>
                                </div>
                                <div class="flex gap-2 items-start">
                                    <i class="fa-solid fa-clock text-brand-600 w-4 mt-0.5 text-center"></i>
                                    <span><strong>Timing:</strong> ${timeVal}</span>
                                </div>
                                <div class="flex gap-2 items-start">
                                    <i class="fa-solid fa-hospital text-brand-600 w-4 mt-0.5 text-center"></i>
                                    <span class="truncate"><strong>Bank:</strong> ${camp.blood_bank}</span>
                                </div>
                                <div class="flex gap-2 items-start">
                                    <i class="fa-solid fa-user-tie text-brand-600 w-4 mt-0.5 text-center"></i>
                                    <span class="truncate"><strong>Organizer:</strong> ${organizerVal}</span>
                                </div>
                                <div class="flex gap-2 items-start">
                                    <i class="fa-solid fa-phone-volume text-brand-600 w-4 mt-0.5 text-center"></i>
                                    <span><strong>Contact:</strong> ${contactVal}</span>
                                </div>
                            </div>

                            <div class="flex gap-2 border-t border-gray-100 pt-3.5 mt-auto">
                                ${actionHtml}
                                <button class="w-8 h-8 rounded-lg bg-gray-50 hover:bg-gray-100 text-gray-600 flex items-center justify-center transition" title="${contactTitle}" ${telAction}>
                                    <i class="fa-solid ${contactIcon} text-xs"></i>
                                </button>
                            </div>
                        </div>
                    `;
                });
                campsList.innerHTML = html;
            }

            function renderPagination(currPage, lastPage) {
                if (lastPage <= 1) return;

                let html = '';

                // Previous
                html += `<button class="w-8 h-8 rounded-lg bg-white border border-gray-200 text-gray-700 flex items-center justify-center hover:bg-gray-50 transition ${currPage === 1 ? 'opacity-40 cursor-not-allowed' : ''}" data-page="${currPage - 1}" ${currPage === 1 ? 'disabled' : ''}><i class="fa-solid fa-chevron-left text-xs"></i></button>`;

                // Pages
                const maxVisible = 5;
                let startPage = Math.max(1, currPage - 2);
                let endPage = Math.min(lastPage, startPage + maxVisible - 1);

                if (endPage - startPage < maxVisible - 1) {
                    startPage = Math.max(1, endPage - maxVisible + 1);
                }

                for (let i = startPage; i <= endPage; i++) {
                    html += `<button class="w-8 h-8 rounded-lg text-xs font-bold transition flex items-center justify-center ${i === currPage ? 'bg-brand-600 text-white shadow-sm' : 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50'}" data-page="${i}">${i}</button>`;
                }

                // Next
                html += `<button class="w-8 h-8 rounded-lg bg-white border border-gray-200 text-gray-700 flex items-center justify-center hover:bg-gray-50 transition ${currPage === lastPage ? 'opacity-40 cursor-not-allowed' : ''}" data-page="${currPage + 1}" ${currPage === lastPage ? 'disabled' : ''}><i class="fa-solid fa-chevron-right text-xs"></i></button>`;

                paginationContainer.innerHTML = html;

                const pageButtons = paginationContainer.querySelectorAll('button');
                pageButtons.forEach(btn => {
                    btn.addEventListener('click', function() {
                        if (this.classList.contains('bg-brand-600') || this.hasAttribute('disabled')) return;
                        currentPage = parseInt(this.getAttribute('data-page'));
                        fetchCamps();
                        document.querySelector('.filter-section').scrollIntoView({ behavior: 'smooth' });
                    });
                });
            }

            function runSync() {
                // Open modal
                syncModalOverlay.classList.remove('opacity-0', 'pointer-events-none');
                syncModalOverlay.classList.add('opacity-100', 'pointer-events-auto');
                syncModalBox.classList.remove('translate-y-4');
                syncModalBox.classList.add('translate-y-0');
                
                btnSyncClose.style.display = 'none';
                syncModalTitle.textContent = "Synchronizing Portal";
                syncModalDesc.textContent = "Connecting to eRaktKosh API database, fetching state registers. This may take up to 30 seconds. Please keep this tab open.";
                syncConsoleOutput.textContent = "Connecting to localhost API route /api/sync...\n";

                const selectedStateOption = stateSelect.options[stateSelect.selectedIndex];
                const stateCode = selectedStateOption ? selectedStateOption.getAttribute('data-code') : null;
                const stateName = selectedStateOption ? selectedStateOption.value : null;

                const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

                const bodyData = {
                    days_back: 1,
                    days_forward: 5
                };

                if (stateCode && stateName) {
                    bodyData.state = stateCode;
                    syncConsoleOutput.textContent += `Filter selected: State ${stateName} (Code ${stateCode})\n`;
                } else {
                    syncConsoleOutput.textContent += `Syncing general range for all states. Initiating multi-state query...\n`;
                }

                syncConsoleOutput.textContent += `Sending payload: ${JSON.stringify(bodyData)}\nStarting background sync process...\n`;

                fetch('/api/sync', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token
                    },
                    body: JSON.stringify(bodyData)
                })
                .then(res => {
                    if (!res.ok) throw new Error('HTTP Status ' + res.status);
                    return res.json();
                })
                .then(result => {
                    if (result.success) {
                        syncModalTitle.textContent = "Sync Success!";
                        syncModalDesc.textContent = "Data aggregation completed successfully. Camps are updated in your database.";
                        syncConsoleOutput.textContent += `\nSTATUS: SUCCESS!\n`;
                        syncConsoleOutput.textContent += `Camps Added: ${result.added}\n`;
                        syncConsoleOutput.textContent += `Camps Updated: ${result.updated}\n`;
                        syncConsoleOutput.textContent += `Details:\n${result.details}\n`;
                    } else {
                        syncModalTitle.textContent = "Sync Failed";
                        syncModalDesc.textContent = "An error occurred during crawler execution.";
                        syncConsoleOutput.textContent += `\nSTATUS: FAILED!\nMessage: ${result.message}\n`;
                    }
                    btnSyncClose.style.display = 'block';
                })
                .catch(err => {
                    console.error('Sync Error:', err);
                    syncModalTitle.textContent = "Sync Failed";
                    syncModalDesc.textContent = "Failed to establish a response from sync script.";
                    syncConsoleOutput.textContent += `\nERROR DETAILS:\n${err.message}\nConnection lost or request timed out.\n`;
                    btnSyncClose.style.display = 'block';
                });
            }
        });

        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                alert('Contact copied to clipboard: ' + text);
            }).catch(err => {
                console.error('Failed to copy text: ', err);
            });
        }
    </script>
</body>
</html>
