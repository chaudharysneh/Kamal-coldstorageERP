        label.rent-switch {
            display:flex; align-items:center; justify-content:space-between; gap:10px;
            min-height:46px; padding:8px 14px; margin:0; border:1px solid #ced5df;
            border-radius:6px; font-weight:600; cursor:pointer;
        }
        .rent-switch:has(input:checked) {background:#fff5e8;border-color:#ef932f;color:#713b08}
        .rent-switch input[type=checkbox] {
            appearance:none; flex:none; width:40px; height:22px; border:none; border-radius:16px;
            background:#8995a8; margin:0; padding:3px; cursor:pointer;
        }
        .rent-switch input:checked {background:#da710b}
        .rent-switch input::after {content:'';display:block;width:16px;height:16px;border-radius:50%;background:white}
        .rent-switch input:checked::after {transform:translateX(18px)}
        .rent-switch input:focus-visible {outline:2px solid #20365d;outline-offset:3px}
