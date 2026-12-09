@props(['padding' => 'p-5 sm:p-6'])

<section {{ $attributes->class('card ' . $padding) }}>
    {{ $slot }}
</section>
