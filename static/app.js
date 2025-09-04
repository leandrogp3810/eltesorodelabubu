// Labubu Cifrado - Oracle Padding Attack Challenge
// JavaScript para la interfaz web

class LabubuChallenge {
    constructor() {
        this.currentChallenge = null;
        this.attackProgress = 0;
        this.oracleCalls = 0;
        this.startTime = null;

        this.initializeEventListeners();
        this.updateStats();
    }

    initializeEventListeners() {
        // Botón obtener desafío
        document.getElementById('getChallengeBtn').addEventListener('click', () => {
            this.getChallenge();
        });

        // Botón verificar padding
        document.getElementById('decryptBtn').addEventListener('click', () => {
            this.verifyPadding();
        });
        
        // Botón enviar flag
        document.getElementById('submitFlagBtn').addEventListener('click', () => {
            this.submitFlag();
        });
        
        // Botones de copiar
        document.getElementById('copyCiphertextBtn').addEventListener('click', () => {
            this.copyToClipboard('ciphertext');
        });

        document.getElementById('copyIvBtn').addEventListener('click', () => {
            this.copyToClipboard('iv');
        });

        // Generar ejemplo
        document.getElementById('generateExampleBtn').addEventListener('click', () => {
            this.generateExample();
        });
        
        // Auto-resize textarea
        document.getElementById('ciphertext').addEventListener('input', () => {
            this.autoResizeTextarea('ciphertext');
        });
    }
    
    async getChallenge() {
        const btn = document.getElementById('getChallengeBtn');
        const originalText = btn.textContent;
        
        try {
        btn.disabled = true;
            btn.innerHTML = '<span class="loading"></span>Obteniendo...';

            const response = await fetch('/get_challenge');
            const data = await response.json();

            if (response.ok) {
                this.currentChallenge = data;
                this.startTime = Date.now();
                this.oracleCalls = 0;
                this.attackProgress = 0;
                
                // Llenar formularios
                document.getElementById('ciphertext').value = data.ciphertext;
                document.getElementById('iv').value = data.iv;
                
                // Mostrar información del desafío
                this.displayChallengeInfo(data);
                
                // Mostrar mensaje de éxito
                this.showResult('challengeResult', 'success', 
                    `🎉 ¡Desafío obtenido exitosamente!\n\n` +
                    `IV: ${data.iv}\n` +
                    `Ciphertext: ${data.ciphertext.substring(0, 100)}...\n` +
                    `Longitud: ${data.ciphertext.length} caracteres\n` +
                    `Bloques: ${data.challenge_info.blocks}\n\n` +
                    `Mensaje: ${data.message}`
                );
                
                // Actualizar estadísticas
                this.updateStats();
                
            } else {
                throw new Error(data.error || 'Error obteniendo el desafío');
            }
            
        } catch (error) {
            this.showResult('challengeResult', 'error', 
                `❌ Error obteniendo el desafío:\n${error.message}`
            );
        } finally {
            btn.disabled = false;
            btn.textContent = originalText;
        }
    }

    async verifyPadding() {
        const ciphertext = document.getElementById('ciphertext').value.trim();
        const iv = document.getElementById('iv').value.trim();

        if (!ciphertext || !iv) {
            this.showResult('decryptResult', 'warning', 
                '⚠️ Por favor ingresa el ciphertext y el IV'
            );
            return;
        }
        
        // Validar formato hexadecimal
        if (!this.isValidHex(ciphertext) || !this.isValidHex(iv)) {
            this.showResult('decryptResult', 'error', 
                '❌ El ciphertext y el IV deben estar en formato hexadecimal'
            );
            return;
        }

        const btn = document.getElementById('decryptBtn');
        const originalText = btn.textContent;
        
        try {
        btn.disabled = true;
        btn.innerHTML = '<span class="loading"></span>Verificando...';

            const response = await fetch('/decrypt', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    ciphertext: ciphertext,
                    iv: iv
                })
            });

            const data = await response.json();

            if (response.ok) {
                this.oracleCalls++;
                this.updateStats();
                
                const isValid = data.valid;
                const status = isValid ? '✅ Válido' : '❌ Inválido';
                const color = isValid ? 'success' : 'error';
                
                this.showResult('decryptResult', color, 
                    `${status}\n\n` +
                    `Padding: ${isValid ? 'Correcto' : 'Incorrecto'}\n` +
                    `Llamadas al oráculo: ${this.oracleCalls}\n` +
                    `Tiempo transcurrido: ${this.getElapsedTime()}`
                );
                
                // Sugerir próximos pasos
                if (!isValid) {
                    this.showNextSteps();
                }
                
            } else {
                throw new Error(data.error || 'Error verificando padding');
            }
            
        } catch (error) {
            this.showResult('decryptResult', 'error', 
                `❌ Error verificando padding:\n${error.message}`
            );
        } finally {
            btn.disabled = false;
            btn.textContent = originalText;
        }
    }

    submitFlag() {
        const flag = document.getElementById('flag').value.trim();
        const correctFlag = 'CYBERLAB{p4dd1ng_0r4cl3_l4bubu}';
        
        if (!flag) {
            this.showResult('flagResult', 'warning', 
                '⚠️ Por favor ingresa una flag'
            );
            return;
        }
        
        if (flag === correctFlag) {
            const timeElapsed = this.getElapsedTime();
            const totalCalls = this.oracleCalls;
            
            this.showResult('flagResult', 'success', 
                `🎉 ¡FELICITACIONES! 🎉\n\n` +
                `Has encontrado la flag correcta:\n${flag}\n\n` +
                `Estadísticas del ataque:\n` +
                `• Tiempo total: ${timeElapsed}\n` +
                `• Llamadas al oráculo: ${totalCalls}\n` +
                `• Eficiencia: ${totalCalls > 0 ? Math.round((32 / totalCalls) * 100) : 0}%\n\n` +
                `¡Excelente trabajo resolviendo el Padding Oracle Attack!`
            );
            
            // Confetti effect
            this.celebrate();
            
        } else {
            this.showResult('flagResult', 'error', 
                `❌ Flag incorrecta\n\n` +
                `La flag que ingresaste: ${flag}\n` +
                `Formato esperado: CYBERLAB{...}\n\n` +
                `Sigue intentando! 💪`
            );
        }
    }
    
    generateExample() {
        if (!this.currentChallenge) {
            this.showResult('decryptResult', 'warning', 
                '⚠️ Primero obtén un desafío'
            );
            return;
        }

        // Generar un ejemplo modificando el último byte del ciphertext
        const originalCiphertext = this.currentChallenge.ciphertext;
        const modifiedCiphertext = this.modifyLastByte(originalCiphertext);
        
        document.getElementById('ciphertext').value = modifiedCiphertext;
        document.getElementById('iv').value = this.currentChallenge.iv;
        
        this.showResult('decryptResult', 'info', 
            `📝 Ejemplo generado\n\n` +
            `Se modificó el último byte del ciphertext para probar el oráculo.\n` +
            `Ahora puedes hacer clic en "Verificar Padding" para ver la respuesta.`
        );
    }
    
    modifyLastByte(hexString) {
        const bytes = hexString.match(/.{2}/g);
        if (bytes.length > 0) {
            // Cambiar el último byte a un valor aleatorio
            bytes[bytes.length - 1] = Math.floor(Math.random() * 256).toString(16).padStart(2, '0');
        }
        return bytes.join('');
    }
    
    displayChallengeInfo(data) {
        const infoDiv = document.getElementById('challengeInfo');
        if (infoDiv) {
            infoDiv.innerHTML = `
                <div class="challenge-info">
                    <div class="info-item">
                        <div class="label">Algoritmo</div>
                        <div class="value">${data.challenge_info.algorithm}</div>
                    </div>
                    <div class="info-item">
                        <div class="label">Padding</div>
                        <div class="value">${data.challenge_info.padding}</div>
                    </div>
                    <div class="info-item">
                        <div class="label">Bloques</div>
                        <div class="value">${data.challenge_info.blocks}</div>
                    </div>
                    <div class="info-item">
                        <div class="label">Longitud</div>
                        <div class="value">${data.challenge_info.message_length} bytes</div>
                    </div>
                </div>
            `;
        }
    }
    
    showNextSteps() {
        const stepsDiv = document.getElementById('nextSteps');
        if (stepsDiv) {
            stepsDiv.innerHTML = `
                <div class="instructions">
                    <h3>🔍 Próximos pasos para el Padding Oracle Attack:</h3>
                    <ol>
                        <li>Modifica el último byte del bloque anterior</li>
                        <li>Prueba valores del 0x00 al 0xFF</li>
                        <li>Busca el valor que produce padding válido</li>
                        <li>Calcula el byte descifrado usando XOR</li>
                        <li>Repite para cada byte del bloque</li>
                    </ol>
                </div>
            `;
        }
    }
    
    updateStats() {
        const statsDiv = document.getElementById('stats');
        if (statsDiv) {
            statsDiv.innerHTML = `
                <div class="stats">
                    <div class="stat-item">
                        <span class="stat-number">${this.oracleCalls}</span>
                        <div class="stat-label">Llamadas al Oráculo</div>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number">${this.attackProgress}%</span>
                        <div class="stat-label">Progreso</div>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number">${this.getElapsedTime()}</span>
                        <div class="stat-label">Tiempo</div>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number">${this.currentChallenge ? this.currentChallenge.challenge_info.blocks : 0}</span>
                        <div class="stat-label">Bloques</div>
                    </div>
                </div>
            `;
        }
    }
    
    getElapsedTime() {
        if (!this.startTime) return '00:00';
        
        const elapsed = Math.floor((Date.now() - this.startTime) / 1000);
        const minutes = Math.floor(elapsed / 60);
        const seconds = elapsed % 60;
        
        return `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
    }
    
    showResult(elementId, type, message) {
        const element = document.getElementById(elementId);
        if (element) {
            element.style.display = 'block';
            element.className = `result ${type}`;
            element.textContent = message;
            
            // Scroll to result
            element.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }
    
    copyToClipboard(elementId) {
        const element = document.getElementById(elementId);
        if (element && element.value) {
            navigator.clipboard.writeText(element.value).then(() => {
                // Show temporary success message
                const btn = document.getElementById(`copy${elementId.charAt(0).toUpperCase() + elementId.slice(1)}Btn`);
        const originalText = btn.textContent;
                btn.textContent = '✅';
                btn.style.background = '#28a745';
                
                setTimeout(() => {
                    btn.textContent = originalText;
                    btn.style.background = '';
                }, 1000);
            }).catch(err => {
                console.error('Error copying to clipboard:', err);
            });
        }
    }
    
    autoResizeTextarea(elementId) {
        const textarea = document.getElementById(elementId);
        if (textarea) {
            textarea.style.height = 'auto';
            textarea.style.height = Math.max(120, textarea.scrollHeight) + 'px';
        }
    }
    
    isValidHex(str) {
        return /^[0-9a-fA-F]+$/.test(str) && str.length % 2 === 0;
    }
    
    celebrate() {
        // Simple confetti effect
        const colors = ['#667eea', '#764ba2', '#28a745', '#ffc107', '#dc3545'];
        
        for (let i = 0; i < 50; i++) {
            setTimeout(() => {
                const confetti = document.createElement('div');
                confetti.style.position = 'fixed';
                confetti.style.left = Math.random() * 100 + 'vw';
                confetti.style.top = '-10px';
                confetti.style.width = '10px';
                confetti.style.height = '10px';
                confetti.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
                confetti.style.borderRadius = '50%';
                confetti.style.pointerEvents = 'none';
                confetti.style.zIndex = '9999';
                confetti.style.animation = 'fall 3s linear forwards';
                
                document.body.appendChild(confetti);
                
            setTimeout(() => {
                    confetti.remove();
                }, 3000);
            }, i * 50);
        }
        
        // Add fall animation
        if (!document.getElementById('confetti-styles')) {
            const style = document.createElement('style');
            style.id = 'confetti-styles';
            style.textContent = `
                @keyframes fall {
                    to {
                        transform: translateY(100vh) rotate(360deg);
                        opacity: 0;
                    }
                }
            `;
            document.head.appendChild(style);
        }
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.labubuChallenge = new LabubuChallenge();
});