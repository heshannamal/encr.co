@if ($audits->isEmpty())
    <p class="text-muted mb-0">No audit history found for {{ $label }}.</p>
@else
    <div class="table-responsive">
        <table class="table table-bordered table-hover table-sm">
            <thead class="thead-light">
                <tr>
                    <th>Date &amp; Time</th>
                    <th>User</th>
                    <th>Event</th>
                    <th>Previous Value</th>
                    <th>New Value</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($audits as $audit)
                    @php
                        $oldValues = $audit->old_values ?? [];
                        $newValues = $audit->new_values ?? [];

                        if (is_string($oldValues)) {
                            $oldValues = json_decode($oldValues, true) ?: [];
                        }
                        if (is_string($newValues)) {
                            $newValues = json_decode($newValues, true) ?: [];
                        }

                        $oldValue = $oldValues[$field] ?? null;
                        $newValue = $newValues[$field] ?? null;

                        $userName = optional($audit->user)->name;
                        if (!$userName && $audit->user) {
                            $userName = trim(
                                ($audit->user->first_name ?? '') . ' ' .
                                ($audit->user->last_name ?? '')
                            );
                        }
                        if (!$userName) {
                            $userName = $audit->user_id
                                ? class_basename($audit->user_type ?? 'User') . ' #' . $audit->user_id
                                : 'System';
                        }

                        $formatValue = function ($value) {
                            if ($value === null || $value === '') {
                                return '-';
                            }

                            return is_scalar($value)
                                ? (string) $value
                                : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        };
                    @endphp
                    <tr>
                        <td style="white-space: nowrap;">
                            {{ optional($audit->created_at)->format('d/m/Y H:i') ?? '-' }}
                        </td>
                        <td>{{ $userName }}</td>
                        <td>{{ ucfirst($audit->event ?? '-') }}</td>
                        <td>{{ $formatValue($oldValue) }}</td>
                        <td>{{ $formatValue($newValue) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif