{{-- Payment receipt (client, 3 Nov 2026), styled after the academy's paper invoice. Print / Save as PDF. --}}
@php
    $academy = config('academy.name', 'MS Football Academy');
    $methods = ['cash' => 'Cash', 'bank' => 'Bank'];
    if (!$isExtra && !isset($methods[$payment->method])) {
        $methods[$payment->method] = ucfirst($payment->method);
    }
    $ordinal = fn($n) => $n . (in_array($n % 100, [11, 12, 13]) ? 'TH' : (['TH', 'ST', 'ND', 'RD'][$n % 10] ?? 'TH'));
    $lkr = fn($v) => 'LKR ' . number_format($v, 0);
@endphp
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Receipt {{ $payment->receipt_no }} - {{ $player?->name }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/ms-logo.png') }}">
    <style>
        :root {
            --navy: #0b3a75;
            --navy-dark: #07142b;
            --gold: #f5b301;
            --line: #2f5f9e;
            --text: #0b2a55;
            --muted: #5b6b85;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #e9eef5;
            font-family: "DIN Alternate", "Barlow Semi Condensed", "Arial Narrow", "Segoe UI", Roboto, Arial, sans-serif;
            color: var(--text);
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* ---------- toolbar (not printed) ---------- */
        .bar {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 8px;
            padding: 14px 16px;
        }

        .bar a,
        .bar button {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font: 600 14px/1 "Segoe UI", Roboto, Arial, sans-serif;
            padding: 11px 16px;
            border-radius: 9px;
            border: 0;
            cursor: pointer;
            text-decoration: none;
        }

        .b-print {
            background: var(--navy);
            color: #fff;
        }

        .b-wa {
            background: #16a34a;
            color: #fff;
        }

        .b-wa2 {
            background: #fff;
            color: #15803d;
            box-shadow: inset 0 0 0 1.5px #16a34a;
        }

        .d-none {
            display: none !important;
        }

        .bar button:disabled {
            opacity: .6;
            cursor: wait;
        }

        .b-back {
            background: #fff;
            color: #334155;
            box-shadow: inset 0 0 0 1px #cbd5e1;
        }

        .pdf-msg {
            max-width: 560px;
            margin: -2px auto 12px;
            padding: 9px 14px;
            border-radius: 10px;
            text-align: center;
            font: 600 13px/1.4 "Segoe UI", Roboto, Arial, sans-serif;
            background: #fef3c7;
            color: #92400e;
        }

        .pdf-msg.ok {
            background: #dcfce7;
            color: #166534;
        }

        .pdf-msg a {
            color: inherit;
        }

        .hint {
            text-align: center;
            font: 12.5px "Segoe UI", Roboto, Arial, sans-serif;
            color: var(--muted);
            margin: -4px 16px 12px;
        }

        /* ---------- the receipt ---------- */
        .sheet {
            position: relative;
            width: 100%;
            max-width: 780px;
            margin: 0 auto 28px;
            padding: 34px 40px 30px;
            background:
                linear-gradient(180deg, rgba(255, 255, 255, 0) 70%, rgba(22, 101, 52, .10) 100%),
                repeating-linear-gradient(90deg, rgba(22, 101, 52, .035) 0 60px, rgba(22, 101, 52, .07) 60px 120px),
                #fbfcfe;
            border: 1px solid #c9d4e5;
            overflow: hidden;
        }

        /* faint shield behind the table */
        .sheet::before {
            content: "";
            position: absolute;
            inset: 140px 0 90px;
            background: url("{{ asset('images/ms-logo.png') }}") center / auto 78% no-repeat;
            opacity: .06;
            pointer-events: none;
        }

        .head {
            position: relative;
            display: flex;
            align-items: center;
            gap: 18px;
            margin-bottom: 8px;
        }

        .head img {
            width: 104px;
            height: auto;
            flex: 0 0 auto;
        }

        .title {
            flex: 1;
            min-width: 0;
        }

        .title h1 {
            margin: 0;
            font-family: "Times New Roman", Georgia, serif;
            font-weight: 700;
            font-size: 44px;
            line-height: 1;
            letter-spacing: .5px;
            color: var(--navy);
        }

        .title .row2 {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
        }

        .pill {
            display: inline-block;
            background: var(--gold);
            color: var(--navy);
            font-weight: 700;
            font-size: 26px;
            letter-spacing: .5px;
            padding: 4px 16px;
            border-radius: 9px;
        }

        .meta {
            position: relative;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 6px 18px;
            font-size: 14px;
            color: var(--muted);
            margin: 12px 0 10px;
        }

        .meta b {
            color: var(--text);
        }

        table {
            position: relative;
            width: 100%;
            border-collapse: collapse;
            font-size: 15px;
        }

        th {
            background: var(--navy);
            color: #fff;
            font-weight: 600;
            font-size: 14px;
            letter-spacing: .4px;
            padding: 9px 10px;
            text-transform: uppercase;
        }

        td {
            border: 1px solid var(--line);
            padding: 9px 10px;
            vertical-align: top;
            background: rgba(255, 255, 255, .55);
        }

        .who b {
            display: block;
            font-size: 18px;
        }

        .who span {
            display: block;
            color: var(--muted);
            font-size: 13px;
            margin-top: 3px;
        }

        .weeks {
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .weeks li {
            padding: 4px 0;
            border-bottom: 1px solid rgba(47, 95, 158, .35);
            font-weight: 600;
            font-size: 14px;
        }

        .weeks li:last-child {
            border-bottom: 0;
        }

        .weeks small {
            font-weight: 400;
            color: var(--muted);
        }

        .wk td {
            vertical-align: middle;
        }

        .wkname {
            font-weight: 700;
            font-size: 14px;
            white-space: nowrap;
        }

        .wkdates {
            font-size: 14px;
            line-height: 1.55;
            white-space: nowrap;
        }

        .muted {
            color: var(--muted);
            font-size: 12.5px;
        }

        .mk {
            display: inline-block;
            margin-left: 4px;
            font-size: 10px;
            font-weight: 700;
            line-height: 1;
            padding: 2px 4px;
            border-radius: 3px;
            color: #fff;
            vertical-align: 1px;
        }

        .mk.p {
            background: #16a34a;
        }

        .mk.a {
            background: #dc2626;
        }

        .amt {
            font-size: 20px;
            font-weight: 700;
            white-space: nowrap;
        }

        .how {
            margin-top: 8px;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: .4px;
        }

        .how div {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 2px 0;
        }

        .box {
            width: 14px;
            height: 14px;
            border: 1.5px solid var(--line);
            border-radius: 3px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            line-height: 1;
            color: #fff;
        }

        .box.on {
            background: var(--navy);
            border-color: var(--navy);
        }

        .foot td {
            vertical-align: middle;
        }

        .note {
            font-size: 14px;
        }

        .note b {
            letter-spacing: .4px;
        }

        .sum td {
            font-weight: 700;
            font-size: 16px;
            letter-spacing: .4px;
            text-align: right;
        }

        .sum td.v {
            text-align: left;
            white-space: nowrap;
        }

        .sum .bal {
            color: #b91c1c;
        }

        .sign {
            position: relative;
            display: flex;
            justify-content: space-between;
            gap: 40px;
            margin-top: 52px;
        }

        .sign div {
            flex: 1;
            text-align: center;
        }

        .sign .ln {
            border-top: 2px dotted var(--line);
            padding-top: 6px;
            font-weight: 600;
            letter-spacing: .5px;
        }

        .sign .by {
            font-size: 15px;
            min-height: 20px;
            margin-bottom: 4px;
        }

        .thanks {
            position: relative;
            text-align: center;
            font-size: 12.5px;
            color: var(--muted);
            margin-top: 18px;
        }

        /* ---------- phones ---------- */
        @media (max-width: 600px) {
            .sheet {
                padding: 20px 14px 18px;
            }

            .head {
                gap: 10px;
            }

            .head img {
                width: 62px;
            }

            .title h1 {
                font-size: 24px;
            }

            .pill {
                font-size: 15px;
                padding: 3px 10px;
            }

            table {
                font-size: 13px;
            }

            th {
                font-size: 11px;
                padding: 7px 5px;
            }

            td {
                padding: 7px 6px;
            }

            .who b {
                font-size: 15px;
            }

            .wkdates,
            .wkname {
                font-size: 12px;
                white-space: normal;
            }

            .amt {
                font-size: 16px;
            }

            .sum td {
                font-size: 13px;
            }

            .sign {
                gap: 16px;
                margin-top: 36px;
            }
        }

        /* ---------- print ---------- */
        @page {
            size: A5 portrait;
            margin: 8mm;
        }

        @media print {
            body {
                background: #fff;
            }

            .bar,
            .hint {
                display: none !important;
            }

            .sheet {
                margin: 0;
                max-width: none;
                border: 0;
                padding: 6mm 6mm 4mm;
            }

            .head img {
                width: 80px;
            }

            .title h1 {
                font-size: 32px;
            }

            .pill {
                font-size: 19px;
            }

            table {
                font-size: 12.5px;
            }
        }
    </style>
</head>

<body>
    <div class="bar">
        <button type="button" class="b-wa d-none" id="btnShare">&#10148; Share PDF (WhatsApp)</button>
        <button type="button" class="b-print" id="btnPdf">&#11015; Download PDF</button>
        @unless ($public)
            @if ($wa)
                <a class="b-wa2" href="{{ $wa }}" target="_blank" rel="noopener">&#9990; Send link to parent</a>
            @endif
            <button type="button" class="b-back" onclick="window.print()">&#128424; Print</button>
            @if ($player)
                <a class="b-back" href="{{ route('admin.players.show', $player) }}">&larr; Back to profile</a>
            @endif
        @endunless
    </div>
    <p class="pdf-msg d-none" id="pdfMsg"></p>
    <p class="hint" id="pdfHint">
        @if ($public)
            Tap "Download PDF" to save this receipt.
        @else
            <span class="share-yes d-none"><b>Share PDF</b> attaches the receipt file - pick WhatsApp, then the parent.</span>
            <span class="share-no">Download the PDF, then attach it in WhatsApp.</span>
            <b>Send link to parent</b> opens the parent's chat with a message and a link to this receipt.
        @endif
    </p>

    <div class="sheet">
        <div class="head">
            <img src="{{ asset('images/ms-logo.png') }}" alt="MS Football Academy">
            <div class="title">
                <h1>MS FOOTBALL</h1>
                <div class="row2">
                    <h1>ACADEMY</h1>
                    <span class="pill">RECEIPT</span>
                </div>
            </div>
        </div>

        <div class="meta">
            <span>Receipt No: <b>{{ $payment->receipt_no }}</b></span>
            <span>Date: <b>{{ $payment->paid_at->format('d M Y') }}</b></span>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width:30%">Student name</th>
                    <th style="width:17%">Weeks</th>
                    <th style="width:30%">Date</th>
                    <th style="width:23%">Amount</th>
                </tr>
            </thead>
            <tbody>
                @php $nRows = max(1, count($weekRows)); @endphp
                @for ($w = 0; $w < $nRows; $w++)
                    <tr class="wk">
                        @if ($w === 0)
                            <td class="who" rowspan="{{ $nRows }}">
                                <b>{{ $player?->name ?? 'Player removed' }}</b>
                                @if ($player)
                                    <span>{{ $player->player_no }} &middot; {{ $player->age_group }}</span>
                                    <span>{{ $isExtra ? 'Extra days (free)' : $plan['label'] }}</span>
                                @endif
                            </td>
                        @endif
                        <td class="wkname">
                            @if ($isExtra)
                                {{ $payment->sessions }} FREE {{ $payment->sessions === 1 ? 'DAY' : 'DAYS' }}
                            @else
                                {{ $ordinal($w + 1) }} WEEK
                            @endif
                        </td>
                        <td class="wkdates">
                            @foreach ($weekRows[$w] ?? [] as $d)
                                <div>
                                    @if ($d['mark'] === 'B')
                                        <span class="muted">Before system</span>
                                    @elseif ($d['date'])
                                        {{ $d['date']->format('D d/m/Y') }}
                                        @if ($d['mark'] === 'P')
                                            <span class="mk p">&#10003;</span>
                                        @elseif ($d['mark'] === 'A')
                                            <span class="mk a">AB</span>
                                        @endif
                                    @else
                                        <span class="muted">Next practice</span>
                                    @endif
                                </div>
                            @endforeach
                            @if ($isExtra)
                                <span class="muted">Given {{ $payment->paid_at->format('d/m/Y') }}</span>
                            @endif
                        </td>
                        @if ($w === 0)
                            <td rowspan="{{ $nRows }}">
                                <div class="amt">{{ $isExtra ? 'FREE' : $lkr($paid) }}</div>
                                <div class="muted" style="font-size:12px;margin-top:2px">Paid {{ $payment->paid_at->format('d/m/Y') }}</div>
                                @unless ($isExtra)
                                    <div class="how">
                                        @foreach ($methods as $key => $label)
                                            <div><span class="box {{ $payment->method === $key ? 'on' : '' }}">{!! $payment->method === $key ? '&#10003;' : '' !!}</span>
                                                {{ strtoupper($label) }}</div>
                                        @endforeach
                                    </div>
                                @endunless
                            </td>
                        @endif
                    </tr>
                @endfor
            </tbody>
            <tbody class="foot">
                <tr class="sum">
                    <td colspan="2" rowspan="3" class="note" style="text-align:left;vertical-align:top;font-weight:400">
                        <b>NOTE :</b>
                        {{ $payment->sessions }} {{ $payment->sessions === 1 ? 'session' : 'sessions' }}
                        ({{ $weeks }} {{ $weeks === 1 ? 'week' : 'weeks' }}){{ $payment->note ? ' - ' . $payment->note : '.' }}
                    </td>
                    <td>TOTAL</td>
                    <td class="v">{{ $isExtra ? 'FREE' : $lkr($total) }}</td>
                </tr>
                <tr class="sum">
                    <td>PAID</td>
                    <td class="v">{{ $isExtra ? '-' : $lkr($paid) }}</td>
                </tr>
                <tr class="sum">
                    <td>BALANCE</td>
                    <td class="v {{ $balance > 0 ? 'bal' : '' }}">{{ $isExtra ? '-' : $lkr($balance) }}</td>
                </tr>
            </tbody>
        </table>

        <div class="sign">
            <div>
                <div class="by">{{ $payment->receiver?->name }}</div>
                <div class="ln">SIGNATURE</div>
            </div>
            <div>
                <div class="by">{{ $payment->paid_at->format('d/m/Y') }}</div>
                <div class="ln">DATE</div>
            </div>
        </div>

        <p class="thanks">Thank you! &middot; {{ $academy }}</p>
    </div>
    <script>
        // Receipt as a real PDF file (client, 20 Nov 2026), drawn from the page in the browser.
        // Fix 20 Nov: the two libraries are on our own site (public/vendor/pdf, a CDN copy only as a
        // fallback) because a blocked CDN showed "no internet?" on phones that were online, and the PDF
        // is made as soon as the page opens, so "Share" opens the share sheet straight after the tap
        // (phones only allow sharing right after a tap - waiting for the PDF first was refused).
        (function() {
            var name = @json('Receipt-' . $payment->receipt_no . '-' . \Illuminate\Support\Str::slug($player?->name ?? 'player') . '.pdf');
            var text = @json(config('academy.name') . ' - payment receipt ' . $payment->receipt_no . ($player ? ' for ' . $player->name : ''));
            var LIBS = [
                [@json(asset('vendor/pdf/html2canvas.min.js')), 'https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js', function() { return window.html2canvas; }],
                [@json(asset('vendor/pdf/jspdf.umd.min.js')), 'https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js', function() { return window.jspdf && window.jspdf.jsPDF; }]
            ];
            var shareBtn = document.getElementById('btnShare');
            var pdfBtn = document.getElementById('btnPdf');
            var msg = document.getElementById('pdfMsg');
            var made = null; // Promise of the PDF file
            var file = null; // the PDF file once made

            function say(html, ok) {
                msg.innerHTML = html;
                msg.classList.toggle('ok', !!ok);
                msg.classList.toggle('d-none', !html);
            }

            function load(src) {
                return new Promise(function(ok, bad) {
                    var s = document.createElement('script');
                    s.src = src;
                    s.onload = ok;
                    s.onerror = function() { s.remove(); bad(new Error('could not load ' + src)); };
                    document.head.appendChild(s);
                });
            }

            // our own copy first, the CDN only if that fails
            function lib(l) {
                if (l[2]()) return Promise.resolve();
                return load(l[0]).catch(function() { return load(l[1]); }).then(function() {
                    if (!l[2]()) throw new Error('PDF tool did not start');
                });
            }

            function imagesReady(root) {
                var waits = [].map.call(root.querySelectorAll('img'), function(img) {
                    return img.complete ? null : new Promise(function(ok) { img.onload = img.onerror = ok; });
                });
                if (document.fonts && document.fonts.ready) waits.push(document.fonts.ready);
                return Promise.all(waits);
            }

            // A5 page, the receipt drawn at computer width so it looks the same on every phone
            async function build() {
                await Promise.all(LIBS.map(lib));
                var sheet = document.querySelector('.sheet');
                await imagesReady(sheet);
                var canvas = await window.html2canvas(sheet, {
                    scale: 2,
                    useCORS: true,
                    logging: false,
                    backgroundColor: '#ffffff',
                    windowWidth: 860,
                    scrollX: 0,
                    scrollY: 0,
                    onclone: function(doc) {
                        var c = doc.querySelector('.sheet');
                        c.style.width = '780px';
                        c.style.maxWidth = '780px';
                        c.style.margin = '0';
                    }
                });
                if (!canvas.width || !canvas.height) throw new Error('empty drawing');
                var pdf = new window.jspdf.jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a5' });
                var pw = 148, ph = 210, m = 6;
                var w = pw - m * 2, h = canvas.height * w / canvas.width;
                if (h > ph - m * 2) {
                    h = ph - m * 2;
                    w = canvas.width * h / canvas.height;
                }
                pdf.addImage(canvas.toDataURL('image/jpeg', 0.92), 'JPEG', (pw - w) / 2, m, w, h);
                return new File([pdf.output('blob')], name, { type: 'application/pdf' });
            }

            function make() {
                if (!made) {
                    made = build().then(function(f) {
                        file = f;
                        return f;
                    }).catch(function(e) {
                        made = null; // next tap tries again
                        throw e;
                    });
                }
                return made;
            }

            function failed(e) {
                console.error('Receipt PDF:', e);
                var why = (e && e.message) || String(e);
                var tool = /load|did not start/.test(why);
                say((tool ? 'The PDF tool could not be loaded on this phone.' : 'The PDF could not be made on this phone.') +
                    ' Please tap the button again. If it still does not work, use <a href="#" id="pdfPrint">Print &gt; Save as PDF</a>.' +
                    '<br><small style="font-weight:400">(' + AC_esc(why) + ')</small>');
                var pr = document.getElementById('pdfPrint');
                if (pr) pr.onclick = function(ev) { ev.preventDefault(); window.print(); };
            }

            function AC_esc(t) {
                var d = document.createElement('div');
                d.textContent = t;
                return d.innerHTML;
            }

            function busy(btn, on) {
                btn.disabled = on;
                if (on) {
                    btn.dataset.t = btn.innerHTML;
                    btn.innerHTML = 'Making PDF...';
                } else if (btn.dataset.t) {
                    btn.innerHTML = btn.dataset.t;
                }
            }

            var canShareFiles = false;
            try {
                canShareFiles = !!(navigator.canShare && navigator.canShare({
                    files: [new File(['x'], 'x.pdf', { type: 'application/pdf' })]
                }));
            } catch (e) {}
            if (canShareFiles) {
                shareBtn.classList.remove('d-none');
                document.querySelectorAll('.share-yes').forEach(function(el) { el.classList.remove('d-none'); });
                document.querySelectorAll('.share-no').forEach(function(el) { el.classList.add('d-none'); });
            }

            function share(f) {
                return navigator.share({ files: [f], title: name, text: text });
            }

            shareBtn.addEventListener('click', async function() {
                say('');
                if (file) {
                    // ready: share at once, still inside the tap
                    try { await share(file); } catch (e) { shareFailed(e); }
                    return;
                }
                busy(shareBtn, true);
                try {
                    var f = await make();
                    busy(shareBtn, false);
                    await share(f);
                } catch (e) {
                    busy(shareBtn, false);
                    shareFailed(e);
                }
            });

            function shareFailed(e) {
                if (e && e.name === 'AbortError') return; // closed the share sheet
                if (e && e.name === 'NotAllowedError' && file) {
                    // the PDF took longer than the phone allows after a tap: it is ready now
                    say('The PDF is ready - tap <b>Share PDF</b> again.', true);
                    return;
                }
                if (file) {
                    say('This phone could not open the share menu. Tap <b>Download PDF</b> and attach the file in WhatsApp.');
                    return;
                }
                failed(e);
            }

            pdfBtn.addEventListener('click', async function() {
                say('');
                busy(pdfBtn, !file);
                try {
                    var f = await make();
                    var a = document.createElement('a');
                    a.href = URL.createObjectURL(f);
                    a.download = name;
                    document.body.appendChild(a);
                    a.click();
                    setTimeout(function() {
                        URL.revokeObjectURL(a.href);
                        a.remove();
                    }, 4000);
                } catch (e) {
                    failed(e);
                }
                busy(pdfBtn, false);
            });

            // make it in the background now, so the buttons answer straight away
            window.addEventListener('load', function() {
                setTimeout(function() { make().catch(function() {}); }, 300);
            });
        })();
    </script>
</body>

</html>
