const ZERO_DECIMAL_CURRENCIES = new Set(['XOF', 'XAF']);

function formatAmount(value, currency) {
    const decimals = ZERO_DECIMAL_CURRENCIES.has(currency) ? 0 : 2;
    const rounded = decimals === 0 ? Math.round(value) : Math.round(value * 100) / 100;
    const locale = document.documentElement.lang === 'fr' ? 'fr-FR' : 'en-US';
    const formatted = new Intl.NumberFormat(locale, {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    }).format(rounded);

    return `${formatted} ${currency}`;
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
    if (copyBtn && snippetEl && navigator.clipboard) {
        const defaultLabel = copyBtn.textContent;
        copyBtn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(snippetEl.textContent.trim());
                copyBtn.textContent = copyBtn.dataset.copiedLabel || 'Copied';
                window.setTimeout(() => {
                    copyBtn.textContent = defaultLabel;
                }, 1800);
            } catch {
                // Ignore clipboard errors in restricted contexts.
            }
        });
    }
}
