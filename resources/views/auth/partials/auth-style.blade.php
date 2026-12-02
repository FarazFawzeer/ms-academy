{{-- Shared look for the login and lock screen pages (redesigned 2 Dec 2026): light and clean. One plain
     navy blue background, one white card in the centre, navy button, small gold accents. --}}
<style>
    /* colours taken from the academy logo: navy + gold */
    :root {
        --lg-bg: #0b2a55;
        --lg-navy: #0b2a55;
        --lg-navy-deep: #071a38;
        --lg-card: #ffffff;
        --lg-field: #f7f9fc;
        --lg-line: #e3e8f0;
        --lg-line-strong: #d3dbe7;
        --lg-text: #0f1f3a;
        --lg-heading: #0b2a55;
        --lg-muted: #5f6f89;
        --lg-faint: #8e9bb0;
        --lg-gold: #f5b301;
        --lg-gold-dark: #b98500;
        --lg-gold-soft: rgba(245, 179, 1, .22);
        --lg-focus: rgba(11, 58, 117, .14);
        --lg-btn: #0b3a75;
        --lg-btn-hover: #0d4790;
        /* kept names so page-specific styles keep working */
        --lg-teal: var(--lg-btn);
        --lg-teal-btn: var(--lg-btn);
        --lg-teal-btn-hover: var(--lg-btn-hover);
    }

    body.authentication-bg,
    .authentication-bg {
        background: var(--lg-bg) !important;
    }

    /* ---------- page: one plain background colour ---------- */
    .lg-page {
        position: relative;
        min-height: 100vh;
        min-height: 100dvh;
        display: flex;
        flex-direction: column;
        padding: 40px 16px 24px;
        overflow: hidden;
        background: var(--lg-bg);
        font-family: Inter, "Segoe UI", Roboto, Arial, sans-serif;
        color: var(--lg-text);
        -webkit-font-smoothing: antialiased;
    }

    .lg-wrap {
        position: relative;
        z-index: 1;
        width: 100%;
        max-width: 408px;
        margin: auto;
        /* centred when there is room, scrolls on short screens */
    }

    /* ---------- card ---------- */
    .lg-card {
        position: relative;
        background: var(--lg-card);
        border: 0;
        border-top: 3px solid var(--lg-gold);
        border-radius: 18px;
        padding: 34px 34px 30px;
        box-shadow: 0 24px 60px rgba(2, 10, 26, .45);
    }

    .lg-head {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        padding-bottom: 22px;
        margin-bottom: 24px;
        border-bottom: 1px solid var(--lg-line);
    }

    .lg-logo {
        width: 74px;
        height: 74px;
        padding: 6px;
        border-radius: 50%;
        background: #fff;
        object-fit: contain;
        box-shadow: 0 0 0 1px var(--lg-line), 0 8px 20px rgba(11, 42, 85, .14);
        margin-bottom: 14px;
    }

    .lg-head .name {
        margin: 0;
        font-size: 18px;
        font-weight: 700;
        color: var(--lg-heading);
        line-height: 1.25;
        letter-spacing: .1px;
    }

    .lg-head .tag {
        display: inline-block;
        margin: 8px 0 0;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: 1.6px;
        text-transform: uppercase;
        color: var(--lg-gold-dark);
        background: rgba(245, 179, 1, .12);
    }

    .lg-intro {
        text-align: center;
        margin-bottom: 22px;
    }

    .lg-title {
        margin: 0 0 4px;
        font-size: 22px;
        font-weight: 700;
        color: var(--lg-heading);
        letter-spacing: -.2px;
    }

    .lg-sub {
        margin: 0;
        font-size: 14px;
        color: var(--lg-muted);
    }

    /* ---------- messages ---------- */
    .lg-alert {
        display: flex;
        gap: 10px;
        align-items: flex-start;
        padding: 10px 12px;
        margin-bottom: 18px;
        border-radius: 10px;
        font-size: 13.5px;
        line-height: 1.45;
    }

    .lg-alert svg {
        flex: none;
        margin-top: 1px;
    }

    .lg-alert.err {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #b91c1c;
    }

    .lg-alert.ok {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        color: #15803d;
    }

    /* ---------- fields ---------- */
    .lg-field {
        margin-bottom: 16px;
    }

    .lg-field label {
        display: block;
        margin-bottom: 6px;
        font-size: 13px;
        font-weight: 600;
        color: #33425c;
    }

    .lg-input {
        position: relative;
    }

    .lg-input input {
        width: 100%;
        height: 48px;
        padding: 0 44px 0 42px;
        font-size: 15px;
        color: var(--lg-text);
        background: var(--lg-field);
        border: 1px solid var(--lg-line-strong);
        border-radius: 11px;
        outline: none;
        transition: border-color .15s, box-shadow .15s, background .15s;
        -webkit-appearance: none;
        caret-color: var(--lg-btn);
    }

    .lg-input input::placeholder {
        color: var(--lg-faint);
    }

    .lg-input input:hover {
        border-color: #b9c5d6;
    }

    .lg-input input:focus {
        background: #fff;
        border-color: var(--lg-btn);
        box-shadow: 0 0 0 4px var(--lg-focus);
    }

    /* browser autofill: keep the light field instead of the yellow/blue fill */
    .lg-input input:-webkit-autofill,
    .lg-input input:-webkit-autofill:hover,
    .lg-input input:-webkit-autofill:focus {
        -webkit-text-fill-color: var(--lg-text);
        -webkit-box-shadow: 0 0 0 1000px var(--lg-field) inset;
        transition: background-color 9999s ease-out;
    }

    .lg-input input:-webkit-autofill:focus {
        -webkit-box-shadow: 0 0 0 1000px #fff inset, 0 0 0 4px var(--lg-focus);
    }

    .lg-input.bad input {
        border-color: #f87171;
        background: #fff;
    }

    .lg-input .lead {
        position: absolute;
        left: 14px;
        top: 50%;
        width: 18px;
        height: 18px;
        transform: translateY(-50%);
        stroke: var(--lg-faint);
        pointer-events: none;
    }

    .lg-input:focus-within .lead {
        stroke: var(--lg-btn);
    }

    .lg-input .eye {
        position: absolute;
        right: 6px;
        top: 50%;
        transform: translateY(-50%);
        width: 36px;
        height: 36px;
        border: 0;
        background: transparent;
        border-radius: 8px;
        display: grid;
        place-items: center;
        cursor: pointer;
        color: var(--lg-faint);
        transition: background .15s, color .15s;
    }

    .lg-input .eye:hover,
    .lg-input .eye.on {
        background: #e9eef6;
        color: var(--lg-navy);
    }

    .lg-input .eye:focus-visible {
        outline: 2px solid var(--lg-btn);
        outline-offset: 1px;
    }

    .lg-input .eye svg {
        width: 18px;
        height: 18px;
        stroke: currentColor;
    }

    .lg-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin: 4px 0 22px;
    }

    .lg-check {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        font-size: 13.5px;
        color: #45546d;
        cursor: pointer;
        user-select: none;
    }

    .lg-check input {
        width: 16px;
        height: 16px;
        accent-color: var(--lg-btn);
        cursor: pointer;
    }

    /* ---------- button ---------- */
    .lg-btn {
        width: 100%;
        height: 48px;
        border: 0;
        border-radius: 11px;
        font-size: 15px;
        font-weight: 600;
        letter-spacing: .2px;
        color: #fff;
        cursor: pointer;
        background: var(--lg-btn);
        box-shadow: 0 8px 18px rgba(11, 58, 117, .25);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        transition: background .15s, transform .1s, opacity .15s, box-shadow .15s;
    }

    .lg-btn:hover {
        background: var(--lg-btn-hover);
        box-shadow: 0 10px 22px rgba(11, 58, 117, .3);
    }

    .lg-btn:active {
        transform: translateY(1px);
    }

    .lg-btn:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px #fff, 0 0 0 5px var(--lg-gold);
    }

    .lg-btn:disabled {
        opacity: .75;
        cursor: wait;
    }

    .lg-spin {
        width: 16px;
        height: 16px;
        border: 2px solid rgba(255, 255, 255, .35);
        border-top-color: #fff;
        border-radius: 50%;
        animation: lgspin .7s linear infinite;
    }

    @keyframes lgspin {
        to {
            transform: rotate(360deg);
        }
    }

    .lg-link {
        padding: 0;
        border: 0;
        background: none;
        color: var(--lg-btn);
        font: inherit;
        font-weight: 600;
        cursor: pointer;
    }

    .lg-link:hover {
        text-decoration: underline;
    }

    .lg-foot {
        margin: 22px 0 0;
        text-align: center;
        font-size: 12px;
        color: rgba(255, 255, 255, .55);
    }

    /* ---------- phones ---------- */
    @media (max-width: 575.98px) {
        .lg-page {
            padding: 28px 14px 20px;
        }

        .lg-card {
            padding: 28px 20px 24px;
            border-radius: 16px;
        }

        .lg-head {
            padding-bottom: 18px;
            margin-bottom: 20px;
        }

        .lg-logo {
            width: 64px;
            height: 64px;
            padding: 5px;
            margin-bottom: 12px;
        }

        .lg-head .name {
            font-size: 17px;
        }

        .lg-title {
            font-size: 20px;
        }

        /* 16px stops iPhone Safari zooming into the field */
        .lg-input input {
            font-size: 16px;
        }
    }
</style>
