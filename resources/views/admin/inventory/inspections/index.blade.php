@extends('layouts.admin')

@section('title', ($type === 'SERVER ROOM' ? 'Equipment Inspection - ' : 'Rental Equipment Inspection - ') . $type)

@section('content')
<div class="max-w-7xl mx-auto space-y-5">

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

    @php
        $isServerRoom = strtoupper($type) === 'SERVER ROOM';
        $defaultDocId = $isServerRoom ? 'NMUC-IT-03-F01' : 'NMUC-IT-03-F05';
        $defaultRevision = $isServerRoom ? '03' : '04';

        $defaultLocations = [
            'WINDOWS'     => 'COMPUTER LAB WINDOWS',
            'IMAC'        => 'COMPUTER LAB IMAC',
            'SERVER ROOM' => 'SERVER ROOM',
        ];
        $currentLocation = !empty($location)
            ? strtoupper(trim((string) $location))
            : ($defaultLocations[strtoupper($type)] ?? '');
    @endphp

    <form action="{{ route('admin.inspections.store') }}" method="POST"
          onsubmit="const endInput = document.getElementById('end_time_input'); if (endInput) { const d = new Date(); endInput.value = String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0'); }"
          class="bg-white p-6 sm:p-8 rounded-2xl shadow-2xs border border-slate-200/80 space-y-5">
        @csrf
        <input type="hidden" name="type" value="{{ $type }}">

        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div class="bg-slate-50/70 border border-slate-200/80 rounded-2xl px-4 py-3 space-y-2 text-xs">
                <div class="flex items-center gap-2">
                    <span class="font-bold text-slate-600 w-20 text-[11px] uppercase tracking-wider">DOC ID:</span>
                    <input type="text" name="doc_id" value="{{ old('doc_id', $defaultDocId) }}" required
                           class="w-44 px-3 py-1 bg-white border border-slate-200 rounded-full text-center font-semibold text-slate-700 text-[11px] uppercase outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/10 transition">
                </div>
                <div class="flex items-center gap-2">
                    <span class="font-bold text-slate-600 w-20 text-[11px] uppercase tracking-wider">REVISION:</span>
                    <input type="text" name="revision" value="{{ old('revision', $defaultRevision) }}" required
                           class="w-44 px-3 py-1 bg-white border border-slate-200 rounded-full text-center font-semibold text-slate-700 text-[11px] outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/10 transition">
                </div>
                <div class="flex items-center gap-2">
                    <span class="font-bold text-slate-600 w-20 text-[11px] uppercase tracking-wider">DATE:</span>
                    <input type="date" name="doc_date" value="{{ old('doc_date', date('Y-m-d')) }}" required
                           class="w-44 px-3 py-1 bg-white border border-slate-200 rounded-full text-center font-semibold text-slate-700 text-[11px] outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/10 transition">
                </div>
            </div>

            <img src="{{ asset('img/logo_nmuc_2.png') }}" alt="NMUC Logo" class="h-36 w-auto object-contain -my-3 self-end sm:self-auto">
        </div>

        <div class="bg-[#091224] text-white text-center py-4 px-6 rounded-2xl shadow-xs">
            <h1 class="text-base sm:text-lg font-bold tracking-wide uppercase">
                @if($type === 'SERVER ROOM')
                    EQUIPMENT INSPECTION ({{ $type }})
                @else
                    RENTAL EQUIPMENT INSPECTION ({{ $type }})
                @endif
            </h1>
        </div>

        @if($type === 'SERVER ROOM')
            <div class="bg-slate-50/70 border border-slate-200/80 rounded-2xl px-5 py-4 flex flex-col md:flex-row md:items-center justify-between gap-4 text-xs">
                <div class="space-y-2.5">
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-slate-600 w-24 text-[11px] uppercase tracking-wider">DATE:</span>
                        <input type="date" name="inspection_date" value="{{ date('Y-m-d') }}" required
                               class="w-56 px-4 py-1.5 bg-white border border-slate-200 rounded-full text-center font-semibold text-slate-700 text-[11px] outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/10 transition">
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-bold text-slate-600 w-24 text-[11px] uppercase tracking-wider">LOCATION:</span>
                        <select name="location"
                                onchange="window.location.href='{{ route('admin.inspections.index') }}?type={{ urlencode($type) }}&location=' + encodeURIComponent(this.value)"
                                required
                                class="w-72 px-4 py-1.5 bg-white border border-slate-200 rounded-full font-semibold text-slate-700 text-[11px] uppercase tracking-wide outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/10 transition cursor-pointer">
                            <option value="" {{ empty($currentLocation) ? 'selected' : '' }}>-- SELECT --</option>
                            @foreach(($allLocations ?? []) as $loc)
                                <option value="{{ $loc }}" {{ $currentLocation === strtoupper(trim((string) $loc)) ? 'selected' : '' }}>
                                    {{ $loc }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-end gap-4">
                    <div class="space-y-2.5">
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-slate-600 w-24 text-[11px] uppercase tracking-wider">START TIME:</span>
                            <input type="time" name="inspection_time" value="{{ now()->format('H:i') }}" required
                                   class="w-44 px-4 py-1.5 bg-white border border-slate-200 rounded-full text-center font-semibold text-slate-700 text-[11px] outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/10 transition">
                        </div>

                        <div class="flex items-center gap-2">
                            <span class="font-bold text-slate-600 w-24 text-[11px] uppercase tracking-wider">END TIME:</span>
                            <input type="time" id="end_time_input" name="end_time" value="{{ now()->format('H:i') }}" readonly
                                   class="w-44 px-4 py-1.5 bg-slate-100 border border-slate-200 rounded-full text-center font-semibold text-slate-500 text-[11px] outline-none cursor-not-allowed">
                        </div>
                    </div>
                </div>
            </div>

            @php
                $checklistItems = collect(!empty($serverChecklist) ? $serverChecklist : [
                    'Ensure digital thermometer in server room is working.',
                    'Ensure windows updated is enable.',
                    'Ensure server room air Cond is working properly.',
                    'Ensure server Wi-Fi and LAN is functionality.',
                    'Ensure CCTV are in good condition and functionality.',
                ])->map(fn($desc) => (object)['item_id' => null, 'item_name' => $desc]);
            @endphp

            <div class="border border-slate-200/80 rounded-2xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-xs">
                        <thead>
                            <tr class="bg-[#fff1e6] text-[#ea762c] border-b border-orange-100 uppercase text-[11px] font-bold tracking-wider">
                                <th rowspan="2" class="py-3 px-4 text-center w-16">NO.</th>
                                <th rowspan="2" class="py-3 px-4 text-left">EQUIPMENT INSPECTION</th>
                                <th colspan="2" class="pt-2.5 pb-1 px-4 text-center w-44">STATUS</th>
                                <th rowspan="2" class="py-3 px-4 text-center w-64">REMARKS</th>
                            </tr>
                            <tr class="bg-[#fff1e6] text-slate-700 border-b border-orange-100 text-xs">
                                <th class="pb-2.5 pt-0.5 px-3 text-center">
                                    <span class="w-5 h-5 rounded-full border border-slate-500 inline-flex items-center justify-center text-[10px]">
                                        <i class="fa-solid fa-check"></i>
                                    </span>
                                </th>
                                <th class="pb-2.5 pt-0.5 px-3 text-center">
                                    <span class="w-5 h-5 rounded-full border border-slate-500 inline-flex items-center justify-center text-[10px]">
                                        <i class="fa-solid fa-xmark"></i>
                                    </span>
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @foreach($checklistItems as $index => $item)
                                <tr class="hover:bg-slate-50/80 transition"
                                    x-data="{ status: null }"
                                    data-server-row
                                    @tick-all-ok="status = 'ok'">

                                    <td class="py-4 px-4 text-center font-semibold text-slate-600">
                                        {{ $index + 1 }}.
                                        <input type="hidden" name="items[{{ $index }}][item_id]" value="{{ $item->item_id ?? '' }}">
                                    </td>

                                    <td class="py-4 px-4 text-left font-medium text-slate-800">
                                        {{ $item->item_name }}
                                        <input type="hidden" name="items[{{ $index }}][item_name]" value="{{ $item->item_name }}">
                                    </td>

                                    <td class="py-4 px-3 text-center">
                                        <input type="hidden" name="items[{{ $index }}][lan_connectivity]" :value="status === 'ok' ? 1 : 0">
                                        <input type="hidden" name="items[{{ $index }}][remarks]" :value="status === 'ok' ? 'COMPLETED' : 'INCOMPLETED'">

                                        <input type="checkbox"
                                               :checked="status === 'ok'"
                                               @change="status = $event.target.checked ? 'ok' : null"
                                               class="w-4 h-4 rounded border-slate-300 text-orange-500 focus:ring-orange-500/20 cursor-pointer accent-orange-500">
                                    </td>

                                    <td class="py-4 px-3 text-center">
                                        <input type="checkbox"
                                               :checked="status === 'fail'"
                                               @change="status = $event.target.checked ? 'fail' : null"
                                               class="w-4 h-4 rounded border-slate-300 text-orange-500 focus:ring-orange-500/20 cursor-pointer accent-orange-500">
                                    </td>

                                    <td class="py-3.5 px-4 text-center">
                                        <input type="text" name="items[{{ $index }}][condition]"
                                               class="w-full px-3.5 py-2 bg-white border border-slate-200 rounded-xl text-xs text-slate-700 outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/10 transition">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex justify-end pt-1">
                <button type="submit"
                        class="px-5 py-2.5 bg-orange-500 hover:bg-orange-600 text-white font-semibold text-xs rounded-xl shadow-2xs transition flex items-center gap-2 cursor-pointer">
                    <i class="fa-solid fa-floppy-disk"></i> Save Inspection Report
                </button>
            </div>

        @else
            <div class="bg-slate-50/70 border border-slate-200/80 rounded-2xl px-5 py-3.5 flex flex-col md:flex-row md:items-center justify-between gap-4 text-xs">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-bold text-slate-600 w-24 text-[11px] uppercase tracking-wider">DATE / TIME:</span>
                        <input type="date" name="inspection_date" value="{{ date('Y-m-d') }}" required
                               class="px-3.5 py-1.5 bg-white border border-slate-200 rounded-full font-semibold text-slate-700 text-[11px] outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/10 transition">
                        <input type="time" name="inspection_time" value="{{ now()->format('H:i') }}" required
                               class="px-3.5 py-1.5 bg-white border border-slate-200 rounded-full font-semibold text-slate-700 text-[11px] outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/10 transition">
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-bold text-slate-600 w-24 text-[11px] uppercase tracking-wider">LOCATION:</span>
                        <select name="location"
                                onchange="window.location.href='{{ route('admin.inspections.index') }}?type={{ urlencode($type) }}&location=' + encodeURIComponent(this.value)"
                                required
                                class="w-72 px-4 py-1.5 bg-white border border-slate-200 rounded-full font-semibold text-slate-700 text-[11px] uppercase tracking-wide outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/10 transition cursor-pointer">
                            <option value="" {{ empty($currentLocation) ? 'selected' : '' }}>-- SELECT --</option>
                            @foreach(($allLocations ?? []) as $loc)
                                <option value="{{ $loc }}" {{ $currentLocation === strtoupper(trim((string) $loc)) ? 'selected' : '' }}>
                                    {{ $loc }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex items-center gap-2 self-end md:self-center">
                    <button type="button"
                            onclick="document.querySelectorAll('.inspect-checkbox').forEach(cb => { cb.checked = true; cb.dispatchEvent(new Event('change')); })"
                            class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-xl shadow-2xs transition cursor-pointer flex items-center gap-1.5">
                        <i class="fa-solid fa-check-double"></i> Tick All
                    </button>
                </div>
            </div>

            <div class="border border-slate-200/80 rounded-2xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-xs">
                        <thead>
                            <tr class="bg-[#fff1e6] text-[#ea762c] border-b border-orange-100 uppercase text-[11px] font-bold tracking-wider">
                                <th class="py-3.5 px-3 text-center">NO.</th>
                                <th class="py-3.5 px-3 text-center">ITEM NAME</th>
                                <th class="py-3.5 px-3 text-center">SERIAL NUMBER</th>
                                <th class="py-3.5 px-3 text-center">LAN CONNECTIVITY</th>
                                <th class="py-3.5 px-3 text-center">KEYBOARD</th>
                                <th class="py-3.5 px-3 text-center">MOUSE</th>
                                <th class="py-3.5 px-3 text-center">CABLE</th>
                                <th class="py-3.5 px-4 text-center w-44">CONDITION</th>
                                <th class="py-3.5 px-4 text-center w-44">REMARKS</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @forelse($assets as $index => $asset)
                                <tr class="hover:bg-slate-50/80 transition"
                                    x-data="{
                                        lan: false,
                                        keyboard: false,
                                        mouse: false,
                                        cable: false,
                                        status: 'INCOMPLETED',
                                        updateStatus() {
                                            this.status = (this.lan && this.keyboard && this.mouse && this.cable) ? 'COMPLETED' : 'INCOMPLETED';
                                        }
                                    }">
                                    <td class="py-3.5 px-3 text-center font-semibold text-slate-500">
                                        {{ $index + 1 }}.
                                        <input type="hidden" name="items[{{ $index }}][item_id]" value="{{ $asset->item_id }}">
                                    </td>
                                    <td class="py-3.5 px-3 text-center font-semibold text-slate-900">
                                        {{ $asset->item_name }}
                                        <input type="hidden" name="items[{{ $index }}][item_name]" value="{{ $asset->item_name }}">
                                    </td>
                                    <td class="py-3.5 px-3 text-center text-slate-600 font-mono text-[11px]">
                                        {{ $asset->serial_number ?? '-' }}
                                        <input type="hidden" name="items[{{ $index }}][serial_number]" value="{{ $asset->serial_number }}">
                                    </td>
                                    <td class="py-3.5 px-3 text-center">
                                        <input type="checkbox" name="items[{{ $index }}][lan_connectivity]" value="1"
                                               x-model="lan" @change="updateStatus()"
                                               class="inspect-checkbox w-4 h-4 rounded border-slate-300 text-orange-500 focus:ring-orange-500/20 cursor-pointer accent-orange-500">
                                    </td>
                                    <td class="py-3.5 px-3 text-center">
                                        <input type="checkbox" name="items[{{ $index }}][keyboard]" value="1"
                                               x-model="keyboard" @change="updateStatus()"
                                               class="inspect-checkbox w-4 h-4 rounded border-slate-300 text-orange-500 focus:ring-orange-500/20 cursor-pointer accent-orange-500">
                                    </td>
                                    <td class="py-3.5 px-3 text-center">
                                        <input type="checkbox" name="items[{{ $index }}][mouse]" value="1"
                                               x-model="mouse" @change="updateStatus()"
                                               class="inspect-checkbox w-4 h-4 rounded border-slate-300 text-orange-500 focus:ring-orange-500/20 cursor-pointer accent-orange-500">
                                    </td>
                                    <td class="py-3.5 px-3 text-center">
                                        <input type="checkbox" name="items[{{ $index }}][cable]" value="1"
                                               x-model="cable" @change="updateStatus()"
                                               class="inspect-checkbox w-4 h-4 rounded border-slate-300 text-orange-500 focus:ring-orange-500/20 cursor-pointer accent-orange-500">
                                    </td>
                                    <td class="py-3 px-2 text-center">
                                        <input type="text" name="items[{{ $index }}][condition]"
                                               class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-xl text-center text-xs text-slate-700 outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/10 transition">
                                    </td>
                                    <td class="py-3 px-2 text-center">
                                        <input type="hidden" name="items[{{ $index }}][remarks]" :value="status">
                                        <span :class="{
                                                'bg-emerald-50 text-emerald-600 border-emerald-200': status === 'COMPLETED',
                                                'bg-rose-50 text-rose-600 border-rose-200': status === 'INCOMPLETED'
                                            }"
                                            x-text="status"
                                            class="inline-block w-full px-3 py-1.5 border rounded-full text-center font-bold text-[11px] select-none transition">
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="py-10 text-center text-slate-400 text-xs">
                                        No <span class="font-semibold text-slate-600">{{ $type }}</span> equipment found{{ $currentLocation ? ' at ' . $currentLocation : '' }}.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if(count($assets) > 0)
                <div class="flex justify-end pt-1">
                    <button type="submit"
                            class="px-5 py-2.5 bg-orange-500 hover:bg-orange-600 text-white font-semibold text-xs rounded-xl shadow-2xs transition flex items-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-floppy-disk"></i> Save Inspection Report
                    </button>
                </div>
            @endif
        @endif

    </form>
</div>
@endsection