<style>
    .primary_logo_footer {
        width: auto;
        height: auto;
        max-width: 28rem;
        max-height: 10rem;
    }
    .email_con_details {
        text-align: center;
        padding: 3%;
        padding-top: 10px;
        color: {{ $teamStore->footer_text_color ?? '#717070' }};
    }

    /* Theme colour change */
    .input_dark {
        background-color: transparent !important;
        color: white !important;
    }
    .font_color_footer{
        font-size: 1.1rem;
        color: {{ $teamStore->footer_text_color ?? '#717070' }};
    }
    .gray_font_footer{
        font-size: 1rem;
    }
    /* End Theme colour change */
</style>
@php
    $secondaryColor = $teamStore->secondary_color ? $teamStore->secondary_color : 'rgb(242, 242, 242)';
@endphp

@include('pages.customer_team_store.home.subscriber_modal')

<footer class="col common-footer py-5 {{ $teamStore->theme == 1 ? 'top_nav_dark' : '' }}" style=" margin-top: 25px; background-color: {{ $secondaryColor }};">
    <div class="section_new">
        <div class="col-lg-12 col-12">
            <div class="row" style="margin: unset;">
                <div class="col-lg-4 d-flex align-items-center justify-content-center">
                    <a href="{{ makeStoreDomainRoute($store->direct_access_url.(request()->has('view-only') && request()->query('view-only') == 'true' ? '?view-only=true' : '')) }}">
                        <img src="{{ asset($teamStore->primary_logo ?  : 'assets/img/teamStore/logo_dark.png') }}"   onerror="this.onerror=null; this.src='{{ asset('assets/img/teamStore/logo_dark.png') }}';" alt="image" class="primary_logo_footer">
                    </a>
                </div>
                <div class="col-lg-4 d-flex align-items-center justify-content-center">
                    <div style="display: flex; justify-content: center; padding-top: 20px;" class="row">
                        <div class="email_con_details" style="padding-left: unset;">
                            <b>Write Us</b> <br>
                            <a href="mailto:{{$store->service_email ? $store->service_email : 'teamstore@encr.co'}}" class="font_color_footer">{{$store->service_email ? $store->service_email : 'teamstore@encr.co'}}</a>
                        </div>
                        <div class="email_con_details">
                            <b>Call Us</b> <br>
                            <span class="font_color_footer">{{$store->service_phone ? $store->service_phone : '+1 888-501-4999'}}</span>
                        </div>
                        <div class="email_con_details">
                            <b>Visit Us</b> <br>
                            <a href="https://www.google.com/maps/search/?api=1&query=891+4th+St,+San+Rafael,+CA+94901,+USA"
                            target="_blank"
                            class="font_color_footer">
                                891 4th St, San Rafael, CA 94901, USA
                            </a>
                        </div>
                    </div>

                </div>
                <div class="col-lg-4 justify-content-center">
                    <div style="text-align: center; padding-top: 25px;">
                        <b class="font_color_footer">Don’t Miss Out</b>
                    </div>

                    <div style="text-align: center; padding-top: 5px; color: gray;">
                        <span class="font_color_footer">Subscribe to our mailing list and we'll keep you updated with the latest collections, exclusive offers, and promotions.</span>
                        {{-- <span class="gray_font_footer"> </span> --}}
                    </div>
                    @php
                        $primaryColor = $teamStore->primary_color ? $teamStore->primary_color : '#47D6B6';
                    @endphp
                    <div style="display: flex; justify-content: center; padding-top: 25px; color: gray;" class="row">
                        <input type="email" id="team-store-subscriber" class="form-control {{ $teamStore->theme == 1 ? 'input_dark' : '' }}" style="width: 250px;">
                        <button class="btn btn-success sub_btn" id="team-store-subscriber-btn" type="button" style="margin-left: 20px; background-color: {{ $primaryColor }}; border: unset;">Subscribe</button>
                    </div>
                    <div class="row" style="display: flex; justify-content: center; padding-top: 30px; padding-bottom: 30px;">
                        <a href="https://www.facebook.com/encrcstm" target="_blank" style=" padding-right: 10px;">
                            <i class="fa fa-facebook-square font_color_footer" aria-hidden="true" style="font-size: 2rem;"></i>
                        </a>
                        <a href="https://www.instagram.com/encrcstm" target="_blank" style=" padding-left: 10px;">
                            <i class="fa fa-instagram ml-3 font_color_footer" aria-hidden="true" style="font-size: 2rem;"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</footer>

