<x-layouts::app title="User accounts">
    <main class="mx-auto w-full max-w-7xl p-4 md:p-8">
        <div class="mb-6"><h1 class="text-2xl font-semibold">User accounts</h1><p class="mt-1 text-sm text-neutral-500">Add, update, or delete the accounts available in the account switcher. Admin accounts manage school data and accounts; Staff accounts manage school data; User accounts can only view school data.</p></div>
        @if (session('success'))<div class="mb-4 rounded-lg bg-green-50 p-3 text-green-800">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="mb-4 rounded-lg bg-red-50 p-3 text-red-800">{{ $errors->first() }}</div>@endif

        <section class="mb-8 rounded-xl border border-neutral-200 p-5 dark:border-neutral-700">
            <h2 class="mb-4 text-lg font-semibold">Add account</h2>
            <form class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6" method="POST" action="{{ route('users.store') }}">
                @csrf
                <div><label class="mb-1 block text-sm" for="first_name">First name</label><input id="first_name" name="first_name" value="{{ old('first_name') }}" required maxlength="50" class="w-full rounded-lg border-neutral-300 dark:border-neutral-700 dark:bg-neutral-900"></div>
                <div><label class="mb-1 block text-sm" for="last_name">Last name</label><input id="last_name" name="last_name" value="{{ old('last_name') }}" required maxlength="50" class="w-full rounded-lg border-neutral-300 dark:border-neutral-700 dark:bg-neutral-900"></div>
                <div><label class="mb-1 block text-sm" for="username">Username</label><input id="username" name="username" value="{{ old('username') }}" required maxlength="50" class="w-full rounded-lg border-neutral-300 dark:border-neutral-700 dark:bg-neutral-900"></div>
                <div><label class="mb-1 block text-sm" for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" class="w-full rounded-lg border-neutral-300 dark:border-neutral-700 dark:bg-neutral-900"></div>
                <div><label class="mb-1 block text-sm" for="role">Role</label>
                    <select id="role" name="role" class="w-full rounded-lg border-neutral-300 dark:border-neutral-700 dark:bg-neutral-900">
                        @foreach (['User' => 'User (view only)', 'Staff' => 'Staff (manage records)', 'Admin' => 'Admin (records + accounts)'] as $role => $label)<option value="{{ $role }}" @selected(old('role', 'User') === $role)>{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div class="flex items-end"><button class="w-full rounded-lg bg-blue-600 px-4 py-2 font-medium text-white hover:bg-blue-700">Add account</button></div>
            </form>
        </section>

        <form class="mb-4" method="GET">
            <select name="status" class="rounded-lg border-neutral-300 dark:border-neutral-700 dark:bg-neutral-900">
                <option value="">All statuses</option>
                @foreach (['Active', 'Inactive'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>@endforeach
            </select>
            <button class="rounded-lg border px-4 py-2">Filter</button>
        </form>
        <div class="overflow-x-auto rounded-xl border border-neutral-200 dark:border-neutral-700">
            <table class="w-full text-left text-sm">
                <thead class="bg-neutral-50 dark:bg-neutral-800"><tr><th class="px-4 py-3">Account</th><th class="px-4 py-3">Added</th><th class="px-4 py-3">Last used</th><th class="px-4 py-3">Access</th><th class="px-4 py-3">Delete</th></tr></thead>
                <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                    @forelse ($users as $user)
                        <tr>
                            <td class="px-4 py-3"><strong>{{ $user->name }}</strong>@if (auth()->user()?->is($user)) <span class="ml-1 rounded bg-blue-100 px-1.5 py-0.5 text-xs text-blue-800">current</span>@endif<br><span class="text-neutral-500">{{ $user->username }} · {{ $user->email }}</span></td>
                            <td class="px-4 py-3">{{ $user->created_at?->format('Y-m-d') }}</td>
                            <td class="px-4 py-3">{{ $user->last_login?->format('Y-m-d H:i') ?? 'Never' }}</td>
                            <td class="px-4 py-3">
                                <form class="flex flex-wrap items-center gap-2" method="POST" action="{{ route('users.update', $user) }}">
                                    @csrf
                                    @method('PATCH')
                                    <select name="role" aria-label="Role" class="rounded border-neutral-300 text-sm dark:border-neutral-700 dark:bg-neutral-900">
                                        @foreach (['User', 'Staff', 'Admin'] as $role)<option value="{{ $role }}" @selected($user->role === $role)>{{ $role }}</option>@endforeach
                                    </select>
                                    <select name="status" aria-label="Status" class="rounded border-neutral-300 text-sm dark:border-neutral-700 dark:bg-neutral-900">
                                        @foreach (['Active', 'Inactive'] as $status)<option value="{{ $status }}" @selected($user->status === $status)>{{ $status }}</option>@endforeach
                                    </select>
                                    <button class="rounded border px-3 py-1 hover:bg-neutral-100 dark:hover:bg-neutral-800">Save</button>
                                </form>
                            </td>
                            <td class="px-4 py-3">
                                @unless (auth()->user()?->is($user))
                                    <form method="POST" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm('Delete account {{ $user->username }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="text-red-700 hover:underline">Delete</button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td class="px-4 py-8 text-center text-neutral-500" colspan="5">No accounts found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $users->links() }}</div>
    </main>
</x-layouts::app>
