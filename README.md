# TorneoHub

Plataforma web open-source y 100 % configurable en **Laravel 13**, **Tailwind CSS** y **Alpine.js** para organizar torneos multidisciplina de cualquier índole (deportivos, institucionales, intercolegiales, universitarios o barriales).

## Funcionalidades principales

- **Portal General y Novedades**: presentación configurable del torneo, feed de publicaciones con texto, múltiples fotos y videos, visor con zoom accesible y tabla general acumulada.
- **Tabla General basada en disciplinas finalizadas**: mientras una disciplina está en curso mantiene su tabla propia provisoria; solo impacta en la Tabla General cuando el administrador finaliza y cierra la disciplina.
- **Disciplinas configurables desde la interfaz**:
  - **Por puntos** (`points_match`): fútbol, básquet, handball, hockey, etc., con puntaje personalizable de victoria/empate/derrota.
  - **Por sets** (`sets_match`): vóley, pádel, tenis, con detalle por set.
  - **Ganador directo** (`winner_only`): disciplinas sin marcador numérico o por eliminación directa.
  - **Prueba cronometrada** (`timed_trial`): postas, atletismo, ciclismo o carreras con horario de salida, tiempo bruto, penalizaciones y tiempo oficial.
- **Generador automático de Fixture**: algoritmo todos-contra-todos (Berger) para cualquier cantidad de equipos (par o impar) + creación y edición manual de encuentros, instancias (clasificación, semifinal, tercer puesto, final, desempate) y horarios.
- **Equipos con usuario propio por equipo**:
  - Cada equipo cuenta con su cuenta de delegado para inscribir y editar sus participantes por disciplina, validar requisitos del plantel y subir novedades.
  - Reglas de inscripción configurables por disciplina: mínimo/máximo de titulares y suplentes, mínimos por género, roles obligatorios (ej. *Arquero*), foto de perfil y documentación adjunta con revisión de mesa de control.
- **Privacidad de imágenes configurable**: opción en Configuración para restringir la visualización de imágenes de publicaciones y fotos de perfil únicamente a usuarios con sesión iniciada (mostrando un cartel para contactar con el delegado del equipo).
- **Auditoría del sistema e impersonación**: registro de acciones realizadas por cuentas autenticadas y opción para que el administrador opere temporalmente como otro usuario.

## Requisitos

- PHP `>= 8.3`
- Composer
- Node.js `>= 20` y npm

## Instalación rápida

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

> En PowerShell de Windows, si la ejecución de scripts `.ps1` está restringida, ejecutá `npm.cmd install` y `npm.cmd run build`.

## Credenciales de demostración

Después de ejecutar `php artisan migrate --seed`:

| Rol | Correo | Contraseña |
| --- | --- | --- |
| Administrador | `admin@torneohub.local` | `admin12345` |
| Mesa de control | `mesa@torneohub.local` | `mesa12345` |
| Delegado Equipo Norte | `norte@torneohub.local` | `equipo12345` |
| Delegado Equipo Sur | `sur@torneohub.local` | `equipo12345` |
| Delegado Equipo Este | `este@torneohub.local` | `equipo12345` |
| Delegado Equipo Oeste | `oeste@torneohub.local` | `equipo12345` |

## Personalización

Ingresando como **Administrador** (ícono de engranaje en la cabecera):

1. Personalizá la **Apariencia** (paletas predeterminadas o color principal y de acento propios, estilo de barra superior, portada, bordes de tarjetas y fondo).
2. Editá título, subtítulo, organización, descripción, escala de puntos generales (ej. `100, 75, 50, 25, 10`), fecha límite de inscripción y privacidad de imágenes.
3. Creá o editá los equipos participantes (con color propio y cuenta de delegado).
4. Definí tus disciplinas con modalidad de puntuación y reglas de plantel a medida.

## Almacenamiento multimedia

Por defecto utiliza el disco local (`MEDIA_DISK=local` en `.env`), manteniendo las fotos, publicaciones y documentos privados dentro de `storage/app/private`. Opcionalmente soporta Cloudinary configurando `MEDIA_DISK=cloudinary` y las variables `CLOUDINARY_*`.

## Pruebas automatizadas

```bash
php artisan test
```
