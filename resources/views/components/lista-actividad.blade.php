@props(['actividad'])

<ul class="divide-y divide-gray-200">
    @foreach($actividad as $hecho)
        <li class="py-3 flex items-start gap-3">
            <x-avatar :user="$hecho->user" tamano="pequeno" />
            <div class="min-w-0">
                <p class="text-base text-gray-900 [overflow-wrap:anywhere]">{{ $hecho->user?->name ?? 'Cuenta eliminada' }} {{ $hecho->verbo() }} {{ $hecho->nombre }}</p>
                <p class="text-sm text-gray-600">
                    <a href="{{ route('operativo.zona.panel', $hecho->zona_id) }}" class="hover:underline">{{ $hecho->zona->nombre }}</a>,
                    <span title="{{ $hecho->created_at->timezone(config('turismo.zona_horaria'))->format('d/m/Y H:i') }}">{{ $hecho->created_at->diffForHumans() }}</span>
                </p>
            </div>
        </li>
    @endforeach
</ul>
