<?php

namespace App\Http\Controllers\admin;

use App\Helpers\Helper;
use App\Http\Controllers\Controller;
use App\Models\BankMaster;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class BankMasterController extends Controller
{
    public $modules = [];

    public function __construct()
    {
        $this->modules = [
            'title' => 'Bank Master',
            'folder_path' => 'software.module.account.bank-master',
            'route' => 'bank-master',
            'table_name' => (new BankMaster())->getTable(),
            'permission_prefix' => 'bank-master',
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

        try {
            $columns = [
                (object) ['data' => 'bank_name', 'name' => 'bank_name', 'td_label' => 'Bank Name'],
                (object) ['data' => 'account_number', 'name' => 'account_number', 'td_label' => 'Account No'],
                (object) ['data' => 'ifsc', 'name' => 'ifsc', 'td_label' => 'IFSC No'],
                (object) ['data' => 'details', 'name' => 'details', 'td_label' => 'Details'],
                (object) ['data' => 'action', 'name' => 'action', 'td_label' => 'Action', 'orderable' => false, 'searchable' => false, 'className' => 'w-10 text-center'],
            ];
            View::share('columns', $columns);

            if ($request->ajax()) {
                $data = BankMaster::query()->orderByDesc('id');

                return DataTables::of($data)
                    ->addIndexColumn()
                    ->filter(function ($query) use ($request) {
                        $search = $request->input('search');
                        if (is_array($search)) {
                            $search = $search['value'] ?? '';
                        }
                        $search = trim((string) $search);
                        if ($search === '') {
                            return;
                        }
                        $query->where(function ($q) use ($search) {
                            $q->where('bank_name', 'like', "%{$search}%")
                                ->orWhere('account_number', 'like', "%{$search}%")
                                ->orWhere('ifsc', 'like', "%{$search}%")
                                ->orWhere('details', 'like', "%{$search}%");
                        });
                    }, true)
                    ->editColumn('account_number', function ($row) {
                        return $row->account_number ?: '-';
                    })
                    ->editColumn('ifsc', function ($row) {
                        return $row->ifsc ?: '-';
                    })
                    ->editColumn('details', function ($row) {
                        return $row->details ?: '-';
                    })
                    ->addColumn('action', function ($row) use ($modules) {
                        $btn = '';
                        if ($modules['permission_edit']) {
                            $btn .= '<a href="' . route($modules['route'] . '.edit', [$row->id]) . '" class="btn btn-light btn-icon mx-1" title="Edit"><i class="fa-solid fa-pen-to-square"></i></a>';
                        }
                        if ($modules['permission_delete']) {
                            $btn .= '<a href="javascript:void(0)" data-id="' . $row->id . '" data-did="' . route($modules['route'] . '.destroy', [$row->id]) . '" class="btn btn-danger btn-icon deletebutton mx-1" title="Delete"><i class="fa-solid fa-trash"></i></a>';
                        }

                        return $btn ?: '-';
                    })
                    ->rawColumns(['action'])
                    ->make(true);
            }

            return view($modules['folder_path'] . '.index');
        } catch (\Exception $e) {
            return Redirect::route('software.dashboard')->withErrors($e->getMessage());
        }
    }

    public function create()
    {
        $modules = $this->modules;
        if (!Helper::directCan($modules['permission_prefix'] . '-create')) {
            abort(403, 'User does not have the right permissions.');
        }
        View::share('modules', $modules);

        return view($modules['folder_path'] . '.form', compact('modules'));
    }

    public function store(Request $request)
    {
        $modules = $this->modules;
        if (!Helper::directCan($modules['permission_prefix'] . '-create')) {
            abort(403, 'User does not have the right permissions.');
        }

        $validated = $request->validate([
            'bank_name' => ['required', 'string', 'max:255'],
            'account_number' => ['nullable', 'string', 'max:50'],
            'ifsc' => ['nullable', 'string', 'max:20'],
            'details' => ['nullable', 'string'],
        ]);

        $validated['status'] = 'active';
        $validated['created_by'] = Auth::id();
        BankMaster::query()->create($validated);

        return Redirect::route($modules['route'] . '.index')
            ->with('success', $modules['title'] . ' created successfully.');
    }

    public function edit(string $id)
    {
        $modules = $this->modules;
        if (!Helper::directCan($modules['permission_prefix'] . '-edit')) {
            abort(403, 'User does not have the right permissions.');
        }
        View::share('modules', $modules);

        $edit = BankMaster::query()->findOrFail($id);

        return view($modules['folder_path'] . '.form', compact('modules', 'edit'));
    }

    public function update(Request $request, string $id)
    {
        $modules = $this->modules;
        if (!Helper::directCan($modules['permission_prefix'] . '-edit')) {
            abort(403, 'User does not have the right permissions.');
        }

        $validated = $request->validate([
            'bank_name' => ['required', 'string', 'max:255'],
            'account_number' => ['nullable', 'string', 'max:50'],
            'ifsc' => ['nullable', 'string', 'max:20'],
            'details' => ['nullable', 'string'],
        ]);

        $bank = BankMaster::query()->findOrFail($id);
        $validated['updated_by'] = Auth::id();
        $bank->update($validated);

        return Redirect::route($modules['route'] . '.index')
            ->with('success', $modules['title'] . ' updated successfully.');
    }

    public function update_status(Request $request)
    {
        $modules = $this->modules;
        if (!Helper::directCan($modules['permission_prefix'] . '-edit')) {
            if ($request->ajax()) {
                return $this->sendError('User does not have the right permissions.', [], [], 403);
            }
            abort(403, 'User does not have the right permissions.');
        }

        $isAjax = $request->ajax();

        $validator = Validator::make($request->all(), [
            'id' => ['required', Rule::exists($modules['table_name'], 'id')],
            'update_status' => ['required', 'in:active,inactive'],
        ]);

        if ($validator->fails()) {
            if ($isAjax) {
                return $this->sendError($validator->messages()->first(), $validator->messages(), [], 401);
            }
            return Redirect::back()->withErrors($validator)->withInput();
        }

        $bank = BankMaster::query()->findOrFail($request->id);
        $bank->status = $request->update_status;
        $bank->updated_by = Auth::id();
        $bank->save();

        if ($isAjax) {
            return $this->sendResponse($bank, $modules['title'] . ' status updated successfully.');
        }

        return Redirect::route($modules['route'] . '.index')
            ->with('success', $modules['title'] . ' status updated successfully.');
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

        $bank = BankMaster::query()->findOrFail($id);
        $bank->delete();

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $modules['title'] . ' deleted successfully.',
            ]);
        }

        return Redirect::route($modules['route'] . '.index')
            ->with('success', $modules['title'] . ' deleted successfully.');
    }

    public function restore(Request $request, $id)
    {
        $modules = $this->modules;
        if (!Helper::directCan($modules['permission_prefix'] . '-edit') && !Helper::directCan($modules['permission_prefix'] . '-create')) {
            return response()->json([
                'status' => 'error',
                'message' => 'User does not have the right permissions.',
            ], 403);
        }

        $bank = BankMaster::withTrashed()->findOrFail($id);
        $bank->restore();

        return response()->json([
            'status' => 'success',
            'message' => 'Bank Master restored successfully!',
        ]);
    }
}
