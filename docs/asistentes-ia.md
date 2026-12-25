# Acceso para asistentes de IA (MCP)

La web tiene un servidor MCP en `/mcp`. Permite que un asistente, por ejemplo Claude, consulte y cambie el contenido de la web cuando se le pide. Sin un token válido no responde nada.

## Crear un acceso

1. Entra en el panel con un usuario `super_admin`.
2. Abre **Sistema → Accesos para asistentes** y pulsa **Crear acceso**.
3. Escribe un nombre que identifique al asistente y elige cuándo caduca. Activa **Puede cambiar el contenido** solo si lo necesita: sin esa opción, el acceso es de solo lectura.
4. Copia el token en ese momento: no se vuelve a mostrar. Trátalo como una contraseña.

El acceso deja de funcionar al caducar, al pulsar **Anular** o si la persona que lo creó deja de ser `super_admin`.

## Qué datos se ponen

Todos los programas piden lo mismo, aunque cambie el nombre del campo:

| Dato | Valor | Para qué sirve |
| --- | --- | --- |
| Nombre | `agc-web` | Identifica la conexión. Puede ser otro. |
| Tipo | HTTP (*Streamable HTTP*) | La web es un servidor remoto. No hay que instalar nada. |
| Dirección | `https://<dominio>/mcp` | Con `/mcp` al final. |
| Cabecera | `Authorization: Bearer <token>` | Es la llave. `Bearer` y el espacio son obligatorios. |

Al cambiar el dominio de la web, cambia también la dirección en cada programa.

## Guardar el token en el ordenador

Los programas que se configuran con un archivo o un comando leen el token de la variable `AGC_MCP_TOKEN`. Así no queda escrito en la configuración ni en el historial de la terminal:

```bash
read -rs AGC_MCP_TOKEN && export AGC_MCP_TOKEN
```

Pega el token y pulsa Enter; no se muestra nada. La variable dura mientras esa terminal esté abierta. Abre el programa desde esa misma terminal, también Cursor (`cursor`) y VS Code (`code`): si ya estaba abierto o se abre desde su icono, no ve la variable.

## Conectar cada programa

### Claude (web, escritorio y móvil)

1. En claude.ai, abre los conectores y elige **Add custom connector**.
2. Escribe la dirección y pulsa **Continue**.
3. En **Sign-in method** elige **API key**, pega el token y, en **Send as**, elige **Authorization: Bearer**. Claude añade `Bearer`: pega solo el token.

No usa la variable: Claude guarda el token cifrado. En los planes Team y Enterprise lo añade un propietario, y todas las personas que usen el conector comparten ese acceso.

### Claude Code

```bash
claude mcp add --transport http agc-web https://<dominio>/mcp --header 'Authorization: Bearer ${AGC_MCP_TOKEN}'
```

Las comillas simples son necesarias: así se guarda el nombre de la variable y no el token. Añade `--scope user` para usarlo en todas las carpetas.

### Codex

```bash
codex mcp add agc-web --url https://<dominio>/mcp --bearer-token-env-var AGC_MCP_TOKEN
```

Aquí se pone solo el nombre de la variable, sin `$`. Codex añade `Bearer`.

### Gemini CLI

```bash
gemini mcp add --scope user --transport http agc-web https://<dominio>/mcp -H 'Authorization: Bearer ${AGC_MCP_TOKEN}'
```

### Cursor

En `~/.cursor/mcp.json`:

```json
{
  "mcpServers": {
    "agc-web": {
      "url": "https://<dominio>/mcp",
      "headers": { "Authorization": "Bearer ${env:AGC_MCP_TOKEN}" }
    }
  }
}
```

### VS Code con GitHub Copilot

En `~/.copilot/mcp-config.json`:

```json
{
  "mcpServers": {
    "agc-web": {
      "type": "http",
      "url": "https://<dominio>/mcp",
      "headers": { "Authorization": "Bearer ${AGC_MCP_TOKEN}" }
    }
  }
}
```

### OpenCode

En `~/.config/opencode/opencode.json`:

```json
{
  "$schema": "https://opencode.ai/config.json",
  "mcp": {
    "servers": {
      "agc-web": {
        "type": "remote",
        "url": "https://<dominio>/mcp",
        "oauth": false,
        "headers": { "Authorization": "Bearer {env:AGC_MCP_TOKEN}" }
      }
    }
  }
}
```

Si el archivo de Cursor, VS Code u OpenCode ya existe, añade solo el bloque `agc-web` junto a los demás servidores.

### Otros programas

Sirve cualquiera que admita un servidor MCP por HTTP con una cabecera `Authorization`. ChatGPT no la admite: solo acepta OAuth, que esta web no ofrece.

## Comprobar la conexión

Pide al asistente: «Enumera los servicios de la web de AGC». Si falla:

| Síntoma | Causa probable |
| --- | --- |
| Error 401 o «Disconnected» | El token falta, está mal copiado, caducó o se anuló. Comprueba que el programa se abrió desde la terminal donde se guardó. |
| Error 404 | Falta `/mcp` al final de la dirección. |
| Puede leer pero no cambiar | El acceso se creó sin **Puede cambiar el contenido**. Crea otro. |

## Qué puede ver

Secciones de inicio, servicios, oficinas, equipo, noticias (también los borradores), páginas, menú y los textos de configuración, en catalán, español e inglés.

No puede ver usuarios, permisos, candidaturas, suscriptores, los correos privados que reciben los formularios ni el correo de cada miembro del equipo. La lista completa de campos está en `app/Mcp/ContentCatalog.php`: lo que no aparece ahí no es accesible.

## Qué puede cambiar

Con permiso de cambio, puede editar los textos anteriores y ocultar contenido. **Los cambios se publican al momento.** Estas son las excepciones y los límites:

| Caso | Qué ocurre |
| --- | --- |
| Noticia nueva | Queda como borrador. Solo una persona puede publicarla, desde el panel. |
| Borrar | No es posible. Solo se puede ocultar. |
| Fotos, iconos, diseños y direcciones de las páginas | Solo se cambian en el panel. |
| Listas | Puede añadir una cifra a las estadísticas o un distintivo a la franja de confianza. En las demás listas solo edita lo que ya existe. |
| Textos con formato | Se conserva el formato del editor del panel. Se eliminan scripts, formularios, marcos y estilos que no ofrece ese editor. |

## Revisar y deshacer

Cada cambio queda en **Sistema → Cambios de asistentes**, con la fecha, el acceso usado y el texto de antes y de después. **Deshacer** recupera el texto anterior. Si alguien volvió a cambiar ese mismo texto después, no se deshace, para no perder el cambio más reciente. Tampoco vuelve a publicar una noticia o página que alguien editó después de ocultarla: eso lo hace una persona.

Un asistente lee textos escritos por otras personas. Revisa el historial después de pedirle cambios y anula el acceso si ves algo que no pediste.
