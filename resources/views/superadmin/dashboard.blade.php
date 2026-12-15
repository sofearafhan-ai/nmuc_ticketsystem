@extends('layouts.superadmin')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col md:flex-row justify-between items-start md:items-center bg-[#0d1527] p-6 rounded-2xl text-white shadow-md gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="bg-purple-600 text-white text-[10px] font-extrabold px-3 py-1 rounded-full uppercase tracking-wider shadow-sm flex items-center gap-1">
                    OVERALL SYSTEM OVERVIEW
                </span>
                <h1 class="text-2xl font-bold">Super Admin Dashboard</h1>
            </div>
            <p class="text-xs text-slate-400 mt-1">Cross-departmental management & global system performance statistics.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div class="space-y-1">
                <span class="text-xs font-bold uppercase text-slate-400 tracking-wider">Total Tickets</span>
                <h3 class="text-2xl font-extrabold text-slate-800">{{ $ticketStats['total'] ?? 0 }}</h3>
                <p class="text-[11px] text-emerald-600 font-semibold flex items-center gap-1">
                    <i class="fa-solid fa-layer-group"></i> All Departments
                </p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-orange-100 text-orange-500 flex items-center justify-center text-xl shadow-inner">
                <i class="fa-solid fa-ticket"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div class="space-y-1">
                <span class="text-xs font-bold uppercase text-slate-400 tracking-wider">Total Users</span>
                <h3 class="text-2xl font-extrabold text-slate-800">{{ $userStats['total'] ?? 0 }}</h3>
                <p class="text-[11px] text-purple-600 font-semibold flex items-center gap-1">
                    <i class="fa-solid fa-user-shield"></i> {{ $userStats['admins'] ?? 0 }} Admins / {{ $userStats['user'] ?? 0 }} User
                </p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-purple-100 text-purple-600 flex items-center justify-center text-xl shadow-inner">
                <i class="fa-solid fa-users"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div class="space-y-1">
                <span class="text-xs font-bold uppercase text-slate-400 tracking-wider">Total Assets</span>
                <h3 class="text-2xl font-extrabold text-slate-800">{{ $inventoryStats['total'] ?? 0 }}</h3>
                <p class="text-[11px] text-blue-600 font-semibold flex items-center gap-1">
                    <i class="fa-solid fa-box"></i> {{ $inventoryStats['active'] ?? 0 }} Active Items
                </p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-blue-100 text-blue-500 flex items-center justify-center text-xl shadow-inner">
                <i class="fa-solid fa-boxes-stacked"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div class="space-y-1">
                <span class="text-xs font-bold uppercase text-slate-400 tracking-wider">Departments</span>
                <h3 class="text-2xl font-extrabold text-slate-800">{{ $userStats['departments'] ?? 0 }}</h3>
                <p class="text-[11px] text-amber-600 font-semibold flex items-center gap-1">
                    <i class="fa-solid fa-sitemap"></i> System Managed
                </p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-100 text-amber-500 flex items-center justify-center text-xl shadow-inner">
                <i class="fa-solid fa-building"></i>
            </div>
        </div>

    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="bg-emerald-50 border border-emerald-200 p-4 rounded-2xl text-center">
            <span class="text-xs font-bold text-emerald-700 uppercase">New Tickets</span>
            <div class="text-xl font-extrabold text-emerald-900 mt-1">{{ $ticketStats['new'] ?? 0 }}</div>
        </div>
        <div class="bg-blue-50 border border-blue-200 p-4 rounded-2xl text-center">
            <span class="text-xs font-bold text-blue-700 uppercase">Processing</span>
            <div class="text-xl font-extrabold text-blue-900 mt-1">{{ $ticketStats['processing'] ?? 0 }}</div>
        </div>
        <div class="bg-amber-50 border border-amber-200 p-4 rounded-2xl text-center">
            <span class="text-xs font-bold text-amber-700 uppercase">Pending</span>
            <div class="text-xl font-extrabold text-amber-900 mt-1">{{ $ticketStats['pending'] ?? 0 }}</div>
        </div>
        <div class="bg-red-50 border border-red-200 p-4 rounded-2xl text-center">
            <span class="text-xs font-bold text-red-700 uppercase">Closed Tickets</span>
            <div class="text-xl font-extrabold text-red-900 mt-1">{{ $ticketStats['close'] ?? 0 }}</div>
        </div>
    </div>

    <!-- FILTER BOX (MACAM ADMIN) -->
    <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200/80">
        <form action="{{ route('superadmin.dashboard') }}" method="GET" class="space-y-4">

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

                    @if(request()->hasAny(['search', 'department', 'category', 'type', 'priority']))
                        <a href="{{ route('superadmin.dashboard') }}" 
                           class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs rounded-xl transition flex items-center gap-1.5"
                           title="Reset Filters">
                            <i class="fa-solid fa-rotate-right"></i>
                        </a>
                    @endif
                </div>
            </div>

            <hr class="border-slate-100">

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2">
                <div>
                    <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-500 mb-1.5">Department</label>
                    <select name="department" onchange="this.form.submit()" 
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 font-medium focus:ring-2 focus:ring-orange-500 outline-none transition cursor-pointer">
                        <option value="">All Departments</option>
                        @foreach(($departments ?? []) as $dept)
                            <option value="{{ $dept->department_id }}" {{ request('department') == $dept->department_id ? 'selected' : '' }}>
                                {{ $dept->department_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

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

    <!-- NEW UNASSIGNED TICKETS TABLE (MACAM ADMIN + PAGINATION 10) -->
    <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-100 space-y-4">
        <div class="flex justify-between items-center border-b pb-3">
            <div>
                <h3 class="font-bold text-slate-800 text-base flex items-center gap-2">
                    <i class="fa-solid fa-ticket text-orange-500"></i> New Unassigned Tickets
                </h3>
                <p class="text-xs text-slate-400">Tickets awaiting PIC assignment across all departments</p>
            </div>
            <a href="{{ route('superadmin.tickets.index') }}" class="text-xs font-bold text-orange-600 hover:underline flex items-center gap-1">
                <span>View All Tickets</span>
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left text-slate-600">
                <thead class="border-b border-orange-100 bg-orange-50 text-orange-400 uppercase text-[11px] font-bold tracking-wider">
                    <tr>
                        <th scope="col" class="px-4 py-3 text-center truncate max-w-xs">Ticket ID</th>
                        <th scope="col" class="px-4 py-3 text-center">Title</th>
                        <th scope="col" class="px-4 py-3 text-center">Submitted by</th>
                        <th scope="col" class="px-4 py-3 text-center">Category</th>
                        <th scope="col" class="px-4 py-3 text-center">Type</th>
                        <th scope="col" class="px-4 py-3 text-center">Priority</th>
                        <th scope="col" class="px-4 py-3 text-center">Department</th>
                        <th scope="col" class="px-4 py-3 text-center">Status</th>
                        <th scope="col" class="px-4 py-3 text-center">Date</th>
                        <th scope="col" class="px-4 py-3 text-center">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentTickets as $ticket)
                        @php
                            $tId = $ticket->ticket_id ?? $ticket->id;
                            $formattedTicketNo = str_starts_with((string)$tId, '#') ? $tId : '#TC-' . $tId;

                            $rawDept = $ticket->department_name ?? $ticket->department ?? null;
                            if (is_string($rawDept)) {
                                $decoded = json_decode($rawDept, true);
                                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                    $rawDept = $decoded;
                                }
                            }
                            if (is_array($rawDept)) {
                                $deptName = $rawDept['department_name'] ?? $rawDept['name'] ?? null;
                            } elseif (is_object($rawDept)) {
                                $deptName = $rawDept->department_name ?? $rawDept->name ?? null;
                            } else {
                                $deptName = $rawDept;
                            }
                        @endphp
                        <tr class="border-b border-slate-100 hover:bg-slate-50 transition">
                            <td class="py-3 px-4 text-xs font-extrabold text-slate-900 text-center truncate max-w-xs">
                                {{ $formattedTicketNo }}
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
                            <td class="py-3 px-4 text-xs text-slate-500 font-medium text-center">
                                {{ $deptName ?? '-' }}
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
                                    <a href="{{ route('superadmin.tickets.edit', $tId) }}" 
                                       class="px-3 py-1.5 bg-orange-500 hover:bg-orange-600 text-white rounded-lg text-xs font-bold transition flex items-center gap-1">
                                        <i class="fa-solid fa-user-plus"></i> Assign PIC
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-4 py-6 text-center text-slate-400 text-xs font-medium">
                                No unassigned tickets available right now.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($recentTickets, 'hasPages') && $recentTickets->hasPages())
            <div class="pt-4 border-t border-slate-100">
                {{ $recentTickets->links() }}
            </div>
        @endif
    </div>

</div>
@endsection