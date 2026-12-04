@extends('layouts.main')

@section('content')
    <!-- breadcrumb -->
    <div class="container cart-hero">
        <div class="bread-crumb flex-w p-l-25 p-r-15 p-t-30 p-lr-0-lg">
            <a href="{{ route('user.products.index') }}" class="stext-109 cl8 hov-cl1 trans-04">
                Product
                <i class="fa fa-angle-right m-l-9 m-r-10" aria-hidden="true"></i>
            </a>

            <span class="stext-109 cl4">
                Cart
            </span>
        </div>
    </div>
    <section class="bg0 m-t-45 p-b-60">
        <div class="container">
            <div class="row">
                <!-- Cart Items -->
                <div class="col-lg-8 m-b-50">
                    <div class="bor10 p-lr-40 p-t-30 p-b-30 m-lr-0-xl p-lr-15-sm">
                        <!-- Select All Checkbox & Remove Selected Button -->
                        <div class="d-flex align-items-center justify-content-between bor12 p-b-20 mb-3">
                            <div class="d-flex align-items-center">
                                <input type="checkbox"
                                    style="cursor: pointer; accent-color: #4F46E5; transform: scale(1.2);" id="select-all"
                                    class="mr-2" style="transform: scale(1.2);">
                                <label for="select-all" class="stext-102 cl2 m-0">Select All</label>
                            </div>
                            <button class="stext-102 cl2 hov-cl2" id="remove-selected">Remove</button>
                        </div>
                        <style>
                            @media (max-width: 768px) {
                                .cart-item {
                                    display: flex;
                                    flex-wrap: wrap;
                                    margin-bottom: 20px;
                                }

                                /* Gambar Produk */
                                .cart-item-img {
                                    width: 1000px; /* Ukuran gambar */
                                    flex-shrink: 0; /* Gambar tidak akan mengecil */
                                    margin: 0; /* Menghilangkan jarak antara gambar dan info produk */
                                    order: 1; /* Gambar tetap di posisi pertama */
                                }

                                /* Informasi Produk */
                                .cart-item-info {
                                    flex: 1 1 100%; /* Ambil ruang yang tersisa dan pastikan berada di bawah gambar */
                                    margin-bottom: 10px;
                                    order: 2; /* Info produk berada setelah gambar */
                                }

                                .cart-item-info h3 {
                                    margin: 0;
                                    font-weight: bold;
                                }

                                .cart-item-info p {
                                    white-space: wrap; /* Membuat teks tetap dalam satu baris */
                                    overflow: hidden; /* Sembunyikan teks yang melebihi batas */
                                }

                                /* Quantity Selector & Tombol Hapus */
                                .cart-item-actions {
                                    display: flex;
                                    flex-direction: column; /* Menyusun elemen secara vertikal */
                                    order: 3; /* Pastikan actions (quantity dan tombol hapus) berada di bawah informasi produk */
                                    width: 100%;
                                }

                                .cart-item-quantity {
                                    display: flex;
                                    align-items: center;
                                    margin-bottom: 10px; /* Jarak antara quantity dan tombol hapus */
                                    margin-left: 15px;
                                    order: 3;
                                }

                                .cart-item-quantity input.num-product {
                                    width: 50px;
                                    text-align: center;
                                    border: 1px solid #ccc;
                                    margin: 0 5px;
                                }

                                .btn-num-product-down,
                                .btn-num-product-up {
                                    border: 1px solid #ccc;
                                    background-color: #f9f9f9;
                                    padding: 4px;
                                    cursor: pointer;
                                }

                                /* Tombol Hapus */
                                .cart-item-remove {
                                    width: 1000px;
                                    color: red;
                                    cursor: pointer;
                                    font-size: 18px;
                                    margin-left: 10px;
                                    order: 3;
                                }
                            }
                        </style>


                        <!-- Cart Items -->
                        <div class="cart-items">
                            @forelse ($cartItems->sortByDesc('created_at') as $item)
                                @php
                                    $isOutOfStock = $item->product->stock <= 0;
                                    $availableStock = max(0, $item->product->stock);
                                @endphp
                                <div
                                    class="cart-item d-flex align-items-center justify-content-between mb-4 p-3 shadow-sm rounded {{ $isOutOfStock ? 'opacity-50 bg-light' : '' }}">
                                    <!-- Checkbox -->
                                    <div class="cart-item-checkbox">
                                        <input type="checkbox"
                                            style="cursor: pointer; accent-color: #4F46E5; transform: scale(1.2);"
                                            class="item-checkbox" value="{{ $item->id }}"
                                            data-price="{{ $item->product->price }}"
                                            data-stock="{{ $item->product->stock }}"
                                            {{ $isOutOfStock ? 'disabled' : '' }}
                                            style="transform: scale(1.2);">
                                        @if ($isOutOfStock)
                                            <span class="badge bg-danger ms-2" style="font-size: 11px; padding: 4px 8px;">Out of Stock</span>
                                        @endif
                                    </div>
                                    <!-- Product Image -->
                                    <div class="cart-item-img"
                                        style="flex-shrink: 0; margin-right: 15px; margin-left: 30px;">
                                        <img src="{{ asset('storage/products/' . $item->product->image[0]) }}"
                                            alt="{{ $item->product->title }}" class="rounded" width="100">
                                    </div>
                                    <!-- Product Info -->
                                    <div class="cart-item-info flex-grow-1 ml-3" style="flex-grow: 1; margin-left: 0;">
                                        <h6 class="stext-102 cl2" style="font-weight: bold; font-size: 15px;">
                                            {{ $item->product->brand }}
                                        </h6>
                                        <p class="stext-102 cl2 mb-1">{{ $item->product->title }}</p>
                                        <span class="mtext-107 cl2" style="font-size: 15px; font-weight: bold;">
                                            Rp {{ number_format($item->product->price, 0, ',', '.') }}
                                        </span>
                                        <p class="stext-102 cl2 mb-1" style="font-size: 12px;">
                                            Variant: {{ $item->size ?? 'No Size' }}
                                        </p>
                                    </div>

                                    <!-- Quantity Selector -->
                                    <div class="cart-item-quantity d-flex align-items-center">
                                        <div class="btn-num-product-down cl8 hov-btn3 trans-02 flex-c-m {{ $isOutOfStock ? 'disabled' : '' }}">
                                            <i class="fs-16 zmdi zmdi-minus"></i>
                                        </div>
                                        <input class="mtext-104 cl3 txt-center num-product" type="number" name="quantity"
                                            data-item-id="{{ $item->id }}" value="{{ $item->quantity }}" min="1"
                                            max="{{ $availableStock }}"
                                            {{ $isOutOfStock ? 'disabled readonly' : '' }}>
                                        <div class="btn-num-product-up cl8 hov-btn3 trans-02 flex-c-m {{ $isOutOfStock ? 'disabled' : '' }}">
                                            <i class="fs-16 zmdi zmdi-plus"></i>
                                        </div>
                                        @if ($isOutOfStock)
                                            <span class="text-danger ms-2 small">(Stok habis)</span>
                                        @endif
                                    </div>
                                    <!-- Remove Button -->
                                    <div class="cart-item-remove"> 
                                        <form action="{{ route('user.cart.remove', $item->id) }}" method="POST"
                                            data-confirm="Are you sure you want to remove this item?" data-confirm-title="Hapus Item" data-confirm-btn="Ya, hapus">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" aria-label="Hapus item dari keranjang"
                                                style="background-color: transparent; border: none; color: #dc3545; padding: 5px 10px; cursor: pointer; transition: all 0.3s ease; border-radius: 5px;"
                                                onmouseover="this.style.backgroundColor='#dc3545'; this.style.color='white';"
                                                onmouseout="this.style.backgroundColor='transparent'; this.style.color='#dc3545';">
                                                <i class="fa fa-trash-alt" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @empty
                                <div style="text-align:center;padding:48px 16px;color:#6B7280;">
                                    <div style="font-size:44px;color:#D1D5DB;margin-bottom:12px;"><i class="fas fa-shopping-bag"></i></div>
                                    <p style="font-size:16px;font-weight:600;color:#374151;margin:0 0 6px;">Keranjang Anda kosong</p>
                                    <p style="font-size:14px;margin:0 0 16px;">Yuk, temukan produk favorit Anda.</p>
                                    <a href="{{ route('user.products.index') }}" style="display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:12px 24px;border-radius:999px;background:#111827;color:#fff;font-size:14px;font-weight:600;text-decoration:none;transition:background .2s,transform .2s;" onmouseover="this.style.background='#000';this.style.transform='translateY(-1px)';" onmouseout="this.style.background='#111827';this.style.transform='none';">
                                        <i class="zmdi zmdi-shopping-cart"></i> Belanja Sekarang
                                    </a>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Cart Totals -->
                <div class="col-lg-4 m-b-50">
                    <div class="bor10 p-lr-40 p-t-30 p-b-40 m-lr-0-xl p-lr-15-sm">
                        <h4 class="mtext-109 cl2 p-b-30">Cart Totals</h4>

                        <!-- Selected Item Count -->
                        <div class="d-flex justify-content-between bor12 p-b-13 mb-3">
                            <span class="stext-110 cl2">Selected :</span>
                            <span class="mtext-107 cl2" id="selected-items-count">0</span>
                        </div>

                        <!-- Subtotal -->
                        <div class="d-flex justify-content-between bor12 p-b-13 mb-3">
                            <span class="stext-110 cl2">Subtotal :</span>
                            <span class="mtext-107 cl2" id="cart-subtotal">Rp 0</span>
                        </div>

                        <!-- Total -->
                        <div class="d-flex justify-content-between p-t-27 p-b-33">
                            <span class="mtext-101 cl2"><strong>Total :</strong></span>
                            <span class="mtext-110 cl2" id="cart-total" style="font-weight: bold;">Rp 0</span>
                        </div>

                        <!-- Tombol Proceed to Checkout -->
                        <form action="{{ route('user.checkout.index') }}" method="GET" id="checkout-form">
                            @csrf
                            <input type="hidden" name="cartItems" id="cart-items-data">
                            <input type="hidden" name="cartTotal" id="cart-total-data">
                            <button type="submit"
                                class="flex-c-m stext-101 cl0 size-116 bg3 bor14 hov-btn3 p-lr-15 trans-04 pointer">
                                Proceed to Checkout
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const selectAllCheckbox = document.getElementById('select-all');
            const itemCheckboxes = document.querySelectorAll('.item-checkbox');
            const selectedItemsCount = document.getElementById('selected-items-count');
            const cartSubtotal = document.getElementById('cart-subtotal');
            const cartTotal = document.getElementById('cart-total');
            const removeSelectedButton = document.getElementById('remove-selected');
            const checkoutForm = document.getElementById('checkout-form');
            const cartItemsDataInput = document.getElementById('cart-items-data');
            const cartTotalDataInput = document.getElementById('cart-total-data');

            let selectedItems = [];

            // Fungsi untuk menghitung total harga dan jumlah barang yang dipilih
            const updateTotals = () => {
                let totalPrice = 0;
                let selectedQuantity = 0;
                let selectedItems = [];

                itemCheckboxes.forEach(checkbox => {
                    // Cek jika checkbox dicentang
                    if (checkbox.checked) {
                        const quantityInput = document.querySelector(
                            `input[name="quantity"][data-item-id="${checkbox.value}"]`);
                        const quantity = parseInt(quantityInput.value, 10);
                        const itemPrice = parseFloat(checkbox.dataset.price);
                        totalPrice += itemPrice * quantity;
                        selectedQuantity += quantity;
                        selectedItems.push(checkbox.value); // Tambahkan ID produk ke array
                    }
                });

                // Update jumlah selected items dan subtotal
                selectedItemsCount.textContent = selectedQuantity;
                cartSubtotal.textContent = `Rp ${totalPrice.toLocaleString('id-ID')}`;

                // Total = hanya Subtotal (tidak ada biaya pengiriman)
                cartTotal.textContent = `Rp ${totalPrice.toLocaleString('id-ID')}`;

                // Update nilai input hidden yang dikirim ke checkout form
                cartItemsDataInput.value = selectedItems.join(',');
                cartTotalDataInput.value = totalPrice;
            };

            // Event untuk mengubah status semua checkbox berdasarkan *select all*
            selectAllCheckbox.addEventListener('change', () => {
                const isChecked = selectAllCheckbox.checked;
                itemCheckboxes.forEach(checkbox => {
                    // Skip disabled (out of stock) checkboxes
                    if (!checkbox.disabled) {
                        checkbox.checked = isChecked;
                    }
                });
                updateTotals();
            });

            // Event untuk memperbarui status *select all* jika ada perubahan di item checkbox
            itemCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', () => {
                    updateTotals();
                    // Update select-all checkbox state based on enabled checkboxes only
                    const enabledCheckboxes = Array.from(itemCheckboxes).filter(cb => !cb.disabled);
                    const checkedEnabledCheckboxes = enabledCheckboxes.filter(cb => cb.checked);
                    selectAllCheckbox.checked = enabledCheckboxes.length > 0 && 
                        checkedEnabledCheckboxes.length === enabledCheckboxes.length;
                    selectAllCheckbox.indeterminate = checkedEnabledCheckboxes.length > 0 && 
                        checkedEnabledCheckboxes.length < enabledCheckboxes.length;
                });
            });

            // Event untuk form checkout saat disubmit
            checkoutForm.addEventListener('submit', (event) => {
                // Cek apakah ada checkbox yang dicentang
                const isAnyItemChecked = Array.from(itemCheckboxes).some(checkbox => checkbox.checked);

                if (!isAnyItemChecked) {
                    event.preventDefault(); // Batalkan pengiriman form
                    window.tuToast('Pilih item dulu', 'Pilih minimal satu item untuk checkout.', 'warning');
                }
            });

            // Event untuk mengupdate kuantitas menggunakan input manual
            document.querySelectorAll('.num-product').forEach(input => {
                input.addEventListener('change', (event) => {
                    const itemId = event.target.getAttribute('data-item-id');
                    let newQuantity = parseInt(event.target.value, 10);

                    // Validasi input kuantitas agar tidak kurang dari 1
                    if (newQuantity < 1 || isNaN(newQuantity)) {
                        newQuantity = 1;
                    }

                    // Kirim data ke server untuk memperbarui kuantitas
                    fetch(`{{ route('user.cart.update', ':cartId') }}`.replace(':cartId',
                            itemId), {
                            method: 'PUT', // Pastikan menggunakan PUT
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                quantity: newQuantity
                            })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                // Update Cart Totals setelah perubahan kuantitas
                                updateTotals();
                            } else {
                                window.tuToast('Gagal memperbarui kuantitas', '', 'error');
                            }
                        })
                        .catch(() => window.tuToast('Terjadi kesalahan', 'Gagal memperbarui kuantitas.', 'error'));
                });
            });

            // Event untuk mengubah kuantitas dengan tombol plus/minus
            document.querySelectorAll('.btn-num-product-up, .btn-num-product-down').forEach(button => {
                button.addEventListener('click', (event) => {
                    const quantityInput = event.target.closest('.cart-item-quantity').querySelector(
                        '.num-product');
                    let currentQuantity = parseInt(quantityInput.value, 10);

                    // Tentukan perubahan kuantitas (+1 atau -1)
                    if (event.target.closest('.btn-num-product-up')) {
                        currentQuantity += 0; // Tambah 1
                    } else if (event.target.closest('.btn-num-product-down')) {
                        currentQuantity -= 0; // Kurangi 1
                    }

                    // Validasi kuantitas agar tidak melebihi stok dan tidak kurang dari 1
                    const maxQuantity = parseInt(quantityInput.max);
                    const minQuantity = parseInt(quantityInput.min);
                    if (currentQuantity < minQuantity) {
                        currentQuantity = minQuantity; // Jangan kurang dari minQuantity
                    }
                    if (currentQuantity > maxQuantity) {
                        currentQuantity = maxQuantity; // Jangan lebih dari maxQuantity
                    }

                    // Update nilai input kuantitas
                    quantityInput.value = currentQuantity;

                    // Kirim data ke server untuk memperbarui kuantitas
                    const itemId = quantityInput.getAttribute('data-item-id');
                    fetch(`{{ route('user.cart.update', ':cartId') }}`.replace(':cartId',
                            itemId), {
                            method: 'PUT',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                quantity: currentQuantity
                            })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                // Update Cart Totals setelah perubahan kuantitas
                                updateTotals();
                            } else {
                                window.tuToast('Gagal memperbarui kuantitas', '', 'error');
                            }
                        })
                        .catch(() => window.tuToast('Terjadi kesalahan', 'Gagal memperbarui kuantitas.', 'error'));
                });
            });

            // Event untuk menghapus item yang dipilih
            removeSelectedButton.addEventListener('click', () => {
                const selectedIds = Array.from(itemCheckboxes)
                    .filter(checkbox => checkbox.checked)
                    .map(checkbox => checkbox.value);

                if (selectedIds.length === 0) {
                    Swal.fire({ icon: 'info', title: 'Pilih item', text: 'Tidak ada item yang dipilih untuk dihapus.', confirmButtonColor: '#111827' });
                    return;
                }

                window.swalConfirm({
                    title: 'Hapus Item Terpilih',
                    text: 'Yakin ingin menghapus item yang dipilih?',
                    confirmText: 'Ya, hapus'
                }).then(function (ok) {
                    if (!ok) return;
                    fetch('{{ route('user.cart.index') }}/bulk-remove', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({ ids: selectedIds })
                        })
                        .then(function (response) {
                            if (response.ok) { location.reload(); }
                            else { Swal.fire({ icon: 'error', title: 'Gagal', text: 'Gagal menghapus item.', confirmButtonColor: '#111827' }); }
                        })
                        .catch(function () { Swal.fire({ icon: 'error', title: 'Gagal', text: 'Gagal menghapus item.', confirmButtonColor: '#111827' }); });
                });
            });

            // Pastikan cart total di-update saat halaman dimuat
            updateTotals();

            // Initialize select-all checkbox state on page load
            const enabledCheckboxes = Array.from(itemCheckboxes).filter(cb => !cb.disabled);
            const checkedEnabledCheckboxes = enabledCheckboxes.filter(cb => cb.checked);
            selectAllCheckbox.checked = enabledCheckboxes.length > 0 &&
                checkedEnabledCheckboxes.length === enabledCheckboxes.length;
            selectAllCheckbox.indeterminate = checkedEnabledCheckboxes.length > 0 &&
                checkedEnabledCheckboxes.length < enabledCheckboxes.length;
        });


    </script>
@endpush

@push('styles')
<style>
  .cart-hero {
    margin-top: 24px;
  }
</style>
@endpush
