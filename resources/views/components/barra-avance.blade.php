@props(['progreso'])

{{-- Validadas sobre el total. Decorativa: la cifra va siempre escrita al lado. --}}
<div aria-hidden="true" {{ $attributes->merge(['class' => 'h-2 bg-gray-200 rounded-full overflow-hidden']) }}>
    <div class="h-full bg-green-500 rounded-full"
         style="width: {{ $progreso['total'] > 0 ? round($progreso['hechas'] / $progreso['total'] * 100) : 0 }}%"></div>
</div>
