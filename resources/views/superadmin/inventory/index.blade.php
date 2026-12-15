@extends('layouts.superadmin')

@section('title', 'Inventory Management')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col md:flex-row justify-between items-start md:items-center bg-[#0d1527] p-6 rounded-3xl text-white shadow-lg gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <h1 class="text-2xl font-bold">Inventory Management</h1>
            </div>
            <p class="text-xs text-slate-400">Monitor, filter, and audit departmental hardware and global asset records.</p>
        </div>

        @if(isset($inventories) && request('department'))
            @php
                $dept = \App\Models\Department::where('department_name', request('department'))
                    ->orWhere('code', request('department'))
                    ->first();
            @endphp

            <div class="flex items-center gap-3 bg-slate-800/60 p-2 px-4 rounded-2xl border border-slate-700/50">
                <div class="text-center px-2">
                    <span class="block text-xs font-bold text-slate-400 uppercase">Total Items</span>
                    <span class="text-lg font-extrabold text-white">{{ $inventories->total() ?? count($inventories) }}</span>
                </div>
                <div class="h-6 w-px bg-slate-700"></div>
                <div class="text-center px-2">
                    <span class="block text-xs font-bold text-slate-400 uppercase">Dept</span>
                    <span class="text-lg font-extrabold text-orange-400 block" title="{{ $dept->department_name ?? request('department') }}">
                        {{ $dept->code ?? request('department') }}
                    </span>
                </div>
            </div>
        @endif
    </div>

    @if(!request('department'))

        <div class="bg-white rounded-3xl p-6 md:p-8 shadow-sm border border-slate-200/80 space-y-6">
            
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-100 pb-5">
                <div>
                    <h2 class="text-base font-bold text-slate-800 flex items-center gap-2">
                        <i class="fa-solid fa-building-circle-check text-orange-500"></i>
                        Select a Department
                    </h2>
                    <p class="text-xs text-slate-400 mt-0.5">Choose a departmental vault to access its itemized inventory catalogue.</p>
                </div>

                <form action="{{ route('superadmin.inventory.index') }}" method="GET" class="w-full md:w-80 flex items-center gap-2">
                    <div class="relative flex-1">
                        <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input type="text" 
                            name="search" 
                            value="{{ request('search') }}" 
                            placeholder="Search department..." 
                            onchange="this.form.submit()"
                            class="w-full pl-10 pr-10 py-2.5 bg-slate-50 border border-slate-200 rounded-2xl text-xs text-slate-800 focus:ring-2 focus:ring-orange-500 focus:bg-white outline-none transition">
                        
                        @if(request()->filled('search'))
                            <a href="{{ route('superadmin.inventory.index') }}" 
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs"
                            title="Clear Search">
                                <i class="fa-solid fa-xmark"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="grid grid-cols-1 gap-4">
                @forelse($departments as $dept)
                    @php
                        $deptName = is_object($dept) ? ($dept->department_name ?? $dept->name) : $dept;
                        $deptCode = is_object($dept) ? ($dept->code ?? 'DEPT') : 'N/A';
                        
                        $totalItems = is_object($dept) ? ($dept->inventories_count ?? $dept->items_count ?? count($dept->inventories ?? [])) : 0;
                    @endphp

                    <div class="group bg-white hover:bg-orange-50/20 p-5 rounded-2xl border border-slate-200/90 hover:border-orange-300 shadow-xs hover:shadow-md transition-all duration-300 flex items-center justify-between gap-4 relative overflow-hidden">
                        
                        <div class="space-y-3 flex-1 min-w-0">
                            <h3 class="font-bold text-slate-800 text-base group-hover:text-orange-600 transition truncate" title="{{ $deptName }}">
                                {{ $deptName }}
                            </h3>

                            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 group-hover:bg-orange-100/60 text-slate-600 group-hover:text-orange-700 text-xs font-semibold transition border border-slate-200/60 group-hover:border-orange-200">
                                <span>Total: {{ $totalItems }} Items</span>
                            </div>
                        </div>

                        <div class="flex flex-col items-end justify-between self-stretch gap-3 shrink-0">
                            <span class="bg-slate-100 group-hover:bg-orange-100 text-slate-600 group-hover:text-orange-700 text-[10px] font-extrabold px-3 py-1 rounded-full uppercase tracking-wider transition border border-slate-200/60 group-hover:border-orange-200">
                                {{ $deptCode }}
                            </span>

                            <a href="{{ route('superadmin.inventory.index', ['department' => $deptName]) }}" 
                            title="View Inventory"
                            class="w-10 h-10 bg-slate-900 group-hover:bg-orange-500 text-white rounded-full shadow-xs transition-all duration-300 flex items-center justify-center group-hover:shadow-md">
                                <i class="fa-solid fa-arrow-right text-xs group-hover:translate-x-0.5 transition-transform"></i>
                            </a>
                        </div>

                    </div>
                @empty
                    <div class="col-span-full text-center py-12 bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                        <i class="fa-solid fa-building-circle-exclamation text-4xl text-slate-300 block mb-3"></i>
                        <h4 class="text-sm font-bold text-slate-700">No Departments Found</h4>
                        <p class="text-xs text-slate-400 mt-1">There are no active departments registered in the system right now.</p>
                    </div>
                @endforelse
            </div>
        </div>

    @else

        <div class="bg-white rounded-3xl p-5 md:p-6 shadow-sm border border-slate-200/80 space-y-4">

            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                <div class="flex items-center gap-2 flex-wrap text-xs">
                    <a href="{{ route('superadmin.inventory.index') }}" 
                       class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl font-bold transition flex items-center gap-2">
                        <i class="fa-solid fa-arrow-left text-[11px]"></i> All Departments
                    </a>
                    <span class="text-slate-300">/</span>
                    <span class="px-3 py-1.5 bg-orange-50 text-orange-600 font-extrabold rounded-xl border border-orange-200 uppercase tracking-wider">
                        {{ request('department') }}
                    </span>
                </div>
            </div>

            <div class="p-5 bg-white">
            <form action="{{ route('superadmin.inventory.index') }}" method="GET" class="space-y-4">

                <form action="{{ route('superadmin.inventory.index') }}" method="GET" class="space-y-4">
                    @if(request('department'))
                        <input type="hidden" name="department" value="{{ request('department') }}">
                    @endif

                    <div class="flex flex-col sm:flex-row items-center gap-3">
                        <div class="relative flex-1 w-full">
                            <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search..." 
                                class="w-full pl-11 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 outline-none focus:ring-2 focus:ring-orange-500 transition focus:bg-white">
                        </div>

                        <div class="flex items-center gap-2 w-full sm:w-auto">
                            <button type="submit"
                                    class="flex-1 sm:flex-initial px-6 py-2.5 bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs rounded-xl shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
                                <i class="fa-solid fa-filter"></i> Filter
                            </button>

                            <a href="{{ route('superadmin.inventory.export', request()->all()) }}"
                            class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
                                <i class="fa-solid fa-file-excel"></i>
                                <span>Export Excel</span>
                            </a>

                            @if(request()->hasAny(['search', 'type', 'status']))
                                <a href="{{ route('superadmin.inventory.index', request()->only('department')) }}" 
                                class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5"
                                title="Reset Filters">
                                    <i class="fa-solid fa-rotate-right text-[11px]"></i>
                                </a>
                            @endif
                        </div>
                    </div>

                    <hr class="border-slate-100">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-500 mb-1.5">Type</label>
                            <select name="type" onchange="this.form.submit()" 
                                    class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 font-medium focus:ring-2 focus:ring-orange-500 outline-none transition cursor-pointer">
                                <option value="">All Type</option>
                                <option value="Windows" {{ request('type') == 'Windows' ? 'selected' : '' }}>Windows</option>
                                <option value="IMAC" {{ request('type') == 'IMAC' ? 'selected' : '' }}>IMAC</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-500 mb-1.5">Status</label>
                            <select name="status" onchange="this.form.submit()" 
                                    class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 font-medium focus:ring-2 focus:ring-orange-500 outline-none transition cursor-pointer">
                                <option value="">All Statuses</option>
                                <option value="Active" {{ request('status') == 'Active' ? 'selected' : '' }}>Active</option>
                                <option value="Inactive" {{ request('status') == 'Inactive' ? 'selected' : '' }}>Inactive</option>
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
                            <th class="py-1 px-1 text-center">NO</th>
                            <th class="py-3 px-4 text-center">NAME</th>
                            <th class="py-3 px-4 text-center">TYPE</th>
                            <th class="py-3 px-4 text-center">MANUFACTURER</th>
                            <th class="py-3 px-4 text-center">MODEL</th>
                            <th class="py-3 px-4 text-center truncate max-w-xs">SERIAL NO.</th>
                            <th class="py-3 px-4 text-center">LOCATION</th>
                            <th class="py-3 px-4 text-center">STATUS</th>
                            <th class="py-3 px-4 text-center truncate max-w-xs">REGISTERED BY</th>
                            <th class="py-3 px-4 text-center">ATTACHMENT</th>
                            <th class="py-1 px-1 text-center">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs font-medium text-slate-700">
                        @forelse ($inventories as $index => $item)
                            @php
                                $registeredUser = $item->user->full_name ?? $item->user->name ?? 'System Admin';
                            @endphp
                            <tr class="hover:bg-slate-50/60 transition duration-150">
              
                                <td class="py-3 px-4 font-bold text-slate-900 text-center">
                                    {{ method_exists($inventories, 'firstItem') ? ($inventories->firstItem() + $index) : ($index + 1) }}
                                </td>

                                <td class="py-3 px-3 text-center">
                                    <div class="flex items-center gap-3">
                                        <div>
                                            <span class="font-semibold text-slate-800 block text-xs">{{ $item->item_name }}</span>
                                        </div>
                                    </div>
                                </td>

                                <td class="py-3 px-3 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <span class="text-xs text-slate-700 font-semibold">{{ $item->item_type }}</span>
                                    </div>
                                </td>

                                <td class="py-3 px-3 text-center">
                                    <span class="text-xs text-slate-700 font-semibold">{{ $item->item_manufacturer ?? '-' }}</span>
                                </td>

                                <td class="py-3 px-3 text-center">
                                    <span class="text-xs text-slate-700 font-semibold">{{ $item->item_model ?? '-' }}</span>
                                </td>

                                <td class="py-3 text-xs text-slate-700 font-semibold text-center truncate max-w-xs">
                                    {{ $item->serial_number ?? 'N/A' }}
                                </td>

                                <td class="p-3 text-xs text-slate-700 font-semibold text-center">
                                    {{ $item->item_location ?? 'N/A' }}
                                </td>

                                <td class="p-2 text-xs text-slate-500 font-medium text-center">
                                    <span class="px-2.5 py-1 rounded-full font-bold text-[10px]
                                        {{ $item->item_status == 'Active' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700' }}">
                                        {{ $item->item_status }}
                                    </span>
                                </td>

                                <td class="py-3 text-xs text-slate-700 font-bold text-center">
                                    {{ $registeredUser }}
                                </td>

                                <td class="py-3.5 px-4 text-center">
                                    @if (!empty($item->item_attachment) && $item->item_attachment !== 'no-image.png')
                                        @php
                                            $fileUrl = asset('storage/' . $item->item_attachment);
                                            $isPdf   = strtolower(pathinfo($item->item_attachment, PATHINFO_EXTENSION)) === 'pdf';
                                        @endphp

                                        <div x-data="{ open: false }" class="flex justify-center">
                                            <button @click="open = true" 
                                                    type="button" 
                                                    class="px-2.5 py-1.5 bg-slate-100 hover:bg-orange-500 text-slate-600 hover:text-white rounded-xl transition-all border border-slate-200 shadow-xs flex items-center justify-center gap-1.5 cursor-pointer text-xs font-semibold"
                                                    title="View Attachment">
                                                <i class="fa-solid fa-eye text-[11px]"></i>
                                            </button>

                                            <div x-show="open" 
                                                x-cloak
                                                @keydown.escape.window="open = false" 
                                                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 backdrop-blur-xs p-4">
                                                <div class="fixed inset-0" @click="open = false"></div>
                                                <div class="relative bg-white p-4 rounded-3xl shadow-2xl {{ $isPdf ? 'max-w-3xl' : 'max-w-lg' }} w-full z-10 space-y-3 border border-slate-100 text-left">
                                                    <div class="flex justify-between items-center px-1">
                                                        <span class="text-xs font-bold text-slate-800 uppercase tracking-wider flex items-center gap-2">
                                                            <i class="fa-solid fa-paperclip text-orange-500"></i> Attachment Preview
                                                        </span>
                                                        <div class="flex items-center gap-2">
                                                            @if ($isPdf)
                                                                <a href="{{ $fileUrl }}" target="_blank"
                                                                class="px-3 py-1 rounded-full bg-orange-50 hover:bg-orange-500 text-orange-600 hover:text-white transition text-[11px] font-bold flex items-center gap-1">
                                                                    <i class="fa-solid fa-up-right-from-square text-[10px]"></i> Open Tab
                                                                </a>
                                                            @endif
                                                            <button @click="open = false" type="button" class="w-7 h-7 rounded-full bg-slate-100 hover:bg-red-100 text-slate-400 hover:text-red-500 transition flex items-center justify-center text-xs cursor-pointer">
                                                                <i class="fa-solid fa-xmark"></i>
                                                            </button>
                                                        </div>
                                                    </div>

                                                    <div class="overflow-hidden rounded-2xl bg-slate-900 border border-slate-200/80 max-h-[75vh] flex items-center justify-center p-2">
                                                        @if ($isPdf)
                                                            <iframe src="{{ $fileUrl }}" class="w-full h-[68vh] rounded-xl bg-white"></iframe>
                                                        @else
                                                            <img src="{{ $fileUrl }}" 
                                                                alt="Attachment" 
                                                                class="max-w-full max-h-[65vh] object-contain rounded-xl">
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @else
                                        <span class="text-[11px] text-slate-400 italic block text-center">-</span>
                                    @endif
                                </td>

                                <td class="py-3 px-4 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <form action="{{ route('superadmin.inventory.destroy', $item->item_id ?? $item->id) }}" method="POST" 
                                              onsubmit="return confirm('Are you sure you want to delete this asset record?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Delete Item"
                                                    class="px-2.5 py-1.5 bg-red-50 hover:bg-red-600 text-red-600 hover:text-white rounded-lg text-xs font-semibold transition border border-red-200 hover:border-red-600 flex items-center gap-1 cursor-pointer">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>

                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="p-10 text-center text-slate-400">
                                    <i class="fa-solid fa-boxes-stacked text-3xl mb-2 text-slate-300 block"></i>
                                    <p class="text-xs font-bold text-slate-600">No inventory records found</p>
                                    <p class="text-[11px] text-slate-400 mt-0.5">There are no items registered under {{ request('department') }} Department yet.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if (method_exists($inventories, 'hasPages') && $inventories->hasPages())
                <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                    {{ $inventories->links() }}
                </div>
            @endif
        </div>

    @endif

</div>
@endsection