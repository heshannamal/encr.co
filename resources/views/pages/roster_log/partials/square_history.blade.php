<div class="rh-meta">
    <span><strong>Size:</strong> {{ $sizeName !== '' ? $sizeName : '-' }}</span>
    <span><strong>Current Value:</strong> {{ ($currentValue !== null && $currentValue !== '') ? $currentValue : '-' }}</span>
</div>

@if($audits->isEmpty())
<p class="text-muted mb-0">No history found for this square.</p>
@else
<div class="rh-wrap">
    <table class="rh-table">
        <thead>
            <tr>
                <th>Date &amp; time</th>
                <th>User</th>
                <th>Event</th>
                <th>Previous Value</th>
                <th>New Value</th>
            </tr>
        </thead>
        <tbody>
            @foreach($audits as $audit)
            @php
            $oldValues = $audit->old_values ?? [];
            $newValues = $audit->new_values ?? [];
            if (is_string($oldValues)) { $oldValues = json_decode($oldValues, true) ?: []; }
            if (is_string($newValues)) { $newValues = json_decode($newValues, true) ?: []; }

            $oldVal = array_key_exists($field, $oldValues) ? $oldValues[$field] : null;
            $newVal = array_key_exists($field, $newValues) ? $newValues[$field] : null;

            $user = $audit->user ?? null;
            $userName = 'System';
            if ($user) {
            $userName = $user->name
            ?? trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''))
            ?: ($user->email ?? (class_basename($audit->user_type ?? 'User') . ' #' . $audit->user_id));
            } elseif (!empty($audit->user_id)) {
            $userName = class_basename($audit->user_type ?? 'User') . ' #' . $audit->user_id;
            }

            $initials = '';
            foreach (preg_split('/\s+/', trim((string) $userName)) as $p) {
            if ($p !== '' && mb_strlen($initials) < 2) {
                $initials .=mb_strtoupper(mb_substr($p, 0, 1));
                }
                }
                if ($initials==='' ) { $initials='U' ; }

                $dt=$audit->created_at ? \Carbon\Carbon::parse($audit->created_at) : null;
                $dateStr = $dt ? $dt->format('d/m/Y') : '-';
                $timeStr = $dt ? $dt->format('H:i') : '';

                $oldEmpty = ($oldVal === null || $oldVal === '');
                $newEmpty = ($newVal === null || $newVal === '');
                if ($oldEmpty && !$newEmpty) { $label = 'Added'; $cls = 'is-added'; }
                elseif (!$oldEmpty && $newEmpty) { $label = 'Removed'; $cls = 'is-removed'; }
                else { $label = 'Changed'; $cls = 'is-changed'; }

                $fmt = fn ($v) => ($v === null || $v === '') ? '-' : $v;
                @endphp
                <tr>
                    <td data-label="Date & time">
                        <div class="rh-date">{{ $dateStr }}</div>
                        <div class="rh-time">{{ $timeStr }}</div>
                    </td>
                    <td data-label="User">
                        <div class="rh-user">
                            <span class="rh-avatar">{{ $initials }}</span>
                            <span class="rh-name">{{ $userName }}</span>
                        </div>
                    </td>
                    <td data-label="Event">
                        <span class="rh-pill {{ $cls }}">{{ $label }}</span>
                    </td>
                    <td data-label="Previous" class="rh-val">{{ $fmt($oldVal) }}</td>
                    <td data-label="New" class="rh-val">{{ $fmt($newVal) }}</td>
                </tr>
                @endforeach
        </tbody>
    </table>
</div>
@endif