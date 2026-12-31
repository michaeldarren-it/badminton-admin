<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn bg-danger-600 text-black hover:bg-danger-700']) }}>
    {{ $slot }}
</button>
