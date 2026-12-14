const API_PARTIDA_URL = '/api/partida.php';

async function peticionPartida(payload) {
  const response = await fetch(API_PARTIDA_URL, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
    },
    body: JSON.stringify(payload),
  });

  const data = await response.json();

  if (!response.ok || data.ok === false) {
    const mensaje =
      data?.error?.message || `Error HTTP ${response.status} al comunicarse con la partida`;
    const error = new Error(mensaje);
    error.code = data?.error?.code || 'api_error';
    error.status = response.status;
    throw error;
  }

  return data.data ?? data;
}

export function iniciarPartida({ emotion, themes = [] }) {
  return peticionPartida({
    action: 'nueva',
    emotion,
    themes,
  });
}

export function extraerBolaPartida({ carton, extraidos = [] }) {
  return peticionPartida({
    action: 'extraer',
    carton,
    extraidos,
  });
}

export function comprobarEstadoPartida({ carton, extraidos = [] }) {
  return peticionPartida({
    action: 'comprobar',
    carton,
    extraidos,
  });
}