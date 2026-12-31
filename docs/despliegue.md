# Despliegue a twobrothers.lunaweb.com.mx

Cada push a `main` corre las pruebas y, si pasan (estilo y tipos se revisan en el job `quality`, que no bloquea), el job `deploy` de `.github/workflows/tests.yml` sube el proyecto y ejecuta las migraciones sobre producción.

## Configuración (una sola vez, antes del primer push)

1. **Base de datos:** crea una nueva y vacía en hPanel. No reutilices una que ya tenga datos.
2. **Llave SSH** (en tu PC, sin contraseña): `ssh-keygen -t ed25519 -f "$HOME\.ssh\twobrothers_deploy"`. Agrega el `.pub` en hPanel > Avanzado > Acceso SSH.
3. **GitHub > Settings > Secrets and variables > Actions:**
   - `SSH_HOST`, `SSH_PORT`, `SSH_USER`: los de hPanel > Acceso SSH.
   - `SSH_KEY`: el contenido de la llave privada `twobrothers_deploy`.
   - `SSH_KNOWN_HOSTS`: la salida de `ssh-keyscan -p PUERTO HOST`.
4. **`.env` en el servidor:** créalo en `domains/twobrothers.lunaweb.com.mx/.env` (fuera de `public_html`), partiendo de `.env.example`:
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://twobrothers.lunaweb.com.mx`
   - `APP_KEY`: genérala con `php artisan key:generate --show`
   - `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`

## Después del primer despliegue

Por SSH, una sola vez. Crea roles y usuario inicial, y en el mismo comando le pone una contraseña aleatoria que se muestra una sola vez (guárdala):

```sh
cd domains/twobrothers.lunaweb.com.mx && /opt/alt/php84/usr/bin/php artisan db:seed --force && /opt/alt/php84/usr/bin/php artisan tinker --execute='$p = Illuminate\Support\Str::password(16); App\Models\User::first()->update(["password" => Illuminate\Support\Facades\Hash::make($p)]); echo $p, PHP_EOL;'
```

## Respaldo

El `public_html` anterior está en `~/backups/twobrothers-public_html` del servidor.
