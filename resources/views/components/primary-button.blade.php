<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn btn-court']) }}>
    {{ $slot }}
</button>
