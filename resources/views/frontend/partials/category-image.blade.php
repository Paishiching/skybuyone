@if($imageUrl)
    <img src="{{ $imageUrl }}" alt="" onerror="this.hidden=true;this.nextElementSibling.removeAttribute('hidden');">
@endif
<svg class="eb-category-placeholder" viewBox="0 0 64 52" fill="currentColor" aria-hidden="true" @if($imageUrl) hidden @endif>
    <path d="M61 9h1a2 2 0 0 1 2 2v37a3 3 0 0 1-3 3H13a3 3 0 0 1-3-3v-1h48a3 3 0 0 0 3-3z"/>
    <path d="M56 4h1a2 2 0 0 1 2 2v37a3 3 0 0 1-3 3H8a3 3 0 0 1-3-3v-1h48a3 3 0 0 0 3-3z"/>
    <path fill-rule="evenodd" d="M3 0h49a3 3 0 0 1 3 3v35a3 3 0 0 1-3 3H3a3 3 0 0 1-3-3V3a3 3 0 0 1 3-3zm1 4v25l13-15 12 13 8-8 14 15V4z"/>
    <circle cx="34" cy="11" r="4.5"/>
</svg>
