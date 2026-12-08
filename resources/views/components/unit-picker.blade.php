{{--
    Pilihan Pcs / Pack di dalam frame produk.
    - Mode kartu (default): memilih satuan mengubah tombol keranjang di kartu yang sama (data-url + ?unit=).
    - Mode form (:field="true"): ikut mengirim <input name="unit"> bersama form tambah ke keranjang.
    Hanya tampil untuk produk yang punya harga pack.
--}}
@props(['product', 'field' => false])

@if ($product->has_pack)
    <div class="unit-picker" data-add-url="{{ route('cart.add', $product) }}">
        <button type="button" class="unit-opt active" data-unit="pcs" @disabled($product->stock < 1)>
            <small>Pcs</small>
            <b>{{ $product->formatted_price }}</b>
        </button>
        <button type="button" class="unit-opt" data-unit="pack" @disabled($product->stock < $product->pack_size)>
            <small>Pack (isi {{ $product->pack_size }})</small>
            <b>{{ $product->formatted_pack_price }}</b>
        </button>
        @if ($field)
            <input type="hidden" name="unit" value="pcs">
        @endif
    </div>

    @once
        <style>
            .unit-picker { display: flex; margin-top: 8px; }
            .unit-opt {
                flex: 1; min-width: 0; margin: 0 3px; padding: 5px 4px;
                background: #ffffff; border: 1px solid #ebebeb; border-radius: 4px;
                text-align: center; line-height: 1.25; cursor: pointer;
            }
            .unit-opt small { display: block; font-size: 12px; color: #6f6f6f; }
            .unit-opt b { display: block; font-size: 14px; color: #1c1c1c; }
            .unit-opt.active { border-color: #7fad39; background: #f4f9ec; }
            .unit-opt.active small { color: #7fad39; font-weight: 700; }
            .unit-opt:disabled { opacity: .45; cursor: not-allowed; }
            .product__details__text .unit-picker { margin: 0 -3px 22px; max-width: 420px; }
        </style>
        @push('scripts')
            <script>
                // Pilih Pcs/Pack: tandai pilihan, isi input "unit" (mode form), dan arahkan tombol keranjang di kartu yang sama.
                $(document).on('click', '.unit-opt:not(:disabled)', function () {
                    var $opt = $(this);
                    var unit = $opt.attr('data-unit');
                    var $picker = $opt.closest('.unit-picker');

                    $picker.find('.unit-opt').removeClass('active');
                    $opt.addClass('active');
                    $picker.find('input[name="unit"]').val(unit);

                    var url = $picker.attr('data-add-url') + '?unit=' + unit;
                    $picker.closest('.product__item, .featured__item, .product__discount__item')
                        .find('.js-post')
                        .each(function () { $(this).attr('data-url', url).data('url', url); });
                });
            </script>
        @endpush
    @endonce
@endif
