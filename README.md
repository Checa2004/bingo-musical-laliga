# Bingo LaLiga (Bingo Musical)

Aplicación web interactiva de **Bingo LaLiga** construida con **React + Vite** en el frontend y **PHP + Docker + Supabase** en el backend. Permite generar cartones de 3×3 filtrados por zona/emoción y categorías, extraer bolas sin repetición y comprobar automáticamente **línea** y **bingo**.

## Arquitectura y estructura del proyecto

* **Backend (PHP / Apache / Docker)**
  * `backend/public/api/partida.php`: endpoint REST (`POST`) que gestiona las acciones `nueva`, `extraer` y `comprobar`.
  * `backend/lib/juego.php`: lógica del juego (filtrado de catálogo, generación de cartón 3×3 con respaldo si la zona tiene menos de 9 equipos, extracción de bolas, casillas marcadas y detección de línea y bingo).
  * `backend/lib/bootstrap.php` y `backend/lib/catalogo.php`: inicialización, validación y consulta del catálogo desde Supabase.
  * `compose.yaml`: orquestación del servicio web con Docker.
* **Frontend (React / Vite)**
  * `frontend/src/App.jsx`: estado general de la partida y controles (`Nueva partida`, `Sacar bola`, `Comprobar cartón`).
  * `frontend/src/api/partida.js`: cliente HTTP para comunicarse con `/api/partida.php`.
  * `frontend/src/components/SelectorEmocion.jsx`: selección de zona/emoción y categorías.
  * `frontend/src/components/Carton.jsx` y `frontend/src/components/Cancion.jsx`: renderizado del tablero 3×3 y resaltado visual de las casillas extraídas.
  * `frontend/src/App.css`: estilos de la interfaz.
  * `frontend/vite.config.js`: configuración de Vite y proxy de `/api` hacia el backend.
* **Pruebas**
  * `tests/juego_test.php`: pruebas unitarias de la lógica del juego en PHP.

## Puesta en marcha en local

### 1. Levantar el backend con Docker

Desde la raíz del proyecto:

```powershell
docker compose up -d