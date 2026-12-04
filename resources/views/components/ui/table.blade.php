{{-- relative : les éléments positionnés (ex. sr-only) restent dans le cadre défilant au lieu d'élargir la page --}}
<div {{ $attributes->merge(['class' => 'relative overflow-x-auto rounded-2xl border border-slate-200 bg-white']) }}>
    <table class="min-w-full divide-y divide-slate-100 text-sm [&_td]:px-4 [&_td]:py-3.5 [&_td]:align-middle [&_th]:whitespace-nowrap [&_th]:px-4 [&_th]:py-3 [&_th]:text-left [&_th]:text-[11px] [&_th]:font-semibold [&_th]:uppercase [&_th]:tracking-wider [&_th]:text-slate-500">
        @isset($head)
            <thead class="bg-slate-50/80"><tr>{{ $head }}</tr></thead>
        @endisset
        <tbody class="divide-y divide-slate-100 text-slate-700">{{ $slot }}</tbody>
    </table>
</div>
