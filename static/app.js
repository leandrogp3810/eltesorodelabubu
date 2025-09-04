// JavaScript para el desafío Labubu Cifrado
class LabubuChallenge {
    constructor() {
        this.baseUrl = window.location.origin;
        this.currentChallenge = null;
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.loadChallenge();
    }

    setupEventListeners() {
        // Botón para obtener nuevo desafío
        document.getElementById('getChallengeBtn').addEventListener('click', () => {
            this.loadChallenge();
        });

        // Botón para verificar padding
        document.getElementById('decryptBtn').addEventListener('click', () => {
            this.checkPadding();
        });

        // Botón para copiar ciphertext
        document.getElementById('copyCiphertextBtn').addEventListener('click', () => {
            this.copyToClipboard('ciphertext');
        });

        // Botón para copiar IV
        document.getElementById('copyIvBtn').addEventListener('click', () => {
            this.copyToClipboard('iv');
        });

        // Botón para copiar padding
        document.getElementById('copyPaddingBtn').addEventListener('click', () => {
            this.copyToClipboard('padding');
        });

        // Botón para verificar flag
        document.getElementById('submitFlagBtn').addEventListener('click', () => {
            this.verifyFlag();
        });
    }

    async loadChallenge() {
        const btn = document.getElementById('getChallengeBtn');
        const originalText = btn.textContent;
        
        btn.disabled = true;
        btn.innerHTML = '<span class="loading"></span>Cargando...';

        try {
            const response = await fetch(`${this.baseUrl}/get_challenge`);
            const data = await response.json();

            if (response.ok) {
                this.currentChallenge = data;
                this.displayChallenge(data);
                this.showResult('success', '¡Nuevo desafío cargado!');
            } else {
                this.showResult('error', `Error: ${data.error || 'Error desconocido'}`);
            }
        } catch (error) {
            this.showResult('error', `Error de conexión: ${error.message}`);
        } finally {
            btn.disabled = false;
            btn.textContent = originalText;
        }
    }

    displayChallenge(data) {
        document.getElementById('ciphertext').value = data.ciphertext;
        document.getElementById('iv').value = data.iv;
        document.getElementById('challengeMessage').textContent = data.message;
    }

    async checkPadding() {
        const ciphertext = document.getElementById('ciphertext').value.trim();
        const iv = document.getElementById('iv').value.trim();
        const padding = document.getElementById('padding').value.trim();

        if (!ciphertext || !iv) {
            this.showResult('error', 'Por favor, ingresa tanto el ciphertext como el IV');
            return;
        }

        const btn = document.getElementById('decryptBtn');
        const originalText = btn.textContent;
        
        btn.disabled = true;
        btn.innerHTML = '<span class="loading"></span>Verificando...';

        try {
            const response = await fetch(`${this.baseUrl}/decrypt`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    ciphertext: ciphertext,
                    iv: iv,
                    padding: padding || null
                })
            });

            const data = await response.json();

            if (response.ok) {
                const status = data.valid ? 'valid' : 'invalid';
                const statusText = data.valid ? 'Válido' : 'Inválido';
                const statusClass = data.valid ? 'success' : 'error';
                
                this.showResult(statusClass, `Padding: ${statusText}`, status);
            } else {
                this.showResult('error', `Error: ${data.error || 'Error desconocido'}`);
            }
        } catch (error) {
            this.showResult('error', `Error de conexión: ${error.message}`);
        } finally {
            btn.disabled = false;
            btn.textContent = originalText;
        }
    }

    showResult(type, message, status = null) {
        const resultDiv = document.getElementById('result');
        resultDiv.className = `result ${type}`;
        
        let statusIndicator = '';
        if (status) {
            const indicatorClass = status === 'valid' ? 'valid' : 'invalid';
            statusIndicator = `<span class="status-indicator ${indicatorClass}"></span>`;
        }
        
        resultDiv.innerHTML = `${statusIndicator}${message}`;
        resultDiv.style.display = 'block';
        
        // Auto-hide después de 5 segundos para mensajes de éxito
        if (type === 'success') {
            setTimeout(() => {
                resultDiv.style.display = 'none';
            }, 5000);
        }
    }

    copyToClipboard(fieldId) {
        const field = document.getElementById(fieldId);
        const value = field.value;
        
        if (!value) {
            this.showResult('error', 'No hay nada que copiar');
            return;
        }

        navigator.clipboard.writeText(value).then(() => {
            this.showResult('success', `${fieldId.charAt(0).toUpperCase() + fieldId.slice(1)} copiado al portapapeles`);
        }).catch(err => {
            // Fallback para navegadores que no soportan clipboard API
            field.select();
            document.execCommand('copy');
            this.showResult('success', `${fieldId.charAt(0).toUpperCase() + fieldId.slice(1)} copiado al portapapeles`);
        });
    }

    // Función para generar ejemplos de ciphertext modificado
    generateExample() {
        if (!this.currentChallenge) {
            this.showResult('error', 'Primero carga un desafío');
            return;
        }

        const originalCiphertext = this.currentChallenge.ciphertext;
        const bytes = this.hexToBytes(originalCiphertext);
        
        // Modificar el último byte del primer bloque
        if (bytes.length >= 16) {
            bytes[15] = (bytes[15] + 1) % 256;
        }
        
        const modifiedCiphertext = this.bytesToHex(bytes);
        document.getElementById('ciphertext').value = modifiedCiphertext;
        
        this.showResult('info', 'Ejemplo de ciphertext modificado generado. Prueba verificar el padding.');
    }

    hexToBytes(hex) {
        const bytes = [];
        for (let i = 0; i < hex.length; i += 2) {
            bytes.push(parseInt(hex.substr(i, 2), 16));
        }
        return bytes;
    }

    bytesToHex(bytes) {
        return bytes.map(b => b.toString(16).padStart(2, '0')).join('');
    }

    async verifyFlag() {
        const flag = document.getElementById('flag').value.trim();
        const resultDiv = document.getElementById('flagResult');

        if (!flag) {
            this.showFlagResult('error', 'Por favor, ingresa una flag');
            return;
        }

        const btn = document.getElementById('submitFlagBtn');
        const originalText = btn.textContent;
        
        btn.disabled = true;
        btn.innerHTML = '<span class="loading"></span>Verificando...';

        try {
            const response = await fetch(`${this.baseUrl}/verify_flag`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    flag: flag
                })
            });

            const data = await response.json();

            if (data.success) {
                this.showFlagResult('success', data.message);
                // Limpiar el campo de flag
                document.getElementById('flag').value = '';
            } else {
                this.showFlagResult('error', data.message);
            }
        } catch (error) {
            this.showFlagResult('error', `Error de conexión: ${error.message}`);
        } finally {
            btn.disabled = false;
            btn.textContent = originalText;
        }
    }

    showFlagResult(type, message) {
        const resultDiv = document.getElementById('flagResult');
        resultDiv.className = `result ${type}`;
        resultDiv.innerHTML = message;
        resultDiv.style.display = 'block';
        
        // Auto-hide después de 5 segundos para mensajes de éxito
        if (type === 'success') {
            setTimeout(() => {
                resultDiv.style.display = 'none';
            }, 5000);
        }
    }
}

// Inicializar la aplicación cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', () => {
    new LabubuChallenge();
});

// Función global para generar ejemplo (llamada desde el HTML)
function generateExample() {
    if (window.labubuChallenge) {
        window.labubuChallenge.generateExample();
    }
}
