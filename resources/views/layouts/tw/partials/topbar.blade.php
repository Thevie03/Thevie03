@php
    $u = auth()->user();
    $role = $u->isSuperAdmin() ? 'Super administrateur' : ($u->isOwner() ? 'Administrateur' : 'Employé');
    $initiales = collect(explode(' ', trim($u->name)))->filter()->take(2)->map(fn ($m) => mb_strtoupper(mb_substr($m, 0, 1)))->implode('');
    // Inutile d'afficher « Nouvelle vente » quand on est déjà sur le point de vente
    $peutVendre = !$u->isSuperAdmin() && $u->canAccessSidebarItem('point_vente') && !request()->routeIs('ventes.pos');
    $routeNotifications = $u->isSuperAdmin() ? 'admin.notifications.index' : 'notifications.index';
@endphp
<header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/85 px-4 backdrop-blur sm:px-6 lg:px-8">
    <button type="button" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" x-on:click="sidebar = true" aria-label="Ouvrir le menu">
        <i data-lucide="menu" class="h-5 w-5"></i>
    </button>

    {{-- Fil d'Ariane --}}
    <nav class="flex min-w-0 items-center gap-2 text-sm">
        <span class="hidden text-slate-500 sm:inline">{{ $u->isSuperAdmin() ? 'Administration' : 'Ma boutique' }}</span>
        <i data-lucide="chevron-right" class="hidden h-4 w-4 text-slate-300 sm:inline"></i>
        <span class="truncate font-medium text-slate-900">@yield('title', 'Tableau de bord')</span>
    </nav>

    <div class="ml-auto flex items-center gap-2">
        @if ($peutVendre)
            <x-ui.button :href="route('ventes.pos')" icon="plus" class="hidden sm:inline-flex">Nouvelle vente</x-ui.button>
            <a href="{{ route('ventes.pos') }}" class="grid h-10 w-10 place-items-center rounded-xl bg-primary-600 text-white sm:hidden" aria-label="Nouvelle vente">
                <i data-lucide="plus" class="h-5 w-5"></i>
            </a>
        @endif

        {{-- Notifications --}}
        <x-ui.dropdown width="w-80">
            <x-slot:trigger>
                <button type="button" class="relative grid h-10 w-10 place-items-center rounded-xl text-slate-500 hover:bg-slate-100" aria-label="Notifications">
                    <i data-lucide="bell" class="h-5 w-5"></i>
                    @if (($notificationCount ?? 0) > 0)
                        <span data-notification-count="{{ $notificationCount }}" class="absolute -right-0.5 -top-0.5 min-w-[1.125rem] rounded-full bg-red-500 px-1 text-center font-mono text-[10px] font-semibold leading-[1.125rem] text-white ring-2 ring-white">{{ $notificationCount > 99 ? '99+' : $notificationCount }}</span>
                    @endif
                </button>
            </x-slot:trigger>
            <x-slot:content>
                <p class="px-3 py-2 text-xs font-semibold uppercase tracking-wider text-slate-500">Notifications</p>
                @forelse (($notifications ?? collect())->take(5) as $notification)
                    {{-- La page de la notification la marque comme lue (et renvoie vers le ticket pour le support) --}}
                    <a href="{{ route($u->isSuperAdmin() ? 'admin.notifications.show' : 'notifications.show', $notification) }}"
                        @class(['block rounded-xl px-3 py-2 hover:bg-slate-50', 'bg-primary-50/50' => !$notification->lue])>
                        <span @class(['block truncate text-sm text-slate-900', 'font-semibold' => !$notification->lue, 'font-medium' => $notification->lue]) title="{{ $notification->titre }}">{{ $notification->titre }}</span>
                        <span class="block text-xs text-slate-500">{{ optional($notification->created_at)->diffForHumans() }}</span>
                    </a>
                @empty
                    <p class="px-3 py-4 text-center text-sm text-slate-500">Aucune notification</p>
                @endforelse
                <a href="{{ route($routeNotifications) }}" class="mt-1 block rounded-xl px-3 py-2 text-center text-sm font-semibold text-primary-600 hover:bg-primary-50">Tout voir</a>
            </x-slot:content>
        </x-ui.dropdown>

        {{-- Utilisateur --}}
        <x-ui.dropdown width="w-56">
            <x-slot:trigger>
                <button type="button" class="flex items-center gap-2 rounded-xl p-1 pr-2 hover:bg-slate-100">
                    <span class="grid h-8 w-8 place-items-center rounded-full bg-primary-100 text-xs font-bold text-primary-700">{{ $initiales }}</span>
                    <span class="hidden text-left md:block">
                        <span class="block max-w-[10rem] truncate text-sm font-semibold leading-tight text-slate-900">{{ $u->name }}</span>
                        <span class="block text-xs leading-tight text-slate-500">{{ $role }}</span>
                    </span>
                    <i data-lucide="chevron-down" class="hidden h-4 w-4 text-slate-400 md:block"></i>
                </button>
            </x-slot:trigger>
            <x-slot:content>
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">
                    <i data-lucide="user" class="h-4 w-4 text-slate-400"></i>Mon profil
                </a>
                {{-- Installation de l'application (PWA) --}}
                <div x-data="{ peut: window.pwa?.peutInstaller ?? false, ios: (window.pwa?.estIOS && !window.pwa?.estInstallee) ?? false }"
                    x-on:pwa-changement.window="peut = window.pwa.peutInstaller; ios = window.pwa.estIOS && !window.pwa.estInstallee">
                    <button type="button" x-show="peut" x-cloak x-on:click="window.pwa.installer()" class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">
                        <i data-lucide="download" class="h-4 w-4 text-slate-400"></i>Installer l'application
                    </button>
                    <p x-show="ios" x-cloak class="flex items-start gap-2 px-3 py-2 text-xs text-slate-500">
                        <i data-lucide="smartphone" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400"></i>Sur iPhone : Partager → Sur l'écran d'accueil
                    </p>
                </div>
                <form method="POST" action="{{ route('logout') }}" data-deconnexion>
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-sm text-red-600 hover:bg-red-50">
                        <i data-lucide="log-out" class="h-4 w-4"></i>Déconnexion
                    </button>
                </form>
            </x-slot:content>
        </x-ui.dropdown>
    </div>
</header>
