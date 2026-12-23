<button type="button" data-hc-toggle x-on:click="toggle()" aria-label="{{ __('messages.home.carousel_pause') }}" :aria-label="playing ? @js(__('messages.home.carousel_pause')) : @js(__('messages.home.carousel_play'))" class="hc-button">
    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 18 18" fill="currentColor">
        <path d="M4 3h3.5v12H4zM10.5 3H14v12h-3.5z" :d="playing ? 'M4 3h3.5v12H4zM10.5 3H14v12h-3.5z' : 'M5 2.5v13L15.5 9z'"></path>
    </svg>
</button>
