
<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useRouter, RouterLink } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { apiFetch } from '../services/api'

const router = useRouter()
const auth = useAuthStore()

const contactos = ref([])
const busqueda = ref('')
const cargando = ref(false)
const guardando = ref(false)
const error = ref('')
const exito = ref('')
const modalAbierto = ref(false)
const modo = ref('crear')
const fotoInput = ref(null)

const formulario = reactive({
  id: null,
  nombre: '',
  apellido: '',
  telefono: '',
  email: '',
  direccion: '',
  notas: '',
  foto: null,
})

const headersAuth = () => ({
  Authorization: `Bearer ${auth.token}`,
})

const contactosFiltrados = computed(() => {
  const texto = busqueda.value.trim().toLowerCase()

  if (!texto) return contactos.value

  return contactos.value.filter((contacto) =>
    [
      contacto.nombre,
      contacto.apellido,
      contacto.telefono,
      contacto.email,
    ]
      .join(' ')
      .toLowerCase()
      .includes(texto),
  )
})

// ==========================================
// LISTAR CONTACTOS
// ==========================================

async function cargarContactos() {
  cargando.value = true
  error.value = ''

  try {
    const respuesta = await apiFetch('contactos/listar.php', {
      method: 'GET',
      headers: headersAuth(),
    })

    contactos.value = Array.isArray(respuesta.data)
      ? respuesta.data
      : []
  } catch (err) {
    if (err.status === 401) {
      auth.limpiarSesion()
      router.push({ name: 'login' })
      return
    }

    error.value = err.message || 'No se pudieron cargar los contactos.'
  } finally {
    cargando.value = false
  }
}

// ==========================================
// LIMPIAR FORMULARIO
// ==========================================

function limpiarFormulario() {
  Object.assign(formulario, {
    id: null,
    nombre: '',
    apellido: '',
    telefono: '',
    email: '',
    direccion: '',
    notas: '',
    foto: null,
  })

  if (fotoInput.value) {
    fotoInput.value.value = ''
  }
}

// ==========================================
// NUEVO CONTACTO
// ==========================================

function abrirNuevo() {
  limpiarFormulario()
  modo.value = 'crear'
  error.value = ''
  modalAbierto.value = true
}

// ==========================================
// CONSULTAR Y EDITAR CONTACTO
// ==========================================

async function abrirEditar(contacto) {
  error.value = ''

  try {
    const respuesta = await apiFetch(
      `contactos/detalle.php?id=${contacto.id}`,
      {
        method: 'GET',
        headers: headersAuth(),
      },
    )

    const datos = respuesta.data

    limpiarFormulario()

    Object.assign(formulario, {
      id: datos.id,
      nombre: datos.nombre || '',
      apellido: datos.apellido || '',
      telefono: datos.telefono || '',
      email: datos.email || '',
      direccion: datos.direccion || '',
      notas: datos.notas || '',
    })

    modo.value = 'editar'
    modalAbierto.value = true

  } catch (err) {
    error.value = err.message || 'No se pudo consultar el contacto.'
  }
}

// ==========================================
// SELECCIONAR FOTOGRAFÍA
// ==========================================

function seleccionarFoto(event) {
  const archivo = event.target.files?.[0]

  if (!archivo) {
    formulario.foto = null
    return
  }

  const formatos = ['image/jpeg', 'image/png', 'image/webp']

  if (!formatos.includes(archivo.type)) {
    error.value = 'Formato de imagen no permitido.'
    event.target.value = ''
    formulario.foto = null
    return
  }

  if (archivo.size > 5 * 1024 * 1024) {
    error.value = 'La imagen no puede superar los 5 MB.'
    event.target.value = ''
    formulario.foto = null
    return
  }

  error.value = ''
  formulario.foto = archivo
}

// ==========================================
// CREAR O ACTUALIZAR CONTACTO
// ==========================================

async function guardarContacto() {
  error.value = ''
  exito.value = ''

  if (!formulario.nombre.trim() || !formulario.telefono.trim()) {
    error.value = 'Nombre y teléfono son obligatorios.'
    return
  }

  if (modo.value === 'crear' && !formulario.foto) {
    error.value = 'Debes seleccionar una fotografía.'
    return
  }

  guardando.value = true

  try {
    const datos = new FormData()

    if (modo.value === 'editar') {
      datos.append('id', formulario.id)
    }

    datos.append('nombre', formulario.nombre.trim())
    datos.append('apellido', formulario.apellido)
    datos.append('telefono', formulario.telefono.trim())
    datos.append('email', formulario.email)
    datos.append('direccion', formulario.direccion)
    datos.append('notas', formulario.notas)

    if (formulario.foto) {
      datos.append('foto', formulario.foto)
    }

    const endpoint = modo.value === 'crear'
      ? 'contactos/crear.php'
      : 'contactos/actualizar.php'

    const respuesta = await apiFetch(endpoint, {
      method: 'POST',
      headers: headersAuth(),
      body: datos,
    })

    exito.value = respuesta.message
    modalAbierto.value = false
    limpiarFormulario()

    await cargarContactos()

  } catch (err) {
    error.value = err.message || 'No se pudo guardar el contacto.'
  } finally {
    guardando.value = false
  }
}

// ==========================================
// ELIMINAR CONTACTO
// ==========================================

async function eliminarContacto(contacto) {
  const confirmar = window.confirm(
    `¿Seguro que deseas eliminar a ${contacto.nombre} ${contacto.apellido || ''}?`,
  )

  if (!confirmar) return

  error.value = ''
  exito.value = ''

  try {
    const respuesta = await apiFetch('contactos/eliminar.php', {
      method: 'POST',
      headers: headersAuth(),
      body: JSON.stringify({
        id: contacto.id,
      }),
    })

    exito.value = respuesta.message

    await cargarContactos()

  } catch (err) {
    error.value = err.message || 'No se pudo eliminar el contacto.'
  }
}

// ==========================================
// CERRAR SESIÓN
// ==========================================

async function cerrarSesion() {
  try {
    await auth.logout()
    router.push({ name: 'login' })
  } catch (err) {
    error.value = err.message || 'No se pudo cerrar sesión.'
  }
}

onMounted(cargarContactos)
</script>

<template>
  <div class="contacts-page">

    <header class="topbar">
      <RouterLink to="/contactos" class="brand">
        <span class="brand-icon">A</span>
        <span>Agenda<span class="brand-blue">Contactos</span></span>
      </RouterLink>

      <nav class="navigation">
        <RouterLink to="/perfil" class="profile-link">
          Mi perfil
        </RouterLink>

        <button class="logout-button" @click="cerrarSesion">
          Cerrar sesión
        </button>
      </nav>
    </header>

    <main class="main-content">

      <section class="welcome-section">
        <div>
          <span class="eyebrow">MI ORGANIZACIÓN PERSONAL</span>
          <h1>Mis contactos</h1>
          <p>Administra y organiza toda tu información.</p>
        </div>

        <button class="add-button" @click="abrirNuevo">
          + Nuevo contacto
        </button>
      </section>

      <section class="toolbar">
        <input
          v-model="busqueda"
          type="search"
          placeholder="Buscar por nombre, teléfono o correo..."
          aria-label="Buscar contactos"
        />

        <span class="contact-count">
          {{ contactosFiltrados.length }}
          {{ contactosFiltrados.length === 1 ? 'contacto' : 'contactos' }}
        </span>
      </section>

      <div v-if="error" class="alert error-alert" role="alert">
        {{ error }}
      </div>

      <div v-if="exito" class="alert success-alert" role="status">
        {{ exito }}
      </div>

      <div v-if="cargando" class="loading">
        Cargando contactos...
      </div>

      <section
        v-else-if="contactosFiltrados.length === 0"
        class="empty-state"
      >
        <div class="empty-icon">◎</div>
        <h2>{{ busqueda ? 'Sin resultados' : 'Tu agenda está vacía' }}</h2>
        <p>
          {{
            busqueda
              ? 'No encontramos contactos con esa búsqueda.'
              : 'Comienza agregando tu primer contacto.'
          }}
        </p>

        <button
          v-if="!busqueda"
          class="add-button"
          @click="abrirNuevo"
        >
          Agregar contacto
        </button>
      </section>

      <section v-else class="contacts-grid">

        <article
          v-for="contacto in contactosFiltrados"
          :key="contacto.id"
          class="contact-card"
        >

          <div class="contact-top">
            <img
              v-if="contacto.foto"
              :src="contacto.foto"
              :alt="`Fotografía de ${contacto.nombre}`"
              class="contact-photo"
            />

            <div v-else class="contact-placeholder">
              {{ contacto.nombre?.charAt(0)?.toUpperCase() || '?' }}
            </div>

            <div class="contact-info">
              <h3>{{ contacto.nombre }} {{ contacto.apellido }}</h3>
              <p>{{ contacto.telefono }}</p>
            </div>
          </div>

          <div class="contact-details">
            <p v-if="contacto.email">
              <strong>Correo:</strong> {{ contacto.email }}
            </p>

            <p v-if="contacto.direccion">
              <strong>Dirección:</strong> {{ contacto.direccion }}
            </p>

            <p v-if="contacto.notas">
              {{ contacto.notas }}
            </p>
          </div>

          <div class="card-actions">
            <button
              class="edit-button"
              @click="abrirEditar(contacto)"
            >
              Editar
            </button>

            <button
              class="delete-button"
              @click="eliminarContacto(contacto)"
            >
              Eliminar
            </button>
          </div>

        </article>

      </section>

    </main>

    <!-- FORMULARIO CREAR / EDITAR -->

    <div
      v-if="modalAbierto"
      class="modal-overlay"
      @click.self="modalAbierto = false"
    >
      <section class="modal-card">

        <div class="modal-heading">
          <div>
            <span class="eyebrow">AGENDA DE CONTACTOS</span>
            <h2>
              {{ modo === 'crear' ? 'Nuevo contacto' : 'Editar contacto' }}
            </h2>
          </div>

          <button
            class="close-button"
            type="button"
            @click="modalAbierto = false"
          >
            ×
          </button>
        </div>

        <form @submit.prevent="guardarContacto">

          <div class="form-grid">

            <div class="form-group">
              <label for="nombre">Nombre *</label>
              <input
                id="nombre"
                v-model="formulario.nombre"
                type="text"
                maxlength="100"
                required
              />
            </div>

            <div class="form-group">
              <label for="apellido">Apellido</label>
              <input
                id="apellido"
                v-model="formulario.apellido"
                type="text"
                maxlength="100"
              />
            </div>

            <div class="form-group">
              <label for="telefono">Teléfono *</label>
              <input
                id="telefono"
                v-model="formulario.telefono"
                type="tel"
                maxlength="20"
                required
              />
            </div>

            <div class="form-group">
              <label for="email">Correo electrónico</label>
              <input
                id="email"
                v-model="formulario.email"
                type="email"
                maxlength="120"
              />
            </div>

            <div class="form-group full-width">
              <label for="direccion">Dirección</label>
              <input
                id="direccion"
                v-model="formulario.direccion"
                type="text"
                maxlength="255"
              />
            </div>

            <div class="form-group full-width">
              <label for="notas">Notas</label>
              <textarea
                id="notas"
                v-model="formulario.notas"
                rows="3"
              ></textarea>
            </div>

            <div class="form-group full-width">
              <label for="foto">
                Fotografía {{ modo === 'crear' ? '*' : '(opcional)' }}
              </label>

              <input
                id="foto"
                ref="fotoInput"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                :required="modo === 'crear'"
                @change="seleccionarFoto"
              />

              <small>JPG, PNG o WEBP. Máximo 5 MB.</small>
            </div>

          </div>

          <div v-if="error" class="alert error-alert" role="alert">
            {{ error }}
          </div>

          <div class="modal-actions">
            <button
              type="button"
              class="cancel-button"
              @click="modalAbierto = false"
            >
              Cancelar
            </button>

            <button
              type="submit"
              class="save-button"
              :disabled="guardando"
            >
              {{ guardando ? 'Guardando...' : 'Guardar contacto' }}
            </button>
          </div>

        </form>

      </section>
    </div>

  </div>
</template>

<style scoped>
.contacts-page {
  min-height: 100vh;
  background: #f3f6fa;
  color: #26394d;
  font-family: Arial, sans-serif;
}

.topbar {
  min-height: 76px;
  padding: 0 7%;
  background: white;
  display: flex;
  align-items: center;
  justify-content: space-between;
  border-bottom: 1px solid #e7edf3;
}

.brand {
  display: flex;
  align-items: center;
  gap: 12px;
  color: #173b63;
  font-size: 21px;
  font-weight: bold;
  text-decoration: none;
}

.brand-blue {
  color: #3986bd;
}

.brand-icon {
  width: 39px;
  height: 39px;
  border-radius: 12px;
  background: #173b63;
  color: white;
  display: grid;
  place-items: center;
}

.navigation {
  display: flex;
  align-items: center;
  gap: 24px;
}

.profile-link {
  color: #34516d;
  text-decoration: none;
  font-size: 14px;
  font-weight: 600;
}

.logout-button,
.cancel-button,
.edit-button,
.delete-button {
  padding: 10px 15px;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
}

.logout-button {
  border: 1px solid #dce4ec;
  background: white;
  color: #34516d;
}

.main-content {
  max-width: 1150px;
  margin: 0 auto;
  padding: 55px 25px;
}

.welcome-section {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
  margin-bottom: 35px;
}

.eyebrow {
  color: #3986bd;
  font-size: 11px;
  letter-spacing: 1.5px;
  font-weight: bold;
}

.welcome-section h1 {
  margin: 10px 0;
  font-size: 33px;
  color: #173b63;
}

.welcome-section p {
  color: #718096;
  margin: 0;
  font-size: 14px;
}

.add-button,
.save-button {
  border: none;
  border-radius: 9px;
  padding: 13px 19px;
  background: #173b63;
  color: white;
  font-weight: bold;
  cursor: pointer;
}

.add-button:hover,
.save-button:hover {
  background: #245887;
}

.toolbar {
  display: flex;
  align-items: center;
  gap: 20px;
  margin-bottom: 25px;
}

.toolbar input {
  flex: 1;
  min-width: 0;
  padding: 14px;
  border: 1px solid #dce4ec;
  border-radius: 9px;
  outline: none;
  background: white;
}

.toolbar input:focus {
  border-color: #3986bd;
}

.contact-count {
  color: #718096;
  font-size: 13px;
}

.contacts-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(275px, 1fr));
  gap: 20px;
}

.contact-card {
  background: white;
  border: 1px solid #e7edf3;
  border-radius: 14px;
  padding: 21px;
  box-shadow: 0 5px 18px rgba(25, 55, 85, 0.04);
}

.contact-top {
  display: flex;
  align-items: center;
  gap: 14px;
}

.contact-photo,
.contact-placeholder {
  width: 58px;
  height: 58px;
  border-radius: 50%;
  object-fit: cover;
  flex-shrink: 0;
}

.contact-placeholder {
  display: grid;
  place-items: center;
  background: #e7f0f8;
  color: #173b63;
  font-size: 24px;
  font-weight: bold;
}

.contact-info h3 {
  margin: 0 0 7px;
  color: #173b63;
  font-size: 17px;
}

.contact-info p {
  margin: 0;
  color: #718096;
  font-size: 13px;
}

.contact-details {
  min-height: 85px;
  margin-top: 20px;
  color: #66788b;
  font-size: 13px;
  overflow-wrap: anywhere;
}

.contact-details p {
  margin: 9px 0;
}

.card-actions {
  display: flex;
  gap: 10px;
  border-top: 1px solid #edf1f5;
  padding-top: 16px;
}

.edit-button {
  flex: 1;
  background: #edf5fb;
  border: 1px solid #d8e8f5;
  color: #276b9e;
}

.delete-button {
  flex: 1;
  background: #fff0f0;
  border: 1px solid #f5dada;
  color: #bd4646;
}

.empty-state,
.loading {
  text-align: center;
  padding: 65px 20px;
  background: white;
  border-radius: 14px;
  color: #718096;
}

.empty-state h2 {
  color: #173b63;
}

.empty-icon {
  font-size: 45px;
  color: #3986bd;
}

.empty-state p {
  margin-bottom: 25px;
}

.alert {
  padding: 13px;
  margin-bottom: 20px;
  border-radius: 8px;
  font-size: 13px;
}

.error-alert {
  background: #fff0f0;
  color: #bf3030;
}

.success-alert {
  background: #edf9f0;
  color: #26743c;
}

.modal-overlay {
  position: fixed;
  inset: 0;
  z-index: 20;
  background: rgba(20, 35, 50, 0.55);
  display: flex;
  justify-content: center;
  align-items: center;
  overflow-y: auto;
  padding: 20px;
}

.modal-card {
  width: 100%;
  max-width: 620px;
  background: white;
  border-radius: 17px;
  padding: 28px;
  margin: auto;
}

.modal-heading {
  display: flex;
  justify-content: space-between;
  margin-bottom: 25px;
}

.modal-heading h2 {
  color: #173b63;
  margin: 10px 0 0;
}

.close-button {
  border: none;
  background: none;
  color: #718096;
  font-size: 29px;
  cursor: pointer;
  align-self: flex-start;
}

.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}

.form-group {
  min-width: 0;
}

.form-group label {
  display: block;
  font-size: 13px;
  font-weight: 600;
  margin-bottom: 8px;
  color: #34495e;
}

.form-group input,
.form-group textarea {
  width: 100%;
  box-sizing: border-box;
  padding: 12px;
  border: 1px solid #dce4ec;
  border-radius: 8px;
  background: #fbfcfe;
  outline: none;
  font-family: Arial, sans-serif;
}

.form-group input:focus,
.form-group textarea:focus {
  border-color: #3986bd;
}

.form-group small {
  display: block;
  margin-top: 7px;
  color: #8995a2;
  font-size: 11px;
}

.full-width {
  grid-column: 1 / -1;
}

.modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 12px;
  margin-top: 25px;
}

.cancel-button {
  background: white;
  border: 1px solid #dce4ec;
  color: #526477;
}

.save-button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

@media (max-width: 600px) {
  .topbar {
    padding: 15px 18px;
  }

  .brand {
    font-size: 17px;
  }

  .navigation {
    gap: 10px;
  }

  .profile-link {
    font-size: 12px;
  }

  .logout-button {
    padding: 9px;
    font-size: 12px;
  }

  .main-content {
    padding: 35px 17px;
  }

  .welcome-section {
    align-items: flex-start;
    flex-direction: column;
  }

  .welcome-section h1 {
    font-size: 27px;
  }

  .toolbar {
    align-items: stretch;
    flex-direction: column;
    gap: 10px;
  }

  .form-grid {
    grid-template-columns: 1fr;
  }

  .full-width {
    grid-column: auto;
  }
}
</style>
