<div class="hidden space-x-8 sm:-my-px sm:ml-10 sm:flex">
    @if(Route::current()->getName() != 'dashboard')
        <x-jet-nav-link href="{{ route($link) }}" >
            {{ __('REGRESAR') }}
        </x-jet-nav-link>
    @endif
</div>