@extends('layouts.admin')

@section('title', 'Admin - Ticket List')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col md:flex-row justify-between items-start md:items-center bg-[#0d1527] p-6 rounded-2xl text-white shadow-md gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="bg-orange-600 text-white text-[10px] font-extrabold px-3 py-1 rounded-full uppercase tracking-wider shadow-sm">{{ Auth::user()->department->department_code ?? Auth::user()->department->code ?? 'all' }} DEPARTMENT</span>
                <h1 class="text-2xl font-bold">Manage Support Tickets</h1>
            </div>
            <p class="text-xs text-slate-400 mt-1">Review, filter, and manage support tickets.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="bg-emerald-50 border-l-4 border-emerald-500 p-4 rounded-xl shadow-sm text-emerald-800 flex items-start justify-between">
            <div class="flex items-center gap-3 text-sm font-medium">
                <i class="fa-solid fa-circle-check text-emerald-500 text-lg shrink-0"></i>
                <div>
                    <h4 class="font-bold text-emerald-900">Success!</h4>
                    <p class="text-xs text-emerald-700 mt-0.5">{{ session('success') }}</p>
                </div>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 text-xs p-1">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    @endif

    <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200/80">
        <form action="{{ route('admin.tickets.index') }}" method="GET" class="space-y-4">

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

                    <a href="{{ route('admin.tickets.export', request()->all()) }}"
                       class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-md transition flex items-center gap-2 cursor-pointer"
                       title="Export to Excel">
                       <i class="fa-solid fa-file-excel"></i> Export Excel
                    </a>

                    @if(request()->hasAny(['search', 'category', 'type', 'priority', 'pic', 'status', 'month', 'year']))
                        <a href="{{ route('admin.tickets.index') }}" 
                           class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs rounded-xl transition flex items-center gap-1.5"
                           title="Reset Filters">
                            <i class="fa-solid fa-rotate-right"></i>
                        </a>
                    @endif
                </div>
            </div>

            <hr class="border-slate-100">

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 pt-2">
                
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

                <div>
                    <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-500 mb-1.5">Status</label>
                    <select name="status" onchange="this.form.submit()" 
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 font-medium focus:ring-2 focus:ring-orange-500 outline-none transition cursor-pointer">
                        <option value="">All Statuses</option>
                        <option value="New" {{ request('status') == 'New' ? 'selected' : '' }}>New</option>
                        <option value="Processing" {{ request('status') == 'Processing' ? 'selected' : '' }}>Processing</option>
                        <option value="Pending" {{ request('status') == 'Pending' ? 'selected' : '' }}>Pending</option>
                        <option value="Closed" {{ request('status') == 'Closed' ? 'selected' : '' }}>Closed</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-500 mb-1.5">PiC</label>
                    <select name="pic" onchange="this.form.submit()"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 font-medium focus:ring-2 focus:ring-orange-500 outline-none transition cursor-pointer">
                        <option value="">All PiC</option>
                        <option value="unassigned" {{ request('pic') == 'unassigned' ? 'selected' : '' }}>-</option>
                        @foreach($admins ?? [] as $adminUser)
                            @php $adminId = $adminUser->user_id ?? $adminUser->id; @endphp
                            <option value="{{ $adminId }}" {{ request('pic') == $adminId ? 'selected' : '' }}>
                                {{ $adminUser->full_name ?? $adminUser->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-500 mb-1.5">Month</label>
                    <select name="month" onchange="this.form.submit()" 
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 font-medium focus:ring-2 focus:ring-orange-500 outline-none transition cursor-pointer">
                        <option value="">All Months</option>
                        <option value="1" {{ request('month') == '1' ? 'selected' : '' }}>January</option>
                        <option value="2" {{ request('month') == '2' ? 'selected' : '' }}>February</option>
                        <option value="3" {{ request('month') == '3' ? 'selected' : '' }}>March</option>
                        <option value="4" {{ request('month') == '4' ? 'selected' : '' }}>April</option>
                        <option value="5" {{ request('month') == '5' ? 'selected' : '' }}>May</option>
                        <option value="6" {{ request('month') == '6' ? 'selected' : '' }}>June</option>
                        <option value="7" {{ request('month') == '7' ? 'selected' : '' }}>July</option>
                        <option value="8" {{ request('month') == '8' ? 'selected' : '' }}>August</option>
                        <option value="9" {{ request('month') == '9' ? 'selected' : '' }}>September</option>
                        <option value="10" {{ request('month') == '10' ? 'selected' : '' }}>October</option>
                        <option value="11" {{ request('month') == '11' ? 'selected' : '' }}>November</option>
                        <option value="12" {{ request('month') == '12' ? 'selected' : '' }}>December</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-500 mb-1.5">Year</label>
                    <select name="year" onchange="this.form.submit()" 
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 font-medium focus:ring-2 focus:ring-orange-500 outline-none transition cursor-pointer">
                        <option value="">All Years</option>
                        @foreach (range(date('Y') + 5, date('Y')) as $year)
                            <option value="{{ $year }}" {{ request('year') == $year ? 'selected' : '' }}>
                                {{ $year }}
                            </option>
                        @endforeach
                    </select>
                </div>

            </div>

        </form>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-6">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-orange-100 bg-orange-50 text-orange-400 uppercase text-[11px] font-bold tracking-wider">
                            <th class="py-3 px-4 text-center truncate max-w-xs">Ticket ID</th>
                            <th class="py-3 px-4 text-center">Title</th>
                            <th class="py-3 px-4 text-center truncate max-w-xs">Submitted By</th>
                            <th class="py-3 px-4 text-center">Category</th>
                            <th class="py-3 px-4 text-center">Type</th>
                            <th class="py-3 px-4 text-center">Priority</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-center">PiC</th>
                            <th class="py-3 px-4 text-center">Date</th>
                            <th class="py-3 px-4 text-center truncate max-w-xs">Due Date</th>
                            <th class="py-3 px-4 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 text-sm">
                        @forelse ($tickets as $ticket)
                            @php
                                $tId = $ticket->ticket_id ?? $ticket->id;
                                $ticketNo = '#TC-' . $tId;
                            @endphp
                            <tr class="hover:bg-orange-50/40 transition">
                                <td class="p-2 font-bold text-slate-900 text-center text-xs truncate max-w-xs">{{ $ticketNo }}</td>
                                <td class="p-2 text-slate-900 text-xs font-semibold">
                                    <a href="{{ route('admin.messages.index', ['ticket_id' => $tId]) }}" class="hover:text-orange-600 hover:underline">
                                        {{ $ticket->title }}
                                    </a>
                                </td>
                                <td class="p-2 text-xs text-slate-600 font-medium text-center">{{ $ticket->user_name ?? ($ticket->user->name ?? 'User') }}</td>
                                <td class="p-2 text-xs font-medium text-slate-600 text-center">{{ $ticket->category }}</td>
                                <td class="p-2 text-xs font-medium text-slate-600 text-center">{{ $ticket->type }}</td>
                                <td class="p-2 text-center">
                                    <span class="px-2 py-0.5 font-bold rounded-full text-[10px]
                                        @if($ticket->priority == 'Urgent') bg-red-100 text-red-800
                                        @elseif($ticket->priority == 'High') bg-orange-200 text-orange-900
                                        @elseif($ticket->priority == 'Medium') bg-yellow-100 text-yellow-800
                                        @else bg-slate-100 text-slate-800 @endif">
                                        {{ $ticket->priority }}
                                    </span>
                                </td>
                                <td class="p-2 text-center">
                                    <span class="px-2.5 py-1 rounded-full font-bold text-[10px]
                                        @if($ticket->status == 'New') bg-emerald-100 text-emerald-700
                                        @elseif($ticket->status == 'Processing') bg-blue-100 text-blue-700
                                        @elseif($ticket->status == 'Pending') bg-amber-100 text-amber-700
                                        @else bg-red-100 text-red-700 @endif">
                                        {{ $ticket->status }}
                                    </span>
                                </td>
                                <td class="p-2 text-xs text-slate-500 font-bold text-center">
                                    {{ $ticket->picAdmin->full_name ?? $ticket->picAdmin->name ?? $ticket->pic ?? 'Unassigned' }}
                                </td>
                                <td class="p-2 text-xs text-slate-500 font-medium text-center whitespace-nowrap truncate max-w-xs">
                                    @if(!empty($ticket->created_at))
                                        {{ is_string($ticket->created_at) ? \Carbon\Carbon::parse($ticket->created_at)->format('d M Y') : $ticket->created_at->format('d M Y') }}
                                    @else
                                        {{ $ticket->date ? \Carbon\Carbon::parse($ticket->date)->format('d M Y') : '-' }}
                                    @endif
                                </td>
                                <td class="p-2 text-xs font-medium text-center whitespace-nowrap truncate max-w-xs">
                                    @if(!empty($ticket->due_date))
                                        @php
                                            $dueDate = \Carbon\Carbon::parse($ticket->due_date);
                                            $isOverdue = $dueDate->isPast() && !in_array($ticket->status, ['Close', 'Closed']);
                                        @endphp
                                        <span class="{{ $isOverdue ? 'text-red-600 font-bold' : 'text-slate-500' }}">
                                            {{ $dueDate->format('d M Y') }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="p-2 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <a href="{{ route('admin.tickets.edit', $tId) }}" 
                                           class="px-2.5 py-1.5 bg-slate-100 hover:bg-orange-500 text-slate-600 hover:text-white rounded-lg text-xs font-semibold transition border border-slate-200 hover:border-orange-500 flex items-center gap-1 cursor-pointer">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>

                                        <form action="{{ route('admin.tickets.destroy', $tId) }}" method="POST" 
                                              onsubmit="return confirm('Are you sure you want to delete this ticket?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" 
                                                    class="px-2.5 py-1.5 bg-red-50 hover:bg-red-600 text-red-600 hover:text-white rounded-lg text-xs font-semibold transition border border-red-200 hover:border-red-600 flex items-center gap-1 cursor-pointer">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="p-8 text-center text-slate-500 font-medium">
                                    <i class="fa-solid fa-inbox text-2xl mb-2 text-slate-300 block"></i>
                                    No ticket complaints found matching your search and filter criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if (method_exists($tickets, 'hasPages') && $tickets->hasPages())
                <div class="mt-6">
                    {{ $tickets->links() }}
                </div>
            @endif
        </div>
    </div>

</div>
@endsection