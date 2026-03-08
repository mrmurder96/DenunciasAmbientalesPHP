<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Usuario - Sistema de Incidencias Ambientales</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
<?php
// Obtener tipos de usuario desde la base de datos
require_once __DIR__ . '/../utils/db.php';
$tiposUsuario = [
    ['value' => 'individual', 'label' => 'Persona Natural'],
    ['value' => 'institution', 'label' => 'Institución']
];
?>

    <style>
        :root {
            --color1: #427a35;
            --color2: #316428;
            --color3: #214e1b;
            --color4: #10370d;
            --color5: #002100;
            --color-accent: #5cb85c;
            --color-light: #f8f9fa;
            --color-white: #ffffff;
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f5f5f5;
            color: #333;
            line-height: 1.6;
        }

        .container {
            max-width: 900px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .header {
            background: linear-gradient(135deg, var(--color1), var(--color3));
            color: white;
            padding: 2rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            box-shadow: 0 10px 20px rgba(0, 33, 0, 0.2);
            text-align: center;
            position: relative;
            overflow: hidden;
            animation: fadeIn 0.8s ease;
        }

        .header::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path fill="rgba(255,255,255,0.05)" d="M0,0 L100,0 L100,100 L0,100 Z" /></svg>');
            background-size: cover;
        }

        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 1;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }

        .header p {
            font-size: 1.1rem;
            opacity: 0.9;
            position: relative;
            z-index: 1;
        }

        .form-container {
            background-color: var(--color-white);
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 5px 15px rgba(0, 33, 0, 0.1);
            margin-bottom: 2rem;
            animation: slideUp 0.6s ease;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--color3);
            transition: var(--transition);
        }

        .form-control {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 2px solid #ddd;
            border-radius: 6px;
            font-size: 1rem;
            transition: var(--transition);
        }

        .form-control:focus {
            border-color: var(--color2);
            outline: none;
            box-shadow: 0 0 0 3px rgba(66, 122, 53, 0.2);
        }

        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23333' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 0.75rem center;
            background-size: 16px 12px;
        }

        .profile-section {
            display: flex;
            gap: 1.5rem;
            flex-wrap: wrap;
            align-items: flex-start;
            margin-bottom: 2rem;
        }

        .profile-pic-container {
            flex: 0 0 120px;
        }

        .profile-pic-preview {
            width: 120px;
            height: 120px;
            border-radius: 6px;
            overflow: hidden;
            border: 2px solid #ddd;
            background-color: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }

        .profile-pic-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .profile-pic-preview i {
            font-size: 2rem;
            color: #aaa;
        }

        .profile-pic-btn {
            display: block;
            margin-top: 0.5rem;
            padding: 0.5rem 1rem;
            background-color: var(--color-light);
            border: 2px dashed #ccc;
            border-radius: 6px;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            font-size: 0.9rem;
        }

        .profile-pic-btn:hover {
            background-color: #e9ecef;
            border-color: var(--color2);
            color: var(--color2);
        }

        .profile-info {
            flex: 1;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        @media (max-width: 600px) {
            .profile-info {
                grid-template-columns: 1fr;
            }
        }

        .btn {
            display: inline-block;
            padding: 0.8rem 1.5rem;
            background-color: var(--color1);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-align: center;
        }

        .btn:hover {
            background-color: var(--color2);
            transform: translateY(-2px);
            box-shadow: 0 5px 10px rgba(0, 33, 0, 0.2);
        }

        .btn-block {
            display: block;
            width: 100%;
        }

        .btn-submit {
            background: linear-gradient(135deg, var(--color1), var(--color3));
            padding: 1rem;
            font-size: 1.1rem;
            margin-top: 1rem;
        }

        .btn-submit:hover {
            background: linear-gradient(135deg, var(--color2), var(--color4));
        }

        .error-message {
            color: #d9534f;
            font-size: 0.9rem;
            margin-top: 0.3rem;
            display: none;
        }

        .tour-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 33, 0, 0.7);
            z-index: 1000;
            display: none;
        }

        .tour-popup {
            position: absolute;
            background-color: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.3);
            max-width: 350px;
            z-index: 1001;
            animation: fadeIn 0.3s ease-out;
        }

        .tour-popup h3 {
            color: var(--color1);
            margin-bottom: 0.5rem;
        }

        .tour-popup p {
            margin-bottom: 1rem;
            color: #555;
        }

        .tour-actions {
            display: flex;
            justify-content: space-between;
        }

        .tour-btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            transition: var(--transition);
        }

        .tour-next {
            background-color: var(--color1);
            color: white;
        }

        .tour-next:hover {
            background-color: var(--color2);
        }

        .tour-skip {
            background-color: transparent;
            color: var(--color3);
        }

        .tour-skip:hover {
            color: var(--color1);
            text-decoration: underline;
        }

        .tour-dot {
            position: absolute;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background-color: var(--color-accent);
            z-index: 1001;
            animation: pulse 1.5s infinite;
            display: none;
        }

        .tour-progress {
            position: fixed;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            background-color: rgba(255, 255, 255, 0.9);
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            z-index: 1001;
            display: none;
        }

        .tour-start-btn {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background-color: var(--color1);
            color: white;
            border: none;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            font-size: 1.2rem;
            cursor: pointer;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.2);
            z-index: 999;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }

        .tour-start-btn:hover {
            background-color: var(--color2);
            transform: scale(1.1);
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(66, 122, 53, 0.7);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(66, 122, 53, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(66, 122, 53, 0);
            }
        }

        @media (max-width: 768px) {
            .header h1 {
                font-size: 2rem;
            }
            .profile-section {
                flex-direction: column;
            }
            .profile-pic-container {
                flex: 0 0 auto;
                margin: 0 auto;
            }
        }

        @media (max-width: 480px) {
            .header {
                padding: 1.5rem;
            }
            .form-container {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
<!-- Botón flotante para iniciar el tour -->
<button class="tour-start-btn" id="startTourBtn">
    <i class="fas fa-question"></i>
</button>

<!-- Overlay del tour -->
<div class="tour-overlay" id="tourOverlay"></div>

<!-- Punto indicador -->
<div class="tour-dot" id="tourDot"></div>

<!-- Popup del tour -->
<div class="tour-popup" id="tourPopup" style="display: none;">
    <h3 id="tourTitle">Bienvenido al Tour</h3>
    <p id="tourText">Te guiaremos a través del proceso de registro de usuario.</p>
    <div class="tour-actions">
        <button class="tour-btn tour-skip" id="skipTourBtn">Saltar Tour</button>
        <button class="tour-btn tour-next" id="nextTourBtn">Siguiente</button>
    </div>
</div>

<!-- Barra de progreso -->
<div class="tour-progress" id="tourProgress">
    Paso <span id="currentStep">1</span> de <span id="totalSteps">7</span>
</div>

<div class="container">
    <header class="header pulse">
        <h1><i class="fas fa-leaf"></i> Registro de Usuario</h1>
        <p>Crea tu cuenta para reportar incidencias ambientales</p>
    </header>

    <div class="form-container">
        <form id="registerForm">
            <div class="form-group">
                <label for="userType">Tipo de Usuario</label>
                <select id="userType" class="form-control" required>
                    <option value="" disabled selected>Seleccione un tipo</option>
                    <?php foreach ($tiposUsuario as $tipo): ?>
                        <option value="<?php echo htmlspecialchars($tipo['value']); ?>"><?php echo htmlspecialchars($tipo['label']); ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="error-message" id="userTypeError">Por favor, selecciona un tipo de usuario.</div>
            </div>

            <div class="profile-section">
                <div class="profile-pic-container">
                    <div class="profile-pic-preview" id="profilePicPreview">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="profile-pic-btn" id="profilePicBtn">Subir Foto</div>
                    <input type="file" id="profilePicInput" accept="image/*" style="display: none;">
                </div>
                <div class="profile-info">
                    <div class="form-group">
                        <label for="idNumber">Cédula o RUC</label>
                        <input type="text" id="idNumber" class="form-control" placeholder="Ingrese su cédula o RUC" required>
                        <div class="error-message" id="idNumberError">El número debe tener entre 10 y 13 dígitos.</div>
                    </div>
                    <div class="form-group" id="nameField">
                        <label for="fullName">Nombres y Apellidos Completos</label>
                        <input type="text" id="fullName" class="form-control" placeholder="Ingrese sus nombres y apellidos" required>
                        <div class="error-message" id="fullNameError">Por favor, ingresa un nombre válido.</div>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="email">Correo Electrónico</label>
                <input type="email" id="email" class="form-control" placeholder="Ingrese su correo electrónico" required>
                <div class="error-message" id="emailError">Por favor, ingresa un correo electrónico válido.</div>
            </div>

            <div class="form-group">
                <label for="address">Dirección</label>
                <textarea id="address" class="form-control" rows="3" placeholder="Ingrese su dirección completa" required></textarea>
                <div class="error-message" id="addressError">Por favor, ingresa una dirección válida.</div>
            </div>

            <div class="form-group">
                <label for="phone">Teléfono (Opcional)</label>
                <input type="tel" id="phone" class="form-control" placeholder="Ingrese su número de teléfono">
            </div>

            <button type="submit" class="btn btn-submit btn-block">
                <i class="fas fa-user-plus"></i> Registrarse
            </button>
        </form>
        <p style="margin-top: 1rem; text-align: center;">
            ¿Ya tienes una cuenta? <a href="login.html" style="color: var(--color1);">Inicia sesión</a>
        </p>
    </div>
</div>

<script>
    // Tour Steps
    const tourSteps = [
        {
            title: "Bienvenido al Registro",
            text: "Aquí podrás crear tu cuenta para reportar incidencias ambientales.",
            element: ".header",
            position: "bottom",
            offsetX: 0,
            offsetY: 20
        },
        {
            title: "Tipo de Usuario",
            text: "Selecciona si eres una persona natural o representas a una institución.",
            element: "#userType",
            position: "right",
            offsetX: 10,
            offsetY: 0
        },
        {
            title: "Foto de Perfil",
            text: "Sube una foto para personalizar tu cuenta (opcional).",
            element: ".profile-pic-container",
            position: "left",
            offsetX: -10,
            offsetY: 0
        },
        {
            title: "Cédula o RUC",
            text: "Ingresa tu número de cédula (persona natural) o RUC (institución).",
            element: "#idNumber",
            position: "right",
            offsetX: 10,
            offsetY: 0
        },
        {
            title: "Nombre Completo",
            text: "Proporciona tu nombre completo o el nombre del encargado/institución.",
            element: "#nameField",
            position: "left",
            offsetX: -10,
            offsetY: 0
        },
        {
            title: "Correo Electrónico",
            text: "Ingresa un correo válido para recibir notificaciones.",
            element: "#email",
            position: "right",
            offsetX: 10,
            offsetY: 0
        },
        {
            title: "Dirección",
            text: "Especifica tu dirección completa para facilitar la ubicación.",
            element: "#address",
            position: "left",
            offsetX: -10,
            offsetY: 0
        },
        {
            title: "Finalizar Registro",
            text: "Haz clic aquí para completar tu registro. ¡Bienvenido al sistema!",
            element: ".btn-submit",
            position: "top",
            offsetX: 0,
            offsetY: -20
        }
    ];

    // Variables del tour
    let currentTourStep = 0;
    const tourOverlay = document.getElementById('tourOverlay');
    const tourPopup = document.getElementById('tourPopup');
    const tourDot = document.getElementById('tourDot');
    const tourTitle = document.getElementById('tourTitle');
    const tourText = document.getElementById('tourText');
    const nextTourBtn = document.getElementById('nextTourBtn');
    const skipTourBtn = document.getElementById('skipTourBtn');
    const tourProgress = document.getElementById('tourProgress');
    const currentStepSpan = document.getElementById('currentStep');
    const totalStepsSpan = document.getElementById('totalSteps');
    const startTourBtn = document.getElementById('startTourBtn');

    // Iniciar tour
    function startTour() {
        currentTourStep = 0;
        tourOverlay.style.display = 'block';
        tourPopup.style.display = 'block';
        tourProgress.style.display = 'block';
        totalStepsSpan.textContent = tourSteps.length;
        showTourStep(currentTourStep);
    }

    // Mostrar paso del tour
    function showTourStep(stepIndex) {
        const step = tourSteps[stepIndex];
        const element = document.querySelector(step.element);

        if (!element) {
            nextTourStep();
            return;
        }

        currentStepSpan.textContent = stepIndex + 1;
        tourTitle.textContent = step.title;
        tourText.textContent = step.text;

        // Obtener la posición del elemento en la ventana
        const rect = element.getBoundingClientRect();
        const popup = tourPopup;
        const scrollX = window.scrollX || window.pageXOffset;
        const scrollY = window.scrollY || window.pageYOffset;

        // Ajustar la posición del punto indicador al centro del elemento
        tourDot.style.display = 'block';
        tourDot.style.left = `${rect.left + scrollX + rect.width / 2 - 10}px`;
        tourDot.style.top = `${rect.top + scrollY + rect.height / 2 - 10}px`;

        // Posicionar el popup según la posición especificada
        let top, left;
        switch(step.position) {
            case 'top':
                top = rect.top + scrollY - popup.offsetHeight - step.offsetY;
                left = rect.left + scrollX + rect.width / 2 - popup.offsetWidth / 2 + step.offsetX;
                break;
            case 'bottom':
                top = rect.bottom + scrollY + step.offsetY;
                left = rect.left + scrollX + rect.width / 2 - popup.offsetWidth / 2 + step.offsetX;
                break;
            case 'left':
                top = rect.top + scrollY + rect.height / 2 - popup.offsetHeight / 2 + step.offsetY;
                left = rect.left + scrollX - popup.offsetWidth - step.offsetX;
                break;
            case 'right':
                top = rect.top + scrollY + rect.height / 2 - popup.offsetHeight / 2 + step.offsetY;
                left = rect.right + scrollX + step.offsetX;
                break;
        }

        // Asegurarse de que el popup no se salga de la pantalla
        const popupRect = popup.getBoundingClientRect();
        const minMargin = 20;

        if (left + popupRect.width > window.innerWidth + scrollX - minMargin) {
            left = window.innerWidth + scrollX - popupRect.width - minMargin;
        }
        if (left < scrollX + minMargin) {
            left = scrollX + minMargin;
        }
        if (top + popupRect.height > window.innerHeight + scrollY - minMargin) {
            top = window.innerHeight + scrollY - popupRect.height - minMargin;
        }
        if (top < scrollY + minMargin) {
            top = scrollY + minMargin;
        }

        popup.style.top = `${top}px`;
        popup.style.left = `${left}px`;
    }

    // Siguiente paso del tour
    function nextTourStep() {
        currentTourStep++;

        if (currentTourStep >= tourSteps.length) {
            endTour();
            return;
        }

        showTourStep(currentTourStep);
    }

    // Finalizar tour
    function endTour() {
        tourOverlay.style.display = 'none';
        tourPopup.style.display = 'none';
        tourDot.style.display = 'none';
        tourProgress.style.display = 'none';
    }

    // Event Listeners
    startTourBtn.addEventListener('click', startTour);
    nextTourBtn.addEventListener('click', nextTourStep);
    skipTourBtn.addEventListener('click', endTour);
    tourOverlay.addEventListener('click', endTour);

    // Iniciar tour automáticamente si es la primera visita
    document.addEventListener('DOMContentLoaded', function() {
        const tourCompleted = localStorage.getItem('registerTourCompleted');

        if (!tourCompleted) {
            setTimeout(startTour, 1000);
        }
    });

    // Marcar tour como completado al saltar o finalizar
    skipTourBtn.addEventListener('click', function() {
        localStorage.setItem('registerTourCompleted', 'true');
    });

    nextTourBtn.addEventListener('click', function() {
        if (currentTourStep === tourSteps.length - 1) {
            localStorage.setItem('registerTourCompleted', 'true');
        }
    });

    // Actualizar el tour al cambiar el tamaño de la ventana
    window.addEventListener('resize', function() {
        if (tourPopup.style.display === 'block') {
            showTourStep(currentTourStep);
        }
    });

    // Actualizar el tour al hacer scroll
    window.addEventListener('scroll', function() {
        if (tourPopup.style.display === 'block') {
            showTourStep(currentTourStep);
        }
    });

    document.addEventListener('DOMContentLoaded', function() {
        const userTypeSelect = document.getElementById('userType');
        const nameField = document.getElementById('nameField');
        const fullNameInput = document.getElementById('fullName');
        const profilePicBtn = document.getElementById('profilePicBtn');
        const profilePicInput = document.getElementById('profilePicInput');
        const profilePicPreview = document.getElementById('profilePicPreview');
        const registerForm = document.getElementById('registerForm');
        const idNumberInput = document.getElementById('idNumber');
        const emailInput = document.getElementById('email');
        const addressInput = document.getElementById('address');

        // Cambiar etiqueta del campo de nombre según el tipo de usuario
        userTypeSelect.addEventListener('change', function() {
            if (this.value === 'institution') {
                nameField.querySelector('label').textContent = 'Nombre del Encargado o Institución';
                fullNameInput.placeholder = 'Ingrese el nombre del encargado o de la institución';
            } else {
                nameField.querySelector('label').textContent = 'Nombres y Apellidos Completos';
                fullNameInput.placeholder = 'Ingrese sus nombres y apellidos';
            }
        });

        // Manejo de la carga de la foto de perfil
        profilePicBtn.addEventListener('click', function() {
            profilePicInput.click();
        });

        profilePicInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file && file.type.match('image.*')) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.alt = 'Foto de perfil';
                    profilePicPreview.innerHTML = '';
                    profilePicPreview.appendChild(img);
                }
                reader.readAsDataURL(file);
            } else {
                profilePicPreview.innerHTML = '<i class="fas fa-user"></i>';
                showToast('Por favor, selecciona una imagen válida.', 'error');
                profilePicInput.value = '';
            }
        });

        // Validaciones en tiempo real
        idNumberInput.addEventListener('input', function() {
            const error = document.getElementById('idNumberError');
            if (!/^\d{0,13}$/.test(this.value)) {
                error.style.display = 'block';
                error.textContent = 'Solo se permiten dígitos (máx. 13).';
            } else {
                error.style.display = 'none';
            }
        });

        fullNameInput.addEventListener('input', function() {
            const error = document.getElementById('fullNameError');
            if (this.value.trim().length < 2) {
                error.style.display = 'block';
            } else {
                error.style.display = 'none';
            }
        });

        emailInput.addEventListener('input', function() {
            const error = document.getElementById('emailError');
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.value)) {
                error.style.display = 'block';
            } else {
                error.style.display = 'none';
            }
        });

        addressInput.addEventListener('input', function() {
            const error = document.getElementById('addressError');
            if (this.value.trim().length < 5) {
                error.style.display = 'block';
            } else {
                error.style.display = 'none';
            }
        });

        // Manejo del formulario de registro
        registerForm.addEventListener('submit', function(e) {
            e.preventDefault();

            const userType = userTypeSelect.value;
            const idNumber = idNumberInput.value;
            const fullName = fullNameInput.value;
            const email = emailInput.value;
            const address = addressInput.value;
            const phone = document.getElementById('phone').value;
            const profilePic = profilePicInput.files[0];

            // Validaciones
            let isValid = true;

            if (!userType) {
                document.getElementById('userTypeError').style.display = 'block';
                isValid = false;
            }
            if (!/^\d{10,13}$/.test(idNumber)) {
                document.getElementById('idNumberError').style.display = 'block';
                isValid = false;
            }
            if (fullName.trim().length < 2) {
                document.getElementById('fullNameError').style.display = 'block';
                isValid = false;
            }
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                document.getElementById('emailError').style.display = 'block';
                isValid = false;
            }
            if (address.trim().length < 5) {
                document.getElementById('addressError').style.display = 'block';
                isValid = false;
            }

            if (!isValid) return;

            // Simulación de registro
            const userData = {
                userType,
                idNumber,
                fullName,
                email,
                address,
                phone,
                profilePic: profilePic ? URL.createObjectURL(profilePic) : null
            };

            console.log('Usuario registrado:', userData);

            // Mostrar mensaje de éxito
            const submitBtn = document.querySelector('.btn-submit');
            submitBtn.innerHTML = '<i class="fas fa-check"></i> ¡Registro exitoso!';
            submitBtn.style.backgroundColor = '#5cb85c';
            submitBtn.disabled = true;

            setTimeout(() => {
                submitBtn.innerHTML = '<i class="fas fa-user-plus"></i> Registrarse';
                submitBtn.style.backgroundColor = '';
                submitBtn.disabled = false;
                registerForm.reset();
                profilePicPreview.innerHTML = '<i class="fas fa-user"></i>';
                profilePicInput.value = '';
                window.location.href = 'index.html';
            }, 2000);
        });
    });
</script>
</body>
</html>