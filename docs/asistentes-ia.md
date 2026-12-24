# Acceso para asistentes de IA (MCP)

La web tiene un servidor MCP en `/mcp`. Permite que un asistente, por ejemplo Claude Code, consulte el contenido de la web cuando se le pide. Sin un token válido no responde nada. Por ahora solo permite leer.

## Crear un acceso

1. Entra en el panel con un usuario `super_admin`.
2. Abre **Sistema → Accesos para asistentes** y pulsa **Crear acceso**.
3. Escribe un nombre que identifique al asistente y elige cuándo caduca.
4. Copia el token en ese momento: no se vuelve a mostrar. Trátalo como una contraseña.

El acceso deja de funcionar al caducar, al pulsar **Anular** o si la persona que lo creó deja de ser `super_admin`.

## Conectar Claude Code

Guarda el token en una variable de entorno, para que no quede en el historial de la terminal ni en un archivo del proyecto:

```bash
read -rs AGC_MCP_TOKEN && export AGC_MCP_TOKEN
```

Añade el servidor, con el dominio de la web:

```bash
claude mcp add --transport http agc-web https://<dominio>/mcp --header 'Authorization: Bearer ${AGC_MCP_TOKEN}'
```

Las comillas simples son necesarias: así se guarda el nombre de la variable y no el token. La variable debe existir en la terminal cada vez que se abra Claude Code.

Otros clientes MCP sirven si admiten HTTP y una cabecera `Authorization`. La web y la aplicación móvil de claude.ai necesitan otro tipo de conexión (OAuth), que todavía no está disponible.

## Qué puede ver

Secciones de inicio, servicios, oficinas, equipo, noticias (también los borradores), páginas, menú y los textos de configuración, en catalán, español e inglés.

No puede ver usuarios, permisos, candidaturas, suscriptores, los correos privados que reciben los formularios ni el correo de cada miembro del equipo. La lista completa de campos está en `app/Mcp/ContentCatalog.php`: lo que no aparece ahí no es accesible.
