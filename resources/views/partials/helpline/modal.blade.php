<div class="modal fade helpline-modal" id="supportHelplineModal" tabindex="-1"
    aria-labelledby="supportHelplineTitle" aria-hidden="true" data-timezone="{{ config('helpline.timezone') }}">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <span class="helpline-modal-icon"><i class="fas fa-headset" aria-hidden="true"></i></span>
                <div>
                    <h2 class="modal-title" id="supportHelplineTitle">Customer Helpline &amp; Support</h2>
                    <p>Fablead Developers Technolab</p>
                </div>
                <button class="helpline-close" type="button" data-bs-dismiss="modal" aria-label="Close">
                    <i class="fas fa-times" aria-hidden="true"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="helpline-availability">
                    <span data-helpline-message>Support hours are listed below.</span>
                    <span class="helpline-status" data-helpline-status></span>
                </div>

                <div class="helpline-section-heading">
                    <h3><i class="far fa-clock" aria-hidden="true"></i> Support Timings</h3>
                    <span class="helpline-clock"><i class="far fa-clock" aria-hidden="true"></i> <span data-helpline-clock>IST</span></span>
                </div>
                <ul class="helpline-schedule">
                    @foreach (config('helpline.hours') as $hours)
                        <li data-days="{{ implode(',', $hours['days']) }}" data-opens="{{ $hours['opens'] }}"
                            data-closes="{{ $hours['closes'] }}">
                            <i class="fas {{ $hours['opens'] === null ? 'fa-calendar-times' : 'fa-calendar-day' }}" aria-hidden="true"></i>
                            <span>{{ $hours['label'] }}</span>
                            <span class="helpline-today" hidden>Today</span>
                            @if ($hours['opens'] !== null)
                                <strong>{{ date('g:i A', mktime($hours['opens'], 0, 0)) }} – {{ date('g:i A', mktime($hours['closes'], 0, 0)) }}</strong>
                            @else
                                <strong class="helpline-closed">Closed</strong>
                            @endif
                        </li>
                    @endforeach
                </ul>

                <div class="helpline-section-heading">
                    <h3><i class="fas fa-phone-volume" aria-hidden="true"></i> Reach Us</h3>
                </div>
                <div class="helpline-contact">
                    <span class="helpline-contact-icon"><i class="fas fa-phone" aria-hidden="true"></i></span>
                    <div class="helpline-contact-details">
                        <span>Helpline Number</span>
                        <strong>{{ config('helpline.phone_display') }}</strong>
                    </div>
                    <button type="button" class="helpline-action" data-helpline-copy="{{ config('helpline.phone') }}">
                        <i class="far fa-copy" aria-hidden="true"></i> <span>Copy</span>
                    </button>
                    <a class="helpline-action helpline-action-call" href="tel:{{ config('helpline.phone') }}">
                        <i class="fas fa-phone" aria-hidden="true"></i> Call
                    </a>
                </div>
                <div class="helpline-contact">
                    <span class="helpline-contact-icon helpline-contact-whatsapp"><i class="fab fa-whatsapp" aria-hidden="true"></i></span>
                    <div class="helpline-contact-details">
                        <span>WhatsApp Support</span>
                        <strong>{{ config('helpline.phone_display') }}</strong>
                    </div>
                    <a class="helpline-action helpline-action-chat" href="https://wa.me/{{ ltrim(config('helpline.phone'), '+') }}"
                        target="_blank" rel="noopener">
                        <i class="fab fa-whatsapp" aria-hidden="true"></i> Chat
                    </a>
                </div>
                <div class="helpline-contact">
                    <span class="helpline-contact-icon helpline-contact-email"><i class="fas fa-envelope" aria-hidden="true"></i></span>
                    <div class="helpline-contact-details">
                        <span>Email Support</span>
                        <strong>{{ config('helpline.email') }}</strong>
                    </div>
                    <a class="helpline-action" href="mailto:{{ config('helpline.email') }}">
                        <i class="far fa-paper-plane" aria-hidden="true"></i> Mail
                    </a>
                </div>
                <span class="visually-hidden" role="status" data-helpline-copy-result></span>
            </div>
        </div>
    </div>
</div>
