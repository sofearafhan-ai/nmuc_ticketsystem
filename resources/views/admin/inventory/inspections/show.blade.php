@php
    $isSuperAdmin = strtolower(str_replace([' ', '_'], '', Auth::user()->role ?? '')) === 'superadmin';
    $routePrefix = $isSuperAdmin ? 'superadmin.inspections' : 'admin.inspections';
@endphp
@extends($isSuperAdmin ? 'layouts.superadmin' : 'layouts.admin')

@section('title', 'Inspection Report - ' . $session->doc_id)

@section('content')
<div class="max-w-7xl mx-auto space-y-5">

    <div class="flex items-center justify-between print:hidden">
        <a href="{{ route($routePrefix . '.list', ['type' => $session->type]) }}"
           class="px-4 py-2 bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold transition flex items-center gap-2 shadow-2xs">
            <i class="fa-solid fa-arrow-left"></i> Back to {{ $session->type }} List
        </a>

        <div class="flex items-center gap-2">
            <a href="{{ route($routePrefix . '.export.single', $session->id) }}"
               class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition flex items-center gap-2 shadow-2xs">
                <i class="fa-solid fa-file-csv"></i> Export CSV
            </a>
        </div>
    </div>

    <div class="bg-white p-6 sm:p-8 rounded-2xl shadow-2xs border border-slate-200/80 space-y-5">

        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div class="bg-slate-50/70 border border-slate-200/80 rounded-2xl px-4 py-3 space-y-1.5 text-xs">
                <div class="flex items-center gap-2">
                    <span class="font-bold text-slate-500 w-24 text-[11px] uppercase">DOC ID:</span>
                    <span class="font-bold text-slate-800">{{ $session->doc_id }}</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="font-bold text-slate-500 w-24 text-[11px] uppercase">REVISION:</span>
                    <span class="font-bold text-slate-800">{{ $session->revision }}</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="font-bold text-slate-500 w-24 text-[11px] uppercase">DOC DATE:</span>
                    <span class="font-bold text-slate-800">{{ \Carbon\Carbon::parse($session->doc_date)->format('d/m/Y') }}</span>
                </div>
            </div>

            <img src="{{ asset('img/logo_nmuc_2.png') }}" alt="NMUC Logo" class="h-32 w-auto object-contain -my-2">
        </div>

        <div class="bg-[#091224] text-white text-center py-4 px-6 rounded-2xl">
            <h1 class="text-base sm:text-lg font-bold tracking-wide uppercase">
                {{ $session->type === 'SERVER ROOM' ? 'EQUIPMENT INSPECTION' : 'RENTAL EQUIPMENT INSPECTION' }} ({{ $session->type }})
            </h1>
        </div>

        <div class="bg-slate-50/70 border border-slate-200/80 rounded-2xl px-5 py-3.5 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 text-xs">
            <div>
                <span class="block text-[10px] font-bold text-slate-400 uppercase">INSPECTION DATE</span>
                <span class="font-bold text-slate-800">{{ \Carbon\Carbon::parse($session->inspection_date)->format('d/m/Y') }}</span>
            </div>
            <div>
                <span class="block text-[10px] font-bold text-slate-400 uppercase">TIME</span>
                <span class="font-bold text-slate-800">
                    {{ \Carbon\Carbon::parse($session->inspection_time)->format('H:i') }}
                    @if(!empty($session->end_time)) - {{ \Carbon\Carbon::parse($session->end_time)->format('H:i') }} @endif
                </span>
            </div>
            <div>
                <span class="block text-[10px] font-bold text-slate-400 uppercase">LOCATION</span>
                <span class="font-bold text-slate-800">{{ $session->location }}</span>
            </div>
            <div>
                <span class="block text-[10px] font-bold text-slate-400 uppercase">INSPECTED BY</span>
                <span class="font-bold text-slate-800">{{ $session->inspector_name }}</span>
            </div>
        </div>

        <div class="border border-slate-200/80 rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-xs">
                    <thead>
                        @if($session->type === 'SERVER ROOM')
                            <tr class="bg-[#fff1e6] text-[#ea762c] border-b border-orange-100 uppercase text-[11px] font-bold tracking-wider">
                                <th class="py-3 px-4 text-center w-16">NO.</th>
                                <th class="py-3 px-4 text-left">EQUIPMENT INSPECTION</th>
                                <th class="py-3 px-4 text-center w-32">STATUS</th>
                                <th class="py-3 px-4 text-center w-64">REMARKS</th>
                            </tr>
                        @else
                            <tr class="bg-[#fff1e6] text-[#ea762c] border-b border-orange-100 uppercase text-[11px] font-bold tracking-wider">
                                <th class="py-3 px-3 text-center">NO.</th>
                                <th class="py-3 px-3 text-center">ITEM NAME</th>
                                <th class="py-3 px-3 text-center">SERIAL NUMBER</th>
                                <th class="py-3 px-3 text-center">LAN CONNECTIVITY</th>
                                <th class="py-3 px-3 text-center">KEYBOARD</th>
                                <th class="py-3 px-3 text-center">MOUSE</th>
                                <th class="py-3 px-3 text-center">CABLE</th>
                                <th class="py-3 px-3 text-center">CONDITION</th>
                                <th class="py-3 px-3 text-center">REMARKS</th>
                            </tr>
                        @endif
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @foreach($items as $index => $item)
                            @if($session->type === 'SERVER ROOM')
                                <tr>
                                    <td class="py-3.5 px-4 text-center font-semibold text-slate-500">{{ $index + 1 }}.</td>
                                    <td class="py-3.5 px-4 text-left font-medium text-slate-800">{{ $item->item_name }}</td>
                                    <td class="py-3.5 px-4 text-center">
                                        @if($item->lan_connectivity)
                                            <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-600 font-bold text-[10px]">
                                                <i class="fa-solid fa-check"></i> 
                                            </span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-full bg-rose-50 text-rose-600 font-bold text-[10px]">
                                                <i class="fa-solid fa-xmark"></i>
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-center text-slate-600">{{ $item->condition ?? '-' }}</td>
                                </tr>
                            @else
                                <tr>
                                    <td class="py-3.5 px-3 text-center font-semibold text-slate-500">{{ $index + 1 }}.</td>
                                    <td class="py-3.5 px-3 text-center font-semibold text-slate-900">{{ $item->item_name }}</td>
                                    <td class="py-3.5 px-3 text-center font-mono text-[11px]">{{ $item->serial_number ?? '-' }}</td>
                                    <td class="py-3.5 px-3 text-center">
                                        <i class="fa-solid {{ $item->lan_connectivity ? 'fa-check text-emerald-600' : 'fa-xmark text-rose-500' }}"></i>
                                    </td>
                                    <td class="py-3.5 px-3 text-center">
                                        <i class="fa-solid {{ $item->keyboard ? 'fa-check text-emerald-600' : 'fa-xmark text-rose-500' }}"></i>
                                    </td>
                                    <td class="py-3.5 px-3 text-center">
                                        <i class="fa-solid {{ $item->mouse ? 'fa-check text-emerald-600' : 'fa-xmark text-rose-500' }}"></i>
                                    </td>
                                    <td class="py-3.5 px-3 text-center">
                                        <i class="fa-solid {{ $item->cable ? 'fa-check text-emerald-600' : 'fa-xmark text-rose-500' }}"></i>
                                    </td>
                                    <td class="py-3.5 px-3 text-center">{{ $item->condition ?? '-' }}</td>
                                    <td class="py-3.5 px-3 text-center">
                                        <span class="px-2.5 py-1 rounded-full font-bold text-[10px]
                                            {{ $item->remarks === 'COMPLETED' ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600' }}">
                                            {{ $item->remarks }}
                                        </span>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="pt-4 grid grid-cols-1 sm:grid-cols-2 gap-6 text-xs">

            {{-- CHECKED BY --}}
            <div x-data="{ editingChecker: {{ empty($session->checker_name) ? 'true' : 'false' }} }"
                 class="bg-slate-50/70 border border-slate-200/80 rounded-2xl p-5 flex flex-col justify-between space-y-5">
                
                <div>
                    <div class="flex items-center justify-between">
                        <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">CHECKED BY:</span>
                        
                        <div class="flex items-center gap-2">
                            @if(!empty($session->checker_name))
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-600 font-bold text-[10px] flex items-center gap-1">
                                    <i class="fa-solid fa-circle-check"></i> Checked
                                </span>

                                @if(empty($session->verified_at) && !$isSuperAdmin)
                                    <button type="button"
                                            @click="editingChecker = !editingChecker"
                                            class="print:hidden w-6 h-6 rounded-lg bg-white hover:bg-orange-50 text-slate-400 hover:text-orange-600 border border-slate-200 flex items-center justify-center transition cursor-pointer"
                                            title="Change Admin">
                                        <i class="fa-solid text-[10px]" :class="editingChecker ? 'fa-xmark' : 'fa-pen'"></i>
                                    </button>
                                @endif
                            @else
                                <span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-600 font-bold text-[10px]">
                                    Pending Check
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="h-14 border-b border-dashed border-slate-300 mt-3 flex items-end pb-1.5">
                        @if(!empty($session->checker_name))
                            <span class="text-[10px] italic text-slate-400">Digitally endorsed by department admin</span>
                        @endif
                    </div>
                </div>

                <div class="space-y-2">
                    <div class="flex items-center gap-2 min-h-[30px]">
                        <span class="font-bold text-slate-500 w-14 text-[11px] uppercase shrink-0">NAME:</span>

                        <span x-show="!editingChecker || {{ $isSuperAdmin ? 'true' : 'false' }}" class="font-bold text-slate-800 uppercase truncate">
                            {{ $session->checker_name ?? 'PENDING DEPARTMENT ADMIN' }}
                        </span>

                        @if(empty($session->verified_at) && !$isSuperAdmin)
                            <form x-show="editingChecker" x-cloak
                                  action="{{ route('admin.inspections.check', $session->id) }}"
                                  method="POST"
                                  class="flex-1 flex items-center gap-1.5 print:hidden">
                                @csrf
                                <select name="checked_by"
                                        onchange="this.form.submit()"
                                        class="w-full px-3 py-1.5 bg-white border border-slate-200 hover:border-orange-400 rounded-xl text-xs font-bold text-slate-700 outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition cursor-pointer">
                                    <option value="">-- Select Department Admin --</option>
                                    @foreach($departmentAdmins as $admin)
                                        <option value="{{ $admin->user_id }}"
                                            {{ ($session->checked_by ?? '') == $admin->user_id ? 'selected' : '' }}>
                                            {{ strtoupper($admin->full_name) }}
                                        </option>
                                    @endforeach
                                </select>
                            </form>
                        @endif
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="font-bold text-slate-500 w-14 text-[11px] uppercase shrink-0">DATE:</span>
                        <span class="font-semibold text-slate-700">
                            {{ !empty($session->checked_at) ? \Carbon\Carbon::parse($session->checked_at)->format('d/m/Y') : '-' }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- VERIFIED BY --}}
            <div class="bg-slate-50/70 border border-slate-200/80 rounded-2xl p-5 flex flex-col justify-between space-y-5">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">VERIFIED BY:</span>
                        @if(!empty($session->verifier_name))
                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-600 font-bold text-[10px] flex items-center gap-1">
                                <i class="fa-solid fa-shield-check"></i> Verified
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-600 font-bold text-[10px]">
                                Pending Verification
                            </span>
                        @endif
                    </div>

                    <div class="h-14 border-b border-dashed border-slate-300 mt-3 flex items-end justify-between pb-1.5">
                        @if(!empty($session->verifier_name))
                            <span class="text-[10px] italic text-slate-400">Digitally verified by Super Admin</span>
                        @elseif($isSuperAdmin)
                            <form action="{{ route('superadmin.inspections.verify', $session->id) }}" method="POST"
                                  onsubmit="return confirm('Verify this inspection report? Once verified, Checked By cannot be changed.');"
                                  class="w-full print:hidden">
                                @csrf
                                <button type="submit"
                                        class="w-full py-2 px-4 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-2xs transition flex items-center justify-center gap-2 cursor-pointer">
                                    <i class="fa-solid fa-check-double"></i> Verify & Approve Report
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                <div class="space-y-2">
                    <div class="flex items-center gap-2 min-h-[30px]">
                        <span class="font-bold text-slate-500 w-14 text-[11px] uppercase shrink-0">NAME:</span>
                        <span class="font-bold text-slate-800 uppercase">
                            {{ $session->verifier_name ?? 'PENDING SUPER ADMIN' }}
                        </span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-slate-500 w-14 text-[11px] uppercase shrink-0">DATE:</span>
                        <span class="font-semibold text-slate-700">
                            {{ !empty($session->verified_at) ? \Carbon\Carbon::parse($session->verified_at)->format('d/m/Y') : '-' }}
                        </span>
                    </div>
                </div>
            </div>

        </div>

    </div>
</div>
@endsection