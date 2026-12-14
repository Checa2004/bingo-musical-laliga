import { useEffect, useState } from 'react';
import Carton from './components/Carton.jsx';
import SelectorEmocion from './components/SelectorEmocion.jsx';
import {
  iniciarPartida,
  extraerBolaPartida,
  comprobarEstadoPartida,
} from './api/partida.js';

export default function App() {
  const [emotion, setEmotion] = useState('norte');
  const [themes, setThemes] = useState([]);
  const [carton, setCarton] = useState([]);
  const [extraidos, setExtraidos] = useState([]);
  const [ultimaBola, setUltimaBola] = useState(null);
  const [linea, setLinea] = useState(false);
  const [bingo, setBingo] = useState(false);
  const [mensajeComprobacion, setMensajeComprobacion] = useState('');
  const [cargando, setCargando] = useState(true);
  const [ocupado, setOcupado] = useState(false);
  const [error, setError] = useState('');

  async function cargarNuevaPartida(nuevaEmotion, nuevosThemes = [], esInicial = false) {
    if (esInicial) {
      setCargando(true);
    } else {
      setOcupado(true);
    }
    setError('');
    setMensajeComprobacion('');
    setEmotion(nuevaEmotion);
    setThemes(nuevosThemes);

    try {
      const partida = await iniciarPartida({
        emotion: nuevaEmotion,
        themes: nuevosThemes,
      });
      setEmotion(partida.emotion ?? nuevaEmotion);
      setThemes(partida.themes ?? nuevosThemes);
      setCarton(partida.carton ?? []);
      setExtraidos(partida.extraidos ?? []);
      setUltimaBola(null);
      setLinea(Boolean(partida.linea));
      setBingo(Boolean(partida.bingo));
    } catch (e) {
      setError(e.message || 'No se pudo iniciar la partida');
    } finally {
      if (esInicial) {
        setCargando(false);
      } else {
        setOcupado(false);
      }
    }
  }

  useEffect(() => {
    cargarNuevaPartida('norte', [], true);
  }, []);

  function manejarCambioEmocion(evento) {
    const valor = evento?.target?.value ?? evento;
    if (typeof valor === 'string' && valor.trim() !== '') {
      cargarNuevaPartida(valor.trim(), themes, false);
    }
  }

  function manejarCambioTemas(nuevosThemes) {
    cargarNuevaPartida(emotion, nuevosThemes, false);
  }

  async function manejarSacarBola() {
    if (ocupado || carton.length === 0 || bingo) return;
    setOcupado(true);
    setError('');
    setMensajeComprobacion('');

    try {
      const res = await extraerBolaPartida({ carton, extraidos });
      if (res.bola) {
        setUltimaBola(res.bola);
      }
      setExtraidos(res.extraidos ?? extraidos);
      setLinea(Boolean(res.linea));
      setBingo(Boolean(res.bingo));
    } catch (e) {
      setError(e.message || 'No se pudo extraer bola');
    } finally {
      setOcupado(false);
    }
  }

  async function manejarComprobar() {
    if (ocupado || carton.length === 0) return;
    setOcupado(true);
    setError('');

    try {
      const res = await comprobarEstadoPartida({ carton, extraidos });
      const hayLinea = Boolean(res.linea);
      const hayBingo = Boolean(res.bingo);
      setLinea(hayLinea);
      setBingo(hayBingo);

      if (hayBingo) {
        setMensajeComprobacion('¡BINGO! Has completado las 9 casillas del cartón.');
      } else if (hayLinea) {
        setMensajeComprobacion('¡LÍNEA! Has completado una fila, columna o diagonal.');
      } else {
        setMensajeComprobacion(
          `Comprobado (${extraidos.length} bolas extraídas): aún no hay línea ni bingo.`
        );
      }
    } catch (e) {
      setError(e.message || 'No se pudo comprobar el cartón');
    } finally {
      setOcupado(false);
    }
  }

  return (
    <main className="contenedor">
      <h1>Bingo LaLiga</h1>

      <SelectorEmocion
        value={emotion}
        themes={themes}
        onChange={manejarCambioEmocion}
        onThemesChange={manejarCambioTemas}
        disabled={cargando || ocupado}
      />

      <div className="controles-partida">
        <button
          type="button"
          onClick={() => cargarNuevaPartida(emotion, themes, false)}
          disabled={cargando || ocupado}
        >
          Nueva partida
        </button>
        <button
          type="button"
          onClick={manejarSacarBola}
          disabled={cargando || ocupado || bingo}
        >
          Sacar bola
        </button>
        <button
          type="button"
          onClick={manejarComprobar}
          disabled={cargando || ocupado}
        >
          Comprobar cartón
        </button>
      </div>

      {ultimaBola && (
        <p className="ultima-bola" role="status">
          Última bola: <strong>{ultimaBola.title}</strong> ({ultimaBola.artist}) — Extraídas:{' '}
          {extraidos.length}
        </p>
      )}

      {(linea || bingo || mensajeComprobacion) && (
        <p className="estado-premio" role="status">
          {mensajeComprobacion ||
            (bingo
              ? '¡BINGO! Cartón completado.'
              : '¡LÍNEA! Fila, columna o diagonal completada.')}
        </p>
      )}

      {cargando && <p role="status">Cargando partida...</p>}
      {error && (
        <p className="aviso error" role="alert">
          {error}
        </p>
      )}
      {!cargando && !error && <Carton canciones={carton} extraidos={extraidos} />}
    </main>
  );
}