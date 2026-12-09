<input type="hidden" name="date" id="denomination_date" value="{{ $filterDate }}">

<div class="table-responsive">
    <table class="table table-bordered table-striped align-middle mb-0" id="cashDenominationTable">
        <thead class="table-light">
            <tr>
                <th>Rs. Note</th>
                <th>Total Note</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($noteDenominations as $index => $note)
                @php
                    $saved = $savedDenominations[$note] ?? null;
                    $count = $saved->note_count ?? '';
                    $rowTotal = ($count !== '' && $count !== null) ? ((int) $note * (int) $count) : '';
                @endphp
                <tr class="denomination-row">
                    <td>
                        <input type="hidden" name="notes[{{ $index }}][note_value]" value="{{ $note }}">
                        <input type="number" class="form-control note-value" min="0" step="1"
                            value="{{ $note }}" readonly tabindex="-1">
                    </td>
                    <td>
                        <input type="number" name="notes[{{ $index }}][note_count]"
                            class="form-control note-count" min="0" step="1"
                            value="{{ $count }}" placeholder="0">
                    </td>
                    <td>
                        <input type="text" class="form-control note-total"
                            value="{{ $rowTotal !== '' ? $rowTotal : '' }}" readonly tabindex="-1" placeholder="0">
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<div class="d-flex justify-content-end align-items-end gap-3 mt-3 flex-wrap">
    <div style="min-width: 220px;">
        <label class="form-label fw-semibold mb-1" for="denominationGrandTotal">Grand Total</label>
        <input type="text" class="form-control fw-bold" id="denominationGrandTotal" value="0" readonly tabindex="-1">
    </div>
    <button type="submit" class="btn btn-primary">Save</button>
</div>
