@props(['barras', 'numeradas' => false])

<ul {{ $attributes->merge(['class' => 'space-y-3']) }}>
    @foreach($barras as $barra)
        <li>
            <div class="flex justify-between gap-4 text-sm">
                <span class="text-gray-700">@if($numeradas)<span class="text-gray-500 tabular-nums">{{ $loop->iteration }}.</span> @endif{{ $barra['nombre'] }}</span>
                <span class="font-semibold text-gray-900 tabular-nums whitespace-nowrap">{{ $barra['texto'] }}</span>
            </div>
            <div class="mt-1 h-2 bg-gray-100 rounded-full overflow-hidden" aria-hidden="true">
                <div class="h-full bg-indigo-500 rounded-full" style="width: {{ round(min(1, max(0, $barra['proporcion'])) * 100, 1) }}%"></div>
            </div>
        </li>
    @endforeach
</ul>
