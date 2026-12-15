@props(['product', 'classPrefix' => 'chat-product'])

@php($pimgUrl = $product->primaryImageUrl(asset('images/drvn-logo.png')))
<a href="{{ route('user.products.show', $product->id) }}" class="{{ $classPrefix }}" target="_blank">
    <img src="{{ $pimgUrl }}" alt="{{ $product->title }}" class="{{ $classPrefix }}__img">
    <div class="{{ $classPrefix }}__body">
        <div class="{{ $classPrefix }}__label"><i class="fas fa-tag"></i> Product</div>
        <div class="{{ $classPrefix }}__title">{{ $product->title }}</div>
        <div class="{{ $classPrefix }}__price">Rp {{ number_format((int) $product->price, 0, ',', '.') }}</div>
    </div>
</a>
