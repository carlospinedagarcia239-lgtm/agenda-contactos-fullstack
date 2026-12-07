
let apiUrlPromise = null;

// Obtener la dirección de la API desde config.json
async function obtenerApiUrl() {
  if (!apiUrlPromise) {
    apiUrlPromise = fetch(`${import.meta.env.BASE_URL}config.json`, {
      cache: 'no-store',
    })
      .then(async (respuesta) => {
        if (!respuesta.ok) {
          throw new Error('No se pudo cargar config.json')
        }

        const configuracion = await respuesta.json()

        if (
          typeof configuracion.API_URL !== 'string' ||
          !configuracion.API_URL.trim()
        ) {
          throw new Error('La dirección de la API no está configurada.')
        }

        return configuracion.API_URL.replace(/\/+$/, '')
      })
      .catch((error) => {
        apiUrlPromise = null
        throw error
      })
  }

  return apiUrlPromise
}

// Función central para realizar peticiones HTTP
export async function apiFetch(endpoint, options = {}) {
  const apiUrl = await obtenerApiUrl()

  const ruta = endpoint.replace(/^\/+/, '')
  const headers = new Headers(options.headers || {})

  if (
    options.body &&
    !(options.body instanceof FormData) &&
    !headers.has('Content-Type')
  ) {
    headers.set('Content-Type', 'application/json')
  }

  const respuesta = await fetch(`${apiUrl}/${ruta}`, {
    ...options,
    headers,
  })

  let datos = null

  const texto = await respuesta.text()

  if (texto) {
    try {
      datos = JSON.parse(texto)
    } catch {
      throw new Error('El servidor no devolvió una respuesta JSON válida.')
    }
  }

  if (!respuesta.ok) {
    const error = new Error(
      datos?.message || `Error HTTP ${respuesta.status}`,
    )

    error.status = respuesta.status
    error.data = datos

    throw error
  }

  return datos
}
