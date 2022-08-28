<div class="hidden space-x-8 sm:-my-px sm:ml-10 sm:flex">
    <x-jet-nav-link href="{{ route($link) }}" :active="request()->routeIs($link)">
        {{ __('REGRESAR') }}
    </x-jet-nav-link>
</div>