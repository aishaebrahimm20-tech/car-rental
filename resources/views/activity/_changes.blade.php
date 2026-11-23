{{-- قائمة التعديلات: الحقل: القديم ← الجديد --}}
@if ($log->changes)
    <ul class="list-unstyled small mb-0 mt-1">
        @foreach ($log->changes as $field => $change)
            <li>
                <span class="text-muted">{{ $field }}:</span>
                @if ($change['old'] !== null)
                    <del class="text-danger">{{ $change['old'] }}</del> ←
                @endif
                <span class="text-success fw-semibold">{{ $change['new'] ?? '—' }}</span>
            </li>
        @endforeach
    </ul>
@endif
