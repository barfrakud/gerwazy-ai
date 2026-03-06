<button {{ $attributes->merge(['type' => 'button', 'class' => 'btn-muted btn-md']) }}>
    {{ $slot }}
</button>
