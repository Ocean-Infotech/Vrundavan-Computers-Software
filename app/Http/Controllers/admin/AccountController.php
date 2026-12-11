<?php

namespace App\Http\Controllers\admin;

use App\Helpers\Helper;
use App\Http\Controllers\Controller;
use App\Models\Admission;
use App\Models\BankMaster;
use App\Models\FeesCollection;
use App\Models\Master\MasterCourse;
use App\Models\RojmedDenomination;
use App\Models\TblTransaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Yajra\DataTables\Facades\DataTables;

class AccountController extends Controller
{
    public function rojmed(Request $request)
    {
        if (!Helper::directCan('rojmed-list')) {
            abort(403, 'User does not have the right permissions.');
        }

        $modules = [
            'title' => 'Rojmed',
            'folder_path' => 'software.module.account',
            'route' => 'rojmed',
            'permission_prefix' => 'rojmed',
            'permission_list' => true,
        ];

        View::share('modules', $modules);

        $today = Carbon::today()->format('Y-m-d');
        $filterDate = $request->input('date', $today);
        if (!$filterDate) {
            $filterDate = $today;
        }
        $filterDate = Carbon::parse($filterDate)->format('Y-m-d');

        $data = $this->rojmedSnapshot($filterDate);

        // AJAX: return only ledger + denomination HTML (no full page)
        if ($request->boolean('ajax') || $request->ajax() || $request->wantsJson()) {
            return response()->json([
                'filterDate' => $data['filterDate'],
                'prevDate' => $data['prevDate'],
                'nextDate' => $data['nextDate'],
                'ledger_html' => view($modules['folder_path'] . '.partials.rojmed-ledger', $data)->render(),
                'denomination_html' => view($modules['folder_path'] . '.partials.rojmed-denomination', $data)->render(),
            ]);
        }

        return view($modules['folder_path'] . '.rojmed', array_merge(
            ['modules' => $modules],
            $data
        ));
    }

    public function exportRojmedExcel(Request $request)
    {
        if (!Helper::directCan('rojmed-list')) {
            abort(403, 'User does not have the right permissions.');
        }

        $filterDate = Carbon::parse($request->input('date', now()))->format('Y-m-d');
        $data = $this->rojmedSnapshot($filterDate);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rojmed');

        $thinBorder = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'],
                ],
            ],
        ];
        $center = [
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ];
        $left = [
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ];
        $right = [
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_RIGHT,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ];
        $amountFormat = '#,##0';

        // Title
        $sheet->mergeCells('A1:D1');
        $sheet->setCellValue('A1', 'VRUNDAVAN COMPUTERS');
        $sheet->getRowDimension(1)->setRowHeight(26);
        $sheet->getStyle('A1')->applyFromArray(array_merge($center, [
            'font' => ['bold' => true, 'size' => 14],
        ]));

        $sheet->mergeCells('A2:D2');
        $sheet->setCellValue('A2', 'Rojmed - ' . Carbon::parse($filterDate)->format('d-m-Y'));
        $sheet->getStyle('A2')->applyFromArray(array_merge($center, [
            'font' => ['bold' => true, 'size' => 11],
        ]));

        // Group headers
        $sheet->mergeCells('A4:B4');
        $sheet->mergeCells('C4:D4');
        $sheet->setCellValue('A4', 'INCOME');
        $sheet->setCellValue('C4', 'EXPENSE');
        $sheet->getStyle('A4:D4')->applyFromArray(array_merge($center, $thinBorder, [
            'font' => ['bold' => true, 'size' => 11],
        ]));

        // Column headers
        $sheet->fromArray(['Amount', 'Details', 'Amount', 'Details'], null, 'A5');
        $sheet->getStyle('A5:D5')->applyFromArray(array_merge($center, $thinBorder, [
            'font' => ['bold' => true, 'size' => 10],
        ]));

        $incomeRows = collect([
            (object) ['amount' => $data['previousBalance'], 'details' => 'Balance'],
        ])->concat($data['incomeRows'])->values();
        $expenseRows = collect($data['expenseRows'])->values();
        $maxRows = max($incomeRows->count(), $expenseRows->count() + 1);

        $startDataRow = 6;
        $rowNumber = $startDataRow;
        for ($i = 0; $i < $maxRows; $i++) {
            $inc = $incomeRows->get($i);
            $exp = $expenseRows->get($i);

            if ($inc) {
                $sheet->setCellValue('A' . $rowNumber, (float) $inc->amount);
                $sheet->setCellValue('B' . $rowNumber, (string) ($inc->details ?? ''));
            }
            if ($exp) {
                $sheet->setCellValue('C' . $rowNumber, (float) $exp->amount);
                $sheet->setCellValue('D' . $rowNumber, (string) ($exp->details ?? ''));
            }
            $rowNumber++;
        }

        // Closing balance on expense side
        $balanceRow = $rowNumber;
        $sheet->setCellValue('C' . $balanceRow, (float) $data['currentBalance']);
        $sheet->setCellValue('D' . $balanceRow, 'Balance');
        $sheet->getStyle('A' . $balanceRow . ':D' . $balanceRow)->getFont()->setBold(true);
        $rowNumber++;

        // Totals
        $totalRow = $rowNumber;
        $sheet->setCellValue('A' . $totalRow, (float) $data['incomeSideTotal']);
        $sheet->setCellValue('B' . $totalRow, 'Total');
        $sheet->setCellValue('C' . $totalRow, (float) $data['expenseSideTotal']);
        $sheet->setCellValue('D' . $totalRow, 'Total');
        $sheet->getStyle('A' . $totalRow . ':D' . $totalRow)->getFont()->setBold(true);

        $ledgerEndRow = $totalRow;
        $sheet->getStyle('A' . $startDataRow . ':D' . $ledgerEndRow)->applyFromArray($thinBorder);
        $sheet->getStyle('A' . $startDataRow . ':A' . $ledgerEndRow)->applyFromArray($right);
        $sheet->getStyle('C' . $startDataRow . ':C' . $ledgerEndRow)->applyFromArray($right);
        $sheet->getStyle('B' . $startDataRow . ':B' . $ledgerEndRow)->applyFromArray($left);
        $sheet->getStyle('D' . $startDataRow . ':D' . $ledgerEndRow)->applyFromArray($left);
        $sheet->getStyle('A' . $startDataRow . ':A' . $ledgerEndRow)->getNumberFormat()->setFormatCode($amountFormat);
        $sheet->getStyle('C' . $startDataRow . ':C' . $ledgerEndRow)->getNumberFormat()->setFormatCode($amountFormat);

        // Notes section
        $rowNumber = $ledgerEndRow + 2;
        $noteHeaderRow = $rowNumber;
        $sheet->mergeCells('A' . $noteHeaderRow . ':C' . $noteHeaderRow);
        $sheet->setCellValue('A' . $noteHeaderRow, 'NOTE DENOMINATION');
        $sheet->getStyle('A' . $noteHeaderRow . ':C' . $noteHeaderRow)->applyFromArray(array_merge($center, $thinBorder, [
            'font' => ['bold' => true, 'size' => 11],
        ]));
        $rowNumber++;

        $noteColHeaderRow = $rowNumber;
        $sheet->fromArray(['Rs. Note', 'Total Note', 'Total'], null, 'A' . $noteColHeaderRow);
        $sheet->getStyle('A' . $noteColHeaderRow . ':C' . $noteColHeaderRow)->applyFromArray(array_merge($center, $thinBorder, [
            'font' => ['bold' => true, 'size' => 10],
        ]));
        $rowNumber++;

        $noteStartRow = $rowNumber;
        $grand = 0;
        foreach ($data['noteDenominations'] as $note) {
            $saved = $data['savedDenominations'][$note] ?? null;
            $count = (int) ($saved->note_count ?? 0);
            $total = (float) ($saved->total ?? ($note * $count));
            $grand += $total;

            $sheet->setCellValue('A' . $rowNumber, (int) $note);
            $sheet->setCellValue('B' . $rowNumber, $count);
            $sheet->setCellValue('C' . $rowNumber, $total);
            $rowNumber++;
        }

        $grandRow = $rowNumber;
        $sheet->setCellValue('A' . $grandRow, 'Grand Total');
        $sheet->mergeCells('A' . $grandRow . ':B' . $grandRow);
        $sheet->setCellValue('C' . $grandRow, $grand);
        $sheet->getStyle('A' . $grandRow . ':C' . $grandRow)->getFont()->setBold(true);

        $sheet->getStyle('A' . $noteStartRow . ':C' . $grandRow)->applyFromArray($thinBorder);
        $sheet->getStyle('A' . $noteStartRow . ':C' . $grandRow)->applyFromArray($right);
        $sheet->getStyle('A' . $noteStartRow . ':A' . ($grandRow - 1))->getNumberFormat()->setFormatCode($amountFormat);
        $sheet->getStyle('C' . $noteStartRow . ':C' . $grandRow)->getNumberFormat()->setFormatCode($amountFormat);
        $sheet->getStyle('A' . $grandRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->getColumnDimension('A')->setWidth(16);
        $sheet->getColumnDimension('B')->setWidth(36);
        $sheet->getColumnDimension('C')->setWidth(16);
        $sheet->getColumnDimension('D')->setWidth(36);

        $fileName = 'rojmed-' . Carbon::parse($filterDate)->format('Ymd') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function printRojmed(Request $request)
    {
        if (!Helper::directCan('rojmed-list')) {
            abort(403, 'User does not have the right permissions.');
        }

        $filterDate = Carbon::parse($request->input('date', now()))->format('Y-m-d');
        $data = $this->rojmedSnapshot($filterDate);

        return view('software.module.account.rojmed-print', array_merge($data, [
            'generatedAt' => now(),
        ]));
    }

    private function rojmedSnapshot(string $filterDate): array
    {
        $day = $this->dayEntries($filterDate);
        $incomeRows = $day['incomeRows'];
        $expenseRows = $day['expenseRows'];
        $income = (float) $incomeRows->sum('amount');
        $expense = (float) $expenseRows->sum('amount');

        // Fixed FY window (no account_settings table). Avoids old/invalid dates (e.g. 0000-00-00).
        $openingStartDate = '2026-04-01';
        $openingBalance = 10000.0;

        if ($filterDate < $openingStartDate) {
            $previousBalance = 0;
        } else {
            $previous = TblTransaction::query()
                ->where('t_date', '>', '1970-01-01')
                ->where('t_date', '>=', $openingStartDate)
                ->where('t_date', '<', $filterDate)
                ->selectRaw("SUM(CASE WHEN t_type = 'income' THEN t_amount ELSE 0 END) as income")
                ->selectRaw("SUM(CASE WHEN t_type = 'expense' THEN t_amount ELSE 0 END) as expense")
                ->first();

            $previousFees = (float) $this->studFeeConnection()
                ->table('stud_fee')
                ->where('sfee_date', '>=', $openingStartDate)
                ->where('sfee_date', '<', $filterDate)
                ->sum('sfee_fees');

            $previousBalance = $openingBalance
                + (float) ($previous->income ?? 0)
                - (float) ($previous->expense ?? 0)
                + $previousFees;
        }

        $currentBalance = $previousBalance + $income - $expense;
        $noteDenominations = [2000, 500, 200, 100, 50, 20, 10, 5, 2, 1];
        $savedDenominations = RojmedDenomination::query()
            ->whereDate('date', $filterDate)
            ->get()
            ->keyBy('note_value');

        return [
            'filterDate' => $filterDate,
            'incomeRows' => $incomeRows,
            'expenseRows' => $expenseRows,
            'income' => $income,
            'expense' => $expense,
            'previousBalance' => $previousBalance,
            'currentBalance' => $currentBalance,
            'incomeSideTotal' => $previousBalance + $income,
            'expenseSideTotal' => $expense + $currentBalance,
            'prevDate' => Carbon::parse($filterDate)->subDay()->format('Y-m-d'),
            'nextDate' => Carbon::parse($filterDate)->addDay()->format('Y-m-d'),
            'noteDenominations' => $noteDenominations,
            'savedDenominations' => $savedDenominations,
        ];
    }

    public function saveRojmedDenomination(Request $request)
    {
        if (!Helper::directCan('rojmed-list')) {
            abort(403, 'User does not have the right permissions.');
        }

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'notes' => ['required', 'array'],
            'notes.*.note_value' => ['required', 'integer', 'min:1'],
            'notes.*.note_count' => ['nullable', 'integer', 'min:0'],
        ]);

        $date = Carbon::parse($validated['date'])->format('Y-m-d');
        $userId = Auth::id();

        DB::transaction(function () use ($validated, $date, $userId) {
            RojmedDenomination::whereDate('date', $date)->delete();

            foreach ($validated['notes'] as $note) {
                $noteValue = (int) ($note['note_value'] ?? 0);
                $noteCount = (int) ($note['note_count'] ?? 0);
                if ($noteValue <= 0) {
                    continue;
                }

                RojmedDenomination::create([
                    'date' => $date,
                    'note_value' => $noteValue,
                    'note_count' => $noteCount,
                    'total' => $noteValue * $noteCount,
                    'created_by' => $userId,
                    'updated_by' => $userId,
                ]);
            }
        });

        return Redirect::route('rojmed.index', ['date' => $date])
            ->with('success', 'Cash denomination saved successfully.');
    }

    public function rojmedDetails(Request $request)
    {
        if (!Helper::directCan('rojmed-list')) {
            abort(403, 'User does not have the right permissions.');
        }

        $type = $request->input('type') === 'expense' ? 'expense' : 'income';
        $filterDate = Carbon::parse($request->input('date', now()))->format('Y-m-d');

        if ($type === 'expense') {
            $rows = $this->dayEntries($filterDate)['expenseRows'];
        } else {
            // Details page: show student-wise fees (not merged)
            $rows = $this->incomeDetailRows($filterDate);
        }

        $total = (float) $rows->sum('amount');
        $title = $type === 'expense' ? 'Expense' : 'Income';

        $modules = [
            'title' => $title . ' Details',
            'folder_path' => 'software.module.account',
            'route' => 'rojmed',
            'permission_prefix' => 'rojmed',
            'permission_list' => true,
        ];

        View::share('modules', $modules);

        return view($modules['folder_path'] . '.rojmed-details', compact(
            'modules',
            'filterDate',
            'type',
            'title',
            'rows',
            'total'
        ));
    }

    private function dayEntries(string $filterDate): array
    {
        $transactions = TblTransaction::query()
            ->where('t_date', $filterDate)
            ->orderBy('t_id')
            ->get();

        $fees = $this->dayFees($filterDate);
        $bankNames = $this->activeBankMasters()->pluck('bank_name')->map(fn ($n) => (string) $n)->all();

        $bankFees = $fees->filter(function ($fee) use ($bankNames) {
            return in_array((string) ($fee->mode ?? ''), $bankNames, true);
        });

        // Course-wise merge: all BCA fees (cash + bank) = one "BCA FEE" income row
        $feeIncomeRows = $fees
            ->groupBy(function ($fee) {
                return $this->feeCourseKey($fee);
            })
            ->map(function ($group, $courseKey) {
                return (object) [
                    'details' => $this->feeLabelFromCourseKey($courseKey),
                    'amount' => (float) $group->sum('fees'),
                    'row_type' => 'fee',
                    'transaction_id' => null,
                ];
            })
            ->values();

        // Bank fees only on Expense: show bank name (keep banks separate)
        $bankFeeExpenseRows = $bankFees
            ->groupBy(function ($fee) {
                return trim((string) ($fee->mode ?? ''));
            })
            ->map(function ($group, $bankName) {
                return (object) [
                    'details' => $bankName !== '' ? $bankName : '-',
                    'amount' => (float) $group->sum('fees'),
                    'row_type' => 'fee',
                    'transaction_id' => null,
                ];
            })
            ->values();

        $txnIncomeRows = collect();
        $txnExpenseRows = collect();

        foreach ($transactions as $transaction) {
            $amount = (float) $transaction->t_amount;
            $details = $this->transactionRojmedDetails($transaction);
            $bankFromDetails = $this->parseBankFromDetail($details);
            $isLinked = !empty($transaction->t_linked_id);
            $type = strtolower(trim((string) ($transaction->t_type ?? '')));

            // Bank auto-contra rows: show bank name, no edit link
            $editableTxnId = $bankFromDetails ? null : $transaction->t_id;

            if ($type === 'income') {
                $txnIncomeRows->push((object) [
                    'details' => $bankFromDetails ?: $details,
                    'amount' => $amount,
                    'row_type' => 'transaction',
                    'transaction_id' => $editableTxnId,
                ]);
            } elseif ($type === 'expense') {
                $txnExpenseRows->push((object) [
                    'details' => $bankFromDetails ?: $details,
                    'amount' => $amount,
                    'row_type' => 'transaction',
                    'transaction_id' => $editableTxnId,
                ]);
            }
        }

        $incomeRows = $feeIncomeRows
            ->concat($txnIncomeRows)
            ->values();

        $expenseRows = $bankFeeExpenseRows
            ->concat($txnExpenseRows)
            ->values();

        return compact('incomeRows', 'expenseRows');
    }

    private function studFeeConnection()
    {
        return DB::connection('stud_fee_db');
    }

    private function dayFees(string $filterDate)
    {
        return $this->studFeeConnection()
            ->table('stud_fee as sf')
            ->leftJoin('student_register as sr', 'sr.add_id', '=', 'sf.sfee_add_id')
            ->leftJoin('student as s', 's.stud_id', '=', 'sr.add_stud_id')
            ->whereDate('sf.sfee_date', $filterDate)
            ->orderBy('sf.sfee_id')
            ->get([
                'sf.sfee_id as id',
                'sf.sfee_fees as fees',
                'sf.sfee_mode as mode',
                'sf.sfee_date as date',
                'sr.add_course_name as course_name',
                's.stud_name',
                's.stud_father_name',
                's.stud_surname',
            ]);
    }

    private function feeCourseName($fee): string
    {
        $course = trim((string) ($fee->course_name ?? ''));

        return strtoupper($course);
    }

    private function feeCourseKey($fee): string
    {
        $course = $this->feeCourseName($fee);

        return $course !== '' ? $course : 'FEE';
    }

    private function feeLabelFromCourseKey(string $courseKey): string
    {
        return $courseKey === 'FEE' ? 'FEE' : ($courseKey . ' FEE');
    }

    private function incomeDetailRows(string $filterDate)
    {
        // Student-wise fees only (manual bank/commission income not listed here)
        return $this->dayFees($filterDate)->map(function ($fee) {
            $studentName = trim(
                ($fee->stud_name ?? '') . ' '
                . ($fee->stud_father_name ?? '') . ' '
                . ($fee->stud_surname ?? '')
            );
            $feeLabel = $this->feeLabelFromCourseKey($this->feeCourseKey($fee));

            return (object) [
                'details' => $feeLabel,
                'student_name' => $studentName !== '' ? $studentName : '-',
                'fee_label' => $feeLabel,
                'amount' => (float) $fee->fees,
            ];
        })->values();
    }

    private function transactionRojmedDetails($transaction): string
    {
        $details = trim((string) ($transaction->t_details ?? ''));

        // Always show transaction details (e.g. interest), not bank name
        return $details !== '' ? $details : '-';
    }

    public function viewTransaction(Request $request)
    {
        if (!Helper::directCan('view-transaction-list')) {
            abort(403, 'User does not have the right permissions.');
        }

        $modules = [
            'title' => 'View Transaction',
            'folder_path' => 'software.module.account',
            'route' => 'view-transaction',
            'permission_prefix' => 'view-transaction',
            'permission_list' => true,
        ];

        View::share('modules', $modules);

        $filterDate = $this->transactionFilterDate($request);

        $transactions = $this->transactionListQuery($filterDate)
            ->paginate(50)
            ->withQueryString();

        $selectedDate = $filterDate ?: Carbon::today()->format('Y-m-d');

        return view($modules['folder_path'] . '.view-transaction', compact(
            'modules',
            'transactions',
            'filterDate',
            'selectedDate'
        ));
    }

    public function createTransaction(Request $request)
    {
        if (!Helper::directCan('add-transaction-list') && !Helper::directCan('view-transaction-list')) {
            abort(403, 'User does not have the right permissions.');
        }

        $modules = [
            'title' => 'Add Transaction',
            'folder_path' => 'software.module.account',
            'route' => 'view-transaction',
            'permission_prefix' => 'view-transaction',
            'permission_list' => true,
        ];

        View::share('modules', $modules);

        $filterDate = $this->transactionFilterDate($request);
        $selectedDate = $filterDate ?: Carbon::today()->format('Y-m-d');
        $editTransaction = null;
        $banks = $this->activeBankMasters();

        return view($modules['folder_path'] . '.transaction-form', compact(
            'modules',
            'filterDate',
            'selectedDate',
            'editTransaction',
            'banks'
        ));
    }

    public function storeTransaction(Request $request)
    {
        if (!Helper::directCan('add-transaction-list') && !Helper::directCan('view-transaction-list')) {
            abort(403, 'User does not have the right permissions.');
        }

        $validated = $request->validate(
            $this->transactionRules(),
            $this->transactionValidationMessages()
        );

        $payload = [
            't_date' => Carbon::parse($validated['t_date'])->format('Y-m-d'),
            't_type' => $validated['t_type'],
            't_details' => $validated['t_details'] ?? '',
            't_amount' => $validated['t_amount'],
        ];

        $transaction = TblTransaction::query()->create($payload);

        // Bank (not Cash): auto contra — expense→income / income→expense, t_details = Bank Name
        $bankName = trim((string) ($validated['bank_name'] ?? ''));
        if ($bankName !== '' && !$this->isCashBank($bankName)) {
            $contra = TblTransaction::query()->create([
                't_date' => $payload['t_date'],
                't_type' => $payload['t_type'] === 'expense' ? 'income' : 'expense',
                't_details' => $this->bankDetailLabel($bankName),
                't_amount' => $payload['t_amount'],
                't_linked_id' => $transaction->t_id,
            ]);
            $transaction->update(['t_linked_id' => $contra->t_id]);
        }

        $successMsg = 'Transaction added successfully.';
        if ($bankName !== '' && !$this->isCashBank($bankName)) {
            $successMsg = $payload['t_type'] === 'expense'
                ? 'Expense saved. Linked bank income created successfully.'
                : 'Income saved. Linked bank expense created successfully.';
        }

        return redirect()
            ->route('view-transaction.create')
            ->with('success', $successMsg);
    }

    public function editTransaction(Request $request, string $id)
    {
        if (!Helper::directCan('view-transaction-list')) {
            abort(403, 'User does not have the right permissions.');
        }

        $modules = [
            'title' => 'Edit Transaction',
            'folder_path' => 'software.module.account',
            'route' => 'view-transaction',
            'permission_prefix' => 'view-transaction',
            'permission_list' => true,
        ];

        View::share('modules', $modules);

        $editTransaction = TblTransaction::query()->findOrFail($id);
        $filterDate = $this->transactionFilterDate($request)
            ?: Carbon::parse($editTransaction->t_date)->format('Y-m-d');
        $selectedDate = Carbon::parse($editTransaction->t_date)->format('Y-m-d');
        $banks = $this->activeBankMasters();

        $selectedBank = 'Cash';
        if (!empty($editTransaction->t_linked_id)) {
            $linked = TblTransaction::query()->find($editTransaction->t_linked_id);
            $selectedBank = $this->parseBankFromDetail($linked->t_details ?? '') ?: 'Cash';
        }

        return view($modules['folder_path'] . '.transaction-form', compact(
            'modules',
            'filterDate',
            'selectedDate',
            'editTransaction',
            'banks',
            'selectedBank'
        ));
    }

    public function updateTransaction(Request $request, string $id)
    {
        if (!Helper::directCan('view-transaction-list')) {
            abort(403, 'User does not have the right permissions.');
        }

        $transaction = TblTransaction::query()->findOrFail($id);

        $validated = $request->validate(
            $this->transactionRules(),
            $this->transactionValidationMessages()
        );

        $payload = [
            't_date' => Carbon::parse($validated['t_date'])->format('Y-m-d'),
            't_type' => $validated['t_type'],
            't_details' => $validated['t_details'] ?? '',
            't_amount' => $validated['t_amount'],
        ];

        $linked = !empty($transaction->t_linked_id)
            ? TblTransaction::query()->find($transaction->t_linked_id)
            : null;

        $transaction->update($payload);

        $bankName = trim((string) ($validated['bank_name'] ?? ''));
        $needsContra = $bankName !== '' && !$this->isCashBank($bankName);

        if ($needsContra) {
            $contraPayload = [
                't_date' => $payload['t_date'],
                't_type' => $payload['t_type'] === 'expense' ? 'income' : 'expense',
                't_details' => $this->bankDetailLabel($bankName),
                't_amount' => $payload['t_amount'],
                't_linked_id' => $transaction->t_id,
            ];

            if ($linked) {
                $linked->update($contraPayload);
            } else {
                $contra = TblTransaction::query()->create($contraPayload);
                $transaction->update(['t_linked_id' => $contra->t_id]);
            }
        } elseif ($linked) {
            $linked->delete();
            $transaction->update(['t_linked_id' => null]);
        }

        $successMsg = 'Transaction updated successfully.';
        if ($needsContra) {
            $successMsg = $payload['t_type'] === 'expense'
                ? 'Expense updated. Linked bank income saved successfully.'
                : 'Income updated. Linked bank expense saved successfully.';
        }

        return redirect()
            ->route('view-transaction.index')
            ->with('success', $successMsg);
    }

    public function destroyTransaction(Request $request, string $id)
    {
        if (!Helper::directCan('view-transaction-list')) {
            abort(403, 'User does not have the right permissions.');
        }

        $transaction = TblTransaction::query()->findOrFail($id);
        $date = $transaction->t_date;

        if (!empty($transaction->t_linked_id)) {
            TblTransaction::query()->where('t_id', $transaction->t_linked_id)->delete();
        }

        $transaction->delete();

        $redirectDate = $request->input('date', $date);

        return redirect()
            ->route('view-transaction.index', ['date' => $redirectDate])
            ->with('success', 'Transaction deleted successfully.');
    }

    public function exportTransactionExcel(Request $request)
    {
        if (!Helper::directCan('view-transaction-list')) {
            abort(403, 'User does not have the right permissions.');
        }

        $filterDate = $this->transactionFilterDate($request);
        $transactions = $this->transactionListQuery($filterDate)->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $headers = ['Date', 'Income/Expense', 'Details', 'Amount'];
        foreach ($headers as $index => $label) {
            $sheet->setCellValueByColumnAndRow($index + 1, 1, $label);
        }

        $rowNumber = 2;
        foreach ($transactions as $transaction) {
            $sheet->setCellValueByColumnAndRow(1, $rowNumber, Carbon::parse($transaction->t_date)->format('Y-m-d'));
            $sheet->setCellValueByColumnAndRow(2, $rowNumber, $transaction->t_type);
            $sheet->setCellValueByColumnAndRow(3, $rowNumber, $transaction->t_details);
            $sheet->setCellValueByColumnAndRow(4, $rowNumber, (int) $transaction->t_amount);
            $rowNumber++;
        }

        for ($i = 1; $i <= count($headers); $i++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
        }

        $fileName = 'transactions-' . now()->format('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function printTransaction(Request $request)
    {
        if (!Helper::directCan('view-transaction-list')) {
            abort(403, 'User does not have the right permissions.');
        }

        $filterDate = $this->transactionFilterDate($request);
        $transactions = $this->transactionListQuery($filterDate)->get();

        return view('software.module.account.view-transaction-print', [
            'transactions' => $transactions,
            'filterDate' => $filterDate,
            'generatedAt' => now(),
        ]);
    }

    private function activeBankMasters()
    {
        return BankMaster::query()
            ->where('status', 'active')
            ->orderBy('bank_name')
            ->get(['id', 'bank_name']);
    }

    private function isCashBank(string $bankName): bool
    {
        return strcasecmp(trim($bankName), 'Cash') === 0;
    }

    private function bankDetailLabel(string $bankName): string
    {
        return trim($bankName);
    }

    private function parseBankFromDetail(?string $details, ?array $bankNames = null): ?string
    {
        $details = trim((string) $details);
        if ($details === '') {
            return null;
        }

        // Legacy "(Bank Name)" → Bank Name
        if (preg_match('/^\((.+)\)$/', $details, $matches)) {
            return trim($matches[1]);
        }

        $bankNames = $bankNames ?? $this->activeBankMasters()
            ->pluck('bank_name')
            ->map(fn ($n) => (string) $n)
            ->all();

        foreach ($bankNames as $bank) {
            if (strcasecmp($details, $bank) === 0) {
                return $bank;
            }
        }

        return null;
    }

    private function bankContraDetailVariants(?array $bankNames = null): array
    {
        $bankNames = $bankNames ?? $this->activeBankMasters()
            ->pluck('bank_name')
            ->map(fn ($n) => (string) $n)
            ->all();

        return collect($bankNames)
            ->flatMap(fn ($name) => [$name, '(' . $name . ')'])
            ->unique()
            ->values()
            ->all();
    }

    private function bankNameRule()
    {
        $allowed = $this->activeBankMasters()->pluck('bank_name')->all();
        $allowed[] = 'Cash';

        return Rule::in($allowed);
    }

    private function transactionRules(): array
    {
        return [
            't_date' => 'required|date',
            't_type' => 'required|in:income,expense',
            't_details' => 'nullable|string|max:255',
            't_amount' => 'required|integer|min:0',
            'bank_name' => ['required', 'string', 'max:255', $this->bankNameRule()],
        ];
    }

    private function transactionValidationMessages(): array
    {
        return [
            't_date.required' => 'Please select date.',
            't_date.date' => 'Please enter a valid date.',
            't_type.required' => 'Please select income or expense.',
            't_type.in' => 'Please select a valid income or expense.',
            't_amount.required' => 'Please enter amount.',
            't_amount.integer' => 'Amount must be a whole number.',
            't_amount.min' => 'Amount must be 0 or greater.',
            'bank_name.required' => 'Please select From/By.',
            'bank_name.in' => 'Please select a valid From/By option.',
        ];
    }

    private function transactionFilterDate(Request $request): ?string
    {
        if (!$request->filled('date')) {
            return null;
        }

        try {
            return Carbon::parse($request->input('date'))->format('Y-m-d');
        } catch (\Exception $e) {
            return null;
        }
    }

    private function transactionListQuery(?string $filterDate)
    {
        return TblTransaction::query()
            ->where('t_date', '>', '1970-01-01')
            // Linked auto-contra hide: bank-name rows; primary income/expense j show
            ->where(function ($query) {
                $bankLabels = $this->bankContraDetailVariants();
                $query->whereNull('t_linked_id');
                if (!empty($bankLabels)) {
                    $query->orWhereNotIn('t_details', $bankLabels);
                }
            })
            ->when($filterDate, function ($query) use ($filterDate) {
                $query->whereDate('t_date', $filterDate);
            })
            ->orderByDesc('t_date')
            ->orderByDesc('t_id');
    }

    public function feeCollection(Request $request)
    {
        if (!Helper::directCan('account-fee-collection-list')) {
            abort(403, 'User does not have the right permissions.');
        }

        $modules = [
            'title' => 'Fee Collection',
            'folder_path' => 'software.module.account',
            'route' => 'account-fee-collection',
            'permission_prefix' => 'account-fee-collection',
            'permission_list' => true,
        ];

        View::share('modules', $modules);

        $rawYear = trim((string) $request->input('year', ''));
        $selectedYear = (ctype_digit($rawYear) && (int) $rawYear >= 1971 && (int) $rawYear <= 2100)
            ? (int) $rawYear
            : null;

        $conn = $this->studFeeConnection();
        $baseQuery = $conn->table('stud_fee as sf')
            ->leftJoin('student_register as sr', 'sr.add_id', '=', 'sf.sfee_add_id')
            ->whereNotNull('sf.sfee_date')
            ->where('sf.sfee_date', '>', '1970-01-01');

        if ($selectedYear !== null) {
            $aggregated = (clone $baseQuery)
                ->whereRaw('YEAR(sf.sfee_date) = ?', [$selectedYear])
                ->selectRaw("MONTH(sf.sfee_date) as period_key, TRIM(COALESCE(sr.add_course_name, '')) as course_key, SUM(sf.sfee_fees) as total_fees")
                ->groupByRaw("MONTH(sf.sfee_date), TRIM(COALESCE(sr.add_course_name, ''))")
                ->orderBy('period_key')
                ->get();
        } else {
            $aggregated = (clone $baseQuery)
                ->selectRaw("YEAR(sf.sfee_date) as period_key, TRIM(COALESCE(sr.add_course_name, '')) as course_key, SUM(sf.sfee_fees) as total_fees")
                ->groupByRaw("YEAR(sf.sfee_date), TRIM(COALESCE(sr.add_course_name, ''))")
                ->orderBy('period_key')
                ->get();
        }

        $masterCourseNames = $conn->table('course')
            ->orderBy('cour_id')
            ->pluck('cour_name')
            ->map(fn ($name) => trim((string) $name))
            ->filter(fn ($name) => $name !== '')
            ->values()
            ->all();

        $feeCourseNames = $aggregated
            ->filter(fn ($row) => trim((string) $row->course_key) !== '' || (float) $row->total_fees != 0.0)
            ->map(fn ($row) => trim((string) $row->course_key) !== '' ? trim((string) $row->course_key) : 'OTHER')
            ->unique()
            ->values()
            ->all();

        $allCourseNames = array_values(array_unique(array_merge($masterCourseNames, $feeCourseNames)));

        $courses = collect($allCourseNames)->map(function ($name) {
            return (object) [
                'id' => $name,
                'course_name' => $name,
            ];
        });

        $matrix = [];
        $periods = [];
        foreach ($aggregated as $row) {
            $period = (int) $row->period_key;
            $rawCourse = trim((string) $row->course_key);
            $amount = (float) $row->total_fees;
            if ($rawCourse === '' && $amount == 0.0) {
                continue;
            }
            $courseKey = $rawCourse !== '' ? $rawCourse : 'OTHER';

            if (!in_array($period, $periods, true)) {
                $periods[] = $period;
            }
            $matrix[$period][$courseKey] = ($matrix[$period][$courseKey] ?? 0.0) + $amount;
        }

        if ($selectedYear !== null) {
            $periods = range(1, 12);
        } else {
            sort($periods);
        }

        $rows = [];
        $courseTotals = [];
        foreach ($courses as $course) {
            $courseTotals[$course->id] = 0.0;
        }
        $grandTotal = 0.0;

        foreach ($periods as $period) {
            $rowCourses = [];
            $rowTotal = 0.0;
            foreach ($courses as $course) {
                $cid = $course->id;
                $amt = (float) ($matrix[$period][$cid] ?? 0.0);
                $rowCourses[$cid] = $amt;
                $rowTotal += $amt;
                $courseTotals[$cid] += $amt;
            }
            $grandTotal += $rowTotal;

            $label = $selectedYear !== null
                ? Carbon::createFromDate($selectedYear, $period, 1)->format('F')
                : (string) $period;

            $rows[] = [
                'key' => $period,
                'label' => $label,
                'courses' => $rowCourses,
                'total' => $rowTotal,
            ];
        }

        return view($modules['folder_path'] . '.fee-collection', compact(
            'modules',
            'selectedYear',
            'courses',
            'rows',
            'courseTotals',
            'grandTotal'
        ));
    }

    public function bankTransaction(Request $request)
    {
        if (!Helper::directCan('bank-transaction-list')) {
            if ($request->ajax()) {
                return response()->json(['message' => 'User does not have the right permissions.'], 403);
            }
            abort(403, 'User does not have the right permissions.');
        }

        $modules = [
            'title' => 'Bank Transaction',
            'folder_path' => 'software.module.account',
            'route' => 'bank-transaction',
            'permission_prefix' => 'bank-transaction',
            'permission_list' => true,
        ];

        View::share('modules', $modules);

        $columns = [
            (object) ['data' => 'date', 'name' => 'date', 'td_label' => 'Date'],
            (object) ['data' => 'type', 'name' => 'type', 'td_label' => 'Income/Expense', 'orderable' => false, 'searchable' => false],
            (object) ['data' => 'details', 'name' => 'details', 'td_label' => 'Details', 'orderable' => false, 'searchable' => false],
            (object) ['data' => 'bank', 'name' => 'bank', 'td_label' => 'Bank', 'orderable' => false, 'searchable' => false],
            (object) ['data' => 'amount', 'name' => 'amount', 'td_label' => 'Amount', 'className' => 'text-end', 'orderable' => false, 'searchable' => false],
        ];
        View::share('columns', $columns);

        if ($request->ajax()) {
            $bankNames = BankMaster::query()
                ->pluck('bank_name')
                ->filter()
                ->unique()
                ->values()
                ->all();

            if (empty($bankNames)) {
                return DataTables::of(collect())->make(true);
            }

            // 1) Keep previous: fees collected via Bank Master mode
            $feeRows = FeesCollection::query()
                ->with(['admission', 'course', 'batch', 'registration.batch'])
                ->where('status', 'active')
                ->whereIn('mode', $bankNames)
                ->whereHas('registration', function ($q) {
                    $q->whereNotIn('status', ['Cancel', 'cancel']);
                })
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get()
                ->map(function ($row) {
                    $admission = $row->admission;
                    if ($admission) {
                        $name = trim(($admission->first_name ?? '') . ' ' . ($admission->last_name ?? '') . ' ' . ($admission->father_name ?? ''));
                    } else {
                        $name = trim((string) ($row->student_name ?? ''));
                    }

                    $course = trim((string) ($row->course->course_name ?? ''));
                    $batch = trim((string) (
                        $row->batch->batch_name
                        ?? $row->registration->batch->batch_name
                        ?? ''
                    ));
                    $courseLabel = ($course !== '' && $batch !== '')
                        ? ($course . ' ' . $batch)
                        : ($course !== '' ? $course : $batch);

                    if ($name !== '' && $courseLabel !== '') {
                        $details = $name . ' - ' . $courseLabel;
                    } else {
                        $details = $name !== '' ? $name : ($courseLabel !== '' ? $courseLabel : '-');
                    }

                    return (object) [
                        'sort_date' => $row->date ? Carbon::parse($row->date)->format('Y-m-d') : '',
                        'date' => $row->date ? Carbon::parse($row->date)->format('d-m-Y') : '-',
                        'type' => 'income',
                        'details' => $details,
                        'bank' => $row->mode ?: '-',
                        'amount' => '₹ ' . number_format((float) $row->fees, 2),
                        'amount_raw' => (float) $row->fees,
                    ];
                });

            // 2) Auto bank contra rows: t_details = Bank Name (legacy also "(Bank Name)")
            $bankDetailLabels = $this->bankContraDetailVariants($bankNames);

            $txnRows = TblTransaction::query()
                ->whereIn('t_details', $bankDetailLabels ?: ['__none__'])
                ->where('t_date', '>', '1970-01-01')
                ->orderByDesc('t_date')
                ->orderByDesc('t_id')
                ->get()
                ->map(function ($transaction) use ($bankNames) {
                    $details = trim((string) ($transaction->t_details ?? ''));
                    $bank = $this->parseBankFromDetail($details, $bankNames) ?: '-';

                    return (object) [
                        'sort_date' => $transaction->t_date ? Carbon::parse($transaction->t_date)->format('Y-m-d') : '',
                        'date' => $transaction->t_date ? Carbon::parse($transaction->t_date)->format('d-m-Y') : '-',
                        'type' => strtolower((string) ($transaction->t_type ?? '')) ?: '-',
                        'details' => $details !== '' ? $details : '-',
                        'bank' => $bank,
                        'amount' => '₹ ' . number_format((float) $transaction->t_amount, 2),
                        'amount_raw' => (float) $transaction->t_amount,
                    ];
                });

            $rows = $feeRows->concat($txnRows)
                ->sortByDesc(function ($row) {
                    return $row->sort_date . '|' . number_format((float) $row->amount_raw, 2, '.', '');
                })
                ->values();

            return DataTables::of($rows)
                ->make(true);
        }

        return view($modules['folder_path'] . '.bank-transaction', compact('modules'));
    }

    private function page(string $title, string $route, string $permission)
    {
        if (!Helper::directCan($permission)) {
            abort(403, 'User does not have the right permissions.');
        }

        $modules = [
            'title' => $title,
            'folder_path' => 'software.module.account',
            'route' => $route,
            'permission_prefix' => $route,
            'permission_list' => true,
        ];

        View::share('modules', $modules);

        return view($modules['folder_path'] . '.index', compact('modules'));
    }
}
