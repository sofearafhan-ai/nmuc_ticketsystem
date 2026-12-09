<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class EquipmentInspectionController extends Controller
{
    public function index(Request $request)
    {
        $type = strtoupper($request->get('type', 'WINDOWS'));
        $location = $request->get('location', '');

        $locations = DB::table('inventories')
            ->whereNotNull('item_location')
            ->where('item_location', '!=', '')
            ->distinct()
            ->pluck('item_location');

        $query = DB::table('inventories')
            ->where('item_status', 'Active')
            ->where(function ($q) use ($type) {
                $q->where('item_type', 'like', "%{$type}%")
                  ->orWhere('item_name', 'like', "%{$type}%");
            });

        if (!empty($location)) {
            $query->where('item_location', 'like', "%{$location}%");
        }

        $assets = $query->orderBy('item_name')->get();

        $serverChecklist = [];
        if ($type === 'SERVER ROOM') {
            $serverChecklist = [
                'Ensure digital thermometer in server room is working.',
                'Ensure windows updated is enable.',
                'Ensure server room air Cond is working properly.',
                'Ensure server Wi-Fi and LAN is functionality.',
                'Ensure CCTV are in good condition and functionality.',
            ];
        }

        return view('admin.inventory.inspections.index', compact(
            'assets',
            'type',
            'location',
            'locations',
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

        DB::transaction(function () use ($request) {
            $sessionId = DB::table('inspection_sessions')->insertGetId([
                'doc_id'          => strtoupper(trim($request->doc_id)),
                'revision'        => trim($request->revision),
                'doc_date'        => $request->doc_date,
                'inspection_date' => $request->inspection_date,
                'inspection_time' => $request->inspection_time,
                'end_time'        => $request->end_time ?? null,
                'type'            => strtoupper($request->type),
                'location'        => strtoupper(trim($request->location)),
                'inspected_by'    => Auth::id(),
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);

            foreach ($request->items as $row) {
                DB::table('inspection_session_items')->insert([
                    'session_id'       => $sessionId,
                    'item_id'          => $row['item_id'] ?? null,
                    'item_name'        => $row['item_name'],
                    'serial_number'    => $row['serial_number'] ?? '-',
                    'lan_connectivity' => !empty($row['lan_connectivity']) ? 1 : 0,
                    'keyboard'         => !empty($row['keyboard']) ? 1 : 0,
                    'mouse'            => !empty($row['mouse']) ? 1 : 0,
                    'cable'            => !empty($row['cable']) ? 1 : 0,
                    'condition'        => $row['condition'] ?? null,
                    'remarks'          => $row['remarks'] ?? 'INCOMPLETED',
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            }
        });

        return redirect()->route('admin.inspections.list', ['type' => strtoupper($request->type)])
            ->with('success', "Inspection report ({$request->type} - {$request->location}) has been saved!");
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

        DB::table('inspection_sessions')
            ->where('id', $id)
            ->update([
                'checked_by' => $request->checked_by,
                'checked_at' => now()->toDateString(),
                'updated_at' => now(),
            ]);

        return back()->with('success', 'Checked By has been updated.');
    }

    public function verifyReport($id)
    {
        $user = Auth::user();

        abort_if(strtolower($user->role ?? '') !== 'superadmin', 403, 'Only Super Admin can verify this report.');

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
            ->when($locationFilter, fn($q) => $q->where('s.location', $locationFilter))
            ->orderByDesc('s.inspection_date')
            ->get();

        $filename = "Inspection_List_{$selectedType}_" . date('Ymd_His') . ".csv";

        return response()->streamDownload(function () use ($sessions) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['NO', 'DOC ID', 'REVISION', 'INSPECTION DATE', 'START TIME', 'END TIME', 'LOCATION', 'STATUS', 'INSPECTED BY']);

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

        $items = DB::table('inspection_session_items')->where('session_id', $id)->get();
        $filename = "Inspection_{$session->type}_{$session->doc_id}_" . date('Ymd') . ".csv";

        return response()->streamDownload(function () use ($session, $items) {
            $file = fopen('php://output', 'w');

            fputcsv($file, ['DOC ID', $session->doc_id, 'REVISION', $session->revision]);
            fputcsv($file, ['INSPECTION TYPE', $session->type, 'LOCATION', $session->location]);
            fputcsv($file, ['DATE', $session->inspection_date, 'INSPECTED BY', $session->inspector_name]);
            fputcsv($file, []); 

            if ($session->type === 'SERVER ROOM') {
                fputcsv($file, ['NO', 'EQUIPMENT INSPECTION', 'STATUS', 'REMARKS']);
                foreach ($items as $i => $item) {
                    fputcsv($file, [
                        $i + 1,
                        $item->item_name,
                        $item->lan_connectivity ? 'OK' : 'ISSUE',
                        $item->condition ?? '-',
                    ]);
                }
            } else {
                fputcsv($file, ['NO', 'ITEM NAME', 'SERIAL NUMBER', 'LAN CONNECTIVITY', 'KEYBOARD', 'MOUSE', 'CABLE', 'CONDITION', 'REMARKS']);
                foreach ($items as $i => $item) {
                    fputcsv($file, [
                        $i + 1,
                        $item->item_name,
                        $item->serial_number ?? '-',
                        $item->lan_connectivity ? 'YES' : 'NO',
                        $item->keyboard ? 'YES' : 'NO',
                        $item->mouse ? 'YES' : 'NO',
                        $item->cable ? 'YES' : 'NO',
                        $item->condition ?? '-',
                        $item->remarks,
                    ]);
                }
            }

            fputcsv($file, []);
            fputcsv($file, ['CHECKED BY', $session->checker_name ?? '-', 'DATE', $session->checked_at ?? '-']);
            fputcsv($file, ['VERIFIED BY', $session->verifier_name ?? 'PENDING SUPER ADMIN', 'DATE', $session->verified_at ?? '-']);

            fclose($file);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}