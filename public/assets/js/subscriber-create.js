(() => {
    const form = document.querySelector('.subscriber-create-form');

    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    const planOptions = Array.from(form.querySelectorAll('.plan-card-input[name="plan_name"]'));
    const cableFeeField = form.querySelector('#cable_fee');
    const internetFeeField = form.querySelector('#internet_fee');
    const modemCostField = form.querySelector('#modem_cost');
    const miscFeeField = form.querySelector('#misc_fee');
    const totalCableMetersField = form.querySelector('#total_cable_meters');
    const freeCableMetersField = form.querySelector('#free_cable_meters');
    const extraMeterRateField = form.querySelector('#extra_meter_rate');
    const activatedAtField = form.querySelector('#activated_at');
    const subscriberTypeField = form.querySelector('#subscriber_type');

    const calcPlanName = form.querySelector('[data-calc-plan-name]');
    const calcPlanAmount = form.querySelector('[data-calc-plan-amount]');
    const calcModemFee = form.querySelector('[data-calc-modem-fee]');
    const calcMiscFee = form.querySelector('[data-calc-misc-fee]');
    const calcExcessMeters = form.querySelector('[data-calc-excess-meters]');
    const calcExcessFee = form.querySelector('[data-calc-excess-fee]');
    const calcInstallationTotal = form.querySelector('[data-calc-installation-total]');
    const calcMonthlyTotal = form.querySelector('[data-calc-monthly-total]');
    const calcFirstPaymentTotal = form.querySelector('[data-calc-first-payment-total]');

    if (
        planOptions.length === 0
        || !(cableFeeField instanceof HTMLInputElement)
        || !(internetFeeField instanceof HTMLInputElement)
    ) {
        return;
    }

    const parseAmount = (value) => {
        const number = Number.parseFloat(String(value ?? '').trim());
        return Number.isFinite(number) ? number : 0;
    };

    const normalizePlanKey = (value) => {
        return String(value ?? '')
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, ' ')
            .trim();
    };

    const PLAN_PROFILES = {
        '100mbps package': {
            monthlyFee: 2500,
            installationRegular: 1500,
            deviceCost: 2500,
            freeMeters: 50,
            excessRate: 10,
        },
        'package 2': {
            monthlyFee: 2500,
            installationRegular: 1500,
            deviceCost: 2500,
            freeMeters: 50,
            excessRate: 10,
        },
        '50mbps package': {
            monthlyFee: 1500,
            installationRegular: 1500,
            deviceCost: 2500,
            freeMeters: 50,
            excessRate: 10,
        },
        'package 1': {
            monthlyFee: 1500,
            installationRegular: 1500,
            deviceCost: 2500,
            freeMeters: 50,
            excessRate: 10,
        },
        'cable tv only': {
            monthlyFee: 250,
            installationRegular: 550,
            deviceCost: 100,
            freeMeters: 50,
            excessRate: 10,
        },
        cable: {
            monthlyFee: 250,
            installationRegular: 550,
            deviceCost: 100,
            freeMeters: 50,
            excessRate: 10,
        },
    };

    const findPlanProfile = (planName) => {
        const normalizedName = normalizePlanKey(planName);
        if (normalizedName in PLAN_PROFILES) {
            return PLAN_PROFILES[normalizedName];
        }

        return null;
    };

    const applyPlanDefaults = (selectedPlan) => {
        const profile = findPlanProfile(selectedPlan.value);
        if (!profile) {
            return;
        }

        internetFeeField.value = profile.monthlyFee.toFixed(2);

        if (modemCostField instanceof HTMLInputElement) {
            modemCostField.value = profile.deviceCost.toFixed(2);
        }

        if (miscFeeField instanceof HTMLInputElement) {
            miscFeeField.value = profile.installationRegular.toFixed(2);
        }

        if (freeCableMetersField instanceof HTMLInputElement) {
            freeCableMetersField.value = profile.freeMeters.toFixed(2);
        }

        if (extraMeterRateField instanceof HTMLInputElement) {
            extraMeterRateField.value = profile.excessRate.toFixed(2);
        }
    };

    const formatPhp = (value) => {
        return `PHP ${value.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    };

    const updateComputation = () => {
        const selectedPlan = planOptions.find((plan) => plan.checked) ?? planOptions[0];
        const planAmount = parseAmount(internetFeeField.value);
        const modemFee = modemCostField instanceof HTMLInputElement ? parseAmount(modemCostField.value) : 0;
        const miscFee = miscFeeField instanceof HTMLInputElement ? parseAmount(miscFeeField.value) : 0;
        const totalMeters = totalCableMetersField instanceof HTMLInputElement ? parseAmount(totalCableMetersField.value) : 0;
        const freeMeters = freeCableMetersField instanceof HTMLInputElement ? parseAmount(freeCableMetersField.value) : 0;
        const extraRate = extraMeterRateField instanceof HTMLInputElement ? parseAmount(extraMeterRateField.value) : 0;

        const excessMeters = Math.max(totalMeters - freeMeters, 0);
        const excessFee = excessMeters * extraRate;
        const cableFee = excessFee;
        const installationTotal = cableFee + modemFee + miscFee;
        const monthlyTotal = planAmount;
        const firstPaymentTotal = monthlyTotal + installationTotal;

        cableFeeField.value = cableFee.toFixed(2);

        if (calcPlanName instanceof HTMLElement) {
            calcPlanName.textContent = selectedPlan.value;
        }

        if (calcPlanAmount instanceof HTMLElement) {
            calcPlanAmount.textContent = formatPhp(planAmount);
        }

        if (calcModemFee instanceof HTMLElement) {
            calcModemFee.textContent = formatPhp(modemFee);
        }

        if (calcMiscFee instanceof HTMLElement) {
            calcMiscFee.textContent = formatPhp(miscFee);
        }

        if (calcExcessMeters instanceof HTMLElement) {
            calcExcessMeters.textContent = `${excessMeters.toFixed(2)} m`;
        }

        if (calcExcessFee instanceof HTMLElement) {
            calcExcessFee.textContent = formatPhp(excessFee);
        }

        if (calcInstallationTotal instanceof HTMLElement) {
            calcInstallationTotal.textContent = formatPhp(installationTotal);
        }

        if (calcMonthlyTotal instanceof HTMLElement) {
            calcMonthlyTotal.textContent = formatPhp(monthlyTotal);
        }

        if (calcFirstPaymentTotal instanceof HTMLElement) {
            calcFirstPaymentTotal.textContent = formatPhp(firstPaymentTotal);
        }
    };

    const applySelectedPlan = (selectedPlan) => {
        planOptions.forEach((plan) => {
            const isSelected = plan === selectedPlan;
            plan.checked = isSelected;

            const card = plan.closest('.plan-card');
            if (card instanceof HTMLElement) {
                card.classList.toggle('is-selected', isSelected);
            }
        });

        internetFeeField.value = selectedPlan.dataset.planAmount || internetFeeField.value;
        applyPlanDefaults(selectedPlan);
        updateComputation();
    };

    const currentMonthKey = () => {
        const now = new Date();
        const year = now.getFullYear();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        return `${year}-${month}`;
    };

    const formatIsoDate = (date) => {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    };

    const maxAllowedActivationDate = () => {
        const now = new Date();
        const day = now.getDate();

        if (day <= 30) {
            return formatIsoDate(now);
        }

        return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-30`;
    };

    const isActivationDayAllowed = (value) => {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) {
            return false;
        }

        const day = Number.parseInt(value.slice(8, 10), 10);
        return Number.isInteger(day) && day >= 1 && day <= 30;
    };

    const updateActivationDateValidity = () => {
        if (!(activatedAtField instanceof HTMLInputElement)) {
            return;
        }

        const selected = activatedAtField.value.trim();
        if (selected === '') {
            activatedAtField.setCustomValidity('Activation date is required.');
            return;
        }

        if (!isActivationDayAllowed(selected)) {
            activatedAtField.setCustomValidity('Activation date day must be between 1 and 30.');
            return;
        }

        const maxDate = activatedAtField.max;
        if (maxDate !== '' && selected > maxDate) {
            activatedAtField.setCustomValidity('Activation date cannot be in the future.');
            return;
        }

        activatedAtField.setCustomValidity('');
    };

    const updateSubscriberTypePreview = () => {
        if (!(activatedAtField instanceof HTMLInputElement) || !(subscriberTypeField instanceof HTMLSelectElement)) {
            return;
        }

        const selectedDate = activatedAtField.value.trim();
        if (selectedDate === '' || selectedDate.length < 7) {
            subscriberTypeField.value = 'new_subscriber';
            return;
        }

        const selectedMonth = selectedDate.slice(0, 7);
        subscriberTypeField.value = selectedMonth < currentMonthKey()
            ? 'regular'
            : 'new_subscriber';
    };

    const applyActivationDateLimit = () => {
        if (!(activatedAtField instanceof HTMLInputElement)) {
            return;
        }

        const maxDate = maxAllowedActivationDate();

        activatedAtField.max = maxDate;

        const selected = activatedAtField.value.trim();
        if (selected === '' || selected > maxDate || !isActivationDayAllowed(selected)) {
            activatedAtField.value = maxDate;
        }

        updateActivationDateValidity();
    };

    planOptions.forEach((plan) => {
        const card = plan.closest('.plan-card');
        if (card instanceof HTMLElement) {
            card.addEventListener('click', () => {
                applySelectedPlan(plan);
            });
        }

        plan.addEventListener('change', () => {
            if (plan.checked) {
                applySelectedPlan(plan);
            }
        });
    });

    const initialPlan = planOptions.find((plan) => plan.checked) ?? planOptions[0];
    applySelectedPlan(initialPlan);
    applyActivationDateLimit();
    updateSubscriberTypePreview();

    if (activatedAtField instanceof HTMLInputElement) {
        activatedAtField.addEventListener('input', () => {
            updateActivationDateValidity();
            updateSubscriberTypePreview();
        });
        activatedAtField.addEventListener('change', () => {
            applyActivationDateLimit();
            updateSubscriberTypePreview();
        });
    }

    form.addEventListener('submit', (event) => {
        updateActivationDateValidity();

        if (activatedAtField instanceof HTMLInputElement && !activatedAtField.checkValidity()) {
            event.preventDefault();
            activatedAtField.reportValidity();
        }
    });

    const calculationSourceFields = [
        modemCostField,
        miscFeeField,
        totalCableMetersField,
        freeCableMetersField,
        extraMeterRateField,
    ];

    calculationSourceFields.forEach((field) => {
        if (field instanceof HTMLInputElement) {
            field.addEventListener('input', updateComputation);
            field.addEventListener('change', updateComputation);
        }
    });
})();
