<?php

use Livewire\Component;
use App\Models\BackendConfig;
use App\Models\CategoryPlan;
use App\Models\Statistic;
use Illuminate\Support\Facades\Log;

new class extends Component
{
    public $tag;
    public $endpoints = [];
    public $api_url = '';
    public $api_key = '';
    public $node_name = '';
    public $hasAccess = true;

    public function mount($tag)
    {
        $this->tag = urldecode($tag);
        
        // Check plan access permissions for the category
        $user = auth()->user();
        if ($user && $user->role != 1) { // admin always has access
            if (empty($user->plan_id) || $user->isPlanExpired()) {
                $this->hasAccess = false;
            } else {
                $restrictedPlansCount = CategoryPlan::where('category', $this->tag)->count();
                if ($restrictedPlansCount > 0) {
                    $hasPlanAccess = CategoryPlan::where('category', $this->tag)
                        ->where('plan_id', $user->plan_id)
                        ->exists();
                    if (!$hasPlanAccess) {
                        $this->hasAccess = false;
                    }
                }
            }
        }

        $node = BackendConfig::where('is_active', true)->first();
        if ($node) {
            $this->api_url = $node->api_url;
            $this->api_key = $node->api_key;
            $this->node_name = $node->name;

            // Fetch live swagger documentation
            $swagger = BackendConfig::getSwaggerData($node);

            // Sync total endpoints count in Statistics database dynamically
            if (isset($swagger['paths'])) {
                $count = 0;
                foreach ($swagger['paths'] as $path => $methods) {
                    if (str_contains($path, 'api-route-list') || str_contains($path, 'stats')) {
                        continue;
                    }
                    $count += count($methods);
                }
                if ($count > 0) {
                    try {
                        $stats = Statistic::first();
                        if ($stats && $stats->total_endpoints != $count) {
                            $stats->update(['total_endpoints' => $count]);
                        }
                    } catch (Exception $e) {
                        Log::error('Failed to sync dynamic endpoints count: ' . $e->getMessage());
                    }
                }
            }

            if (isset($swagger['paths'])) {
                $filtered = [];
                foreach ($swagger['paths'] as $path => $methods) {
                    if (str_contains($path, 'api-route-list') || str_contains($path, 'stats')) {
                        continue;
                    }
                    foreach ($methods as $method => $details) {
                        if ($this->tag === 'All Feature' || (isset($details['tags']) && is_array($details['tags']) && in_array($this->tag, $details['tags']))) {
                            $filtered[] = [
                                'path' => $path,
                                'method' => strtoupper($method),
                                'summary' => $details['summary'] ?? 'No summary',
                                'description' => $details['description'] ?? 'No description',
                                'parameters' => $details['parameters'] ?? [],
                                'requestBody' => $details['requestBody'] ?? null,
                            ];
                        }
                    }
                }
                $this->endpoints = $filtered;
            }
        }
    }
};
?>

<div>

<div id="endpoints-wrapper" data-endpoints="{{ json_encode($endpoints) }}" data-has-access="{{ $hasAccess ? 'true' : 'false' }}" class="space-y-6 max-w-7xl mx-auto">
    @if (!$hasAccess)
        @php
            $user = auth()->user();
        @endphp
        <!-- Access Denied Banner -->
        <div class="p-4 rounded-3xl bg-amber-500/10 border border-amber-500/20 text-amber-600 dark:text-amber-400 text-xs font-semibold backdrop-blur-md shadow-xl flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div class="flex gap-3 items-center">
                <div class="w-10 h-10 rounded-2xl bg-amber-500/20 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <i class="fas fa-lock text-base"></i>
                </div>
                <div class="space-y-0.5 text-left">
                    <span class="font-bold block uppercase tracking-wider text-[10px] text-amber-600 dark:text-amber-500">{{ __('Access Restricted') }}</span>
                    <span class="text-slate-600 dark:text-slate-300 leading-relaxed text-[11px] block">
                        @if (empty($user->plan_id))
                            {{ __('Please purchase or activate a subscription plan to access and use these API endpoints.') }}
                        @elseif ($user->isPlanExpired())
                            {{ __('Your subscription plan has expired. Please upgrade or renew your plan to restore access.') }}
                        @else
                            {{ __('Your current subscription plan does not support this service category.') }}
                        @endif
                    </span>
                </div>
            </div>
            <a href="/dashboard/my-plan" wire:navigate class="px-4 py-2 rounded-2xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-[11px] uppercase tracking-wider shadow-md shadow-amber-500/20 transition-all duration-300 transform hover:-translate-y-0.5 shrink-0 self-stretch sm:self-auto text-center">
                {{ __('Manage Plan') }} <i class="fas fa-gem ml-1"></i>
            </a>
        </div>
    @endif

    <!-- Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 shrink-0">
        <div>
            <h2 class="text-2xl font-extrabold text-slate-800 dark:text-white font-cute">{{ $tag === 'All Feature' ? __('All Feature') : $tag }}</h2>
            <p class="text-xs text-slate-400 mt-1 flex items-center gap-1.5">
                <span>{{ __('Base URL:') }}</span>
                <strong id="baseUrlText" class="text-pink-500 font-mono select-all">{{ url('/') }}</strong>
                <button onclick="copyBaseUrl()" class="p-0.5 text-slate-400 hover:text-pink-500 transition-colors cursor-pointer" title="Copy Base URL">
                    <i id="baseUrlCopyIcon" class="fas fa-copy text-xs"></i>
                </button>
            </p>
        </div>
    </div>

    <!-- Search & Table Card -->
    <div class="bg-white dark:bg-[#181a24] rounded-3xl shadow-sm border border-slate-200 dark:border-[#202230] overflow-hidden flex flex-col">
        <!-- Search Bar -->
        <div class="p-6 border-b border-slate-200 dark:border-[#202230]">
            <div class="relative max-w-sm">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <i class="fas fa-search"></i>
                </span>
                <input type="text" id="searchInput" placeholder="{{ __('Search features...') }}" onkeyup="handleSearch(this)"
                    class="w-full pl-10 pr-4 py-2 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-gray-300 focus:outline-none focus:border-pink-500 transition-colors">
            </div>
        </div>

        <!-- Table Container -->
        <div class="flex-1 overflow-auto table-container relative min-h-[490px]">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 dark:bg-[#11131e] text-slate-600 dark:text-slate-400 border-b border-slate-200 dark:border-[#202230] sticky top-0 z-10">
                    <tr>
                        <th class="py-3.5 px-4 font-semibold text-xs uppercase tracking-wide cursor-pointer select-none group w-16 whitespace-nowrap" onclick="sortTable(0)">
                            {{ __('NO') }} <i class="fas fa-sort ml-1 opacity-50 group-hover:opacity-100"></i>
                        </th>
                        <th class="py-3.5 px-4 font-semibold text-xs uppercase tracking-wide cursor-pointer select-none group w-1/4 whitespace-nowrap" onclick="sortTable(1)">
                            {{ __('FEATURE') }} <i class="fas fa-sort ml-1 opacity-50 group-hover:opacity-100"></i>
                        </th>
                        <th class="py-3.5 px-4 font-semibold text-xs uppercase tracking-wide text-center w-24">{{ __('METHOD') }}</th>
                        <th class="py-3.5 px-4 font-semibold text-xs uppercase tracking-wide min-w-[300px]">{{ __('DESCRIPTION') }}</th>
                        <th class="py-3.5 px-4 font-semibold text-xs uppercase tracking-wide w-1/5">{{ __('PARAMETER') }}</th>
                        <th class="py-3.5 px-4 font-semibold text-xs uppercase tracking-wide text-center w-24">{{ __('STATUS') }}</th>
                        <th class="py-3.5 px-4 font-semibold text-xs uppercase tracking-wide text-center w-24">{{ __('ACTION') }}</th>
                    </tr>
                </thead>
                <tbody id="tableBody" class="divide-y divide-slate-100 dark:divide-slate-700 page-transition">
                    <tr id="loadingRow">
                        <td colspan="7" class="p-8 text-center text-slate-500 dark:text-slate-400">
                            <i class="fas fa-spinner fa-spin mr-2"></i> {{ __('Loading...') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="p-4 border-t border-slate-200 dark:border-[#202230] flex justify-center items-center gap-2" id="pagination">
            <!-- Generated dynamically -->
        </div>
    </div>
</div>

<!-- Swagger Modal -->
<div id="tryModal" class="fixed inset-0 z-[100] hidden overflow-y-auto p-3 sm:p-4 md:p-6 flex items-center justify-center">
    <!-- Overlay -->
    <div class="fixed inset-0 bg-black/60 backdrop-blur-sm transition-opacity" onclick="closeTryModal()"></div>

    <!-- Modal Content (3D Skeuomorphic Boxy Card) -->
    <div class="relative w-full md:w-[800px] skeuo-card rounded-lg shadow-2xl flex flex-col max-h-[80vh] sm:max-h-[85vh] my-auto transition-all duration-300 transform translate-y-full md:translate-y-0 md:scale-95 opacity-0 z-50" id="modalPanel">
        <!-- Header -->
        <div class="p-4 sm:p-5 border-b border-slate-200 dark:border-[#202230] flex justify-between items-center bg-white/40 dark:bg-[#1e2436]/40 rounded-t-lg z-20 shrink-0">
            <div class="flex items-center gap-3 overflow-hidden">
                <span id="modalMethod" class="px-3 py-1 rounded-lg skeuo-card text-xs font-bold uppercase shrink-0">GET</span>
                <h3 id="modalTitle" class="text-base sm:text-lg font-bold text-slate-800 dark:text-white truncate font-cute">Feature Name</h3>
            </div>
            <!-- Close Button (Boxy 8px 3D Skeuomorphic, Static) -->
            <button onclick="closeTryModal()" aria-label="Close" class="w-9 h-9 rounded-lg skeuo-card flex items-center justify-center text-slate-400 hover:text-pink-500 shrink-0 cursor-pointer shadow-md">
                <i class="fas fa-xmark text-lg"></i>
            </button>
        </div>

        <!-- Body -->
        <div class="flex-1 min-h-0 overflow-y-auto p-4 sm:p-6 scroll-smooth custom-scrollbar">
            <p id="modalDesc" class="text-slate-600 dark:text-slate-300 mb-6 text-sm whitespace-pre-line leading-relaxed font-medium"></p>

            <!-- Parameters -->
            <div class="mb-6">
                <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-4 flex items-center gap-2 font-cute">
                    <i class="fas fa-sliders-h text-pink-500"></i> Parameters
                </h4>
                <form id="modalParams" class="space-y-4" onsubmit="event.preventDefault(); executeEndpoint();">
                    <!-- Param Inputs -->
                    <div class="text-xs text-slate-400 italic">No parameters required.</div>
                </form>
            </div>

            <!-- Response -->
            <div id="responseContainer" class="hidden">
                <div id="requestUrlContainer" class="hidden mb-4 p-3 skeuo-card rounded-lg">
                    <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Request URL</label>
                    <div class="flex items-center gap-2">
                        <code id="requestUrl" class="text-xs font-mono text-pink-400 break-all select-all"></code>
                        <button onclick="copyRequestUrl()" class="p-1.5 text-slate-400 hover:text-pink-500 transition-colors cursor-pointer" title="Copy Link">
                            <i class="fas fa-link"></i>
                        </button>
                    </div>
                </div>

                <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-2 flex items-center gap-2 font-cute">
                    <i class="fas fa-code text-blue-500"></i> Response
                    <span id="responseStatus" class="ml-auto text-xs font-normal px-2.5 py-0.5 rounded-lg skeuo-card font-mono"></span>
                </h4>
                <div class="relative group">
                    <div class="absolute top-2 right-2 opacity-0 group-hover:opacity-100 transition-opacity z-10">
                        <button onclick="copyResponse()" class="px-3 py-1 btn-skeuo-secondary text-xs rounded-lg shadow-md transition-all cursor-pointer">{{ __('Copy') }}</button>
                    </div>
                    <pre id="modalResponse" class="bg-slate-950 text-gray-300 p-4 rounded-lg text-xs font-mono overflow-auto max-h-60 custom-scrollbar border border-slate-800 select-all"></pre>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="p-4 sm:p-5 border-t border-slate-200 dark:border-[#202230] flex justify-end gap-3 bg-white/40 dark:bg-slate-900/40 rounded-b-lg shrink-0">
            <button onclick="closeTryModal()" class="px-5 sm:px-6 py-2 sm:py-2.5 rounded-lg btn-skeuo-secondary text-xs sm:text-sm font-bold shadow-md cursor-pointer">
                {{ __('Cancel') }}
            </button>
            <button onclick="executeEndpoint()" id="executeBtn" class="px-5 sm:px-6 py-2 sm:py-2.5 rounded-lg btn-skeuo-primary text-xs sm:text-sm font-bold text-white shadow-lg flex items-center gap-2 cursor-pointer">
                <i class="fas fa-play"></i> Execute
            </button>
        </div>
    </div>
</div>

<script data-navigate-once>
    (function() {
        let rawData = [];
        let filteredData = [];
        let sortCol = 0;
        let sortAsc = true;
        let currentPage = 1;
        const rowsPerPage = 10;
        let currentEndpoint = null;

        let hasAccess = true;

        function escapeHtml(str) {
            if (str === null || str === undefined) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
        }

        window.initEndpoints = function() {
            const wrapper = document.getElementById('endpoints-wrapper');
            if (!wrapper) return;
            hasAccess = wrapper.getAttribute('data-has-access') === 'true';
            let endpointsData = [];
            try {
                endpointsData = JSON.parse(wrapper.getAttribute('data-endpoints') || '[]');
            } catch (e) {
                console.error("Failed to parse endpoints", e);
            }
            rawData = [];
            let index = 1;

            try {
                endpointsData.forEach(ep => {
                    let paramsList = Array.isArray(ep.parameters)
                        ? [...ep.parameters]
                        : (ep.parameters && typeof ep.parameters === 'object' ? Object.values(ep.parameters) : []);
                    let requestBodyInfo = null;

                    // Parse Request Body
                    if (ep.requestBody && ep.requestBody.content) {
                        const content = ep.requestBody.content || {};
                        let contentType = Object.keys(content).find(ct => ct.includes('json'))
                            || Object.keys(content).find(ct => ct.includes('form-data'))
                            || Object.keys(content).find(ct => ct.includes('urlencoded'))
                            || Object.keys(content)[0] || '';

                        if (contentType && content[contentType]) {
                            const mediaObj = content[contentType];
                            const schema = mediaObj.schema || {};
                            const properties = schema.properties || {};
                            const required = schema.required || [];

                            let exampleData = mediaObj.example || schema.example || null;
                            if (!exampleData && mediaObj.examples) {
                                const firstEx = Object.values(mediaObj.examples)[0];
                                exampleData = firstEx ? (firstEx.value !== undefined ? firstEx.value : firstEx) : null;
                            }

                            // Generate example object from properties if no explicit example exists
                            if (!exampleData && Object.keys(properties).length > 0) {
                                const constructed = {};
                                Object.keys(properties).forEach(key => {
                                    const prop = properties[key] || {};
                                    const isRequired = required.includes(key);
                                    if (prop.example !== undefined) {
                                        constructed[key] = prop.example;
                                    } else if (prop.default !== undefined) {
                                        constructed[key] = prop.default;
                                    } else if (isRequired) {
                                        if (prop.type === 'integer' || prop.type === 'number') {
                                            constructed[key] = 0;
                                        } else if (prop.type === 'boolean') {
                                            constructed[key] = true;
                                        } else if (prop.type === 'array') {
                                            constructed[key] = [];
                                        } else if (prop.type === 'object') {
                                            constructed[key] = {};
                                        } else {
                                            constructed[key] = "";
                                        }
                                    }
                                });
                                exampleData = Object.keys(constructed).length > 0 ? constructed : null;
                            }

                            const paramIn = contentType.includes('json') ? 'body' : (contentType.includes('form-data') || contentType.includes('urlencoded') ? 'formData' : 'body');

                            Object.keys(properties).forEach(key => {
                                const prop = properties[key] || {};
                                if (!paramsList.some(p => p.name === key)) {
                                    let paramEx = prop.example !== undefined ? prop.example : (prop.default !== undefined ? prop.default : '');
                                    paramsList.push({
                                        name: key,
                                        in: paramIn,
                                        required: required.includes(key),
                                        type: prop.type || 'string',
                                        format: prop.format,
                                        description: prop.description || '',
                                        example: paramEx,
                                        enum: prop.enum
                                    });
                                }
                            });

                            requestBodyInfo = {
                                contentType: contentType,
                                required: ep.requestBody.required || false,
                                description: ep.requestBody.description || '',
                                schema: schema,
                                example: exampleData
                            };
                        }
                    }

                    let paramStr = '-';
                    if (paramsList.length > 0) {
                        paramStr = paramsList.map(p => p.name).join(', ');
                    }

                    rawData.push({
                        id: index++,
                        feature: ep.summary || ep.path,
                        method: ep.method,
                        description: ep.description || '-',
                        parameter: paramStr,
                        rawParameters: paramsList,
                        requestBodyInfo: requestBodyInfo,
                        rawRequestBody: ep.requestBody,
                        path: ep.path,
                        status: 'Active',
                        action: ep.path
                    });
                });
            } catch (err) {
                console.error("Error processing endpoints data", err);
            }

            filteredData = [...rawData];
            renderTable();
        };

        // Render Table
        window.renderTable = function() {
            const tbody = document.getElementById('tableBody');
            if (!tbody) return;
            
            // Restart transition animation
            tbody.classList.remove('page-transition');
            void tbody.offsetWidth; // Trigger reflow
            tbody.classList.add('page-transition');
            
            tbody.innerHTML = '';

            if (filteredData.length === 0) {
                tbody.innerHTML = `<tr><td colspan="7" class="p-8 text-center text-slate-500 dark:text-slate-400">No data found</td></tr>`;
                renderPagination(0);
                return;
            }

            const totalPages = Math.ceil(filteredData.length / rowsPerPage);
            if (currentPage > totalPages) currentPage = totalPages || 1;
            const start = (currentPage - 1) * rowsPerPage;
            const end = start + rowsPerPage;
            const pageData = filteredData.slice(start, end);

            pageData.forEach(row => {
                const tr = document.createElement('tr');
                tr.className = 'hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors border-b border-slate-100 dark:border-[#202230] last:border-0';

                const statusBadge = `<span class="px-3 py-1 bg-green-100 dark:bg-green-900/30 text-green-600 dark:text-green-400 rounded-full text-xs font-bold ring-1 ring-green-600/20">${row.status}</span>`;

                const actionBtn = `<button onclick="openTryModal(${row.id})" title="Try Endpoint" class="w-8 h-8 rounded-lg bg-pink-500 hover:bg-pink-600 text-white shadow-sm transition-all inline-flex items-center justify-center cursor-pointer"><i class="fas fa-play text-xs"></i></button>`;

                // Method Colors
                let methodClass = "bg-gray-100 text-gray-600";
                if (row.method === 'GET') methodClass = "bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 border border-blue-200 dark:border-blue-900/40";
                if (row.method === 'POST') methodClass = "bg-green-100 dark:bg-green-900/30 text-green-600 dark:text-green-400 border border-green-200 dark:border-green-900/40";

                tr.innerHTML = `
                    <td class="py-2.5 px-4 text-sm font-medium text-slate-600 dark:text-slate-300 align-middle whitespace-nowrap">${row.id}</td>
                    <td class="py-2.5 px-4 text-sm font-bold text-slate-700 dark:text-white align-middle whitespace-nowrap">${row.feature}</td>
                    <td class="py-2.5 px-4 text-center align-middle"><span class="px-2 py-1 rounded text-xs font-bold uppercase ${methodClass}">${row.method}</span></td>
                    <td class="py-2.5 px-4 text-sm text-slate-500 dark:text-slate-400 align-middle leading-relaxed max-w-[200px] md:max-w-[300px] lg:max-w-[400px] truncate" title="${row.description}">${row.description}</td>
                    <td class="py-2.5 px-4 text-sm text-slate-500 font-mono text-xs dark:text-slate-400 align-middle">
                        <div class="max-w-[150px] truncate" title="${row.parameter}">${row.parameter}</div>
                    </td>
                    <td class="py-2.5 px-4 text-center align-middle">${statusBadge}</td>
                    <td class="py-2.5 px-4 text-center text-sm align-middle">${actionBtn}</td>
                `;
                tbody.appendChild(tr);
            });

            renderPagination(totalPages);
        };

        // Pagination
        window.renderPagination = function(totalPages) {
            const container = document.getElementById('pagination');
            if (!container) return;
            container.innerHTML = '';
            if (totalPages <= 1) return;

            // 1. Prev Button
            const prevBtn = document.createElement('button');
            prevBtn.innerHTML = '<i class="fas fa-chevron-left text-xs"></i>';
            if (currentPage === 1) {
                prevBtn.className = 'relative inline-flex items-center justify-center w-8 h-8 rounded-xl text-slate-400 dark:text-slate-600 bg-slate-50/50 dark:bg-[#11131e]/20 border border-slate-100 dark:border-[#202230]/50 cursor-not-allowed select-none opacity-50';
            } else {
                prevBtn.className = 'relative inline-flex items-center justify-center w-8 h-8 rounded-xl text-slate-600 dark:text-slate-400 bg-slate-100/50 hover:bg-slate-200/80 dark:bg-[#11131e]/50 dark:hover:bg-[#202230] hover:text-slate-900 dark:hover:text-white border border-slate-200/60 dark:border-[#202230] transition-all duration-300 cursor-pointer active:scale-90 hover:scale-105';
                prevBtn.onclick = () => { currentPage--; renderTable(); };
            }
            container.appendChild(prevBtn);

            // 2. First Page Button
            if (currentPage > 1) {
                const firstBtn = document.createElement('button');
                firstBtn.innerText = '1';
                firstBtn.className = 'hidden sm:inline-flex items-center justify-center w-8 h-8 text-xs font-bold rounded-xl text-slate-600 dark:text-slate-400 bg-slate-100/50 hover:bg-slate-200/80 dark:bg-[#11131e]/50 dark:hover:bg-[#202230] hover:text-slate-900 dark:hover:text-white border border-slate-200/60 dark:border-[#202230] transition-all duration-300 cursor-pointer active:scale-90 hover:scale-105';
                firstBtn.onclick = () => { currentPage = 1; renderTable(); };
                
                if (currentPage > 3) {
                    const dots = document.createElement('span');
                    dots.innerText = '...';
                    dots.className = 'hidden sm:inline text-xs font-bold text-slate-400 dark:text-slate-600 px-0.5';
                    container.appendChild(firstBtn);
                    container.appendChild(dots);
                } else {
                    container.appendChild(firstBtn);
                }
            }

            // 3. Center Page Input Container
            const inputWrapper = document.createElement('div');
            inputWrapper.className = 'flex items-center gap-1.5 px-3 py-1 rounded-xl bg-slate-100/50 dark:bg-[#11131e]/50 border border-slate-200/60 dark:border-[#202230] text-xs font-semibold text-slate-500 dark:text-slate-400 select-none';
            inputWrapper.innerHTML = `
                <input type="number" 
                    min="1" 
                    max="${totalPages}" 
                    value="${currentPage}" 
                    class="w-12 h-6 text-center rounded-lg bg-white dark:bg-[#1e2235] border border-slate-200/60 dark:border-[#2b2e46] text-pink-500 font-extrabold focus:border-pink-500 outline-none transition-all [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                <span>of</span>
                <span class="text-slate-800 dark:text-slate-200 font-bold">${totalPages}</span>
            `;
            
            const inputEl = inputWrapper.querySelector('input');
            const handlePageSubmit = (val) => {
                let targetPage = parseInt(val);
                if (isNaN(targetPage)) return;
                if (targetPage < 1) targetPage = 1;
                if (targetPage > totalPages) targetPage = totalPages;
                if (targetPage !== currentPage) {
                    currentPage = targetPage;
                    renderTable();
                } else {
                    inputEl.value = currentPage;
                }
            };
            
            inputEl.onkeydown = (e) => {
                if (e.key === 'Enter') {
                    handlePageSubmit(e.target.value);
                }
            };
            inputEl.onblur = (e) => {
                handlePageSubmit(e.target.value);
            };

            container.appendChild(inputWrapper);

            // 4. Last Page Button
            if (currentPage < totalPages) {
                if (currentPage < totalPages - 2) {
                    const dots = document.createElement('span');
                    dots.innerText = '...';
                    dots.className = 'hidden sm:inline text-xs font-bold text-slate-400 dark:text-slate-600 px-0.5';
                    container.appendChild(dots);
                }
                const lastBtn = document.createElement('button');
                lastBtn.innerText = totalPages;
                lastBtn.className = 'hidden sm:inline-flex items-center justify-center w-8 h-8 text-xs font-bold rounded-xl text-slate-600 dark:text-slate-400 bg-slate-100/50 hover:bg-slate-200/80 dark:bg-[#11131e]/50 dark:hover:bg-[#202230] hover:text-slate-900 dark:hover:text-white border border-slate-200/60 dark:border-[#202230] transition-all duration-300 cursor-pointer active:scale-90 hover:scale-105';
                lastBtn.onclick = () => { currentPage = totalPages; renderTable(); };
                container.appendChild(lastBtn);
            }

            // 5. Next Button
            const nextBtn = document.createElement('button');
            nextBtn.innerHTML = '<i class="fas fa-chevron-right text-xs"></i>';
            if (currentPage === totalPages) {
                nextBtn.className = 'relative inline-flex items-center justify-center w-8 h-8 rounded-xl text-slate-400 dark:text-slate-600 bg-slate-50/50 dark:bg-[#11131e]/20 border border-slate-100 dark:border-[#202230]/50 cursor-not-allowed select-none opacity-50';
            } else {
                nextBtn.className = 'relative inline-flex items-center justify-center w-8 h-8 rounded-xl text-slate-600 dark:text-slate-400 bg-slate-100/50 hover:bg-slate-200/80 dark:bg-[#11131e]/50 dark:hover:bg-[#202230] hover:text-slate-900 dark:hover:text-white border border-slate-200/60 dark:border-[#202230] transition-all duration-300 cursor-pointer active:scale-90 hover:scale-105';
                nextBtn.onclick = () => { currentPage++; renderTable(); };
            }
            container.appendChild(nextBtn);
        };

        // Sort Table
        window.sortTable = function(colIndex) {
            if (sortCol === colIndex) {
                sortAsc = !sortAsc;
            } else {
                sortCol = colIndex;
                sortAsc = true;
            }
            document.querySelectorAll('th i').forEach(i => i.className = 'fas fa-sort ml-1 opacity-50 group-hover:opacity-100');
            const th = document.querySelectorAll('th')[colIndex];
            if (th) {
                const icon = th.querySelector('i');
                if (icon) icon.className = sortAsc ? 'fas fa-sort-up ml-1' : 'fas fa-sort-down ml-1';
            }

            filteredData.sort((a, b) => {
                let valA, valB;
                if (colIndex === 0) { // No
                    valA = a.id;
                    valB = b.id;
                } else { // Feature
                    valA = a.feature.toLowerCase();
                    valB = b.feature.toLowerCase();
                }

                if (valA < valB) return sortAsc ? -1 : 1;
                if (valA > valB) return sortAsc ? 1 : -1;
                return 0;
            });

            renderTable();
        };

        // Search Input handler
        window.handleSearch = function(e) {
            const term = e.value.toLowerCase();
            filteredData = rawData.filter(item =>
                item.feature.toLowerCase().includes(term) ||
                item.description.toLowerCase().includes(term)
            );
            currentPage = 1;
            renderTable();
        };

        // Sync helper functions for payload & inputs
        window.syncBodyInputsToPayload = function() {
            const jsonTextarea = document.getElementById('jsonPayloadInput');
            if (!jsonTextarea) return;

            const bodyInputs = document.querySelectorAll('.param-input[data-in="body"], .param-input[data-in="json"]');
            if (bodyInputs.length === 0) return;

            let currentPayload = {};
            try {
                if (jsonTextarea.value.trim() !== '') {
                    currentPayload = JSON.parse(jsonTextarea.value.trim());
                }
            } catch(e) {}

            bodyInputs.forEach(input => {
                const name = input.getAttribute('data-name');
                const val = input.value;
                if (val !== undefined) {
                    if (val === 'true') {
                        currentPayload[name] = true;
                    } else if (val === 'false') {
                        currentPayload[name] = false;
                    } else if (!isNaN(val) && val.trim() !== '') {
                        currentPayload[name] = Number(val);
                    } else {
                        currentPayload[name] = val;
                    }
                }
            });

            jsonTextarea.value = JSON.stringify(currentPayload, null, 2);
        };

        window.syncPayloadToBodyInputs = function() {
            const jsonTextarea = document.getElementById('jsonPayloadInput');
            if (!jsonTextarea) return;

            try {
                const parsed = JSON.parse(jsonTextarea.value);
                if (parsed && typeof parsed === 'object') {
                    const bodyInputs = document.querySelectorAll('.param-input[data-in="body"], .param-input[data-in="json"]');
                    bodyInputs.forEach(input => {
                        const name = input.getAttribute('data-name');
                        if (parsed[name] !== undefined) {
                            const val = parsed[name];
                            input.value = typeof val === 'object' ? JSON.stringify(val) : val;
                        } else {
                            input.value = '';
                        }
                    });
                }
            } catch(e) {}
        };

        window.resetJsonPayloadExample = function() {
            if (!currentEndpoint) return;
            const jsonTextarea = document.getElementById('jsonPayloadInput');
            if (!jsonTextarea) return;

            let exampleObj = {};
            if (currentEndpoint.rawParameters) {
                currentEndpoint.rawParameters.forEach(p => {
                    if (p.in === 'body' || p.in === 'json') {
                        exampleObj[p.name] = (p.example !== undefined && String(p.example).trim() !== '') ? p.example : '';
                    }
                });
            }

            jsonTextarea.value = JSON.stringify(exampleObj, null, 2);
            window.syncPayloadToBodyInputs();
        };

        // Modal triggers
        window.openTryModal = function(id) {
            const endpoint = rawData.find(r => r.id === id);
            if (!endpoint) return;

            currentEndpoint = endpoint;

            const methodEl = document.getElementById('modalMethod');
            methodEl.innerText = endpoint.method;
            methodEl.className = "px-2 py-1 rounded text-xs font-bold uppercase shrink-0 ";
            if (endpoint.method === 'GET') methodEl.className += "bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 border border-blue-200 dark:border-blue-900/40";
            else if (endpoint.method === 'POST') methodEl.className += "bg-green-100 dark:bg-green-900/30 text-green-600 dark:text-green-400 border border-green-200 dark:border-green-900/40";
            else methodEl.className += "bg-gray-100 dark:bg-gray-800 text-gray-500";

            document.getElementById('modalTitle').innerText = endpoint.path;
            document.getElementById('modalDesc').innerText = endpoint.description;

            const paramsContainer = document.getElementById('modalParams');
            paramsContainer.innerHTML = '';
            document.getElementById('responseContainer').classList.add('hidden');
            document.getElementById('modalResponse').innerHTML = '';

            const executeBtn = document.getElementById('executeBtn');
            if (!hasAccess) {
                executeBtn.innerHTML = '<i class="fas fa-lock mr-1.5"></i> Upgrade Plan';
                executeBtn.className = "px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-amber-500 hover:bg-amber-600 transition-all flex items-center gap-2 cursor-pointer";
                executeBtn.onclick = function() {
                    window.location.href = '/dashboard/my-plan';
                };
                
                paramsContainer.innerHTML = '<div class="text-sm text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/15 p-4 rounded-xl border border-amber-200 dark:border-amber-900/30 flex items-center gap-3 font-semibold"><i class="fas fa-exclamation-triangle text-base shrink-0"></i> You need to upgrade your subscription plan to fetch or test this service.</div>';
            } else {
                executeBtn.innerHTML = '<i class="fas fa-play"></i> Execute';
                executeBtn.className = "px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-pink-500 to-rose-500 hover:from-pink-600 hover:to-rose-600 shadow-sm shadow-pink-500/20 transition-all flex items-center gap-2 cursor-pointer";
                executeBtn.onclick = function() {
                    executeEndpoint();
                };
            }

            if (hasAccess) {
                const rbInfo = endpoint.requestBodyInfo;
                const hasParameters = endpoint.rawParameters && endpoint.rawParameters.length > 0;

                if (hasParameters) {
                    endpoint.rawParameters.forEach(param => {
                        const div = document.createElement('div');
                        div.className = 'space-y-1.5';
                        const requiredStar = param.required ? '<span class="text-red-500">*</span>' : '';

                        let inputHtml = '';
                        const enumValues = param.enum || (param.schema && param.schema.enum);

                        if (param.format === 'binary' || (param.in === 'formData' && param.type === 'string' && param.format === 'binary')) { // Detect file
                            inputHtml = `<input type="file" id="param-${param.name}" class="w-full px-4 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-white focus:outline-none focus:border-pink-500 text-sm transition-colors param-input" data-name="${param.name}" data-in="${param.in}" data-type="file">`;
                        } else if (enumValues && enumValues.length > 0) {
                            const options = enumValues.map(val => `<option value="${val}">${val}</option>`).join('');
                            inputHtml = `<select id="param-${param.name}" onchange="window.syncBodyInputsToPayload()" class="w-full px-4 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-white focus:outline-none focus:border-pink-500 text-sm transition-colors param-input cursor-pointer" data-name="${param.name}" data-in="${param.in}">
                                            <option value="" disabled selected>Select option</option>
                                            ${options}
                                         </select>`;
                        } else {
                            let exampleVal = param.example !== undefined ? param.example : (param.schema && param.schema.example !== undefined ? param.schema.example : '');
                            if (typeof exampleVal === 'object') {
                                try { exampleVal = JSON.stringify(exampleVal); } catch(e) {}
                            }
                            const escapedVal = escapeHtml(exampleVal);
                            const placeholderText = escapeHtml(param.description || (param.required ? 'Type here...' : 'Optional...'));
                            inputHtml = `<input type="text" id="param-${param.name}" value="${escapedVal}" oninput="window.syncBodyInputsToPayload()" placeholder="${placeholderText}" class="w-full px-4 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-white focus:outline-none focus:border-pink-500 text-sm transition-colors param-input" data-name="${param.name}" data-in="${param.in}">`;
                        }

                        div.innerHTML = `
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5 uppercase tracking-wide">
                                ${param.name} ${requiredStar} <span class="text-[10px] text-slate-400 font-normal normal-case">(${param.in})</span>
                            </label>
                            ${inputHtml}
                        `;
                        paramsContainer.appendChild(div);
                    });
                }

                // Render Request Body Payload textarea if requestBodyInfo exists (or for non-GET methods, excluding form-data)
                const isFormDataContentType = (rbInfo && rbInfo.contentType && rbInfo.contentType.includes('form-data'));
                if (!isFormDataContentType && (rbInfo || (endpoint.method !== 'GET' && !hasParameters))) {
                    const payloadDiv = document.createElement('div');
                    payloadDiv.className = 'mt-6 pt-4 border-t border-slate-200 dark:border-[#202230] space-y-2';

                    let formattedJson = '';
                    const initObj = {};
                    if (endpoint.rawParameters) {
                        endpoint.rawParameters.forEach(p => {
                            if (p.in === 'body' || p.in === 'json') {
                                const inputEl = document.getElementById(`param-${p.name}`);
                                const val = inputEl ? inputEl.value : (p.example !== undefined ? p.example : '');
                                if (val === 'true') initObj[p.name] = true;
                                else if (val === 'false') initObj[p.name] = false;
                                else if (!isNaN(val) && String(val).trim() !== '') initObj[p.name] = Number(val);
                                else initObj[p.name] = val !== undefined ? val : '';
                            }
                        });
                    }

                    if (Object.keys(initObj).length > 0) {
                        formattedJson = JSON.stringify(initObj, null, 2);
                    } else if (rbInfo && rbInfo.example) {
                        try {
                            formattedJson = JSON.stringify(rbInfo.example, null, 2);
                        } catch (e) {
                            formattedJson = String(rbInfo.example);
                        }
                    }

                    const contentTypeLabel = (rbInfo && rbInfo.contentType) ? rbInfo.contentType : 'application/json';
                    const requiredBadge = (rbInfo && rbInfo.required) ? '<span class="text-[10px] text-red-500 font-bold ml-1">*required</span>' : '';

                    payloadDiv.innerHTML = `
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 uppercase tracking-wide font-cute flex items-center gap-1.5">
                                <i class="fas fa-file-code text-pink-500"></i> Request Body Payload
                                <span class="text-[10px] lowercase px-2 py-0.5 rounded bg-pink-500/10 text-pink-500 font-mono font-semibold">${contentTypeLabel}</span>
                                ${requiredBadge}
                            </label>
                            <button type="button" onclick="window.resetJsonPayloadExample()" class="px-2.5 py-0.5 rounded-full border border-pink-500/30 bg-pink-500/10 text-pink-500 hover:bg-pink-500/20 text-[11px] font-semibold flex items-center gap-1 transition-colors cursor-pointer" title="Reset Example">
                                <i class="fas fa-undo text-[10px]"></i> Reset
                            </button>
                        </div>
                        <textarea id="jsonPayloadInput" rows="6" oninput="window.syncPayloadToBodyInputs()" class="w-full px-4 py-3 rounded-xl bg-slate-950 border border-slate-800 text-pink-400 font-mono text-xs focus:outline-none focus:border-pink-500 transition-colors custom-scrollbar shadow-inner leading-relaxed" placeholder='{\n  "key": "value"\n}'>${formattedJson}</textarea>
                    `;
                    paramsContainer.appendChild(payloadDiv);
                } else if (!hasParameters) {
                    paramsContainer.innerHTML = '<div class="text-sm text-slate-400 italic bg-slate-50 dark:bg-slate-800/50 p-3 rounded-lg border border-slate-100 dark:border-slate-800">No parameters required for this endpoint.</div>';
                }
            }

            const tryModal = document.getElementById('tryModal');
            const modalPanel = document.getElementById('modalPanel');
            tryModal.classList.remove('hidden');
            setTimeout(() => {
                modalPanel.classList.remove('translate-y-full', 'scale-95', 'opacity-0');
            }, 10);
        };

        window.closeTryModal = function() {
            const tryModal = document.getElementById('tryModal');
            const modalPanel = document.getElementById('modalPanel');
            if (modalPanel) modalPanel.classList.add('translate-y-full', 'scale-95', 'opacity-0');
            setTimeout(() => {
                if (tryModal) tryModal.classList.add('hidden');
                currentEndpoint = null;
            }, 300);
        };

        // Execute Endpoint sandbox
        window.executeEndpoint = async function() {
            if (!hasAccess) {
                window.location.href = '/dashboard/my-plan';
                return;
            }
            if (!currentEndpoint) return;

            const inputs = document.querySelectorAll('.param-input');
            let queryParams = new URLSearchParams();
            const formData = new FormData();
            let hasFormData = false;

            inputs.forEach(input => {
                const name = input.getAttribute('data-name');
                const type = input.getAttribute('data-in'); // 'query', 'path', 'formData', 'body'

                if (type === 'query' && input.value.trim() !== '') {
                    queryParams.append(name, input.value.trim());
                } else if (type === 'formData') {
                    hasFormData = true;
                    if (input.getAttribute('data-type') === 'file') {
                        if (input.files.length > 0) {
                            formData.append(name, input.files[0]);
                        }
                    } else {
                        if (input.value.trim() !== '') {
                            formData.append(name, input.value.trim());
                        }
                    }
                }
            });

            let url = currentEndpoint.path;

            // Handle path parameters substitution
            inputs.forEach(input => {
                const name = input.getAttribute('data-name');
                const type = input.getAttribute('data-in');
                if (type === 'path' && input.value.trim() !== '') {
                    url = url.replace(`{${name}}`, encodeURIComponent(input.value.trim()));
                }
            });

            const queryString = queryParams.toString();
            if (queryString) {
                url += (url.includes('?') ? '&' : '?') + queryString;
            }

            const btn = document.getElementById('executeBtn');
            if (!btn) return;
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Running...';
            btn.disabled = true;
            btn.classList.add('opacity-70', 'cursor-not-allowed');

            const options = {
                method: currentEndpoint.method,
                headers: {}
            };

            const jsonPayloadTextarea = document.getElementById('jsonPayloadInput');
            const rbInfo = currentEndpoint.requestBodyInfo;

            if (currentEndpoint.method !== 'GET') {
                if (hasFormData || (rbInfo && rbInfo.contentType && rbInfo.contentType.includes('form-data'))) {
                    options.body = formData;
                } else if (jsonPayloadTextarea && jsonPayloadTextarea.value.trim() !== '') {
                    options.headers['Content-Type'] = (rbInfo && rbInfo.contentType) ? rbInfo.contentType : 'application/json';
                    options.body = jsonPayloadTextarea.value.trim();
                } else if (rbInfo && rbInfo.contentType && rbInfo.contentType.includes('urlencoded')) {
                    const formUrlEncoded = new URLSearchParams();
                    inputs.forEach(input => {
                        const name = input.getAttribute('data-name');
                        const type = input.getAttribute('data-in');
                        if ((type === 'formData' || type === 'body') && input.value.trim() !== '') {
                            formUrlEncoded.append(name, input.value.trim());
                        }
                    });
                    options.headers['Content-Type'] = 'application/x-www-form-urlencoded';
                    options.body = formUrlEncoded.toString();
                }
            }

            try {
                const startTime = performance.now();

                // Display Request URL
                const fullUrl = window.location.origin + url;
                document.getElementById('requestUrl').innerText = fullUrl;
                document.getElementById('requestUrlContainer').classList.remove('hidden');

                const res = await fetch(url, options);
                const endTime = performance.now();
                const duration = Math.round(endTime - startTime);

                let data;
                const contentType = res.headers.get("content-type");

                if (contentType && contentType.includes("application/json")) {
                    data = await res.json();
                } else if (contentType && (contentType.startsWith("image/") || contentType.startsWith("video/") || contentType.startsWith("audio/"))) {
                    data = await res.blob();
                } else {
                    data = await res.text();
                }

                showResponse(res.status, duration, data, contentType);

            } catch (err) {
                showResponse('ERR', 0, { error: err.message });
            } finally {
                btn.innerHTML = originalText;
                btn.disabled = false;
                btn.classList.remove('opacity-70', 'cursor-not-allowed');
            }
        };

        window.showResponse = function(status, duration, data, contentType) {
            const container = document.getElementById('responseContainer');
            const statusEl = document.getElementById('responseStatus');
            const codeBlock = document.getElementById('modalResponse');

            codeBlock.data = data;
            codeBlock.contentType = contentType;

            container.classList.remove('hidden');

            let statusColor = 'text-green-500';
            if (status >= 400 || status === 'ERR') statusColor = 'text-red-500';
            statusEl.innerHTML = `<span class="${statusColor} font-bold">${status}</span> <span class="text-slate-400 ml-1">${duration}ms</span>`;

            codeBlock.innerHTML = '';
            codeBlock.className = "bg-slate-950 text-gray-300 p-4 rounded-xl text-xs font-mono overflow-auto max-h-60 custom-scrollbar border border-slate-800";

            if (data instanceof Blob) {
                codeBlock.classList.remove('max-h-60', 'overflow-auto');
                const url = URL.createObjectURL(data);
                if (contentType.startsWith('image/')) {
                    codeBlock.innerHTML = `<img src="${url}" class="max-w-full h-auto rounded mx-auto shadow-lg" alt="Response Image">`;
                } else if (contentType.startsWith('video/')) {
                    codeBlock.innerHTML = `<video controls class="max-w-full h-auto rounded mx-auto shadow-lg" src="${url}"></video>`;
                } else if (contentType.startsWith('audio/')) {
                    codeBlock.innerHTML = `<audio controls class="w-full mt-2" src="${url}"></audio>`;
                }
            } else if (typeof data === 'object') {
                codeBlock.innerHTML = syntaxHighlight(data);
            } else {
                codeBlock.innerText = data;
            }
        };

        window.syntaxHighlight = function(json) {
            if (typeof json != 'string') {
                json = JSON.stringify(json, undefined, 2);
            }
            json = json.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            return json.replace(/("(\\u[a-zA-Z0-9]{4}|\\[^u]|[^\\"])*"(\s*:)?|\b(true|false|null)\b|-?\d+(?:\.\d*)?(?:[eE][+\-]?\d+)?)/g, function (match) {
                var cls = 'number';
                if (/^"/.test(match)) {
                    if (/:$/.test(match)) {
                        cls = 'key';
                    } else {
                        cls = 'string';
                    }
                } else if (/true|false/.test(match)) {
                    cls = 'boolean';
                } else if (/null/.test(match)) {
                    cls = 'null';
                }
                return '<span class="' + cls + '">' + match + '</span>';
            });
        };

        window.copyResponse = async function() {
            const btn = (window.event && window.event.currentTarget) || document.querySelector('button[onclick="copyResponse()"]');
            const codeBlock = document.getElementById('modalResponse');
            const data = codeBlock.data;
            const contentType = codeBlock.contentType;

            try {
                if (data instanceof Blob && contentType && contentType.startsWith('image/')) {
                    if (navigator.clipboard && window.ClipboardItem) {
                        const item = new ClipboardItem({ [contentType]: data });
                        await navigator.clipboard.write([item]);
                        showCopyFeedback(btn, 'Copied!');
                    } else {
                        throw new Error('ClipboardItem not supported');
                    }
                } else {
                    const textToCopy = codeBlock.innerText;
                    await copyToClipboard(textToCopy);
                    showCopyFeedback(btn, 'Copied!');
                }
            } catch (err) {
                console.error(err);
                if (data instanceof Blob && contentType && contentType.startsWith('image/')) {
                    const url = URL.createObjectURL(data);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = `result-${Date.now()}.${contentType.split('/')[1]}`;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    showCopyFeedback(btn, 'Downloaded!');
                } else {
                    showCopyFeedback(btn, 'Failed!', true);
                }
            }
        };

        window.copyRequestUrl = async function() {
            const btn = (window.event && window.event.currentTarget) || document.querySelector('button[onclick="copyRequestUrl()"]');
            const url = document.getElementById('requestUrl').innerText;
            try {
                await copyToClipboard(url);
                const originalHtml = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check text-green-500"></i>';
                setTimeout(() => btn.innerHTML = originalHtml, 2000);
            } catch (err) {
                console.error(err);
            }
        };

        window.copyBaseUrl = async function() {
            const baseUrl = document.getElementById('baseUrlText')?.innerText || '{{ url('/') }}';
            const icon = document.getElementById('baseUrlCopyIcon');
            try {
                await copyToClipboard(baseUrl);
                if (icon) {
                    icon.className = 'fas fa-check text-green-500 text-xs';
                    setTimeout(() => {
                        icon.className = 'fas fa-copy text-xs';
                    }, 2000);
                }
            } catch (err) {
                console.error('Failed to copy Base URL', err);
            }
        };

        window.copyToClipboard = async function(text) {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                return await navigator.clipboard.writeText(text);
            } else {
                const textArea = document.createElement("textarea");
                textArea.value = text;
                textArea.style.position = "fixed";
                textArea.style.left = "-9999px";
                textArea.style.top = "0";
                document.body.appendChild(textArea);
                textArea.focus();
                textArea.select();
                const successful = document.execCommand('copy');
                document.body.removeChild(textArea);
                if (!successful) throw new Error('Fallback copy failed');
            }
        };

        window.showCopyFeedback = function(btn, text, isError = false) {
            const originalText = btn.innerText;
            btn.innerText = text;
            if (isError) btn.classList.replace('bg-slate-700', 'bg-red-600');
            else btn.classList.replace('bg-slate-700', 'bg-green-600');

            setTimeout(() => {
                btn.innerText = originalText;
                if (isError) btn.classList.replace('bg-red-600', 'bg-slate-700');
                else btn.classList.replace('bg-green-600', 'bg-slate-700');
            }, 2000);
        };

        // Auto initialize on DOM Load & Livewire navigation
        initEndpoints();
        document.addEventListener('DOMContentLoaded', initEndpoints);
        document.addEventListener('livewire:navigated', initEndpoints);
    })();
</script>
</div>
</div>
