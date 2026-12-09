/**
 * ============================================================================
 * CONTROLADOR JAVASCRIPT OPENPAY (AI-TI)
 * ============================================================================
 * Maneja tokenización segura, huella digital antifraude, bloqueo estricto de
 * letras en campos numéricos y sanitización contra inyecciones frontend.
 */

document.addEventListener('DOMContentLoaded', () => {
    initOpenPay();
    initNumericFieldsRestriction();
    initCardInputsFormatting();
    initTarjetaPayment();
    initSpeiPayment();
    initCopyButtons();
    initTextFieldsSanitization();
});

/**
 * 1. Inicialización de la librería de Openpay
 */
function initOpenPay() {
    if (typeof OpenPay === 'undefined') {
        console.error('La librería OpenPay no se cargó correctamente.');
        return;
    }

    if (typeof OPENPAY_CONFIG === 'undefined') {
        console.error('Configuración OPENPAY_CONFIG no definida.');
        return;
    }

    OpenPay.setId(OPENPAY_CONFIG.merchant_id);
    OpenPay.setApiKey(OPENPAY_CONFIG.public_key);
    OpenPay.setSandboxMode(OPENPAY_CONFIG.sandbox_mode);

    try {
        OpenPay.deviceData.setup("formTarjeta", "device_session_id");
        console.log('OpenPay Antifraude activo.');
    } catch (e) {
        console.warn('Antifraude OpenPay aviso:', e);
    }
}

/**
 * 2. Bloqueo estricto de letras y caracteres no numéricos en campos numéricos
 */
function initNumericFieldsRestriction() {
    // Campos puramente enteros: Solo dígitos 0-9
    const integerInputs = [
        document.getElementById('card_number'),
        document.getElementById('cvv2'),
        document.getElementById('telefono'),
        document.getElementById('spei_telefono'),
        document.getElementById('card_expiry')
    ].filter(Boolean);

    integerInputs.forEach(input => {
        // Bloquear arrastre y soltado de texto arbitrario
        input.addEventListener('drop', (e) => {
            e.preventDefault();
        });

        // Bloquear letras y caracteres inválidos en keydown
        input.addEventListener('keydown', (e) => {
            // Teclas de control/navegación permitidas
            const allowedControlKeys = [
                'Backspace', 'Tab', 'Enter', 'Escape', 'Delete',
                'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown',
                'Home', 'End'
            ];
            if (allowedControlKeys.includes(e.key)) {
                return;
            }

            // Atajos con Ctrl / Cmd (Ctrl+A, Ctrl+C, Ctrl+V, Ctrl+X, Ctrl+Z)
            if (e.ctrlKey || e.metaKey) {
                return;
            }

            // Para vencimiento permitir '/'
            if (input.id === 'card_expiry' && (e.key === '/' || e.key === 'Divide')) {
                return;
            }

            // Para número de tarjeta permitir espacio si el usuario lo pulsa
            if (input.id === 'card_number' && e.key === ' ') {
                return;
            }

            // Permitir ÚNICAMENTE dígitos 0-9. Bloquea absolutamente letras (a-z, A-Z) y símbolos
            const isDigit = /^[0-9]$/.test(e.key);
            if (!isDigit) {
                e.preventDefault();
                e.stopPropagation();
            }
        });

        // Intercepción beforeinput para teclados virtuales / móviles
        input.addEventListener('beforeinput', (e) => {
            if (e.data) {
                if (input.id === 'card_expiry') {
                    if (/[^0-9\/ ]/.test(e.data)) {
                        e.preventDefault();
                    }
                } else if (input.id === 'card_number') {
                    if (/[^0-9 ]/.test(e.data)) {
                        e.preventDefault();
                    }
                } else {
                    if (/[^0-9]/.test(e.data)) {
                        e.preventDefault();
                    }
                }
            }
        });

        // Limpiar cualquier carácter no numérico si se inserta mediante teclado virtual o autocompletado
        input.addEventListener('input', (e) => {
            if (input.id === 'card_expiry') {
                e.target.value = e.target.value.replace(/[^0-9\/ ]/g, '');
            } else if (input.id === 'card_number') {
                e.target.value = e.target.value.replace(/[^0-9 ]/g, '');
            } else {
                e.target.value = e.target.value.replace(/[^0-9]/g, '');
            }
        });

        // Sanitizar rigurosamente en evento paste (copiar y pegar)
        input.addEventListener('paste', (e) => {
            e.preventDefault();
            const pastedText = (e.clipboardData || window.clipboardData).getData('text') || '';
            let cleanText = '';
            
            if (input.id === 'card_expiry') {
                cleanText = pastedText.replace(/[^0-9\/ ]/g, '');
            } else if (input.id === 'card_number') {
                cleanText = pastedText.replace(/[^0-9 ]/g, '');
            } else {
                cleanText = pastedText.replace(/[^0-9]/g, '');
            }
            
            const start = input.selectionStart;
            const end = input.selectionEnd;
            const currentVal = input.value;
            input.value = currentVal.substring(0, start) + cleanText + currentVal.substring(end);
            input.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });

    // Campo de Monto (solo números y máximo un punto decimal)
    const inputMonto = document.getElementById('input_monto');
    if (inputMonto) {
        inputMonto.addEventListener('drop', (e) => e.preventDefault());

        inputMonto.addEventListener('keydown', (e) => {
            const allowedControlKeys = [
                'Backspace', 'Tab', 'Enter', 'Escape', 'Delete',
                'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown',
                'Home', 'End'
            ];
            if (allowedControlKeys.includes(e.key)) return;
            if (e.ctrlKey || e.metaKey) return;

            // Permitir punto decimal solo si no hay otro ya en el campo
            if ((e.key === '.' || e.key === 'Decimal') && !inputMonto.value.includes('.')) {
                return;
            }

            // Solo dígitos 0-9 (bloquea letras como 'e', 'E', y cualquier otra)
            if (!/^[0-9]$/.test(e.key)) {
                e.preventDefault();
                e.stopPropagation();
            }
        });

        inputMonto.addEventListener('beforeinput', (e) => {
            if (e.data && /[^0-9.]/.test(e.data)) {
                e.preventDefault();
            }
        });

        inputMonto.addEventListener('input', (e) => {
            // Eliminar letras, símbolos y espacios
            let val = e.target.value.replace(/[^0-9.]/g, '');
            // Asegurar máximo un solo punto decimal
            const parts = val.split('.');
            if (parts.length > 2) {
                val = parts[0] + '.' + parts.slice(1).join('');
            }
            // Limitar a máximo 2 decimales
            if (parts.length === 2 && parts[1].length > 2) {
                val = parts[0] + '.' + parts[1].substring(0, 2);
            }
            e.target.value = val;
        });

        inputMonto.addEventListener('paste', (e) => {
            e.preventDefault();
            const pastedText = (e.clipboardData || window.clipboardData).getData('text') || '';
            let clean = pastedText.replace(/[^0-9.]/g, '');
            const parts = clean.split('.');
            if (parts.length > 2) {
                clean = parts[0] + '.' + parts.slice(1).join('');
            }
            inputMonto.value = clean;
            inputMonto.dispatchEvent(new Event('input', { bubbles: true }));
        });
    }
}

/**
 * 3. Sanitización de Campos de Texto (XSS / SSR / Inyección de Etiquetas)
 */
function initTextFieldsSanitization() {
    const textInputs = [
        document.getElementById('holder_name'),
        document.getElementById('nombre'),
        document.getElementById('apellido'),
        document.getElementById('spei_nombre'),
        document.getElementById('spei_apellido'),
        document.getElementById('input_concepto')
    ].filter(Boolean);

    textInputs.forEach(input => {
        // Eliminar caracteres peligrosos como <, >, ", ', `, \ en tiempo real
        input.addEventListener('input', (e) => {
            const sanitized = e.target.value.replace(/[<>"'`\\]/g, '');
            if (sanitized !== e.target.value) {
                e.target.value = sanitized;
            }
        });
    });
}

/**
 * 4. Formateo y Máscaras Interactivas para Tarjeta
 */
function initCardInputsFormatting() {
    const inputCardNumber = document.getElementById('card_number');
    const inputHolderName = document.getElementById('holder_name');
    const inputExpDate = document.getElementById('card_expiry');
    const inputCvv = document.getElementById('cvv2');

    const previewNumber = document.getElementById('previewCardNumber');
    const previewHolder = document.getElementById('previewCardHolder');
    const previewExpiry = document.getElementById('previewCardExpiry');
    const previewBrand = document.getElementById('previewCardBrand');

    if (!inputCardNumber) return;

    // Formato de número de tarjeta en bloques de 4
    inputCardNumber.addEventListener('input', (e) => {
        let value = e.target.value.replace(/\D/g, '');
        let brand = detectCardBrand(value);

        let maxLen = (brand === 'american_express') ? 15 : 16;
        value = value.substring(0, maxLen);

        let formatted = '';
        if (brand === 'american_express') {
            let p1 = value.substring(0, 4);
            let p2 = value.substring(4, 10);
            let p3 = value.substring(10, 15);
            formatted = [p1, p2, p3].filter(Boolean).join(' ');
        } else {
            formatted = value.match(/.{1,4}/g)?.join(' ') || value;
        }

        e.target.value = formatted;

        if (previewNumber) {
            previewNumber.textContent = formatted || '•••• •••• •••• ••••';
        }

        updateCardBrandIcon(brand, previewBrand);

        if (inputCvv) {
            inputCvv.maxLength = (brand === 'american_express') ? 4 : 3;
        }
    });

    // Formato de nombre del titular
    if (inputHolderName && previewHolder) {
        inputHolderName.addEventListener('input', (e) => {
            const val = e.target.value.trim().toUpperCase();
            previewHolder.textContent = val || 'NOMBRE DEL TITULAR';
        });
    }

    // Formato de fecha de expiración (MM / AA)
    if (inputExpDate && previewExpiry) {
        inputExpDate.addEventListener('input', (e) => {
            let val = e.target.value.replace(/\D/g, '').substring(0, 4);
            if (val.length >= 2) {
                let month = parseInt(val.substring(0, 2), 10);
                if (month > 12) month = 12;
                if (month === 0) month = 1;
                let monthStr = String(month).padStart(2, '0');
                let yearStr = val.substring(2);
                val = yearStr ? `${monthStr} / ${yearStr}` : `${monthStr} / `;
            }
            e.target.value = val;
            previewExpiry.textContent = val || 'MM/AA';
        });

        inputExpDate.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && e.target.value.endsWith('/ ')) {
                e.target.value = e.target.value.replace('/ ', '');
            }
        });
    }
}

function detectCardBrand(number) {
    if (/^4/.test(number)) return 'visa';
    if (/^(5[1-5]|2[2-7])/.test(number)) return 'mastercard';
    if (/^3[47]/.test(number)) return 'american_express';
    if (/^(506|509|636)/.test(number)) return 'carnet';
    return 'generic';
}

function updateCardBrandIcon(brand, element) {
    if (!element) return;
    let iconHtml = '<i class="bi bi-credit-card"></i>';

    switch (brand) {
        case 'visa':
            iconHtml = '<span class="badge bg-light text-primary px-2 py-1 fw-bold fs-6">VISA</span>';
            break;
        case 'mastercard':
            iconHtml = '<span class="badge bg-warning text-dark px-2 py-1 fw-bold fs-6">Mastercard</span>';
            break;
        case 'american_express':
            iconHtml = '<span class="badge bg-info text-white px-2 py-1 fw-bold fs-6">AMEX</span>';
            break;
        case 'carnet':
            iconHtml = '<span class="badge bg-danger text-white px-2 py-1 fw-bold fs-6">Carnet</span>';
            break;
        default:
            iconHtml = '<i class="bi bi-credit-card"></i>';
    }
    element.innerHTML = iconHtml;
}

/**
 * 5. Procesamiento del Pago con Tarjeta vía Tokenización Segura
 */
function initTarjetaPayment() {
    const form = document.getElementById('formTarjeta');
    if (!form) return;

    const btnSubmit = document.getElementById('btnSubmitTarjeta');
    const alertBox = document.getElementById('alertTarjeta');

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        showAlert(alertBox, null);

        const holderName = document.getElementById('holder_name').value.trim();
        const cardNumber = document.getElementById('card_number').value.replace(/\s+/g, '');
        const cardExpiry = document.getElementById('card_expiry').value.replace(/\s+/g, '');
        const cvv = document.getElementById('cvv2').value.trim();
        const nombre = document.getElementById('nombre').value.trim();
        const email = document.getElementById('email').value.trim();

        // Validaciones en cliente
        if (!nombre || !email) {
            showAlert(alertBox, 'Por favor completa tu nombre y correo electrónico.', 'warning');
            return;
        }

        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            showAlert(alertBox, 'Ingresa un correo electrónico válido.', 'warning');
            return;
        }

        if (!holderName || !cardNumber || !cardExpiry || !cvv) {
            showAlert(alertBox, 'Por favor completa todos los datos de la tarjeta.', 'warning');
            return;
        }

        if (cardNumber.length < 15 || cardNumber.length > 16) {
            showAlert(alertBox, 'El número de tarjeta debe tener 15 o 16 dígitos.', 'warning');
            return;
        }

        const parts = cardExpiry.split('/');
        if (parts.length !== 2) {
            showAlert(alertBox, 'Fecha de expiración inválida (formato MM/AA).', 'warning');
            return;
        }

        const expMonth = parts[0].trim();
        let expYear = parts[1].trim();
        if (expYear.length === 2) {
            expYear = '20' + expYear;
        }

        if (cvv.length < 3 || cvv.length > 4) {
            showAlert(alertBox, 'El código de seguridad CVV debe ser de 3 o 4 dígitos.', 'warning');
            return;
        }

        setButtonLoading(btnSubmit, true, 'Tokenizando tarjeta de forma segura...');

        const tokenData = {
            "holder_name": holderName,
            "card_number": cardNumber,
            "cvv2": cvv,
            "expiration_month": expMonth,
            "expiration_year": expYear
        };

        // Tokenización segura directamente en Openpay (el servidor nunca toca el PAN ni el CVV)
        OpenPay.token.create(
            tokenData,
            function(response) {
                const tokenId = response.data.id;
                setButtonLoading(btnSubmit, true, 'Autorizando pago bancario...');

                const formData = new FormData(form);
                formData.append('token_id', tokenId);

                fetch('procesar_tarjeta.php', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        window.location.href = data.redirect_url;
                    } else if (data.status === '3d_secure') {
                        showAlert(alertBox, 'Redirigiendo a la verificación segura de su banco (3D Secure)...', 'info');
                        setTimeout(() => {
                            window.location.href = data.redirect_url;
                        }, 1000);
                    } else {
                        showAlert(alertBox, data.message || 'La transacción no pudo ser autorizada.', 'danger');
                        setButtonLoading(btnSubmit, false);
                    }
                })
                .catch(err => {
                    console.error('Error al procesar tarjeta:', err);
                    showAlert(alertBox, 'Error de conexión con el servidor. Intente nuevamente.', 'danger');
                    setButtonLoading(btnSubmit, false);
                });
            },
            function(error) {
                console.error('Error en tokenización OpenPay:', error);
                const msg = error.data && error.data.description ? error.data.description : 'Los datos de la tarjeta son inválidos.';
                showAlert(alertBox, msg, 'danger');
                setButtonLoading(btnSubmit, false);
            }
        );
    });
}

/**
 * 6. Procesamiento de Solicitud de Pago SPEI
 */
function initSpeiPayment() {
    const form = document.getElementById('formSpei');
    if (!form) return;

    const btnSubmit = document.getElementById('btnSubmitSpei');
    const alertBox = document.getElementById('alertSpei');

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        showAlert(alertBox, null);

        const nombre = document.getElementById('spei_nombre').value.trim();
        const email = document.getElementById('spei_email').value.trim();

        if (!nombre || !email) {
            showAlert(alertBox, 'Por favor completa tu nombre y correo electrónico.', 'warning');
            return;
        }

        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            showAlert(alertBox, 'Ingresa un correo electrónico válido.', 'warning');
            return;
        }

        setButtonLoading(btnSubmit, true, 'Generando CLABE interbancaria SPEI...');

        const formData = new FormData(form);

        fetch('procesar_spei.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                window.location.href = data.redirect_url;
            } else {
                showAlert(alertBox, data.message || 'No fue posible generar la orden SPEI.', 'danger');
                setButtonLoading(btnSubmit, false);
            }
        })
        .catch(err => {
            console.error('Error al generar SPEI:', err);
            showAlert(alertBox, 'Error de conexión con el servidor al generar SPEI.', 'danger');
            setButtonLoading(btnSubmit, false);
        });
    });
}

/**
 * 7. Botones de Copiar al Portapapeles
 */
function initCopyButtons() {
    const copyBtns = document.querySelectorAll('.btn-copy');
    copyBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const textToCopy = btn.getAttribute('data-copy');
            if (!textToCopy) return;

            navigator.clipboard.writeText(textToCopy).then(() => {
                const originalHtml = btn.innerHTML;
                btn.innerHTML = '<i class="bi bi-check2"></i> ¡Copiado!';
                btn.classList.add('btn-success');
                btn.classList.remove('btn-copy');

                setTimeout(() => {
                    btn.innerHTML = originalHtml;
                    btn.classList.remove('btn-success');
                    btn.classList.add('btn-copy');
                }, 2000);
            }).catch(err => {
                console.error('No se pudo copiar:', err);
            });
        });
    });
}

/**
 * Helpers
 */
function setButtonLoading(button, isLoading, text = 'Procesando...') {
    if (!button) return;
    if (isLoading) {
        button.disabled = true;
        button.dataset.originalHtml = button.innerHTML;
        button.innerHTML = `<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> ${text}`;
    } else {
        button.disabled = false;
        button.innerHTML = button.dataset.originalHtml || 'Pagar Ahora';
    }
}

function showAlert(container, message, type = 'danger') {
    if (!container) return;
    if (!message) {
        container.innerHTML = '';
        container.classList.add('d-none');
        return;
    }

    const icons = {
        danger: 'bi-exclamation-triangle-fill',
        warning: 'bi-exclamation-circle-fill',
        info: 'bi-info-circle-fill',
        success: 'bi-check-circle-fill'
    };

    container.className = `alert alert-${type} d-flex align-items-center mt-3`;
    container.innerHTML = `
        <i class="bi ${icons[type] || 'bi-info-circle-fill'} me-2 fs-5 flex-shrink-0"></i>
        <div>${message}</div>
    `;
    container.classList.remove('d-none');
}
