// Lógica para el editor de plantillas visuales (Versión 4.0 - Precisión de Escala y Rotación)
$(document).ready(function() {
    const raffleSelector = $('#raffle-selector');
    const editorArea = $('#editor-area');
    const previewContainer = $('#preview-container');
    const previewImage = $('#preview-image');
    const templateForm = $('#template-form');
    const toolbox = $('#fields-toolbox');
    const fineTuningPanel = $('#fine-tuning-panel');
    let selectedField = null;

    raffleSelector.on('change', function() {
        const raffleId = $(this).val();
        if (!raffleId) {
            editorArea.hide();
            return;
        }
        $('#raffle_id_hidden').val(raffleId);
        editorArea.show();
        previewContainer.find('.draggable-field').remove();
        fineTuningPanel.hide();

        $.get('../ajax.php', { action: 'get_template_config', raffle_id: raffleId }, function(response) {
            toolbox.empty();
            toolbox.append('<div class="list-group-item" data-field="client_name">Nombre Cliente</div>');
            toolbox.append('<div class="list-group-item" data-field="numbers">Tus Números</div>');

            if (response.success && response.data) {
                const config = response.data;
                const timestamp = new Date().getTime();
                
                if (config.template_image_path) {
                    previewImage.attr('src', `../${config.template_image_path}?t=${timestamp}`).show();
                    previewContainer.css('background-image', `url(../${config.template_image_path}?t=${timestamp})`);
                } else {
                     previewImage.attr('src', '').hide();
                     previewContainer.css('background-image', 'none');
                }
                
                $('#numbers_per_line').val(config.numbers_per_line || 5);
                
                if (config.field_positions) {
                    try {
                        const positions = JSON.parse(config.field_positions);
                        if (Array.isArray(positions)) {
                            positions.forEach(pos => createDraggableField(pos.field, pos.label, pos.x, pos.y, pos.options));
                        }
                    } catch(e) { console.error("Error parsing field_positions: ", e); }
                }
                
                if(config.raffle_custom_fields) {
                    try {
                        const customFields = JSON.parse(config.raffle_custom_fields);
                        if (Array.isArray(customFields)) {
                            customFields.forEach(cf => toolbox.append(`<div class="list-group-item" data-field="${cf.name}">${cf.label}</div>`));
                        }
                    } catch(e) { console.error("Error parsing custom_fields: ", e); }
                }
            } else {
                previewImage.attr('src', '').hide();
                previewContainer.css('background-image', 'none');
                $('#numbers_per_line').val(5);
                
                $.get('../ajax.php', { action: 'get_raffle_details', raffle_id: raffleId }, function(raffleRes) {
                    if (raffleRes.success && raffleRes.raffle.custom_fields) {
                        try {
                            const customFields = JSON.parse(raffleRes.raffle.custom_fields);
                            if (Array.isArray(customFields)) {
                                customFields.forEach(cf => toolbox.append(`<div class="list-group-item" data-field="${cf.name}">${cf.label}</div>`));
                            }
                        } catch (e) { console.error("Error parsing custom_fields on fallback: ", e); }
                    }
                });
            }
            makeToolboxDraggable();
        });
    });
    
    function makeToolboxDraggable() {
        $('#fields-toolbox .list-group-item').draggable({ helper: 'clone', revert: 'invalid' });
    }

    $('#template_image').on('change', function(event) {
        if (event.target.files && event.target.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                previewImage.attr('src', e.target.result).show();
                previewContainer.css('background-image', `url(${e.target.result})`);
            }
            reader.readAsDataURL(event.target.files[0]);
        }
    });

    previewContainer.droppable({
        accept: '#fields-toolbox .list-group-item',
        drop: function(event, ui) {
            const fieldKey = ui.draggable.data('field');
            if (previewContainer.find(`[data-key="${fieldKey}"]`).length > 0) return;
            const fieldLabel = ui.draggable.text();
            const containerPos = $(this).offset();
            const x = ui.offset.left - containerPos.left;
            const y = ui.offset.top - containerPos.top;
            createDraggableField(fieldKey, fieldLabel, x, y);
        }
    });

    function createDraggableField(key, label, x, y, options = {}) {
        const fieldId = `field-${key.replace(/\s+/g, '-')}`;
        const rotation = options.rotation || 0;
        const $field = $(`<div class="draggable-field" id="${fieldId}" data-key="${key}" data-label="${label}">${label}: [Ejemplo]</div>`);
        
        // Usar un atributo personalizado para la rotación
        $field.attr('data-rotation', rotation);
        
        $field.css({ 
            top: y + 'px', 
            left: x + 'px', 
            color: options.color || '#000000', 
            'font-size': (options.fontSize || 20) + 'px', 
            transform: `rotate(${rotation}deg)` 
        });
        
        previewContainer.append($field);
        $field.draggable({ 
            containment: 'parent', 
            stop: function() { updateFineTuningPanel($(this)); } 
        }).on('click', function(e) { 
            e.stopPropagation(); 
            selectField($(this)); 
        });
        
        //console.log(`Campo creado: ${key}, Rotación inicial: ${rotation}`);
    }

    function selectField($field) {
        if (selectedField) selectedField.removeClass('ui-selected');
        selectedField = $field;
        selectedField.addClass('ui-selected');
        updateFineTuningPanel(selectedField);
        fineTuningPanel.show();
    }
    
    function updateFineTuningPanel($field) {
        const pos = $field.position();
        
        // Obtener la rotación del atributo data-rotation directamente
        const rotation = parseFloat($field.attr('data-rotation')) || 0;
        //console.log(`Actualizando panel - Rotación: ${rotation}`);
        
        $('#editing-field-label').text($field.data('label'));
        $('#field-color').val(rgbToHex($field.css('color')));
        $('#field-size').val(parseInt($field.css('font-size')));
        $('#field-rotation').val(rotation);
        $('#field-x').val(Math.round(pos.left));
        $('#field-y').val(Math.round(pos.top));
    }

    fineTuningPanel.on('input change', 'input', function() {
        if (!selectedField) return;
        const type = $(this).attr('id');
        const value = $(this).val();
        
        switch(type) {
            case 'field-color': 
                selectedField.css('color', value); 
                break;
            case 'field-size': 
                selectedField.css('font-size', value + 'px'); 
                break;
            case 'field-rotation':
                const rotationValue = parseFloat(value) || 0;
               // console.log(`Cambiando rotación a: ${rotationValue}`);
                selectedField.css('transform', `rotate(${rotationValue}deg)`);
                selectedField.attr('data-rotation', rotationValue); // Actualizar el atributo directamente
                break;
            case 'field-x': 
                selectedField.css('left', value + 'px'); 
                break;
            case 'field-y': 
                selectedField.css('top', value + 'px'); 
                break;
        }
    });

    $('#remove-field-btn').on('click', function() { 
        if(selectedField && confirm('¿Estás seguro?')) { 
            selectedField.remove(); 
            fineTuningPanel.hide(); 
            selectedField = null; 
        } 
    });
    
    $(document).on('click', function(e) { 
        if (!$(e.target).closest('.draggable-field, #fine-tuning-panel').length) { 
            if (selectedField) { 
                selectedField.removeClass('ui-selected'); 
                selectedField = null; 
                fineTuningPanel.hide(); 
            } 
        } 
    });
    
    templateForm.on('submit', function(e) {
        e.preventDefault();
        
        // SOLUCIÓN ROBUSTA: Usar getBoundingClientRect() para medición precisa
        const containerRect = previewContainer[0].getBoundingClientRect();
        const containerWidth = Math.round(containerRect.width);
        
       // console.log('Ancho del contenedor medido:', containerWidth);
        
        const fieldPositions = [];
        $('.draggable-field').each(function() {
            const pos = $(this).position();
            
            // Obtener la rotación del atributo directamente
            const rotation = parseFloat($(this).attr('data-rotation')) || 0;
           // console.log(`Campo: ${$(this).data('key')}, Rotación: ${rotation}`);
            
            fieldPositions.push({ 
                field: $(this).data('key'), 
                label: $(this).data('label'), 
                x: Math.round(pos.left), 
                y: Math.round(pos.top), 
                options: { 
                    fontSize: parseInt($(this).css('font-size')), 
                    color: rgbToHex($(this).css('color')), 
                    rotation: rotation
                } 
            });
        });
        
        const formData = new FormData(this);
        formData.append('action', 'save_template_config');
        formData.append('field_positions', JSON.stringify(fieldPositions));
        
        // ¡DATO CLAVE! Enviamos el ancho del CONTENEDOR visible con medición precisa
        formData.append('preview_width', containerWidth);

        $.ajax({ 
            url: '../ajax.php', 
            type: 'POST', 
            data: formData, 
            processData: false, 
            contentType: false, 
            success: function(response) { 
                alert(response.message); 
                if(response.success) raffleSelector.trigger('change'); 
            }, 
            error: function() { 
                alert('Error al guardar la plantilla.'); 
            } 
        });
    });

    function rgbToHex(rgb) { 
        if (!rgb || rgb.indexOf('rgb') === -1) return rgb; 
        rgb = rgb.match(/^rgb\((\d+),\s*(\d+),\s*(\d+)\)$/); 
        return "#" + 
            ("0" + parseInt(rgb[1],10).toString(16)).slice(-2) + 
            ("0" + parseInt(rgb[2],10).toString(16)).slice(-2) + 
            ("0" + parseInt(rgb[3],10).toString(16)).slice(-2); 
    }
});