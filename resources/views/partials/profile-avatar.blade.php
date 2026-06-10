@props([
    'user',
    'fallback' => 'initials',
])

@if ($user?->profile_photo_url)
    <img src="{{ $user->profile_photo_url }}" alt="Foto profil {{ $user->name }}">
@elseif ($fallback === 'icon')
    <svg class="icon"><use href="#icon-profile"></use></svg>
@else
    {{ $user?->initials() }}
@endif
