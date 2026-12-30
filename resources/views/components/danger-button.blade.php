<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn bg-hore-600 text-white hover:bg-hore-700']) }}>
    {{ $slot }}
</button>
