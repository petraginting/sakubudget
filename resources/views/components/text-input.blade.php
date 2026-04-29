@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge([
    'class' => 'border border-gray-300 bg-white text-gray-800 rounded-full py-3 px-6 shadow-sm focus:border-[#2b95b1] focus:ring-[#2b95b1]'
]) }}>