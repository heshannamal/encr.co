<style>
    .h4.page-title {
        font-weight: 500;
        font-size: 1.5rem;
        padding-left: 15px;
        color: #707172 !important;
    }
    .notification-link .nav-link {
        color: #767778;
        position: relative;
    }
    .notification-link .nav-link:hover,
    .notification-link .nav-link:focus {
        background-color: transparent !important;
    }
    .notification-link .navbar-counter-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        overflow: visible;
    }
    .navbar-icon-wrapper {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        overflow: visible;
    }
    .navbar-icon-wrapper > i {
        font-size: 25px;
        transition: transform .2s ease;
    }
    .navbar-counter-link:hover .navbar-icon-wrapper > i {
        transform: scale(1.08);
    }
    #navbar-main .navbar-icon-wrapper .navbar-count-badge {
        position: absolute;
        top: -6px;
        right: -8px;
        left: auto;
        bottom: auto;
        min-width: 20px;
        min-height: 20px;
        height: 20px;
        padding: 0 4px;
        margin: 0;
        box-sizing: border-box;
        background: #df0029;
        color: #fff;
        border: 2px solid #fff;
        border-radius: 999px;
        font-size: 10px;
        font-weight: 700;
        line-height: 16px;
        text-align: center;
        white-space: nowrap;
        z-index: 10;
        pointer-events: none;
        box-shadow: 0 2px 5px rgba(223, 0, 41, .2);
        animation: navbarBadgeIn .22s ease-out;
    }
    #navbar-main .navbar-count-badge[hidden] {
        display: none !important;
    }
    @keyframes navbarBadgeIn {
        from { opacity: 0; transform: scale(.65); }
        to { opacity: 1; transform: scale(1); }
    }
    @media (prefers-reduced-motion: reduce) {
        #navbar-main .navbar-count-badge { animation: none; }
        .navbar-icon-wrapper > i { transition: none; }
    }
    .font {
        font-family: Helvetica, sans-serif;
        font-size: 17px;
        color: #fff;

    }
    .header2 {
        position: relative;
        top: -3px;
        right: -73px;
    }

    .hFont {
        font-family: Helvetica, sans-serif;
        font-size: 20px;
        color: black;
        position: relative;
        top: -2px;
        /* letter-spacing: 1px; */

    }
    .header1 {
        /* position: relative;
        top: 9%;
        margin-left:-3%; */
        text-align: center;
    }
    .bg-box {
        background-color: white;
        width: 100%;
        height: 50px;
        margin-top: 10px;
    }
    .searchbx {
        border-radius: 20px;
        padding: 10px;
        font-size: 16px;
        border: none;
    }
    .container {
        max-width: 800px;
        margin: 0 auto;
    }

    /* Styles for smaller screens */
    @media (max-width: 768px) {
        .header1 {
            position: relative;
            display: none;
        }
    }
    .card1 {
        border-radius: 4px;
        border: #fff;
        position: relative;
    }
    .notifi {
        position: relative;
        right: 10px;
    }
    .notifi1 {
        position: relative;
        justify-content: end;
        right: -36px;
    }
    .search {
        position: relative;
        top: 6px;
        right: -48.5%;
    }
    .profile {
        padding-left: 0%;
    }
    .proimage {
        position: relative;
        top: -10%;
    }
    .padding {
        padding: 6px;
        top: -30px;
    }
    .profile-pic {
        position: relative;

    }
    .notifi-icon {
        position: relative;
        top: -5px;
        right: -90px;
    }
    .fix-nav {
        position: sticky;
        top: 0px;
    }
    .side-bar-btn {
        position: relative;
        left: -31px;
        top: 10px;
    }
    .header-layout {
        z-index: 1;
    }
    .back-home-btn {
        position: relative;
        top: 0;
        left: -1rem;
    }
    .home-btn-color {
        color: black;
        font-size: 12px;
    }
    .home-btn-color:hover {
        color: #e6e6e6
    }
    .navbar-padding {
        padding-bottom: 0 !important;
    }
    @media only screen and (min-device-width : 768px) and (max-device-width : 1024px) {
      .navitem01{
        left : -22%;
      }
    }
    .div_nav_top{
        position: relative;
        bottom: 12%;
    }
    .copy-to-clipboard-btn {
        background-color: #47D6B6;
        border: 1px solid #47D6B6 !important;
        border-top-left-radius: 0 !important;
        border-bottom-left-radius: 0 !important;
        border-top-right-radius: 3px !important;
        border-bottom-right-radius: 3px !important;
        color: #fff !important;
        font-size: .74rem !important;
        font-weight: 700 !important;
        padding: 0 16px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 34px;
        min-height: 34px;
        cursor: pointer;
        transition: all 0.2s ease;
        white-space: nowrap;
        line-height: 1;
        z-index: inherit !important;
    }
    .copy-to-clipboard-btn:hover {
        background-color: #38c5a7;
        border-color: #38c5a7 !important;
        color: #fff !important;
    }
    .copy-to-clipboard-btn.copied {
        background-color: #28a745 !important;
        border-color: #28a745 !important;
        color: #fff !important;
    }
    .copy-to-clipboard-btn:focus {
        box-shadow: none !important;
        outline: none !important;
    }
.back_home_mobile_2 {
    display: none !important;
}

@media (max-width: 768px) {

    .header1 {
        position: relative !important;
        display: flex !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        justify-content: center !important;
        width: 100% !important;
        min-width: 0 !important;
        gap: 4px !important;
        text-align: center !important;
        height: 40px;
    }

    /* Topic එක full width එකේ center කරන්න - padding නැහැ */
    .header1 > strong {
        display: block !important;
        order: 1 !important;
        flex: 0 0 100% !important;
        width: 100% !important;
        min-width: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
        text-align: center !important;
        box-sizing: border-box !important;
    }

    #header {
        display: inline-block !important;
        max-width: 100% !important;
        margin: 0 auto !important;
        padding: 0 !important;
        text-align: center !important;
        white-space: normal !important;
        overflow-wrap: anywhere !important;
    }

    /* BACK button */
    .back_home_mobile_2 {
        display: block !important;
        position: absolute !important;
        left: 20px !important;
        top: 50% !important;
        transform: translateY(-50%) !important;
        z-index: 2;
        margin: 0 !important;
        padding: 0 !important;
    }

    .back_home_mobile_2 a {
        display: inline-block !important;
        white-space: nowrap !important;
        font-size: 11px !important;
        text-decoration: none !important;
    }

    /* Long topic එකක් නම් BACK පහළ row එකට */
    .header1.header-long {
        flex-direction: column !important;
        align-items: stretch !important;
    }

    .header1.header-long > strong {
        order: 1 !important;
        flex: 0 0 100% !important;
        width: 100% !important;
    }

    .header1.header-long .back_home_mobile_2 {
        position: static !important;
        order: 2 !important;
        transform: none !important;
        flex: 0 0 100% !important;
        width: 100% !important;
        margin-top: 4px !important;
        padding: 0 0 0 20px !important;
        text-align: left !important;
        box-sizing: border-box !important;
    }

    .header1.header-long .back_home_mobile_2 strong {
        display: block !important;
        text-align: left !important;
    }

    .back_home_mobile {
        display: none !important;
    }

    .second-nav-place {
        margin-top: var(--header-dynamic-gap, 70px) !important;
    }
}
@media (max-width: 768px) {

    .header1.header-long.back-inline .back_home_mobile_2 {
        display: block !important;
        position: absolute !important;
        left: 20px !important;
        top: auto !important;
        bottom: 0 !important;
        transform: none !important;
        width: auto !important;
        max-width: none !important;
        margin: 0 !important;
        padding: 0 !important;
        z-index: 2;
    }

    .header1.header-long.back-next-row .back_home_mobile_2 {
        display: block !important;
        position: static !important;
        order: 2 !important;
        flex: 0 0 100% !important;
        width: 100% !important;
        max-width: none !important;
        transform: none !important;
        margin-top: 4px !important;
        padding: 0 0 0 20px !important;
        text-align: left !important;
        box-sizing: border-box !important;
    }
}
</style>

{{-- Top navbar --}}
<div class="bg-box container-fluid mb-5 fix-nav header-layout">
    {{-- Brand --}}
    <div class=" minimize side-bar-btn" >
        <div class="">
          <a class="circlemin" href="#" id="minimize_icon"><i class="fas fa-angle-left"></i></a>
        </div>
    </div>
    <div class=" maximize side-bar-btn" id="maximize_icon">
        <div class="">
            <a class="circlemax" href="#" id="maximize_icon"><i class="fas fa-angle-right"></i></a>
        </div>
    </div>
    <div class="col-md-12 padding div_borderbox_cls">
        <div class="row">
            <nav class="navbar navbar-top navbar-expand-md navbar-dark align-items-center navbar-padding" id="navbar-main">
                    <div class="container-fluid col-md-12 div_nav_top">
                            <div class="d-lg-block col-md-3 back-home-btn">
                                <strong>
                                    @yield('back-btn')
                                </strong>
                            </div>
                            <div class="col-md-6 header1">
                                <div class="back_home_mobile_2">
                                    <strong>
                                        @yield('back-btn-Mobile')
                                    </strong>
                                </div>
                                <strong><span class="hFont headder_size" id="header">
                                    @yield('order-header')
                                </span ></strong>
                            </div>
                        {{-- Name of logged person --}}
                            {{-- <div class="media-body d-none d-lg-block header2 col-md-4">
                                <span class="mb-0 font">Hi {{ auth()->user()->name }}, <a id="greeting"></a></span>
                            </div> --}}
                            <div class="col-md-3">
                                <ul class="align-items-center d-md-flex d-none navbar-nav notifi1">
                                    <li class="nav-item notification-link" title="Emails">
                                        <a class="nav-link unsave_event_class navbar-counter-link" href="{{ url('/callbackmail') }}" aria-label="Emails">
                                            <span class="navbar-icon-wrapper">
                                                <i class="fas fa-envelope" aria-hidden="true"></i>
                                                <span id="unread-email-count" class="email-notifi-count navbar-count-badge" role="status" aria-label="Unread email count" aria-live="polite" hidden style="display:none"></span>
                                            </span>
                                        </a>
                                    </li>
                                    <li class="nav-item notification-link" title="Notification">
                                        <a class="nav-link unsave_event_class navbar-counter-link" href="{{ route('notifications') }}" aria-label="Notification">
                                            <span class="navbar-icon-wrapper">
                                                <i class="fas fa-bell" aria-hidden="true"></i>
                                                <span id="unread-notifications-count" class="notifi-count navbar-count-badge" role="status" aria-label="Unread notification count" aria-live="polite" hidden style="display:none"></span>
                                            </span>
                                        </a>
                                    </li>

                                    <li class="nav-item dropdown " title="Profile Menu" style="position: unset;">
                                        <a class="nav-link " href="#" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                            <div class="media align-items-center profile-pic">
                                                <span class="avatar avatar-sm rounded-circle">
                                                    <img alt="Image placeholder" class="profile_pic_change_class" src="{{ asset(auth()->user()->profile_pic) }}" style="height: 39px; width: 39px;border-radius: 50%;border: 1px solid #989898;">
                                                </span>

                                            </div>
                                        </a>

                                        <div class="dropdown-menu dropdown-menu-arrow dropdown-menu-right">
                                            <div class=" dropdown-header noti-title">
                                                <h6 class="text-overflow m-0">{{ __('Welcome!') }}</h6>
                                            </div>
                                            @can('add orders')

                                            <a href="#" class="dropdown-item">
                                                <i class="ni ni-settings-gear-65"></i>
                                                <span>{{ __('Settings') }}</span>
                                            </a>
                                            <a href="#" class="dropdown-item">
                                                <i class="ni ni-calendar-grid-58"></i>
                                                <span>{{ __('Activity') }}</span>
                                            </a>
                                            <a href="#" class="dropdown-item">
                                                <i class="ni ni-support-16"></i>
                                                <span>{{ __('Support') }}</span>
                                            </a>
                                            <div class="dropdown-divider"></div>
                                            @endcan
                                            <a href="{{ route('profile.edit') }}" class="dropdown-item">
                                                <i class="ni ni-single-02"></i>
                                                <span>{{ __('My profile') }}</span>
                                            </a>
                                            <a href="{{ route('logout') }}" class="dropdown-item" onclick="event.preventDefault();
                                            document.getElementById('logout-form').submit();">
                                                <i class="ni ni-user-run"></i>
                                                <span>{{ __('Logout') }}</span>
                                            </a>
                                        </div>
                                    </li>
                                </ul>
                            </div>

                    </div>
                </nav>
        </div>
    </div>

</div>


<script>
(function () {

    function updateHeaderLayout() {
        const header = document.querySelector('.header1');
        const title = document.querySelector('#header');
        const secondNav = document.querySelector('.second-nav-place');

        if (!header || !title) return;

        if (window.innerWidth > 768) {
            header.classList.remove(
                'header-long',
                'back-inline',
                'back-next-row'
            );

            if (secondNav) {
                secondNav.style.removeProperty('--header-dynamic-gap');
            }

            return;
        }

        requestAnimationFrame(function () {

            // Measure the topic's natural, unwrapped width
            const measure = title.cloneNode(true);
            measure.removeAttribute('id');

            measure.style.setProperty('position', 'absolute', 'important');
            measure.style.setProperty('visibility', 'hidden', 'important');
            measure.style.setProperty('white-space', 'nowrap', 'important');
            measure.style.setProperty('width', 'max-content', 'important');
            measure.style.setProperty('max-width', 'none', 'important');
            measure.style.setProperty('overflow-wrap', 'normal', 'important');
            measure.style.setProperty('display', 'inline-block', 'important');
            measure.style.setProperty('padding', '0', 'important');

            header.appendChild(measure);

            const naturalWidth = measure.getBoundingClientRect().width;
            measure.remove();

            // Topic available width = header width - 100px
            const availableWidth = header.clientWidth - 120;
            const isLong = naturalWidth > availableWidth;

            header.classList.remove(
                'header-long',
                'back-inline',
                'back-next-row'
            );

            header.classList.toggle('header-long', isLong);

            requestAnimationFrame(function () {

                if (isLong) {

                    // Get the actual text rectangles for each line
                    const range = document.createRange();
                    range.selectNodeContents(title);

                    const rects = Array.from(range.getClientRects())
                        .filter(rect => rect.width > 0 && rect.height > 0)
                        .sort((a, b) => {
                            if (Math.abs(a.top - b.top) > 2) {
                                return a.top - b.top;
                            }
                            return a.left - b.left;
                        });

                    // Group text rectangles by their line position
                    const lines = [];

                    rects.forEach(function (rect) {
                        let line = lines.find(item =>
                            Math.abs(item.top - rect.top) <= 2
                        );

                        if (!line) {
                            line = {
                                top: rect.top,
                                left: rect.left,
                                right: rect.right
                            };

                            lines.push(line);
                        } else {
                            line.left = Math.min(line.left, rect.left);
                            line.right = Math.max(line.right, rect.right);
                        }
                    });

                    lines.sort((a, b) => a.top - b.top);

                    if (lines.length >= 2) {

                        // Actual free space before the second line
                        const headerLeft =
                            header.getBoundingClientRect().left;

                        const secondLineLeft = lines[1].left;

                        const leftFreeSpace =
                            secondLineLeft - headerLeft;

                        // More than 60px: BACK can fit beside line 2
                        if (leftFreeSpace > 60) {
                            header.classList.add('back-inline');
                        } else {
                            header.classList.add('back-next-row');
                        }

                    } else {
                        // If the second line cannot be measured safely,
                        // put BACK on its own row
                        header.classList.add('back-next-row');
                    }
                }

                // Recalculate the following content position
                requestAnimationFrame(function () {

                    if (!secondNav) return;

                    const headerHeight =
                        header.getBoundingClientRect().height;

                    const dynamicGap = 15 + headerHeight;

                    secondNav.style.setProperty(
                        '--header-dynamic-gap',
                        dynamicGap + 'px'
                    );
                });
            });
        });
    }

    window.addEventListener('load', updateHeaderLayout);
    window.addEventListener('resize', updateHeaderLayout);

    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(updateHeaderLayout);
    }

    document.addEventListener('DOMContentLoaded', updateHeaderLayout);

})();
</script>


<script>
(function () {
    'use strict';

    // Prevent two connections if this partial is accidentally included twice.
    if (window.__encrNavbarCountersInitialized) return;
    window.__encrNavbarCountersInitialized = true;

    const COUNTS_URL = @json(url('/navbar/cached-counts'));
    const emailBadge = document.getElementById('unread-email-count');
    const notificationBadge = document.getElementById('unread-notifications-count');
    let countsRequestActive = false;

    function setBadge(element, rawValue) {
        if (!element || rawValue === null || rawValue === undefined || rawValue === '') return;
        const numeric = Number(rawValue);
        if (!Number.isFinite(numeric) || numeric < 0) return;
        const count = Math.floor(numeric);
        element.textContent = count > 99 ? '99+' : String(count);
        element.hidden = count === 0;
        element.style.display = count > 0 ? 'inline-block' : 'none';
        element.setAttribute('aria-label', count + ' unread');
    }

    async function refreshCounts() {
        if ((!notificationBadge && !emailBadge) || countsRequestActive || document.hidden) return;
        countsRequestActive = true;
        const controller = new AbortController();
        const timeout = setTimeout(function () { controller.abort(); }, 45000);
        try {
            const response = await fetch(COUNTS_URL, {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: controller.signal
            });
            if (!response.ok) throw new Error('HTTP ' + response.status);
            const data = await response.json();
            setBadge(emailBadge, data.emails_unread);
            if (data.notifications_unread !== undefined) {
                setBadge(notificationBadge, data.notifications_unread);
                const sidebarBadge = document.querySelector('.notifications-count');
                const numeric = Number(data.notifications_unread);
                if (sidebarBadge && Number.isFinite(numeric) && numeric >= 0) {
                    sidebarBadge.textContent = String(Math.floor(numeric)).padStart(2, '0');
                }
            }
        } catch (error) {
            console.warn('[Navbar] Combined count unavailable:', error.message);
        } finally {
            clearTimeout(timeout);
            countsRequestActive = false;
        }
    }

    async function triggerScheduledRefresh() {
        try {
            const response = await fetch(@json(url('/navbar/refresh-counts')), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': @json(csrf_token())
                }
            });
            if (!response.ok) throw new Error('HTTP ' + response.status);
            const data = await response.json();
            if (data.status === 'success') await refreshCounts();
        } catch (error) {
            console.warn('[Navbar] Scheduled refresh failed:', error.message);
        }
    }

    function setupSidebar() {
        if (!window.jQuery) return;
        const $ = window.jQuery;
        function setCollapsed(collapsed) {
            const sidebar = $('.navbar-vertical.navbar-expand-md');
            sidebar.toggleClass('navbar-minimize', collapsed)
                .toggleClass('navbar-maximize', !collapsed);
            $('#maximize_icon').toggle(collapsed);
            $('#minimize_icon').toggle(!collapsed);
            $('#logo_large').toggle(!collapsed);
            $('#logo_samll').toggle(collapsed);
        }
        try {
            setCollapsed(localStorage.getItem('sidebar-collapse') === 'true');
        } catch (error) {
            setCollapsed(false);
        }
        $(document).off('click.navbarCollapse', '#minimize_icon, #maximize_icon')
            .on('click.navbarCollapse', '#minimize_icon, #maximize_icon', function (event) {
                event.preventDefault();
                const collapsed = this.id === 'minimize_icon';
                setCollapsed(collapsed);
                try { localStorage.setItem('sidebar-collapse', String(collapsed)); } catch (error) {}
            });
    }

    function init() {
        setupSidebar();
        const greeting = document.getElementById('greeting');
        if (greeting) greeting.textContent = new Date().getHours() < 12 ? 'Good morning!' : 'Good afternoon!';
        refreshCounts();
        setInterval(refreshCounts, 60000);
        if (document.readyState === 'complete') {
            triggerScheduledRefresh();
        } else {
            window.addEventListener('load', triggerScheduledRefresh, { once: true });
        }
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) refreshCounts();
        });
        window.addEventListener('focus', refreshCounts);
        window.addEventListener('pageshow', refreshCounts);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }
})();
</script>
