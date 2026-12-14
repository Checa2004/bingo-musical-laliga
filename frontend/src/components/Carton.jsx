import Cancion from './Cancion.jsx';

export default function Carton({ canciones = [], extraidos = [] }) {
  const idsExtraidos = new Set(extraidos.map(id => Number(id)));

  return (
    <div className="carton">
      {canciones.map(c => {
        const marcada = idsExtraidos.has(Number(c.id));
        return (
          <div
            key={c.id}
            className={`casilla-carton${marcada ? ' marcada' : ''}`}
            style={
              marcada
                ? {
                    outline: '3px solid #16a34a',
                    borderRadius: '12px',
                    backgroundColor: '#dcfce7',
                  }
                : undefined
            }
          >
            <Cancion cancion={c} marcada={marcada} />
          </div>
        );
      })}
    </div>
  );
}