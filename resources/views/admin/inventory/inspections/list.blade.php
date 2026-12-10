@php
    $isSuperAdmin = strtolower(str_replace([' ', '_'], '', Auth::user()->role ?? '')) === 'superadmin';
    $routePrefix = $isSuperAdmin ? 'superadmin.inspections' : 'admin.inspections';
@endphp
@extends($isSuperAdmin ? 'layouts.superadmin' : 'layouts.admin')

@section('title', 'Inspection List')

@section('content')
<div class="space-y-6">

    @if(session('success'))
        <div class="bg-emerald-50 border-l-4 border-emerald-500 p-4 rounded-2xl text-emerald-800 text-xs font-semibold flex items-center justify-between shadow-2xs">
            <span class="flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-500 text-base"></i>
                {{ session('success') }}
            </span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800 cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    @endif

    <div class="flex flex-col md:flex-row justify-between items-start md:items-center bg-[#0d1527] p-6 rounded-3xl text-white shadow-lg gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <h1 class="text-2xl font-bold">Equipment Inspection List</h1>
            </div>
            <p class="text-xs text-slate-400">Monitor, filter, and review submitted equipment & server room inspection records.</p>
        </div>
    </div>

    @if(empty($selectedType))

        <div class="bg-white rounded-3xl p-6 md:p-8 shadow-sm border border-slate-200/80 space-y-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-100 pb-5">
                <div>
                    <h2 class="text-base font-bold text-slate-800 flex items-center gap-2">
                        Select Inspection Category
                    </h2>
                    <p class="text-xs text-slate-400 mt-0.5">Choose an inspection type to view submitted audit reports and checklists.</p>
                </div>

                <form action="{{ route($routePrefix . '.list') }}" method="GET" class="w-full md:w-80 flex items-center gap-2">
                    <div class="relative flex-1">
                        <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input type="text"
                               name="search"
                               value="{{ request('search') }}"
                               placeholder="Search..."
                               onchange="this.form.submit()"
                               class="w-full pl-10 pr-10 py-2.5 bg-slate-50 border border-slate-200 rounded-2xl text-xs text-slate-800 focus:ring-2 focus:ring-orange-500 focus:bg-white outline-none transition">

                        @if(request()->filled('search'))
                            <a href="{{ route($routePrefix . '.list') }}"
                               class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs"
                               title="Clear Search">
                                <i class="fa-solid fa-xmark"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="grid grid-cols-1 gap-4">
                @forelse($categories as $cat)
                    <div class="group bg-white hover:bg-orange-50/20 p-5 rounded-2xl border border-slate-200/90 hover:border-orange-300 shadow-xs hover:shadow-md transition-all duration-300 flex items-center justify-between gap-4 relative overflow-hidden">
                        <div class="space-y-3 flex-1 min-w-0">
                            <h3 class="font-bold text-slate-800 text-base group-hover:text-orange-600 transition truncate flex items-center gap-2.5">
                                <span>{{ $cat['title'] }}</span>
                            </h3>

                            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 group-hover:bg-orange-100/60 text-slate-600 group-hover:text-orange-700 text-xs font-semibold transition border border-slate-200/60 group-hover:border-orange-200">
                                <span>Total: {{ $cat['count'] }} Reports</span>
                            </div>
                        </div>

                        <div class="flex flex-col items-end justify-between self-stretch gap-3 shrink-0">
                            <span class="bg-slate-100 group-hover:bg-orange-100 text-slate-600 group-hover:text-orange-700 text-[10px] font-extrabold px-3 py-1 rounded-full uppercase tracking-wider transition border border-slate-200/60 group-hover:border-orange-200">
                                {{ $cat['code'] }}
                            </span>

                            <a href="{{ route($routePrefix . '.list', ['type' => $cat['type']]) }}"
                               title="View Reports"
                               class="w-10 h-10 bg-slate-900 group-hover:bg-orange-500 text-white rounded-full shadow-xs transition-all duration-300 flex items-center justify-center group-hover:shadow-md">
                                <i class="fa-solid fa-arrow-right text-xs group-hover:translate-x-0.5 transition-transform"></i>
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full text-center py-12 bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                        <i class="fa-solid fa-clipboard-question text-4xl text-slate-300 block mb-3"></i>
                        <h4 class="text-sm font-bold text-slate-700">No Categories Found</h4>
                    </div>
                @endforelse
            </div>
        </div>

    @else

        <div class="bg-white rounded-3xl p-5 md:p-6 shadow-sm border border-slate-200/80 space-y-4">

            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                <div class="flex items-center gap-2 flex-wrap text-xs">
                    <a href="{{ route($routePrefix . '.list') }}"
                       class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl font-bold transition flex items-center gap-2">
                        <i class="fa-solid fa-arrow-left text-[11px]"></i> All Categories
                    </a>
                    <span class="text-slate-300">/</span>
                    <span class="px-3 py-1.5 bg-orange-50 text-orange-600 font-extrabold rounded-xl border border-orange-200 uppercase tracking-wider">
                        {{ $selectedType }}
                    </span>
                </div>

                @if(!$isSuperAdmin)
                    <a href="{{ route('admin.inspections.index', ['type' => $selectedType]) }}"
                       class="px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs rounded-xl shadow-xs transition flex items-center gap-2">
                        <i class="fa-solid fa-plus"></i> New {{ $selectedType }} Inspection
                    </a>
                @endif
            </div>

            <div class="p-2 bg-white">
                <form action="{{ route($routePrefix . '.list') }}" method="GET" class="space-y-3">
                    <input type="hidden" name="type" value="{{ $selectedType }}">

                    <div class="flex flex-col sm:flex-row items-center gap-3">
                        <div class="relative flex-1 w-full">
                            <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search Doc ID, Revision, or Location..."
                                   class="w-full pl-11 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 outline-none focus:ring-2 focus:ring-orange-500 transition focus:bg-white">
                        </div>

                        <div class="flex items-center gap-2 w-full sm:w-auto">
                            <button type="submit"
                                    class="flex-1 sm:flex-initial px-6 py-2.5 bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs rounded-xl shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
                                <i class="fa-solid fa-filter"></i> Filter
                            </button>

                            @if(request()->hasAny(['search', 'location']))
                                <a href="{{ route($routePrefix . '.list', ['type' => $selectedType]) }}"
                                   class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5"
                                   title="Reset Filters">
                                    <i class="fa-solid fa-rotate-right text-[11px]"></i>
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 pt-1">
                        <select name="location" onchange="this.form.submit()"
                                class="px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 outline-none focus:ring-2 focus:ring-orange-500 transition cursor-pointer">
                            <option value="">All Locations</option>
                            @foreach($availableLocations as $loc)
                                <option value="{{ $loc }}" {{ request('location') == $loc ? 'selected' : '' }}>
                                    {{ $loc }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </form>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="p-6">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-orange-100 bg-orange-50 text-orange-400 uppercase text-[11px] font-bold tracking-wider">
                                    <th class="py-3 px-3 text-center">NO</th>
                                    <th class="py-3 px-4 text-center">DOC ID</th>
                                    <th class="py-3 px-4 text-center">REVISION</th>
                                    <th class="py-3 px-4 text-center">INSPECTION DATE</th>
                                    <th class="py-3 px-4 text-center">TIME</th>
                                    <th class="py-3 px-4 text-center">LOCATION</th>
                                    <th class="py-3 px-4 text-center">STATUS</th>
                                    <th class="py-3 px-4 text-center">INSPECTED BY</th>
                                    <th class="py-3 px-4 text-center">ACTIONS</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs font-medium text-slate-700">
                                @forelse ($sessions as $index => $session)
                                    @php
                                        $allCompleted = ($session->total_items > 0 && $session->total_items == $session->completed_items);
                                    @endphp
                                    <tr class="hover:bg-slate-50/60 transition duration-150">
                                        <td class="py-3.5 px-3 font-bold text-slate-900 text-center">
                                            {{ $sessions->firstItem() + $index }}
                                        </td>

                                        <td class="py-3.5 px-4 text-center font-bold text-slate-800">
                                            {{ $session->doc_id }}
                                        </td>

                                        <td class="py-3.5 px-4 text-center text-slate-600 font-semibold">
                                            {{ $session->revision }}
                                        </td>

                                        <td class="py-3.5 px-4 text-center font-semibold text-slate-700">
                                            {{ \Carbon\Carbon::parse($session->inspection_date)->format('d/m/Y') }}
                                        </td>

                                        <td class="py-3.5 px-4 text-center text-slate-600 font-mono text-[11px]">
                                            {{ \Carbon\Carbon::parse($session->inspection_time)->format('H:i') }}
                                            @if(!empty($session->end_time))
                                                - {{ \Carbon\Carbon::parse($session->end_time)->format('H:i') }}
                                            @endif
                                        </td>

                                        <td class="py-3.5 px-4 text-center font-bold text-slate-700">
                                            {{ $session->location }}
                                        </td>

                                        <td class="py-3.5 px-4 text-center">
                                            <span class="px-2.5 py-1 rounded-full font-bold text-[10px]
                                                {{ $allCompleted ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                                {{ $session->completed_items }}/{{ $session->total_items }} COMPLETED
                                            </span>
                                        </td>

                                        <td class="py-3.5 px-4 text-center font-bold text-slate-700">
                                            {{ $session->inspector_name }}
                                        </td>

                                        <td class="py-3.5 px-4 text-center">
                                            <div class="flex items-center justify-center gap-1.5">
                                                <a href="{{ route($routePrefix . '.show', $session->id) }}"
                                                   title="View Report Details"
                                                   class="px-2.5 py-1.5 bg-slate-100 hover:bg-orange-500 text-slate-600 hover:text-white rounded-lg text-xs font-semibold transition border border-slate-200 hover:border-orange-500 flex items-center gap-1">
                                                    <i class="fa-solid fa-eye"></i>
                                                </a>

                                                @if(empty($session->verified_at) || $isSuperAdmin)
                                                    <form action="{{ route($routePrefix . '.destroy', $session->id) }}" method="POST"
                                                          onsubmit="return confirm('Are you sure you want to delete this inspection report?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" title="Delete Report"
                                                                class="px-2.5 py-1.5 bg-red-50 hover:bg-red-600 text-red-600 hover:text-white rounded-lg text-xs font-semibold transition border border-red-200 hover:border-red-600 flex items-center gap-1 cursor-pointer">
                                                            <i class="fa-solid fa-trash-can"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="p-10 text-center text-slate-400">
                                            <i class="fa-solid fa-clipboard-list text-3xl mb-2 text-slate-300 block"></i>
                                            <p class="text-xs font-bold text-slate-600">No inspection reports found</p>
                                            <p class="text-[11px] text-slate-400 mt-0.5">There are no submitted reports under {{ $selectedType }} yet.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($sessions->hasPages())
                        <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                            {{ $sessions->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>

    @endif

</div>
@endsection