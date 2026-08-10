(function () {
    'use strict';

    var FIELD_TYPE_LABELS = {
        select: 'Desplegable',
        checkbox: 'Casilla',
        number: 'Número',
    };

    function parseConfig(textarea) {
        try {
            return JSON.parse(textarea.value);
        } catch (e) {
            return {
                title: '',
                description: '',
                steps: [],
            };
        }
    }

    function serializeConfig(config, textarea) {
        textarea.value = JSON.stringify(config, null, 4);
    }

    function validateConfig(config) {
        var ids = {};
        var errors = [];

        if (!config.title) {
            errors.push('El título no puede estar vacío.');
        }

        (config.steps || []).forEach(function (step, stepIndex) {
            if (!step.title) {
                errors.push('El paso ' + (stepIndex + 1) + ' debe tener un título.');
            }

            (step.fields || []).forEach(function (field, fieldIndex) {
                if (!field.id) {
                    errors.push('El campo ' + (fieldIndex + 1) + ' del paso ' + (stepIndex + 1) + ' debe tener una clave.');
                }

                if (ids[field.id]) {
                    errors.push('La clave "' + field.id + '" se usa más de una vez. Usa claves únicas.');
                }
                ids[field.id] = true;

                if (!field.label) {
                    errors.push('El campo "' + field.id + '" debe tener una etiqueta.');
                }

                if (field.type === 'select' && (!Array.isArray(field.options) || field.options.length === 0)) {
                    errors.push('El campo "' + field.id + '" debe tener al menos una opción.');
                }
            });
        });

        return errors;
    }

    function renderValidationMessage(container, errors) {
        var existing = container.querySelector('.simulatepress-admin-error');
        if (existing) {
            existing.remove();
        }

        if (!errors || errors.length === 0) {
            return;
        }

        var errorBox = document.createElement('div');
        errorBox.className = 'simulatepress-admin-error';
        var list = document.createElement('ul');
        errors.forEach(function (message) {
            var item = document.createElement('li');
            item.textContent = message;
            list.appendChild(item);
        });
        errorBox.appendChild(list);
        container.insertBefore(errorBox, container.firstChild);
    }

    function createInput(labelText, value, type = 'text') {
        var row = document.createElement('div');
        row.className = 'simulatepress-admin-field-row';

        var label = document.createElement('label');
        label.textContent = labelText;
        row.appendChild(label);

        var input;
        if (type === 'textarea') {
            input = document.createElement('textarea');
            input.rows = 3;
        } else {
            input = document.createElement('input');
            input.type = type;
        }

        input.value = value !== undefined ? value : '';
        input.className = 'simulatepress-admin-control';
        row.appendChild(input);

        return { row: row, input: input };
    }

    function createButton(text, buttonClass) {
        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'button ' + buttonClass;
        button.textContent = text;
        return button;
    }

    function buildOptionField(option, stepIndex, fieldIndex, optionIndex, updateConfig) {
        var optionRow = document.createElement('div');
        optionRow.className = 'simulatepress-admin-sub-field';

        var labelInput = document.createElement('input');
        labelInput.type = 'text';
        labelInput.placeholder = 'Etiqueta de opción';
        labelInput.value = option.label || '';
        labelInput.addEventListener('input', function () {
            updateConfig(function (config) {
                config.steps[stepIndex].fields[fieldIndex].options[optionIndex].label = labelInput.value;
            });
        });

        var priceInput = document.createElement('input');
        priceInput.type = 'number';
        priceInput.min = '0';
        priceInput.step = '0.01';
        priceInput.placeholder = 'Precio';
        priceInput.value = option.price !== undefined ? option.price : 0;
        priceInput.addEventListener('input', function () {
            updateConfig(function (config) {
                config.steps[stepIndex].fields[fieldIndex].options[optionIndex].price = parseFloat(priceInput.value) || 0;
            });
        });

        var removeButton = createButton('Eliminar opción', 'simulatepress-admin-remove-button');
        removeButton.addEventListener('click', function () {
            updateConfig(function (config) {
                config.steps[stepIndex].fields[fieldIndex].options.splice(optionIndex, 1);
            });
        });

        optionRow.appendChild(labelInput);
        optionRow.appendChild(priceInput);
        optionRow.appendChild(removeButton);

        return optionRow;
    }

    function buildField(field, stepIndex, fieldIndex, updateConfig) {
        var fieldCard = document.createElement('div');
        fieldCard.className = 'simulatepress-admin-card';

        var fieldHeader = document.createElement('div');
        fieldHeader.className = 'simulatepress-admin-card-header';

        var title = document.createElement('strong');
        title.textContent = 'Campo ' + (fieldIndex + 1);
        fieldHeader.appendChild(title);

        var removeField = createButton('Eliminar campo', 'simulatepress-admin-remove-button');
        removeField.addEventListener('click', function () {
            updateConfig(function (config) {
                config.steps[stepIndex].fields.splice(fieldIndex, 1);
            });
        });
        fieldHeader.appendChild(removeField);
        fieldCard.appendChild(fieldHeader);

        var idInput = createInput('Clave del campo', field.id || '');
        idInput.input.placeholder = 'por ejemplo: service_type';
        idInput.input.addEventListener('input', function () {
            updateConfig(function (config) {
                config.steps[stepIndex].fields[fieldIndex].id = idInput.input.value;
            });
        });
        fieldCard.appendChild(idInput.row);

        var labelInput = createInput('Etiqueta', field.label || '');
        labelInput.input.addEventListener('input', function () {
            updateConfig(function (config) {
                config.steps[stepIndex].fields[fieldIndex].label = labelInput.input.value;
            });
        });
        fieldCard.appendChild(labelInput.row);

        var typeRow = createInput('Tipo de campo', field.type || 'select');
        var typeSelect = document.createElement('select');
        ['select', 'checkbox', 'number'].forEach(function (type) {
            var optionElement = document.createElement('option');
            optionElement.value = type;
            optionElement.textContent = FIELD_TYPE_LABELS[type] || type;
            typeSelect.appendChild(optionElement);
        });
        typeSelect.value = field.type || 'select';
        typeSelect.addEventListener('change', function () {
            updateConfig(function (config) {
                config.steps[stepIndex].fields[fieldIndex].type = typeSelect.value;
                if (typeSelect.value === 'select' && ! Array.isArray(config.steps[stepIndex].fields[fieldIndex].options)) {
                    config.steps[stepIndex].fields[fieldIndex].options = [
                        { label: 'Opción 1', price: 0 },
                    ];
                }
                if (typeSelect.value !== 'select') {
                    delete config.steps[stepIndex].fields[fieldIndex].options;
                }
            });
        });
        typeRow.row.querySelector('input').replaceWith(typeSelect);
        fieldCard.appendChild(typeRow.row);

        var priceRow = createInput('Precio', field.price !== undefined ? field.price : 0, 'number');
        priceRow.input.min = '0';
        priceRow.input.step = '0.01';
        priceRow.input.addEventListener('input', function () {
            updateConfig(function (config) {
                config.steps[stepIndex].fields[fieldIndex].price = parseFloat(priceRow.input.value) || 0;
            });
        });
        fieldCard.appendChild(priceRow.row);

        var optionsContainer = document.createElement('div');
        optionsContainer.className = 'simulatepress-admin-options';

        if (field.type === 'select') {
            var optionsTitle = document.createElement('div');
            optionsTitle.className = 'simulatepress-admin-subtitle';
            optionsTitle.textContent = 'Opciones del select';
            optionsContainer.appendChild(optionsTitle);

            (field.options || []).forEach(function (option, optionIndex) {
                optionsContainer.appendChild(buildOptionField(option, stepIndex, fieldIndex, optionIndex, updateConfig));
            });

            var addOption = createButton('Agregar opción', 'simulatepress-admin-add-button');
            addOption.addEventListener('click', function () {
                updateConfig(function (config) {
                    config.steps[stepIndex].fields[fieldIndex].options = config.steps[stepIndex].fields[fieldIndex].options || [];
                    config.steps[stepIndex].fields[fieldIndex].options.push({ label: 'Nueva opción', price: 0 });
                });
            });
            optionsContainer.appendChild(addOption);
        } else {
            optionsContainer.style.display = 'none';
        }

        fieldCard.appendChild(optionsContainer);

        return fieldCard;
    }

    function buildStep(step, stepIndex, updateConfig) {
        var stepCard = document.createElement('div');
        stepCard.className = 'simulatepress-admin-card';

        var stepHeader = document.createElement('div');
        stepHeader.className = 'simulatepress-admin-card-header';

        var title = document.createElement('strong');
        title.textContent = 'Paso ' + (stepIndex + 1);
        stepHeader.appendChild(title);

        var removeStep = createButton('Eliminar paso', 'simulatepress-admin-remove-button');
        removeStep.addEventListener('click', function () {
            updateConfig(function (config) {
                config.steps.splice(stepIndex, 1);
            });
        });
        stepHeader.appendChild(removeStep);
        stepCard.appendChild(stepHeader);

        var titleRow = createInput('Título del paso', step.title || '');
        titleRow.input.addEventListener('input', function () {
            updateConfig(function (config) {
                config.steps[stepIndex].title = titleRow.input.value;
            });
        });
        stepCard.appendChild(titleRow.row);

        var fieldsContainer = document.createElement('div');
        fieldsContainer.className = 'simulatepress-admin-fields';
        (step.fields || []).forEach(function (field, fieldIndex) {
            fieldsContainer.appendChild(buildField(field, stepIndex, fieldIndex, updateConfig));
        });

        var addField = createButton('Agregar campo', 'simulatepress-admin-add-button');
        addField.addEventListener('click', function () {
            updateConfig(function (config) {
                config.steps[stepIndex].fields = config.steps[stepIndex].fields || [];
                config.steps[stepIndex].fields.push({
                    id: 'new_field_' + (config.steps[stepIndex].fields.length + 1),
                    label: 'Nuevo campo',
                    type: 'select',
                    options: [{ label: 'Opción 1', price: 0 }],
                    price: 0,
                });
            });
        });

        stepCard.appendChild(fieldsContainer);
        stepCard.appendChild(addField);

        return stepCard;
    }

    function initTabs(editor) {
        var tabs = editor.querySelectorAll('.simulatepress-admin-tab');
        var panels = editor.querySelectorAll('.simulatepress-admin-panel');

        tabs.forEach(function (tab) {
            tab.addEventListener('click', function (event) {
                event.preventDefault();
                var target = tab.getAttribute('data-panel');
                tabs.forEach(function (item) {
                    item.classList.toggle('simulatepress-admin-tab-active', item === tab);
                });
                panels.forEach(function (panel) {
                    panel.classList.toggle('simulatepress-admin-panel-active', panel.getAttribute('data-panel') === target);
                });
            });
        });
    }

    function renderEditor(container, config, textarea) {
        var titleInput = container.querySelector('#simulatepress-title');
        var descriptionInput = container.querySelector('#simulatepress-description');
        var stepsContainer = container.querySelector('#simulatepress-steps');
        var addStepButton = container.querySelector('#simulatepress-add-step');
        var stylePreset = container.querySelector('#simulatepress-style-preset');
        var applyPresetButton = container.querySelector('#simulatepress-apply-preset');
        var titleFontFamilyInput = container.querySelector('#simulatepress-title-font-family');
        var titleFontSizeInput = container.querySelector('#simulatepress-title-font-size');
        var bodyFontFamilyInput = container.querySelector('#simulatepress-font-family');
        var bodyFontSizeInput = container.querySelector('#simulatepress-font-size');
        var titleColorInput = container.querySelector('#simulatepress-title-color');
        var bodyColorInput = container.querySelector('#simulatepress-body-color');
        var primaryColorInput = container.querySelector('#simulatepress-primary-color');
        var accentColorInput = container.querySelector('#simulatepress-accent-color');
        var buttonColorInput = container.querySelector('#simulatepress-button-color');
        var backgroundColorInput = container.querySelector('#simulatepress-background-color');
        var previewBox = container.querySelector('.simulatepress-admin-preview-box');

        function updateConfigState(updater) {
            updater(config);
            serializeConfig(config, textarea);
            render();
        }

        function updateStyleField(key, value) {
            config.styles = config.styles || {};
            config.styles[key] = value;
            serializeConfig(config, textarea);
            updatePreviewStyle();
        }

        function updatePreviewStyle() {
            if (!previewBox) {
                return;
            }

            var styles = config.styles || {};
            previewBox.style.fontFamily = styles.body_font_family || 'Arial, sans-serif';
            previewBox.style.fontSize = (styles.body_font_size || 16) + 'px';
            previewBox.style.backgroundColor = styles.background_color || '#ffffff';
            previewBox.style.color = styles.body_color || '#374151';
            previewBox.style.borderColor = styles.accent_color || '#ff8c00';
            previewBox.style.padding = '1rem';
            previewBox.style.boxShadow = '0 16px 32px rgba(15, 23, 42, 0.08)';

            var previewTitle = previewBox.querySelector('.simulatepress-preview-title');
            var previewText = previewBox.querySelector('.simulatepress-preview-text');
            var previewButton = previewBox.querySelector('.simulatepress-preview-button');

            if (previewTitle) {
                previewTitle.style.fontFamily = styles.title_font_family || 'Arial, sans-serif';
                previewTitle.style.fontSize = (styles.title_font_size || 22) + 'px';
                previewTitle.style.color = styles.title_color || '#1a73e8';
            }
            if (previewText) {
                previewText.style.color = styles.body_color || '#374151';
            }
            if (previewButton) {
                previewButton.style.backgroundColor = styles.button_color || '#1a73e8';
                previewButton.style.borderColor = styles.button_color || '#1a73e8';
                previewButton.style.color = '#ffffff';
            }
        }

        titleInput.value = config.title || '';
        descriptionInput.value = config.description || '';
        titleFontFamilyInput.value = (config.styles && config.styles.title_font_family) ? config.styles.title_font_family : 'Arial, sans-serif';
        titleFontSizeInput.value = (config.styles && config.styles.title_font_size) ? config.styles.title_font_size : 24;
        bodyFontFamilyInput.value = (config.styles && config.styles.body_font_family) ? config.styles.body_font_family : 'Arial, sans-serif';
        bodyFontSizeInput.value = (config.styles && config.styles.body_font_size) ? config.styles.body_font_size : 16;
        titleColorInput.value = (config.styles && config.styles.title_color) ? config.styles.title_color : '#1a73e8';
        bodyColorInput.value = (config.styles && config.styles.body_color) ? config.styles.body_color : '#374151';
        primaryColorInput.value = (config.styles && config.styles.primary_color) ? config.styles.primary_color : '#1a73e8';
        accentColorInput.value = (config.styles && config.styles.accent_color) ? config.styles.accent_color : '#ff8c00';
        buttonColorInput.value = (config.styles && config.styles.button_color) ? config.styles.button_color : '#1a73e8';
        backgroundColorInput.value = (config.styles && config.styles.background_color) ? config.styles.background_color : '#ffffff';

        titleInput.addEventListener('input', function () {
            updateConfigState(function (nextConfig) {
                nextConfig.title = titleInput.value;
            });
        });

        descriptionInput.addEventListener('input', function () {
            updateConfigState(function (nextConfig) {
                nextConfig.description = descriptionInput.value;
            });
        });

        titleFontFamilyInput.addEventListener('change', function () {
            updateStyleField('title_font_family', titleFontFamilyInput.value);
        });

        titleFontSizeInput.addEventListener('input', function () {
            updateStyleField('title_font_size', parseInt(titleFontSizeInput.value, 10) || 22);
        });

        bodyFontFamilyInput.addEventListener('change', function () {
            updateStyleField('body_font_family', bodyFontFamilyInput.value);
        });

        bodyFontSizeInput.addEventListener('input', function () {
            updateStyleField('body_font_size', parseInt(bodyFontSizeInput.value, 10) || 16);
        });

        titleColorInput.addEventListener('change', function () {
            updateStyleField('title_color', titleColorInput.value);
        });

        bodyColorInput.addEventListener('change', function () {
            updateStyleField('body_color', bodyColorInput.value);
        });

        primaryColorInput.addEventListener('change', function () {
            updateStyleField('primary_color', primaryColorInput.value);
        });

        accentColorInput.addEventListener('change', function () {
            updateStyleField('accent_color', accentColorInput.value);
        });

        buttonColorInput.addEventListener('change', function () {
            updateStyleField('button_color', buttonColorInput.value);
        });

        backgroundColorInput.addEventListener('change', function () {
            updateStyleField('background_color', backgroundColorInput.value);
        });

        applyPresetButton.addEventListener('click', function () {
            var preset = stylePreset.value;
            if (preset === 'modern') {
                titleFontFamilyInput.value = "'Roboto', sans-serif";
                titleFontSizeInput.value = 26;
                bodyFontFamilyInput.value = "'Roboto', sans-serif";
                bodyFontSizeInput.value = 16;
                titleColorInput.value = '#1a73e8';
                bodyColorInput.value = '#374151';
                primaryColorInput.value = '#1a73e8';
                accentColorInput.value = '#38bdf8';
                buttonColorInput.value = '#1a73e8';
                backgroundColorInput.value = '#ffffff';
            } else if (preset === 'minimal') {
                titleFontFamilyInput.value = 'Helvetica, sans-serif';
                titleFontSizeInput.value = 24;
                bodyFontFamilyInput.value = 'Helvetica, sans-serif';
                bodyFontSizeInput.value = 15;
                titleColorInput.value = '#111827';
                bodyColorInput.value = '#4b5563';
                primaryColorInput.value = '#111827';
                accentColorInput.value = '#6b7280';
                buttonColorInput.value = '#111827';
                backgroundColorInput.value = '#f9fafb';
            } else {
                titleFontFamilyInput.value = 'Arial, sans-serif';
                titleFontSizeInput.value = 24;
                bodyFontFamilyInput.value = 'Arial, sans-serif';
                bodyFontSizeInput.value = 16;
                titleColorInput.value = '#1a73e8';
                bodyColorInput.value = '#374151';
                primaryColorInput.value = '#1a73e8';
                accentColorInput.value = '#ff8c00';
                buttonColorInput.value = '#ff8c00';
                backgroundColorInput.value = '#ffffff';
            }

            updateStyleField('title_font_family', titleFontFamilyInput.value);
            updateStyleField('title_font_size', parseInt(titleFontSizeInput.value, 10) || 22);
            updateStyleField('body_font_family', bodyFontFamilyInput.value);
            updateStyleField('body_font_size', parseInt(bodyFontSizeInput.value, 10) || 16);
            updateStyleField('title_color', titleColorInput.value);
            updateStyleField('body_color', bodyColorInput.value);
            updateStyleField('primary_color', primaryColorInput.value);
            updateStyleField('accent_color', accentColorInput.value);
            updateStyleField('button_color', buttonColorInput.value);
            updateStyleField('background_color', backgroundColorInput.value);
        });

        addStepButton.addEventListener('click', function () {
            updateConfigState(function (nextConfig) {
                nextConfig.steps = nextConfig.steps || [];
                nextConfig.steps.push({
                    title: 'Nuevo paso',
                    fields: [
                        {
                            id: 'new_field_1',
                            label: 'Nuevo campo',
                            type: 'select',
                            options: [{ label: 'Opción 1', price: 0 }],
                            price: 0,
                        },
                    ],
                });
            });
        });

        initTabs(container);

        function render() {
            stepsContainer.innerHTML = '';
            (config.steps || []).forEach(function (step, stepIndex) {
                stepsContainer.appendChild(buildStep(step, stepIndex, updateConfigState));
            });
            renderValidationMessage(container, validateConfig(config));
        }

        render();
        updatePreviewStyle();
    }

    document.addEventListener('DOMContentLoaded', function () {
        var editor = document.getElementById('simulatepress-config-editor');
        var textarea = document.getElementById('simulatepress_calculator_json');

        if (!editor || !textarea) {
            return;
        }

        var config = parseConfig(textarea);
        renderEditor(editor, config, textarea);

        var form = textarea.closest('form');
        if (form) {
            form.addEventListener('submit', function (event) {
                var errors = validateConfig(config);
                serializeConfig(config, textarea);

                if (errors.length > 0) {
                    event.preventDefault();
                    renderValidationMessage(editor, errors);
                    alert('Por favor corrige los errores del simulador antes de guardar.');
                }
            });
        }
    });
})();
