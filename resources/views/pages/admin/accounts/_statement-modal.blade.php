{{-- ══════════════════════════════════════════
     موديل كشف الحساب (نسخ الرابط / فتح الرابط / تنزيل PDF)
     ══════════════════════════════════════════ --}}
<div class="cmyk-modal" id="statementModal" hidden>
    <div class="cmyk-modal-backdrop" id="statementBackdrop"></div>
    <div class="cmyk-modal-panel" role="dialog" aria-modal="true" aria-labelledby="stmtModalTitle" style="width:min(450px,100%);">
        <div class="cmyk-modal-head">
            <div>
                <h2 id="stmtModalTitle" style="margin:0;">كشف الحساب</h2>
                <p id="stmtAccountLabel" style="margin:4px 0 0;font-size:12.5px;color:var(--muted);"></p>
            </div>
            <button type="button" class="btn" id="btnCloseStatement" style="padding:4px 9px;font-size:13px;" aria-label="إغلاق">✕</button>
        </div>

        <div class="cmyk-modal-error" id="stmtError"></div>

        <div style="margin-bottom:14px;">
            <label for="stmtLinkInput" style="display:block;font-size:12px;font-weight:700;color:var(--muted);margin-bottom:6px;">
                رابط كشف الحساب العام
            </label>
            <input
                type="text"
                id="stmtLinkInput"
                class="input"
                readonly
                dir="ltr"
                value="جاري تجهيز الرابط..."
                style="font-size:12px;padding:7px 10px;background:var(--subtle);color:var(--text);text-align:left;"
                onclick="this.select()"
            >
        </div>

        <div style="display:flex;flex-wrap:wrap;gap:7px;align-items:center;">
            <button type="button" class="btn" id="btnStmtCopy" disabled style="padding:5px 10px;font-size:12px;border-radius:7px;gap:5px;">
                <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                </svg>
                <span>نسخ الرابط</span>
            </button>

            <a href="#" target="_blank" rel="noopener" class="btn btn-primary" id="btnStmtOpen" aria-disabled="true" style="padding:5px 10px;font-size:12px;border-radius:7px;gap:5px;pointer-events:none;opacity:.55;">
                <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                </svg>
                <span>فتح الرابط</span>
            </a>

            <button type="button" class="btn btn-emerald" id="btnStmtPdf" disabled style="padding:5px 10px;font-size:12px;border-radius:7px;gap:5px;">
                <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>تنزيل الكشف PDF</span>
            </button>
        </div>

        <div style="display:flex;justify-content:flex-end;margin-top:14px;padding-top:10px;border-top:1px solid var(--border);">
            <button type="button" class="btn" id="btnCloseStatement2" style="padding:5px 12px;font-size:12px;border-radius:7px;">إغلاق</button>
        </div>
    </div>
</div>

{{-- Toast مشترك --}}
<div id="cmykStatementToast" style="
    display:none;position:fixed;bottom:24px;left:50%;transform:translateX(-50%);
    background:#0f172a;color:#fff;padding:10px 20px;border-radius:10px;
    font-size:13px;font-weight:700;z-index:500;box-shadow:0 8px 24px rgba(0,0,0,.2);
    white-space:nowrap;
"></div>

<script>
(function () {
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const modal = document.getElementById('statementModal');
    const linkInput = document.getElementById('stmtLinkInput');
    const accountLabel = document.getElementById('stmtAccountLabel');
    const errorBox = document.getElementById('stmtError');
    const btnCopy = document.getElementById('btnStmtCopy');
    const btnOpen = document.getElementById('btnStmtOpen');
    const btnPdf = document.getElementById('btnStmtPdf');

    let currentUrl = '';
    let activePdfCleanup = null;
    let toastTimer = null;

    window.showCmykToast = function (msg, ms = 2800) {
        const t = document.getElementById('cmykStatementToast');
        if (!t) return;
        t.textContent = msg;
        t.style.display = 'block';
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => { t.style.display = 'none'; }, ms);
    };

    function setActionsEnabled(enabled) {
        btnCopy.disabled = !enabled;
        btnPdf.disabled = !enabled;
        if (enabled && currentUrl) {
            btnOpen.href = currentUrl;
            btnOpen.removeAttribute('aria-disabled');
            btnOpen.style.pointerEvents = '';
            btnOpen.style.opacity = '';
        } else {
            btnOpen.href = '#';
            btnOpen.setAttribute('aria-disabled', 'true');
            btnOpen.style.pointerEvents = 'none';
            btnOpen.style.opacity = '.55';
        }
    }

    function closeStatementModal() {
        if (!modal) return;
        modal.hidden = true;
        document.body.style.overflow = '';
    }

    window.openStatementModal = async function ({ shareUrl, name = '', code = '' }) {
        if (!modal || !shareUrl) return;

        currentUrl = '';
        errorBox.classList.remove('is-visible');
        errorBox.textContent = '';
        accountLabel.textContent = [name, code ? '(' + code + ')' : ''].filter(Boolean).join(' ');
        linkInput.value = 'جاري تجهيز الرابط...';
        setActionsEnabled(false);

        modal.hidden = false;
        document.body.style.overflow = 'hidden';

        try {
            const res = await fetch(shareUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': CSRF,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.url) {
                throw new Error(data.message || 'تعذّر إنشاء رابط كشف الحساب.');
            }
            currentUrl = data.url;
            linkInput.value = currentUrl;
            setActionsEnabled(true);
        } catch (err) {
            linkInput.value = '';
            errorBox.textContent = err?.message || 'تعذّر إنشاء رابط كشف الحساب.';
            errorBox.classList.add('is-visible');
        }
    };

    async function copyLink() {
        if (!currentUrl) return;
        const label = btnCopy.querySelector('span');
        const origText = label ? label.textContent : 'نسخ الرابط';
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(currentUrl);
            } else {
                linkInput.focus();
                linkInput.select();
                document.execCommand('copy');
            }
            if (label) label.textContent = '✓ تم النسخ';
            window.showCmykToast('✓ تم نسخ رابط كشف الحساب');
            setTimeout(() => {
                if (label) label.textContent = origText;
            }, 1800);
        } catch {
            window.showCmykToast('⚠ تعذّر نسخ الرابط تلقائياً، انسخه من الحقل أعلاه', 3500);
        }
    }

    function downloadPdf() {
        if (!currentUrl) return;
        if (activePdfCleanup) activePdfCleanup();

        const label = btnPdf.querySelector('span');
        const origText = label ? label.textContent : 'تنزيل PDF';
        btnPdf.disabled = true;
        if (label) label.textContent = 'جاري التجهيز…';

        const sep = currentUrl.includes('?') ? '&' : '?';
        const iframe = document.createElement('iframe');
        iframe.style.cssText = 'position:fixed;left:-99999px;top:0;width:1050px;height:1400px;border:0;visibility:visible;';
        iframe.src = currentUrl + sep + 'download=1';

        let finished = false;
        const cleanup = () => {
            if (finished) return;
            finished = true;
            window.removeEventListener('message', onMessage);
            clearTimeout(timeoutId);
            if (iframe.parentNode) iframe.parentNode.removeChild(iframe);
            btnPdf.disabled = !currentUrl;
            if (label) label.textContent = origText;
            activePdfCleanup = null;
        };
        activePdfCleanup = cleanup;

        const onMessage = (e) => {
            if (e.origin !== window.location.origin) return;
            if (e.data?.type !== 'cmyk-statement-pdf') return;

            if (e.data.status === 'done') {
                cleanup();
                window.showCmykToast('✓ تم تنزيل كشف الحساب PDF');
            } else if (e.data.status === 'fallback-print') {
                cleanup();
                window.open(currentUrl + sep + 'print=1', '_blank');
            } else {
                cleanup();
                window.showCmykToast('⚠ تعذّر إنشاء ملف PDF');
            }
        };

        const timeoutId = setTimeout(() => {
            cleanup();
            window.showCmykToast('⚠ استغرق تجهيز ملف PDF وقتاً أطول من المتوقع');
        }, 25000);

        window.addEventListener('message', onMessage);
        document.body.appendChild(iframe);
    }

    document.getElementById('btnCloseStatement')?.addEventListener('click', closeStatementModal);
    document.getElementById('btnCloseStatement2')?.addEventListener('click', closeStatementModal);
    document.getElementById('statementBackdrop')?.addEventListener('click', closeStatementModal);
    btnCopy?.addEventListener('click', copyLink);
    btnPdf?.addEventListener('click', downloadPdf);

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal && !modal.hidden) {
            closeStatementModal();
        }
    });
})();
</script>
