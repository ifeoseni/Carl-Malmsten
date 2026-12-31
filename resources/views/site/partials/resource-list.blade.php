<ul class="entry-list">
    @foreach($items as $item)
        <li>
            <a href="{{ $item->url() }}">
                @if($picture = $item->picture())<img class="entry-picture" src="{{ $picture['url'] }}" width="800" height="600" alt="" loading="lazy" decoding="async">@endif
                <span class="entry-title">{{ $item->title }}</span>
                @if($item->summary)<span class="entry-summary">{{ $item->summary }}</span>@endif
            </a>
        </li>
    @endforeach
</ul>
