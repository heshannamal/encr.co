<style>
    .top-navbar {
        background-color: white;
        z-index: 99;
        position: fixed !important;
        top: 0;
        left: 0;
        width: 100%;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }
    .background-container {
        position: relative;
        /* background-image: url("{{ asset('assets') }}/img/teamStore/top_banner.jpg"); */
        background-size: cover;
        background-position: center;
        width: 100%;
        height: 50%;
    }
    .overlay-text {
        text-align: center;
        padding-top: 20px;
    }
    .event_name {
        font-size: 25px;
        font-weight: 500;
    }
    .event_dis {
        margin-bottom: unset;
        font-size: 12px;
    }
    .timeline_div {
        background-color: #D00000;
        padding: 0.5rem 0rem;
    }
    .timeline_colon {
        padding-left: 10px;
        padding-right: 10px;
    }
    .sec_logo_width {
        width: auto;
        height: 4rem;
    }
    .store_name {
        padding-left: 2%;
    }
    .store_name_text {
        font-size: 22px;
    }
    .teamStore_div {
        padding-left: 5% !important;
        padding-right: 5% !important;
    }
    .product1_div {
        padding-left: 5%;
        padding-right: 5%;
        padding-top: 20px;
    }
    .product1_card {
        padding: .5% 2%;
        border: unset !important;
    }
    .product_div {
        padding-bottom: 20px;
        padding-right: 10px;
        padding-left: 10px;
    }
    .image_card {
        padding-left: 4%;
        padding-right: 4%;
        padding-top: 4%;
    }
    .products_topic_div {
        margin-left: 1.5%;
        font-size: 18px;
        margin-bottom: 10px;
    }
    .product_card:hover {
        border: 1px solid #b2d3eb;
    }
    .product_card {
        box-shadow: rgba(0, 0, 0, 0.1) 0px 0px 12px;
        border: 1px solid #ededed;
    }
    .product_card_bundle:hover {
        border: 1px solid #b2d3eb;
    }
    .product_card_bundle {
        box-shadow: rgba(0, 0, 0, 0.1) 0px 0px 12px;
        border: 1px solid #ededed;
    }

    /* Theme colour change */
    .store-light-theme {
        background-color: white !important;
        color: black !important;
    }

    /* Dark Theme */
    .top_nav_dark {
        background-color: #282828 !important;
        color: white !important;
    }
    .store-dark-theme {
        background-color: #121212 !important;
        color: white !important;
    }
    .store_products_dark {
        background-color: rgb(37, 37, 37) !important;
    }
    .store_products_light {
        background-color: rgb(240, 240, 240) !important;
    }
    .store_product_card_dark {
        background-color: rgb(92, 92, 92) !important;
    }
    .store_product_card_light {
        background-color: white !important;
    }
    .store_product_name_dark {
        color: rgb(255, 255, 255) !important;
    }
    .store_product_name_light {
        color: rgb(78, 78, 78) !important;
    }
    .d-none{
        display: none;
    }
    .add-bundle.badge.badge-pill.badge-info:hover{
        color: white;
        background-color: #b3b3b3;
    }
    .swiper-pagination-bullet-active {
        opacity: var(--swiper-pagination-bullet-opacity, 1);
        background: #7f7f7f !important;
    }
    .size-item {
        font-size: 11px;
    }
    .size_name_lable {
        padding-top: 2px;
        padding-right: 6px;
        width: 100px;
        margin: unset;
    }
    .btn-outline-secondary {
        color: white;
        border-color: unset;
        background-color: #B3B3B3;
    }
    .item_qty_div {
        padding-left: 25px;
    }
    .number-input-group {
        display: flex;
        align-items: center;
        width: 100px;
    }
    .input-group-prepend,
    .input-group-append {
        display: flex;
    }
    .size_selection {
        background-color: transparent;
        padding: unset;
        border: unset;
        color: gray;
        font-size: 12px;
        font-weight: 600;
        width: 100%;
    }
    .size_div {
        width: 230px;
    }
    .checkbox-container{
        font-size: .7rem;
        color: #717070;
        background-color: #fafafa;
        padding: 5px 0px;
        border-radius: 0.4rem;
        margin: .1rem .2rem;
    }
    .checkbox-container {
        display: inline-block;
        cursor: pointer;
        width: 2rem;
        height: 2rem;
        text-align: center;
        border: 1px solid #b3b3b3;
    }

    .checkbox-container input[type="checkbox"] {
        display: none;
    }

    .checkbox-container.checked {
        background-color: green;
        color: white;
        text-align: center;
    }
    /* PRODUCT IMAGE – responsive large size */
    .bundle-product-img {
        width: 100%;
        max-width: 260px; /* desktop size */
        height: auto;
        object-fit: cover;
    }

    /* PRODUCT BOX */
    .bundle-product-box {
        width: 260px;
        margin: 1.2rem;
        text-align: center;
    }

    /* PRODUCT TITLE */
    .bundle-product-title {
        font-size: 15px;
        font-weight: 600;
        display: block;
        height: 3.8rem;
        overflow: hidden;
    }

    /* PLUS SIGN */
    .plus-sign {
        font-size: 32px;
        font-weight: bold;
        color: #555;
        margin: 1rem;
    }

    /* MOBILE RESPONSIVE */
    @media (max-width: 768px) {
        .bundle-product-box {
            width: 100%;
            max-width: 320px;
            margin: 1rem auto;
        }

        .bundle-product-img {
            max-width: 320px;
        }

        .plus-sign {
            font-size: 26px;
            margin: 0.3rem;
        }
    }

    /* End Theme colour change */
</style>

<div class="navbar top-navbar col-12 col-lg-12  {{ $teamStore->theme == 1 ? 'top_nav_dark' : '' }}" style=" background-color:white; z-index:99;padding: 0;">

    @include('pages.customer_team_store.layouts.header')

</div>
@php
    $primaryColor = $teamStore->primary_color ? $teamStore->primary_color : '#47D6B6';
@endphp

<div style="padding-top: 4.4rem;">
    <img src="{{ asset($teamStore->store_banner ? $teamStore->store_banner : 'assets/img/teamStore/banner_img_2.jpg') }}"  onerror="this.onerror=null; this.src='{{ asset('assets/img/teamStore/banner_img_2.jpg') }}';" alt="Store Banner" style="width: 100%; display: block;">

    @if ($store->set_store_deadline == 1 && !empty($store->close_date))
        <div class="row" style="margin: unset;">
            <img src="{{ asset($teamStore->fundraising ? $teamStore->fundraising : 'assets/img/teamStore/welcome_banner.jpg') }}"  onerror="this.onerror=null; this.src='{{ asset('assets/img/teamStore/welcome_banner.jpg') }}';" alt="Welcome Banner" style="width: 100%; display: block;">
            <div class="timeline_div col-md-12">
                <div class="row" style="justify-content: center; color: white; width: 100%;">
                    <div>
                        <b style="margin-right: 1rem;color: white;">🎉 Hurry! Shop Now Before the Deadline Hits. ✨ </b>
                    </div>
                    <div>
                        <span>DAYS :</span>
                        <b class="days" id="days" style="margin-right: 1rem;">00</b>
                    </div>
                    <div>
                        <span>HRS :</span>
                        <b class="hrs" id="hrs" style="margin-right: 1rem;">00</b>
                    </div>
                    <div>
                        <span>MINS :</span>
                        <b class="mins" id="mins" style="margin-right: 1rem;">00</b>
                    </div>
                    <div>
                        <span>SEC :</span>
                        <b class="sec" id="sec" style="margin-right: 1rem;">00</b>
                    </div>
                </div>
            </div>

        </div>
    @endif


    <div>
        <div class="row navbar navbar-expand-lg teamStore_div mt-3" style="margin: unset;">
            <div class="sec_logo">

                 <img src="{{ asset($teamStore->secondary_logo ? $teamStore->secondary_logo  : 'assets/img/teamStore/sec_logo.png') }}"   onerror="this.onerror=null; this.src='{{ asset('assets/img/teamStore/sec_logo.png') }}';" alt="image" style="color:black" class="sec_logo_width">

            </div>

            <div class="store_name">
                <b class="store_name_text">{{$store->store_name}}</b>
            </div>

            <div class="ml-auto"  style="padding-right: 5%;">
                <div class="row">
                    <a href="https://www.encorecustom.com/pages/sizing-fit" target="_blank" style="display: flex; align-items: center; text-decoration: none;">
                        <button class="btn btn-success font_size13" type="button" style="background-color: {{ $primaryColor }}; border: none; font-size: 1.2rem;">
                            <i class="fa fa-info-circle mr-1" aria-hidden="true"></i>
                            Sizing Chart
                        </button>
                    </a>
                </div>
            </div>
        </div>
    </div>


    {{-- @if($storeProductCategory->is_bundle == 1)
        <button type="button"
            data-product-ids='@json($store_products[$storeProductCategory->id]->pluck("id"))'
            class="add-bundle badge badge-pill badge-info"
            style="position: absolute; top: -5px; right: -80px; font-size: 10px; border: none; cursor: pointer;">
            ADD TO CART
        </button>
    @endif --}}

    @foreach ($storeProductCategories as $storeProductCategory)
    @if ($storeProductCategory->is_bundle == 1 && isset($store_products[$storeProductCategory->id]) && $store_products[$storeProductCategory->id]->isNotEmpty())
        <div class="product1_div mb-5">

    <!-- BUNDLE TITLE (outside the card) -->
    <div class="text-center mb-3">
        <strong class="products_topic" style="font-size: 26px;">
            Bundle – {{ $storeProductCategory->category_name }}
        </strong>

        @if ($storeProductCategory->is_required)
            <span class="ml-2" style="
                background:#e51111;
                padding:4px 12px;
                font-size:12px;
                color:white;
                border-radius:5px;
            ">
                Required
            </span>
        @endif
    </div>

    <!-- CARD BLOCK -->
    <div class="card product1_card col-lg-12 {{ $teamStore->theme == 1 ? 'store_products_dark' : '' }}"
         style="border:none;">

        <div class="row justify-content-center">

            <div class="product_card_bundle {{ $teamStore->theme == 1 ? 'store_product_card_dark' : '' }}"
                 style="
                 padding: 1rem;
                 display: flex;
                 justify-content: center;
                 align-items: center;
                 min-width: 100%;
                 background: #fff;
                 border-radius: 0;
                 ">

                <div class="d-flex align-items-center justify-content-center flex-wrap">

                    @php
                        $categoryProducts = $store_products[$storeProductCategory->id] ?? collect();
                    @endphp

                    @foreach ($categoryProducts as $key => $product)

                        @if($key > 0)
                            <div class="plus-sign mx-3 mb-4"
                                 style="font-size: 30px; font-weight: bold; color:#555;">
                                +
                            </div>
                        @endif

                        <div class="bundle-product-box">

                            <a href="{{ makeStoreDomainRoute('TeamStoreProductDetails/'.$product->id.((request()->get('view-only') === 'true') ? '?view-only=true' : '')) }}">
                                <img class="bundle-product-img"
                                    src="{{ asset(optional($product->images->first())->url ?? 'assets/img/products/default-loading.gif') }}"
                                    alt=""
                                    onerror="this.src='{{ asset('assets/img/products/default-loading.gif') }}'">
                            </a>

                            <div class="product_name mt-2">
                                <span class="bundle-product-title {{ $teamStore->theme == 1 ? 'store_product_name_dark' : '' }}">
                                    {{ $product->product_name }}
                                </span>
                            </div>
                        </div>

                        @php
                            $bundleAdditions = $product->priceAdditions->sum('addition_amount');
                        @endphp

                    @endforeach

                </div>

            </div>
        </div>

    </div>

    <!-- PRICE + ADD TO CART (outside card bottom) -->
    <div class="text-center">

        <p class="product-link font_color {{ $teamStore->theme == 1 ? 'store_product_name_dark' : '' }}"
           style="font-size: 1.4rem; margin-bottom: 1rem;">
            Starting at
            <strong style="color:{{ $primaryColor }};">
                ${{ number_format($store_products[$storeProductCategory->id]->sum('default_price') + $bundleAdditions, 2) }}
            </strong>
        </p>

        @if(!(request()->has('view-only') && request()->get('view-only') == 'true'))
            <button class="btn btn-success add-bundle font_size13"
                    type="button"
                    style="
                        background-color: {{ $primaryColor }};
                        border:none;
                        padding: 0.9rem 3rem;
                        font-size: 17px;
                        border-radius: 8px;
                    "
                    data-product-ids='@json($store_products[$storeProductCategory->id]->pluck("id"))'>
                Add Bundle to Cart
            </button>
        @endif


    </div>

</div>

    @elseif(isset($store_products[$storeProductCategory->id]) && $store_products[$storeProductCategory->id]->isNotEmpty())

    <div class="product1_div">
        <div class="card product1_card col-lg-12 {{ $teamStore->theme == 1 ? 'store_products_dark' : '' }}">
            <div class="row">
                <div class="products_topic_div">
                    <b class="products_topic" style="position: relative; display: inline-block;">
                        {{ $storeProductCategory->category_name }}
                    </b>
                </div>
            </div>
            <div class="row">
                @if(isset($store_products[$storeProductCategory->id]) && $store_products[$storeProductCategory->id]->isNotEmpty())
                    @foreach ($store_products[$storeProductCategory->id] as $key => $product)
                        <div class="col-lg-4 col-md-6 col-sm-6 product_div px-1">
                            <div class="card {{ $teamStore->theme == 1 ? 'store_product_card_dark' : '' }}" style="border-radius: 12px; border: unset;">
                                <div>
                                    <div class="product_card">
                                        <div class="image_card p-1">
                                            <a href="{{ makeStoreDomainRoute('TeamStoreProductDetails/'.$product->id.((request()->get('view-only') === 'true') ? '?view-only=true' : '')) }}">
                                                <div class="swiper product-swiper">
                                                    <div class="swiper-wrapper">
                                                        @forelse($product->images as $img)
                                                            <div class="swiper-slide">
                                                                <img class="d-block w-100 product_image"
                                                                    src="{{ asset($img->url ?? 'assets/img/products/default-loading.gif') }}"
                                                                    alt="Product Image"
                                                                    onerror="this.src='{{ asset('assets/img/products/default-loading.gif') }}'">
                                                            </div>
                                                        @empty
                                                            <div class="swiper-slide">
                                                                <img class="d-block w-100 product_image"
                                                                    src="{{ asset('assets/img/products/default-loading.gif') }}"
                                                                    alt="Default Image">
                                                            </div>
                                                        @endforelse
                                                        <div class="swiper-pagination" style="bottom: 5px;"></div>
                                                    </div>
                                                </div>
                                            </a>
                                            @if ($product->mandotary == 1)
                                                <div class="required-badge" style="position: absolute;top: 6%;right: 8%;background-color: #e51111;color: white;padding: 2px 10px;font-size: 12px;border-radius: 5px;z-index:99">
                                                    Required
                                                </div>
                                            @endif
                                            <div class="like_tag" style="position: absolute; top: 12px; right: 20px; display:none;">
                                                <img style="width: 22px;" src="{{ asset('argon/img/icons/customer_portal/heart.png') }}" alt="">
                                            </div>
                                        </div>
                                        <div class="product_name mt-1 p-1" style="text-align: center;min-height: 4.2rem;">
                                            <a href="{{ makeStoreDomainRoute('TeamStoreProductDetails/'.$product->id.((request()->get('view-only') === 'true') ? '?view-only=true' : '')) }}" tooltip="{{ $product->product_name }}"
                                               class="product-link {{ $teamStore->theme == 1 ? 'store_product_name_dark' : '' }}"
                                               style="overflow: hidden; text-overflow: ellipsis; max-width: 100%; font-size: 15px; color: rgb(78, 78, 78);">
                                                {{ $product->product_name }}
                                            </a>
                                            @php
                                                $additionSum = $product->priceAdditions->sum('addition_amount');
                                            @endphp
                                            <p class="product-link font_color mb-1 {{ $teamStore->theme == 1 ? 'store_product_name_dark' : '' }}" style="font-size: 1.5rem;">
                                                ${{ number_format(($product->default_price + $additionSum), 2) }}
                                            </p>
                                        </div>
                                        <div class="enquiry_tab mt-1 mb-3" style="text-align: center;">
                                            @if(!(request()->has('view-only') && request()->get('view-only') == 'true'))
                                                <button class="btn btn-success input_width font_size13 add_cart_btn" type="button" style="background-color: {{ $primaryColor }}; border: unset;" value="{{ $product->id }}">
                                                    Quick Add To Cart
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach

                @else
                    <div class="col-12 text-center py-3">
                        <p class="text-muted">No products available in this category.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
    @endif
@endforeach



</div>
@include('pages.customer_team_store.layouts.footer')

<div class="modal fade" id="sizesModal" tabindex="-1" role="dialog" aria-labelledby="sizesModalLabel" aria-hidden="true">
    <div class="modal-dialog " role="document">
        <div class="modal-content  {{ $teamStore->theme == 1 ? 'modal_dark' : '' }}">
            <div class="modal-header">
                <input type="hidden" id="modal_product_id" value="">
                <h5 class="modal-title  {{ $teamStore->theme == 1 ? 'modal_dark' : '' }}" id="sizesModalLabel">Set Sizes</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span class=" {{ $teamStore->theme == 1 ? 'modal_dark' : '' }}" aria-hidden="true">&times;</span>
                </button>
            </div>
                <div class="modal-body" id="sizesModalBody">
                </div>
            <div class="modal-footer modal_footer">
                <button type="button" class="btn btn-primary updateCartProductDetails" data-saving-type="size" style="background-color: {{ $teamStore->primary_color}}; border: unset;">ADD TO CART</button>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="sizesModalBundle" tabindex="-1" role="dialog" aria-labelledby="sizesModalBundleLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
    <div class="modal-content {{ $teamStore->theme == 1 ? 'modal_dark' : '' }}">
      <div class="modal-header">
        <h5 class="modal-title {{ $teamStore->theme == 1 ? 'modal_dark' : '' }}" id="sizesModalBundleLabel">
          Set Bundle Sizes
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span class="{{ $teamStore->theme == 1 ? 'modal_dark' : '' }}" aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body" id="sizesModalBundleBody" style="max-height: 75vh; overflow-y: auto;padding: 1rem !important;">
      </div>

      <div class="modal-footer modal_footer">
        <button type="button" class="btn btn-primary updateCartBundleProductDetails" style="background-color: {{ $teamStore->primary_color }}; border: unset;">
          ADD TO CART
        </button>
      </div>
    </div>
  </div>
</div>
<div class="modal fade" id="display_available_numbers" tabindex="-1" role="dialog" aria-labelledby="availableNumbersLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content {{ $teamStore->theme == 1 ? 'modal_dark' : '' }}">
            <div class="modal-header">
                <h5 class="modal-title {{ $teamStore->theme == 1 ? 'modal_dark' : '' }}" id="availableNumbersLabel">
                    Number List
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span class="{{ $teamStore->theme == 1 ? 'modal_dark' : '' }}" aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body row" style="margin: unset;">
                <div class="col-md-12 pl-1">
                    <label class="checkbox-container" style="width: 4rem;background-color: #f3d8d8;color: #e7a3a3;border: 1px solid #e7a3a3;">
                        Excluded
                    </label>
                    <label class="checkbox-container" style="width: 4rem;background-color: #d8f3db;color: #77db9f;border: 1px solid #77db9f;">
                        Ordered
                    </label>
                    <label class="checkbox-container" style="width: 4rem;">
                        Available
                    </label>
                </div>
                <div class="container" style="border: none !important;padding:5px">
                    <div class="card" style="border: 1px solid lightgrey;min-height: 10rem;display: inline-block;max-height: 25rem;overflow-x: scroll;min-width: 100%;" id="availableNumbersBody">

                    </div>
                </div>
            </div>
            <div class="modal-footer modal_footer">
                <button type="button" class="btn btn-secondary" style="width: 4rem;" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>


<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<script>
        $(document).on('click', '.plus-btn3', function () {
            let sizeId = $(this).data('size-id');
            let $input = $(`#size-${sizeId}`);
            let currentVal = parseInt($input.val()) || 0;
            $input.val(currentVal + 1).trigger('change');
        });

        $(document).on('click', '.minus-btn3', function () {
            let sizeId = $(this).data('size-id');
            let $input = $(`#size-${sizeId}`);
            let currentVal = parseInt($input.val()) || 0;
            if (currentVal > 0) {
                $input.val(currentVal - 1).trigger('change');
            }
        });
        $(document).on('click', '.minus-btn4', function () {
            let sizeId = $(this).data('size-id');
            let $input = $(`#bundle-size-${sizeId}`);
            let currentVal = parseInt($input.val()) || 0;
            if (currentVal > 0) {
                $input.val(currentVal - 1).trigger('change');
            }
        });
        $(document).on('click', '.plus-btn4', function () {
            let sizeId = $(this).data('size-id');
            let $input = $(`#bundle-size-${sizeId}`);
            let currentVal = parseInt($input.val()) || 0;
            $input.val(currentVal + 1).trigger('change');
        });
    document.addEventListener("DOMContentLoaded", function () {
        document.querySelectorAll('.product-swiper').forEach(function (el) {
            const swiper = new Swiper(el, {
                loop: true,
                effect: 'fade',
                fadeEffect: { crossFade: true },
                pagination: {
                    el: el.querySelector('.swiper-pagination'),
                    clickable: true,
                },
                grabCursor: true,
                autoplay: false,
            });

            el.addEventListener('mouseenter', function () {
                swiper.params.autoplay = {
                    delay: 1000,
                    disableOnInteraction: false
                };
                swiper.autoplay.start();
            });

            el.addEventListener('mouseleave', function () {
                swiper.autoplay.stop();
                swiper.slideToLoop(0, 500);
            });
        });
    });
</script>



<script>
    $(document).ready(function () {

        $('.add_cart_btn').on('click', function (event) {
            event.preventDefault();

            const productId = $(this).val();

            $('#modal_product_id').val(productId);

            // Step 1: Fetch product sizes first
            $.ajax({
                url: "{{ makeStoreDomainRoute('getProductSizes') }}",
                method: 'POST',
                data: {
                    product_id: productId,
                    store_id: '{{ $store->id }}',
                    _token: '{{ csrf_token() }}'
                },
                beforeSend: function () {
                    $(".se-pre-con").fadeIn('slow');
                },
                success: function (response) {

                let sizesHtml = ``;

                /* -----------------------------------------
                SUB TEAM DROPDOWN
                ------------------------------------------ */
                const subTeamInfo = @json($sub_team_info);
                let subTeamSelect = ``;

                if (subTeamInfo && subTeamInfo.options) {
                    let optionsArray = [];
                    try {
                        optionsArray = JSON.parse(subTeamInfo.options);
                    } catch (e) {
                        console.error("Invalid JSON in subTeamInfo.options:", e);
                    }

                    if (optionsArray.length > 0) {
                        subTeamSelect = `
                            <div class="px-3 pb-3">
                            <label class="size_name_lable fw-semibold">Sub Team</label>
                            <select class="form-control size-dropdown subTeam" id="subTeam" required>
                                <option value="">Select a sub team</option>
                                ${optionsArray.map(opt => `<option value="${opt}">${opt}</option>`).join('')}
                            </select>
                        </div>
                        `;
                    }
                }

                /* -----------------------------------------
                CUSTOMIZE NAME / NUMBER
                ------------------------------------------ */

                const IND_NAME = response.product.individual_name_details;
                const IND_NUM = response.product.individual_number_details;

                let commentSection = ``;
                let customizeName = ``;
                let customizeNumber = ``;

                if (response.product.set_individual_name == 1 || response.product.set_individual_number == 1) {
                    commentSection = `<span class="font_size13 fw-bold p-2 d-block">Customize Item</span>`;
                }

                // Name field
                if (response.product.set_individual_name == 1 && IND_NAME) {
                    customizeName = `
                        <div class="px-3 pb-2">
                            <span class="font_size13 fw-semibold">Add Name</span>
                            <input
                                type="text"
                                class="form-control text_input input_width customize_name_single ind-name mt-1
                                {{ $teamStore->theme == 1 ? 'input_dark' : '' }}"
                                data-product-id="${response.product.id}"
                                id="customize_name_single_${response.product.id}"
                                maxlength="${IND_NAME.name_character_limit ?? 10}"
                                title="Character Limit : ${(IND_NAME.name_character_limit ?? 10)}"
                                data-bs-toggle="tooltip"
                                data-bs-html="true"
                                ${IND_NAME.name_required == 1 ? 'required' : ''}
                            >
                            ${IND_NAME.name_not_for_printing == 1
                                ? `<span class="text-danger" style="font-size:.8rem;">(Not for printing)</span>`
                                : ''}
                        </div>
                    `;
                }

                // Number field
                if (response.product.set_individual_number == 1 && IND_NUM) {
                    customizeNumber = `
                        <div class="px-3 pb-3">
                            <span class="font_size13 fw-semibold">Add Number</span>
                            <input
                                type="${IND_NUM.number_type === 'custom' ? 'text' : 'number'}"
                                class="form-control number_input input_width customize_number_single ind-number mt-1
                                {{ $teamStore->theme == 1 ? 'input_dark' : '' }}"
                                data-product-id="${response.product.id}"
                                id="customize_number_single_${response.product.id}"
                                maxlength="${IND_NUM.max_number_count ?? 5}"
                                min="0"
                                data-bs-toggle="tooltip"
                                data-bs-html="true"
                                title="Number Range : ${(IND_NUM.min_number ?? 0)} to ${(IND_NUM.max_number ?? 0)}
                                    <br>Number Count : ${(IND_NUM.min_number_count ?? 0)} to ${(IND_NUM.max_number_count ?? 0)}"
                                ${IND_NUM.number_required == 1 ? 'required' : ''}
                            >
                            <a href="#" class="gray_font view_available_numbers" data-product-id="${response.product.id}">
                                View number list
                            </a>
                        </div>
                    `;
                }

                /* -----------------------------------------
                SIZE + QUANTITY SECTION
                ------------------------------------------ */

                let sizeQtySection = ``;

                if (response.product.sizes && response.product.sizes.length > 0) {

                    sizeQtySection = `
                        <div class="px-3 pb-3">
                            <label class="size_name_lable fw-semibold">Select Size</label>
                            <select class="form-control size-dropdown mt-1" id="size-dropdown-${response.product.id}">
                                <option value="">-- Select Size --</option>
                                ${response.product.sizes.map(el =>
                                    el.size ? `<option value="${el.size_id}">${el.size.size_name}</option>` : ``
                                ).join('')}
                            </select>
                        </div>

                        <div class="px-3 pb-3">
                            <label class="size_name_lable fw-semibold">Quantity</label>

                            <div class="input-group mt-1" style="max-width:160px;">
                                <button type="button"
                                    class="btn btn-outline-secondary single-minus {{ $teamStore->theme == 1 ? 'minPus_btn_dark' : '' }}">
                                    -
                                </button>

                                <input type="number"
                                    min="${response.product.moq}"
                                    step="1"
                                    data-product-id="${response.product.id}"
                                    value="${response.product.moq}"
                                    class="form-control text-center single-qty sizes_inputs number_input {{ $teamStore->theme == 1 ? 'input_dark' : '' }}"
                                    style="height:38px;">

                                <button type="button"
                                    class="btn btn-outline-secondary single-plus {{ $teamStore->theme == 1 ? 'minPus_btn_dark' : '' }}">
                                    +
                                </button>
                            </div>
                        </div>
                    `;
                } else {
                    sizeQtySection = `<p class="text-danger px-3 pb-3">No sizes available for this product.</p>`;
                }

                /* -----------------------------------------
                COMBINE EVERYTHING
                ------------------------------------------ */
                sizesHtml =
                    subTeamSelect +
                    commentSection +
                    customizeName +
                    customizeNumber +
                    sizeQtySection;

                // Increase quantity
                $(document).on("click", ".single-plus", function () {
                    const input = $(this).siblings("input.single-qty");
                    const value = parseInt(input.val()) || 0;
                    const max = parseInt(input.attr("max"));

                    if (!isNaN(max) && value >= max) return;

                    input.val(value + 1).trigger("change");
                });

                // Decrease quantity
                $(document).on("click", ".single-minus", function () {
                    const input = $(this).siblings("input.single-qty");
                    const value = parseInt(input.val()) || 0;
                    const min = parseInt(input.attr("min")) || 0;

                    if (value <= min) {
                        input.val(min);
                        return;
                    }

                    input.val(value - 1).trigger("change");
                });

                $("#sizesModalBody").html(sizesHtml);
                $("#sizesModal").modal("show");
            },

                error: function (xhr) {
                    let errorMessage = "Failed to fetch product sizes. Please try again.";
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    Swal.fire({
                        position: 'top',
                        icon: 'error',
                        title: errorMessage,
                        showConfirmButton: false,
                        timer: 3000,
                        toast: true
                    });
                },
                complete: function () {
                    $(".se-pre-con").fadeOut('slow');
                }
            })
        });

        $(document).on('click', '.updateCartProductDetails', function() {

            let allValid = true;

            if($('#subTeam').length){
                if(!$('#subTeam').val()){
                    Swal.fire({
                        position: 'top',
                        icon: 'warning',
                        title: 'Please select a sub team.',
                        showConfirmButton: false,
                        timer: 2500,
                        toast: true
                    });
                    return;
                }
            }
            let allSizesSelected = true;

            $('.size-dropdown').each(function () {
                if ($(this).val() === "" || $(this).val() === null) {
                    allSizesSelected = false;
                    return false;
                }
            });

            if (!allSizesSelected) {
                Swal.fire({
                    position: 'top',
                    icon: 'warning',
                    title: 'Please select size for the product.',
                    showConfirmButton: false,
                    timer: 2500,
                    toast: true
                });
                return;
            }
            if($('.sizes_inputs').length === 0){
                Swal.fire({
                    position: 'top',
                    icon: 'warning',
                    title: 'No sizes available to add to cart.',
                    showConfirmButton: false,
                    timer: 2500,
                    toast: true
                });
                return;
            }
            if($('.sizes_inputs').length > 0){
                let totalQty = 0;
                $('.sizes_inputs').each(function() {
                    var qty = parseInt($(this).val()) || 0;
                    totalQty += qty;
                });
                if(totalQty === 0){
                    Swal.fire({
                        position: 'top',
                        icon: 'warning',
                        title: 'Please add selected size quantity to add to cart.',
                        showConfirmButton: false,
                        timer: 2500,
                        toast: true
                    });
                    return;
                }
            }

            $('#sizesModalBody').find('input[required], select[required], textarea[required]').each(function () {
                if ($(this).val().trim() == '') {
                    Swal.fire({
                        position: 'top',
                        icon: 'warning',
                        title: `Please fill required custom input fields.`,
                        showConfirmButton: false,
                        timer: 2500,
                        toast: true
                    });
                    $(this).focus();
                    allValid = false;
                    return false;
                }
            });

            if (!allValid) {
                return;
            }

            const productId = $('#modal_product_id').val();

            var sizesData = {};
            $('.sizes_inputs').each(function() {

                var productId = $(this).data('product-id');
                var sizeId = $('#size-dropdown-'+productId).val();
                var qty = parseInt($(this).val()) || 0;

                if (qty > 0) {
                    sizesData[sizeId] = qty;
                }
            });

            let bundleNumbers = {};

            $('.ind-number').each(function () {
                let productId = $(this).data('product-id');
                let value = $(this).val();

                if (productId) {
                    bundleNumbers[productId] = value;
                }
            });

            let bundleNames = {};

            $('.ind-name').each(function () {
                let productId = $(this).data('product-id');
                let value = $(this).val();

                if (productId) {
                    bundleNames[productId] = value;
                }
            });

            var subTeam = $('#subTeam').length ? $('#subTeam').val() : null;

            $.ajax({
                url: "{{ makeStoreDomainRoute('cartAddStore') }}",
                method: 'POST',
                data: {
                    product_id: productId,
                    store_id: '{{ $store->id }}',
                    sizes: sizesData,
                    sub_team: subTeam,
                    bundleNumbers: bundleNumbers,
                    bundleNames: bundleNames,
                    _token: '{{ csrf_token() }}'
                },
                beforeSend: function () {
                    $(".se-pre-con").fadeIn('slow');
                },
                success: function (response) {
                    updateCart();
                    $('#sizesModal').modal('hide');

                    Swal.fire({
                        position: 'top',
                        icon: response.success ? 'success' : 'warning',
                        title: response.message,
                        showConfirmButton: false,
                        timer: 4000,
                        toast: true
                    });
                },
                error: function (xhr) {
                    let errorMessage = "Failed to add product to cart. Please try again.";
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }

                    Swal.fire({
                        position: 'top',
                        icon: 'error',
                        title: errorMessage,
                        showConfirmButton: false,
                        timer: 2500,
                        toast: true
                    });
                },
                complete: function () {
                    $(".se-pre-con").fadeOut('slow');
                }
            });
        });

        $(document).on('click', '.updateCartBundleProductDetails', function() {

            let allValid = true;

            let productGroups = {};

            if($('#subTeamBundle').length){
                if(!$('#subTeamBundle').val()){
                    Swal.fire({
                        position: 'top',
                        icon: 'warning',
                        title: 'Please select a sub team.',
                        showConfirmButton: false,
                        timer: 2500,
                        toast: true
                    });
                    return;
                }
            }

            let allSizesSelected = true;

            $('.bundle-size-select').each(function () {
                if ($(this).val() === "" || $(this).val() === null) {
                    allSizesSelected = false;
                    return false; // stop loop immediately
                }
            });

            if (!allSizesSelected) {
                Swal.fire({
                    position: 'top',
                    icon: 'warning',
                    title: 'Please select size for all products.',
                    showConfirmButton: false,
                    timer: 2500,
                    toast: true
                });
                return;
            }

            if ($('.bundle-size-qty').length === 0) {
                Swal.fire({
                    position: 'top',
                    icon: 'warning',
                    title: 'No sizes available to add to cart.',
                    showConfirmButton: false,
                    timer: 2500,
                    toast: true
                });
                return;
            }

            $('.bundle-size-qty').each(function() {
                const productId = $(this).data('product-id');
                if (!productGroups[productId]) {
                    productGroups[productId] = [];
                }
                productGroups[productId].push($(this));
            });

            for (const [productId, inputs] of Object.entries(productGroups)) {
                let hasValidSize = false;

                inputs.forEach(input => {
                    const qty = parseInt($(input).val(), 10);
                    if (qty && qty > 0) {
                        hasValidSize = true;
                    }
                });

                if (!hasValidSize) {
                    allValid = false;
                    Swal.fire({
                        position: 'top',
                        icon: 'warning',
                        title: `You must select at least one size quantity for product each product in the bundle.`,
                        showConfirmButton: false,
                        timer: 2500,
                        toast: true
                    });
                    break;
                }
            }

            if (!allValid) return;

            $('#sizesModalBundleBody').find('input[required], select[required], textarea[required]').each(function () {
                if ($(this).val().trim() == '') {
                    Swal.fire({
                        position: 'top',
                        icon: 'warning',
                        title: `Please fill required custom input fields.`,
                        showConfirmButton: false,
                        timer: 2500,
                        toast: true
                    });
                    $(this).focus();
                    allValid = false;
                    return false;
                }
            });

            if (!allValid) {
                return;
            }

            var sizesData = {};

            $('.bundle-size-qty').each(function() {
                var productId = $(this).data('product-id');
                var sizeId = $('#bundle-size-select-'+productId).val();
                var qty = parseInt($(this).val()) || 0;
                if (qty > 0){
                    if (!sizesData[productId]) {
                        sizesData[productId] = {};
                    }
                    sizesData[productId][sizeId] = qty;
                }
            });

            let bundleNumbers = {};

            $('.bundle-numbers').each(function () {
                let productId = $(this).data('product-id');
                let value = $(this).val();

                if (productId) {
                    bundleNumbers[productId] = value;
                }
            });

            let bundleNames = {};

            $('.bundle-names').each(function () {
                let productId = $(this).data('product-id');
                let value = $(this).val();

                if (productId) {
                    bundleNames[productId] = value;
                }
            });

            var subTeam = $('#subTeamBundle').length ? $('#subTeamBundle').val() : null;

            $.ajax({
                url: "{{ makeStoreDomainRoute('cartAddBundleStore') }}",
                method: 'POST',
                data: {
                    store_id: '{{ $store->id }}',
                    bundle_sizes: sizesData,
                    bundleNumbers: bundleNumbers,
                    bundleNames: bundleNames,
                    sub_team: subTeam,
                    _token: '{{ csrf_token() }}'
                },
                beforeSend: function () {
                    $(".se-pre-con").fadeIn('slow');
                },
                success: function (response) {
                    updateCart();
                    $('#sizesModalBundle').modal('hide');

                    Swal.fire({
                        position: 'top',
                        icon: response.success ? 'success' : 'warning',
                        title: response.message,
                        showConfirmButton: false,
                        timer: 4000,
                        toast: true
                    });
                },
                error: function (xhr) {
                    let errorMessage = "Failed to add bundle to cart. Please try again.";
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }

                    Swal.fire({
                        position: 'top',
                        icon: 'error',
                        title: errorMessage,
                        showConfirmButton: false,
                        timer: 2500,
                        toast: true
                    });
                },
                complete: function () {
                    $(".se-pre-con").fadeOut('slow');
                }
            });
        });


        $(document).on('click', '.add-bundle', function() {
            let productIds = $(this).data('product-ids');
            $.ajax({
                url: "{{ makeStoreDomainRoute('getBundleProductSizes') }}",
                method: 'POST',
                data: {
                    product_ids: productIds,
                    store_id: '{{ $store->id }}',
                    _token: '{{ csrf_token() }}'
                },
                beforeSend: function () {
                    $(".se-pre-con").fadeIn('slow');
                },
                success: function (response) {
                    const assetBase = "{{ asset('') }}";

                    if (response.products && response.products.length > 0) {
                        let sizesHtml = ``;

                        var subTeamInfo = @json($sub_team_info);
                        var subTeamSelect = '';

                        // Build sub-team dropdown
                        if (subTeamInfo && subTeamInfo.options) {
                            let optionsArray = [];
                            try {
                                optionsArray = JSON.parse(subTeamInfo.options);
                            } catch (e) {
                                console.error("Invalid JSON in subTeamInfo.options:", e);
                            }

                            if (optionsArray.length > 0) {
                                subTeamSelect += `
                                    <div class="bundle-product-section mb-2" style="border-bottom: 1px solid #e4e4e4;">
                                        <div class="mb-3">
                                            <span class="font_size13">Sub Team</span><br>
                                            <div class="size_div" style="border: 1px solid #b3b3b3; padding: .1rem;">
                                                <select class="size_selection subTeam" id="subTeamBundle" required>
                                                    <option value="">Select a sub team</option>
                                                    ${optionsArray.map(option => `
                                                        <option value="${option}">${option}</option>
                                                    `).join('')}
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                `;
                            }
                        }

                        sizesHtml += subTeamSelect;

                        // Loop products
                        response.products.forEach(product => {

                            let customizeName = '';
                            let customizeNumber = '';
                            let commentSection = '';

                            commentSection = (product.set_individual_name == 1 || product.set_individual_number == 1)
                                ? `<div class="col-md-12"><span class="font_size13" style="font-weight: 700;">Customize Item</span></div>`
                                : '';

                            // Customize Name
                            if (product.individual_name_details && product.set_individual_name == 1) {
                                customizeName = `
                                    <div class="col-md-3">
                                        <span class="font_size13">Add Name</span><br>
                                        <input
                                            title="Character Limit : ${(product.individual_name_details.name_character_limit ?? 10)}"
                                            data-bs-toggle="tooltip"
                                            data-bs-html="true"
                                            type="text"
                                            data-product-id="${product.id}"
                                            id="customize_name_single_${product.id}"
                                            class="form-control text_input input_width customize_name_single bundle-names"
                                            maxlength="${(product.individual_name_details.name_character_limit ?? 10)}"
                                            ${(product.individual_name_details.name_required == 1) ? 'required' : ''}
                                        >
                                        ${(product.individual_name_details.name_not_for_printing == 1)
                                            ? `<span class="text-danger" style="font-size: .8rem;">(Not for printing)</span>`
                                            : ''}
                                    </div>
                                `;
                            }

                            // Customize Number
                            if (product.individual_number_details && product.set_individual_number == 1) {
                                customizeNumber = `
                                    <div class="col-md-3">
                                        <span class="font_size13">Add Number</span><br>
                                        <input
                                            title="Number Range : ${(product.individual_number_details.min_number ?? 0)} to ${(product.individual_number_details.max_number ?? 0)} <br>
                                            Number Count : ${(product.individual_number_details.min_number_count ?? 0)} to ${(product.individual_number_details.max_number_count ?? 0)}"
                                            data-bs-toggle="tooltip"
                                            data-bs-html="true"
                                            data-product-id="${product.id}"
                                            type="${(product.individual_number_details.number_type === 'custom') ? 'text' : 'number'}"
                                            class="form-control number_input input_width customize_number_single bundle-numbers"
                                            id="customize_number_single_${product.id}"
                                            maxlength="${(product.individual_number_details.max_number_count ?? 5)}"
                                            min="0"
                                            ${(product.individual_number_details.number_required == 1) ? 'required' : ''}
                                        >
                                        <a href="#" data-product-id="${product.id}" class="gray_font view_available_numbers">View number list</a>
                                    </div>
                                `;
                            }

                            // Product image
                            let imageUrl = (product.images && product.images.length > 0)
                                ? assetBase + product.images[0].url
                                : assetBase + 'assets/img/products/default-loading.gif';

                            // PRODUCT BLOCK
                            sizesHtml += `
                                <div class="bundle-product-section mb-2" style="border-bottom: 1px solid #e4e4e4;">
                                    <div class="d-flex align-items-center mb-2" style="padding-bottom: 8px;">
                                        <img src="${imageUrl}"
                                            alt="${product.product_name}"
                                            style="width: auto; height: 4rem; object-fit: cover; border-radius: 4px; margin-right: 10px;">
                                        <h5 class="mb-0" style="font-size: 15px;">${product.product_name}</h5>
                                    </div>

                                    <div class="row mb-3">
                                        ${commentSection}
                                        ${customizeName}
                                        ${customizeNumber}
                                        ${product.sizes && product.sizes.length > 0 ? `
                                            <div class="col-md-3">
                                                <label class="font_size13 mb-1">Select Size</label>
                                                <select class="form-control bundle-size-select" id="bundle-size-select-${product.id}">
                                                    <option value="">Choose size</option>
                                                    ${product.sizes.map(s => `
                                                        <option value="${s.size_id}">${s.size.size_name}</option>
                                                    `).join('')}
                                                </select>
                                            </div>

                                            <div class="col-md-3">
                                                <label class="font_size13 mb-1">Quantity</label>

                                                <div class="input-group mt-1" style="max-width:160px;">
                                                    <button type="button"
                                                        class="btn btn-outline-secondary bundle-qty-minus {{ $teamStore->theme == 1 ? 'minPus_btn_dark' : '' }}">
                                                        -
                                                    </button>

                                                    <input type="number"
                                                        min="${product.moq}"
                                                        step="1"
                                                        value="${product.moq}"
                                                        data-product-id="${product.id}"
                                                        class="form-control text-center bundle-size-qty sizes_inputs number_input {{ $teamStore->theme == 1 ? 'input_dark' : '' }}"
                                                        style="height:38px;">

                                                    <button type="button"
                                                        class="btn btn-outline-secondary bundle-qty-plus {{ $teamStore->theme == 1 ? 'minPus_btn_dark' : '' }}">
                                                        +
                                                    </button>
                                                </div>
                                            </div>
                                        ` : `<p style="color:red;">No sizes available for this product.</p>`}
                                    </div>
                                </div>
                            `;
                        });

                        $('#sizesModalBundleBody').html(sizesHtml);
                    } else {
                        $('#sizesModalBundleBody').html(`<p style="color:red;">No products or sizes available in this bundle.</p>`);
                    }

                    // Increase bundle quantity
                    $(document).on("click", ".bundle-qty-plus", function () {
                        const input = $(this).siblings("input");
                        const value = parseInt(input.val(), 10) || 0;
                        const max = parseInt(input.attr("max"), 10);

                        if (!isNaN(max) && value >= max) return;

                        input.val(value + 1).trigger('change');
                    });

                    // Decrease bundle quantity
                    $(document).on("click", ".bundle-qty-minus", function () {
                        const input = $(this).siblings("input");
                        const value = parseInt(input.val(), 10) || 0;
                        const min = parseInt(input.attr("min"), 10) || 0;

                        if (value <= min) {
                            input.val(min);
                            return;
                        }

                        input.val(value - 1).trigger('change');
                    });


                    $('#sizesModalBundle').modal('show');
                },

                error: function (xhr) {
                    let errorMessage = "Failed to fetch product sizes. Please try again.";
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    Swal.fire({
                        position: 'top',
                        icon: 'error',
                        title: errorMessage,
                        showConfirmButton: false,
                        timer: 3000,
                        toast: true
                    });
                },
                complete: function () {
                    $(".se-pre-con").fadeOut('slow');
                }
            });
        });


        var closeDateUTC = new Date('{{ $store->close_date }}');

        var closeDatePST = new Date(closeDateUTC.toLocaleString('en-US', { timeZone: 'America/Los_Angeles' }));

        function updateCountdown() {
            var nowUTC = new Date();
            var nowPST = new Date(nowUTC.toLocaleString('en-US', { timeZone: 'America/Los_Angeles' }));

            var distance = closeDatePST - nowPST;

            if (distance < 0) {
                $('#days').text('00');
                $('#hrs').text('00');
                $('#mins').text('00');
                $('#sec').text('00');
                return;
            }

            var days = Math.floor(distance / (1000 * 60 * 60 * 24));
            var hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            var seconds = Math.floor((distance % (1000 * 60)) / 1000);

            $('#days').text(String(days).padStart(2, '0'));
            $('#hrs').text(String(hours).padStart(2, '0'));
            $('#mins').text(String(minutes).padStart(2, '0'));
            $('#sec').text(String(seconds).padStart(2, '0'));
        }


            updateCountdown();

            setInterval(updateCountdown, 1000);

    });

    $(document).on('change', '.customize_name_single', function() {
        validateInputName($(this));
    });
    $(document).on('change','.customize_number_single', function() {
        validateInputNumber($(this));
    });
    $(document).on("click", ".view_available_numbers", function (e) {
        updateAvailableNumbers($(this));
    });
    function updateAvailableNumbers(inputElement) {

        var $subTeamInput = inputElement.closest('.modal-body').find('.subTeam');
        var productId = inputElement.data('product-id');

        if ($subTeamInput.length && $subTeamInput.val() === '') {
            Swal.fire({
                position: 'top',
                icon: 'error',
                title: 'Please select sub team first',
                showConfirmButton: false,
                timer: 4000,
                toast: true
            });
            return;
        }
        $(".se-pre-con").fadeIn('slow');

        var subTeam = ($subTeamInput.length && $subTeamInput.val() !== '') ? $subTeamInput.val() : null;

        $.ajax({
            url: "{{ makeStoreDomainRoute('get_available_numbers') }}",
            method: 'GET',
            data: {
                'store_product_id': productId,
                'sub_team': subTeam,
                "_token": "{{ csrf_token() }}"
            },
            success: function(response) {

                var availableNumbersBody = $('#availableNumbersBody');
                availableNumbersBody.empty();

                var numberList = response.number_list;
                var orderedNumbers = response.orderedNumbers;
                var exclusiveNumbers = response.exclusiveNumbers;
                var productNumberDetails = response.store_product_details.individual_number_details;

                // $('#customize_number_single').attr('maxLength', response.max_number_count ?? 5);

                if (productNumberDetails.number_type != "custom") {
                    $.each(numberList, function(index, number) {
                        var isOrderedExists = orderedNumbers.find(function(item) {
                            return String(item) === String(number) && response.numberExlusive == 1;
                        });

                        var isExclusive = exclusiveNumbers.find(function(item) {
                            return String(item) === String(number);
                        });

                        var styleText = ``;

                        if (isOrderedExists) {
                            styleText = `background-color: #d8f3db;color: #77db9f;border: 1px solid #77db9f;`;
                        }
                        if (isExclusive) {
                            styleText = `background-color: #f3d8d8;color: #e7a3a3;border: 1px solid #e7a3a3;`;
                        }

                        var className = isOrderedExists || isExclusive ? 'disabled' : '';

                        var content = `
                        <label class="checkbox-container ${className}" style="${styleText}" value="${number}">
                            <input type="checkbox" name="numbers[]" value="${number}" ${className}>
                            ${number}
                        </label>`;

                        $('#availableNumbersBody').append(content);
                        });
                }else{
                    $.each([...orderedNumbers, ...exclusiveNumbers], function(index, number) {
                        var isOrderedExists = orderedNumbers.find(function(item) {
                            return String(item) === String(number) && response.numberExlusive == 1;
                        });

                        var isExclusive = exclusiveNumbers.find(function(item) {
                            return String(item) === String(number);
                        });

                        var styleText = ``;

                        if (isOrderedExists) {
                            styleText = `background-color: #d8f3db;color: #77db9f;border: 1px solid #77db9f;`;
                        }
                        if (isExclusive) {
                            styleText = `background-color: #f3d8d8;color: #e7a3a3;border: 1px solid #e7a3a3;`;
                        }

                        var className = isOrderedExists || isExclusive ? 'disabled' : '';

                        var content = `
                        <label class="checkbox-container ${className}" style="${styleText}" value="${number}">
                            <input type="checkbox" name="numbers[]" value="${number}" ${className}>
                            ${number}
                        </label>`;

                        $('#availableNumbersBody').append(content);
                    });
                }

                $(".se-pre-con").fadeOut('slow');


                $('#availableNumbersBody input[type="checkbox"]').change(function() {
                    if ($(this).is(':checked')) {

                        $('#availableNumbersBody input[type="checkbox"]').not(this).prop('checked', false).closest('label').removeClass('checked');
                        $('#customize_number_single_'+productId).val($(this).val()).trigger('change');
                        // $(this).closest('label').addClass('checked');
                        $('#display_available_numbers').modal('hide');

                    } else {

                        // $(this).closest('label').removeClass('checked');
                        $('#customize_number_single_'+productId).val('');
                        $('#display_available_numbers').modal('hide');

                    }
                });

                $('#display_available_numbers').modal('show');
            },
            error: function(xhr) {
                console.error('Failed to fetch available numbers:', xhr.responseText);
                $(".se-pre-con").fadeOut('slow');
            }
        });
    }
    function validateInputName(inputElement) {

        var value = inputElement.val();
        var subTeamInput = inputElement.closest('.modal-body').find('.subTeam');
        var productId = inputElement.data('product-id');

        if (subTeamInput.length && subTeamInput.val() === '') {
            $(".se-pre-con").fadeOut('slow');
            Swal.fire({
                position: 'top',
                icon: 'error',
                title: 'Please select sub team first',
                showConfirmButton: false,
                timer: 4000,
                toast: true
            });

            return;
        }

        var subTeam = (subTeamInput.length && subTeamInput.val() !== '') ? subTeamInput.val() : null;

        var inputData = {
            customName: value,
            sub_team: subTeam,
            store_product_id: productId,
            _token: "{{ csrf_token() }}"
        };

        $(".se-pre-con").fadeIn('slow');

        $.ajax({
            url: "{{ makeStoreDomainRoute('validateCustomerInputName') }}",
            method: 'POST',
            data: inputData,
            success: function(response) {
                $('#customize_name_single_'+productId).removeClass('is-invalid').addClass('is-valid').val(value);
                $(".se-pre-con").fadeOut('slow');
            },
            error: function(xhr) {
                var response = xhr.responseJSON;
                console.error('Validation failed:', response?.error || 'Unknown error');
                $('#customize_name_single_'+productId).removeClass('is-valid').addClass('is-invalid').val(value);
                $(".se-pre-con").fadeOut('slow');

                Swal.fire({
                    position: 'top',
                    icon: 'warning',
                    title: response?.error || 'Invalid name',
                    showConfirmButton: false,
                    timer: 4000,
                    toast: true
                });
            }
        });
    }
    function validateInputNumber(inputElement) {

        var value = inputElement.val();
        var subTeamInput = inputElement.closest('.modal-body').find('.subTeam');
        var productId = inputElement.data('product-id');

        if (subTeamInput.length && subTeamInput.val() === '') {
            $(".se-pre-con").fadeOut('slow');
            Swal.fire({
                position: 'top',
                icon: 'error',
                title: 'Please select sub team first',
                showConfirmButton: false,
                timer: 4000,
                toast: true
            });
            return;
        }

        var subTeam = (subTeamInput.length && subTeamInput.val() !== '') ? subTeamInput.val() : null;

        var inputData = {
            customNumber: value,
            team_name: subTeam,
            store_product_id: productId,
            _token: "{{ csrf_token() }}"
        };

        $(".se-pre-con").fadeIn('slow');

        $.ajax({
            url: "{{ makeStoreDomainRoute('validateCustomerInputNumber') }}",
            method: 'POST',
            data: inputData,
            success: function(response) {
                console.log(response);
                $('.checkbox-container.checked').removeClass('checked');

                $('#customize_number_single_'+productId).removeClass('is-invalid').addClass('is-valid').val(value);
                $(".se-pre-con").fadeOut('slow');
            },
            error: function(xhr) {
                var response = xhr.responseJSON;
                console.error('Validation failed:', response?.error || 'Unknown error');

                $('#customize_number_single_'+productId).removeClass('is-valid').addClass('is-invalid').val(value);
                $(".se-pre-con").fadeOut('slow');

                Swal.fire({
                    position: 'top',
                    icon: 'warning',
                    title: response?.error || 'Invalid number',
                    showConfirmButton: false,
                    timer: 4000,
                    toast: true
                });
            }
        });
    }
</script>

@if(session('success'))
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            Swal.fire({
                icon: "success",
                title: "Success!",
                text: "{{ session('success') }}",
                showConfirmButton: false,
                timer: 3000
            });
        });
    </script>
@endif

@if(session('error'))
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            Swal.fire({
                icon: "error",
                title: "Error!",
                text: "{{ session('error') }}",
                showConfirmButton: false,
                timer: 3000
            });
        });
    </script>
@endif
