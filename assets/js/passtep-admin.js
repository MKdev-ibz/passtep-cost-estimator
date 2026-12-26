(function ($) {
    'use strict';

    var __ = wp.i18n.__;
    var sprintf = wp.i18n.sprintf;

    var FIELD_TYPE_LABELS = {
        select: __('Dropdown', 'passtep-cost-estimator'),
        checkbox: __('Checkbox', 'passtep-cost-estimator'),
        number: __('Number', 'passtep-cost-estimator'),
    };

    var DEFAULT_STYLES = {
        title_font_family: "'Inter', sans-serif",
        title_font_size: 28,
        title_font_weight: '700',
        title_align: 'left',
        body_font_family: "'Inter', sans-serif",
        body_font_size: 16,
        title_color: '#1a73e8',
        body_color: '#374151',
        primary_color: '#1a73e8',
        accent_color: '#ff8c00',
        background_color: '#ffffff',
        button_color: '#1a73e8',
        button_text_color: '#ffffff',
        button_hover_color: '#1557b0',
        button_radius: 12,
        container_radius: 18,
        container_padding: 32,
        container_max_width: 780,
        container_shadow: 'soft',
        container_border_color: '#e5e7eb',
        container_border_width: 0,
        container_border_style: 'solid',
        field_background_color: '#ffffff',
        field_border_color: '#d1d5db',
        field_text_color: '#111827',
        field_radius: 12,
    };

    var SHADOW_MAP = {
        none: 'none',
        soft: '0 8px 24px rgba(15, 23, 42, 0.06)',
        medium: '0 20px 55px rgba(15, 23, 42, 0.10)',
        strong: '0 30px 80px rgba(15, 23, 42, 0.18)',
    };

    var PRESETS = {
        default: {
            title_font_family: "'Inter', sans-serif", title_font_size: 28, title_font_weight: '700', title_align: 'left',
            body_font_family: "'Inter', sans-serif", body_font_size: 16,
            title_color: '#1a73e8', body_color: '#374151', primary_color: '#1a73e8', accent_color: '#ff8c00', background_color: '#ffffff',
            button_color: '#1a73e8', button_text_color: '#ffffff', button_hover_color: '#1557b0', button_radius: 12,
            container_radius: 18, container_padding: 32, container_max_width: 780, container_shadow: 'soft',
            container_border_color: '#e5e7eb', container_border_width: 0, container_border_style: 'solid',
            field_background_color: '#ffffff', field_border_color: '#d1d5db', field_text_color: '#111827', field_radius: 12,
        },
        modern: {
            title_font_family: "'Poppins', sans-serif", title_font_size: 32, title_font_weight: '700', title_align: 'left',
            body_font_family: "'Inter', sans-serif", body_font_size: 16,
            title_color: '#0f172a', body_color: '#475569', primary_color: '#2563eb', accent_color: '#38bdf8', background_color: '#ffffff',
            button_color: '#2563eb', button_text_color: '#ffffff', button_hover_color: '#1d4ed8', button_radius: 16,
            container_radius: 24, container_padding: 40, container_max_width: 820, container_shadow: 'medium',
            container_border_color: '#e2e8f0', container_border_width: 0, container_border_style: 'solid',
            field_background_color: '#f8fafc', field_border_color: '#e2e8f0', field_text_color: '#0f172a', field_radius: 16,
        },
        minimal: {
            title_font_family: 'Helvetica, sans-serif', title_font_size: 24, title_font_weight: '500', title_align: 'left',
            body_font_family: 'Helvetica, sans-serif', body_font_size: 15,
            title_color: '#111827', body_color: '#4b5563', primary_color: '#111827', accent_color: '#6b7280', background_color: '#ffffff',
            button_color: '#111827', button_text_color: '#ffffff', button_hover_color: '#374151', button_radius: 0,
            container_radius: 0, container_padding: 24, container_max_width: 720, container_shadow: 'none',
            container_border_color: '#111827', container_border_width: 1, container_border_style: 'solid',
            field_background_color: '#ffffff', field_border_color: '#e5e7eb', field_text_color: '#111827', field_radius: 0,
        },
        corporate: {
            title_font_family: 'Georgia, serif', title_font_size: 30, title_font_weight: '700', title_align: 'left',
            body_font_family: "'Inter', sans-serif", body_font_size: 16,
            title_color: '#0b3d91', body_color: '#334155', primary_color: '#0b3d91', accent_color: '#c4791a', background_color: '#f8f9fb',
            button_color: '#0b3d91', button_text_color: '#ffffff', button_hover_color: '#082c69', button_radius: 6,
            container_radius: 6, container_padding: 36, container_max_width: 820, container_shadow: 'soft',
            container_border_color: '#c8d3e0', container_border_width: 1, container_border_style: 'solid',
            field_background_color: '#ffffff', field_border_color: '#c8d3e0', field_text_color: '#0b3d91', field_radius: 6,
        },
        vibrant: {
            title_font_family: "'Poppins', sans-serif", title_font_size: 34, title_font_weight: '800', title_align: 'center',
            body_font_family: "'Inter', sans-serif", body_font_size: 16,
            title_color: '#7c3aed', body_color: '#1f2937', primary_color: '#ec4899', accent_color: '#f59e0b', background_color: '#fff8fb',
            button_color: '#ec4899', button_text_color: '#ffffff', button_hover_color: '#db2777', button_radius: 999,
            container_radius: 28, container_padding: 40, container_max_width: 800, container_shadow: 'strong',
            container_border_color: '#fbcfe8', container_border_width: 0, container_border_style: 'solid',
            field_background_color: '#ffffff', field_border_color: '#fbcfe8', field_text_color: '#1f2937', field_radius: 20,
        },
        dark: {
            title_font_family: "'Inter', sans-serif", title_font_size: 30, title_font_weight: '700', title_align: 'left',
            body_font_family: "'Inter', sans-serif", body_font_size: 16,
            title_color: '#ffffff', body_color: '#cbd5e1', primary_color: '#22d3ee', accent_color: '#f472b6', background_color: '#0f172a',
            button_color: '#22d3ee', button_text_color: '#0f172a', button_hover_color: '#06b6d4', button_radius: 12,
            container_radius: 18, container_padding: 32, container_max_width: 820, container_shadow: 'medium',
            container_border_color: '#334155', container_border_width: 1, container_border_style: 'solid',
            field_background_color: '#1e293b', field_border_color: '#334155', field_text_color: '#f1f5f9', field_radius: 12,
        },
    };

    // Map style key → dom id.
    var STYLE_INPUTS = {
        title_font_family:      '#passtep-title-font-family',
        title_font_size:        '#passtep-title-font-size',
        title_font_weight:      '#passtep-title-font-weight',
        title_align:            '#passtep-title-align',
        body_font_family:       '#passtep-font-family',
        body_font_size:         '#passtep-font-size',
        title_color:            '#passtep-title-color',
        body_color:             '#passtep-body-color',
        primary_color:          '#passtep-primary-color',
        accent_color:           '#passtep-accent-color',
        background_color:       '#passtep-background-color',
        button_color:           '#passtep-button-color',
        button_text_color:      '#passtep-button-text-color',
        button_hover_color:     '#passtep-button-hover-color',
        button_radius:          '#passtep-button-radius',
        container_radius:       '#passtep-container-radius',
        container_padding:      '#passtep-container-padding',
        container_max_width:    '#passtep-container-max-width',
        container_shadow:       '#passtep-container-shadow',
        container_border_color: '#passtep-container-border-color',
        container_border_width: '#passtep-container-border-width',
        container_border_style: '#passtep-container-border-style',
        field_background_color: '#passtep-field-background-color',
        field_border_color:     '#passtep-field-border-color',
        field_text_color:       '#passtep-field-text-color',
        field_radius:           '#passtep-field-radius',
    };

    var INT_KEYS = ['title_font_size', 'body_font_size', 'button_radius', 'container_radius', 'container_padding', 'container_max_width', 'container_border_width', 'field_radius'];
    var COLOR_KEYS = ['title_color', 'body_color', 'primary_color', 'accent_color', 'background_color', 'button_color', 'button_text_color', 'button_hover_color', 'container_border_color', 'field_background_color', 'field_border_color', 'field_text_color'];

    function parseConfig(textarea) {
        try {
            return JSON.parse(textarea.value);
        } catch (e) {
            return {
                title: '',
                description: '',
                styles: $.extend({}, DEFAULT_STYLES),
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
            errors.push(__('The title cannot be empty.', 'passtep-cost-estimator'));
        }

        (config.steps || []).forEach(function (step, stepIndex) {
            if (!step.title) {
                errors.push(sprintf(/* translators: %d: step number. */ __('Step %d must have a title.', 'passtep-cost-estimator'), stepIndex + 1));
            }

            (step.fields || []).forEach(function (field, fieldIndex) {
                if (!field.id) {
                    errors.push(sprintf(/* translators: 1: field number, 2: step number. */ __('Field %1$d in step %2$d must have a key.', 'passtep-cost-estimator'), fieldIndex + 1, stepIndex + 1));
                }

                if (ids[field.id]) {
                    errors.push(sprintf(/* translators: %s: field key. */ __('The key "%s" is used more than once. Use unique keys.', 'passtep-cost-estimator'), field.id));
                }
                ids[field.id] = true;

                if (!field.label) {
                    errors.push(sprintf(/* translators: %s: field key. */ __('The field "%s" must have a label.', 'passtep-cost-estimator'), field.id));
                }

                if (field.type === 'select' && (!Array.isArray(field.options) || field.options.length === 0)) {
                    errors.push(sprintf(/* translators: %s: field key. */ __('The field "%s" must have at least one option.', 'passtep-cost-estimator'), field.id));
                }
            });
        });

        return errors;
    }

    function renderValidationMessage(container, errors) {
        var existing = container.querySelector('.passtep-admin-error');
        if (existing) {
            existing.remove();
        }

        if (!errors || errors.length === 0) {
            return;
        }

        var errorBox = document.createElement('div');
        errorBox.className = 'passtep-admin-error';
        var list = document.createElement('ul');
        errors.forEach(function (message) {
            var item = document.createElement('li');
            item.textContent = message;
            list.appendChild(item);
        });
        errorBox.appendChild(list);
        container.insertBefore(errorBox, container.firstChild);
    }

    function createInput(labelText, value, type) {
        type = type || 'text';
        var row = document.createElement('div');
        row.className = 'passtep-admin-field-row';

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
        input.className = 'passtep-admin-control';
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
        optionRow.className = 'passtep-admin-sub-field';

        var labelInput = document.createElement('input');
        labelInput.type = 'text';
        labelInput.placeholder = __('Option label', 'passtep-cost-estimator');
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
        priceInput.placeholder = __('Price', 'passtep-cost-estimator');
        priceInput.value = option.price !== undefined ? option.price : 0;
        priceInput.addEventListener('input', function () {
            updateConfig(function (config) {
                config.steps[stepIndex].fields[fieldIndex].options[optionIndex].price = parseFloat(priceInput.value) || 0;
            });
        });

        var removeButton = createButton(__('Remove option', 'passtep-cost-estimator'), 'passtep-admin-remove-button');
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
        fieldCard.className = 'passtep-admin-card';

        var fieldHeader = document.createElement('div');
        fieldHeader.className = 'passtep-admin-card-header';

        var title = document.createElement('strong');
        title.textContent = sprintf(/* translators: %d: field number. */ __('Field %d', 'passtep-cost-estimator'), fieldIndex + 1);
        fieldHeader.appendChild(title);

        var removeField = createButton(__('Remove field', 'passtep-cost-estimator'), 'passtep-admin-remove-button');
        removeField.addEventListener('click', function () {
            updateConfig(function (config) {
                config.steps[stepIndex].fields.splice(fieldIndex, 1);
            });
        });
        fieldHeader.appendChild(removeField);
        fieldCard.appendChild(fieldHeader);

        var idInput = createInput(__('Field key', 'passtep-cost-estimator'), field.id || '');
        idInput.input.placeholder = __('e.g. service_type', 'passtep-cost-estimator');
        idInput.input.addEventListener('input', function () {
            updateConfig(function (config) {
                config.steps[stepIndex].fields[fieldIndex].id = idInput.input.value;
            });
        });
        fieldCard.appendChild(idInput.row);

        var labelInput = createInput(__('Label', 'passtep-cost-estimator'), field.label || '');
        labelInput.input.addEventListener('input', function () {
            updateConfig(function (config) {
                config.steps[stepIndex].fields[fieldIndex].label = labelInput.input.value;
            });
        });
        fieldCard.appendChild(labelInput.row);

        var typeRow = createInput(__('Field type', 'passtep-cost-estimator'), field.type || 'select');
        var typeSelect = document.createElement('select');
        typeSelect.className = 'passtep-admin-control';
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
                if (typeSelect.value === 'select' && !Array.isArray(config.steps[stepIndex].fields[fieldIndex].options)) {
                    config.steps[stepIndex].fields[fieldIndex].options = [
                        { label: __('Option 1', 'passtep-cost-estimator'), price: 0 },
                    ];
                }
                if (typeSelect.value !== 'select') {
                    delete config.steps[stepIndex].fields[fieldIndex].options;
                }
            });
        });
        typeRow.row.querySelector('input').replaceWith(typeSelect);
        fieldCard.appendChild(typeRow.row);

        var priceRow = createInput(__('Price', 'passtep-cost-estimator'), field.price !== undefined ? field.price : 0, 'number');
        priceRow.input.min = '0';
        priceRow.input.step = '0.01';
        priceRow.input.addEventListener('input', function () {
            updateConfig(function (config) {
                config.steps[stepIndex].fields[fieldIndex].price = parseFloat(priceRow.input.value) || 0;
            });
        });
        fieldCard.appendChild(priceRow.row);

        var optionsContainer = document.createElement('div');
        optionsContainer.className = 'passtep-admin-options';

        if (field.type === 'select') {
            var optionsTitle = document.createElement('div');
            optionsTitle.className = 'passtep-admin-subtitle';
            optionsTitle.textContent = __('Dropdown options', 'passtep-cost-estimator');
            optionsContainer.appendChild(optionsTitle);

            (field.options || []).forEach(function (option, optionIndex) {
                optionsContainer.appendChild(buildOptionField(option, stepIndex, fieldIndex, optionIndex, updateConfig));
            });

            var addOption = createButton(__('Add option', 'passtep-cost-estimator'), 'passtep-admin-add-button');
            addOption.addEventListener('click', function () {
                updateConfig(function (config) {
                    config.steps[stepIndex].fields[fieldIndex].options = config.steps[stepIndex].fields[fieldIndex].options || [];
                    config.steps[stepIndex].fields[fieldIndex].options.push({ label: __('New option', 'passtep-cost-estimator'), price: 0 });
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
        stepCard.className = 'passtep-admin-card';

        var stepHeader = document.createElement('div');
        stepHeader.className = 'passtep-admin-card-header';

        var title = document.createElement('strong');
        title.textContent = sprintf(/* translators: %d: step number. */ __('Step %d', 'passtep-cost-estimator'), stepIndex + 1);
        stepHeader.appendChild(title);

        var removeStep = createButton(__('Remove step', 'passtep-cost-estimator'), 'passtep-admin-remove-button');
        removeStep.addEventListener('click', function () {
            updateConfig(function (config) {
                config.steps.splice(stepIndex, 1);
            });
        });
        stepHeader.appendChild(removeStep);
        stepCard.appendChild(stepHeader);

        var titleRow = createInput(__('Step title', 'passtep-cost-estimator'), step.title || '');
        titleRow.input.addEventListener('input', function () {
            updateConfig(function (config) {
                config.steps[stepIndex].title = titleRow.input.value;
            });
        });
        stepCard.appendChild(titleRow.row);

        var fieldsContainer = document.createElement('div');
        fieldsContainer.className = 'passtep-admin-fields';
        (step.fields || []).forEach(function (field, fieldIndex) {
            fieldsContainer.appendChild(buildField(field, stepIndex, fieldIndex, updateConfig));
        });

        var addField = createButton(__('Add field', 'passtep-cost-estimator'), 'passtep-admin-add-button');
        addField.addEventListener('click', function () {
            updateConfig(function (config) {
                config.steps[stepIndex].fields = config.steps[stepIndex].fields || [];
                config.steps[stepIndex].fields.push({
                    id: 'new_field_' + (config.steps[stepIndex].fields.length + 1),
                    label: __('New field', 'passtep-cost-estimator'),
                    type: 'select',
                    options: [{ label: __('Option 1', 'passtep-cost-estimator'), price: 0 }],
                    price: 0,
                });
            });
        });

        stepCard.appendChild(fieldsContainer);
        stepCard.appendChild(addField);

        return stepCard;
    }

    function initTabs(editor) {
        var tabs = editor.querySelectorAll('.passtep-admin-tab');
        var panels = editor.querySelectorAll('.passtep-admin-panel');

        tabs.forEach(function (tab) {
            tab.addEventListener('click', function (event) {
                event.preventDefault();
                var target = tab.getAttribute('data-panel');
                tabs.forEach(function (item) {
                    item.classList.toggle('passtep-admin-tab-active', item === tab);
                });
                panels.forEach(function (panel) {
                    panel.classList.toggle('passtep-admin-panel-active', panel.getAttribute('data-panel') === target);
                });
            });
        });
    }

    // Muestra en la vista previa el título y la descripción reales del simulador.
    // Si están vacíos, deja los textos de ejemplo que trae la plantilla.
    function syncPreviewTexts(previewBox, config) {
        if (!previewBox) return;
        [['.passtep-preview-title', config.title], ['.passtep-preview-text', config.description]].forEach(function (pair) {
            var node = previewBox.querySelector(pair[0]);
            if (!node) return;
            if (node.dataset.passtepDefault === undefined) node.dataset.passtepDefault = node.textContent;
            var text = typeof pair[1] === 'string' ? pair[1].trim() : '';
            node.textContent = text || node.dataset.passtepDefault;
        });
    }

    function applyPreviewStyles(previewBox, styles) {
        if (!previewBox) return;

        var s = $.extend({}, DEFAULT_STYLES, styles || {});
        previewBox.style.fontFamily = s.body_font_family;
        previewBox.style.fontSize = s.body_font_size + 'px';
        previewBox.style.backgroundColor = s.background_color;
        previewBox.style.color = s.body_color;
        previewBox.style.padding = s.container_padding + 'px';
        previewBox.style.borderRadius = s.container_radius + 'px';
        previewBox.style.boxShadow = SHADOW_MAP[s.container_shadow] || SHADOW_MAP.soft;
        var borderWidth = parseInt(s.container_border_width, 10);
        if (isNaN(borderWidth) || borderWidth <= 0 || s.container_border_style === 'none') {
            previewBox.style.border = '1px solid ' + hexWithAlpha(s.body_color, 0.08);
        } else {
            previewBox.style.border = borderWidth + 'px ' + s.container_border_style + ' ' + s.container_border_color;
        }

        var previewTitle = previewBox.querySelector('.passtep-preview-title');
        var previewText = previewBox.querySelector('.passtep-preview-text');
        var previewButton = previewBox.querySelector('.passtep-preview-button');
        var previewField = previewBox.querySelector('.passtep-preview-field');
        var previewFieldLabel = previewBox.querySelector('.passtep-preview-field-label');

        if (previewTitle) {
            previewTitle.style.fontFamily = s.title_font_family;
            previewTitle.style.fontSize = s.title_font_size + 'px';
            previewTitle.style.fontWeight = s.title_font_weight;
            previewTitle.style.color = s.title_color;
            previewTitle.style.textAlign = s.title_align;
            previewTitle.style.display = 'block';
            // Mismo interlineado que en la web: sin él, los títulos grandes de dos líneas se montaban.
            previewTitle.style.lineHeight = '1.15';
        }
        if (previewText) {
            previewText.style.color = s.body_color;
            previewText.style.textAlign = s.title_align;
        }
        if (previewFieldLabel) {
            previewFieldLabel.style.color = s.body_color;
            previewFieldLabel.style.fontWeight = '600';
            previewFieldLabel.style.display = 'block';
            previewFieldLabel.style.marginBottom = '0.4rem';
        }
        if (previewField) {
            previewField.style.background = s.field_background_color;
            previewField.style.border = '1px solid ' + s.field_border_color;
            previewField.style.borderRadius = s.field_radius + 'px';
            previewField.style.padding = '0.75rem 1rem';
            previewField.style.color = s.field_text_color;
        }
        if (previewButton) {
            previewButton.style.background = s.button_color;
            previewButton.style.borderColor = s.button_color;
            previewButton.style.color = s.button_text_color;
            previewButton.style.borderRadius = s.button_radius + 'px';
            previewButton.style.padding = '0.75rem 1.4rem';
            previewButton.style.border = 'none';
            previewButton.style.cursor = 'pointer';
            previewButton.style.fontWeight = '600';
            previewButton.onmouseenter = function () { previewButton.style.background = s.button_hover_color; };
            previewButton.onmouseleave = function () { previewButton.style.background = s.button_color; };
        }
    }

    // Small helper to build rgba() from a hex color when a translucent border is needed.
    function hexWithAlpha(hex, alpha) {
        if (typeof hex !== 'string' || hex.charAt(0) !== '#') return 'rgba(15,23,42,' + alpha + ')';
        var h = hex.replace('#', '');
        if (h.length === 3) h = h.split('').map(function (c) { return c + c; }).join('');
        var r = parseInt(h.substring(0, 2), 16);
        var g = parseInt(h.substring(2, 4), 16);
        var b = parseInt(h.substring(4, 6), 16);
        return 'rgba(' + r + ',' + g + ',' + b + ',' + alpha + ')';
    }

    function renderEditor(container, config, textarea) {
        var titleInput = container.querySelector('#passtep-title');
        var descriptionInput = container.querySelector('#passtep-description');
        var currencyInput = container.querySelector('#passtep-currency');
        var stepsContainer = container.querySelector('#passtep-steps');
        var addStepButton = container.querySelector('#passtep-add-step');
        var stylePreset = container.querySelector('#passtep-style-preset');
        var applyPresetButton = container.querySelector('#passtep-apply-preset');
        var previewBox = container.querySelector('.passtep-admin-preview-box');

        config.styles = $.extend({}, DEFAULT_STYLES, config.styles || {});

        function updateConfigState(updater) {
            updater(config);
            serializeConfig(config, textarea);
            render();
        }

        function updateStyleField(key, value) {
            config.styles = config.styles || {};
            if (INT_KEYS.indexOf(key) !== -1) {
                value = parseInt(value, 10);
                if (isNaN(value)) value = DEFAULT_STYLES[key];
            }
            config.styles[key] = value;
            serializeConfig(config, textarea);
            applyPreviewStyles(previewBox, config.styles);
        }

        // Init all non-color inputs from config.styles.
        Object.keys(STYLE_INPUTS).forEach(function (key) {
            if (COLOR_KEYS.indexOf(key) !== -1) return;
            var el = container.querySelector(STYLE_INPUTS[key]);
            if (!el) return;
            el.value = config.styles[key] !== undefined ? config.styles[key] : DEFAULT_STYLES[key];

            var eventName = (el.tagName === 'SELECT') ? 'change' : 'input';
            el.addEventListener(eventName, function () {
                updateStyleField(key, el.value);
            });
        });

        // Init wp-color-picker on all color fields, wire live change → preview.
        COLOR_KEYS.forEach(function (key) {
            var selector = STYLE_INPUTS[key];
            var $el = $(selector);
            if (!$el.length) return;
            $el.val(config.styles[key] || DEFAULT_STYLES[key]);
            $el.wpColorPicker({
                defaultColor: config.styles[key] || DEFAULT_STYLES[key],
                change: function (event, ui) {
                    updateStyleField(key, ui.color.toString());

                    // UX: picking a border color while width is 0 renders nothing.
                    // Auto-bump the width so the user actually sees the change.
                    if (key === 'container_border_color' && (parseInt(config.styles.container_border_width, 10) || 0) === 0) {
                        var widthInput = container.querySelector(STYLE_INPUTS.container_border_width);
                        if (widthInput) {
                            widthInput.value = 1;
                            updateStyleField('container_border_width', 1);
                        }
                    }
                },
                clear: function () {
                    updateStyleField(key, DEFAULT_STYLES[key]);
                },
            });
        });

        titleInput.value = config.title || '';
        descriptionInput.value = config.description || '';
        if (currencyInput) {
            currencyInput.value = config.currency || 'EUR';
            currencyInput.addEventListener('change', function () {
                updateConfigState(function (nextConfig) {
                    nextConfig.currency = currencyInput.value;
                });
            });
        }

        var breakdownInput = container.querySelector('#passtep-show-breakdown');
        if (breakdownInput) {
            breakdownInput.checked = !!config.show_breakdown;
            breakdownInput.addEventListener('change', function () {
                config.show_breakdown = breakdownInput.checked;
                serializeConfig(config, textarea);
            });
        }

        [['cta_url', '#passtep-cta-url'], ['cta_text', '#passtep-cta-text']].forEach(function (pair) {
            var input = container.querySelector(pair[1]);
            if (!input) return;
            input.value = config[pair[0]] || '';
            input.addEventListener('input', function () {
                config[pair[0]] = input.value;
                serializeConfig(config, textarea);
            });
        });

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

        applyPresetButton.addEventListener('click', function () {
            var presetKey = stylePreset.value || 'default';
            var preset = PRESETS[presetKey] || PRESETS.default;

            // Push every style value into config.styles.
            Object.keys(preset).forEach(function (key) {
                config.styles[key] = preset[key];
            });

            // Sync inputs. Colors go through wp-color-picker API (which updates the swatch),
            // everything else via .value.
            Object.keys(STYLE_INPUTS).forEach(function (key) {
                var $el = $(STYLE_INPUTS[key]);
                if (!$el.length) return;
                if (COLOR_KEYS.indexOf(key) !== -1) {
                    $el.wpColorPicker('color', preset[key]);
                } else {
                    $el.val(preset[key]);
                }
            });

            serializeConfig(config, textarea);
            applyPreviewStyles(previewBox, config.styles);
        });

        addStepButton.addEventListener('click', function () {
            updateConfigState(function (nextConfig) {
                nextConfig.steps = nextConfig.steps || [];
                nextConfig.steps.push({
                    title: __('New step', 'passtep-cost-estimator'),
                    fields: [
                        {
                            id: 'new_field_1',
                            label: __('New field', 'passtep-cost-estimator'),
                            type: 'select',
                            options: [{ label: __('Option 1', 'passtep-cost-estimator'), price: 0 }],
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
            syncPreviewTexts(previewBox, config);
        }

        render();
        applyPreviewStyles(previewBox, config.styles);
    }

    $(function () {
        var editor = document.getElementById('passtep-config-editor');
        var textarea = document.getElementById('passtep_calculator_json');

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
                    alert(__('Please fix the calculator errors before saving.', 'passtep-cost-estimator'));
                }
            });
        }
    });
})(jQuery);
