# Flujo de contribución

Cada cambio en código, documentación, configuración, dependencias o assets sigue:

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

Verifica pertenencia y clasificación en el Project antes de implementar. Crea `<type>/<issue>-<slug>` desde `origin/main` actualizado, con `feat`, `fix`, `docs`, `refactor`, `test`, `ci`, `deps` o `chore`. Retoma la rama de tarea cuando proceda. Conserva las ramas auténticas de Dependabot: descarga/cambia a la rama de esa PR en lugar de usar `start`, y verifica su issue principal y elemento del Project. Conserva el trabajo ajeno mediante otro worktree si interfiere; nunca lo guardes en stash, restablezcas o borres implícitamente.

Pon **In progress**, implementa el alcance y actualiza las guías EN/ES y capturas afectadas. Las guías describen el comportamiento soportado actual; las decisiones e historial de la tarea pertenecen a la issue/PR. La auditoría documental general de la aplicación es independiente de adoptar este flujo.

## Validación local y evidencia

Termina todas las ediciones participantes y haz commit antes de registrar la validación final. Elige pruebas según el riesgo. [Pruebas y CI/CD](./testing.md) describe las protecciones de base de datos y la matriz existente.

| Cambio | Verificación local pertinente |
| --- | --- |
| Documentación | Compilación VitePress, enlaces y paridad EN/ES |
| Skills, agentes, herramienta o CI | Validadores de agentes/configuración, tests Python con GitHub simulado y repositorios Git temporales, revisión independiente del encaminamiento y flujo |
| Backend, seguridad o datos | Suite PHP y regresiones pertinentes con MySQL/MariaDB |
| UI | Compilación de aplicación, regresiones de navegador y comparación con mockup aprobado; revisión de capturas candidatas de Linux |
| Dependencias o Actions | Instalación con lockfiles, auditorías de árboles completos, compatibilidad, ambas compilaciones y antigüedad de paquetes directos/transitivos modificados |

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

`pr` adjunta esta evidencia y la línea principal `Closes #<issue>` a una PR en borrador. Actualiza PRs existentes sin duplicarlas; sube un nuevo commit validado antes de actualizar sus metadatos. Declara documentación `updated` o `none` con una razón concreta. Las guías traducidas existentes deben cambiar juntas. Dependabot conserva autor y rama pero necesita igualmente issue, impacto documental y evidencia local.

## Dependabot y fechas de publicación

Una PR nueva de Dependabot necesita la intervención del coordinador. **Work traceability** la bloquea hasta que tenga issue, revisión de fechas y pruebas locales satisfactorias. La matriz técnica se ejecuta por separado. CI tiene acceso de lectura y nunca ejecuta comandos copiados de una PR.

Si la rama del bot es anterior a estos comandos, pide a Dependabot que haga un rebase sobre la rama main actualizada antes de validar. Cada árbol de trabajo ejecuta su propia copia de la herramienta. Si el archivo de bloqueo contiene la fecha del commit y un `published-time` posterior, usa la fecha de publicación del registro.

1. Desde una copia de confianza, actualiza las referencias de `origin` y previsualiza `python scripts/workflow.py dependabot --pr 36`. Sustituye `36` por el número de la PR. Verifica autor, repositorio, rama y SHA. Repite con `--apply` para registrar o reutilizar el issue en el Project. Conserva la PR y la rama originales. Usa un árbol de trabajo independiente para ese commit.
2. Antes de instalar, revisa cada versión nueva o modificada del inventario, incluidas las dependencias de desarrollo, las transitivas y las Actions fijadas. Ejecuta `python scripts/workflow.py check-releases` en la rama de trabajo para obtener la plantilla JSON. Registra la fecha y hora de publicación con zona horaria y una fuente HTTPS en un archivo fuera de Git. Usa la publicación del registro o del lanzamiento oficial asociado a la referencia. La fecha del commit por sí sola es insuficiente.
3. Espera **siete días completos** por versión. La programación semanal controla cuándo busca actualizaciones Dependabot. [GitHub excluye las actualizaciones de seguridad del periodo de espera](https://docs.github.com/en/code-security/reference/supply-chain-security/dependabot-options-reference#cooldown). El proyecto mantiene la revisión. Si un parche urgente no puede esperar, detente y pide al usuario que confirme las versiones exactas, rango afectado, aviso, urgencia y plazo pendiente. Solo tras la confirmación añade a cada entrada afectada un objeto `exception` con `advisory`, `affected`, `urgency`, `approval` (resumen público) y `approved_sha` (SHA completo revisado). Incluye los cambios transitivos necesarios en esa decisión. El coordinador verifica las fuentes y la aprobación real. CI comprueba el registro.
4. Ejecuta `python scripts/workflow.py check-releases --releases-file /ruta/releases.json` antes de instalar. Usa el mismo argumento en `validate` tras instalar desde los archivos de bloqueo, auditar y revisar la compatibilidad. Esto también se aplica a las actualizaciones manuales. Mantén los controles habituales y la aprobación independiente del merge.
5. En una PR del bot, usa `pr` con el issue existente y un archivo que contenga solo la revisión del coordinador. La herramienta conserva el título y las notas del bot y sustituye su propia sección en los reintentos. Revisa la vista previa antes de aplicar. Editar la PR vuelve a activar la trazabilidad. Tras un rebase, actualiza el inventario y las pruebas locales para el nuevo SHA.

## CI, revisión y aprobación

Se requieren pruebas locales pertinentes **y** verificación en GitHub. Explica una prueba local bloqueada y obtén una excepción explícita del usuario, registrando motivo y límites en la PR; no sustituyas silenciosamente las pruebas locales por CI ni debilites los controles obligatorios. CI comprueba coherencia de metadatos, no la veracidad o suficiencia de las pruebas declaradas. Los revisores independientes evalúan comportamiento y cobertura.

**Work traceability** valida la issue principal abierta, convención de rama, evidencia del SHA actual, resultados de comandos y declaración documental contra los archivos realmente cambiados. Se ejecuta al editar metadatos y commits; editar el texto no repite la matriz técnica. Usa permisos de lectura del repositorio. El coordinador verifica por separado pertenencia/clasificación en el Project con la autorización de cuenta existente.

**Quality gate** conserva la matriz PHP 8.4/8.5 × MySQL/MariaDB, configuración/traducciones, ambas compilaciones y pruebas de navegador. Se mantienen la ampliación diaria/manual de navegadores, protecciones de bases aisladas y revisión de capturas de Linux. Las capturas candidatas no satisfacen Quality gate. Pages publica solo desde main validado; Laravel continúa local.

```sh
python scripts/workflow.py review --pr 16
```

Tras resolver bloqueos y pasar los controles obligatorios, aplica `review` para quitar el borrador y poner **In review**. Solicita aprobación explícita con URL de PR, SHA exacto, resultados, riesgos pendientes y excepciones de pruebas. Un SHA nuevo exige nueva revisión y aprobación. Una petición general de implementar no autoriza el merge. GitHub no demuestra una aprobación en el chat; el coordinador debe respetarla.

```sh
python scripts/workflow.py merge --pr 16 --approved-sha <approved-40-character-sha>
```

Usa `--apply` solo después de esa aprobación. La herramienta utiliza squash merge y la coincidencia del SHA de GitHub, nunca un bypass de administrador. Conserva la protección de ramas; añade Work traceability como obligatorio tras su primera ejecución correcta, junto a Quality gate.

## Verificación de entrega

```sh
python scripts/workflow.py finish --pr 16
```

Espera al CI de main y Pages del commit real de merge. Si está pendiente, conserva la rama. Una entrega fallida reabre la issue, marca `blocked`, registra una sola vez el fallo y devuelve el elemento a **In progress**; corrígelo mediante otra rama/PR sin reescribir el historial de main.

Tras el éxito, aplica `finish` para confirmar cierre y **Done**, sincronizar main y eliminar solo referencias de tarea que sigan coincidiendo con la PR fusionada. Se conservan otros worktrees, commits divergentes de la tarea y ramas ajenas; resuelve explícitamente estos casos antes de limpiar. Siguen activas las automatizaciones nativas del Project para elementos añadidos, issues cerradas y PRs fusionadas; el coordinador verifica la entrega final y corrige cierres prematuros en caso de fallo.
