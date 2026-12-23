@props([
    'name' => 'Pengguna',
    'user' => null,
])

@php
    $isUser = $user instanceof \App\Models\User;
    $resolvedName = $isUser && filled($user->name) ? (string) $user->name : (string) $name;
    $photoUrl = $isUser ? $user->profilePhotoUrl() : null;

    $initials = collect(explode(' ', trim($resolvedName)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<span
    {{ $attributes->merge(['class' => 'grid h-10 w-10 shrink-0 place-items-center overflow-hidden rounded-full bg-gradient-to-br from-slate-700 to-slate-900 text-xs font-bold text-white ring-2 ring-white']) }}>
    @if ($photoUrl)
        <img src="{{ $photoUrl }}" alt="{{ $resolvedName }}" class="h-full w-full object-cover">
    @else
        {{ $initials ?: 'P' }}
    @endif
</span>
