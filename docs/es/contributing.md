# Flujo de contribución

Aplica este proceso a los cambios de código, documentación, configuración, dependencias y recursos. Solo las [actualizaciones de Dependabot que cumplen los requisitos](#dependabot-y-fechas-de-publicacion) siguen el proceso automático.

**Issue → Project → rama de tarea → implementación y documentación → validación local → PR y controles de GitHub → aprobación del usuario → squash merge → verificación de entrega.**

Las consultas de solo lectura no necesitan una issue. Si GitHub no está disponible, investiga conectividad o autorización y espera antes de modificar archivos del repositorio. Una restricción de red no equivale a un token inválido. Nunca reintentes una operación rechazada por el usuario mediante otra herramienta.

## Seguimiento y responsabilidades

Usa las [issues del repositorio](https://github.com/fuseprods/laracloak/issues) y el [Project público de Laracloak](https://github.com/users/fuseprods/projects/4), también enlazado desde la pestaña Projects del repositorio. Reutiliza una issue únicamente cuando coincida su alcance. Registra objetivo, alcance, criterios de aceptación, impacto documental y plan de validación. Divide las funcionalidades grandes en subtareas verificables.

Clasifica cada elemento con tipo de trabajo (bug, feature o task en la issue), prioridad (**P2** por defecto), área y estado. Los estados son **Backlog**, **Ready**, **In progress**, **In review** y **Done**. Las áreas incluyen Documentation. Marca los bloqueos técnicos con `blocked`, explicando causa y siguiente acción en la issue mientras conservas el estado real de trabajo.

El agente principal coordina y controla Git, las escrituras en GitHub, la instalación compartida de dependencias y la integración. Los skills canónicos viven en `.agents/skills/`; los roles compartidos, en `.agents/roles/`. Codex descubre `.codex/agents/*.toml`; Claude descubre `.claude/agents/*.md` y adaptadores de skills. `AGENTS.md`, importado desde `CLAUDE.md`, encamina el trabajo automáticamente.

| Skill | Responsabilidad |
| --- | --- |
| `laracloak-delivery-workflow` | Entrada y requisitos del ciclo de entrega |
| `laracloak-github-workflow` | Issues, Project, ramas, PRs y limpieza de la entrega |
| `laracloak-validation` | Pruebas locales proporcionales, evidencia del SHA y controles de GitHub |
| `laracloak-documentation-workflow` | Impacto documental, comportamiento actual y paridad EN/ES |
| `laracloak-page-workflow` | Formularios, dashboards, editor y widgets |
| `laracloak-proxy-security` | Upstream, credenciales y autorización |
| `laracloak-dependency-maintenance` | Paquetes, runtimes soportados y Actions |

Delega según el alcance:

| Agente | Cuándo llamarlo | Permisos de la tarea |
| --- | --- | --- |
| `laracloak-work-tracker` | Alcance ambiguo o varias entregas | Propuesta de clasificación, issues relacionadas y aceptación, en solo lectura |
| `laracloak-documentation-maintainer` | Trabajo documental sustancial | Editar únicamente las guías asignadas expresamente |
| `laracloak-quality-review` | Funcionalidades, refactorizaciones, UI o cambios del flujo | Revisión independiente de corrección, documentación y pruebas, en solo lectura |
| `laracloak-proxy-review` | Cambios de upstream, credenciales o autorización | Revisión de seguridad en solo lectura |
| `laracloak-dependency-review` | Cambios de dependencias, runtimes o Actions | Revisión de compatibilidad, seguridad y CI en solo lectura |

Los cambios pequeños pueden quedarse con el coordinador. Entrega evidencia original, propiedad explícita de archivos y límites de efectos secundarios. Los delegados no hacen commits, cambian de rama, escriben en GitHub ni instalan dependencias compartidas. Evita las ediciones solapadas. Modelo y permisos se heredan; no cambies configuración global ni política de aprobación. En Codex, los roles de solo lectura son instrucciones de comportamiento dentro de los permisos heredados. Si un cliente no carga el perfil nativo, pasa explícitamente sus instrucciones canónicas; indica qué clientes no se han probado realmente.

## Herramienta y ramas

`scripts/workflow.py` requiere Python 3.11+, Git y GitHub CLI autenticado con acceso al repositorio y Project. La integración conectada puede ejecutar los pasos que soporte. `.github/laracloak-workflow.json` contiene identidad y convenciones; los IDs de API se resuelven dinámicamente. CI no recibe un token personal para Projects.

La herramienta previsualiza las mutaciones de Git y remotas. Añade `--apply` tras revisar el destino y confirmar la autorización de la tarea. `validate` ejecuta los comandos locales explícitos del solicitante y guarda evidencia en los metadatos privados de Git. `inspect` y `check-ci` son de solo lectura.

```sh
python scripts/workflow.py inspect --issue 15
python scripts/workflow.py register --key example-task --kind task --title "Concrete task" --body-file /path/to/issue.md --area Documentation
python scripts/workflow.py start --issue 15 --type docs --slug current-guides
```

Los archivos de texto son UTF-8. Usa una clave estable: los reintentos consultan las issues y elementos del Project existentes y conservan estado/clasificación. Comprueba las peticiones interrumpidas antes de reintentar. No copies los números de ejemplo en tareas distintas. Configura `LARACLOAK_GH` con la ruta de un CLI autorizado si hace falta; nunca incluyas tokens en argumentos o archivos versionados.

Verifica pertenencia y clasificación en el Project antes de implementar. Crea `<type>/<issue>-<slug>` desde `origin/main` actualizado, con `feat`, `fix`, `docs`, `refactor`, `test`, `ci`, `deps` o `chore`. Retoma la rama de tarea cuando proceda. Para revisar manualmente una PR de Dependabot, descarga y selecciona su rama original, omite `start` y verifica la issue principal y el elemento del Project. Conserva el trabajo ajeno mediante otro worktree si interfiere. Nunca lo guardes en stash, restablezcas o borres implícitamente.

Pon **In progress**, implementa el alcance y actualiza las guías EN/ES y capturas afectadas. Las guías describen el comportamiento soportado actual; las decisiones e historial de la tarea pertenecen a la issue/PR. La auditoría documental general de la aplicación es independiente de adoptar este flujo.

## Validación local y evidencia

Termina todas las ediciones participantes y haz commit antes de registrar la validación final. Elige pruebas según el riesgo. [Pruebas y CI/CD](./testing.md) describe las protecciones de base de datos y la matriz existente.

| Cambio | Verificación local pertinente |
| --- | --- |
| Documentación | Compilación VitePress, enlaces y paridad EN/ES |
| Skills, agentes, herramienta o CI | Validadores de agentes/configuración, tests Python con GitHub simulado y repositorios Git temporales, revisión independiente del encaminamiento y flujo |
| Backend, seguridad o datos | Suite PHP y regresiones pertinentes con MySQL/MariaDB |
| UI | Compilación de aplicación, regresiones de navegador y comparación con mockup aprobado; revisión de capturas candidatas de Linux |
| Dependencias o Actions | Fechas de todas las versiones modificadas, auditorías completas antes de instalar desde los archivos de bloqueo, compatibilidad, pruebas PHP y ambas compilaciones |

Usa listas JSON explícitas de argumentos en un archivo externo o ignorado, sin shell ni secretos:

```json
[
  ["python", "scripts/validate_agent_config.py"],
  ["python", "-m", "unittest", "discover", "-s", "scripts/tests"],
  ["npm", "run", "docs:build"]
]
```

En Windows usa `npm.cmd`; si el entorno necesita un intérprete para ejecutables batch, indica explícitamente `["cmd.exe", "/d", "/c", "npm.cmd", "run", "docs:build"]`. Usa las rutas reales de ejecutables y las versiones pertinentes.

```sh
python scripts/workflow.py validate --commands-file /path/to/commands.json --tool-version node=24.23.0
python scripts/workflow.py pr --issue 15 --title "Describe final behavior" --body-file /path/to/pr.md --documentation updated --documentation-note "Current contributor guides added in English and Spanish."
```

`validate` rechaza checkouts sucios o en main. Invalida evidencia previa del SHA antes de ejecutar comandos y guarda solo una ejecución completamente satisfactoria. Un cambio de commit/rama o ediciones durante la validación la invalidan. La evidencia incluye SHA, fecha, argumentos, códigos de salida, duración y versiones; no guarda logs capturados. Revisa los argumentos por si contienen información privada antes de publicarlos. Cada commit posterior exige evidencia nueva.

`pr` adjunta esta evidencia y la línea principal `Closes #<issue>` a una PR en borrador. Sube el nuevo commit validado antes de actualizar los metadatos de una PR existente. Declara documentación `updated` o `none` con una razón concreta. Las guías traducidas existentes deben cambiar juntas.

## Dependabot y fechas de publicación

### Revisión automática

Dependabot busca actualizaciones cada semana y agrupa por separado los parches y las versiones menores ordinarias de Composer y npm. Mantén activadas en GitHub las alertas y las actualizaciones de seguridad de Dependabot. [GitHub puede abrir PR de seguridad antes de que termine el plazo configurado](https://docs.github.com/en/code-security/reference/supply-chain-security/dependabot-options-reference#cooldown). El proceso automático siempre espera **siete días completos** desde la publicación en Packagist o npm de cada versión modificada, incluidas las dependencias de desarrollo y las transitivas.

Solo se admiten actualizaciones firmadas y verificadas de `dependabot[bot]` desde una rama `dependabot/` de este repositorio hacia `main`. Los cambios deben limitarse a parches o versiones menores estables y compatibles de paquetes existentes de Composer o npm. Las versiones mayores, los cambios de Actions, las modificaciones ajenas a la actualización y las PR con metadatos de revisión del coordinador requieren revisión manual.

Cuando se cumplen estos requisitos, la PR y sus resultados de CI sirven de registro. Se prescinde de la issue independiente, el elemento del Project, las pruebas locales y la aprobación del usuario. CI ejecuta [ambas auditorías y la matriz completa de pruebas](./testing.md#verificacion-y-publicacion). El proceso diario que se ejecuta desde la rama de confianza `main` vuelve a revisar las PR en espera. Antes del squash merge comprueba los requisitos, la antigüedad, el SHA actual y el éxito de **Work traceability** y **Quality gate**, y repite ambas auditorías. Tras la integración lanza expresamente `deploy.yml` sobre `main` para verificar la entrega y publicar en Pages.

La automatización admite un único commit verificado de Dependabot. Los paquetes nuevos o eliminados, las versiones preliminares y los cambios menores en paquetes 0.x requieren revisión. Aplica la etiqueta `blocked` para excluir una PR antes de asumir su revisión. Las PR abiertas antes de este cambio requieren un rebase sobre la rama `main` actualizada. Repetir el workflow anterior mantiene las reglas anteriores.

### Revisión manual

Si la rama del bot es anterior a estos comandos, pide a Dependabot que haga un rebase sobre la rama main actualizada antes de validar. Cada árbol de trabajo ejecuta su propia copia de la herramienta. Si el archivo de bloqueo contiene la fecha del commit y un `published-time` posterior, usa la fecha de publicación del registro.

1. Desde una copia de confianza, actualiza las referencias de `origin` y previsualiza `python scripts/workflow.py dependabot --pr 36`. Sustituye `36` por el número de la PR. Verifica autor, repositorio, rama y SHA. Repite con `--apply` para registrar o reutilizar el issue en el Project. Conserva la PR y la rama originales. Usa un árbol de trabajo independiente para ese commit.
2. Antes de instalar, revisa cada versión nueva o modificada del inventario, incluidas las dependencias de desarrollo, las transitivas y las Actions fijadas. Ejecuta `python scripts/workflow.py check-releases` en la rama de trabajo para obtener la plantilla JSON. Registra la fecha y hora de publicación con zona horaria y una fuente HTTPS en un archivo fuera de Git. Usa la publicación del registro o del lanzamiento oficial asociado a la referencia. La fecha del commit por sí sola es insuficiente.
3. Espera **siete días completos** por versión. Si un parche urgente no puede esperar, detente y pide al usuario que confirme las versiones exactas, rango afectado, aviso, urgencia y plazo pendiente. Solo tras la confirmación añade a cada entrada afectada un objeto `exception` con `advisory`, `affected`, `urgency`, `approval` (resumen público) y `approved_sha` (SHA completo revisado). Incluye los cambios transitivos necesarios en esa decisión. El coordinador verifica las fuentes y la aprobación real. CI comprueba el registro.
4. Ejecuta `python scripts/workflow.py check-releases --releases-file /ruta/releases.json` y [audita ambos archivos de bloqueo](./testing.md#antes-de-instalar-dependencias) antes de instalar. Una excepción de antigüedad sigue exigiendo auditorías completas y una comparación favorable. Usa el mismo argumento en `validate` tras instalar desde los archivos de bloqueo y revisar la compatibilidad. Esto también se aplica a las actualizaciones manuales. Mantén los controles habituales y la aprobación independiente del merge.
5. En una PR del bot, usa `pr` con el issue existente y un archivo que contenga solo la revisión del coordinador. La herramienta conserva el título y las notas del bot y sustituye su propia sección en los reintentos. Revisa la vista previa antes de aplicar. Editar la PR vuelve a activar la trazabilidad. Tras un rebase, actualiza el inventario y las pruebas locales para el nuevo SHA.

## CI, revisión y aprobación

Los [avisos heredados en paquetes intactos](./testing.md#verificacion-y-publicacion) permiten completar CI con correcciones parciales y otros cambios. Documenta los avisos pendientes y solicita aprobación expresa para el SHA validado. En una PR de Dependabot sigue los pasos de revisión manual anteriores. La fusión automática siempre exige dos auditorías limpias. Un aviso nuevo, un paquete modificado con un aviso pendiente o un informe incompleto bloquean la entrega.

Cuando CI muestra `Manual review required for inherited advisories`, se ejecutan las pruebas y queda pendiente el control obligatorio `Quality gate`. Adjunta las evidencias del coordinador para el SHA actual y repite el flujo de verificación. La nueva ejecución comprueba el cuerpo actualizado de la PR. Revisa el riesgo pendiente antes de aprobar la fusión.

Si aparece un aviso después de un control favorable de Dependabot, el proceso programado solicita otra validación. Si el resultado verde anterior sigue visible, el nuevo control falla expresamente para impedir que se reutilice. El bot evita repetir ese fallo mientras los avisos heredados esperan revisión.

El proceso diario reintenta las PR de Dependabot en espera cuando se cumple el plazo y la comparación permite validar. GitHub permite reintentos durante los 30 días posteriores a la ejecución original. Después, genera una ejecución nueva mediante un commit o un rebase. Investiga los fallos de las pruebas antes de reintentarlas.

La revisión manual exige pruebas locales pertinentes **y** verificación en GitHub. Explica una prueba local bloqueada y obtén una excepción explícita del usuario, registrando motivo y límites en la PR. Mantén los controles obligatorios. CI comprueba la coherencia de los metadatos. Los revisores independientes evalúan comportamiento y cobertura.

En las PR con revisión manual, **Work traceability** valida la issue principal abierta, la convención de rama, la evidencia del SHA actual, los resultados y la declaración documental frente a los archivos modificados. Se ejecuta con acceso de lectura al editar los metadatos o recibir commits. Editar el texto no repite la matriz técnica. El coordinador verifica por separado la pertenencia y la clasificación en el Project con la autorización de cuenta existente.

**Quality gate** conserva la matriz PHP 8.4/8.5 × MySQL/MariaDB, configuración/traducciones, ambas compilaciones y pruebas de navegador. Se mantienen la ampliación diaria/manual de navegadores, protecciones de bases aisladas y revisión de capturas de Linux. Las capturas candidatas no satisfacen Quality gate. Pages publica solo desde main validado; Laravel continúa local.

```sh
python scripts/workflow.py review --pr 16
```

Tras resolver bloqueos y pasar los controles obligatorios, aplica `review` para quitar el borrador y poner **In review**. Solicita aprobación explícita con URL de PR, SHA exacto, resultados, riesgos pendientes y excepciones de pruebas. Un SHA nuevo exige nueva revisión y aprobación. Una petición general de implementar no autoriza el merge. GitHub no demuestra una aprobación en el chat; el coordinador debe respetarla.

```sh
python scripts/workflow.py merge --pr 16 --approved-sha <approved-40-character-sha>
```

Usa `--apply` solo después de esa aprobación. La herramienta utiliza squash merge y la coincidencia del SHA de GitHub, nunca un bypass de administrador. Mantén Work traceability y Quality gate como controles obligatorios en `main`.

## Verificación de entrega

```sh
python scripts/workflow.py finish --pr 16
```

Espera al CI de main y Pages del commit real de merge. Si está pendiente, conserva la rama. Una entrega fallida reabre la issue, marca `blocked`, registra una sola vez el fallo y devuelve el elemento a **In progress**; corrígelo mediante otra rama/PR sin reescribir el historial de main.

Tras el éxito, aplica `finish` para confirmar cierre y **Done**, sincronizar main y eliminar solo referencias de tarea que sigan coincidiendo con la PR fusionada. Se conservan otros worktrees, commits divergentes de la tarea y ramas ajenas; resuelve explícitamente estos casos antes de limpiar. Siguen activas las automatizaciones nativas del Project para elementos añadidos, issues cerradas y PRs fusionadas; el coordinador verifica la entrega final y corrige cierres prematuros en caso de fallo.
