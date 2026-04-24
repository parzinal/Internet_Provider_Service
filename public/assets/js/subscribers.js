(() => {
    const body = document.body;
    const addButtons = Array.from(document.querySelectorAll('[data-open-add-subscriber]'));
    const editButtons = Array.from(document.querySelectorAll('[data-edit-subscriber]'));
    const modal = document.querySelector('[data-subscriber-modal]');

    if ((addButtons.length === 0 && editButtons.length === 0) || !modal) {
        return;
    }

    const form = modal.querySelector('form');
    const closeButtons = modal.querySelectorAll('[data-close-add-subscriber]');
    const firstField = modal.querySelector('input:not([type="hidden"]), select, textarea');
    const title = modal.querySelector('#add-subscriber-title');
    const subtitle = modal.querySelector('.modal-header .panel-subtitle');
    const saveButton = modal.querySelector('[data-save-subscriber-button]');
    const subscriberIdField = modal.querySelector('[data-subscriber-id-field]');
    const tabButtons = Array.from(modal.querySelectorAll('[data-modal-tab]'));
    const tabPanels = Array.from(modal.querySelectorAll('[data-modal-panel]'));
    const prevSectionButton = modal.querySelector('[data-modal-prev-section]');
    const nextSectionButton = modal.querySelector('[data-modal-next-section]');
    const defaultFocusTarget = addButtons[0] ?? editButtons[0];
    const hasTabs = tabButtons.length > 0 && tabPanels.length > 0;
    const sectionOrder = tabButtons
        .map((button) => button.dataset.modalTab || '')
        .filter((section) => section !== '');
    let closeTimer = null;
    let lastTrigger = defaultFocusTarget;

    if (!form || !title || !subtitle || !saveButton || !subscriberIdField) {
        return;
    }

    const originalSubtitle = subtitle.textContent || '';

    const focusFirstField = (panel) => {
        if (!(panel instanceof HTMLElement)) {
            return;
        }

        const focusTarget = panel.querySelector('input:not([type="hidden"]), select, textarea');
        if (focusTarget instanceof HTMLElement) {
            focusTarget.focus();
        }
    };

    const activeSectionId = () => {
        const activeTab = tabButtons.find((button) => button.classList.contains('is-active'));
        return activeTab?.dataset.modalTab || sectionOrder[0] || '';
    };

    const sectionIndex = (sectionId) => sectionOrder.indexOf(sectionId);

    const syncSectionNavButtons = () => {
        if (!hasTabs) {
            return;
        }

        const currentIndex = sectionIndex(activeSectionId());
        const lastIndex = sectionOrder.length - 1;

        if (prevSectionButton instanceof HTMLButtonElement) {
            prevSectionButton.disabled = currentIndex <= 0;
        }

        if (nextSectionButton instanceof HTMLButtonElement) {
            nextSectionButton.disabled = currentIndex >= lastIndex;
        }
    };

    const activateSection = (sectionId, shouldFocusField = false) => {
        if (!hasTabs || sectionId === '') {
            return;
        }

        tabButtons.forEach((button) => {
            const isActive = button.dataset.modalTab === sectionId;
            button.classList.toggle('is-active', isActive);
            button.setAttribute('aria-selected', isActive ? 'true' : 'false');
            button.setAttribute('tabindex', isActive ? '0' : '-1');
        });

        tabPanels.forEach((panel) => {
            const isActive = panel.dataset.modalPanel === sectionId;
            panel.classList.toggle('is-active', isActive);
            panel.hidden = !isActive;

            if (isActive && shouldFocusField) {
                focusFirstField(panel);
            }
        });

        syncSectionNavButtons();
    };

    const moveSection = (step) => {
        if (!hasTabs) {
            return;
        }

        const currentIndex = sectionIndex(activeSectionId());
        const nextIndex = Math.min(Math.max(currentIndex + step, 0), sectionOrder.length - 1);

        if (nextIndex !== currentIndex) {
            activateSection(sectionOrder[nextIndex], true);
        }
    };

    const activateSectionForField = (field) => {
        if (!hasTabs || !(field instanceof HTMLElement)) {
            return;
        }

        const ownerPanel = field.closest('[data-modal-panel]');
        if (ownerPanel instanceof HTMLElement) {
            const targetSection = ownerPanel.dataset.modalPanel || '';
            activateSection(targetSection, false);
        }
    };

    const setExpandedState = (expanded) => {
        addButtons.forEach((button) => {
            button.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        });
    };

    const setFormValue = (fieldId, value) => {
        const field = form.querySelector(`#${fieldId}`);
        if (!(field instanceof HTMLInputElement || field instanceof HTMLSelectElement || field instanceof HTMLTextAreaElement)) {
            return;
        }

        field.value = value ?? '';
    };

    const parseAmount = (value) => {
        const number = Number.parseFloat(String(value ?? '').trim());
        return Number.isFinite(number) ? number : 0;
    };

    const recalculateCableFee = () => {
        const totalCableMetersField = form.querySelector('#total_cable_meters');
        const freeCableMetersField = form.querySelector('#free_cable_meters');
        const extraMeterRateField = form.querySelector('#extra_meter_rate');
        const cableFeeField = form.querySelector('#cable_fee');

        if (
            !(totalCableMetersField instanceof HTMLInputElement)
            || !(freeCableMetersField instanceof HTMLInputElement)
            || !(extraMeterRateField instanceof HTMLInputElement)
            || !(cableFeeField instanceof HTMLInputElement)
        ) {
            return;
        }

        const totalMeters = parseAmount(totalCableMetersField.value);
        const freeMeters = parseAmount(freeCableMetersField.value);
        const extraRate = parseAmount(extraMeterRateField.value);
        const excessMeters = Math.max(totalMeters - freeMeters, 0);
        const cableFee = excessMeters * extraRate;

        cableFeeField.value = cableFee.toFixed(2);
    };

    const bindCableComputationListeners = () => {
        ['total_cable_meters', 'free_cable_meters', 'extra_meter_rate'].forEach((fieldId) => {
            const field = form.querySelector(`#${fieldId}`);
            if (field instanceof HTMLInputElement) {
                field.addEventListener('input', recalculateCableFee);
                field.addEventListener('change', recalculateCableFee);
            }
        });
    };

    const clearIdPhotoInput = () => {
        const idPhotoField = form.querySelector('#id_photo');
        if (idPhotoField instanceof HTMLInputElement) {
            idPhotoField.value = '';
        }
    };

    const setAddMode = () => {
        form.setAttribute('action', '/subscribers');
        form.reset();
        subscriberIdField.value = '';
        setFormValue('status', 'active');
        setFormValue('subscriber_type', 'new_subscriber');
        setFormValue('plan_name', '');
        setFormValue('id_type', 'national_id');
        clearIdPhotoInput();
        recalculateCableFee();
        title.textContent = 'Add New Subscriber';
        subtitle.textContent = originalSubtitle;
        saveButton.textContent = 'Save Subscriber';
        if (hasTabs) {
            activateSection(sectionOrder[0] || '', false);
        }
    };

    const setEditMode = (button) => {
        form.setAttribute('action', '/subscribers/update');
        subscriberIdField.value = button.dataset.subscriberId || '';
        title.textContent = 'Edit Subscriber';
        subtitle.textContent = 'Update subscriber profile, contact details, and pricing values.';
        saveButton.textContent = 'Update Subscriber';

        setFormValue('account_number', button.dataset.accountNumber);
        setFormValue('first_name', button.dataset.firstName);
        setFormValue('last_name', button.dataset.lastName);
        setFormValue('middle_name', button.dataset.middleName);
        setFormValue('status', button.dataset.status || 'active');
        setFormValue('subscriber_type', button.dataset.subscriberType || 'new_subscriber');
        setFormValue('plan_name', button.dataset.planName || '');
        setFormValue('id_type', button.dataset.idType || 'other');
        setFormValue('contact_number', button.dataset.contactNumber);
        setFormValue('email', button.dataset.email);
        setFormValue('address', button.dataset.address);
        setFormValue('total_cable_meters', button.dataset.totalCableMeters);
        setFormValue('free_cable_meters', button.dataset.freeCableMeters);
        setFormValue('extra_meter_rate', button.dataset.extraMeterRate);
        setFormValue('cable_fee', button.dataset.cableFee);
        setFormValue('internet_fee', button.dataset.internetFee);
        setFormValue('due_day_override', button.dataset.dueDayOverride);
        setFormValue('modem_cost', button.dataset.modemCost);
        setFormValue('misc_fee', button.dataset.miscFee);
        clearIdPhotoInput();
        recalculateCableFee();
        if (hasTabs) {
            activateSection(sectionOrder[0] || '', false);
        }
    };

    const openModal = (trigger) => {
        if (closeTimer !== null) {
            window.clearTimeout(closeTimer);
            closeTimer = null;
        }

        if (trigger instanceof HTMLElement) {
            lastTrigger = trigger;
        }

        modal.hidden = false;
        requestAnimationFrame(() => {
            modal.classList.add('is-visible');
        });
        body.classList.add('modal-open');
        setExpandedState(true);

        if (hasTabs) {
            const currentSection = activeSectionId();
            const activePanel = tabPanels.find((panel) => panel.dataset.modalPanel === currentSection);
            focusFirstField(activePanel);
        } else if (firstField instanceof HTMLElement) {
            firstField.focus();
        }
    };

    const closeModal = () => {
        modal.classList.remove('is-visible');
        body.classList.remove('modal-open');
        setExpandedState(false);

        closeTimer = window.setTimeout(() => {
            modal.hidden = true;
            closeTimer = null;
        }, 180);

        const focusTarget = lastTrigger instanceof HTMLElement ? lastTrigger : defaultFocusTarget;
        focusTarget.focus();
    };

    addButtons.forEach((button) => {
        button.addEventListener('click', () => {
            setAddMode();
            openModal(button);
        });
    });

    editButtons.forEach((button) => {
        button.addEventListener('click', () => {
            setEditMode(button);
            openModal(button);
        });
    });

    closeButtons.forEach((button) => {
        button.addEventListener('click', closeModal);
    });

    if (hasTabs) {
        tabButtons.forEach((button) => {
            button.addEventListener('click', () => {
                activateSection(button.dataset.modalTab || '', true);
            });

            button.addEventListener('keydown', (event) => {
                if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') {
                    return;
                }

                const currentIndex = sectionIndex(button.dataset.modalTab || '');
                const delta = event.key === 'ArrowRight' ? 1 : -1;
                const nextIndex = Math.min(Math.max(currentIndex + delta, 0), sectionOrder.length - 1);

                if (nextIndex !== currentIndex) {
                    event.preventDefault();
                    const nextTab = tabButtons[nextIndex];
                    activateSection(nextTab.dataset.modalTab || '', true);
                    nextTab.focus();
                }
            });
        });

        if (prevSectionButton instanceof HTMLButtonElement) {
            prevSectionButton.addEventListener('click', () => {
                moveSection(-1);
            });
        }

        if (nextSectionButton instanceof HTMLButtonElement) {
            nextSectionButton.addEventListener('click', () => {
                moveSection(1);
            });
        }

        syncSectionNavButtons();
    }

    bindCableComputationListeners();

    if (saveButton instanceof HTMLButtonElement) {
        saveButton.addEventListener('click', (event) => {
            const invalidField = form.querySelector(':invalid');

            if (!(invalidField instanceof HTMLElement)) {
                return;
            }

            event.preventDefault();
            activateSectionForField(invalidField);

            requestAnimationFrame(() => {
                if (typeof invalidField.reportValidity === 'function') {
                    invalidField.reportValidity();
                } else {
                    invalidField.focus();
                }
            });
        });
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.hidden) {
            closeModal();
        }
    });
})();

(() => {
    const body = document.body;
    const modal = document.querySelector('[data-subscriber-delete-modal]');
    const deleteForms = Array.from(document.querySelectorAll('[data-subscriber-delete-form]'));

    if (!(modal instanceof HTMLElement) || deleteForms.length === 0) {
        return;
    }

    const closeButtons = modal.querySelectorAll('[data-close-delete-subscriber]');
    const confirmButton = modal.querySelector('[data-confirm-delete-subscriber]');
    const messageNode = modal.querySelector('[data-delete-subscriber-message]');
    let closeTimer = null;
    let activeForm = null;
    let lastTrigger = null;

    if (!(confirmButton instanceof HTMLButtonElement) || !(messageNode instanceof HTMLElement)) {
        return;
    }

    const setMessage = (triggerButton) => {
        const subscriberName = String(triggerButton?.dataset.deleteSubscriberName || '').trim();
        const accountNumber = String(triggerButton?.dataset.deleteSubscriberAccount || '').trim();
        const subject = subscriberName !== '' ? subscriberName : 'this subscriber';
        const accountCopy = accountNumber !== '' ? ` (${accountNumber})` : '';

        messageNode.textContent = `Delete ${subject}${accountCopy}? This action cannot be undone.`;
    };

    const openModal = (triggerButton, form) => {
        if (closeTimer !== null) {
            window.clearTimeout(closeTimer);
            closeTimer = null;
        }

        lastTrigger = triggerButton;
        activeForm = form;
        setMessage(triggerButton);

        modal.hidden = false;
        requestAnimationFrame(() => {
            modal.classList.add('is-visible');
        });

        body.classList.add('modal-open');
        confirmButton.focus();
    };

    const closeModal = (restoreFocus = true) => {
        modal.classList.remove('is-visible');
        body.classList.remove('modal-open');

        closeTimer = window.setTimeout(() => {
            modal.hidden = true;
            closeTimer = null;
        }, 180);

        if (restoreFocus && lastTrigger instanceof HTMLElement) {
            lastTrigger.focus();
        }

        activeForm = null;
    };

    deleteForms.forEach((form) => {
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const triggerButton = form.querySelector('[data-open-delete-subscriber-alert]');

        if (!(triggerButton instanceof HTMLButtonElement)) {
            return;
        }

        triggerButton.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            openModal(triggerButton, form);
        });

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            openModal(triggerButton, form);
        });
    });

    closeButtons.forEach((button) => {
        button.addEventListener('click', () => {
            closeModal();
        });
    });

    confirmButton.addEventListener('click', () => {
        if (!(activeForm instanceof HTMLFormElement)) {
            closeModal();
            return;
        }

        const formToSubmit = activeForm;
        modal.classList.remove('is-visible');
        body.classList.remove('modal-open');
        modal.hidden = true;
        activeForm = null;
        formToSubmit.submit();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.hidden) {
            closeModal();
        }
    });
})();

(() => {
    const body = document.body;
    const detailTriggers = Array.from(document.querySelectorAll('[data-open-subscriber-details]'));
    const detailsModal = document.querySelector('[data-subscriber-details-modal]');

    if (detailTriggers.length === 0 || !(detailsModal instanceof HTMLElement)) {
        return;
    }

    const closeButtons = detailsModal.querySelectorAll('[data-close-subscriber-details]');
    const title = detailsModal.querySelector('[data-subscriber-details-title]');
    const subtitle = detailsModal.querySelector('[data-subscriber-details-subtitle]');
    const meta = detailsModal.querySelector('[data-subscriber-details-meta]');
    const feedback = detailsModal.querySelector('[data-subscriber-details-feedback]');
    const paymentSummary = detailsModal.querySelector('[data-subscriber-payment-summary]');
    const paymentList = detailsModal.querySelector('[data-subscriber-payment-list]');
    const printBillsButton = detailsModal.querySelector('[data-subscriber-print-bills]');
    const photoLink = detailsModal.querySelector('[data-subscriber-photo-link]');
    const photoEmpty = detailsModal.querySelector('[data-subscriber-photo-empty]');
    const fieldNodes = Array.from(detailsModal.querySelectorAll('[data-subscriber-field]'));
    const tabButtons = Array.from(detailsModal.querySelectorAll('[data-subscriber-details-tab]'));
    const tabPanels = Array.from(detailsModal.querySelectorAll('[data-subscriber-details-panel]'));
    const statusSubscriberIdField = detailsModal.querySelector('[data-details-status-subscriber-id]');
    const statusActionButtons = Array.from(detailsModal.querySelectorAll('[data-details-status-action]'));
    const reactivationPaymentButtons = Array.from(detailsModal.querySelectorAll('[data-go-reactivation-payment]'));

    if (
        !(title instanceof HTMLElement)
        || !(subtitle instanceof HTMLElement)
        || !(meta instanceof HTMLElement)
        || !(feedback instanceof HTMLElement)
        || !(paymentSummary instanceof HTMLElement)
        || !(paymentList instanceof HTMLElement)
    ) {
        return;
    }

    const fieldMap = new Map();
    fieldNodes.forEach((node) => {
        if (!(node instanceof HTMLElement)) {
            return;
        }

        const fieldName = node.dataset.subscriberField || '';
        if (fieldName !== '') {
            fieldMap.set(fieldName, node);
        }
    });

    const moneyFormatter = new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        minimumFractionDigits: 2,
    });
    const dateTimeFormatter = new Intl.DateTimeFormat('en-PH', {
        year: 'numeric',
        month: 'short',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
    });

    let closeTimer = null;
    let activeRequestToken = 0;
    let lastTrigger = detailTriggers[0];
    let currentPrintable = null;
    const tabOrder = tabButtons
        .map((button) => button.dataset.subscriberDetailsTab || '')
        .filter((tabId) => tabId !== '');

    const shouldIgnoreRowClick = (target) => {
        if (!(target instanceof Element)) {
            return false;
        }

        return target.closest('a, button, input, select, textarea, label, form, .table-actions, .icon-action-btn') !== null;
    };

    const normalizeStatusForAction = (value) => {
        const normalized = String(value ?? '').trim().toLowerCase();

        if (normalized === 'terminated') {
            return 'terminated';
        }

        if (['for_reactivation', 'reactivated', 'reactivation'].includes(normalized)) {
            return 'for_reactivation';
        }

        if (['disconnected', 'inactive'].includes(normalized)) {
            return 'inactive';
        }

        return 'active';
    };

    const syncStatusActionButtons = (status, shouldDisable = false) => {
        const normalizedStatus = normalizeStatusForAction(status);

        statusActionButtons.forEach((button) => {
            if (!(button instanceof HTMLButtonElement)) {
                return;
            }

            const targetStatus = button.dataset.detailsStatusAction || '';
            const isCurrent = !shouldDisable && targetStatus !== '' && targetStatus === normalizedStatus;

            button.disabled = shouldDisable;
            button.classList.toggle('is-current', isCurrent);
            button.setAttribute('aria-pressed', isCurrent ? 'true' : 'false');
        });
    };

    const buildReactivationPaymentUrl = (subscriberId) => {
        const params = new URLSearchParams();
        params.set('record_tab', 'reactivation');
        params.set('open_payment_modal', 'reactivation');
        params.set('subscriber_id', String(subscriberId));

        return `/payments?${params.toString()}`;
    };

    const sanitizeText = (value) => {
        const text = String(value ?? '').trim();
        return text !== '' ? text : '-';
    };

    const escapeHtml = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const activateTab = (tabId) => {
        if (tabId === '' || tabButtons.length === 0 || tabPanels.length === 0) {
            return;
        }

        tabButtons.forEach((button) => {
            const isActive = button.dataset.subscriberDetailsTab === tabId;
            button.classList.toggle('is-active', isActive);
            button.setAttribute('aria-selected', isActive ? 'true' : 'false');
            button.setAttribute('tabindex', isActive ? '0' : '-1');
        });

        tabPanels.forEach((panel) => {
            const isActive = panel.dataset.subscriberDetailsPanel === tabId;
            panel.classList.toggle('is-active', isActive);
            panel.hidden = !isActive;
        });
    };

    const humanize = (value) => {
        const normalized = String(value ?? '').trim().toLowerCase();
        if (normalized === '') {
            return '-';
        }

        return normalized
            .split('_')
            .map((segment) => segment.charAt(0).toUpperCase() + segment.slice(1))
            .join(' ');
    };

    const formatMoney = (value) => {
        const amount = Number.parseFloat(String(value ?? '0'));
        if (!Number.isFinite(amount)) {
            return moneyFormatter.format(0);
        }

        return moneyFormatter.format(amount);
    };

    const formatMeters = (value) => {
        const amount = Number.parseFloat(String(value ?? '0'));
        if (!Number.isFinite(amount)) {
            return '-';
        }

        return `${amount.toFixed(2)} m`;
    };

    const formatDateTime = (value) => {
        const raw = String(value ?? '').trim();
        if (raw === '') {
            return '-';
        }

        const normalized = raw.includes('T') ? raw : raw.replace(' ', 'T');
        const parsed = new Date(normalized);
        if (Number.isNaN(parsed.getTime())) {
            return raw;
        }

        return dateTimeFormatter.format(parsed);
    };

    const setField = (fieldName, value) => {
        const target = fieldMap.get(fieldName);
        if (target instanceof HTMLElement) {
            target.textContent = value;
        }
    };

    const clearFields = () => {
        fieldMap.forEach((target) => {
            if (target instanceof HTMLElement) {
                target.textContent = '-';
            }
        });

        if (statusSubscriberIdField instanceof HTMLInputElement) {
            statusSubscriberIdField.value = '';
        }

        syncStatusActionButtons('', true);

        if (photoLink instanceof HTMLAnchorElement) {
            photoLink.hidden = true;
            photoLink.href = '#';
        }

        if (photoEmpty instanceof HTMLElement) {
            photoEmpty.hidden = false;
            photoEmpty.textContent = '-';
        }
    };

    const setFeedback = (message, isError = false) => {
        const text = String(message ?? '').trim();
        feedback.classList.toggle('is-error', isError);

        if (text === '') {
            feedback.hidden = true;
            feedback.textContent = '';
            return;
        }

        feedback.hidden = false;
        feedback.textContent = text;
    };

    const renderEmptyPayments = (message) => {
        paymentList.innerHTML = '';

        const row = document.createElement('tr');
        const cell = document.createElement('td');
        cell.colSpan = 6;
        cell.className = 'muted';
        cell.textContent = message;
        row.appendChild(cell);
        paymentList.appendChild(row);
    };

    const setLoadingContent = (triggerButton) => {
        const subscriberName = triggerButton.dataset.subscriberName || 'Subscriber Details';
        const accountNumber = triggerButton.dataset.accountNumber || '';
        const subscriberId = Number.parseInt(triggerButton.dataset.subscriberId || '', 10);

        activateTab(tabOrder[0] || 'info');
        title.textContent = subscriberName;
        subtitle.textContent = 'Complete profile and posted payment history.';
        meta.textContent = accountNumber !== ''
            ? `Account Number: ${accountNumber}`
            : 'Loading subscriber information...';

        currentPrintable = null;
        setFeedback('');
        clearFields();
        paymentSummary.textContent = 'Loading bill records...';
        renderEmptyPayments('Loading paid and open monthly bill records...');

        if (statusSubscriberIdField instanceof HTMLInputElement) {
            statusSubscriberIdField.value = Number.isFinite(subscriberId) && subscriberId > 0
                ? String(subscriberId)
                : '';
        }

        if (printBillsButton instanceof HTMLButtonElement) {
            printBillsButton.disabled = true;
        }
    };

    const renderPayments = (payload) => {
        const payments = Array.isArray(payload.payments) ? payload.payments : [];
        const paymentSummaryData = payload.payment_summary && typeof payload.payment_summary === 'object'
            ? payload.payment_summary
            : {};
        const unpaidBills = Array.isArray(payload.unpaid_bills) ? payload.unpaid_bills : [];
        const unpaidSummaryData = payload.unpaid_summary && typeof payload.unpaid_summary === 'object'
            ? payload.unpaid_summary
            : {};

        const paidCount = Number.isFinite(Number(paymentSummaryData.count)) ? Number(paymentSummaryData.count) : payments.length;
        const totalPaid = Number.isFinite(Number(paymentSummaryData.total_paid))
            ? Number(paymentSummaryData.total_paid)
            : payments.reduce((carry, payment) => {
                const amount = Number.parseFloat(String(payment.amount_paid ?? '0'));
                return carry + (Number.isFinite(amount) ? amount : 0);
            }, 0);

        const unpaidCount = Number.isFinite(Number(unpaidSummaryData.count)) ? Number(unpaidSummaryData.count) : unpaidBills.length;
        const totalUnpaid = Number.isFinite(Number(unpaidSummaryData.total_unpaid))
            ? Number(unpaidSummaryData.total_unpaid)
            : unpaidBills.reduce((carry, bill) => {
                const amount = Number.parseFloat(String(bill.balance_due ?? '0'));
                return carry + (Number.isFinite(amount) ? amount : 0);
            }, 0);

        if (payments.length === 0 && unpaidBills.length === 0) {
            paymentSummary.textContent = 'No posted payments or open monthly bills yet.';
            renderEmptyPayments('No paid or unpaid monthly bill records found for this subscriber.');

            if (printBillsButton instanceof HTMLButtonElement) {
                printBillsButton.disabled = true;
            }

            return;
        }

        paymentSummary.textContent = `Unpaid months: ${unpaidCount} | Posted payments: ${paidCount} | Total unpaid: ${formatMoney(totalUnpaid)} | Total paid: ${formatMoney(totalPaid)}`;
        paymentList.innerHTML = '';

        if (printBillsButton instanceof HTMLButtonElement) {
            printBillsButton.disabled = false;
        }

        unpaidBills.forEach((bill) => {
            const row = document.createElement('tr');
            const billStatus = String(bill.status ?? 'unpaid').trim().toLowerCase();
            const displayStatus = billStatus === 'partial' ? 'unpaid' : billStatus;
            row.classList.add('subscriber-bill-row', 'is-unpaid');
            const type = document.createElement('td');
            const billingMonth = document.createElement('td');
            const date = document.createElement('td');
            const orNumber = document.createElement('td');
            const amount = document.createElement('td');
            const notes = document.createElement('td');

            const penaltyAmount = Number.parseFloat(String(bill.penalty_amount ?? '0'));
            const statusLabel = humanize(displayStatus);

            type.textContent = 'Unpaid';
            billingMonth.textContent = sanitizeText(bill.billing_month ?? '');
            date.textContent = sanitizeText(bill.due_date ?? '');
            orNumber.textContent = '-';
            amount.textContent = formatMoney(bill.balance_due ?? 0);
            notes.textContent = Number.isFinite(penaltyAmount) && penaltyAmount > 0
                ? `${statusLabel} | Penalty included: ${formatMoney(penaltyAmount)}`
                : statusLabel;

            row.appendChild(type);
            row.appendChild(billingMonth);
            row.appendChild(date);
            row.appendChild(orNumber);
            row.appendChild(amount);
            row.appendChild(notes);
            paymentList.appendChild(row);
        });

        payments.forEach((payment) => {
            const row = document.createElement('tr');
            row.classList.add('subscriber-bill-row', 'is-paid');
            const type = document.createElement('td');
            const billingMonth = document.createElement('td');
            const date = document.createElement('td');
            const orNumber = document.createElement('td');
            const amount = document.createElement('td');
            const notes = document.createElement('td');

            type.textContent = 'Paid';
            billingMonth.textContent = sanitizeText(payment.billing_month ?? '');
            date.textContent = formatDateTime(payment.paid_at ?? '');
            orNumber.textContent = sanitizeText(payment.or_number ?? '');
            amount.textContent = formatMoney(payment.amount_paid ?? 0);
            notes.textContent = sanitizeText(payment.notes ?? '');

            row.appendChild(type);
            row.appendChild(billingMonth);
            row.appendChild(date);
            row.appendChild(orNumber);
            row.appendChild(amount);
            row.appendChild(notes);
            paymentList.appendChild(row);
        });
    };

    const renderSubscriber = (payload) => {
        const subscriber = payload.subscriber && typeof payload.subscriber === 'object'
            ? payload.subscriber
            : {};

        const firstName = String(subscriber.first_name ?? '').trim();
        const lastName = String(subscriber.last_name ?? '').trim();
        const middleName = String(subscriber.middle_name ?? '').trim();
        let fullName = [lastName, firstName].filter((part) => part !== '').join(', ');

        if (middleName !== '') {
            fullName = fullName !== '' ? `${fullName} ${middleName}` : middleName;
        }

        if (fullName === '') {
            fullName = 'Subscriber Details';
        }

        title.textContent = fullName;
        subtitle.textContent = `Account ${sanitizeText(subscriber.account_number ?? '')}`;
        meta.textContent = `Status: ${sanitizeText(subscriber.status_label ?? '')} | Type: ${sanitizeText(subscriber.subscriber_type_label ?? '')}`;

        setField('account_number', sanitizeText(subscriber.account_number ?? ''));
        setField('full_name', fullName);
        setField('status', sanitizeText(subscriber.status_label ?? ''));
        setField('subscriber_type', sanitizeText(subscriber.subscriber_type_label ?? ''));
        setField('plan_name', sanitizeText(subscriber.plan_name ?? ''));
        setField('id_type', humanize(subscriber.id_type ?? ''));
        setField('contact_number', sanitizeText(subscriber.contact_number ?? ''));
        setField('email', sanitizeText(subscriber.email ?? ''));
        setField('address', sanitizeText(subscriber.address ?? ''));
        setField('activated_at', formatDateTime(subscriber.activated_at ?? ''));
        setField('created_at', formatDateTime(subscriber.created_at ?? ''));
        setField('total_cable_meters', formatMeters(subscriber.total_cable_meters ?? 0));
        setField('free_cable_meters', formatMeters(subscriber.free_cable_meters ?? 0));
        setField('extra_meter_rate', `${formatMoney(subscriber.extra_meter_rate ?? 0)} per meter`);
        setField('cable_fee', formatMoney(subscriber.cable_fee ?? 0));
        setField('internet_fee', formatMoney(subscriber.internet_fee ?? 0));
        setField('modem_cost', formatMoney(subscriber.modem_cost ?? 0));
        setField('misc_fee', formatMoney(subscriber.misc_fee ?? 0));

        const dueDay = Number.parseInt(String(subscriber.due_day_override ?? ''), 10);
        setField('due_day_override', Number.isFinite(dueDay) && dueDay > 0 ? String(dueDay) : '-');
        setField('monthly_fee', formatMoney(subscriber.monthly_fee ?? 0));

        const subscriberId = Number.parseInt(String(subscriber.id ?? ''), 10);
        if (statusSubscriberIdField instanceof HTMLInputElement) {
            statusSubscriberIdField.value = Number.isFinite(subscriberId) && subscriberId > 0
                ? String(subscriberId)
                : '';
        }

        syncStatusActionButtons(String(subscriber.status ?? ''), false);

        currentPrintable = {
            subscriberName: fullName,
            accountNumber: sanitizeText(subscriber.account_number ?? ''),
            payments: [],
            unpaidBills: [],
            summaryText: '',
        };

        if (photoLink instanceof HTMLAnchorElement && photoEmpty instanceof HTMLElement) {
            const photoPath = String(subscriber.id_photo_path ?? '').trim();

            if (photoPath === '') {
                photoLink.hidden = true;
                photoLink.href = '#';
                photoEmpty.hidden = false;
                photoEmpty.textContent = '-';
            } else {
                photoLink.hidden = false;
                photoLink.href = photoPath.startsWith('/') ? photoPath : `/${photoPath}`;
                photoEmpty.hidden = true;
            }
        }
    };

    const openDetailsModal = (triggerButton) => {
        if (closeTimer !== null) {
            window.clearTimeout(closeTimer);
            closeTimer = null;
        }

        lastTrigger = triggerButton;
        detailsModal.hidden = false;
        activateTab(tabOrder[0] || 'info');

        requestAnimationFrame(() => {
            detailsModal.classList.add('is-visible');
        });

        body.classList.add('modal-open');

        const closeTarget = detailsModal.querySelector('.modal-close[data-close-subscriber-details]');
        if (closeTarget instanceof HTMLElement) {
            closeTarget.focus();
        }
    };

    const closeDetailsModal = () => {
        detailsModal.classList.remove('is-visible');
        body.classList.remove('modal-open');
        activeRequestToken += 1;

        closeTimer = window.setTimeout(() => {
            detailsModal.hidden = true;
            closeTimer = null;
        }, 180);

        if (lastTrigger instanceof HTMLElement) {
            lastTrigger.focus();
        }
    };

    const loadDetails = async (subscriberId, triggerButton) => {
        activeRequestToken += 1;
        const requestToken = activeRequestToken;
        setLoadingContent(triggerButton);

        try {
            const response = await fetch(`/subscribers/details?subscriber_id=${encodeURIComponent(String(subscriberId))}`, {
                headers: {
                    Accept: 'application/json',
                },
            });

            const payload = await response.json();

            if (requestToken !== activeRequestToken) {
                return;
            }

            if (!response.ok || payload.success !== true || typeof payload.data !== 'object' || payload.data === null) {
                const message = typeof payload.message === 'string' && payload.message.trim() !== ''
                    ? payload.message
                    : 'Unable to load subscriber details.';
                throw new Error(message);
            }

            renderSubscriber(payload.data);
            renderPayments(payload.data);

            if (currentPrintable && typeof currentPrintable === 'object') {
                currentPrintable.payments = Array.isArray(payload.data.payments) ? payload.data.payments : [];
                currentPrintable.unpaidBills = Array.isArray(payload.data.unpaid_bills) ? payload.data.unpaid_bills : [];
                currentPrintable.summaryText = paymentSummary.textContent || '';
            }

            setFeedback('');
        } catch (error) {
            if (requestToken !== activeRequestToken) {
                return;
            }

            const message = error instanceof Error ? error.message : 'Unable to load subscriber details.';
            setFeedback(message, true);
            paymentSummary.textContent = 'No bill data available.';
            renderEmptyPayments('Unable to load bill records for this subscriber.');

            if (printBillsButton instanceof HTMLButtonElement) {
                printBillsButton.disabled = true;
            }

            if (statusSubscriberIdField instanceof HTMLInputElement) {
                statusSubscriberIdField.value = '';
            }

            syncStatusActionButtons('', true);
        }
    };

    const printBills = () => {
        if (!currentPrintable) {
            return;
        }

        const payments = Array.isArray(currentPrintable.payments) ? currentPrintable.payments : [];
        const unpaidBills = Array.isArray(currentPrintable.unpaidBills) ? currentPrintable.unpaidBills : [];

        if (payments.length === 0 && unpaidBills.length === 0) {
            return;
        }

        const popup = window.open('', '_blank', 'noopener,noreferrer,width=980,height=760');
        if (!popup) {
            setFeedback('Popup blocked. Allow popups to print bills.', true);
            return;
        }

        const unpaidRowsHtml = unpaidBills.map((bill) => {
            const billingMonth = escapeHtml(sanitizeText(bill.billing_month ?? ''));
            const dueDate = escapeHtml(sanitizeText(bill.due_date ?? ''));
            const amount = escapeHtml(formatMoney(bill.balance_due ?? 0));
            const penaltyAmount = Number.parseFloat(String(bill.penalty_amount ?? '0'));
            const billStatus = String(bill.status ?? 'unpaid').trim().toLowerCase();
            const displayStatus = billStatus === 'partial' ? 'unpaid' : billStatus;
            const statusLabel = escapeHtml(humanize(displayStatus));
            const typeLabel = 'Unpaid';
            const notes = Number.isFinite(penaltyAmount) && penaltyAmount > 0
                ? `${statusLabel} | Penalty included: ${escapeHtml(formatMoney(penaltyAmount))}`
                : statusLabel;

            return `<tr><td>${typeLabel}</td><td>${billingMonth}</td><td>${dueDate}</td><td>-</td><td>${amount}</td><td>${notes}</td></tr>`;
        }).join('');

        const paidRowsHtml = payments.map((payment) => {
            const paidAt = escapeHtml(formatDateTime(payment.paid_at ?? ''));
            const billingMonth = escapeHtml(sanitizeText(payment.billing_month ?? ''));
            const orNumber = escapeHtml(sanitizeText(payment.or_number ?? ''));
            const amount = escapeHtml(formatMoney(payment.amount_paid ?? 0));
            const notes = escapeHtml(sanitizeText(payment.notes ?? ''));

            return `<tr><td>Paid</td><td>${billingMonth}</td><td>${paidAt}</td><td>${orNumber}</td><td>${amount}</td><td>${notes}</td></tr>`;
        }).join('');

        const rowsHtml = `${unpaidRowsHtml}${paidRowsHtml}`;

        const subscriberName = escapeHtml(currentPrintable.subscriberName || 'Subscriber');
        const accountNumber = escapeHtml(currentPrintable.accountNumber || '-');
        const summaryText = escapeHtml(currentPrintable.summaryText || '');
        const generatedAt = escapeHtml(formatDateTime(new Date().toISOString()));

        const html = `<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Bill List - ${subscriberName}</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 24px; color: #1f2f3e; }
        h1 { margin: 0 0 8px; font-size: 22px; }
        p { margin: 4px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        th, td { border: 1px solid #d0d8e0; padding: 8px; text-align: left; font-size: 12px; }
        th { background: #eef3f7; text-transform: uppercase; letter-spacing: 0.03em; }
        .meta { color: #4c6277; font-size: 12px; }
    </style>
</head>
<body>
    <h1>Bill List (Paid and Unpaid)</h1>
    <p><strong>Subscriber:</strong> ${subscriberName}</p>
    <p><strong>Account #:</strong> ${accountNumber}</p>
    <p class="meta">${summaryText}</p>
    <p class="meta">Generated: ${generatedAt}</p>
    <table>
        <thead>
            <tr>
                <th>Type</th>
                <th>Billing Month</th>
                <th>Date</th>
                <th>OR #</th>
                <th>Amount</th>
                <th>Notes</th>
            </tr>
        </thead>
        <tbody>${rowsHtml}</tbody>
    </table>
</body>
</html>`;

        popup.document.open();
        popup.document.write(html);
        popup.document.close();
        popup.focus();
        popup.print();
    };

    tabButtons.forEach((button) => {
        button.addEventListener('click', () => {
            activateTab(button.dataset.subscriberDetailsTab || '');
        });

        button.addEventListener('keydown', (event) => {
            if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') {
                return;
            }

            const currentIndex = tabOrder.indexOf(button.dataset.subscriberDetailsTab || '');
            if (currentIndex < 0) {
                return;
            }

            const delta = event.key === 'ArrowRight' ? 1 : -1;
            const nextIndex = Math.min(Math.max(currentIndex + delta, 0), tabOrder.length - 1);
            if (nextIndex === currentIndex) {
                return;
            }

            event.preventDefault();
            const nextTab = tabButtons[nextIndex];
            activateTab(nextTab.dataset.subscriberDetailsTab || '');
            nextTab.focus();
        });
    });

    if (printBillsButton instanceof HTMLButtonElement) {
        printBillsButton.addEventListener('click', () => {
            printBills();
        });
    }

    reactivationPaymentButtons.forEach((button) => {
        if (!(button instanceof HTMLButtonElement)) {
            return;
        }

        button.addEventListener('click', () => {
            if (!(statusSubscriberIdField instanceof HTMLInputElement)) {
                return;
            }

            const subscriberId = Number.parseInt(statusSubscriberIdField.value || '', 10);
            if (!Number.isFinite(subscriberId) || subscriberId <= 0) {
                setFeedback('Select a subscriber first before opening reactivation payment.', true);
                return;
            }

            window.location.assign(buildReactivationPaymentUrl(subscriberId));
        });
    });

    detailTriggers.forEach((trigger) => {
        const openFromTrigger = () => {
            const subscriberId = Number.parseInt(trigger.dataset.subscriberId || '', 10);
            if (!Number.isFinite(subscriberId) || subscriberId <= 0) {
                return;
            }

            openDetailsModal(trigger);
            loadDetails(subscriberId, trigger);
        };

        if (trigger instanceof HTMLTableRowElement) {
            trigger.addEventListener('click', (event) => {
                if (shouldIgnoreRowClick(event.target)) {
                    return;
                }

                openFromTrigger();
            });

            trigger.addEventListener('keydown', (event) => {
                if (event.key !== 'Enter' && event.key !== ' ') {
                    return;
                }

                event.preventDefault();
                openFromTrigger();
            });

            return;
        }

        trigger.addEventListener('click', () => {
            openFromTrigger();
        });
    });

    closeButtons.forEach((button) => {
        button.addEventListener('click', closeDetailsModal);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !detailsModal.hidden) {
            closeDetailsModal();
        }
    });
})();
