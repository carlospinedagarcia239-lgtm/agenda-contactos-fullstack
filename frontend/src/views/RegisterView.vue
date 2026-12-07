
<script setup>
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import { apiFetch } from '../services/api'

const nombreUsuario = ref('')
const password = ref('')
const confirmarPassword = ref('')
const foto = ref(null)

const cargando = ref(false)
const error = ref('')
const exito = ref('')

function seleccionarFoto(event) {
  const archivo = event.target.files?.[0]

  if (!archivo) {
    foto.value = null
    return
  }

  const formatos = ['image/jpeg', 'image/png', 'image/webp']

  if (!formatos.includes(archivo.type)) {
    error.value = 'Selecciona una imagen JPG, PNG o WEBP.'
    event.target.value = ''
    foto.value = null
    return
  }

  if (archivo.size > 5 * 1024 * 1024) {
    error.value = 'La fotografía no puede superar los 5 MB.'
    event.target.value = ''
    foto.value = null
    return
  }

  error.value = ''
  foto.value = archivo
}

async function registrarUsuario() {
  error.value = ''
  exito.value = ''

  if (!nombreUsuario.value.trim() || !password.value) {
    error.value = 'Completa todos los campos obligatorios.'
    return
  }

  if (password.value !== confirmarPassword.value) {
    error.value = 'Las contraseñas no coinciden.'
    return
  }

  cargando.value = true

  try {
    const formulario = new FormData()

    formulario.append('nombre_de_usuario', nombreUsuario.value.trim())
    formulario.append('password', password.value)

    if (foto.value) {
      formulario.append('foto', foto.value)
    }

    const respuesta = await apiFetch('auth/registrar.php', {
      method: 'POST',
      body: formulario,
    })

    exito.value = respuesta.message || 'Usuario registrado correctamente.'

    nombreUsuario.value = ''
    password.value = ''
    confirmarPassword.value = ''
    foto.value = null

    const archivoInput = document.getElementById('foto')
    if (archivoInput) archivoInput.value = ''

  } catch (err) {
    error.value = err.message || 'No fue posible registrar el usuario.'
  } finally {
    cargando.value = false
  }
}
</script>

<template>
  <main class="register-page">
    <section class="register-container">

      <div class="brand-section">
        <div class="brand-icon">A</div>
        <h1>Agenda<span>Contactos</span></h1>
        <p>Organiza tus contactos, simplifica tu vida.</p>
      </div>

      <div class="register-card">
        <div class="card-heading">
          <span class="eyebrow">COMIENZA HOY</span>
          <h2>Crear una cuenta</h2>
          <p>Regístrate para comenzar a organizar tu agenda.</p>
        </div>

        <form @submit.prevent="registrarUsuario">

          <div class="form-group">
            <label for="usuario">Nombre de usuario *</label>
            <input
              id="usuario"
              v-model.trim="nombreUsuario"
              type="text"
              placeholder="Elige un nombre de usuario"
              maxlength="50"
              autocomplete="username"
              required
            />
          </div>

          <div class="form-group">
            <label for="password">Contraseña *</label>
            <input
              id="password"
              v-model="password"
              type="password"
              placeholder="Crea una contraseña"
              autocomplete="new-password"
              required
            />
          </div>

          <div class="form-group">
            <label for="confirmar">Confirmar contraseña *</label>
            <input
              id="confirmar"
              v-model="confirmarPassword"
              type="password"
              placeholder="Repite tu contraseña"
              autocomplete="new-password"
              required
            />
          </div>

          <div class="form-group">
            <label for="foto">Fotografía de perfil (opcional)</label>
            <input
              id="foto"
              type="file"
              accept="image/jpeg,image/png,image/webp"
              @change="seleccionarFoto"
            />
            <small>JPG, PNG o WEBP. Máximo 5 MB.</small>
          </div>

          <div v-if="error" class="error-message" role="alert">
            {{ error }}
          </div>

          <div v-if="exito" class="success-message" role="status">
            {{ exito }}
            <p>
              <RouterLink :to="{ name: 'login' }">
                Iniciar sesión
              </RouterLink>
            </p>
          </div>

          <button
            type="submit"
            class="register-button"
            :disabled="cargando"
          >
            {{ cargando ? 'Registrando...' : 'Crear cuenta' }}
          </button>

        </form>

        <div class="login-link">
          ¿Ya tienes una cuenta?
          <RouterLink :to="{ name: 'login' }">
            Iniciar sesión
          </RouterLink>
        </div>
      </div>

      <footer>
        © 2026 Agenda de Contactos. Todos los derechos reservados.
      </footer>

    </section>
  </main>
</template>

<style scoped>
.register-page {
  min-height: 100vh;
  display: flex;
  justify-content: center;
  align-items: center;
  padding: 35px 18px;
  background: linear-gradient(135deg, #eaf1f8, #f8fafc);
  font-family: Arial, sans-serif;
}

.register-container {
  width: 100%;
  max-width: 450px;
}

.brand-section {
  text-align: center;
  margin-bottom: 25px;
}

.brand-icon {
  width: 58px;
  height: 58px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: auto auto 15px;
  border-radius: 17px;
  background: #173b63;
  color: white;
  font-size: 29px;
  font-weight: bold;
}

.brand-section h1 {
  color: #173b63;
  font-size: 27px;
  margin: 0;
}

.brand-section h1 span {
  color: #3986bd;
}

.brand-section p {
  color: #718096;
  font-size: 14px;
}

.register-card {
  padding: 34px;
  background: white;
  border-radius: 18px;
  box-shadow: 0 12px 40px rgba(25, 55, 85, 0.09);
}

.eyebrow {
  color: #3986bd;
  font-size: 11px;
  font-weight: bold;
  letter-spacing: 1.5px;
}

.card-heading h2 {
  color: #183b5e;
  font-size: 27px;
  margin: 12px 0 8px;
}

.card-heading p {
  color: #7a8795;
  font-size: 14px;
  margin-bottom: 25px;
}

.form-group {
  margin-bottom: 18px;
}

.form-group label {
  display: block;
  color: #34495e;
  font-size: 14px;
  font-weight: 600;
  margin-bottom: 9px;
}

.form-group input:not([type="file"]) {
  width: 100%;
  box-sizing: border-box;
  padding: 13px 14px;
  border: 1px solid #dce4ec;
  border-radius: 9px;
  background: #fbfcfe;
  font-size: 14px;
  outline: none;
}

.form-group input:focus {
  border-color: #3986bd;
}

.form-group input[type="file"] {
  width: 100%;
  font-size: 12px;
  color: #526477;
}

.form-group small {
  display: block;
  color: #8995a2;
  margin-top: 8px;
  font-size: 11px;
}

.register-button {
  width: 100%;
  padding: 14px;
  border: none;
  border-radius: 9px;
  background: #173b63;
  color: white;
  font-size: 15px;
  font-weight: bold;
  cursor: pointer;
}

.register-button:hover {
  background: #245887;
}

.register-button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.error-message,
.success-message {
  padding: 12px;
  margin-bottom: 17px;
  border-radius: 8px;
  font-size: 13px;
}

.error-message {
  background: #fff0f0;
  color: #bf3030;
}

.success-message {
  background: #edf9f0;
  color: #26743c;
}

.success-message a {
  color: #26743c;
  font-weight: bold;
}

.login-link {
  text-align: center;
  margin-top: 23px;
  color: #718096;
  font-size: 13px;
}

.login-link a {
  color: #287cb4;
  font-weight: bold;
  text-decoration: none;
  margin-left: 4px;
}

footer {
  margin-top: 24px;
  text-align: center;
  color: #8995a2;
  font-size: 11px;
}

@media (max-width: 480px) {
  .register-card {
    padding: 25px 20px;
  }
}
</style>
