@php
    $maxRows = max($incomeRows->count() + 1, $expenseRows->count());
@endphp
<div class="table-responsive" id="rojmed-ledger-wrap">
    <table class="table table-bordered mb-0 rojmed-ledger">
        <thead>
            <tr class="text-center">
                <th colspan="2" class="bg-label-success">Income</th>
                <th colspan="2" class="bg-label-danger">Expense</th>
            </tr>
            <tr>
                <th style="width: 15%;">Amount</th>
                <th style="width: 35%;">Details</th>
                <th style="width: 15%;">Amount</th>
                <th style="width: 35%;">Details</th>
            </tr>
        </thead>
        <tbody>
            @for ($i = 0; $i < $maxRows; $i++)
                @php
                    if ($i === 0) {
                        $incAmount = $previousBalance;
                        $incDetails = 'Balance';
                        $incIsBalance = true;
                        $incTxnId = null;
                        $incRowType = null;
                    } else {
                        $incRow = $incomeRows->get($i - 1);
                        $incAmount = $incRow->amount ?? null;
                        $incDetails = $incRow->details ?? null;
                        $incIsBalance = false;
                        $incTxnId = $incRow->transaction_id ?? null;
                        $incRowType = $incRow->row_type ?? null;
                    }

                    $expRow = $expenseRows->get($i);
                    $expAmount = $expRow->amount ?? null;
                    $expDetails = $expRow->details ?? null;
                    $expTxnId = $expRow->transaction_id ?? null;
                @endphp
                <tr>
                    <td>{{ $incAmount !== null ? number_format((float) $incAmount, 0, '.', '') : '' }}</td>
                    <td>
                        @if ($incDetails)
                            @if ($incIsBalance)
                                <span class="text-primary">{{ $incDetails }}</span>
                            @elseif ($incTxnId)
                                <a href="{{ route('view-transaction.edit', ['id' => $incTxnId]) }}"
                                    class="text-primary text-decoration-none">{{ $incDetails }}</a>
                            @elseif ($incRowType === 'fee')
                                <a href="{{ route('rojmed.details', ['date' => $filterDate, 'type' => 'income']) }}"
                                    class="text-primary text-decoration-none">{{ $incDetails }}</a>
                            @else
                                <span class="text-primary">{{ $incDetails }}</span>
                            @endif
                        @endif
                    </td>
                    <td>{{ $expAmount !== null ? number_format((float) $expAmount, 0, '.', '') : '' }}</td>
                    <td>
                        @if ($expDetails)
                            @if ($expTxnId)
                                <a href="{{ route('view-transaction.edit', ['id' => $expTxnId]) }}"
                                    class="text-primary text-decoration-none">{{ $expDetails }}</a>
                            @else
                                <span class="text-primary">{{ $expDetails }}</span>
                            @endif
                        @endif
                    </td>
                </tr>
            @endfor

            <tr>
                <td></td>
                <td></td>
                <td style="background-color: #f2f2f2;">{{ number_format((float) $currentBalance, 0, '.', '') }}</td>
                <td style="background-color: #f2f2f2;">
                    <span class="text-primary">Balance</span>
                </td>
            </tr>

            <tr class="fw-bold">
                <td>{{ number_format((float) $incomeSideTotal, 0, '.', '') }}</td>
                <td>Total</td>
                <td>{{ number_format((float) $expenseSideTotal, 0, '.', '') }}</td>
                <td>Total</td>
            </tr>
        </tbody>
    </table>
</div>
