
<script setup>
import { ref } from 'vue'
import { useRouter, RouterLink } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const router = useRouter()
const auth = useAuthStore()

const nombreUsuario = ref('')
const password = ref('')
const mostrarPassword = ref(false)
const cargando = ref(false)
const error = ref('')

async function iniciarSesion() {
  error.value = ''
  cargando.value = true

  try {
    await auth.login(nombreUsuario.value, password.value)
    await router.push({ name: 'contactos' })
  } catch (err) {
    error.value = err.message || 'No fue posible iniciar sesión.'
  } finally {
    cargando.value = false
  }
}
</script>

<template>
  <main class="login-page">
    <section class="login-container">

      <div class="brand-section">
        <div class="brand-icon">A</div>
        <h1>Agenda<span>Contactos</span></h1>
        <p>Organiza tus contactos, simplifica tu vida.</p>
      </div>

      <div class="login-card">
        <div class="card-heading">
          <span class="eyebrow">BIENVENIDO DE NUEVO</span>
          <h2>Iniciar sesión</h2>
          <p>Ingresa tus datos para acceder a tu agenda.</p>
        </div>

        <form @submit.prevent="iniciarSesion">

          <div class="form-group">
            <label for="usuario">Nombre de usuario</label>
            <input
              id="usuario"
              v-model.trim="nombreUsuario"
              type="text"
              placeholder="Ingresa tu usuario"
              autocomplete="username"
              maxlength="50"
              required
            />
          </div>

          <div class="form-group">
            <label for="password">Contraseña</label>

            <div class="password-wrapper">
              <input
                id="password"
                v-model="password"
                :type="mostrarPassword ? 'text' : 'password'"
                placeholder="Ingresa tu contraseña"
                autocomplete="current-password"
                required
              />

              <button
                type="button"
                class="show-password"
                @click="mostrarPassword = !mostrarPassword"
              >
                {{ mostrarPassword ? 'Ocultar' : 'Mostrar' }}
              </button>
            </div>
          </div>

          <div v-if="error" class="error-message" role="alert">
            {{ error }}
          </div>

          <button
            class="login-button"
            type="submit"
            :disabled="cargando"
          >
            {{ cargando ? 'Ingresando...' : 'Iniciar sesión' }}
          </button>

        </form>

        <div class="register-link">
          ¿No tienes una cuenta?
          <RouterLink :to="{ name: 'registro' }">
            Crear cuenta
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
.login-page {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 35px 18px;
  background: linear-gradient(135deg, #eaf1f8, #f8fafc);
  font-family: Arial, sans-serif;
}

.login-container {
  width: 100%;
  max-width: 450px;
}

.brand-section {
  text-align: center;
  margin-bottom: 30px;
}

.brand-icon {
  width: 58px;
  height: 58px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 15px;
  border-radius: 17px;
  background: #173b63;
  color: white;
  font-size: 29px;
  font-weight: bold;
}

.brand-section h1 {
  margin: 0;
  color: #173b63;
  font-size: 27px;
}

.brand-section h1 span {
  color: #3986bd;
}

.brand-section p {
  color: #718096;
  font-size: 14px;
}

.login-card {
  padding: 36px;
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
  margin-bottom: 28px;
}

.form-group {
  margin-bottom: 20px;
}

.form-group label {
  display: block;
  color: #34495e;
  font-size: 14px;
  font-weight: 600;
  margin-bottom: 9px;
}

.form-group input {
  width: 100%;
  box-sizing: border-box;
  padding: 13px 14px;
  border: 1px solid #dce4ec;
  border-radius: 9px;
  background: #fbfcfe;
  font-size: 14px;
  outline: none;
  transition: border-color 0.2s;
}

.form-group input:focus {
  border-color: #3986bd;
}

.password-wrapper {
  position: relative;
}

.password-wrapper input {
  padding-right: 80px;
}

.show-password {
  position: absolute;
  right: 10px;
  top: 50%;
  transform: translateY(-50%);
  border: none;
  background: none;
  color: #3986bd;
  cursor: pointer;
  font-size: 12px;
}

.login-button {
  width: 100%;
  padding: 14px;
  border: none;
  border-radius: 9px;
  background: #173b63;
  color: white;
  font-size: 15px;
  font-weight: bold;
  cursor: pointer;
  transition: background 0.2s;
}

.login-button:hover {
  background: #245887;
}

.login-button:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}

.error-message {
  padding: 11px;
  margin-bottom: 18px;
  border-radius: 8px;
  background: #fff0f0;
  color: #bf3030;
  font-size: 13px;
}

.register-link {
  text-align: center;
  margin-top: 25px;
  color: #718096;
  font-size: 13px;
}

.register-link a {
  color: #287cb4;
  font-weight: bold;
  text-decoration: none;
  margin-left: 4px;
}

.register-link a:hover {
  text-decoration: underline;
}

footer {
  margin-top: 25px;
  text-align: center;
  color: #8995a2;
  font-size: 11px;
}

@media (max-width: 480px) {
  .login-card {
    padding: 26px 21px;
  }
}
</style>
