import { useState } from 'react';
import { postJson } from '../lib/api.js';
import { EMOCIONES, TEMAS } from '../lib/emociones.js';

export default function SelectorEmocion({
  value,
  themes,
  onChange,
  onThemesChange,
  disabled = false,
}) {
  const [emotionLocal, setEmotionLocal] = useState('norte');
  const [temasLocal, setTemasLocal] = useState([]);
  const [mensaje, setMensaje] = useState('');

  const emotionActual = value ?? emotionLocal;
  const temasActuales = themes ?? temasLocal;

  function manejarCambioZona(evento) {
    const nuevaZona = evento.target.value;
    setEmotionLocal(nuevaZona);
    if (onChange) {
      onChange(nuevaZona);
    }
  }

  function alternarTema(slug) {
    const nuevosTemas = temasActuales.includes(slug)
      ? temasActuales.filter(t => t !== slug)
      : [...temasActuales, slug];

    setTemasLocal(nuevosTemas);
    if (onThemesChange) {
      onThemesChange(nuevosTemas);
    }
  }

  async function enviar(evento) {
    evento.preventDefault();
    try {
      const datos = await postJson('/api/disponibilidad.php', {
        emotion: emotionActual,
        themes: temasActuales,
      });
      setMensaje(`PHP acepta «${datos.emotion}»`);
    } catch (e) {
      setMensaje(`Error ${e.status}: ${e.message}`);
    }
  }

  return (
    <form className="tarjeta" onSubmit={enviar}>
      <label htmlFor="emotion">Zona / Emoción</label>
      <select
        id="emotion"
        value={emotionActual}
        onChange={manejarCambioZona}
        disabled={disabled}
      >
        {EMOCIONES.map(e => (
          <option key={e.slug} value={e.slug}>{e.nombre}</option>
        ))}
        <option value="feliz">No válida (provoca un 422)</option>
      </select>

      <fieldset disabled={disabled}>
        <legend>Categorías</legend>
        {TEMAS.map(t => (
          <label key={t.slug} className="chip">
            <input
              type="checkbox"
              checked={temasActuales.includes(t.slug)}
              onChange={() => alternarTema(t.slug)}
            />
            {t.nombre}
          </label>
        ))}
      </fieldset>

      <button type="submit" disabled={disabled}>Comprobar con PHP</button>
      {mensaje && <p role="status">{mensaje}</p>}
    </form>
  );
}