// JavaScript principal para el Terminal de Transporte
document.addEventListener('DOMContentLoaded', function() {
    
    // Configurar fecha mínima en formularios
    const fechaInputs = document.querySelectorAll('input[type="date"]');
    const today = new Date().toISOString().split('T')[0];
    fechaInputs.forEach(input => {
        input.setAttribute('min', today);
    });

    // Navegación activa
    setActiveNavigation();

    // Validación de formularios
    setupFormValidation();

    // Animaciones de scroll
    setupScrollAnimations();

    // Funcionalidad de búsqueda de rutas
    setupRouteSearch();

    // Funcionalidad de reserva
    setupBookingSystem();
});

// Establecer navegación activa
function setActiveNavigation() {
    const currentPage = window.location.pathname.split('/').pop();
    const navLinks = document.querySelectorAll('.nav-links a');
    
    navLinks.forEach(link => {
        link.classList.remove('active');
        const linkPage = link.getAttribute('href').split('/').pop();
        
        if (linkPage === currentPage || (currentPage === '' && linkPage === 'index.html')) {
            link.classList.add('active');
        }
    });
}

// Configurar validación de formularios
function setupFormValidation() {
    const forms = document.querySelectorAll('form');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (validateForm(form)) {
                // Procesar formulario
                processForm(form);
            }
        });
    });
}

// Validar formulario
function validateForm(form) {
    let isValid = true;
    const requiredFields = form.querySelectorAll('[required]');
    
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            showFieldError(field, 'Este campo es obligatorio');
            isValid = false;
        } else {
            clearFieldError(field);
        }
    });

    // Validaciones específicas
    const emailFields = form.querySelectorAll('input[type="email"]');
    emailFields.forEach(field => {
        if (field.value && !isValidEmail(field.value)) {
            showFieldError(field, 'Por favor ingresa un email válido');
            isValid = false;
        }
    });

    return isValid;
}

// Mostrar error en campo
function showFieldError(field, message) {
    clearFieldError(field);
    
    const errorDiv = document.createElement('div');
    errorDiv.className = 'field-error';
    errorDiv.style.color = '#dc3545';
    errorDiv.style.fontSize = '14px';
    errorDiv.style.marginTop = '5px';
    errorDiv.textContent = message;
    
    field.parentNode.appendChild(errorDiv);
    field.style.borderColor = '#dc3545';
}

// Limpiar error en campo
function clearFieldError(field) {
    const existingError = field.parentNode.querySelector('.field-error');
    if (existingError) {
        existingError.remove();
    }
    field.style.borderColor = '#ddd';
}

// Validar email
function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

// Procesar formulario
function processForm(form) {
    const formData = new FormData(form);
    const formType = form.dataset.type || 'general';
    
    // Mostrar mensaje de carga
    showAlert('Procesando...', 'info');
    
    // Simular procesamiento
    setTimeout(() => {
        switch(formType) {
            case 'booking':
                processBooking(formData);
                break;
            case 'contact':
                processContact(formData);
                break;
            case 'search':
                processSearch(formData);
                break;
            default:
                showAlert('Formulario enviado correctamente', 'success');
        }
    }, 1500);
}

// Procesar reserva
function processBooking(formData) {
    const origen = formData.get('origen');
    const destino = formData.get('destino');
    const fecha = formData.get('fecha');
    const metodoPago = formData.get('payment');
    
    if (origen && destino && fecha && metodoPago) {
        showAlert(`Reserva procesada: ${origen} → ${destino} para el ${fecha}`, 'success');
        
        // Redirigir o mostrar confirmación
        setTimeout(() => {
            showBookingConfirmation({
                origen,
                destino,
                fecha,
                metodoPago,
                codigo: generateBookingCode()
            });
        }, 2000);
    } else {
        showAlert('Por favor completa todos los campos', 'error');
    }
}

// Generar código de reserva
function generateBookingCode() {
    return 'AZ' + Math.random().toString(36).substr(2, 8).toUpperCase();
}

// Mostrar confirmación de reserva
function showBookingConfirmation(booking) {
    const modal = document.createElement('div');
    modal.className = 'booking-modal';
    modal.innerHTML = `
        <div class="modal-content">
            <div class="modal-header">
                <h2>¡Reserva Confirmada!</h2>
                <span class="close-modal">&times;</span>
            </div>
            <div class="modal-body">
                <p><strong>Código de reserva:</strong> ${booking.codigo}</p>
                <p><strong>Ruta:</strong> ${booking.origen} → ${booking.destino}</p>
                <p><strong>Fecha:</strong> ${booking.fecha}</p>
                <p><strong>Método de pago:</strong> ${booking.metodoPago}</p>
                <div class="alert alert-info">
                    <p>Guarda tu código de reserva. Lo necesitarás para cualquier consulta.</p>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn" onclick="closeModal()">Cerrar</button>
                <button class="btn cta-button" onclick="printTicket()">Imprimir</button>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    // Cerrar modal
    modal.querySelector('.close-modal').onclick = closeModal;
    modal.onclick = (e) => {
        if (e.target === modal) closeModal();
    };
}

// Cerrar modal
function closeModal() {
    const modal = document.querySelector('.booking-modal');
    if (modal) {
        modal.remove();
    }
}

// Imprimir ticket
function printTicket() {
    window.print();
}

// Configurar búsqueda de rutas
function setupRouteSearch() {
    const searchForm = document.querySelector('#route-search-form');
    if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
            e.preventDefault();
            performRouteSearch();
        });
    }
}

// Realizar búsqueda de rutas
function performRouteSearch() {
    const origen = document.querySelector('#search-origen')?.value;
    const destino = document.querySelector('#search-destino')?.value;
    const fecha = document.querySelector('#search-fecha')?.value;
    
    if (!origen || !destino) {
        showAlert('Por favor selecciona origen y destino', 'error');
        return;
    }
    
    // Mostrar resultados simulados
    displaySearchResults(origen, destino, fecha);
}

// Mostrar resultados de búsqueda
function displaySearchResults(origen, destino, fecha) {
    const resultsContainer = document.querySelector('#search-results');
    if (!resultsContainer) return;
    
    const mockResults = [
        {
            horario: '06:30 AM',
            vehiculo: 'Bus',
            disponibles: 15,
            precio: '$12,000',
            duracion: '2h 30min'
        },
        {
            horario: '09:00 AM',
            vehiculo: 'Buseta',
            disponibles: 8,
            precio: '$12,000',
            duracion: '2h 45min'
        },
        {
            horario: '01:30 PM',
            vehiculo: 'Bus',
            disponibles: 22,
            precio: '$12,000',
            duracion: '2h 30min'
        }
    ];
    
    resultsContainer.innerHTML = `
        <h3>Resultados para: ${origen} → ${destino}</h3>
        <div class="results-grid">
            ${mockResults.map(result => `
                <div class="result-card">
                    <div class="result-header">
                        <span class="horario">${result.horario}</span>
                        <span class="vehiculo">${result.vehiculo}</span>
                    </div>
                    <div class="result-info">
                        <p>Disponibles: <span class="disponibles">${result.disponibles} puestos</span></p>
                        <p>Duración: ${result.duracion}</p>
                        <p class="precio">${result.precio}</p>
                    </div>
                    <button class="btn cta-button" onclick="selectRoute('${result.horario}')">Seleccionar</button>
                </div>
            `).join('')}
        </div>
    `;
}

// Seleccionar ruta
function selectRoute(horario) {
    showAlert(`Ruta seleccionada: ${horario}`, 'success');
    // Redirigir a página de reserva
    setTimeout(() => {
        window.location.href = 'comprar.html';
    }, 1500);
}

// Configurar sistema de reservas
function setupBookingSystem() {
    // Actualizar precios según destino
    const destinoSelect = document.querySelector('#destino');
    if (destinoSelect) {
        destinoSelect.addEventListener('change', updatePrice);
    }
    
    // Validar disponibilidad
    const fechaInput = document.querySelector('input[type="date"]');
    if (fechaInput) {
        fechaInput.addEventListener('change', checkAvailability);
    }
}

// Actualizar precio
function updatePrice() {
    const destino = document.querySelector('#destino')?.value;
    const priceDisplay = document.querySelector('#price-display');
    
    const prices = {
        'briceno': '$7,000',
        'gachancipa': '$10,000',
        'tocancipa': '$9,500',
        'laplaya': '$10,500',
        'choconta': '$14,000',
        'villapinzon': '$16,000'
    };
    
    if (priceDisplay && prices[destino]) {
        priceDisplay.textContent = `Precio: ${prices[destino]}`;
        priceDisplay.style.display = 'block';
    }
}

// Verificar disponibilidad
function checkAvailability() {
    const fecha = document.querySelector('input[type="date"]')?.value;
    const availabilityDisplay = document.querySelector('#availability-display');
    
    if (fecha && availabilityDisplay) {
        // Simular verificación
        const isAvailable = Math.random() > 0.3; // 70% probabilidad
        
        if (isAvailable) {
            availabilityDisplay.innerHTML = `
                <div class="alert alert-success">
                    ✓ Disponibilidad confirmada para ${formatDate(fecha)}
                </div>
            `;
        } else {
            availabilityDisplay.innerHTML = `
                <div class="alert alert-error">
                    ✗ Fecha sin disponibilidad. Por favor selecciona otra fecha.
                </div>
            `;
        }
    }
}

// Formatear fecha
function formatDate(dateString) {
    const date = new Date(dateString);
    const options = { 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric',
        weekday: 'long'
    };
    return date.toLocaleDateString('es-ES', options);
}

// Configurar animaciones de scroll
function setupScrollAnimations() {
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -100px 0px'
    };
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate-in');
            }
        });
    }, observerOptions);
    
    // Observar elementos animables
    const animatableElements = document.querySelectorAll('.card, .logo-empresa, .contact-card');
    animatableElements.forEach(el => observer.observe(el));
}

// Mostrar alertas
function showAlert(message, type = 'info') {
    // Remover alerta anterior
    const existingAlert = document.querySelector('.floating-alert');
    if (existingAlert) {
        existingAlert.remove();
    }
    
    const alert = document.createElement('div');
    alert.className = `floating-alert alert alert-${type}`;
    alert.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 10000;
        min-width: 300px;
        max-width: 500px;
        animation: slideIn 0.3s ease-out;
    `;
    alert.textContent = message;
    
    document.body.appendChild(alert);
    
    // Auto-remover después de 5 segundos
    setTimeout(() => {
        alert.style.animation = 'slideOut 0.3s ease-out';
        setTimeout(() => alert.remove(), 300);
    }, 5000);
}

// Funciones de utilidad
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Función para manejar errores
function handleError(error, context = 'general') {
    console.error(`Error en ${context}:`, error);
    showAlert('Ha ocurrido un error. Por favor intenta nuevamente.', 'error');
}

// Agregar estilos CSS dinámicos
const dynamicStyles = `
    .booking-modal {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.7);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 10000;
    }
    
    .modal-content {
        background: white;
        border-radius: 15px;
        max-width: 500px;
        width: 90%;
        max-height: 80vh;
        overflow-y: auto;
        box-shadow: 0 10px 30px rgba(0,0,0,0.3);
    }
    
    .modal-header {
        background: #C41E3A;
        color: white;
        padding: 20px;
        border-radius: 15px 15px 0 0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .close-modal {
        font-size: 24px;
        cursor: pointer;
        line-height: 1;
    }
    
    .modal-body {
        padding: 20px;
    }
    
    .modal-footer {
        padding: 20px;
        border-top: 1px solid #ddd;
        display: flex;
        gap: 15px;
        justify-content: flex-end;
    }
    
    .result-card {
        background: white;
        border-radius: 10px;
        padding: 20px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        margin-bottom: 15px;
        transition: transform 0.3s ease;
    }
    
    .result-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 20px rgba(0,0,0,0.15);
    }
    
    .result-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
    }
    
    .horario {
        font-size: 20px;
        font-weight: bold;
        color: #C41E3A;
    }
    
    .vehiculo {
        background: #f8f9fa;
        padding: 5px 15px;
        border-radius: 20px;
        font-size: 14px;
        color: #666;
    }
    
    .disponibles {
        color: #28a745;
        font-weight: bold;
    }
    
    .animate-in {
        animation: fadeInUp 0.6s ease-out;
    }
    
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
`;

// Agregar estilos al documento
const styleSheet = document.createElement('style');
styleSheet.textContent = dynamicStyles;
document.head.appendChild(styleSheet);