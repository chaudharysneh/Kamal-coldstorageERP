<button type="button" class="helpline-sidebar-button" data-bs-toggle="modal" data-bs-target="#supportHelplineModal"
    aria-label="Helpline" title="Helpline">
    <span class="helpline-sidebar-heading">
        <i class="fas fa-headset" aria-hidden="true"></i>
        <strong>Helpline</strong>
        <span class="helpline-status" data-helpline-status></span>
    </span>
    @include('partials.helpline.compact-hours', ['timeFormat' => 'g A'])
</button>
