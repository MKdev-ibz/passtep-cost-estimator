(function (document) {
    'use strict';

    function formatCurrency(value) {
        return new Intl.NumberFormat('es-ES', {
            style: 'currency',
            currency: 'EUR',
            minimumFractionDigits: 0,
            maximumFractionDigits: 0,
        }).format(value);
    }

    function getConfig(container) {
        var config = container.getAttribute('data-config');

        try {
            return JSON.parse(config);
        } catch (error) {
            return null;
        }
    }

    function buildField(field, container) {
        var fieldWrapper = document.createElement('div');
        fieldWrapper.className = 'simulatepress-field';

        var label = document.createElement('label');
        label.setAttribute('for', field.id);
        label.textContent = field.label;
        fieldWrapper.appendChild(label);

        if (field.type === 'select') {
            var select = document.createElement('select');
            select.id = field.id;
            select.name = field.id;

            (field.options || []).forEach(function (option, index) {
                var optionElement = document.createElement('option');
                optionElement.value = index;
                optionElement.textContent = option.label;
                select.appendChild(optionElement);
            });

            fieldWrapper.appendChild(select);
            return fieldWrapper;
        }

        if (field.type === 'checkbox') {
            var checkboxWrapper = document.createElement('div');
            checkboxWrapper.className = 'simulatepress-field-checkbox';

            var checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.id = field.id;
            checkbox.name = field.id;
            checkbox.value = '1';

            checkboxWrapper.appendChild(checkbox);
            checkboxWrapper.appendChild(label);
            return checkboxWrapper;
        }

        if (field.type === 'number') {
            var numberLabel = document.createElement('label');
            numberLabel.setAttribute('for', field.id);
            numberLabel.textContent = field.label;
            fieldWrapper.appendChild(numberLabel);

            var numberInput = document.createElement('input');
            numberInput.type = 'number';
            numberInput.id = field.id;
            numberInput.name = field.id;
            numberInput.min = field.min || 0;
            numberInput.value = field.default || 1;

            fieldWrapper.appendChild(numberInput);
            return fieldWrapper;
        }

        return fieldWrapper;
    }

    function renderCalculator(container, config) {
        if (!config || !config.steps) {
            container.innerHTML = '<p>La configuración del simulador no es válida.</p>';
            return;
        }

        var form = document.createElement('div');
        form.className = 'simulatepress-form-inner';
        var pagination = document.createElement('div');
        pagination.className = 'simulatepress-step-pagination';

        var steps = [];
        config.steps.forEach(function (step, index) {
            var stepElement = document.createElement('div');
            stepElement.className = 'simulatepress-step-page';
            stepElement.dataset.stepIndex = index;

            if (step.title) {
                var stepTitle = document.createElement('div');
                stepTitle.className = 'simulatepress-step-title';
                stepTitle.textContent = step.title;
                stepElement.appendChild(stepTitle);
            }

            step.fields.forEach(function (field) {
                stepElement.appendChild(buildField(field, stepElement));
            });

            form.appendChild(stepElement);
            steps.push(stepElement);
        });

        var stepNotice = document.createElement('div');
        stepNotice.className = 'simulatepress-step-progress';
        form.insertBefore(stepNotice, form.firstChild);

        var actionBar = document.createElement('div');
        actionBar.className = 'simulatepress-step-actions';

        var backButton = document.createElement('button');
        backButton.type = 'button';
        backButton.className = 'simulatepress-step-button button';
        backButton.textContent = 'Anterior';

        var nextButton = document.createElement('button');
        nextButton.type = 'button';
        nextButton.className = 'simulatepress-step-button button button-primary';
        nextButton.textContent = 'Siguiente';

        actionBar.appendChild(backButton);
        actionBar.appendChild(nextButton);
        container.querySelector('.simulatepress-form').appendChild(form);
        container.querySelector('.simulatepress-form').appendChild(actionBar);

        var totalElement = container.querySelector('.simulatepress-total-value');
        var totalBox = container.querySelector('.simulatepress-total');
        var resultsElement = container.querySelector('.simulatepress-results');

        var currentStep = 0;
        var showFinalTotal = false;
        var currentTotal = 0;

        function updateStepVisibility() {
            steps.forEach(function (stepElement, index) {
                stepElement.style.display = index === currentStep ? 'block' : 'none';
            });
            stepNotice.textContent = 'Paso ' + (currentStep + 1) + ' de ' + steps.length;
            backButton.disabled = currentStep === 0;
            nextButton.textContent = currentStep === steps.length - 1 ? 'Finalizar' : 'Siguiente';
            renderTotalVisibility();
        }

        function renderTotalVisibility() {
            if (showFinalTotal) {
                totalBox.style.display = 'block';
                totalElement.textContent = formatCurrency(currentTotal);
                resultsElement.textContent = 'Total calculado en función de tus selecciones.';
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
                        var select = container.querySelector('#' + field.id);
                        if (!select) {
                            return;
                        }
                        var selectedIndex = parseInt(select.value, 10);
                        var selectedOption = field.options[selectedIndex];

                        if (selectedOption && selectedOption.price) {
                            total += selectedOption.price;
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
        updateStepVisibility();
        calculateTotal();
    }

    document.addEventListener('DOMContentLoaded', function () {
        var calculators = document.querySelectorAll('.simulatepress-calculator');

        calculators.forEach(function (calculator) {
            var config = getConfig(calculator);
            renderCalculator(calculator, config);
        });
    });
})(document);
