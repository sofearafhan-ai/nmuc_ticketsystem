@extends('layouts.admin')

@section('title', 'Admin - Dashboard')

@section('content')

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="space-y-6">

    <div class="bg-gradient-to-r from-orange-100 via-indigo-50 to-blue-100 p-6 rounded-3xl shadow-sm">
        <div class="mb-4">
            <h2 class="text-xl font-bold text-slate-800">Quick Overview</h2>
            <p class="text-xs text-slate-500">Department-wide overview statistics for {{ Auth::user()->department->department_code ?? Auth::user()->department->code ?? 'all' }} department</p>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-6 gap-3">

            <div class="bg-white/70 backdrop-blur-md p-4 rounded-2xl border border-white/60 shadow-sm flex flex-col justify-between">
                <div>
                    <h3 class="text-2xl font-black text-slate-800">{{ $deptTicketStats['total'] ?? 0 }}</h3>
                    <p class="text-xs font-semibold text-slate-500 mt-1">Total Tickets</p>
                </div>
            </div>

            <div class="bg-white/70 backdrop-blur-md p-4 rounded-2xl border border-white/60 shadow-sm flex flex-col justify-between">
                <div>
                    <h3 class="text-2xl font-black text-slate-800">{{ $deptTicketStats['new'] ?? 0 }}</h3>
                    <p class="text-xs font-semibold text-slate-500 mt-1">New Tickets</p>
                </div>
            </div>

            <div class="bg-white/70 backdrop-blur-md p-4 rounded-2xl border border-white/60 shadow-sm flex flex-col justify-between">
                <div>
                    <h3 class="text-2xl font-black text-slate-800">{{ $deptTicketStats['processing'] ?? 0 }}</h3>
                    <p class="text-xs font-semibold text-slate-500 mt-1">In Process</p>
                </div>
            </div>

            <div class="bg-white/70 backdrop-blur-md p-4 rounded-2xl border border-white/60 shadow-sm flex flex-col justify-between">
                <div>
                    <h3 class="text-2xl font-black text-slate-800">{{ $deptTicketStats['pending'] ?? 0 }}</h3>
                    <p class="text-xs font-semibold text-slate-500 mt-1">Pending Tickets</p>
                </div>
            </div>

            <div class="bg-white/70 backdrop-blur-md p-4 rounded-2xl border border-white/60 shadow-sm flex flex-col justify-between">
                <div>
                    <h3 class="text-2xl font-black text-slate-800">{{ $deptTicketStats['close'] ?? 0 }}</h3>
                    <p class="text-xs font-semibold text-slate-500 mt-1">Close Tickets</p>
                </div>
            </div>

            <div class="bg-white/70 backdrop-blur-md p-4 rounded-2xl border border-white/60 shadow-sm flex flex-col justify-between">
                <div>
                    <h3 class="text-2xl font-black text-slate-800">{{ $inventoryStats['total'] ?? 0 }}</h3>
                    <p class="text-xs font-semibold text-slate-500 mt-1">Total Assets</p>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <div class="lg:col-span-2 bg-white p-6 rounded-3xl shadow-sm border border-slate-100 flex flex-col justify-between">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                <div>
                    <h3 class="font-bold text-slate-800 text-lg mb-1">Inventory & Ticket Trends</h3>
                    <p class="text-xs text-slate-400">Department-wide monthly trends</p>
                </div>

                <div class="flex flex-wrap items-center gap-4 text-[11px] font-bold uppercase tracking-wider text-slate-600">
                    <div class="flex items-center gap-2">
                        <span class="w-5 h-0.5 bg-emerald-500 inline-block rounded-full"></span>
                        <span>Active</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-5 border-t-2 border-dashed border-slate-400 inline-block"></span>
                        <span>Inactive</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-5 h-0.5 bg-orange-500 inline-block rounded-full"></span>
                        <span>Tickets</span>
                    </div>
                </div>
            </div>

            <div class="h-64 relative">
                <canvas id="stackedBarChart"></canvas>
            </div>

            <div class="flex items-center gap-8 pt-4 border-t border-slate-100 mt-2">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    <div>
                        <h4 class="font-extrabold text-slate-800 text-sm">{{ $inventoryStats['active'] ?? 0 }}</h4>
                        <p class="text-xs text-slate-400">Active Assets</p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-slate-100 text-slate-600 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-clock"></i>
                    </div>
                    <div>
                        <h4 class="font-extrabold text-slate-800 text-sm">{{ $inventoryStats['inactive'] ?? 0 }}</h4>
                        <p class="text-xs text-slate-400">Inactive Assets</p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-orange-100 text-orange-500 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-box"></i>
                    </div>
                    <div>
                        <h4 class="font-extrabold text-slate-800 text-sm">{{ $deptTicketStats['total'] ?? 0 }}</h4>
                        <p class="text-xs text-slate-400">Total Dept Tickets</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-100 flex flex-col justify-between">
            <div>
                <h3 class="font-bold text-slate-800 text-lg mb-1">My Tickets Overview</h3>
                <p class="text-xs text-slate-400 mb-2">Assigned directly to you</p>
            </div>

            <div class="relative h-56 flex justify-center items-center">
                <canvas id="normalDoughnutChart"></canvas>
                <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                    <span class="text-4xl font-black text-slate-800">{{ $myTicketStats['total'] ?? 0 }}</span>
                    <span class="text-xs text-slate-400 font-medium">My Total Tickets</span>
                </div>
            </div>

            <div class="space-y-2.5 text-xs font-semibold border-t border-slate-100 pt-4">
                <div class="flex justify-between items-center">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                        <span class="text-emerald-600">New Tickets</span>
                    </div>
                    <span class="text-emerald-500 font-bold">{{ $myTicketStats['new'] ?? 0 }}</span>
                </div>

                <div class="flex justify-between items-center">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span>
                        <span class="text-blue-600">In Processing</span>
                    </div>
                    <span class="text-blue-500 font-bold">{{ $myTicketStats['processing'] ?? 0 }}</span>
                </div>

                <div class="flex justify-between items-center">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                        <span class="text-amber-600">Pending Tickets</span>
                    </div>
                    <span class="text-amber-500 font-bold">{{ $myTicketStats['pending'] ?? 0 }}</span>
                </div>

                <div class="flex justify-between items-center">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-red-500"></span>
                        <span class="text-red-600">Closed Tickets</span>
                    </div>
                    <span class="text-red-500 font-bold">{{ $myTicketStats['close'] ?? 0 }}</span>
                </div>
            </div>
        </div>

    </div>

     <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200/80">
        <form action="{{ route('admin.dashboard') }}" method="GET" class="space-y-4">

            <div class="flex flex-col sm:flex-row items-center gap-3">
                <div class="relative flex-1 w-full">
                    <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                    <input type="text" name="search" value="{{ request('search') }}" 
                           placeholder="Search..." 
                           class="w-full pl-11 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:ring-2 focus:ring-orange-500 focus:bg-white outline-none transition">
                </div>

                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <button type="submit" 
                            class="flex-1 sm:flex-initial px-6 py-2.5 bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs rounded-xl shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-filter"></i> Filter
                    </button>

                    @if(request()->hasAny(['search', 'category', 'type', 'priority']))
                        <a href="{{ route('admin.dashboard') }}" 
                           class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs rounded-xl transition flex items-center gap-1.5"
                           title="Reset Filters">
                            <i class="fa-solid fa-rotate-right"></i>
                        </a>
                    @endif
                </div>
            </div>

            <hr class="border-slate-100">

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-3 gap-3 pt-2">
                
                <div>
                    <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-500 mb-1.5">Category</label>
                    <select name="category" onchange="this.form.submit()" 
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 font-medium focus:ring-2 focus:ring-orange-500 outline-none transition cursor-pointer">
                        <option value="">All Categories</option>
                        <option value="Hardware" {{ request('category') == 'Hardware' ? 'selected' : '' }}>Hardware</option>
                        <option value="Software" {{ request('category') == 'Software' ? 'selected' : '' }}>Software</option>
                        <option value="Network" {{ request('category') == 'Network' ? 'selected' : '' }}>Network</option>
                        <option value="Facility" {{ request('category') == 'Facility' ? 'selected' : '' }}>Facility</option>
                        <option value="Others" {{ request('category') == 'Others' ? 'selected' : '' }}>Others</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-500 mb-1.5">Type</label>
                    <select name="type" onchange="this.form.submit()" 
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 font-medium focus:ring-2 focus:ring-orange-500 outline-none transition cursor-pointer">
                        <option value="">All Types</option>
                        <option value="Incident" {{ request('type') == 'Incident' ? 'selected' : '' }}>Incident</option>
                        <option value="Request" {{ request('type') == 'Request' ? 'selected' : '' }}>Request</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-500 mb-1.5">Priority</label>
                    <select name="priority" onchange="this.form.submit()" 
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 font-medium focus:ring-2 focus:ring-orange-500 outline-none transition cursor-pointer">
                        <option value="">All Priorities</option>
                        <option value="Low" {{ request('priority') == 'Low' ? 'selected' : '' }}>Low</option>
                        <option value="Medium" {{ request('priority') == 'Medium' ? 'selected' : '' }}>Medium</option>
                        <option value="High" {{ request('priority') == 'High' ? 'selected' : '' }}>High</option>
                        <option value="Urgent" {{ request('priority') == 'Urgent' ? 'selected' : '' }}>Urgent</option>
                    </select>
                </div>

            </div>

        </form>
    </div>

        <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-100 space-y-4">
            <div class="flex justify-between items-center border-b pb-3">
                <div>
                    <h3 class="font-bold text-slate-800 text-base flex items-center gap-2">
                        <i class="fa-solid fa-ticket text-orange-500"></i> New Unassigned Tickets
                    </h3>
                    <p class="text-xs text-slate-400">Tickets awaiting PIC assignment for {{ Auth::user()->department->department_code ?? Auth::user()->department->code ?? 'all' }} department</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left text-slate-600">
                    <thead class="border-b border-orange-100 bg-orange-50 text-orange-400 uppercase text-[11px] font-bold tracking-wider">
                        <tr>
                            <th scope="col" class="px-4 py-3 text-center truncate max-w-xs">Ticket ID</th>
                            <th scope="col" class="px-4 py-3 text-center">Title</th>
                            <th scope="col" class="px-4 py-3 text-center truncate max-w-xs">Submitted by</th>
                            <th scope="col" class="px-4 py-3 text-center">Category</th>
                            <th scope="col" class="px-4 py-3 text-center">Type</th>
                            <th scope="col" class="px-4 py-3 text-center">Priority</th>
                            <th scope="col" class="px-4 py-3 text-center">Status</th>
                            <th scope="col" class="px-4 py-3 text-center">Date</th>
                            <th scope="col" class="px-4 py-3 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentTickets as $ticket)
                        @php
                            $tId = $ticket->ticket_id ?? $ticket->id;
                        @endphp
                        <tr class="border-b border-slate-100 hover:bg-slate-50 transition">
                            <td class="py-3 px-4 text-xs font-extrabold text-slate-900 text-center truncate max-w-xs">
                                #TC-{{ $tId }}
                            </td>
                            <td class="py-3 px-4 text-xs text-slate-700 font-medium">
                                {{ $ticket->title }}
                            </td>
                            <td class="py-3 px-4 text-xs text-slate-700 font-semibold text-center">
                                {{ $ticket->user_name ?? ($ticket->user->name ?? 'User') }}
                            </td>
                            <td class="py-3 px-4 text-xs text-slate-700 font-medium text-center">
                                {{ $ticket->category }}
                            </td>
                            <td class="py-3 px-4 text-xs text-slate-700 font-medium text-center">
                                {{ $ticket->type }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 font-bold rounded-full text-[10px]
                                    @if($ticket->priority == 'Urgent') bg-red-100 text-red-800
                                    @elseif($ticket->priority == 'High') bg-orange-200 text-orange-900
                                    @elseif($ticket->priority == 'Medium') bg-yellow-100 text-yellow-800
                                    @else bg-slate-100 text-slate-800 @endif">
                                    {{ $ticket->priority }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2.5 py-1 rounded-full font-bold text-[10px] bg-emerald-100 text-emerald-700">
                                    {{ $ticket->status }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-xs text-slate-500 text-center truncate max-w-xs">
                                @if(!empty($ticket->created_at))
                                    {{ is_string($ticket->created_at) ? \Carbon\Carbon::parse($ticket->created_at)->format('d M Y') : $ticket->created_at->format('d M Y') }}
                                @else
                                    {{ $ticket->date ? \Carbon\Carbon::parse($ticket->date)->format('d M Y') : '-' }}
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('admin.tickets.edit', $tId) }}" 
                                    class="px-3 py-1.5 bg-orange-500 hover:bg-orange-600 text-white rounded-lg text-xs font-bold transition flex items-center gap-1">
                                        <i class="fa-solid fa-user-plus"></i> Assign PIC
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-6 text-center text-slate-400 text-xs font-medium">
                                No unassigned tickets available right now.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            @if($recentTickets->hasPages())
                <div class="pt-4 border-t border-slate-100">
                    {{ $recentTickets->links() }}
                </div>
            @endif
        </div>
    </div>

</div>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        
        const ctxBar = document.getElementById('stackedBarChart').getContext('2d');

        const activeGradient = ctxBar.createLinearGradient(0, 0, 0, 260);
        activeGradient.addColorStop(0, 'rgba(16, 185, 129, 0.18)');
        activeGradient.addColorStop(1, 'rgba(16, 185, 129, 0.0)');

        const ticketGradient = ctxBar.createLinearGradient(0, 0, 0, 260);
        ticketGradient.addColorStop(0, 'rgba(249, 115, 22, 0.15)');
        ticketGradient.addColorStop(1, 'rgba(249, 115, 22, 0.0)');

        new Chart(ctxBar, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'June', 'July', 'Aug', 'Sept', 'Oct', 'Nov', 'Dec'],
                datasets: [
                    {
                        label: 'Active Assets',
                        data: {!! json_encode($activeMonthly ?? [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]) !!},
                        borderColor: '#10b981',
                        backgroundColor: activeGradient,
                        borderWidth: 2.2,
                        tension: 0.45,
                        fill: true,
                        spanGaps: true,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#10b981',
                        pointBorderWidth: 2
                    },
                    {
                        label: 'Inactive Assets',
                        data: {!! json_encode($inactiveMonthly ?? [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]) !!},
                        borderColor: '#94a3b8',
                        backgroundColor: 'rgba(148, 163, 184, 0.06)',
                        borderWidth: 2,
                        borderDash: [5, 5],
                        tension: 0.45,
                        fill: true,
                        spanGaps: true,
                        pointRadius: 0,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#94a3b8'
                    },
                    {
                        label: 'Total Tickets',
                        data: {!! json_encode($ticketsMonthly ?? [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]) !!},
                        borderColor: '#f97316',
                        backgroundColor: ticketGradient,
                        borderWidth: 2.2,
                        tension: 0.45,
                        fill: true,
                        spanGaps: true,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#f97316',
                        pointBorderWidth: 2
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: {
                            color: '#94a3b8',
                            font: { size: 11, weight: '600' },
                            padding: 8
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#f1f5f9' },
                        border: { display: false },
                        ticks: {
                            stepSize: 1,
                            precision: 0,
                            color: '#94a3b8',
                            font: { size: 11 },
                            padding: 8
                        }
                    }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleColor: '#ffffff',
                        bodyColor: '#e2e8f0',
                        padding: 10,
                        cornerRadius: 8,
                        usePointStyle: true
                    }
                }
            }
        });

        const ctxNormal = document.getElementById('normalDoughnutChart').getContext('2d');
        
        const countNew = {{ $myTicketStats['new'] ?? 0 }};
        const countProc = {{ $myTicketStats['processing'] ?? 0 }};
        const countPending = {{ $myTicketStats['pending'] ?? 0 }};
        const countClose = {{ $myTicketStats['close'] ?? 0 }};

        new Chart(ctxNormal, {
            type: 'doughnut',
            data: {
                labels: ['New', 'In Processing', 'Pending', 'Closed'],
                datasets: [{
                    data: [countNew, countProc, countPending, countClose],
                    backgroundColor: ['#10b981', '#3b82f6', '#dfaa41', '#e82a2a'],
                    borderWidth: 3,
                    borderColor: '#ffffff',
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '75%',
                plugins: {
                    legend: { display: false }
                }
            }
        });

    });
</script>
@endsection