@php use App\Models\SiteSetting as S; @endphp
<section class="closing" aria-labelledby="closing-title">
    <div class="wrap closing-copy">
        <h2 id="closing-title">{{ str_replace(' —', "\u{00A0}—", S::get('closing_title')) }}</h2>
        <p>{{ S::get('closing_text') }}</p>
        @include('site.partials.book')
    </div>
    @include('site.partials.art', ['name' => 'ridges'])
</section>
