@extends('layouts.superadmin')

@section('title', 'Ticket Details #' . ($ticket->ticket_id ?? $ticket->id))

@section('content')

<style>
    .custom-scrollbar::-webkit-scrollbar {
        width: 6px;
    }
    .custom-scrollbar::-webkit-scrollbar-track {
        background: transparent;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 9999px;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
    }
</style>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-6">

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

    <div class="mb-2">
        <a href="{{ route('superadmin.tickets.index') }}" 
           class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition duration-150">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Back to Ticket List</span>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden flex flex-col h-[650px]">
            
            @php
                $activeId = $ticket->ticket_id ?? $ticket->id;
                $activeUserName = $ticket->user_name ?? ($ticket->user->name ?? 'User');
                $ticketMainAttachment = $ticket->image ?? $ticket->image_path ?? null;
                $formattedTicketNo = '#TC-' . $activeId;
                $isTicketClosed = in_array($ticket->status ?? '', ['Close', 'Closed']);
            @endphp

            <div class="px-6 py-4 bg-white border-b border-slate-200 flex items-center justify-between shadow-2xs shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-full bg-emerald-500 text-white font-bold flex items-center justify-center text-sm shrink-0 shadow-xs">
                        {{ strtoupper(substr($activeUserName, 0, 1)) }}
                    </div>

                    <div class="flex-1 flex items-center justify-between gap-2 min-w-0">
                        <div class="min-w-0">
                            <h6 class="text-xs md:text-base font-bold text-slate-800 truncate">
                                {{ $formattedTicketNo }}
                            </h6>
                            <p class="text-[11px] md:text-xs text-slate-500 font-medium truncate">
                                {{ $ticket->title }}
                            </p>
                        </div>

                        <span class="px-2.5 py-0.5 md:px-3 md:py-1 rounded-full font-bold text-[10px] md:text-xs shrink-0 shadow-2xs
                            @if(($ticket->status ?? '') == 'New') bg-emerald-100 text-emerald-700 border border-emerald-200
                            @elseif(($ticket->status ?? '') == 'Processing') bg-blue-100 text-blue-700 border border-blue-200
                            @elseif(($ticket->status ?? '') == 'Pending') bg-amber-100 text-amber-700 border border-amber-200
                            @elseif($isTicketClosed) bg-red-100 text-red-700 border border-red-200
                            @else bg-slate-100 text-slate-700 border border-slate-200 @endif">
                            {{ $ticket->status }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="flex-1 p-5 md:p-6 overflow-y-auto custom-scrollbar space-y-4 bg-white" id="editMessageScrollContainer">
                
                <div class="flex items-end gap-2.5 max-w-[85%] md:max-w-[70%]">
                    <div class="w-8 h-8 rounded-full bg-emerald-500 text-white text-xs font-bold flex items-center justify-center shrink-0 shadow-xs mb-1">
                        {{ strtoupper(substr($activeUserName, 0, 1)) }}
                    </div>

                    <div class="bg-slate-100 text-slate-800 p-3.5 px-4 rounded-2xl rounded-bl-xs space-y-1">
                        <div class="text-xs font-bold text-slate-900">
                            {{ $activeUserName }}
                        </div>
                        <div class="text-xs md:text-sm leading-relaxed">
                            {!! $ticket->description !!}
                        </div>

                        @if(!empty($ticketMainAttachment) && $ticketMainAttachment !== 'no-image.png')
                            @php
                                $mainExt = strtolower(pathinfo($ticketMainAttachment, PATHINFO_EXTENSION));
                                $isMainImg = in_array($mainExt, ['jpg', 'jpeg', 'png']);
                            @endphp
                            <div class="mt-2 pt-2 border-t border-slate-200/60">
                                @if($isMainImg)
                                    <a href="{{ asset('storage/' . $ticketMainAttachment) }}" target="_blank" class="block group">
                                        <img src="{{ asset('storage/' . $ticketMainAttachment) }}" alt="Ticket Attachment" class="max-w-xs max-h-56 rounded-xl border border-slate-200 object-cover shadow-2xs group-hover:opacity-95 transition">
                                    </a>
                                @elseif($mainExt === 'pdf')
                                    <a href="{{ asset('storage/' . $ticketMainAttachment) }}" target="_blank" class="inline-flex items-center gap-2.5 px-3 py-2 bg-white hover:bg-red-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 transition shadow-2xs">
                                        <i class="fa-solid fa-file-pdf text-red-500 text-lg"></i>
                                        <span class="truncate max-w-[180px]">{{ basename($ticketMainAttachment) }}</span>
                                    </a>
                                @else
                                    <a href="{{ asset('storage/' . $ticketMainAttachment) }}" target="_blank" class="text-xs text-sky-600 hover:underline flex items-center gap-1.5 font-medium">
                                        <i class="fa-solid fa-paperclip"></i> View Attachment
                                    </a>
                                @endif
                            </div>
                        @endif

                        <div class="text-[10px] text-slate-400 font-medium pt-1">
                            {{ $ticket->created_at ? \Carbon\Carbon::parse($ticket->created_at)->format(' d M Y, h:i A') : '' }}
                        </div>
                    </div>
                </div>

                @if(isset($ticket->replies) && $ticket->replies->count() > 0)
                    @foreach($ticket->replies as $reply)
                        @php
                            $replyName = $reply->sender_name ?? $reply->user_name ?? ($reply->user->name ?? 'User');
                            $isAdmin = ($reply->sender_role ?? '') == 'Admin' || ($reply->sender_role ?? '') == 'Super Admin' || str_contains(strtolower($replyName), 'admin') || ($reply->user_id ?? null) == Auth::id();
                            
                            $isSystemStatus = str_starts_with($reply->message, 'STATUS_CHANGE:');
                            $isSystemPic    = str_starts_with($reply->message, 'PIC_CHANGE:');

                            $attachment = $reply->attachment ?? null;
                            $ext = $attachment ? strtolower(pathinfo($attachment, PATHINFO_EXTENSION)) : '';
                            $isImage = in_array($ext, ['jpg', 'jpeg', 'png']);
                        @endphp

                        @if($isSystemPic)
                            @php
                                $picAssignedName = trim(str_replace('PIC_CHANGE:', '', $reply->message));

                                $picDeptObj = $reply->sender_department 
                                    ?? $reply->department 
                                    ?? $reply->user->department 
                                    ?? $activeTicket->department 
                                    ?? null;

                                $picDepartment = is_object($picDeptObj) 
                                    ? ($picDeptObj->department_code ?? $picDeptObj->code ?? null) 
                                    : (is_array($picDeptObj) ? ($picDeptObj['department_code'] ?? $picDeptObj['code'] ?? null) : $picDeptObj);
                            @endphp
                            <div class="flex items-center justify-center gap-2 py-2 my-2 text-xs text-slate-400 font-medium">
                                <div class="w-6 h-6 rounded-full bg-slate-600 text-white flex items-center justify-center text-[10px] shrink-0 shadow-2xs">
                                    <i class="fa-solid fa-user-check"></i>
                                </div>
                                <span class="flex items-center flex-wrap gap-1.5">
                                    <strong class="text-slate-700 font-bold">{{ $picAssignedName }}</strong>
                                    @if(!empty($picDepartment))
                                        <span class="text-slate-700 font-bold">
                                            ({{ $picDepartment }})
                                        </span>
                                    @endif
                                    <span>has taken over</span>
                                </span>
                            </div>

                        @elseif($isSystemStatus)
                            @php
                                $statusValue = str_replace('STATUS_CHANGE:', '', $reply->message);
                                $statusClasses = [
                                    'New'        => 'bg-emerald-100 text-emerald-700',
                                    'Processing' => 'bg-blue-100 text-blue-700',
                                    'Pending'    => 'bg-amber-100 text-amber-700',
                                    'Close'      => 'bg-red-100 text-red-700',
                                    'Closed'     => 'bg-red-100 text-red-700',
                                ];
                                $badgeClass = $statusClasses[$statusValue] ?? 'bg-slate-100 text-slate-700';
                            @endphp
                            <div class="flex items-center justify-center gap-2 py-2 my-2 text-xs text-slate-400 font-medium">
                                <div class="w-6 h-6 rounded-full bg-blue-500 text-white flex items-center justify-center text-[10px] shrink-0 shadow-2xs">
                                    <i class="fa-solid fa-sliders"></i>
                                </div>
                                <span>Ticket changed status to</span>
                                <span class="px-2.5 py-0.5 rounded-full font-bold text-[11px] {{ $badgeClass }}">
                                    {{ $statusValue }}
                                </span>
                            </div>

                        @elseif($isAdmin)
                            <div class="flex items-end justify-end gap-2.5 max-w-[85%] md:max-w-[70%] ml-auto">
                                <div class="bg-blue-50/90 text-slate-800 p-3.5 px-4 rounded-2xl rounded-br-xs space-y-1">
                                    <div class="text-xs font-bold text-blue-900">
                                        {{ $replyName }}
                                    </div>
                                    <div class="text-xs md:text-sm leading-relaxed text-slate-700">
                                        {!! $reply->message !!}
                                    </div>

                                    @if(!empty($attachment))
                                        <div class="mt-2 pt-2 border-t border-blue-200/60">
                                            @if($isImage)
                                                <a href="{{ asset('storage/' . $attachment) }}" target="_blank" class="block group">
                                                    <img src="{{ asset('storage/' . $attachment) }}" alt="Attachment" class="max-w-xs max-h-56 rounded-xl border border-blue-200 object-cover shadow-2xs group-hover:opacity-90 transition">
                                                </a>
                                            @elseif($ext === 'pdf')
                                                <a href="{{ asset('storage/' . $attachment) }}" target="_blank" class="inline-flex items-center gap-2.5 px-3 py-2 bg-white hover:bg-red-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 transition shadow-2xs">
                                                    <i class="fa-solid fa-file-pdf text-red-500 text-lg"></i>
                                                    <span class="truncate max-w-[180px]">{{ basename($attachment) }}</span>
                                                </a>
                                            @else
                                                <a href="{{ asset('storage/' . $attachment) }}" target="_blank" class="text-xs text-blue-600 hover:underline flex items-center gap-1.5">
                                                    <i class="fa-solid fa-paperclip"></i> Download File
                                                </a>
                                            @endif
                                        </div>
                                    @endif

                                    <div class="text-[10px] text-slate-400 font-medium pt-1">
                                        {{ $reply->created_at ? \Carbon\Carbon::parse($reply->created_at)->format('d M Y, h:i A') : '' }}
                                    </div>
                                </div>

                                <div class="w-8 h-8 rounded-full bg-slate-900 text-white text-xs font-bold flex items-center justify-center shrink-0 shadow-xs mb-1">
                                    {{ strtoupper(substr($replyName, 0, 2)) }}
                                </div>
                            </div>

                        @else
                            <div class="flex items-end gap-2.5 max-w-[85%] md:max-w-[70%]">
                                <div class="w-8 h-8 rounded-full bg-emerald-500 text-white text-xs font-bold flex items-center justify-center shrink-0 shadow-xs mb-1">
                                    {{ strtoupper(substr($replyName, 0, 1)) }}
                                </div>

                                <div class="bg-slate-100 text-slate-800 p-3.5 px-4 rounded-2xl rounded-bl-xs space-y-1">
                                    <div class="text-xs font-bold text-slate-900">
                                        {{ $replyName }}
                                    </div>
                                    <div class="text-xs md:text-sm leading-relaxed text-slate-700">
                                        {!! $reply->message !!}
                                    </div>

                                    @if(!empty($attachment))
                                        <div class="mt-2 pt-2 border-t border-slate-200/60">
                                            @if($isImage)
                                                <a href="{{ asset('storage/' . $attachment) }}" target="_blank" class="block group">
                                                    <img src="{{ asset('storage/' . $attachment) }}" alt="Attachment" class="max-w-xs max-h-56 rounded-xl border border-slate-200 object-cover shadow-2xs group-hover:opacity-90 transition">
                                                </a>
                                            @elseif($ext === 'pdf')
                                                <a href="{{ asset('storage/' . $attachment) }}" target="_blank" class="inline-flex items-center gap-2.5 px-3 py-2 bg-white hover:bg-red-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 transition shadow-2xs">
                                                    <i class="fa-solid fa-file-pdf text-red-500 text-lg"></i>
                                                    <span class="truncate max-w-[180px]">{{ basename($attachment) }}</span>
                                                </a>
                                            @else
                                                <a href="{{ asset('storage/' . $attachment) }}" target="_blank" class="text-xs text-sky-600 hover:underline flex items-center gap-1.5">
                                                    <i class="fa-solid fa-paperclip"></i> Download File
                                                </a>
                                            @endif
                                        </div>
                                    @endif

                                    <div class="text-[10px] text-slate-400 font-medium pt-1">
                                        {{ $reply->created_at ? \Carbon\Carbon::parse($reply->created_at)->format('d M Y, h:i A') : '' }}
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endforeach
                @endif
            </div>

            <div class="p-4 bg-white border-t border-slate-200 shrink-0">
                @if($isTicketClosed)
                    <div class="p-3 bg-slate-100 rounded-xl text-center text-xs font-semibold text-slate-500 flex items-center justify-center gap-2 border border-slate-200">
                        <i class="fa-solid fa-lock text-slate-400"></i>
                        <span>This ticket has been closed. Replies are disabled.</span>
                    </div>
                @else
                    <form action="{{ route('superadmin.messages.reply', $activeId) }}" method="POST" enctype="multipart/form-data" class="flex flex-col gap-2">
                        @csrf

                        <div id="filePreviewContainerEdit" class="hidden items-center justify-between bg-orange-50 px-3 py-1.5 rounded-lg border border-orange-200 text-xs text-orange-700">
                            <span class="truncate flex items-center gap-1.5">
                                <i class="fa-solid fa-image"></i>
                                <span id="fileNameDisplayEdit">Selected file</span>
                            </span>
                            <button type="button" id="removeFileBtnEdit" class="text-orange-500 hover:text-red-500 ml-2 font-bold">&times;</button>
                        </div>

                        <div class="flex items-center gap-2">
                            <label class="p-2.5 text-slate-400 hover:text-orange-500 hover:bg-slate-100 rounded-xl transition cursor-pointer" title="Attach file or image">
                                <i class="fa-solid fa-paperclip text-lg"></i>
                                <input type="file" id="attachmentInputEdit" name="attachment" accept=".jpg,.jpeg,.png,.pdf" class="hidden">
                            </label>

                            <input type="text" name="message" required placeholder="Type a message..." 
                                   class="flex-1 bg-slate-100 border border-transparent focus:border-orange-500 focus:bg-white rounded-xl px-4 py-2.5 text-xs md:text-sm text-slate-800 outline-none transition">

                            <button type="submit" class="bg-orange-500 hover:bg-orange-600 text-white px-5 py-2.5 rounded-xl text-xs font-bold transition shadow-md flex items-center gap-2 cursor-pointer shrink-0">
                                <span>Send</span>
                                <i class="fa-solid fa-paper-plane text-[11px]"></i>
                            </button>
                        </div>
                    </form>
                @endif
            </div>

        </div>

        <!-- RIGHT SIDE: Editable Ticket Information Form (Width 1/3) -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-5">
            
            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                <div class="flex items-center gap-2 text-slate-800 font-bold text-sm tracking-wide uppercase">
                    <i class="fa-solid fa-sliders text-orange-500"></i>
                    <span>Ticket Information</span>
                </div>
                <div class="text-right text-[11px] text-slate-400 font-medium shrink-0">
                    <div class="whitespace-nowrap"><i class="fa-regular fa-calendar mr-1"></i>{{ $ticket->created_at ? \Carbon\Carbon::parse($ticket->created_at)->format('d M Y') : '' }}</div>
                    <div class="whitespace-nowrap"><i class="fa-regular fa-clock mr-1"></i>{{ $ticket->created_at ? \Carbon\Carbon::parse($ticket->created_at)->format('h:i A') : '' }}</div>
                </div>
            </div>

            <form action="{{ route('superadmin.tickets.update', $activeId) }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-400 mb-1.5">Category</label>
                    <select name="category" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:ring-2 focus:ring-orange-500 outline-none transition">
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ $ticket->category == $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-400 mb-1.5">Type</label>
                    <select name="type" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:ring-2 focus:ring-orange-500 outline-none transition">
                        @foreach($types as $type)
                            <option value="{{ $type }}" {{ $ticket->type == $type ? 'selected' : '' }}>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-400 mb-1.5">Status</label>
                    <select name="status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:ring-2 focus:ring-orange-500 outline-none transition">
                        @foreach($statuses as $st)
                            <option value="{{ $st }}" {{ $ticket->status == $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-400 mb-1.5">Priority</label>
                    <select name="priority" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:ring-2 focus:ring-orange-500 outline-none transition">
                        @foreach($priorities as $prio)
                            <option value="{{ $prio }}" {{ $ticket->priority == $prio ? 'selected' : '' }}>{{ $prio }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-400 mb-1.5">Incident Location</label>
                    <div class="relative">
                        <i class="fa-solid fa-location-dot absolute left-3 top-1/2 -translate-y-1/2 text-orange-500 text-xs"></i>
                        <input type="text" name="location" value="{{ $ticket->location }}" 
                               class="w-full pl-8 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:ring-2 focus:ring-orange-500 outline-none transition">
                    </div>
                </div>

                <div>
                    <label for="department_select" class="block text-xs font-extrabold uppercase tracking-wider text-slate-400 mb-1.5">Department</label>
                    <select name="department_id" id="department_select" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:ring-2 focus:ring-orange-500 outline-none transition">
                        <option value="">-- Select Department --</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->department_id }}" 
                                {{ (old('department_id', $ticket->department_id) == $dept->department_id) ? 'selected' : '' }}>
                                {{ $dept->department_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="due_date" class="block text-xs font-extrabold uppercase tracking-wider text-slate-400 mb-1.5">
                        Due Date
                    </label>
                    <div class="relative">
                        <input type="date" id="due_date" name="due_date"
                            value="{{ old('due_date', !empty($ticket->due_date) ? \Carbon\Carbon::parse($ticket->due_date)->format('Y-m-d') : '') }}"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:ring-2 focus:ring-orange-500 outline-none transition cursor-pointer">
                    </div>
                </div>

                <div>
                    <label for="pic_select" class="block text-xs font-extrabold uppercase tracking-wider text-slate-400 mb-1.5">Assign To (PIC)</label>
                    <select name="pic" id="pic_select" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:ring-2 focus:ring-orange-500 outline-none transition">
                        <option value="">-- Unassigned --</option>
                        @foreach($adminsInDept as $adm)
                            @if(strtolower($adm->status ?? 'active') === 'active' || $ticket->pic == $adm->user_id)
                                <option value="{{ $adm->user_id }}" data-department-id="{{ $adm->department_id ?? '' }}" {{ $ticket->pic == $adm->user_id ? 'selected' : '' }}>
                                    {{ $adm->full_name ?? $adm->name }} ({{ $adm->role }})
                                </option>
                            @endif
                        @endforeach
                    </select>
                </div>

                <div class="pt-3">
                    <button type="submit" class="w-full py-2.5 bg-orange-500 hover:bg-orange-600 text-white font-bold rounded-xl text-xs shadow-md transition cursor-pointer">
                        Update Information
                    </button>
                </div>
            </form>

        </div>

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    
    const scrollContainer = document.getElementById('editMessageScrollContainer');
    if (scrollContainer) {
        scrollContainer.scrollTop = scrollContainer.scrollHeight;
    }

    const fileInput = document.getElementById('attachmentInputEdit');
    const filePreviewContainer = document.getElementById('filePreviewContainerEdit');
    const fileNameDisplay = document.getElementById('fileNameDisplayEdit');
    const removeFileBtn = document.getElementById('removeFileBtnEdit');

    if (fileInput) {
        fileInput.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                fileNameDisplay.textContent = this.files[0].name;
                filePreviewContainer.classList.remove('hidden');
                filePreviewContainer.classList.add('flex');
            }
        });

        if (removeFileBtn) {
            removeFileBtn.addEventListener('click', function () {
                fileInput.value = '';
                filePreviewContainer.classList.add('hidden');
                filePreviewContainer.classList.remove('flex');
            });
        }
    }

    const deptSelect = document.getElementById('department_select');
    const picSelect = document.getElementById('pic_select');

    if (deptSelect && picSelect) {
        const picOptions = picSelect.querySelectorAll('option');

        function filterPicByDepartment() {
        const selectedDeptId = deptSelect.value;
        let hasValidSelection = false;

        picOptions.forEach(option => {
            if (option.value === '') {
                option.hidden = false;
                option.disabled = false;
                return;
            }

            const picDeptId = option.getAttribute('data-department-id');

            if (!selectedDeptId || picDeptId === selectedDeptId) {
                option.hidden = false;
                option.disabled = false;
                if (option.selected) {
                    hasValidSelection = true;
                }
            } else {
                option.hidden = true;
                option.disabled = true;
                option.selected = false;
            }
        });

        if (!hasValidSelection && deptSelect.dataset.initialLoad !== 'true') {
            picSelect.value = '';
        }

        deptSelect.dataset.initialLoad = 'false';
    }

        deptSelect.dataset.initialLoad = 'true';
        filterPicByDepartment();
        deptSelect.addEventListener('change', filterPicByDepartment);
    }
});
</script>
@endsection