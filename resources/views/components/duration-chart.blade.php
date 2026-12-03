@if ($runs->isEmpty())
    <span class="meta">No runs yet</span>
@else
    <figure class="chart">
        <svg width="{{ $width }}" height="{{ $height }}" viewBox="0 0 {{ $width }} {{ $height }}" role="img" aria-label="Recent run durations, failures in red">
            @foreach ($bars as $bar)
                <rect class="{{ $bar['class'] }}" x="{{ $bar['x'] }}" y="{{ $bar['y'] }}" width="{{ $bar['w'] }}" height="{{ $bar['h'] }}" rx="1.5"><title>{{ $bar['title'] }}</title></rect>
            @endforeach
        </svg>
        @if ($axis)
            <figcaption class="meta">Tallest bar {{ $maxLabel }}. Failed runs are red.</figcaption>
        @endif
    </figure>
@endif
