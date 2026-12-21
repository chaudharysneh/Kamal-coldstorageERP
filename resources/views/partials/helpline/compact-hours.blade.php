<span class="helpline-compact-hours">
    @foreach (config('helpline.hours') as $hours)
        @continue($hours['opens'] === null)
        <span><strong>{{ $hours['short_label'] }}:</strong>
            {{ date($timeFormat ?? 'g:i A', mktime($hours['opens'], 0, 0)) }} – {{ date($timeFormat ?? 'g:i A', mktime($hours['closes'], 0, 0)) }}</span>
    @endforeach
</span>
