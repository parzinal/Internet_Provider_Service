(() => {
    const body = document.body;
    const modal = document.querySelector('[data-payment-modal]');
    const openButtons = Array.from(document.querySelectorAll('[data-open-payment-modal]'));

    if (!(modal instanceof HTMLElement) || openButtons.length === 0) {
        return;
    }

    const closeButtons = Array.from(modal.querySelectorAll('[data-close-payment-modal]'));
    const subscriberButtons = Array.from(modal.querySelectorAll('[data-payment-subscriber-id]'));
    const searchInput = modal.querySelector('[data-payment-search]');
    const searchEmptyState = modal.querySelector('[data-payment-search-empty]');
    const dataNode = document.getElementById('payment-modal-subscribers-data');
    const openConfigNode = document.getElementById('payment-modal-open-config');
    const paymentForm = modal.querySelector('.payment-modal-form');
    const paymentModeField = modal.querySelector('[data-payment-mode]');
    const billSelect = modal.querySelector('[data-payment-bill-select]');
    const billIdField = modal.querySelector('[data-payment-bill-id]');
    const reactivationSubscriberIdField = modal.querySelector('[data-reactivation-subscriber-id]');
    const billBalanceField = modal.querySelector('[data-payment-bill-balance]');
    const amountField = document.getElementById('payment_modal_amount_paid');
    const unpaidOrField = document.getElementById('payment_modal_or_number');
    const submitButton = modal.querySelector('[data-submit-payment]');
    const selectedName = modal.querySelector('[data-payment-selected-name]');
    const selectedAccount = modal.querySelector('[data-payment-selected-account]');
    const selectedTotal = modal.querySelector('[data-payment-selected-total]');
    const selectedDue = modal.querySelector('[data-payment-selected-due]');
    const unpaidPanel = modal.querySelector('[data-payment-panel="unpaid"]');
    const reactivationPanel = modal.querySelector('[data-payment-panel="reactivation"]');
    const modalTitle = modal.querySelector('[data-payment-modal-title]');
    const modalSubtitle = modal.querySelector('[data-payment-modal-subtitle]');
    const reactivationAmountField = document.getElementById('payment_reactivation_amount_paid');
    const reactivationOrField = document.getElementById('payment_reactivation_or_number');
    const reactivationName = modal.querySelector('[data-reactivation-selected-name]');
    const reactivationAccount = modal.querySelector('[data-reactivation-selected-account]');
    const reactivationOutstanding = modal.querySelector('[data-reactivation-outstanding]');
    const reactivationMonthlyBill = modal.querySelector('[data-reactivation-monthly-bill]');
    const reactivationFee = modal.querySelector('[data-reactivation-fee]');
    const reactivationRequired = modal.querySelector('[data-reactivation-required]');
    const reactivationSelectedPlan = modal.querySelector('[data-reactivation-selected-plan]');
    const reactivationPlanField = document.getElementById('payment_reactivation_new_plan_name');
    const reactivationPlanStage = modal.querySelector('[data-reactivation-plan-stage]');

    if (
        !(paymentForm instanceof HTMLFormElement)
        || !(paymentModeField instanceof HTMLInputElement)
        || !(billSelect instanceof HTMLSelectElement)
        || !(billIdField instanceof HTMLInputElement)
        || !(reactivationSubscriberIdField instanceof HTMLInputElement)
        || !(billBalanceField instanceof HTMLInputElement)
        || !(amountField instanceof HTMLInputElement)
        || !(unpaidOrField instanceof HTMLInputElement)
        || !(reactivationAmountField instanceof HTMLInputElement)
        || !(reactivationOrField instanceof HTMLInputElement)
        || !(submitButton instanceof HTMLButtonElement)
        || !(selectedName instanceof HTMLElement)
        || !(selectedAccount instanceof HTMLElement)
        || !(selectedTotal instanceof HTMLElement)
        || !(selectedDue instanceof HTMLElement)
        || !(unpaidPanel instanceof HTMLElement)
        || !(reactivationPanel instanceof HTMLElement)
        || !(modalTitle instanceof HTMLElement)
        || !(modalSubtitle instanceof HTMLElement)
        || !(reactivationName instanceof HTMLElement)
        || !(reactivationAccount instanceof HTMLElement)
        || !(reactivationOutstanding instanceof HTMLElement)
        || !(reactivationMonthlyBill instanceof HTMLElement)
        || !(reactivationFee instanceof HTMLElement)
        || !(reactivationRequired instanceof HTMLElement)
        || !(reactivationSelectedPlan instanceof HTMLElement)
        || !(reactivationPlanField instanceof HTMLSelectElement)
        || !(reactivationPlanStage instanceof HTMLElement)
    ) {
        return;
    }

    const reactivationFeeRate = 10;
    let hasActiveSubscriber = false;
    let reactivationPlanUnlocked = false;

    const modalCopy = {
        unpaid: {
            title: 'Post Payment',
            subtitle: 'Select a subscriber with unpaid balance, then submit payment details.',
            submitLabel: 'Post Payment',
        },
        reactivation: {
            title: 'Post Reactivation',
            subtitle: 'Select a subscriber, settle required total, then choose the post-reactivation plan.',
            submitLabel: 'Post Reactivation',
        },
    };

    let subscribers = [];
    let openConfig = {
        open_mode: '',
        subscriber_id: 0,
    };

    try {
        const parsed = JSON.parse(dataNode?.textContent || '[]');
        subscribers = Array.isArray(parsed) ? parsed : [];
    } catch (_error) {
        subscribers = [];
    }

    try {
        const parsedConfig = JSON.parse(openConfigNode?.textContent || '{}');
        if (parsedConfig && typeof parsedConfig === 'object') {
            openConfig = {
                open_mode: String(parsedConfig.open_mode || ''),
                subscriber_id: Number.parseInt(String(parsedConfig.subscriber_id || '0'), 10) || 0,
            };
        }
    } catch (_error) {
        openConfig = {
            open_mode: '',
            subscriber_id: 0,
        };
    }

    const subscriberMap = new Map(
        subscribers.map((subscriber) => [String(subscriber.subscriber_id), subscriber])
    );

    const normalizeStatus = (value) => {
        return String(value || '')
            .trim()
            .toLowerCase()
            .replace(/[\s-]+/g, '_');
    };

    const isMarkedForReactivation = (subscriber) => {
        const status = normalizeStatus(subscriber?.subscriber_status || '');
        return status === 'for_reactivation';
    };

    const isReactivationEligible = (subscriber) => {
        return isMarkedForReactivation(subscriber);
    };

    const isMonthlyEligible = (subscriber) => {
        const status = normalizeStatus(subscriber?.subscriber_status || '');
        return status === 'active';
    };

    const formatMoney = (value) => {
        const amount = Number(value || 0);

        return `PHP ${amount.toLocaleString('en-PH', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        })}`;
    };

    const formatMonthYear = (rawValue) => {
        const value = String(rawValue || '').trim();
        if (value === '') {
            return '';
        }

        const monthPattern = /^(\d{4})-(\d{2})$/;
        const datePattern = /^(\d{4})-(\d{2})-(\d{2})$/;
        let match = value.match(monthPattern);

        if (match) {
            const year = Number(match[1]);
            const month = Number(match[2]);

            if (Number.isFinite(year) && Number.isFinite(month) && month >= 1 && month <= 12) {
                return new Date(Date.UTC(year, month - 1, 1)).toLocaleDateString('en-US', {
                    month: 'long',
                    year: 'numeric',
                    timeZone: 'UTC',
                });
            }
        }

        match = value.match(datePattern);
        if (match) {
            const year = Number(match[1]);
            const month = Number(match[2]);

            if (Number.isFinite(year) && Number.isFinite(month) && month >= 1 && month <= 12) {
                return new Date(Date.UTC(year, month - 1, 1)).toLocaleDateString('en-US', {
                    month: 'long',
                    year: 'numeric',
                    timeZone: 'UTC',
                });
            }
        }

        const parsed = new Date(value);
        if (!Number.isNaN(parsed.getTime())) {
            return parsed.toLocaleDateString('en-US', {
                month: 'long',
                year: 'numeric',
                timeZone: 'UTC',
            });
        }

        return value;
    };

    const resolveBillPeriodLabel = (bill) => {
        const billingMonth = formatMonthYear(bill?.billing_month || '');
        if (billingMonth !== '') {
            return billingMonth;
        }

        const dueMonth = formatMonthYear(bill?.due_date || '');
        if (dueMonth !== '') {
            return dueMonth;
        }

        return 'Unknown Month';
    };

    const resolveMode = (requestedMode) => {
        return requestedMode === 'reactivation' ? 'reactivation' : 'unpaid';
    };

    const applyModeRequiredFields = () => {
        const mode = resolveMode(paymentModeField.value);
        const unpaidMode = mode === 'unpaid';

        billSelect.required = unpaidMode;
        amountField.required = unpaidMode;
        unpaidOrField.required = unpaidMode;

        reactivationAmountField.required = !unpaidMode;
        reactivationOrField.required = !unpaidMode;
    };

    const syncReactivationPlanStage = () => {
        const reactivationMode = resolveMode(paymentModeField.value) === 'reactivation';
        const showStage = reactivationMode && hasActiveSubscriber && reactivationPlanUnlocked;

        reactivationPlanStage.hidden = !showStage;
        reactivationPlanField.disabled = !showStage;

        if (!showStage) {
            reactivationPlanField.value = '';
        }
    };

    const setControlsEnabled = (enabled) => {
        hasActiveSubscriber = enabled;
        const mode = resolveMode(paymentModeField.value);
        const unpaidEnabled = enabled && mode === 'unpaid';
        const reactivationEnabled = enabled && mode === 'reactivation';

        billSelect.disabled = !unpaidEnabled;
        billBalanceField.disabled = !unpaidEnabled;
        amountField.disabled = !unpaidEnabled;
        unpaidOrField.disabled = !unpaidEnabled;

        reactivationAmountField.disabled = !reactivationEnabled;
        reactivationOrField.disabled = !reactivationEnabled;
        reactivationPlanField.disabled = true;

        submitButton.disabled = !enabled;

        if (!enabled) {
            billIdField.value = '';
            reactivationSubscriberIdField.value = '';
            reactivationPlanUnlocked = false;
        }

        syncReactivationPlanStage();
    };

    const visibleSubscriberButtons = () => subscriberButtons.filter((button) => !button.classList.contains('is-filtered-out'));

    const clearBillOptions = () => {
        billSelect.innerHTML = '';
        billBalanceField.value = '';
        selectedDue.textContent = '-';
        billIdField.value = '';
    };

    const updateBillDetails = () => {
        const selectedOption = billSelect.selectedOptions[0];

        if (!selectedOption) {
            billIdField.value = '';
            billBalanceField.value = '';
            selectedDue.textContent = '-';
            amountField.removeAttribute('max');
            return;
        }

        const balanceDue = Number(selectedOption.dataset.balanceDue || 0);
        const periodLabel = selectedOption.dataset.periodLabel || '-';

        billIdField.value = selectedOption.value;
        billBalanceField.value = formatMoney(balanceDue);
        selectedDue.textContent = periodLabel;
        amountField.max = balanceDue > 0 ? String(balanceDue.toFixed(2)) : '';

        if (amountField.value === '') {
            amountField.placeholder = `Up to ${formatMoney(balanceDue)}`;
        }
    };

    const resetReactivationSummary = () => {
        reactivationName.textContent = '-';
        reactivationAccount.textContent = '-';
        reactivationOutstanding.textContent = '-';
        reactivationMonthlyBill.textContent = '-';
        reactivationSelectedPlan.textContent = '-';
        reactivationFee.textContent = '-';
        reactivationRequired.textContent = '-';
        reactivationPlanField.value = '';
        reactivationAmountField.removeAttribute('data-required-total');
        reactivationAmountField.placeholder = '';
        reactivationAmountField.setCustomValidity('');
        reactivationPlanUnlocked = false;
        syncReactivationPlanStage();
    };

    const selectedReactivationPlanFee = () => {
        const selectedOption = reactivationPlanField.selectedOptions[0];

        if (!selectedOption || String(selectedOption.value || '').trim() === '') {
            return null;
        }

        const fee = Number(selectedOption.dataset.monthlyFee || 0);
        return Number.isFinite(fee) && fee > 0 ? fee : null;
    };

    const selectedReactivationPlanLabel = () => {
        const selectedOption = reactivationPlanField.selectedOptions[0];

        if (!selectedOption || String(selectedOption.value || '').trim() === '') {
            return 'Keep current plan';
        }

        return String(selectedOption.value || 'Keep current plan');
    };

    const updateReactivationSummary = (subscriber) => {
        if (!subscriber || !Array.isArray(subscriber.bills) || subscriber.bills.length === 0) {
            resetReactivationSummary();
            return;
        }

        const outstanding = Number(subscriber.total_balance || 0);
        const sortedBills = [...subscriber.bills].sort((left, right) => {
            const leftDate = String(left?.due_date || '');
            const rightDate = String(right?.due_date || '');

            if (leftDate === rightDate) {
                return Number(left?.id || 0) - Number(right?.id || 0);
            }

            return leftDate.localeCompare(rightDate);
        });

        const latestBill = sortedBills[sortedBills.length - 1] || {};
        const currentMonthlyBill = Number(latestBill.monthly_bill || 0);
        const selectedPlanMonthlyBill = selectedReactivationPlanFee();
        const effectiveMonthlyBill = selectedPlanMonthlyBill !== null
            ? selectedPlanMonthlyBill
            : currentMonthlyBill;
        const feeAmount = effectiveMonthlyBill * (reactivationFeeRate / 100);
        const requiredTotal = outstanding + feeAmount;

        reactivationName.textContent = `${subscriber.last_name || ''}, ${subscriber.first_name || ''}`;
        reactivationAccount.textContent = String(subscriber.account_number || '-');
        reactivationOutstanding.textContent = formatMoney(outstanding);
        reactivationMonthlyBill.textContent = formatMoney(effectiveMonthlyBill);
        reactivationSelectedPlan.textContent = selectedReactivationPlanLabel();
        reactivationFee.textContent = formatMoney(feeAmount);
        reactivationRequired.textContent = formatMoney(requiredTotal);

        reactivationSubscriberIdField.value = String(subscriber.subscriber_id || '');
        reactivationAmountField.min = requiredTotal > 0 ? String(requiredTotal.toFixed(2)) : '0.01';
        reactivationAmountField.placeholder = `Exact ${formatMoney(requiredTotal)}`;
        reactivationAmountField.setAttribute('data-required-total', requiredTotal.toFixed(2));
    };

    const validateReactivationAmount = () => {
        if (paymentModeField.value !== 'reactivation') {
            reactivationAmountField.setCustomValidity('');
            reactivationPlanUnlocked = false;
            syncReactivationPlanStage();
            return true;
        }

        const requiredTotal = Number(reactivationAmountField.dataset.requiredTotal || 0);
        const enteredAmount = Number(reactivationAmountField.value || 0);

        if (requiredTotal > 0 && Math.abs(enteredAmount - requiredTotal) > 0.009) {
            reactivationAmountField.setCustomValidity(`Amount must be exactly ${requiredTotal.toFixed(2)} for reactivation.`);
            syncReactivationPlanStage();
            return false;
        }

        if (requiredTotal > 0) {
            reactivationPlanUnlocked = true;
        }

        reactivationAmountField.setCustomValidity('');
        syncReactivationPlanStage();
        return true;
    };

    const setModalMode = (requestedMode, focusFirstField = false) => {
        const resolvedMode = resolveMode(requestedMode);
        const modeCopy = modalCopy[resolvedMode];
        const isUnpaid = resolvedMode === 'unpaid';

        paymentModeField.value = resolvedMode;
        unpaidPanel.classList.toggle('is-active', isUnpaid);
        unpaidPanel.hidden = !isUnpaid;
        reactivationPanel.classList.toggle('is-active', !isUnpaid);
        reactivationPanel.hidden = isUnpaid;

        modalTitle.textContent = modeCopy.title;
        modalSubtitle.textContent = modeCopy.subtitle;

        applyModeRequiredFields();
        applySearchFilter();
        setControlsEnabled(hasActiveSubscriber);
        submitButton.textContent = modeCopy.submitLabel;
        validateReactivationAmount();
        syncReactivationPlanStage();

        if (focusFirstField) {
            const targetField = isUnpaid ? amountField : reactivationAmountField;
            if (!targetField.disabled) {
                targetField.focus();
            }
        }
    };

    const fillBillOptions = (bills) => {
        clearBillOptions();

        bills.forEach((bill, index) => {
            const option = document.createElement('option');
            option.value = String(bill.id || '');
            option.dataset.balanceDue = String(bill.balance_due || 0);
            option.dataset.dueDate = String(bill.due_date || '');
            option.dataset.monthlyBill = String(bill.monthly_bill || 0);
            option.dataset.periodLabel = resolveBillPeriodLabel(bill);

            option.textContent = `${option.dataset.periodLabel} - ${formatMoney(bill.balance_due || 0)}`;

            if (index === 0) {
                option.selected = true;
            }

            billSelect.appendChild(option);
        });

        updateBillDetails();
    };

    const activateSubscriber = (subscriberId) => {
        const subscriber = subscriberMap.get(String(subscriberId));

        subscriberButtons.forEach((button) => {
            const isActive = button.getAttribute('data-payment-subscriber-id') === String(subscriberId);
            button.classList.toggle('is-active', isActive);
            button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        });

        if (!subscriber || !Array.isArray(subscriber.bills) || subscriber.bills.length === 0) {
            selectedName.textContent = '-';
            selectedAccount.textContent = '-';
            selectedTotal.textContent = '-';
            clearBillOptions();
            resetReactivationSummary();
            setControlsEnabled(false);
            return;
        }

        selectedName.textContent = `${subscriber.last_name || ''}, ${subscriber.first_name || ''}`;
        selectedAccount.textContent = String(subscriber.account_number || '-');
        selectedTotal.textContent = formatMoney(subscriber.total_balance || 0);

        fillBillOptions(subscriber.bills);
        reactivationPlanUnlocked = false;
        reactivationPlanField.value = '';
        reactivationAmountField.value = '';
        reactivationOrField.value = '';
        updateReactivationSummary(subscriber);
        setControlsEnabled(true);
        validateReactivationAmount();
        syncReactivationPlanStage();
    };

    const applySearchFilter = () => {
        if (!(searchInput instanceof HTMLInputElement)) {
            return;
        }

        const query = searchInput.value.trim().toLowerCase();
        const reactivationMode = resolveMode(paymentModeField.value) === 'reactivation';
        const monthlyMode = !reactivationMode;

        subscriberButtons.forEach((button) => {
            const searchableText = String(button.dataset.paymentSearchText || '').toLowerCase();
            const matchedSearch = query === '' || searchableText.includes(query);
            let matchedMode = true;

            const subscriberId = String(button.getAttribute('data-payment-subscriber-id') || '');
            const subscriber = subscriberMap.get(subscriberId);

            if (reactivationMode) {
                matchedMode = isReactivationEligible(subscriber);
            } else if (monthlyMode) {
                matchedMode = isMonthlyEligible(subscriber);
            }

            const isVisible = matchedSearch && matchedMode;
            button.hidden = !isVisible;
            button.classList.toggle('is-filtered-out', !isVisible);

            if (!isVisible) {
                button.classList.remove('is-active');
                button.setAttribute('aria-pressed', 'false');
            }
        });

        const visibleButtons = visibleSubscriberButtons();
        const activeVisibleButton = visibleButtons.find((button) => button.classList.contains('is-active'));

        if (searchEmptyState instanceof HTMLElement) {
            searchEmptyState.hidden = visibleButtons.length > 0;
        }

        if (visibleButtons.length === 0) {
            activateSubscriber('');
            return;
        }

        if (!activeVisibleButton) {
            activateSubscriber(visibleButtons[0].getAttribute('data-payment-subscriber-id') || '');
        }
    };

    const openModal = (requestedMode = 'unpaid', preferredSubscriberId = '') => {
        modal.hidden = false;

        requestAnimationFrame(() => {
            modal.classList.add('is-visible');
        });

        body.classList.add('modal-open');
        setModalMode(requestedMode, false);

        if (searchInput instanceof HTMLInputElement) {
            searchInput.value = '';
        }

        applySearchFilter();

        const activeButton = modal.querySelector('.payment-subscriber-item.is-active');
        const visibleButtons = visibleSubscriberButtons();
        const preferredSubscriberButton = preferredSubscriberId !== ''
            ? visibleButtons.find((button) => (button.getAttribute('data-payment-subscriber-id') || '') === preferredSubscriberId)
            : null;
        const firstButton = visibleButtons[0] || null;
        const targetButton = preferredSubscriberButton instanceof HTMLElement
            ? preferredSubscriberButton
            : (activeButton instanceof HTMLElement && !activeButton.hidden
            ? activeButton
            : firstButton);

        if (targetButton instanceof HTMLElement) {
            activateSubscriber(targetButton.getAttribute('data-payment-subscriber-id') || '');
        } else {
            setControlsEnabled(false);
        }

        if (searchInput instanceof HTMLInputElement) {
            searchInput.focus();
        } else if (resolveMode(paymentModeField.value) === 'unpaid') {
            amountField.focus();
        } else {
            reactivationAmountField.focus();
        }
    };

    const closeModal = () => {
        modal.classList.remove('is-visible');
        body.classList.remove('modal-open');

        window.setTimeout(() => {
            modal.hidden = true;
        }, 180);
    };

    openButtons.forEach((button) => {
        if (!(button instanceof HTMLButtonElement)) {
            return;
        }

        button.addEventListener('click', () => {
            openModal(button.getAttribute('data-open-payment-modal') || 'unpaid');
        });
    });

    closeButtons.forEach((button) => {
        button.addEventListener('click', closeModal);
    });

    subscriberButtons.forEach((button) => {
        button.addEventListener('click', () => {
            activateSubscriber(button.getAttribute('data-payment-subscriber-id') || '');
        });
    });

    if (searchInput instanceof HTMLInputElement) {
        searchInput.addEventListener('input', applySearchFilter);
    }

    billSelect.addEventListener('change', updateBillDetails);
    reactivationAmountField.addEventListener('input', validateReactivationAmount);
    reactivationAmountField.addEventListener('change', validateReactivationAmount);
    reactivationPlanField.addEventListener('change', () => {
        const activeSubscriberButton = modal.querySelector('.payment-subscriber-item.is-active');
        const subscriberId = String(activeSubscriberButton?.getAttribute('data-payment-subscriber-id') || '');
        const subscriber = subscriberMap.get(subscriberId);

        if (subscriber) {
            updateReactivationSummary(subscriber);
            validateReactivationAmount();
        }
    });

    paymentForm.addEventListener('submit', (event) => {
        if (paymentModeField.value === 'reactivation' && !validateReactivationAmount()) {
            event.preventDefault();
            reactivationAmountField.reportValidity();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.hidden) {
            closeModal();
        }
    });

    if (subscriberButtons.length > 0) {
        applySearchFilter();
        const firstVisibleButton = visibleSubscriberButtons()[0] || subscriberButtons[0];
        const firstSubscriberId = firstVisibleButton.getAttribute('data-payment-subscriber-id') || '';
        activateSubscriber(firstSubscriberId);
    } else {
        resetReactivationSummary();
        setControlsEnabled(false);
    }

    setModalMode('unpaid', false);

    const requestedMode = String(openConfig.open_mode || '').trim();
    if (requestedMode !== '') {
        const preferredSubscriberId = Number.isFinite(openConfig.subscriber_id) && openConfig.subscriber_id > 0
            ? String(openConfig.subscriber_id)
            : '';

        openModal(requestedMode, preferredSubscriberId);
    }
})();

(() => {
    const body = document.body;
    const modal = document.querySelector('[data-termination-modal]');
    const openButtons = Array.from(document.querySelectorAll('[data-open-termination-modal]'));
    const closeButtons = modal instanceof HTMLElement
        ? Array.from(modal.querySelectorAll('[data-close-termination-modal]'))
        : [];

    const dataNode = document.getElementById('termination-balance-data');
    const modalTitle = document.getElementById('termination-balance-title');
    const periodHeader = document.getElementById('termination-balance-period-header');
    const amountHeader = document.getElementById('termination-balance-amount-header');
    const subscriberName = document.querySelector('[data-termination-modal-name]');
    const subscriberMeta = document.querySelector('[data-termination-modal-meta]');
    const listBody = document.querySelector('[data-termination-modal-list]');

    if (
        !(modal instanceof HTMLElement)
        || openButtons.length === 0
        || !(dataNode instanceof HTMLScriptElement)
        || !(subscriberName instanceof HTMLElement)
        || !(subscriberMeta instanceof HTMLElement)
        || !(listBody instanceof HTMLElement)
    ) {
        return;
    }

    let subscribers = [];

    try {
        const parsed = JSON.parse(dataNode.textContent || '[]');
        subscribers = Array.isArray(parsed) ? parsed : [];
    } catch (_error) {
        subscribers = [];
    }

    const subscriberMap = new Map(
        subscribers.map((subscriber) => [String(subscriber.subscriber_id || ''), subscriber])
    );

    const formatMoney = (value) => {
        const amount = Number(value || 0);

        return `PHP ${amount.toLocaleString('en-PH', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        })}`;
    };

    const openModal = (subscriberId) => {
        const subscriber = subscriberMap.get(String(subscriberId));

        if (!subscriber) {
            return;
        }

        const recordTab = String(subscriber.record_tab || '').toLowerCase();
        const statusLabel = String(subscriber.status_label || '').toLowerCase();
        const isReactivation = recordTab === 'reactivation' || statusLabel === 'for reactivation' || statusLabel === 'reactivation';
        const isTermination = recordTab === 'termination';
        const isPaid = recordTab === 'paid';
        const isPartial = recordTab === 'partial';

        let headingText = 'Subscriber Balances';
        if (isPaid) {
            headingText = 'Paid Records';
        } else if (isPartial) {
            headingText = 'Partial Payments';
        } else if (isReactivation) {
            headingText = 'Reactivation Balances';
        } else if (isTermination) {
            headingText = 'Termination Balances';
        } else if (recordTab === 'unpaid') {
            headingText = 'Unpaid Balances';
        }

        if (modalTitle instanceof HTMLElement) {
            modalTitle.textContent = headingText;
        }

        let countLabel = 'Balance Records';
        if (isTermination) {
            countLabel = 'Unpaid Months';
        } else if (isPaid || isPartial) {
            countLabel = 'Paid Records';
        }
        const countValue = Number(subscriber.balance_count || subscriber.unpaid_months || 0);
        const totalLabel = (isPaid || isPartial) ? 'Total Paid' : 'Total Balance';

        if (periodHeader instanceof HTMLElement) {
            periodHeader.textContent = (isPaid || isPartial) ? 'Paid Date' : 'Due Date / Billing Month';
        }

        if (amountHeader instanceof HTMLElement) {
            amountHeader.textContent = (isPaid || isPartial) ? 'Paid Amount' : 'Balance';
        }

        subscriberName.textContent = `${subscriber.last_name || ''}, ${subscriber.first_name || ''}`;
        subscriberMeta.textContent = `Acct # ${subscriber.account_number || '-'} | ${countLabel}: ${countValue} | ${totalLabel}: ${formatMoney(subscriber.total_balance || 0)}`;

        listBody.innerHTML = '';
        const balances = Array.isArray(subscriber.balances) ? subscriber.balances : [];

        if (balances.length === 0) {
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.colSpan = 2;
            cell.textContent = 'No balance records found for this subscriber.';
            row.appendChild(cell);
            listBody.appendChild(row);
        } else {
            balances.forEach((balance) => {
                const row = document.createElement('tr');
                const periodCell = document.createElement('td');
                const amountCell = document.createElement('td');

                const paidAtRaw = String(balance.paid_at || '').trim();
                const paidDate = paidAtRaw !== '' ? paidAtRaw.slice(0, 10) : '';
                const dueDate = String(balance.due_date || '').trim();
                const billingMonth = String(balance.billing_month || '').trim();
                if (isPaid || isPartial) {
                    periodCell.textContent = paidDate !== '' ? paidDate : (dueDate !== '' ? dueDate : '-');
                } else {
                    periodCell.textContent = dueDate !== '' ? dueDate : (billingMonth !== '' ? billingMonth : '-');
                }
                amountCell.textContent = formatMoney(balance.balance_due || 0);

                row.appendChild(periodCell);
                row.appendChild(amountCell);
                listBody.appendChild(row);
            });
        }

        modal.hidden = false;
        requestAnimationFrame(() => {
            modal.classList.add('is-visible');
        });
        body.classList.add('modal-open');
    };

    const closeModal = () => {
        modal.classList.remove('is-visible');
        body.classList.remove('modal-open');

        window.setTimeout(() => {
            modal.hidden = true;
        }, 180);
    };

    openButtons.forEach((button) => {
        button.addEventListener('click', () => {
            openModal(button.getAttribute('data-termination-subscriber-id') || '');
        });
    });

    closeButtons.forEach((button) => {
        button.addEventListener('click', closeModal);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.hidden) {
            closeModal();
        }
    });
})();
