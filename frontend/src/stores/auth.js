
import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { apiFetch } from '../services/api.js'

export const useAuthStore = defineStore('auth', () => {
  // Recuperar sesión existente
  const token = ref(sessionStorage.getItem('agenda_token') || '')

  const usuarioGuardado = sessionStorage.getItem('agenda_usuario')

  const usuario = ref(null)

  try {
    usuario.value = usuarioGuardado
      ? JSON.parse(usuarioGuardado)
      : null
  } catch {
    sessionStorage.removeItem('agenda_usuario')
  }

  const autenticado = computed(() => Boolean(token.value))

  // Guardar sesión
  function guardarSesion(nuevoToken, datosUsuario) {
    token.value = nuevoToken
    usuario.value = datosUsuario

    sessionStorage.setItem('agenda_token', nuevoToken)
    sessionStorage.setItem(
      'agenda_usuario',
      JSON.stringify(datosUsuario),
    )
  }

  // Limpiar sesión local
  function limpiarSesion() {
    token.value = ''
    usuario.value = null

    sessionStorage.removeItem('agenda_token')
    sessionStorage.removeItem('agenda_usuario')
  }

  // Iniciar sesión
  async function login(nombre_de_usuario, password) {
    const respuesta = await apiFetch('auth/login.php', {
      method: 'POST',
      body: JSON.stringify({
        nombre_de_usuario,
        password,
      }),
    })

    if (!respuesta.success || !respuesta.token || !respuesta.usuario) {
      throw new Error(respuesta.message || 'No fue posible iniciar sesión.')
    }

    guardarSesion(respuesta.token, respuesta.usuario)

    return respuesta
  }

  // Consultar perfil del usuario autenticado
  async function cargarPerfil() {
    if (!token.value) {
      limpiarSesion()
      return null
    }

    try {
      const respuesta = await apiFetch('auth/perfil.php', {
        method: 'GET',
        headers: {
          Authorization: `Bearer ${token.value}`,
        },
      })

      if (!respuesta.success || !respuesta.data) {
        throw new Error('No fue posible recuperar el perfil.')
      }

      usuario.value = respuesta.data

      sessionStorage.setItem(
        'agenda_usuario',
        JSON.stringify(usuario.value),
      )

      return usuario.value
    } catch (error) {
      if (error.status === 401) {
        limpiarSesion()
      }

      throw error
    }
  }

  // Cerrar sesión
  async function logout() {
    try {
      if (token.value) {
        await apiFetch('auth/logout.php', {
          method: 'POST',
          headers: {
            Authorization: `Bearer ${token.value}`,
          },
          body: JSON.stringify({}),
        })
      }
    } finally {
      limpiarSesion()
    }
  }

  return {
    token,
    usuario,
    autenticado,
    login,
    logout,
    cargarPerfil,
    limpiarSesion,
  }
})
