# Acceso para asistentes de IA (MCP)

La web tiene un servidor MCP en `/mcp`. Permite que un asistente, por ejemplo Claude Code, consulte y cambie el contenido de la web cuando se le pide. Sin un token válido no responde nada.

## Crear un acceso

1. Entra en el panel con un usuario `super_admin`.
2. Abre **Sistema → Accesos para asistentes** y pulsa **Crear acceso**.
3. Escribe un nombre que identifique al asistente y elige cuándo caduca. Activa **Puede cambiar el contenido** solo si lo necesita: sin esa opción, el acceso es de solo lectura.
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
