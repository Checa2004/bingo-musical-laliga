export default function Cancion({ cancion, marcada = false }) {
  return (
    <article className={`cancion${marcada ? ' cancion-marcada' : ''}`}>
      <h2 className="cancion-titulo">{cancion.title}</h2>
      <p className="cancion-artista">{cancion.artist}</p>
    </article>
  );
}