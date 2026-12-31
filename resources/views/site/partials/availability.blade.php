@php
    use Carbon\CarbonImmutable;
    $chosen = CarbonImmutable::parse($date);
    $month = $chosen->startOfMonth();
    // The first open day of each month that has any, for moving between months.
    $months = [];
    foreach (array_keys($slots) as $day) {
        $months[substr($day, 0, 7)] ??= $day;
    }
    $keys = array_keys($months);
    $at = array_search($month->format('Y-m'), $keys);
@endphp
<div class="availability">
    <div class="month-bar">
        @if($at > 0)<a data-step href="{{ $to($months[$keys[$at - 1]]) }}" aria-label="Previous month">‹</a>@else<span></span>@endif
        <strong>{{ $month->format('F Y') }}</strong>
        @if($at < count($keys) - 1)<a data-step href="{{ $to($months[$keys[$at + 1]]) }}" aria-label="Next month">›</a>@else<span></span>@endif
    </div>
    <div class="month-grid">
        @foreach(['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'] as $name)<b aria-hidden="true">{{ $name }}</b>@endforeach
        @for($i = 0; $i < $month->dayOfWeek; $i++)<span></span>@endfor
        @for($n = 1; $n <= $month->daysInMonth; $n++)
            @php $day = $month->day($n); $key = $day->toDateString(); @endphp
            @if(isset($slots[$key]))
                <a data-step href="{{ $to($key) }}" aria-label="{{ $day->format('l, F j') }}, available" @if($key === $date) aria-current="date" @endif>{{ $n }}</a>
            @else
                <span>{{ $n }}</span>
            @endif
        @endfor
    </div>
    <p class="month-key">Highlighted days have open times.</p>
</div>
