#!/usr/bin/env python3
"""
Ejemplo de script para resolver el desafío Labubu Cifrado
Implementa un Padding Oracle Attack básico
"""

import requests
import binascii
import time

class PaddingOracle:
    def __init__(self, base_url):
        self.base_url = base_url
        self.session = requests.Session()
    
    def get_challenge(self):
        """Obtiene el ciphertext y IV del desafío"""
        response = self.session.get(f"{self.base_url}/get_challenge")
        if response.status_code == 200:
            return response.json()
        else:
            raise Exception(f"Error obteniendo desafío: {response.status_code}")
    
    def oracle(self, ciphertext, iv):
        """Consulta el oráculo para verificar si el padding es válido"""
        data = {
            'ciphertext': binascii.hexlify(ciphertext).decode(),
            'iv': binascii.hexlify(iv).decode()
        }
        
        try:
            response = self.session.post(f"{self.base_url}/decrypt", json=data)
            if response.status_code == 200:
                result = response.json()
                return result.get('valid', False)
            elif response.status_code == 429:
                print("Rate limit alcanzado, esperando...")
                time.sleep(1)
                return self.oracle(ciphertext, iv)
            else:
                print(f"Error en oráculo: {response.status_code}")
                return False
        except Exception as e:
            print(f"Excepción en oráculo: {e}")
            return False
    
    def padding_oracle_attack(self, ciphertext, iv):
        """Implementa el Padding Oracle Attack"""
        # Convertir a bytes si es necesario
        if isinstance(ciphertext, str):
            ciphertext = binascii.unhexlify(ciphertext)
        if isinstance(iv, str):
            iv = binascii.unhexlify(iv)
        
        # Dividir en bloques de 16 bytes
        blocks = [ciphertext[i:i+16] for i in range(0, len(ciphertext), 16)]
        
        # El primer bloque se descifra con el IV
        decrypted_blocks = []
        
        for block_idx in range(len(blocks)):
            print(f"Descifrando bloque {block_idx + 1}/{len(blocks)}")
            
            # Determinar el bloque anterior (IV para el primer bloque)
            if block_idx == 0:
                prev_block = iv
            else:
                prev_block = blocks[block_idx - 1]
            
            # Array para almacenar el bloque descifrado
            decrypted_block = bytearray(16)
            
            # Descifrar byte por byte, empezando desde el final
            for byte_pos in range(15, -1, -1):
                print(f"  Descifrando byte {byte_pos + 1}/16")
                
                # Crear el bloque modificado
                modified_prev = bytearray(prev_block)
                
                # Configurar padding para la posición actual
                padding_length = 16 - byte_pos
                for i in range(byte_pos + 1, 16):
                    modified_prev[i] = decrypted_block[i] ^ padding_length
                
                # Probar cada valor posible para el byte actual
                found = False
                for guess in range(256):
                    modified_prev[byte_pos] = guess
                    
                    # Crear el ciphertext modificado
                    modified_ciphertext = bytes(modified_prev) + blocks[block_idx]
                    
                    # Consultar el oráculo
                    if self.oracle(modified_ciphertext, iv):
                        # Calcular el byte descifrado
                        decrypted_block[byte_pos] = guess ^ padding_length
                        found = True
                        break
                    
                    # Rate limiting
                    time.sleep(0.1)
                
                if not found:
                    print(f"  No se pudo descifrar el byte {byte_pos}")
                    return None
            
            decrypted_blocks.append(bytes(decrypted_block))
            print(f"  Bloque descifrado: {decrypted_block}")
        
        # Combinar todos los bloques descifrados
        full_decrypted = b''.join(decrypted_blocks)
        
        # Remover padding PKCS7
        padding_length = full_decrypted[-1]
        if padding_length <= 16:
            full_decrypted = full_decrypted[:-padding_length]
        
        return full_decrypted

def main():
    # URL del servicio (ajustar según tu configuración)
    base_url = "http://localhost:8000"
    
    oracle = PaddingOracle(base_url)
    
    try:
        print("🔐 Labubu Cifrado - Padding Oracle Attack")
        print("=" * 50)
        
        # Obtener el desafío
        print("Obteniendo desafío...")
        challenge = oracle.get_challenge()
        
        iv = challenge['iv']
        ciphertext = challenge['ciphertext']
        
        print(f"IV: {iv}")
        print(f"Ciphertext: {ciphertext}")
        print()
        
        # Realizar el ataque
        print("Iniciando Padding Oracle Attack...")
        decrypted = oracle.padding_oracle_attack(ciphertext, iv)
        
        if decrypted:
            print()
            print("🎉 ¡Ataque exitoso!")
            print(f"Texto descifrado: {decrypted}")
            print(f"Texto descifrado (hex): {binascii.hexlify(decrypted).decode()}")
            
            # Buscar la flag
            text = decrypted.decode('utf-8', errors='ignore')
            if 'CYBERLAB{' in text:
                print(f"🏆 ¡Flag encontrada: {text}")
            else:
                print("⚠️  Flag no encontrada en el texto descifrado")
        else:
            print("❌ El ataque falló")
            
    except Exception as e:
        print(f"❌ Error: {e}")

if __name__ == "__main__":
    main()
