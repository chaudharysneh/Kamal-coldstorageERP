(() => {
    const modal = document.getElementById('supportHelplineModal');
    if (!modal) {
        return;
    }

    const timeZone = modal.dataset.timezone;
    const clock = modal.querySelector('[data-helpline-clock]');
    const availability = modal.querySelector('.helpline-availability');
    const message = modal.querySelector('[data-helpline-message]');
    const statuses = document.querySelectorAll('[data-helpline-status]');
    const schedule = [...modal.querySelectorAll('[data-days]')];
    const weekdays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
    const localTime = new Intl.DateTimeFormat('en-IN', { timeZone, weekday: 'short', hour: 'numeric', hourCycle: 'h23' });
    const clockTime = new Intl.DateTimeFormat('en-US', { timeZone, hour: 'numeric', minute: '2-digit', second: '2-digit' });
    let clockInterval;

    function updateAvailability() {
        const now = new Date();
        const parts = localTime.formatToParts(now);
        const day = weekdays.indexOf(parts.find(part => part.type === 'weekday').value);
        const hour = Number(parts.find(part => part.type === 'hour').value);
        const today = schedule.find(row => row.dataset.days.split(',').includes(String(day)));
        const isOpen = !!today?.dataset.opens && hour >= Number(today.dataset.opens) && hour < Number(today.dataset.closes);

        clock.textContent = clockTime.format(now) + ' IST';
        availability.classList.toggle('is-online', isOpen);

        if (isOpen) {
            const closingHour = Number(today.dataset.closes);
            const closingTime = (closingHour % 12 || 12) + ':00 ' + (closingHour >= 12 ? 'PM' : 'AM');
            message.textContent = 'Our support desk is active right now until ' + closingTime + ' IST.';
        } else {
            message.textContent = 'Our support desk is currently closed. Please reach us during the hours below.';
        }

        statuses.forEach(status => {
            status.classList.toggle('is-online', isOpen);
            if (!status.classList.contains('helpline-header-dot')) {
                status.textContent = isOpen ? (modal.contains(status) ? 'Online Now' : 'Online') : 'Offline';
            }
        });

        schedule.forEach(row => {
            row.querySelector('.helpline-today').hidden = row !== today;
        });
    }

    updateAvailability();
    window.setInterval(() => {
        if (!clockInterval) {
            updateAvailability();
        }
    }, 30000);
    modal.addEventListener('show.bs.modal', () => {
        updateAvailability();
        clockInterval = window.setInterval(updateAvailability, 1000);
    });
    modal.addEventListener('hidden.bs.modal', () => {
        window.clearInterval(clockInterval);
        clockInterval = undefined;
    });

    const copyButton = modal.querySelector('[data-helpline-copy]');
    const copyResult = modal.querySelector('[data-helpline-copy-result]');
    let copyReset;

    function fallbackCopy(value) {
        const field = document.createElement('textarea');
        field.value = value;
        field.readOnly = true;
        field.style.position = 'fixed';
        field.style.opacity = '0';
        modal.appendChild(field);
        field.select();

        try {
            return document.execCommand('copy');
        } finally {
            field.remove();
            copyButton.focus();
        }
    }

    copyButton.addEventListener('click', async () => {
        let copied;
        const value = copyButton.dataset.helplineCopy;
        try {
            await navigator.clipboard.writeText(value);
            copied = true;
        } catch {
            try {
                copied = fallbackCopy(value);
            } catch {
                copied = false;
            }
        }

        const label = copyButton.querySelector('span');
        label.textContent = copied ? 'Copied' : 'Retry';
        copyResult.textContent = copied ? 'Helpline number copied.' : 'Could not copy the helpline number.';
        window.clearTimeout(copyReset);
        copyReset = window.setTimeout(() => {
            label.textContent = 'Copy';
            copyResult.textContent = '';
        }, 2500);
    });
})();
