@php use App\Models\SiteSetting as S; use App\Support\Site; @endphp
<a class="btn {{ $class ?? '' }}" href="{{ Site::bookLink() }}">{{ ($label ?? null) ?: (S::get('booking_label') ?: 'Book a Session') }} @include('site.partials.icon', ['name' => 'arrow'])</a>
