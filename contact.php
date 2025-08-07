<?php
// Configuración de headers para CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

// Manejar preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Verificar que sea una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit();
}

// Configuración del email
$to = 'contacto@artesil.cl';
$subject_prefix = 'Consulta desde Web - ARTESIL Impresiones';

// Función para limpiar datos de entrada
function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Función para validar email
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

try {
    // Obtener y limpiar datos del formulario
    $nombre = isset($_POST['nombre']) ? clean_input($_POST['nombre']) : '';
    $email = isset($_POST['email']) ? clean_input($_POST['email']) : '';
    $telefono = isset($_POST['telefono']) ? clean_input($_POST['telefono']) : '';
    $servicio = isset($_POST['servicio']) ? clean_input($_POST['servicio']) : '';
    $mensaje = isset($_POST['mensaje']) ? clean_input($_POST['mensaje']) : '';
    
    // Validaciones
    $errors = [];
    
    if (empty($nombre)) {
        $errors[] = 'El nombre es requerido';
    }
    
    if (empty($email)) {
        $errors[] = 'El email es requerido';
    } elseif (!validate_email($email)) {
        $errors[] = 'El email no es válido';
    }
    
    if (empty($servicio)) {
        $errors[] = 'Debe seleccionar un servicio';
    }
    
    if (empty($mensaje)) {
        $errors[] = 'El mensaje es requerido';
    }
    
    // Si hay errores, retornar error
    if (!empty($errors)) {
        echo json_encode([
            'success' => false, 
            'message' => 'Errores de validación',
            'errors' => $errors
        ]);
        exit();
    }
    
    // Mapear servicios a nombres legibles
    $servicios_map = [
        'chapitas' => 'Chapitas Personalizadas',
        'dtf-textil' => 'DTF Textil',
        'impresion-laser' => 'Impresión Láser',
        'impresion-pvc' => 'Impresión Tela PVC',
        'llaveros' => 'Llaveros Acrílicos',
        'magneticos' => 'Magnéticos',
        'pendones' => 'Pendones Colgantes',
        'pendon-roller' => 'Pendón Roller',
        'poleras' => 'Poleras y Polerones',
        'stickers' => 'Stickers Troquelados',
        'tazas' => 'Tazas Personalizadas',
        'gigantografias' => 'Gigantografías DTF',
        'otro' => 'Otro servicio'
    ];
    
    $servicio_nombre = isset($servicios_map[$servicio]) ? $servicios_map[$servicio] : $servicio;
    
    // Crear el asunto del email
    $subject = $subject_prefix . ' - ' . $servicio_nombre;
    
    // Crear el cuerpo del email en HTML
    $email_body = "
    <!DOCTYPE html>
    <html lang='es'>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #e91e63, #3f51b5); color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
            .content { background: #f9f9f9; padding: 20px; border-radius: 0 0 8px 8px; }
            .field { margin-bottom: 15px; }
            .label { font-weight: bold; color: #e91e63; }
            .value { margin-top: 5px; padding: 10px; background: white; border-radius: 4px; border-left: 4px solid #e91e63; }
            .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Nueva Consulta - ARTESIL Impresiones</h2>
                <p>Recibida desde el sitio web</p>
            </div>
            <div class='content'>
                <div class='field'>
                    <div class='label'>Nombre:</div>
                    <div class='value'>{$nombre}</div>
                </div>
                
                <div class='field'>
                    <div class='label'>Email:</div>
                    <div class='value'>{$email}</div>
                </div>
                
                <div class='field'>
                    <div class='label'>Teléfono:</div>
                    <div class='value'>" . (!empty($telefono) ? $telefono : 'No proporcionado') . "</div>
                </div>
                
                <div class='field'>
                    <div class='label'>Servicio de Interés:</div>
                    <div class='value'>{$servicio_nombre}</div>
                </div>
                
                <div class='field'>
                    <div class='label'>Mensaje:</div>
                    <div class='value'>" . nl2br($mensaje) . "</div>
                </div>
                
                <div class='field'>
                    <div class='label'>Fecha y Hora:</div>
                    <div class='value'>" . date('d/m/Y H:i:s') . "</div>
                </div>
            </div>
            <div class='footer'>
                <p>Este mensaje fue enviado desde el formulario de contacto de www.artesil.cl</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    // Headers del email
    $headers = [
        'MIME-Version: 1.0',
        'Content-type: text/html; charset=utf-8',
        'From: ' . $email . ' <noreply@artesil.cl>',
        'Reply-To: ' . $email,
        'X-Mailer: PHP/' . phpversion(),
        'X-Priority: 3',
        'X-MSMail-Priority: Normal'
    ];
    
    // Intentar enviar el email
    $mail_sent = mail($to, $subject, $email_body, implode("\r\n", $headers));
    
    if ($mail_sent) {
        // Email enviado exitosamente
        echo json_encode([
            'success' => true,
            'message' => 'Mensaje enviado correctamente. Te contactaremos pronto.'
        ]);
        
        // Log opcional (comentado por seguridad)
        // error_log("Email enviado a $to desde $email - Servicio: $servicio_nombre");
        
    } else {
        // Error al enviar email
        echo json_encode([
            'success' => false,
            'message' => 'Error al enviar el mensaje. Por favor, intenta nuevamente o contáctanos directamente.'
        ]);
        
        // Log del error
        error_log("Error al enviar email desde formulario de contacto - Destinatario: $to, Remitente: $email");
    }
    
} catch (Exception $e) {
    // Error general
    echo json_encode([
        'success' => false,
        'message' => 'Error interno del servidor. Por favor, intenta nuevamente.'
    ]);
    
    // Log del error
    error_log("Error en contact.php: " . $e->getMessage());
}
?>

