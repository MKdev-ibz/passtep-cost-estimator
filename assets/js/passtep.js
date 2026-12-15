(function (document) {
    'use strict';

    var I18N = window.passtepData && window.passtepData.i18n ? window.passtepData.i18n : {};
    var LOCALE = window.passtepData && window.passtepData.locale ? window.passtepData.locale : 'es-ES';
    var CURRENCY = window.passtepData && window.passtepData.currency ? window.passtepData.currency : 'EUR';

    function t(key, fallback) {
        return I18N[key] || fallback;
    }

    function formatCurrency(value) {
        try {
            return new Intl.NumberFormat(LOCALE, {
                style: 'currency',
                currency: CURRENCY,
                minimumFractionDigits: 0,
                maximumFractionDigits: 0,
            }).format(value);
        } catch (error) {
            return String(Math.round(value)) + ' ' + CURRENCY;
        }
    }

    function getConfig(container) {
        var config = container.getAttribute('data-config');

        try {
            return JSON.parse(config);
        } catch (error) {
            return null;
        }
    }

    function buildField(field) {
        if (field.type === 'checkbox') {
            var checkboxWrapper = document.createElement('div');
            checkboxWrapper.className = 'passtep-field-checkbox';

            var checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.id = field.id;
            checkbox.name = field.id;
            checkbox.value = '1';

            var checkboxLabel = document.createElement('label');
            checkboxLabel.setAttribute('for', field.id);
            checkboxLabel.textContent = field.label;

            checkboxWrapper.appendChild(checkbox);
            checkboxWrapper.appendChild(checkboxLabel);
            return checkboxWrapper;
        }

        if (field.type === 'select') {
            return buildCustomSelect(field);
        }

        var fieldWrapper = document.createElement('div');
        fieldWrapper.className = 'passtep-field';

        var label = document.createElement('label');
        label.setAttribute('for', field.id);
        label.textContent = field.label;
        fieldWrapper.appendChild(label);

        if (field.type === 'number') {
            var numberInput = document.createElement('input');
            numberInput.type = 'number';
            numberInput.id = field.id;
            numberInput.name = field.id;
            numberInput.min = field.min || 0;
            numberInput.value = field.default !== undefined ? field.default : 1;

            fieldWrapper.appendChild(numberInput);
            return fieldWrapper;
        }

        return fieldWrapper;
    }

    // Custom select: <select>'s <option>s can't be styled reliably on Chrome/Edge Windows
    // (native OS popup ignores CSS). We render a <button> + <ul role="listbox"> so every
    // browser respects our color/background/border tokens.
    function buildCustomSelect(field) {
        var wrapper = document.createElement('div');
        wrapper.className = 'passtep-field';

        var label = document.createElement('label');
        label.setAttribute('for', field.id + '-btn');
        label.textContent = field.label;
        wrapper.appendChild(label);

        var selectWrapper = document.createElement('div');
        selectWrapper.className = 'passtep-select-wrapper';

        var options = field.options || [];

        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'passtep-select-button';
        button.id = field.id + '-btn';
        button.dataset.fieldId = field.id;
        button.dataset.selectedIndex = '0';
        button.setAttribute('aria-haspopup', 'listbox');
        button.setAttribute('aria-expanded', 'false');

        var buttonLabel = document.createElement('span');
        buttonLabel.className = 'passtep-select-button__label';
        buttonLabel.textContent = (options[0] && options[0].label) || '';

        var buttonArrow = document.createElement('span');
        buttonArrow.className = 'passtep-select-button__arrow';
        buttonArrow.setAttribute('aria-hidden', 'true');
        buttonArrow.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="8" viewBox="0 0 12 8"><path fill="currentColor" d="M6 8L0 0h12z"/></svg>';

        button.appendChild(buttonLabel);
        button.appendChild(buttonArrow);

        var list = document.createElement('ul');
        list.className = 'passtep-select-options';
        list.setAttribute('role', 'listbox');
        list.setAttribute('aria-labelledby', button.id);
        list.hidden = true;

        function selectOption(idx) {
            var opt = options[idx];
            if (!opt) return;
            button.dataset.selectedIndex = String(idx);
            buttonLabel.textContent = opt.label;
            Array.prototype.forEach.call(list.children, function (li, i) {
                li.setAttribute('aria-selected', i === idx ? 'true' : 'false');
            });
            closeList();
            button.dispatchEvent(new CustomEvent('passtep-select-change', { bubbles: true }));
            button.focus();
        }

        function openList() {
            list.hidden = false;
            button.setAttribute('aria-expanded', 'true');
            var current = parseInt(button.dataset.selectedIndex, 10) || 0;
            var target = list.children[current];
            if (target) target.focus();
        }

        function closeList() {
            list.hidden = true;
            button.setAttribute('aria-expanded', 'false');
        }

        options.forEach(function (option, idx) {
            var li = document.createElement('li');
            li.className = 'passtep-select-option';
            li.setAttribute('role', 'option');
            li.setAttribute('tabindex', '-1');
            li.dataset.index = String(idx);
            li.setAttribute('aria-selected', idx === 0 ? 'true' : 'false');
            li.textContent = option.label;

            li.addEventListener('click', function () { selectOption(idx); });
            li.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    selectOption(idx);
                } else if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    (list.children[idx + 1] || list.children[0]).focus();
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    (list.children[idx - 1] || list.children[options.length - 1]).focus();
                } else if (e.key === 'Escape') {
                    e.preventDefault();
                    closeList();
                    button.focus();
                } else if (e.key === 'Tab') {
                    closeList();
                }
            });

            list.appendChild(li);
        });

        button.addEventListener('click', function () {
            if (list.hidden) openList(); else closeList();
        });

        button.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                openList();
            }
        });

        document.addEventListener('click', function (e) {
            if (!selectWrapper.contains(e.target)) closeList();
        });

        selectWrapper.appendChild(button);
        selectWrapper.appendChild(list);
        wrapper.appendChild(selectWrapper);

        return wrapper;
    }

    function renderCalculator(container, config) {
        if (!config || !config.steps) {
            var invalid = document.createElement('p');
            invalid.textContent = t('invalidConfig', 'The calculator settings are not valid.');
            container.innerHTML = '';
            container.appendChild(invalid);
            return;
        }

        var formHost = container.querySelector('.passtep-form');
        formHost.innerHTML = '';

        var form = document.createElement('div');
        form.className = 'passtep-form-inner';

        var stepProgress = document.createElement('div');
        stepProgress.className = 'passtep-step-progress';
        form.appendChild(stepProgress);

        var steps = [];
        config.steps.forEach(function (step, index) {
            var stepElement = document.createElement('div');
            stepElement.className = 'passtep-step-page';
            stepElement.dataset.stepIndex = index;

            if (step.title) {
                var stepTitle = document.createElement('div');
                stepTitle.className = 'passtep-step-title';
                stepTitle.textContent = step.title;
                stepElement.appendChild(stepTitle);
            }

            step.fields.forEach(function (field) {
                stepElement.appendChild(buildField(field));
            });

            form.appendChild(stepElement);
            steps.push(stepElement);
        });

        var actionBar = document.createElement('div');
        actionBar.className = 'passtep-step-actions';

        var backButton = document.createElement('button');
        backButton.type = 'button';
        backButton.className = 'passtep-step-button';
        backButton.textContent = t('previous', 'Previous');

        var nextButton = document.createElement('button');
        nextButton.type = 'button';
        nextButton.className = 'passtep-step-button button-primary';
        nextButton.textContent = t('next', 'Next');

        actionBar.appendChild(backButton);
        actionBar.appendChild(nextButton);

        formHost.appendChild(form);
        formHost.appendChild(actionBar);

        var totalElement = container.querySelector('.passtep-total-value');
        var totalBox = container.querySelector('.passtep-total');
        var resultsElement = container.querySelector('.passtep-results');

        var currentStep = 0;
        var showFinalTotal = false;
        var currentTotal = 0;

        function updateStepVisibility() {
            steps.forEach(function (stepElement, index) {
                stepElement.style.display = index === currentStep ? 'block' : 'none';
            });
            stepProgress.textContent = t('stepOf', 'Step %1$d of %2$d').replace('%1$d', currentStep + 1).replace('%2$d', steps.length);
            backButton.disabled = currentStep === 0;
            nextButton.textContent = currentStep === steps.length - 1 ? t('finish', 'Finish') : t('next', 'Next');
            renderTotalVisibility();
        }

        function renderTotalVisibility() {
            if (showFinalTotal) {
                totalBox.style.display = 'block';
                totalElement.textContent = formatCurrency(currentTotal);
                resultsElement.textContent = t('totalNote', 'Total calculated from your selections.');
            } else {
                totalBox.style.display = 'none';
                totalElement.textContent = '0';
                resultsElement.textContent = '';
            }
        }

        function calculateTotal() {
            var total = 0;
            config.steps.forEach(function (step) {
                step.fields.forEach(function (field) {
                    if (field.type === 'select') {
                        var btn = container.querySelector('#' + field.id + '-btn');
                        if (!btn) return;
                        var selectedIndex = parseInt(btn.dataset.selectedIndex, 10) || 0;
                        var selectedOption = field.options[selectedIndex];

                        if (selectedOption && selectedOption.price) {
                            total += parseFloat(selectedOption.price) || 0;
                        }
                    }

                    if (field.type === 'checkbox') {
                        var checkbox = container.querySelector('#' + field.id);
                        if (checkbox && checkbox.checked) {
                            total += parseFloat(field.price || 0);
                        }
                    }

                    if (field.type === 'number') {
                        var numberInput = container.querySelector('#' + field.id);
                        if (numberInput) {
                            total += parseFloat(numberInput.value || 0) * parseFloat(field.price || 0);
                        }
                    }
                });
            });

            currentTotal = total;
            if (showFinalTotal) {
                renderTotalVisibility();
            }
        }

        backButton.addEventListener('click', function () {
            if (currentStep > 0) {
                currentStep -= 1;
                showFinalTotal = false;
                updateStepVisibility();
            }
        });

        nextButton.addEventListener('click', function () {
            if (currentStep < steps.length - 1) {
                currentStep += 1;
                updateStepVisibility();
            } else {
                calculateTotal();
                showFinalTotal = true;
                renderTotalVisibility();
            }
        });

        form.addEventListener('change', calculateTotal);
        form.addEventListener('input', calculateTotal);
        form.addEventListener('passtep-select-change', calculateTotal);
        updateStepVisibility();
        calculateTotal();
    }

    document.addEventListener('DOMContentLoaded', function () {
        var calculators = document.querySelectorAll('.passtep-calculator');

        calculators.forEach(function (calculator) {
            var config = getConfig(calculator);
            renderCalculator(calculator, config);
        });
    });
})(document);
