<?php

namespace App\Http\Controllers\admin;

use App\Helpers\Helper;
use App\Http\Controllers\Controller;
use App\Models\Admission;
use App\Models\StudentEarlyGoing;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\View;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Yajra\DataTables\Facades\DataTables;

class StudentEarlyGoingController extends Controller
{
    public $modules = [];

    public function __construct()
    {
        $this->modules = [
            'title' => 'Student Early Going',
            'folder_path' => 'software.module.student-early-going',
            'route' => 'student-early-going',
            'table_name' => (new StudentEarlyGoing())->getTable(),
            'permission_prefix' => 'student-early-going',
        ];
    }

    public function index(Request $request)
    {
        $modules = $this->modules;
        $modules['login_user_role'] = Helper::getLoginUserRole();
        $modules['permission_list'] = Helper::directCan($modules['permission_prefix'] . '-list');
        $modules['permission_add'] = Helper::directCan($modules['permission_prefix'] . '-create');
        $modules['permission_edit'] = Helper::directCan($modules['permission_prefix'] . '-edit');
        $modules['permission_delete'] = Helper::directCan($modules['permission_prefix'] . '-delete');

        if (!$modules['permission_list']) {
            if ($request->ajax()) {
                return $this->sendError('User does not have the right permissions.', [], [], 403);
            }
            abort(403, 'User does not have the right permissions.');
        }

        View::share('modules', $modules);

        $columns = [
            (object) ['data' => 'DT_RowIndex', 'name' => 'DT_RowIndex', 'td_label' => 'No', 'orderable' => false, 'searchable' => false],
            (object) ['data' => 'gr_no', 'name' => 'gr_no', 'td_label' => 'GR No'],
            (object) ['data' => 'student_name', 'name' => 'student_name', 'td_label' => 'Student Name', 'orderable' => false],
            (object) ['data' => 'date', 'name' => 'date', 'td_label' => 'Date'],
            (object) ['data' => 'time', 'name' => 'time', 'td_label' => 'Time'],
            (object) ['data' => 'reason', 'name' => 'reason', 'td_label' => 'Reason', 'orderable' => false],
            (object) ['data' => 'faculty_name', 'name' => 'faculty_name', 'td_label' => 'Faculty', 'orderable' => false],
            (object) ['data' => 'action', 'name' => 'action', 'td_label' => 'Action', 'orderable' => false, 'searchable' => false, 'className' => 'w-10 text-center'],
        ];
        View::share('columns', $columns);

        if ($request->ajax()) {
            $data = $this->filteredQuery($request);

            return DataTables::of($data)
                ->addIndexColumn()
                ->filter(function ($query) use ($request) {
                    $this->applySearchFilter($query, $this->extractSearchTerm($request));
                }, true)
                ->editColumn('gr_no', function ($row) {
                    return $row->gr_no ?: ($row->student->gr_no ?? '-');
                })
                ->addColumn('student_name', function ($row) {
                    return $this->formatStudentName($row);
                })
                ->editColumn('date', function ($row) {
                    return $row->date ? Carbon::parse($row->date)->format('d-m-Y') : '-';
                })
                ->editColumn('time', function ($row) {
                    return $row->time ? Carbon::parse($row->time)->format('h:i A') : '-';
                })
                ->addColumn('faculty_name', function ($row) {
                    return $row->faculty?->name ?? '-';
                })
                ->addColumn('action', function ($row) use ($modules) {
                    $btn = '<div class="d-flex gap-2 justify-content-center">';
                    if ($modules['permission_edit']) {
                        $btn .= '<a href="' . route($modules['route'] . '.edit', [$row->id]) . '" class="btn btn-info btn-icon" title="Edit"><i class="bx bx-edit-alt"></i></a>';
                    }
                    if ($modules['permission_delete']) {
                        $btn .= '<a href="javascript:void(0)" data-id="' . $row->id . '" data-did="' . route($modules['route'] . '.destroy', [$row->id]) . '" class="btn btn-danger btn-icon deletebutton" title="Delete"><i class="bx bx-trash"></i></a>';
                    }
                    $btn .= '</div>';

                    return ($modules['permission_edit'] || $modules['permission_delete']) ? $btn : '-';
                })
                ->orderColumn('gr_no', 'CAST(gr_no AS UNSIGNED) $1')
                ->rawColumns(['action'])
                ->make(true);
        }

        return view($modules['folder_path'] . '.index', compact('modules'));
    }

    public function exportExcel(Request $request)
    {
        if (!Helper::directCan($this->modules['permission_prefix'] . '-list')) {
            abort(403, 'User does not have the right permissions.');
        }

        $query = $this->filteredQuery($request);
        $this->applySearchFilter($query, $this->extractSearchTerm($request));
        $records = $query->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Student Early Going');

        $headers = ['No', 'GR No', 'Student Name', 'Date', 'Time', 'Reason', 'Faculty'];
        foreach ($headers as $index => $label) {
            $sheet->setCellValueByColumnAndRow($index + 1, 1, $label);
        }

        $rowNumber = 2;
        foreach ($records as $index => $record) {
            $sheet->setCellValueByColumnAndRow(1, $rowNumber, $index + 1);
            $sheet->setCellValueByColumnAndRow(2, $rowNumber, $record->gr_no ?: ($record->student->gr_no ?? '-'));
            $sheet->setCellValueByColumnAndRow(3, $rowNumber, $this->formatStudentName($record));
            $sheet->setCellValueByColumnAndRow(4, $rowNumber, $record->date ? Carbon::parse($record->date)->format('d-m-Y') : '-');
            $sheet->setCellValueByColumnAndRow(5, $rowNumber, $record->time ? Carbon::parse($record->time)->format('h:i A') : '-');
            $sheet->setCellValueByColumnAndRow(6, $rowNumber, $record->reason ?? '-');
            $sheet->setCellValueByColumnAndRow(7, $rowNumber, $record->faculty?->name ?? '-');
            $rowNumber++;
        }

        for ($i = 1; $i <= count($headers); $i++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
        }

        $fileName = 'student-early-going-' . now()->format('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function printView(Request $request)
    {
        if (!Helper::directCan($this->modules['permission_prefix'] . '-list')) {
            abort(403, 'User does not have the right permissions.');
        }

        $query = $this->filteredQuery($request);
        $this->applySearchFilter($query, $this->extractSearchTerm($request));
        $records = $query->get();

        return view($this->modules['folder_path'] . '.print', [
            'records' => $records,
            'filterDate' => $request->input('filter_date'),
            'generatedAt' => now(),
        ]);
    }

    public function create()
    {
        $modules = $this->modules;
        if (!Helper::directCan($modules['permission_prefix'] . '-create')) {
            abort(403, 'User does not have the right permissions.');
        }
        View::share('modules', $modules);

        $students = $this->grWiseStudents();

        return view($modules['folder_path'] . '.form', compact('modules', 'students'));
    }

    public function store(Request $request)
    {
        $modules = $this->modules;
        if (!Helper::directCan($modules['permission_prefix'] . '-create')) {
            abort(403, 'User does not have the right permissions.');
        }

        $validated = $request->validate([
            'student_id' => ['required', 'exists:admission,id'],
            'date' => ['required', 'date'],
            'time' => ['required', 'date_format:H:i,H:i:s'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $admission = Admission::findOrFail($validated['student_id']);

        StudentEarlyGoing::create([
            'student_id' => $admission->id,
            'gr_no' => $admission->gr_no,
            'date' => Carbon::parse($validated['date'])->format('Y-m-d'),
            'time' => Carbon::parse($validated['time'])->format('H:i:s'),
            'reason' => trim($validated['reason']),
            'faculty_id' => Auth::id(),
        ]);

        return Redirect::route($modules['route'] . '.index')
            ->with('success', $modules['title'] . ' added successfully.');
    }

    public function edit(string $id)
    {
        $modules = $this->modules;
        if (!Helper::directCan($modules['permission_prefix'] . '-edit')) {
            abort(403, 'User does not have the right permissions.');
        }
        View::share('modules', $modules);

        $edit = StudentEarlyGoing::with(['student', 'faculty'])->findOrFail($id);
        $students = $this->grWiseStudents($edit->student_id);

        return view($modules['folder_path'] . '.form', compact('modules', 'edit', 'students'));
    }

    public function update(Request $request, string $id)
    {
        $modules = $this->modules;
        if (!Helper::directCan($modules['permission_prefix'] . '-edit')) {
            abort(403, 'User does not have the right permissions.');
        }

        $validated = $request->validate([
            'student_id' => ['required', 'exists:admission,id'],
            'date' => ['required', 'date'],
            'time' => ['required', 'date_format:H:i,H:i:s'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $record = StudentEarlyGoing::findOrFail($id);
        $admission = Admission::findOrFail($validated['student_id']);

        $record->update([
            'student_id' => $admission->id,
            'gr_no' => $admission->gr_no,
            'date' => Carbon::parse($validated['date'])->format('Y-m-d'),
            'time' => Carbon::parse($validated['time'])->format('H:i:s'),
            'reason' => trim($validated['reason']),
            'updated_by' => Auth::id(),
        ]);

        return Redirect::route($modules['route'] . '.index')
            ->with('success', $modules['title'] . ' updated successfully.');
    }

    public function destroy(Request $request, string $id)
    {
        $modules = $this->modules;
        if (!Helper::directCan($modules['permission_prefix'] . '-delete')) {
            if ($request->ajax()) {
                return $this->sendError('User does not have the right permissions.', [], [], 403);
            }
            abort(403, 'User does not have the right permissions.');
        }

        $record = StudentEarlyGoing::findOrFail($id);
        $record->deleted_by = Auth::id();
        $record->save();
        $record->delete();

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $modules['title'] . ' deleted successfully.',
            ]);
        }

        return Redirect::route($modules['route'] . '.index')
            ->with('success', $modules['title'] . ' deleted successfully.');
    }

    private function filteredQuery(Request $request)
    {
        return StudentEarlyGoing::with(['student', 'faculty'])
            ->select('student_early_goings.*')
            ->when($request->filled('filter_date'), function ($query) use ($request) {
                $query->whereDate('date', $request->input('filter_date'));
            })
            ->orderByDesc('date')
            ->orderByDesc('time')
            ->orderByDesc('id');
    }

    private function extractSearchTerm(Request $request): string
    {
        $search = $request->input('search');
        if (is_array($search)) {
            $search = $search['value'] ?? '';
        }
        return trim((string) $search);
    }

    private function applySearchFilter($query, string $search): void
    {
        if ($search === '') {
            return;
        }

        $query->where(function ($q) use ($search) {
            $q->where('gr_no', 'like', "%{$search}%")
                ->orWhere('reason', 'like', "%{$search}%")
                ->orWhere('date', 'like', "%{$search}%")
                ->orWhereHas('student', function ($aq) use ($search) {
                    $aq->where('gr_no', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('father_name', 'like', "%{$search}%");
                })
                ->orWhereHas('faculty', function ($fq) use ($search) {
                    $fq->where('name', 'like', "%{$search}%");
                });
        });
    }

    private function formatStudentName(StudentEarlyGoing $row): string
    {
        if ($row->student) {
            $name = trim(($row->student->first_name ?? '') . ' ' . ($row->student->last_name ?? '') . ' ' . ($row->student->father_name ?? ''));
            return $name !== '' ? $name : '-';
        }
        return '-';
    }

    private function grWiseStudents(?int $includeStudentId = null)
    {
        return Admission::query()
            ->where(function ($q) use ($includeStudentId) {
                $q->whereNotNull('gr_no')
                    ->whereRaw("TRIM(gr_no) != ''")
                    ->whereIn('status', ['active', 'created'])
                    ->whereHas('courses', function ($cq) {
                        $cq->whereNotIn('status', ['Cancel', 'cancel']);
                    });

                if ($includeStudentId) {
                    $q->orWhere('id', $includeStudentId);
                }
            })
            ->select('id', 'gr_no', 'first_name', 'last_name', 'father_name')
            ->orderByRaw('CAST(gr_no AS UNSIGNED) ASC')
            ->orderBy('id', 'asc')
            ->get();
    }
}

