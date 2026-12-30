const ZERO_DECIMAL_CURRENCIES = new Set(['XOF', 'XAF']);
const THREE_DECIMAL_CURRENCIES = new Set(['TND']);

function formatAmount(value, currency) {
    const decimals = ZERO_DECIMAL_CURRENCIES.has(currency)
        ? 0
        : (THREE_DECIMAL_CURRENCIES.has(currency) ? 3 : 2);
    const factor = 10 ** decimals;
    const rounded = Math.round(value * factor) / factor;
    const locale = document.documentElement.lang === 'fr' ? 'fr-FR' : 'en-US';
    const formatted = new Intl.NumberFormat(locale, {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    }).format(rounded);

    return `${formatted} ${currency}`;
}

async function copyTextToClipboard(text) {
    if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch {
            // Fall through to execCommand fallback.
        }
    }

    const textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.setAttribute('readonly', '');
    textarea.style.position = 'fixed';
    textarea.style.top = '-9999px';
    textarea.style.opacity = '0';
    document.body.appendChild(textarea);
    textarea.focus();
    textarea.select();

    let copied = false;
    try {
        copied = document.execCommand('copy');
    } finally {
        document.body.removeChild(textarea);
    }

    return copied;
}

export function initLanding() {
    const calcRoot = document.querySelector('[data-credit-calculator]');
    if (calcRoot) {
        const priceEl = calcRoot.querySelector('[data-calc-price]');
        const currencyEl = calcRoot.querySelector('[data-calc-currency]');
        const durationEl = calcRoot.querySelector('[data-calc-duration]');
        const unitEl = calcRoot.querySelector('[data-calc-unit]');
        const modeEl = calcRoot.querySelector('[data-calc-mode]');
        const resultEl = calcRoot.querySelector('[data-calc-result]');
        const detailEl = calcRoot.querySelector('[data-calc-detail]');

        const update = () => {
            const monthlyPrice = Math.max(0, Number.parseFloat(priceEl.value) || 0);
            const currency = currencyEl.value || 'XOF';
            const rawDuration = Math.max(0, Number.parseFloat(durationEl.value) || 0);
            const unit = unitEl.value;
            const mode = modeEl.value;

            const totalHours = unit === 'days' ? rawDuration * 24 : rawDuration;
            const cappedHours = Math.min(totalHours, 30 * 24);
            const pct = Math.min(100, (cappedHours / (30 * 24)) * 100);

            let billableDays;
            let credit;
            let billableLabel;

            if (mode === 'day_floor') {
                billableDays = Math.floor(cappedHours / 24);
                credit = (monthlyPrice * billableDays) / 30;
                const unitLabel = billableDays === 1
                    ? calcRoot.dataset.labelBillableDay
                    : calcRoot.dataset.labelBillableDays;
                billableLabel = `${billableDays} ${unitLabel}`;
            } else {
                billableDays = cappedHours / 24;
                credit = (monthlyPrice * cappedHours) / (30 * 24);
                billableLabel = `${billableDays.toFixed(1)} ${calcRoot.dataset.labelExactDays}`;
            }

            resultEl.textContent = formatAmount(credit, currency);
            detailEl.textContent = `${billableLabel} · ${pct.toFixed(1)}% ${calcRoot.dataset.labelPeriod}`;
        };

        [priceEl, currencyEl, durationEl, unitEl, modeEl].forEach((input) => {
            input.addEventListener('input', update);
            input.addEventListener('change', update);
        });

        update();
    }

    const copyBtn = document.querySelector('[data-copy-snippet]');
    const snippetEl = document.querySelector('[data-docker-snippet]');
    if (copyBtn && snippetEl) {
        const defaultLabel = copyBtn.textContent;
        let resetTimerId = null;

        copyBtn.addEventListener('click', async () => {
            try {
                const copied = await copyTextToClipboard(snippetEl.textContent.trim());
                if (!copied) {
                    return;
                }

                copyBtn.textContent = copyBtn.dataset.copiedLabel || 'Copied';
                if (resetTimerId !== null) {
                    window.clearTimeout(resetTimerId);
                }
                resetTimerId = window.setTimeout(() => {
                    copyBtn.textContent = defaultLabel;
                    resetTimerId = null;
                }, 1800);
            } catch {
                // Ignore clipboard errors in restricted contexts.
            }
        });
    }
}
