<?php
require_once 'auth.php';
require_once '../config/database.php';

$raffles = $pdo->query("SELECT id, name FROM raffles ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editor de Plantillas Visuales</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
    <style>
        #editor-area { display: none; }
        #preview-container { 
            position: relative; 
            border: 2px dashed #ccc; 
            min-height: 400px; 
            background-size: contain; 
            background-repeat: no-repeat;
            background-position: center; 
            overflow: hidden;
        }
        #preview-image { 
            max-width: 100%; 
            display: block; 
            opacity: 0; /* La imagen real se oculta, usamos el background para verla */
            pointer-events: none; /* Evita que la imagen interfiera con el arrastre */
        }
        .draggable-field { 
            position: absolute; 
            cursor: move; 
            background-color: rgba(255, 255, 0, 0.7); 
            border: 1px solid #333; 
            padding: 5px; 
            font-size: 14px; 
            white-space: nowrap;
            border-radius: 3px;
        }
        .draggable-field.ui-draggable-dragging, .draggable-field.ui-selected { 
            border: 2px solid #0d6efd;
            z-index: 10;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="raffles.php">Panel de Admin</a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link" href="raffles.php">Mis Rifas</a></li>
                    <li class="nav-item"><a class="nav-link" href="vendors.php">Vendedores</a></li>
                    <li class="nav-item"><a class="nav-link active" href="template_editor.php">Editor de Plantillas</a></li>
                </ul>
            </div>
        </div>
    </nav>
    
    <div class="container mt-4">
        <h3>Editor de Plantillas Visuales</h3>
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="mb-3">
                    <label for="raffle-selector" class="form-label">1. Selecciona una Rifa para configurar su plantilla:</label>
                    <select id="raffle-selector" class="form-select">
                        <option value="">-- Elige una rifa --</option>
                        <?php foreach ($raffles as $raffle): ?>
                            <option value="<?= $raffle['id'] ?>"><?= htmlspecialchars($raffle['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="editor-area" style="display: none;">
                    <hr>
                    <form id="template-form" enctype="multipart/form-data">
                        <input type="hidden" id="raffle_id_hidden" name="raffle_id">
                        
                        <h5>2. Sube los Archivos</h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="template_image" class="form-label">Imagen de Plantilla (JPG/PNG)</label>
                                <input type="file" class="form-control" name="template_image" id="template_image" accept="image/jpeg, image/png">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="font_file" class="form-label">Archivo de Fuente (.ttf)</label>
                                <input type="file" class="form-control" name="font_file" id="font_file" accept=".ttf">
                            </div>
                        </div>

                        <h5>3. Arrastra y ajusta los campos sobre la imagen</h5>
                        <p class="text-muted">Arrastra un campo y suéltalo sobre la imagen. Luego, haz clic sobre él para ver el panel de "Ajuste Fino".</p>
                        
                        <div class="row">
                            <div class="col-lg-3 col-md-4">
                                <h6>Caja de Herramientas</h6>
                                <div id="fields-toolbox" class="list-group mb-3"></div>
                                <h6>Ajuste Fino (<span id="editing-field-label" class="text-primary">ninguno</span>)</h6>
                                <div id="fine-tuning-panel" class="p-3 border rounded bg-light" style="display: none;">
                                    <div class="mb-2"><label class="form-label">Color:</label><input type="color" id="field-color" class="form-control form-control-color"></div>
                                    <div class="mb-2"><label class="form-label">Tamaño (px):</label><input type="number" id="field-size" class="form-control"></div>
                                    <div class="mb-2"><label class="form-label">Rotación (°):</label><input type="number" id="field-rotation" class="form-control" step="1" min="-360" max="360"></div>
                                    <div class="mb-2"><label class="form-label">X:</label><input type="number" id="field-x" class="form-control"></div>
                                    <div class="mb-2"><label class="form-label">Y:</label><input type="number" id="field-y" class="form-control"></div>
                                    <button type="button" id="remove-field-btn" class="btn btn-sm btn-danger mt-2">Eliminar Campo</button>
                                </div>
                            </div>
                            <div class="col-lg-9 col-md-8">
                                <h6>Previsualización</h6>
                                <div id="preview-container"><img id="preview-image" src="" alt="Sube una imagen para previsualizar"></div>
                            </div>
                        </div>
                        
                        <hr class="mt-4">
                        <h5>4. Configuración Adicional</h5>
                        <div class="row">
                            <div class="col-md-4">
                                <label for="numbers_per_line" class="form-label">Números por línea</label>
                                <input type="number" class="form-control" id="numbers_per_line" name="numbers_per_line" value="5" min="1">
                                <div class="form-text">¿Cuántos boletos mostrar por cada línea?</div>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary mt-4"><i class="fa-solid fa-save me-2"></i>Guardar Plantilla</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
    <script src="../assets/js/admin_template_editor.js"></script> 
</body>
</html>