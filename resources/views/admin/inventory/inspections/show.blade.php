@extends('layouts.admin')

@section('title', 'Inspection Report - ' . $session->doc_id)

@section('content')
<div class="max-w-7xl mx-auto space-y-5">

    <div class="flex items-center justify-between print:hidden">
        <a href="{{ route('admin.inspections.list', ['type' => $session->type]) }}"
           class="px-4 py-2 bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold transition flex items-center gap-2 shadow-2xs">
            <i class="fa-solid fa-arrow-left"></i> Back to {{ $session->type }} List
        </a>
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
                                                <i class="fa-solid fa-check"></i> OK
                                            </span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-full bg-rose-50 text-rose-600 font-bold text-[10px]">
                                                <i class="fa-solid fa-xmark"></i> ISSUE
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

    </div>
</div>
@endsection