<aside class="helpline-login" aria-label="Helpline Support">
    <div class="helpline-login-heading">
        <strong><i class="fas fa-headset" aria-hidden="true"></i> Helpline Support</strong>
        <a href="tel:{{ config('helpline.phone') }}">
            <i class="fas fa-phone" aria-hidden="true"></i> {{ config('helpline.phone_display') }}
        </a>
    </div>
    @include('partials.helpline.compact-hours')
</aside>
