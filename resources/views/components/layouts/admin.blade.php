@props(['title' => null, 'subtitle' => null, 'actions' => null, 'wide' => false])
@php($groups = collect(\App\Support\Navigation::admin())->groupBy('group'))
@php($me = auth()->user())
@php($role = \App\Support\Navigation::currentRole())
<x-layouts.base :title="$title" :noindex="true">
    <div class="admin-ui flex flex-1" x-data="{ open: false }" x-on:keydown.escape.window="open = false">
        <aside class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-line bg-surface transition-transform lg:sticky lg:top-0 lg:h-dvh lg:shrink-0 lg:translate-x-0" :class="open && '!translate-x-0'">
            <div class="flex h-16 shrink-0 items-center justify-between border-b border-line px-5">
                <a href="{{ url('/yonetim') }}" class="block"><x-ui.logo /></a>
                <button type="button" class="grid size-9 place-items-center rounded-md text-muted hover:bg-paper hover:text-ink lg:hidden" x-on:click="open = false" aria-label="{{ __('Menüyü kapat') }}"><x-layouts.icon name="x" class="size-5" /></button>
            </div>
            <nav aria-label="{{ __('Yönetim menüsü') }}" class="flex-1 space-y-6 overflow-y-auto px-3 py-5 [scrollbar-color:var(--color-line)_transparent] [scrollbar-width:thin]">
                @foreach ($groups as $group => $items)
                    <div>
                        <p class="px-3 pb-2 text-[0.7rem] font-semibold uppercase tracking-[0.08em] text-muted/80">{{ $group }}</p>
                        <ul class="space-y-0.5">
                            @foreach ($items as $item)
                                @php($active = \App\Support\Navigation::isActive($item['match'], $item['except'] ?? null))
                                <li>
                                    <a href="{{ url($item['url']) }}" @if ($active) aria-current="page" @endif @class([
                                        'group relative flex h-9 items-center gap-3 rounded-md px-3 text-sm transition-colors',
                                        'bg-brand-50 font-semibold text-brand' => $active,
                                        'text-ink/80 hover:bg-paper hover:text-ink' => ! $active,
                                    ])>
                                        @if ($active)<span class="absolute inset-y-1.5 left-0 w-[3px] rounded-r bg-brand" aria-hidden="true"></span>@endif
                                        <x-layouts.icon :name="$item['icon'] ?? 'file'" :class="'size-[18px] shrink-0 '.($active ? 'text-brand' : 'text-muted group-hover:text-ink')" />
                                        <span class="truncate">{{ $item['label'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>
            @if ($me)
                <div class="shrink-0 border-t border-line p-3">
                    <div class="flex items-center gap-3 rounded-md px-2 py-2">
                        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-brand-100 text-sm font-semibold text-brand-700" aria-hidden="true">{{ mb_strtoupper(mb_substr($me->name, 0, 1)) }}</span>
                        <span class="min-w-0 flex-1 leading-tight">
                            <span class="block truncate text-sm font-medium">{{ $me->name }}</span>
                            @if ($role)<span class="block truncate text-xs text-muted">{{ $role->label() }}</span>@endif
                        </span>
                        <form method="POST" action="{{ url('/cikis') }}">@csrf
                            <button class="grid size-9 place-items-center rounded-md text-muted hover:bg-paper hover:text-ink" aria-label="{{ __('Çıkış') }}" title="{{ __('Çıkış') }}"><x-layouts.icon name="logout" class="size-[18px]" /></button>
                        </form>
                    </div>
                </div>
            @endif
        </aside>
        <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-ink/40 lg:hidden" x-on:click="open = false"></div>
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 flex h-16 shrink-0 items-center gap-3 border-b border-line bg-surface/90 px-4 backdrop-blur lg:px-8">
                <button type="button" class="-ml-1 grid size-10 place-items-center rounded-md hover:bg-paper lg:hidden" x-on:click="open = true" aria-label="{{ __('Menü') }}"><x-layouts.icon name="menu" /></button>
                <div class="min-w-0 flex-1">
                    <h1 class="truncate text-[1.05rem] font-semibold lg:text-lg">{{ $title }}</h1>
                    @if ($subtitle)<p class="hidden truncate text-xs text-muted sm:block">{{ $subtitle }}</p>@endif
                </div>
                @if ($actions)<div class="flex shrink-0 items-center gap-2">{{ $actions }}</div>@endif
                @if (app()->isDownForMaintenance())
                    <a href="{{ auth()->user()?->hasRole('yonetici') ? route('admin.settings').'#bakim' : '#' }}" class="inline-flex h-7 shrink-0 items-center gap-1.5 rounded-md bg-warning-50 px-2 text-xs font-medium text-warning" title="{{ __('Bakım modu açık') }}"><span class="size-1.5 rounded-full bg-warning"></span><span class="hidden sm:inline">{{ __('Bakım modu açık') }}</span><span class="sm:hidden">{{ __('Bakım') }}</span></a>
                @endif
                <a href="{{ url('/') }}" target="_blank" rel="noopener" class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-md border border-line px-3 text-sm text-muted hover:border-line-strong hover:text-ink" title="{{ __('Siteyi gör') }}"><x-layouts.icon name="external" class="size-4" /><span class="hidden sm:inline">{{ __('Siteyi gör') }}</span></a>
            </header>
            <main id="icerik" class="min-w-0 flex-1 px-4 py-6 lg:px-8 lg:py-8">
                <div @class(['mx-auto w-full', 'max-w-6xl' => ! $wide])>{{ $slot }}</div>
            </main>
        </div>
    </div>
</x-layouts.base>
