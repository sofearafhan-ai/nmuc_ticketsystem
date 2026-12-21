<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Models\Notification;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\EquipmentInspectionExport;

class EquipmentInspectionController extends Controller
{
    public function index(Request $request)
    {
        $type = strtoupper($request->get('type', 'WINDOWS'));

        $defaultLocations = [
            'WINDOWS'     => 'COMPUTER LAB WINDOWS',
            'IMAC'        => 'COMPUTER LAB IMAC',
            'SERVER ROOM' => 'SERVER ROOM',
        ];

        $location = $request->has('location')
            ? $request->get('location', '')
            : ($defaultLocations[$type] ?? '');

        $dbLocations = DB::table('inventories')
            ->whereNotNull('item_location')
            ->where('item_location', '!=', '')
            ->distinct()
            ->pluck('item_location');

        $allLocations = $dbLocations
            ->merge(['COMPUTER LAB WINDOWS', 'COMPUTER LAB IMAC', 'SERVER ROOM'])
            ->map(fn ($loc) => strtoupper(trim($loc)))
            ->unique()
            ->sort()
            ->values();

        $query = DB::table('inventories')
            ->where('item_status', 'Active')
            ->where(function ($q) use ($type) {
                $q->where('item_type', 'like', "%{$type}%")
                  ->orWhere('item_name', 'like', "%{$type}%");
            });

        if (!empty($location)) {
            $locUpper = strtoupper(trim($location));
            $query->where(function ($q) use ($locUpper) {
                $q->where('item_location', 'like', "%{$locUpper}%");
                if (in_array($locUpper, ['COMPUTER LAB WINDOWS', 'COMPUTER LAB IMAC'])) {
                    $q->orWhere('item_location', 'like', '%COMPUTER LAB%');
                }
            });
        }

        $assets = $query->orderBy('item_name')->get();

        $serverChecklist = [];
        if ($type === 'SERVER ROOM') {
            $serverChecklist = [
                'Ensure digital thermometer in server room is working.',
                'Ensure windows updated is enable.',
                'Ensure server room air Condition is working properly.',
                'Ensure server Wi-Fi and LAN is functionality.',
                'Ensure CCTV are in good condition and functionality.',
            ];
        }

        return view('admin.inventory.inspections.index', compact(
            'assets',
            'type',
            'location',
            'allLocations',
            'serverChecklist'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'doc_id'          => 'required|string|max:100',
            'revision'        => 'required|string|max:50',
            'doc_date'        => 'required|date',
            'inspection_date' => 'required|date',
            'inspection_time' => 'required',
            'end_time'        => 'nullable',
            'type'            => 'required|string',
            'location'        => 'required|string|max:150',
            'items'           => 'required|array',
        ]);

        $type = strtoupper(trim($request->type));

        DB::transaction(function () use ($request, $type) {
            $sessionId = DB::table('inspection_sessions')->insertGetId([
                'doc_id'          => strtoupper(trim($request->doc_id)),
                'revision'        => trim($request->revision),
                'doc_date'        => $request->doc_date,
                'inspection_date' => $request->inspection_date,
                'inspection_time' => $request->inspection_time,
                'end_time'        => $type === 'SERVER ROOM' ? now()->format('H:i') : ($request->end_time ?? null),
                'type'            => $type,
                'location'        => strtoupper(trim($request->location)),
                'inspected_by'    => Auth::id(),
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);

            foreach ($request->items as $row) {
                $lan      = !empty($row['lan_connectivity']) ? 1 : 0;
                $keyboard = !empty($row['keyboard']) ? 1 : 0;
                $mouse    = !empty($row['mouse']) ? 1 : 0;
                $cable    = !empty($row['cable']) ? 1 : 0;

                if ($type === 'SERVER ROOM') {
                    $remarks = $lan ? 'COMPLETED' : 'INCOMPLETED';
                } else {
                    $remarks = ($lan && $keyboard && $mouse && $cable)
                        ? 'COMPLETED'
                        : ($row['remarks'] ?? 'INCOMPLETED');
                }

                DB::table('inspection_session_items')->insert([
                    'session_id'       => $sessionId,
                    'item_id'          => $row['item_id'] ?? null,
                    'item_name'        => $row['item_name'],
                    'serial_number'    => $row['serial_number'] ?? '-',
                    'lan_connectivity' => $lan,
                    'keyboard'         => $keyboard,
                    'mouse'            => $mouse,
                    'cable'            => $cable,
                    'condition'        => $row['condition'] ?? null,
                    'remarks'          => $remarks,
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            }
        });

        return redirect()->route('admin.inspections.list', ['type' => $type])
            ->with('success', "Inspection report ({$type} - {$request->location}) has been saved!");
    }

    public function list(Request $request)
    {
        $selectedType = strtoupper($request->get('type', ''));
        $search = trim($request->get('search', ''));
        $locationFilter = $request->get('location', '');

        $typeCounts = DB::table('inspection_sessions')
            ->select('type', DB::raw('COUNT(*) as total'))
            ->groupBy('type')
            ->pluck('total', 'type');

        $categories = collect([
            [
                'type'  => 'WINDOWS',
                'title' => 'Windows Equipment Inspection',
                'code'  => 'WINDOWS',
                'icon'  => 'fa-brands fa-windows',
                'count' => $typeCounts['WINDOWS'] ?? 0,
            ],
            [
                'type'  => 'IMAC',
                'title' => 'IMAC Equipment Inspection',
                'code'  => 'IMAC',
                'icon'  => 'fa-brands fa-apple',
                'count' => $typeCounts['IMAC'] ?? 0,
            ],
            [
                'type'  => 'SERVER ROOM',
                'title' => 'Server Room Inspection',
                'code'  => 'SERVER ROOM',
                'icon'  => 'fa-solid fa-server',
                'count' => $typeCounts['SERVER ROOM'] ?? 0,
            ],
        ]);

        if (!empty($search) && empty($selectedType)) {
            $categories = $categories->filter(function ($cat) use ($search) {
                return str_contains(strtolower($cat['title']), strtolower($search)) ||
                       str_contains(strtolower($cat['code']), strtolower($search));
            });
        }

        $sessions = null;
        $availableLocations = collect();

        if (!empty($selectedType)) {
            $availableLocations = DB::table('inspection_sessions')
                ->where('type', $selectedType)
                ->distinct()
                ->pluck('location');

            $sessions = DB::table('inspection_sessions as s')
                ->leftJoin('users as u', 's.inspected_by', '=', 'u.user_id')
                ->select(
                    's.*',
                    DB::raw('COALESCE(u.full_name, "Admin") as inspector_name'),
                    DB::raw('(SELECT COUNT(*) FROM inspection_session_items WHERE session_id = s.id) as total_items'),
                    DB::raw('(SELECT COUNT(*) FROM inspection_session_items WHERE session_id = s.id AND remarks = "COMPLETED") as completed_items')
                )
                ->where('s.type', $selectedType)
                ->when($search, function ($q) use ($search) {
                    $q->where(function ($sub) use ($search) {
                        $sub->where('s.doc_id', 'like', "%{$search}%")
                            ->orWhere('s.location', 'like', "%{$search}%")
                            ->orWhere('s.revision', 'like', "%{$search}%");
                    });
                })
                ->when($locationFilter, function ($q) use ($locationFilter) {
                    $q->where('s.location', $locationFilter);
                })
                ->orderByDesc('s.inspection_date')
                ->orderByDesc('s.created_at')
                ->paginate(10)
                ->withQueryString();
        }

        return view('admin.inventory.inspections.list', compact(
            'categories',
            'selectedType',
            'sessions',
            'availableLocations'
        ));
    }

    public function show($id)
    {
        $session = DB::table('inspection_sessions as s')
            ->leftJoin('users as u', 's.inspected_by', '=', 'u.user_id')
            ->leftJoin('users as checker', 's.checked_by', '=', 'checker.user_id')
            ->leftJoin('users as verifier', 's.verified_by', '=', 'verifier.user_id')
            ->select(
                's.*',
                DB::raw('COALESCE(u.full_name, "Admin") as inspector_name'),
                'checker.full_name as checker_name',
                'verifier.full_name as verifier_name'
            )
            ->where('s.id', $id)
            ->first();

        abort_if(!$session, 404);

        $items = DB::table('inspection_session_items')
            ->where('session_id', $id)
            ->get();

        $currentUser = Auth::user();
        $departmentAdmins = DB::table('users')
            ->where('role', 'admin')
            ->when(!empty($currentUser->department_id), function ($q) use ($currentUser) {
                $q->where('department_id', $currentUser->department_id);
            })
            ->orderBy('full_name')
            ->get(['user_id', 'full_name']);

        return view('admin.inventory.inspections.show', compact('session', 'items', 'departmentAdmins'));
    }

    public function updateCheck(Request $request, $id)
    {
        $request->validate([
            'checked_by' => 'required|exists:users,user_id',
        ]);

        $session = DB::table('inspection_sessions')->where('id', $id)->first();
        abort_if(!$session, 404);

        if (!empty($session->verified_at)) {
            return back()->with('error', 'Verified reports cannot be modified.');
        }

        DB::table('inspection_sessions')
            ->where('id', $id)
            ->update([
                'checked_by' => $request->checked_by,
                'checked_at' => now()->toDateString(),
                'updated_at' => now(),
            ]);

        $checker = User::where('user_id', $request->checked_by)->first();
        $checkerName = $checker ? ($checker->full_name ?? $checker->name) : (Auth::user()->full_name ?? 'Admin');

        $superAdmins = User::where('role', 'Super Admin')->get();

        foreach ($superAdmins as $superAdmin) {
            Notification::create([
                'user_id'              => $superAdmin->user_id,
                'notification_type'    => 'inspection_checked',
                'notification_title'   => 'Inspection Pending Verification (' . $session->doc_id . ')',
                'notification_message' => $checkerName . ' has checked the ' . $session->type . ' inspection report (' . $session->doc_id . '). Please verify and approve.',
                'notification_link'    => route('superadmin.inspections.show', $session->id),
                'is_read'              => 0,
            ]);
        }

        return back()->with('success', 'Checked By has been updated.');
    }

    public function verifyReport($id)
    {
        $user = Auth::user();
        $role = strtolower(str_replace([' ', '_'], '', $user->role ?? ''));

        abort_if($role !== 'superadmin', 403, 'Only Super Admin can verify this report.');

        DB::table('inspection_sessions')
            ->where('id', $id)
            ->update([
                'verified_by' => $user->user_id ?? $user->id,
                'verified_at' => now()->toDateString(),
                'updated_at'  => now(),
            ]);

        return back()->with('success', 'Inspection report has been verified by Super Admin.');
    }

    public function destroy($id)
    {
        DB::transaction(function () use ($id) {
            DB::table('inspection_session_items')->where('session_id', $id)->delete();
            DB::table('inspection_sessions')->where('id', $id)->delete();
        });

        return back()->with('success', 'Inspection report has been deleted successfully.');
    }

    public function exportList(Request $request)
    {
        $selectedType = strtoupper($request->get('type', 'WINDOWS'));
        $search = trim($request->get('search', ''));
        $locationFilter = $request->get('location', '');

        $sessions = DB::table('inspection_sessions as s')
            ->leftJoin('users as u', 's.inspected_by', '=', 'u.user_id')
            ->leftJoin('users as checker', 's.checked_by', '=', 'checker.user_id')
            ->leftJoin('users as verifier', 's.verified_by', '=', 'verifier.user_id')
            ->select(
                's.*',
                DB::raw('COALESCE(u.full_name, "Admin") as inspector_name'),
                'checker.full_name as checker_name',
                'verifier.full_name as verifier_name',
                DB::raw('(SELECT COUNT(*) FROM inspection_session_items WHERE session_id = s.id) as total_items'),
                DB::raw('(SELECT COUNT(*) FROM inspection_session_items WHERE session_id = s.id AND remarks = "COMPLETED") as completed_items')
            )
            ->where('s.type', $selectedType)
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('s.doc_id', 'like', "%{$search}%")
                        ->orWhere('s.location', 'like', "%{$search}%")
                        ->orWhere('s.revision', 'like', "%{$search}%");
                });
            })
            ->when($locationFilter, fn($q) => $q->where('s.location', $locationFilter))
            ->orderByDesc('s.inspection_date')
            ->get();

        $filename = "Inspection_List_{$selectedType}_" . date('Ymd_His') . ".csv";

        return response()->streamDownload(function () use ($sessions) {
            $file = fopen('php://output', 'w');
            fputcsv($file, [
                'NO',
                'DOC ID',
                'REVISION',
                'INSPECTION DATE',
                'START TIME',
                'END TIME',
                'LOCATION',
                'STATUS',
                'INSPECTED BY',
                'CHECKED BY',
                'VERIFIED BY'
            ]);

            foreach ($sessions as $i => $s) {
                fputcsv($file, [
                    $i + 1,
                    $s->doc_id,
                    $s->revision,
                    \Carbon\Carbon::parse($s->inspection_date)->format('d/m/Y'),
                    $s->inspection_time,
                    $s->end_time ?? '-',
                    $s->location,
                    "{$s->completed_items}/{$s->total_items} COMPLETED",
                    $s->inspector_name,
                    $s->checker_name ?? '-',
                    $s->verifier_name ?? 'PENDING',
                ]);
            }
            fclose($file);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function exportSingle($id)
    {
        $session = DB::table('inspection_sessions as s')
            ->leftJoin('users as u', 's.inspected_by', '=', 'u.user_id')
            ->leftJoin('users as checker', 's.checked_by', '=', 'checker.user_id')
            ->leftJoin('users as verifier', 's.verified_by', '=', 'verifier.user_id')
            ->select(
                's.*',
                DB::raw('COALESCE(u.full_name, "Admin") as inspector_name'),
                'checker.full_name as checker_name',
                'verifier.full_name as verifier_name'
            )
            ->where('s.id', $id)
            ->first();

        abort_if(!$session, 404);

        $items = DB::table('inspection_session_items')
            ->where('session_id', $id)
            ->get();

        $filename = "Inspection_{$session->type}_{$session->doc_id}_" . date('Ymd') . ".xlsx";

        return Excel::download(new EquipmentInspectionExport($session, $items), $filename);
    }
}