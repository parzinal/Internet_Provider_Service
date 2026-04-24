(() => {
    const body = document.body;
    const monthInput = document.querySelector('[data-soa-month]');
    const dateFromInput = document.querySelector('[data-soa-date-from]');
    const dateToInput = document.querySelector('[data-soa-date-to]');
    const paidBillsModal = document.querySelector('[data-soa-paid-bills-modal]');
    const invoiceModal = document.querySelector('[data-soa-summary-modal]');
    const subscriberButtons = Array.from(document.querySelectorAll('[data-open-soa-paid-bills]'));

    console.log('SOA.js initialized. Found elements:', {
        monthInput: !!monthInput,
        dateFromInput: !!dateFromInput,
        dateToInput: !!dateToInput,
        paidBillsModal: !!paidBillsModal,
        invoiceModal: !!invoiceModal,
        subscriberButtons: subscriberButtons.length
    });

    if (!(monthInput instanceof HTMLInputElement) || !(dateFromInput instanceof HTMLInputElement) || !(dateToInput instanceof HTMLInputElement)) {
        console.warn('Missing filter inputs');
        return;
    }

    const updateRangeFromMonth = () => {
        const monthValue = monthInput.value;
        if (!/^\d{4}-\d{2}$/.test(monthValue)) {
            return;
        }

        const [year, month] = monthValue.split('-');
        const monthNumber = Number.parseInt(month, 10);
        const endDate = new Date(Number.parseInt(year, 10), monthNumber, 0);

        dateFromInput.value = `${year}-${month}-01`;
        dateToInput.value = `${year}-${month}-${String(endDate.getDate()).padStart(2, '0')}`;
    };

    monthInput.addEventListener('change', updateRangeFromMonth);

    if (!(paidBillsModal instanceof HTMLElement) || !(invoiceModal instanceof HTMLElement) || subscriberButtons.length === 0) {
        console.warn('Missing modal or subscriber buttons. Early exit.', {
            paidBillsModal: !!paidBillsModal,
            invoiceModal: !!invoiceModal,
            subscribersButtonsLength: subscriberButtons.length
        });
        return;
    }

    const billsTitle = paidBillsModal.querySelector('[data-soa-paid-bills-title]');
    const billsSubtitle = paidBillsModal.querySelector('[data-soa-paid-bills-subtitle]');
    const billsFeedback = paidBillsModal.querySelector('[data-soa-paid-bills-feedback]');
    const monthlyHost = paidBillsModal.querySelector('[data-soa-paid-bills-list]');
    const yearlyHost = paidBillsModal.querySelector('[data-soa-paid-bills-yearly-list]');
    const tabs = Array.from(paidBillsModal.querySelectorAll('[data-soa-bills-tab]'));
    const panels = Array.from(paidBillsModal.querySelectorAll('[data-soa-bills-panel]'));
    const billsCloseButtons = Array.from(paidBillsModal.querySelectorAll('[data-close-soa-paid-bills]'));

    const invoiceNumber = invoiceModal.querySelector('[data-soa-summary-invoice]');
    const invoiceOrNumber = invoiceModal.querySelector('[data-soa-summary-or-number]');
    const invoicePaymentMethod = invoiceModal.querySelector('[data-soa-summary-payment-method]');
    const invoiceDate = invoiceModal.querySelector('[data-soa-summary-invoice-date]');
    const invoiceBillToName = invoiceModal.querySelector('[data-soa-summary-bill-to-name]');
    const invoiceBillToAddress = invoiceModal.querySelector('[data-soa-summary-bill-to-address]');
    const invoiceBillToPhone = invoiceModal.querySelector('[data-soa-summary-bill-to-phone]');
    const invoiceProject = invoiceModal.querySelector('[data-soa-summary-project]');
    const invoiceCoverage = invoiceModal.querySelector('[data-soa-summary-coverage]');
    const invoiceGenerated = invoiceModal.querySelector('[data-soa-summary-generated]');
    const invoiceFeedback = invoiceModal.querySelector('[data-soa-summary-feedback]');
    const invoiceRowsHost = invoiceModal.querySelector('[data-soa-summary-list]');
    const invoiceTotal = invoiceModal.querySelector('[data-soa-summary-total-billed]');
    const invoiceBalance = invoiceModal.querySelector('[data-soa-summary-total-balance]');
    const invoiceCloseButtons = Array.from(invoiceModal.querySelectorAll('[data-close-soa-summary]'));
    const backButton = invoiceModal.querySelector('[data-back-soa-paid-bills]');
    const printInvoiceButton = invoiceModal.querySelector('[data-print-soa-invoice]');

    if (
        !(billsTitle instanceof HTMLElement)
        || !(billsSubtitle instanceof HTMLElement)
        || !(billsFeedback instanceof HTMLElement)
        || !(monthlyHost instanceof HTMLElement)
        || !(yearlyHost instanceof HTMLElement)
        || !(invoiceNumber instanceof HTMLElement)
        || !(invoiceOrNumber instanceof HTMLElement)
        || !(invoicePaymentMethod instanceof HTMLElement)
        || !(invoiceDate instanceof HTMLElement)
        || !(invoiceBillToName instanceof HTMLElement)
        || !(invoiceBillToAddress instanceof HTMLElement)
        || !(invoiceBillToPhone instanceof HTMLElement)
        || !(invoiceProject instanceof HTMLElement)
        || !(invoiceCoverage instanceof HTMLElement)
        || !(invoiceGenerated instanceof HTMLElement)
        || !(invoiceFeedback instanceof HTMLElement)
        || !(invoiceRowsHost instanceof HTMLElement)
        || !(invoiceTotal instanceof HTMLElement)
        || !(invoiceBalance instanceof HTMLElement)
    ) {
        console.error('Missing required modal elements');
        return;
    }

    const moneyFormatter = new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        minimumFractionDigits: 2,
    });
    const dateFormatter = new Intl.DateTimeFormat('en-PH', { year: 'numeric', month: '2-digit', day: '2-digit' });
    const dateTimeFormatter = new Intl.DateTimeFormat('en-PH', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false,
    });

    const formatDate = (value) => {
        const parsed = new Date(String(value || ''));
        return Number.isNaN(parsed.getTime()) ? '-' : dateFormatter.format(parsed);
    };

    const formatDateTime = (value) => {
        const parsed = new Date(String(value || ''));
        return Number.isNaN(parsed.getTime()) ? dateTimeFormatter.format(new Date()) : dateTimeFormatter.format(parsed);
    };

    const money = (value) => {
        const n = Number.parseFloat(String(value ?? '0'));
        return moneyFormatter.format(Number.isFinite(n) ? n : 0);
    };

    const setFeedback = (node, message, isError = false) => {
        const text = String(message || '').trim();
        node.hidden = text === '';
        node.textContent = text;
        node.classList.toggle('is-error', isError);
    };

    const renderEmpty = (host, cols, message) => {
        host.innerHTML = `<tr><td colspan="${cols}" class="muted">${message}</td></tr>`;
    };

    const toggleBodyLock = () => {
        body.classList.toggle('modal-open', !paidBillsModal.hidden || !invoiceModal.hidden);
    };

    const showModal = (modal) => {
        modal.hidden = false;
        requestAnimationFrame(() => modal.classList.add('is-visible'));
        toggleBodyLock();
    };

    const hideModal = (modal) => {
        modal.classList.remove('is-visible');
        window.setTimeout(() => {
            modal.hidden = true;
            toggleBodyLock();
        }, 180);
    };

    const activateTab = (tabName) => {
        const active = tabName === 'yearly' ? 'yearly' : 'monthly';
        tabs.forEach((tab) => {
            if (!(tab instanceof HTMLButtonElement)) {
                return;
            }

            const isActive = tab.dataset.soaBillsTab === active;
            tab.classList.toggle('is-active', isActive);
            tab.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });

        panels.forEach((panel) => {
            if (panel instanceof HTMLElement) {
                panel.hidden = panel.dataset.soaBillsPanel !== active;
            }
        });
    };

    let activeSubscriberId = 0;
    let activeSubscriberName = 'Subscriber';
    let billsReqToken = 0;
    let invoiceReqToken = 0;

    const fillInvoice = (payload, periodType, year) => {
        const data = payload.data || {};
        const subscriber = data.subscriber || {};
        const invoice = data.invoice || {};
        const filters = data.filters || {};
        const totals = data.totals || {};

        const accountNumber = String(subscriber.account_number || '').trim();

        invoiceNumber.textContent = String(invoice.number || '[INVOICE #]');
        invoiceDate.textContent = formatDate(invoice.date || new Date());
        invoiceBillToName.textContent = String(subscriber.subscriber_name || activeSubscriberName);
        invoiceBillToAddress.textContent = String(subscriber.address || '').trim() || '[Client Address]';
        invoiceBillToPhone.textContent = String(subscriber.contact_number || '').trim() || '[Client Phone]';
        invoiceProject.textContent = periodType === 'yearly'
            ? `Yearly Statement of Account (${year})${accountNumber !== '' ? ` - ${accountNumber}` : ''}`
            : accountNumber !== '' ? `Internet Service Subscription (${accountNumber})` : 'Internet Service Subscription';
        invoiceCoverage.textContent = `Coverage: ${String(filters.date_from || '-')} to ${String(filters.date_to || '-')}`;
        invoiceGenerated.textContent = `Generated: ${formatDateTime(data.generated_at || new Date())}`;

        let lineItems = Array.isArray(data.line_items) ? data.line_items : [];
        if (lineItems.length === 0 && Array.isArray(data.summary)) {
            lineItems = data.summary.map((row) => ({
                description: `Billing for ${String(row.billing_month || '-')}`,
                date: String(row.due_date || ''),
                or_number: '-',
                mop: 'BILL',
                amount: Number.parseFloat(String(row.billed_amount ?? '0')),
            }));
        }

        const firstLine = lineItems[0] || {};
        invoiceOrNumber.textContent = String(firstLine.or_number || '-').trim() || '-';
        invoicePaymentMethod.textContent = String(firstLine.mop || 'CASH').trim() || 'CASH';

        if (lineItems.length === 0) {
            renderEmpty(invoiceRowsHost, 5, 'No invoice rows found for this selection.');
        } else {
            invoiceRowsHost.innerHTML = lineItems.map((row) => `
                <tr>
                    <td>${String(row.description || '-')}</td>
                    <td>${formatDate(row.date || '')}</td>
                    <td>${String(row.or_number || '-')}</td>
                    <td>${String(row.mop || 'CASH')}</td>
                    <td class="right">${money(row.amount)}</td>
                </tr>
            `).join('');
        }

        invoiceTotal.textContent = money(totals.paid_amount ?? 0);
        invoiceBalance.textContent = money(totals.balance ?? 0);
    };

    const loadInvoice = async (periodType, billId, year) => {
        const token = ++invoiceReqToken;
        setFeedback(invoiceFeedback, '');
        invoiceOrNumber.textContent = '-';
        invoicePaymentMethod.textContent = 'CASH';
        renderEmpty(invoiceRowsHost, 5, 'Loading statement of account invoice...');
        invoiceTotal.textContent = money(0);
        invoiceBalance.textContent = money(0);

        const params = new URLSearchParams();
        params.set('subscriber_id', String(activeSubscriberId));
        params.set('period_type', periodType);
        params.set('billing_month', monthInput.value || '');

        if (periodType === 'monthly') {
            params.set('bill_id', String(billId));
            params.set('date_from', dateFromInput.value || '');
            params.set('date_to', dateToInput.value || '');
        } else {
            params.set('year', year);
            params.set('date_from', `${year}-01-01`);
            params.set('date_to', `${year}-12-31`);
        }

        showModal(invoiceModal);

        try {
            const response = await fetch(`/soa/subscriber-summary?${params.toString()}`, {
                headers: { Accept: 'application/json' },
            });
            const payload = await response.json();

            if (token !== invoiceReqToken) {
                return;
            }

            if (!response.ok || !payload || payload.success !== true || typeof payload.data !== 'object') {
                const message = payload && typeof payload.message === 'string'
                    ? payload.message
                    : 'Unable to load statement of account invoice.';
                setFeedback(invoiceFeedback, message, true);
                renderEmpty(invoiceRowsHost, 5, 'No billing data available.');
                return;
            }

            fillInvoice(payload, periodType, year);
        } catch (_error) {
            if (token !== invoiceReqToken) {
                return;
            }

            setFeedback(invoiceFeedback, 'Unable to load statement of account invoice.', true);
            renderEmpty(invoiceRowsHost, 5, 'No billing data available.');
        }
    };

    const loadPaidBills = async (subscriberId, subscriberName) => {
        activeSubscriberId = subscriberId;
        activeSubscriberName = subscriberName;
        const token = ++billsReqToken;

        console.log('loadPaidBills called for:', { subscriberId, subscriberName });

        billsTitle.textContent = `${subscriberName} Paid Bills`;
        billsSubtitle.textContent = 'Select a paid bill to open the SOA invoice form.';
        setFeedback(billsFeedback, '');
        renderEmpty(monthlyHost, 6, 'Loading paid bills...');
        renderEmpty(yearlyHost, 7, 'Loading yearly SOA summaries...');
        activateTab('monthly');
        console.log('About to show modal');
        showModal(paidBillsModal);
        console.log('Modal shown');

        try {
            const response = await fetch(`/soa/subscriber-paid-bills?subscriber_id=${subscriberId}`, {
                headers: { Accept: 'application/json' },
            });
            const payload = await response.json();

            if (token !== billsReqToken) {
                return;
            }

            if (!response.ok || !payload || payload.success !== true || typeof payload.data !== 'object') {
                const message = payload && typeof payload.message === 'string' ? payload.message : 'Unable to load paid bills.';
                setFeedback(billsFeedback, message, true);
                renderEmpty(monthlyHost, 6, 'No paid bills available.');
                renderEmpty(yearlyHost, 7, 'No yearly SOA summaries available.');
                return;
            }

            const data = payload.data || {};
            const subscriber = data.subscriber || {};
            const accountNumber = String(subscriber.account_number || '').trim();
            billsTitle.textContent = `${String(subscriber.subscriber_name || subscriberName)} Paid Bills`;
            billsSubtitle.textContent = accountNumber !== '' ? `Account Number: ${accountNumber}` : billsSubtitle.textContent;

            const monthlyRows = Array.isArray(data.paid_bills) ? data.paid_bills : [];
            const yearlyRows = Array.isArray(data.yearly_summaries) ? data.yearly_summaries : [];

            if (monthlyRows.length === 0) {
                renderEmpty(monthlyHost, 6, 'No paid bills found for this subscriber.');
            } else {
                monthlyHost.innerHTML = monthlyRows.map((row, index) => `
                    <tr>
                        <td>${index + 1}</td>
                        <td>${String(row.billing_month || '-')}</td>
                        <td>${formatDate(row.due_date || '')}</td>
                        <td class="right">${money(row.paid_amount)}</td>
                        <td>${formatDate(row.paid_at || '')}</td>
                        <td class="right"><button type="button" class="btn btn-outline soa-paid-bill-open" data-open-soa-invoice="true" data-bill-id="${Number.parseInt(String(row.bill_id || '0'), 10) || 0}">Open SOA</button></td>
                    </tr>
                `).join('');
            }

            if (yearlyRows.length === 0) {
                renderEmpty(yearlyHost, 7, 'No yearly SOA summaries found for this subscriber.');
            } else {
                yearlyHost.innerHTML = yearlyRows.map((row, index) => {
                    const year = String(row.year || '').trim();
                    return `
                        <tr>
                            <td>${index + 1}</td>
                            <td>${year !== '' ? year : '-'}</td>
                            <td>${String(row.bill_count || 0)}</td>
                            <td class="right">${money(row.paid_amount)}</td>
                            <td class="right">${money(row.balance)}</td>
                            <td>${formatDate(row.last_paid_at || '')}</td>
                            <td class="right"><button type="button" class="btn btn-outline soa-paid-bill-open" data-open-soa-yearly="true" data-year="${year}">Open SOA</button></td>
                        </tr>
                    `;
                }).join('');
            }
        } catch (_error) {
            if (token !== billsReqToken) {
                return;
            }

            setFeedback(billsFeedback, 'Unable to load paid bills.', true);
            renderEmpty(monthlyHost, 6, 'No paid bills available.');
            renderEmpty(yearlyHost, 7, 'No yearly SOA summaries available.');
        }
    };

    subscriberButtons.forEach((button) => {
        if (!(button instanceof HTMLButtonElement)) {
            return;
        }

        button.addEventListener('click', (event) => {
            console.log('Subscriber button clicked!');
            event.preventDefault();
            const subscriberId = Number.parseInt(button.dataset.subscriberId || '', 10);
            const subscriberName = String(button.dataset.subscriberName || 'Subscriber').trim() || 'Subscriber';
            console.log('Loading paid bills for:', subscriberId, subscriberName);
            if (subscriberId <= 0) {
                console.warn('Invalid subscriber ID:', subscriberId);
                return;
            }

            void loadPaidBills(subscriberId, subscriberName);
        });
    });

    tabs.forEach((tab) => {
        if (tab instanceof HTMLButtonElement) {
            tab.addEventListener('click', () => activateTab(tab.dataset.soaBillsTab || 'monthly'));
        }
    });

    paidBillsModal.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }

        const monthlyButton = target.closest('[data-open-soa-invoice]');
        if (monthlyButton instanceof HTMLButtonElement) {
            const billId = Number.parseInt(monthlyButton.dataset.billId || '', 10);
            if (billId <= 0 || activeSubscriberId <= 0) {
                return;
            }

            hideModal(paidBillsModal);
            void loadInvoice('monthly', billId, '');
            return;
        }

        const yearlyButton = target.closest('[data-open-soa-yearly]');
        if (!(yearlyButton instanceof HTMLButtonElement)) {
            return;
        }

        const year = String(yearlyButton.dataset.year || '').trim();
        if (!/^\d{4}$/.test(year) || activeSubscriberId <= 0) {
            return;
        }

        hideModal(paidBillsModal);
        void loadInvoice('yearly', 0, year);
    });

    billsCloseButtons.forEach((button) => {
        if (button instanceof HTMLElement) {
            button.addEventListener('click', () => hideModal(paidBillsModal));
        }
    });

    invoiceCloseButtons.forEach((button) => {
        if (button instanceof HTMLElement) {
            button.addEventListener('click', () => hideModal(invoiceModal));
        }
    });

    if (backButton instanceof HTMLButtonElement) {
        backButton.addEventListener('click', () => {
            hideModal(invoiceModal);
            if (activeSubscriberId > 0) {
                window.setTimeout(() => showModal(paidBillsModal), 190);
            }
        });
    }

    const clearPrintFlag = () => body.classList.remove('printing-soa-invoice');

    if (printInvoiceButton instanceof HTMLButtonElement) {
        printInvoiceButton.addEventListener('click', () => {
            body.classList.add('printing-soa-invoice');
            window.print();
            window.setTimeout(clearPrintFlag, 700);
        });
    }

    window.addEventListener('afterprint', clearPrintFlag);

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        if (!invoiceModal.hidden) {
            hideModal(invoiceModal);
            return;
        }

        if (!paidBillsModal.hidden) {
            hideModal(paidBillsModal);
        }
    });
})();
