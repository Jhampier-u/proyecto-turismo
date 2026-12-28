<div>
    <label class="flex items-start gap-3 text-sm text-gray-700">
        <input type="checkbox" name="terminos" value="1" required @checked(old('terminos')) class="mt-0.5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
        <span>Acepto los <a href="{{ route('terminos') }}" target="_blank" class="text-indigo-700 underline">términos de uso</a>
            y la <a href="{{ route('privacidad') }}" target="_blank" class="text-indigo-700 underline">política de privacidad</a>.</span>
    </label>
    <x-input-error :messages="$errors->get('terminos')" class="mt-2" />
</div>
