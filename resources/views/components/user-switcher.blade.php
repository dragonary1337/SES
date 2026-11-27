@php($currentUser = auth()->user())
<div {{ $attributes->class(['rounded-lg border border-zinc-200 p-3 text-sm dark:border-zinc-700']) }} data-test="user-switcher">
    <p class="text-xs font-medium uppercase tracking-wide text-zinc-500">{{ __('Using SES as') }}</p>
    @if ($currentUser)
        <p class="mt-1 truncate font-semibold">{{ $currentUser->name }}</p>
        <p class="mb-2 text-xs {{ $currentUser->canManageRecords() ? 'text-blue-600 dark:text-blue-400' : 'text-zinc-500' }}">
            {{ __($currentUser->accessLabel()) }}
        </p>
    @else
        <p class="mb-2 mt-1 text-xs text-zinc-500">{{ __('No active accounts. Run php artisan migrate:fresh --seed.') }}</p>
    @endif

    @if ($switchableUsers->isNotEmpty())
        <form method="POST" action="{{ route('switch-user') }}">
            @csrf
            <label class="sr-only" for="switch-user-{{ $attributes->get('id', 'menu') }}">{{ __('Switch account') }}</label>
            <select id="switch-user-{{ $attributes->get('id', 'menu') }}" name="user_id" onchange="this.form.submit()"
                class="w-full rounded-md border-zinc-300 bg-white text-sm dark:border-zinc-600 dark:bg-zinc-800">
                @foreach ($switchableUsers as $switchableUser)
                    <option value="{{ $switchableUser->id }}" @selected($currentUser?->is($switchableUser))>
                        {{ $switchableUser->name }} ({{ $switchableUser->role }})
                    </option>
                @endforeach
            </select>
            <noscript><button class="mt-2 w-full rounded-md border px-3 py-1">{{ __('Switch') }}</button></noscript>
        </form>
    @endif
</div>
