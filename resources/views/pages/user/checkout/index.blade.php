@extends('layouts.main')

@section('content')
    <!-- breadcrumb -->
    <div class="container">
        <div class="bread-crumb flex-w p-r-15 p-t-30 p-lr-0-lg">
            <a href="{{ route('user.cart.index') }}" class="stext-109 cl8 hov-cl1 trans-04">
                Cart
                <i class="fa fa-angle-right m-l-9 m-r-10" aria-hidden="true"></i>
            </a>

            <span class="stext-109 cl4">
                Checkout
            </span>
        </div>
    </div>
    <section class="bg0 m-t-45 p-b-60">
        <div class="container">
            <x-flash-alert class="stext-102 mb-4" />
            <div class="row">
                <!-- Kolom Kiri: Alamat dan Shipping -->
                <div class="col-lg-7">
                    <div class="bor10 p-lr-40 p-t-30 p-b-30 m-lr-0-xl p-lr-15-sm">
                        <h3 class="mtext-109 cl2 p-b-30">Delivery</h3>
                        <div id="address-form">
                            <!-- Alamat Pengiriman -->
                            <div class="size-204 respon6-next">

                                <!-- Menampilkan Alamat yang Tersimpan -->
                                @if (auth()->user()->address)
                                    @php
                                        $parsedAddress = \App\Support\AddressFormatter::parse(auth()->user()->address);
                                        $recipientName = $parsedAddress['recipient_name'] ?? '';
                                        $recipientPhone = $parsedAddress['recipient_phone'] ?? '';
                                        $streetAddress = $parsedAddress['street_address'] ?? '';
                                        $destinationName = $parsedAddress['destination_name'] ?? '';
                                        $destinationId = $parsedAddress['destination_id'] ?? '';
                                    @endphp
                                    <div class="d-flex flex-column align-items-start">
                                        <h6 class="mtext-106 cl2 mb-2" style="font-weight: bold; font-size: 16px;">
                                            {{ $recipientName }}
                                        </h6>
                                        <p class="stext-101 cl2 mb-2" style="font-size: 14px;">
                                            {{ $recipientPhone }}
                                        </p>
                                        <p class="stext-104 cl2 mb-2">
                                            {!! nl2br(e($streetAddress)) !!}
                                        </p>
                                        <p class="stext-102 cl3">
                                            {{ $destinationName }}
                                        </p>
                                    </div>
                                    <input type="hidden" id="destination_id" name="destination_id"
                                        value="{{ $destinationId }}">
                                @else
                                    <div class="stext-102 cl2">
                                        <p id="no-address-text">No address available. Please add a new address.</p>
                                    </div>
                                @endif
                            </div>

                            <div class="d-flex align-items-center gap-2 mt-3 flex-wrap">
                                <!-- Tampilkan tombol untuk menambah alamat jika belum ada -->
                                @if (!auth()->user()->address)
                                    <button type="button" id="add-address-btn"
                                        class="flex-c-m stext-102 cl0 size-127 bg1 bor14 hov-btn5 p-lr-15 trans-04 pointer"
                                        style="font-size: 12px; min-width: 10%; height: 30px" data-toggle="modal"
                                        data-target="#addAddressModal">
                                        Add Address
                                    </button>
                                @endif

                                @if (auth()->user()->address)
                                    <button type="button" id="edit-address-btn"
                                        class="flex-c-m stext-102 cl0 size-127 bg1 bor14 hov-btn5 p-lr-15 trans-04 pointer"
                                        style="font-size: 12px; min-width: 10%; height: 30px" data-toggle="modal"
                                        data-target="#editAddressModal">
                                        Edit Address
                                    </button>

                                    <!-- Tombol Hapus Alamat -->
                                    <form id="delete-address-form" action="/user/address/delete" method="POST" style="display:inline-block; margin-left: 8px;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" id="delete-address-btn"
                                            class="flex-c-m stext-102 cl0 size-127 bg10 bor14 hov-btn4 p-lr-15 trans-04 pointer"
                                            style="font-size: 12px; min-width: 10%; height: 30px">
                                            Delete Address
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>

                    <!-- Shipping Method -->
                    <div class="bor10 p-lr-40 p-t-30 p-b-30 m-lr-0-xl p-lr-15-sm m-t-30">
                        <h3 class="mtext-109 cl2 p-b-30">Shipping Method</h3>
                        <div class="size-204 respon6-next">
                            <label for="courier" class="stext-102 cl2">Courier</label>
                            <div class="rs1-select2 bor8 bg0">
                                <select class="js-select2 form-control" id="courier">
                                    <option value="">Select Courier</option>
                                    <option value="jne">JNE</option>
                                    <option value="sicepat">SiCepat Express</option>
                                    <option value="pos">POS Indonesia</option>
                                </select>
                                <div class="dropDownSelect2"></div>
                            </div>
                        </div>

                        <!-- Dropdown untuk memilih layanan pengiriman berdasarkan kurir -->
                        <div class="size-204 respon6-next mt-3">
                            <label for="shipping-service" class="stext-102 cl2">Shipping Service</label>
                            <div class="rs1-select2 bor8 bg0">
                                <select class="js-select2 form-control" id="shipping-service" disabled>
                                    <option value="">Select Service</option>
                                </select>
                                <div class="dropDownSelect2"></div>
                            </div>
                            <div id="shipping-loading" class="shipping-loading"><i class="fas fa-spinner fa-spin"></i> Menghitung ongkir...</div>
                        </div>
                        </div>
                    </div>
                </div>

                <!-- Kolom Kanan: Your Order dan Order Summary -->
                <div class="col-lg-5">
                    <div class="bor10 p-lr-40 p-t-30 p-b-30 m-lr-0-xl p-lr-15-sm">
                        <h4 class="mtext-109 cl2 p-b-30">Your Order</h4>
                        @foreach ($cartItems as $item)
                            <div
                                class="checkout-item d-flex align-items-center justify-content-between mb-4 p-3 shadow-sm rounded">
                                <div class="checkout-item-img img-skel" style="flex-shrink: 0; margin-right: 10px; width:100px; aspect-ratio:1/1; border-radius:8px; overflow:hidden;">
                                    <img src="{{ asset('storage/products/' . $item->product->image[0]) }}"
                                        alt="{{ $item->product->title }}" class="rounded img-skel-target" width="100" loading="lazy" decoding="async" style="width:100%;height:100%;object-fit:cover;display:block;">
                                </div>
                                <div class="checkout-item-info flex-grow-1"
                                    style="flex-grow: 1; margin-left: 20px; display: flex; flex-direction: column;">
                                    <h6 class="stext-102 cl2" style="font-weight: bold; font-size: 15px;">
                                        {{ $item->product->brand }}
                                    </h6>
                                    <p class="stext-102 cl2 mb-1">{{ $item->product->title }}</p>
                                    <span class="mtext-107 cl2" style="font-size: 15px; font-weight: bold;">
                                        Rp {{ number_format($item->product->price, 0, ',', '.') }}
                                    </span>
                                    @if($item->size)
                                    <p class="stext-102 cl2 mb-1" style="font-size: 12px;">
                                        Ukuran: {{ $item->size }}
                                    </p>
                                    @endif
                                    <p class="stext-102 cl2" style="font-size: 12px;">
                                        x {{ $item->quantity }}
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="bor10 p-lr-40 p-t-30 p-b-30 m-lr-0-xl p-lr-15-sm m-t-30 checkout-summary-sticky">
                        <div class="order-summary">
                            <h4 class="mtext-109 cl2 p-b-30">{{ __("ui.order_summary") }}</h4>
                            <div class="d-flex justify-content-between bor12 p-b-13 mb-3">
                                <span class="stext-110 cl2">Subtotal:</span>
                                <span class="mtext-107 cl2" id="cart-subtotal">Rp 0</span> <!-- Inisialisasi Subtotal -->
                            </div>

                            <div class="d-flex justify-content-between bor12 p-b-13 mb-3">
                                <span class="stext-110 cl2">Shipping:</span>
                                <span id="shipping-fee" class="mtext-107 cl2">Rp 0</span>
                            </div>

                            <div class="bor12 p-b-13 mb-3">
                                <div class="d-flex justify-content-between align-items-center" style="gap:8px;">
                                    <span class="stext-110 cl2">Kupon:</span>
                                    <div style="display:flex;gap:6px;flex:1;max-width:220px;">
                                        <input type="text" id="coupon-code" class="form-control" placeholder="Kode kupon" aria-label="Kode kupon" style="height:34px;font-size:13px;">
                                        <button type="button" id="apply-coupon-btn" class="flex-c-m stext-102 cl0 bg1 bor14 hov-btn5 p-lr-10 trans-04" style="height:34px;font-size:12px;white-space:nowrap;" aria-label="Terapkan kupon">Apply</button>
                                    </div>
                                </div>
                                <div id="coupon-feedback" class="stext-102" aria-live="polite" style="margin-top:6px;font-size:12px;color:#6B7280;"></div>
                            </div>

                            <div class="d-flex justify-content-between bor12 p-b-13 mb-3" id="discount-row" style="display:none!important;">
                                <span class="stext-110 cl2">Discount:</span>
                                <span id="discount-amount" class="mtext-107 cl2" style="color:#16A34A;">- Rp 0</span>
                            </div>

                            <div class="d-flex justify-content-between p-t-27 p-b-33">
                                <span class="mtext-101 cl2"><strong>Total:</strong></span>
                                <span class="mtext-110 cl2"><strong id="total-amount">Rp 0</strong></span>
                                <!-- Inisialisasi Total -->
                            </div>
                        </div>
                        <a href="#" id="checkout-btn"
                            class="flex-c-m stext-101 cl0 size-116 bg3 bor14 hov-btn3 p-lr-15 trans-04 pointer">
                            Checkout
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============================================================
         MODAL ADD ADDRESS
         ============================================================ --}}
    <div class="modal fade" id="addAddressModal" tabindex="-1" role="dialog" aria-labelledby="addAddressModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title mtext-103 cl2" id="addAddressModalLabel">Add Address</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body stext-102 cl2">
                    <div class="form-group">
                        <label for="recipient-name">Recipient Name</label>
                        <input type="text" class="form-control" id="recipient-name" name="recipient_name">
                    </div>
                    <div class="form-group">
                        <label for="recipient-phone">Phone Number</label>
                        <input type="text" class="form-control" id="recipient-phone" name="recipient_phone">
                    </div>
                    <div class="form-group">
                        <label for="new-address">Full Address</label>
                        <textarea class="form-control" id="new-address" name="address" rows="2"></textarea>
                    </div>
                    <div class="form-group mb-4">
                        <label for="new-destination-name" class="mtext-102">Destination</label>
                        <input type="text" id="new-destination-name" name="destination_name" class="form-control" required autocomplete="off">
                        <input type="hidden" id="new-destination-id" name="destination_id">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="flex-c-m stext-102 cl0 size-304 bg10 bor14 hov-btn4 p-lr-15 trans-04 pointer" data-dismiss="modal">{{ __("ui.cancel") }}</button>
                    <button type="button" id="save-address-btn" class="flex-c-m stext-102 cl0 size-304 bg1 bor14 hov-btn5 p-lr-15 trans-04 pointer">Save Address</button>
                </div>
            </div>
        </div>
    </div>

    {{-- ============================================================
         MODAL EDIT ADDRESS (hanya bila sudah ada alamat)
         ============================================================ --}}
    @if (auth()->user()->address)
        <div class="modal fade" id="editAddressModal" tabindex="-1" role="dialog" aria-labelledby="editAddressModalLabel" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title mtext-103 cl2" id="editAddressModalLabel">Edit Address</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body stext-102 cl2">
                        <div class="form-group">
                            <label for="edit-recipient-name">Recipient Name</label>
                            <input type="text" class="form-control" id="edit-recipient-name" name="recipient_name" value="{{ $recipientName ?? '' }}">
                        </div>
                        <div class="form-group">
                            <label for="edit-recipient-phone">Phone Number</label>
                            <input type="text" class="form-control" id="edit-recipient-phone" name="recipient_phone" value="{{ $recipientPhone ?? '' }}">
                        </div>
                        <div class="form-group">
                            <label for="edit-address">Full Address</label>
                            <textarea class="form-control" id="edit-address" name="address" rows="2">{{ $streetAddress ?? '' }}</textarea>
                        </div>
                        <div class="form-group mb-4">
                            <label for="edit-destination-name" class="mtext-102">Destination</label>
                            <input type="text" id="edit-destination-name" name="destination_name" class="form-control" value="{{ $destinationName ?? '' }}" required autocomplete="off">
                            <input type="hidden" id="edit-destination-id" name="destination_id" value="{{ $destinationId ?? '' }}">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="flex-c-m stext-102 cl0 size-304 bg10 bor14 hov-btn4 p-lr-15 trans-04 pointer" data-dismiss="modal">{{ __("ui.cancel") }}</button>
                        <button type="button" id="save-edit-address-btn" class="flex-c-m stext-102 cl0 size-304 bg1 bor14 hov-btn5 p-lr-15 trans-04 pointer">Save Changes</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('styles')
    {{-- jQuery UI (autocomplete destinasi) & select2 --}}
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
    <link rel="stylesheet" href="{{ asset('vendor/select2/select2.min.css') }}">
    <style>
        .ui-autocomplete { z-index: 10050 !important; max-height: 240px; overflow-y: auto; overflow-x: hidden; }
        .modal { z-index: 9999 !important; }
        .modal-backdrop { z-index: 9998 !important; }
        .modal-dialog { margin-top: 80px; position: relative; z-index: 10000; }
        @media (min-width: 992px) { .checkout-summary-sticky { position: sticky; top: 100px; z-index: 2; } }
        .checkout-btn-loading { opacity: .7; pointer-events: none; }
        .shipping-loading { display:none; font-size:13px; color:#6B7280; margin-top:8px; }
        .shipping-loading.is-visible { display:flex; align-items:center; gap:8px; }
        @media (max-width: 767.98px) {
          .bor10.p-lr-40.p-t-30 { padding-left: 16px !important; padding-right: 16px !important; }
          .modal-dialog { margin: 70px 12px 20px; }
          .ui-autocomplete { max-width: calc(100vw - 32px); }
        }
    </style>
@endpush

@push('scripts')
    {{-- jQuery UI untuk autocomplete destinasi alamat --}}
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
    {{-- Midtrans Snap SDK — hanya di halaman yang memanggil snap.pay --}}
    <script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
        data-client-key="{{ config('midtrans.client_key') }}"></script>
    {{-- select2: lib + init ( dipindahrakan dari layout agar tak dibeload semua page ) --}}
    <script src="{{ asset('vendor/select2/select2.min.js') }}"></script>
    <script>
        $(".js-select2").each(function() {
            $(this).select2({
                minimumResultsForSearch: 20,
                dropdownParent: $(this).next('.dropDownSelect2')
            });
        });
    </script>
    <script>
        // Menghitung total berat produk dalam keranjang
        $(document).ready(function() {
            // PENTING: pindahkan modal ke <body> agar lolos dari stacking context
            // ancestor (navbar glass / animasi <main> punya transform & backdrop-filter).
            // Tanpa ini, backdrop tampil tapi modal tersembunyi di baliknya → layar gelap.
            $('#addAddressModal, #editAddressModal').appendTo('body');
            $('#addAddressModal, #editAddressModal').on('show.bs.modal', function () {
                $(this).appendTo('body');
            });

            const origin = {{ (int) config('rajaongkir.origin', 17549) }}; // ID kota asal toko (config/rajaongkir.php)
            const userCityId = $('#destination_id').val(); // ID Kota pengguna
            let totalWeight = 0;

            @foreach ($cartItems as $item)
                totalWeight += {{ $item->product->weight }} * {{ $item->quantity }};
            @endforeach

            // Memuat Destinasi Alamat
            $("#new-destination-name").autocomplete({
                source: function(request, response) {
                    $.ajax({
                        url: "/api/search-destinations",
                        data: {
                            term: request.term
                        },
                        success: function(data) {
                            response($.map(data, function(item) {
                                return {
                                    label: item.label,
                                    value: item.label,
                                    data: item
                                };
                            }));
                        },
                        error: function() {
                            response([]);
                        }
                    });
                },
                minLength: 1,
                delay: 400,
                select: function(event, ui) {
                    $('#new-destination-name').val(ui.item.label);
                    $('#new-destination-id').val(ui.item.data.id);
                    return false;
                }
            });

            // Mengedit Destinasi Alamat
            $("#edit-destination-name").autocomplete({
                source: function(request, response) {
                    $.ajax({
                        url: "/api/search-destinations",
                        data: {
                            term: request.term
                        },
                        success: function(data) {
                            response($.map(data, function(item) {
                                return {
                                    label: item.label,
                                    value: item.label,
                                    data: item
                                };
                            }));
                        },
                        error: function() {
                            response([]);
                        }
                    });
                },
                minLength: 1,
                delay: 400,
                select: function(event, ui) {
                    $('#edit-destination-name').val(ui.item.label);
                    $('#edit-destination-id').val(ui.item.data.id);
                    return false;
                }
            });

            // Jika user mengetik ulang destinasi (bukan memilih dari autocomplete),
            // kosongkan ID lama supaya tidak memakai ID yang tidak cocok dengan nama baru.
            $('#new-destination-name').on('input', function() {
                $('#new-destination-id').val('');
            });
            $('#edit-destination-name').on('input', function() {
                $('#edit-destination-id').val('');
            });

            // Simpan alamat baru
            $('#save-address-btn').on('click', function(e) {
                e.preventDefault();
                console.log('Save Address button clicked');
                const name = $('#recipient-name').val();
                const phone = $('#recipient-phone').val();
                const address = $('#new-address').val();
                const destinationName = $('#new-destination-name').val();
                const destinationId = $('#new-destination-id').val();

                if (name && phone && address && destinationName && !destinationId) {
                    window.tuToast('Destinasi belum valid', 'Pilih destinasi dari dropdown autocomplete agar ongkir bisa dihitung.', 'warning');
                    return;
                }

                if (name && phone && address && destinationName) {
                    $(this).html('Saving...').attr('disabled', true);

                    $.ajax({
                        url: '/user/address/save',
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            recipient_name: name,
                            recipient_phone: phone,
                            address: address,
                            destination_name: destinationName,
                            destination_id: destinationId || ''
                        },
                        success: function(response) {
                            if (response.success) {
                                location.reload();
                            } else {
                                window.tuToast('Gagal menyimpan', 'Silakan coba lagi.', 'error');
                            }
                        },
                        error: function(xhr) {
                            console.error(xhr.responseText);
                            window.tuToast('Terjadi kesalahan', 'Silakan coba lagi.', 'error');
                        },
                        complete: function() {
                            $('#save-address-btn').html('Save Address').attr('disabled', false);
                        }
                    });
                } else {
                    window.tuToast('Lengkapi data', 'Harap isi semua field yang diperlukan.', 'warning');
                }
            });

            //Mengupdate Alamat
            $('#save-edit-address-btn').on('click', function(e) {
                e.preventDefault();
                const name = $('#edit-recipient-name').val();
                const phone = $('#edit-recipient-phone').val();
                const address = $('#edit-address').val();
                const destinationName = $('#edit-destination-name').val();
                const destinationId = $('#edit-destination-id').val();

                if (name && phone && address && destinationName && !destinationId) {
                    window.tuToast('Destinasi belum valid', 'Pilih destinasi dari dropdown autocomplete agar ongkir bisa dihitung.', 'warning');
                    return;
                }

                if (name && phone && address && destinationName) {
                    $(this).html('Saving...').attr('disabled', true);

                    $.ajax({
                        url: '/user/address/update',
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            recipient_name: name,
                            recipient_phone: phone,
                            address: address,
                            destination_name: destinationName,
                            destination_id: destinationId || ''
                        },
                        success: function(response) {
                            if (response.success) {
                                location.reload();
                            } else {
                                window.tuToast('Gagal memperbarui', 'Silakan coba lagi.', 'error');
                            }
                        },
                        error: function(xhr) {
                            console.error(xhr.responseText);
                            window.tuToast('Terjadi kesalahan', 'Silakan coba lagi.', 'error');
                        },
                        complete: function() {
                            $('#save-edit-address-btn').html('Save Changes').attr('disabled',
                                false);
                        }
                    });
                } else {
                    window.tuToast('Lengkapi data', 'Harap isi semua field yang diperlukan.', 'warning');
                }
            });
            // Fungsi untuk mereset status tombol dan indikator loading
            function resetButtonState() {
                $('#save-address-btn').html('Save Address')
                    .removeClass('saving') // Menghapus kelas 'saving'
                    .prop('disabled', false); // Mengaktifkan tombol kembali
            }

            // Event listener untuk memilih kurir
            $('#courier').on('change', function() {
                const courier = $(this).val();
                // Baca ulang destinasi saat kurir dipilih (bukan hanya saat load)
                const destinationId = $('#destination_id').val();

                if (!courier) {
                    return;
                }

                if (!destinationId) {
                    window.tuToast('Destinasi belum valid', 'Klik Edit Address lalu pilih destinasi dari dropdown autocomplete.', 'warning');
                    return;
                }

                // Set status loading + beritahu select2 agar UI ikut ter-update
                $('#shipping-loading').addClass('is-visible');
                $('#shipping-service').html('<option value="">Memuat layanan...</option>')
                    .prop('disabled', true).trigger('change');

                $.ajax({
                    url: '{{ route("user.checkout.shipping-cost") }}',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        origin: {{ (int) config('rajaongkir.origin', 17549) }},
                        destination: destinationId,
                        weight: totalWeight,
                        courier: courier,
                        cart_items: '{{ request("cartItems") }}'
                    },
                    success: function(data) {
                        let servicesOptions = '<option value="">Select Service</option>';

                        if (data.services && data.services.length > 0) {
                            data.services.forEach(function(service) {
                                const rawCost = service.cost_raw ?? String(service.cost || '').replace(/\D/g, '');
                                servicesOptions += `<option
                            value="${service.service}"
                            data-cost="${service.cost}"
                            data-cost-raw="${rawCost}"
                            data-etd="${service.etd}">
                            ${service.service} - Rp ${service.cost} - Est ${service.etd}
                        </option>`;
                            });
                        } else {
                            servicesOptions +=
                                '<option value="">No shipping services available</option>';
                        }

                        // PENTING: .trigger('change') supaya select2 me-render ulang
                        // opsi baru & status enabled. Tanpa ini dropdown terlihat
                        // masih disabled/kosong walau <select> asli sudah terisi.
                        $('#shipping-service').html(servicesOptions)
                            .prop('disabled', false).trigger('change');
                        $('#shipping-loading').removeClass('is-visible');
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', status, error);
                        $('#shipping-service').html('<option value="">Gagal memuat ongkir</option>')
                            .prop('disabled', true).trigger('change');
                        $('#shipping-loading').removeClass('is-visible');
                        window.tuToast('Gagal memuat ongkir', 'Coba lagi.', 'error');
                    }
                });
            });


            function resetButtonState() {
                $('#save-edit-address-btn').html('Save Changes').attr('disabled', false);
            }

            // Hapus alamat yang tersimpan
            $('#delete-address-btn').on('click', function(e) {
                e.preventDefault();
                window.swalConfirm({
                    title: 'Hapus Alamat',
                    text: 'Yakin ingin menghapus alamat ini?',
                    confirmText: 'Ya, hapus'
                }).then(function(ok) {
                    if (!ok) return;
                    $.ajax({
                        url: '/user/address/delete',
                        type: 'DELETE',
                        data: { _token: '{{ csrf_token() }}' },
                        success: function(response) {
                            if (response.success) { location.reload(); }
                            else { Swal.fire({ icon: 'error', title: 'Gagal', text: 'Terjadi kesalahan saat menghapus alamat.', confirmButtonColor: '#111827' }); }
                        },
                        error: function(xhr) {
                            console.error(xhr.responseText);
                            Swal.fire({ icon: 'error', title: 'Gagal', text: 'Gagal menghapus alamat. Coba lagi.', confirmButtonColor: '#111827' });
                        }
                    });
                });
            });
        });

        $(document).ready(function() {
            let cartTotal = parseFloat("{{ $cartTotal }}".replace(/\./g, '').replace(',', '.'));
            window.checkoutState = window.checkoutState || { shipping: 0, discount: 0, coupon: '' };
            $('#cart-subtotal').text(formatCurrency(cartTotal));

            function formatCurrency(amount) {
                return "Rp " + Number(amount).toLocaleString('id-ID');
            }

            function updateTotal() {
                let total = cartTotal + (window.checkoutState.shipping || 0) - (window.checkoutState.discount || 0);
                if (total < 0) total = 0;
                $('#total-amount').text(formatCurrency(total));
                if ((window.checkoutState.discount || 0) > 0) {
                    $('#discount-row').attr('style', 'display:flex!important;justify-content:space-between;padding-bottom:13px;margin-bottom:12px;border-bottom:1px solid #e6e6e6;');
                    $('#discount-amount').text('- ' + formatCurrency(window.checkoutState.discount));
                } else {
                    $('#discount-row').attr('style', 'display:none!important;');
                }
            }
            window.updateCheckoutTotal = updateTotal;

            $('#shipping-service').on('change', function() {
                const selectedOption = $(this).find('option:selected');
                let shippingCost = selectedOption.data('cost');
                if (shippingCost) {
                    shippingCost = parseFloat(String(shippingCost).replace(/\./g, '').replace(',', '.'));
                    window.checkoutState.shipping = shippingCost;
                    $('#shipping-fee').text(formatCurrency(shippingCost));
                } else {
                    window.checkoutState.shipping = 0;
                    $('#shipping-fee').text("Rp 0");
                }
                // Reset coupon when shipping/items context changes? keep coupon, recalc on server
                updateTotal();
            });

            $('#apply-coupon-btn').on('click', function() {
                const code = ($('#coupon-code').val() || '').trim().toUpperCase();
                if (!code) {
                    window.checkoutState.coupon = '';
                    window.checkoutState.discount = 0;
                    $('#coupon-feedback').text('Masukkan kode kupon.').css('color', '#B45309');
                    updateTotal();
                    return;
                }
                $('#apply-coupon-btn').prop('disabled', true).text('...');
                $.ajax({
                    url: '{{ route("user.checkout.apply-coupon") }}',
                    type: 'POST',
                    data: { _token: '{{ csrf_token() }}', coupon_code: code, subtotal: cartTotal },
                    success: function(res) {
                        if (res.success) {
                            window.checkoutState.coupon = res.coupon_code;
                            window.checkoutState.discount = parseInt(res.discount || 0, 10);
                            $('#coupon-feedback').text(res.message + ' (-' + formatCurrency(window.checkoutState.discount) + ')').css('color', '#16A34A');
                        } else {
                            window.checkoutState.coupon = '';
                            window.checkoutState.discount = 0;
                            $('#coupon-feedback').text(res.message || 'Kupon tidak valid.').css('color', '#DC2626');
                        }
                        updateTotal();
                    },
                    error: function(xhr) {
                        window.checkoutState.coupon = '';
                        window.checkoutState.discount = 0;
                        var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Kupon tidak valid.';
                        $('#coupon-feedback').text(msg).css('color', '#DC2626');
                        updateTotal();
                    },
                    complete: function() { $('#apply-coupon-btn').prop('disabled', false).text('Apply'); }
                });
            });

            updateTotal();
        });
        $(document).ready(function() {
            // Cek jika user sudah menambahkan alamat
            if (!{{ auth()->user()->address ? 'true' : 'false' }}) {
                $('#courier').prop('disabled', true); // Disable select if address is not added
            }
            // Misalnya, jika alamat sudah ditambahkan, enable select
            // Ini bisa terjadi setelah proses AJAX atau halaman di-refresh
            $('#add-address-btn').on('click', function() {
                // Jika user menambahkan alamat, enable select courier
                $('#courier').prop('disabled', false);
            });
        });

        // Ketika Klik Checkout
        $('#checkout-btn').on('click', function() {
            const orderPrefix = @json(\App\Models\Setting::getValue('order_id_prefix', 'DRV'));
            const orderId = (orderPrefix || 'DRV') + '-' + Math.random().toString(36).substr(2, 9).toUpperCase();
            const grossAmount = parseInt("{{ $cartTotal }}".replace(/\./g, '').replace(',',
                '.')); // Total dari keranjang
            const customerDetails = {
                first_name: "{{ auth()->user()->name }}",
                email: "{{ auth()->user()->email }}",
                phone: "{{ auth()->user()->phone }}"
            };

            // Menyusun array items dari produk
            let items = [];
            @foreach ($cartItems as $item)
                items.push({
                    id: "{{ $item->product->id }}",
                    product_brand: "{{ $item->product->brand }}",
                    product_title: "{{ $item->product->title }}",
                    product_size: "{{ $item->size }}",
                    quantity: {{ $item->quantity }},
                    price: "{{ $item->product->price }}",
                });
            @endforeach
            console.log('Items to be sent:', items);

            // Shipping details
            const selectedShippingOption = $('#shipping-service option:selected');
            let shippingCost = selectedShippingOption.data('cost-raw');
            if (shippingCost === undefined || shippingCost === null || shippingCost === '') {
                const raw = selectedShippingOption.data('cost');
                shippingCost = raw ? parseFloat(String(raw).replace(/\D/g, '')) : 0;
            }
            shippingCost = parseInt(shippingCost || 0, 10);

            const etd = selectedShippingOption.data('etd'); // Estimasi waktu pengiriman
            const courier = $('#courier').val().toUpperCase(); // Courier (e.g., JNE)
            const service = selectedShippingOption.val(); // Mendapatkan layanan (e.g., REG)

            if (!service || !shippingCost) {
                window.tuToast('Pilih layanan pengiriman', 'Pilih layanan pengiriman terlebih dahulu.', 'warning');
                return;
            }

            var checkoutBtn = $('#checkout-btn');
            var checkoutBtnHtml = checkoutBtn.html();
            checkoutBtn.addClass('checkout-btn-loading').prop('disabled', true).html('<i class="fas fa-spinner fa-spin" style="margin-right:8px;"></i>Memproses...');

            // Menambahkan biaya pengiriman ke total gross_amount
            const totalAmount = grossAmount + shippingCost; // Menambahkan biaya pengiriman

            // Data request untuk token Snap
            const requestData = {
                order_id: orderId,
                gross_amount: totalAmount, // Total yang sudah termasuk biaya pengiriman
                customer_details: customerDetails,
                shipping_cost: shippingCost, // Kirimkan biaya pengiriman ke backend
                courier: courier, // Kirimkan kurir
                service: service, // Kirimkan layanan pengiriman
                etd: etd, // Kirimkan estimasi waktu
                coupon_code: (window.checkoutState && window.checkoutState.coupon) ? window.checkoutState.coupon : '',
                items: items, // Menambahkan items ke dalam request
                _token: '{{ csrf_token() }}'
            };

            console.log('Request data:', requestData);

            // Panggil endpoint web auth untuk mendapatkan Snap Token
            $.ajax({
                url: '{{ route("user.checkout.snap-token") }}',
                type: 'POST',
                data: requestData,
                success: function(response) {
                    if (response.token) {
                        console.log('Snap Token received:', response.token);

                        // Tampilkan popup pembayaran Snap
                        snap.pay(response.token, {
                            onSuccess: function(result) {
                                console.log('Payment success:', result);
                                window.tuToast('Pembayaran berhasil', 'Pesanan Anda sedang diproses.', 'success');

                                // Kirimkan data status pembayaran ke backend
                                $.ajax({
                                    url: '/user/checkout/createTransaction', // Ganti dengan endpoint createTransaction
                                    type: 'POST',
                                    data: {
                                        order_id: result
                                            .order_id, // ID order dari hasil transaksi
                                        payment_type: result
                                            .payment_type, // Jenis pembayaran (credit_card, ewallet, dll)
                                        transaction_status: result
                                            .transaction_status, // Status transaksi (settlement, pending, dll)
                                        transaction_id: result
                                            .transaction_id, // ID transaksi
                                        gross_amount: result
                                            .gross_amount, // Jumlah pembayaran
                                        customer_name: "{{ auth()->user()->name }}",
                                        courier: $('#courier')
                                            .val(), // Kirimkan kurir (contoh: JNE)
                                        courier_service: $(
                                                '#shipping-service option:selected')
                                            .val(), // Kirimkan layanan pengiriman (contoh: REG)
                                        snap_token: response.token,
                                        coupon_code: (window.checkoutState && window.checkoutState.coupon) ? window.checkoutState.coupon : '',
                                        items: items,
                                        _token: '{{ csrf_token() }}' // CSRF token untuk keamanan
                                    },
                                    success: function(response) {
                                        // Sync status terverifikasi ke Midtrans agar tidak tetap pending di local dev
                                        $.ajax({
                                            url: '/user/orders/payment-success',
                                            type: 'POST',
                                            data: {
                                                order_id: result.order_id,
                                                payment_type: result.payment_type,
                                                _token: '{{ csrf_token() }}'
                                            },
                                            complete: function() {
                                                window.location.href = "/user/orders/order-history";
                                            }
                                        });
                                    },
                                    error: function(xhr) {
                                        console.error('Error:', xhr.responseText);
                                        window.tuToast('Gagal memperbarui status', 'Silakan coba lagi.', 'error');
                                    }
                                });
                            },
                            onPending: function(result) {
                                console.log('Payment pending:', result);
                                window.tuToast('Pembayaran tertunda', 'Silakan selesaikan pembayaran Anda.', 'warning');

                                // Kirimkan data status pembayaran ke backend saat pembayaran dipilih, meskipun belum selesai
                                $.ajax({
                                    url: '/user/checkout/createTransaction', // Ganti dengan endpoint createTransaction
                                    type: 'POST',
                                    data: {
                                        order_id: result
                                            .order_id, // ID order dari hasil transaksi
                                        payment_type: result
                                            .payment_type, // Jenis pembayaran (credit_card, ewallet, dll)
                                        transaction_id: result
                                            .transaction_id, // ID transaksi
                                        gross_amount: result
                                            .gross_amount, // Jumlah pembayaran
                                        customer_name: "{{ auth()->user()->name }}",
                                        courier: $('#courier')
                                            .val(), // Kirimkan kurir (contoh: JNE)
                                        courier_service: $(
                                                '#shipping-service option:selected')
                                            .val(), // Kirimkan layanan pengiriman (contoh: REG)
                                        snap_token: response.token,
                                        coupon_code: (window.checkoutState && window.checkoutState.coupon) ? window.checkoutState.coupon : '',
                                        items: items,
                                        _token: '{{ csrf_token() }}' // CSRF token untuk keamanan
                                    },
                                    success: function(response) {
                                        console.log(
                                            'Transaction status updated as pending.'
                                        );
                                        window.location.href =
                                            "/user/orders/order-history"; // Redirect ke halaman checkout setelah pembayaran
                                    },
                                    error: function(xhr) {
                                        console.error('Error:', xhr
                                            .responseText);
                                        window.tuToast('Gagal memperbarui status', 'Silakan coba lagi.', 'error');
                                    }
                                });
                            },
                            onError: function(result) {
                                console.error('Payment error:', result);
                                checkoutBtn.removeClass('checkout-btn-loading').prop('disabled', false).html(checkoutBtnHtml);
                                window.tuToast('Pembayaran gagal', 'Silakan coba lagi.', 'error');
                            },
                            onClose: function() {
                                checkoutBtn.removeClass('checkout-btn-loading').prop('disabled', false).html(checkoutBtnHtml);
                                window.tuToast('Pembayaran dibatalkan', 'Popup pembayaran ditutup.', 'info');
                            }
                        });
                    } else {
                        checkoutBtn.removeClass('checkout-btn-loading').prop('disabled', false).html(checkoutBtnHtml);
                        window.tuToast('Gagal memulai pembayaran', 'Silakan coba lagi.', 'error');
                    }
                },
                error: function(xhr) {
                    console.error('Error:', xhr.responseText);
                    var msg = (xhr.responseJSON && xhr.responseJSON.error)
                        ? xhr.responseJSON.error
                        : 'Failed to connect to the server. Please try again.';
                    checkoutBtn.removeClass('checkout-btn-loading').prop('disabled', false).html(checkoutBtnHtml);
                    window.tuToast('Perhatian', msg || 'Terjadi kesalahan.', 'warning');
                }
            });
        });
    </script>
@endpush
