
<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useRouter, RouterLink } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { apiFetch } from '../services/api'

const router = useRouter()
const auth = useAuthStore()

const perfil = reactive({
  id: null,
  nombre_de_usuario: '',
  foto: '',
})

const password = ref('')
const confirmarPassword = ref('')
const foto = ref(null)

const cargando = ref(true)
const guardando = ref(false)
const error = ref('')
const exito = ref('')

async function cargarPerfil() {
  cargando.value = true
  error.value = ''

  try {
    const datos = await auth.cargarPerfil()

    if (!datos) {
      router.replace({ name: 'login' })
      return
    }

    Object.assign(perfil, datos)

  } catch (err) {
    error.value = err.message || 'No se pudo cargar el perfil.'

    if (err.status === 401) {
      router.replace({ name: 'login' })
    }
  } finally {
    cargando.value = false
  }
}

function seleccionarFoto(event) {
  const archivo = event.target.files?.[0]

  if (!archivo) {
    foto.value = null
    return
  }

  const formatos = ['image/jpeg', 'image/png', 'image/webp']

  if (!formatos.includes(archivo.type)) {
    error.value = 'Formato de imagen no permitido.'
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

async function guardarCambios() {
  error.value = ''
  exito.value = ''

  if (!perfil.nombre_de_usuario.trim()) {
    error.value = 'El nombre de usuario es obligatorio.'
    return
  }

  if (password.value !== confirmarPassword.value) {
    error.value = 'Las contraseñas no coinciden.'
    return
  }

  guardando.value = true

  try {
    const formulario = new FormData()

    formulario.append(
      'nombre_de_usuario',
      perfil.nombre_de_usuario.trim(),
    )

    formulario.append('password', password.value)

    if (foto.value) {
      formulario.append('foto', foto.value)
    }

    const respuesta = await apiFetch('auth/editar.php', {
      method: 'POST',
      headers: {
        Authorization: `Bearer ${auth.token}`,
      },
      body: formulario,
    })

    // Actualizar los datos desde el servidor
    await auth.cargarPerfil()

    Object.assign(perfil, auth.usuario)

    password.value = ''
    confirmarPassword.value = ''
    foto.value = null

    exito.value = respuesta.message ||
      'Perfil actualizado correctamente.'

  } catch (err) {
    error.value = err.message || 'No se pudo actualizar el perfil.'

    if (err.status === 401) {
      auth.limpiarSesion()
      router.replace({ name: 'login' })
    }
  } finally {
    guardando.value = false
  }
}

async function cerrarSesion() {
  try {
    await auth.logout()
    router.replace({ name: 'login' })
  } catch {
    error.value = 'No se pudo cerrar sesión.'
  }
}

onMounted(cargarPerfil)
</script>

<template>
  <main class="profile-page">

    <header class="topbar">
      <RouterLink to="/contactos" class="brand">
        <span class="brand-icon">A</span>
        <span>Agenda<span class="brand-blue">Contactos</span></span>
      </RouterLink>

      <nav>
        <RouterLink to="/contactos" class="back-link">
          Mis contactos
        </RouterLink>

        <button class="logout-button" @click="cerrarSesion">
          Cerrar sesión
        </button>
      </nav>
    </header>

    <section class="profile-container">

      <div class="page-heading">
        <span class="eyebrow">CONFIGURACIÓN DE CUENTA</span>
        <h1>Mi perfil</h1>
        <p>Consulta y actualiza tu información personal.</p>
      </div>

      <div v-if="cargando" class="message-card">
        Cargando información del perfil...
      </div>

      <div v-else class="profile-card">

        <div class="avatar-section">

          <img
            v-if="perfil.foto"
            :src="perfil.foto"
            alt="Fotografía de perfil"
            class="avatar"
          />

          <div v-else class="avatar avatar-placeholder">
            {{ perfil.nombre_de_usuario.charAt(0).toUpperCase() }}
          </div>

          <div>
            <h2>{{ perfil.nombre_de_usuario }}</h2>
            <p>Usuario de Agenda de Contactos</p>
            <small>ID de usuario: {{ perfil.id }}</small>
          </div>

        </div>

        <div class="section-divider"></div>

        <form @submit.prevent="guardarCambios">

          <div class="form-group">
            <label for="nombre">Nombre de usuario</label>
            <input
              id="nombre"
              v-model="perfil.nombre_de_usuario"
              type="text"
              maxlength="50"
              required
            />
          </div>

          <h3 class="section-title">Cambiar contraseña</h3>

          <p class="section-description">
            Deja estos campos vacíos si deseas conservar tu contraseña actual.
          </p>

          <div class="form-group">
            <label for="password">Nueva contraseña</label>
            <input
              id="password"
              v-model="password"
              type="password"
              autocomplete="new-password"
              placeholder="Escribe una nueva contraseña"
            />
          </div>

          <div class="form-group">
            <label for="confirmar">Confirmar contraseña</label>
            <input
              id="confirmar"
              v-model="confirmarPassword"
              type="password"
              autocomplete="new-password"
              placeholder="Repite la nueva contraseña"
            />
          </div>

          <h3 class="section-title">Fotografía de perfil</h3>

          <div class="form-group">
            <label for="foto">Seleccionar fotografía nueva</label>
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
          </div>

          <button
            type="submit"
            class="save-button"
            :disabled="guardando"
          >
            {{ guardando ? 'Guardando...' : 'Guardar cambios' }}
          </button>

        </form>

      </div>

    </section>

  </main>
</template>

<style scoped>
.profile-page {
  min-height: 100vh;
  background: #f3f6fa;
  font-family: Arial, sans-serif;
  color: #26394d;
}

.topbar {
  min-height: 76px;
  padding: 0 7%;
  background: white;
  border-bottom: 1px solid #e7edf3;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.brand {
  display: flex;
  align-items: center;
  gap: 12px;
  color: #173b63;
  text-decoration: none;
  font-size: 21px;
  font-weight: bold;
}

.brand-icon {
  width: 39px;
  height: 39px;
  display: grid;
  place-items: center;
  background: #173b63;
  color: white;
  border-radius: 12px;
}

.brand-blue {
  color: #3986bd;
}

nav {
  display: flex;
  align-items: center;
  gap: 22px;
}

.back-link {
  color: #34516d;
  text-decoration: none;
  font-size: 14px;
  font-weight: bold;
}

.logout-button {
  padding: 10px 15px;
  background: white;
  border: 1px solid #dce4ec;
  color: #34516d;
  border-radius: 8px;
  cursor: pointer;
}

.profile-container {
  width: calc(100% - 36px);
  max-width: 700px;
  margin: 0 auto;
  padding: 50px 0;
}

.page-heading {
  margin-bottom: 28px;
}

.eyebrow {
  color: #3986bd;
  font-size: 11px;
  font-weight: bold;
  letter-spacing: 1.5px;
}

.page-heading h1 {
  color: #173b63;
  font-size: 32px;
  margin: 10px 0;
}

.page-heading p {
  color: #718096;
  font-size: 14px;
}

.profile-card,
.message-card {
  padding: 32px;
  background: white;
  border-radius: 16px;
  box-shadow: 0 8px 28px rgba(25, 55, 85, 0.06);
}

.avatar-section {
  display: flex;
  align-items: center;
  gap: 18px;
}

.avatar {
  width: 86px;
  height: 86px;
  border-radius: 50%;
  object-fit: cover;
  flex-shrink: 0;
}

.avatar-placeholder {
  display: grid;
  place-items: center;
  background: #e7f0f8;
  color: #173b63;
  font-size: 34px;
  font-weight: bold;
}

.avatar-section h2 {
  color: #173b63;
  margin: 0 0 7px;
  font-size: 20px;
}

.avatar-section p,
.avatar-section small {
  color: #718096;
  font-size: 13px;
  margin: 5px 0;
}

.section-divider {
  height: 1px;
  background: #edf1f5;
  margin: 28px 0;
}

.section-title {
  color: #173b63;
  font-size: 16px;
  margin: 28px 0 10px;
}

.section-description {
  color: #718096;
  font-size: 13px;
  margin-bottom: 20px;
}

.form-group {
  margin-bottom: 20px;
}

.form-group label {
  display: block;
  margin-bottom: 8px;
  color: #34495e;
  font-size: 13px;
  font-weight: bold;
}

.form-group input {
  box-sizing: border-box;
  width: 100%;
  padding: 13px;
  border: 1px solid #dce4ec;
  border-radius: 8px;
  background: #fbfcfe;
  outline: none;
}

.form-group input:focus {
  border-color: #3986bd;
}

.form-group small {
  display: block;
  color: #8995a2;
  font-size: 11px;
  margin-top: 8px;
}

.error-message,
.success-message {
  padding: 12px;
  border-radius: 8px;
  font-size: 13px;
  margin-bottom: 18px;
}

.error-message {
  background: #fff0f0;
  color: #bf3030;
}

.success-message {
  background: #edf9f0;
  color: #26743c;
}

.save-button {
  width: 100%;
  padding: 14px;
  border: none;
  border-radius: 9px;
  background: #173b63;
  color: white;
  font-weight: bold;
  cursor: pointer;
}

.save-button:hover {
  background: #245887;
}

.save-button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

@media (max-width: 520px) {
  .topbar {
    padding: 15px;
  }

  .brand {
    font-size: 16px;
  }

  nav {
    gap: 10px;
  }

  .back-link,
  .logout-button {
    font-size: 12px;
  }

  .profile-card {
    padding: 22px;
  }
}
</style>
