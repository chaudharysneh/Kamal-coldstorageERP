<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Name your session</title>
    <link rel="icon" href="{{ image_path('admin/assets/img/favicon-192x192.webp') }}">
    <link rel="stylesheet" href="{{ image_path('admin/assets/css/bootstrap.min.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .session-page {
            --session-ink: #1b2850;
            --session-muted: #52637c;
            --session-orange: #ff9f43;
            --session-border: #d9dee8;
            margin: 0;
            color: var(--session-ink);
            font-family: 'Outfit', system-ui, sans-serif;
            background:
                radial-gradient(ellipse at 0 68%, #fff0e2, transparent 350px),
                radial-gradient(ellipse at 100% 78%, #fff2e7, transparent 410px),
                #f7f8fb;
        }

        .session-shell {
            display: grid;
            place-items: center;
            min-height: 100vh;
            min-height: 100dvh;
            padding: 24px 16px;
        }

        .session-card {
            position: relative;
            width: min(100%, 420px);
            padding: clamp(20px, 6vw, 32px);
            border: 1px solid #e3e8ef;
            border-radius: 20px;
            background: #fff;
            box-shadow: 0 18px 45px rgba(27, 40, 80, .09);
        }

        .session-card::before {
            position: absolute;
            inset: -1px 0 auto;
            width: 72px;
            height: 4px;
            margin-inline: auto;
            border-radius: 0 0 5px 5px;
            background: var(--session-orange);
            content: '';
        }

        .session-logo {
            display: block;
            width: 148px;
            height: auto;
            margin: 0 auto 8px;
        }

        .session-heading {
            margin: 0 0 6px;
            font-size: clamp(23px, 5vw, 27px);
            line-height: 1.2;
            font-weight: 800;
            text-align: center;
        }

        .session-copy {
            margin: 0 0 22px;
            color: var(--session-muted);
            font-size: 14px;
            text-align: center;
        }

        .session-card .form-label { font-weight: 600; }

        .session-card .form-control {
            min-height: 44px;
            border-color: var(--session-border);
            border-radius: 9px;
            color: var(--session-ink);
        }

        .session-card .form-control:focus {
            border-color: #ce6816;
            box-shadow: 0 0 0 3px rgba(255, 159, 67, .22);
        }

        .session-continue {
            min-height: 44px;
            padding-inline: 20px;
            border-radius: 8px;
            color: var(--session-ink);
            background: var(--session-orange);
            font-weight: 700;
        }

        .session-continue:focus-visible,
        .session-continue:hover {
            color: var(--session-ink);
            background: #ffb166;
        }

        .session-continue:disabled {
            color: var(--session-ink);
            background: var(--session-orange);
        }

        .session-signout { color: var(--session-muted); }
        .session-signout:hover { color: var(--session-ink); }
        .session-card :is(a, button):focus-visible {
            outline: 2px solid var(--session-ink);
            outline-offset: 2px;
        }
    </style>
</head>
<body class="session-page">
    <main class="session-shell">
        <section class="session-card" aria-labelledby="sessionTitle">
            <img class="session-logo" src="{{ image_path('admin/assets/img/Fablead_ERP_2048x1024.png') }}"
                alt="Fablead ERP" width="148" height="74">
            <h1 class="session-heading" id="sessionTitle">Name your login session</h1>
            <p class="session-copy" id="sessionHelp">Use a name such as Office PC or Counter 1 in Track Activity. This browser will remember it for your next login.</p>
            <form method="post" action="{{ route('activity-session.store') }}" id="activitySessionForm">
                @csrf
                <label class="form-label" for="activitySessionName">Session name</label>
                <input @class(['form-control', 'is-invalid' => $errors->has('session_name')])
                    id="activitySessionName" name="session_name" value="{{ old('session_name') }}" maxlength="80"
                    aria-describedby="sessionHelp activitySessionError @error('session_name') sessionValidationError @enderror"
                    @error('session_name') aria-invalid="true" @enderror required autofocus>
                @error('session_name')
                    <p class="text-danger small mt-2" id="sessionValidationError" role="alert">{{ $message }}</p>
                @enderror
                <label class="form-label mt-3" for="activitySessionPassword">Session password</label>
                <div class="position-relative">
                    <input type="password" @class(['form-control', 'pe-5', 'is-invalid' => $errors->has('session_password')])
                        id="activitySessionPassword" name="session_password" maxlength="80"
                        placeholder="Set or enter password for this session" required>
                    <button type="button" id="toggleSessionPassword" aria-label="Show password"
                        class="btn btn-link position-absolute top-50 end-0 translate-middle-y text-muted px-3 text-decoration-none"
                        style="z-index:5;border:0;background:transparent;color:#64748b;">
                        <svg id="toggleSessionPasswordIcon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            <line id="toggleSessionPasswordSlash" x1="3" y1="3" x2="21" y2="21" stroke-linecap="round" />
                        </svg>
                    </button>
                </div>
                <script>
                    document.getElementById('toggleSessionPassword').addEventListener('click', function() {
                        var input = document.getElementById('activitySessionPassword');
                        var slash = document.getElementById('toggleSessionPasswordSlash');
                        var isHidden = input.type === 'password';
                        input.type = isHidden ? 'text' : 'password';
                        slash.style.display = isHidden ? 'none' : '';
                        this.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
                        this.style.color = isHidden ? '#ff9f43' : '#64748b';
                    });
                </script>
                <small class="text-muted d-block mt-1">If this is your first time using this session name (or no password is set yet), the password you enter will be saved for future logins.</small>
                @error('session_password')
                    <p class="text-danger small mt-2" role="alert">{{ $message }}</p>
                @enderror
                <p class="text-danger small mt-2 mb-0" id="activitySessionError" role="alert"></p>
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <a class="session-signout" href="{{ route('logout', [], false) }}">Sign out</a>
                    <button class="btn session-continue" type="submit">Continue</button>
                </div>
            </form>
        </section>
    </main>
    @unless (session('admin_activity_token_hash'))
        <script>
            document.getElementById('activitySessionForm').addEventListener('submit', async event => {
                const token = localStorage.getItem('authToken');
                if (!token) return;
                event.preventDefault();
                const form = event.currentTarget;
                const button = form.querySelector('[type="submit"]');
                const error = document.getElementById('activitySessionError');
                button.disabled = true;
                error.textContent = '';
                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: { Accept: 'application/json', Authorization: 'Bearer ' + token },
                        body: new FormData(form)
                    });
                    const result = await response.json();
                    if (!response.ok || !result.redirect) throw new Error(result.message || 'Unable to save the session name.');
                    window.location.assign(result.redirect);
                } catch (failure) {
                    error.textContent = failure.message;
                    button.disabled = false;
                }
            });
        </script>
    @endunless
</body>
</html>
