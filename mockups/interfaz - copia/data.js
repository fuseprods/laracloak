const people = [
    { id: 'clara', name: 'Clara Vidal', email: 'clara@example.test', role: 'admin', groups: ['Operaciones'], tone: 'iris' },
    { id: 'diego', name: 'Diego Ríos', email: 'diego@example.test', role: 'editor', groups: ['Soporte'], tone: 'teal' },
    { id: 'lucia', name: 'Lucía Torres', email: 'lucia@example.test', role: 'user', groups: ['Soporte'], tone: 'amber' },
    { id: 'nico', name: 'Nicolás Martín', email: 'nicolas@example.test', role: 'user', groups: ['Operaciones'], tone: 'blue' },
];

const roleLabels = { admin: 'Administración', editor: 'Edición', user: 'Usuario' };

const pages = [
    { id: 'incidencias', kind: 'formularios', name: 'Registro de incidencias', slug: 'registro-incidencias', category: 'Soporte', status: 'Publicado', updated: 'Hoy, 10:42', description: 'Registra una incidencia y envíala al equipo de soporte.', owner: 'clara' },
    { id: 'solicitudes', kind: 'formularios', name: 'Solicitud de acceso', slug: 'solicitud-acceso', category: 'Operaciones', status: 'Borrador', updated: 'Hoy, 09:16', description: 'Solicita acceso a una herramienta interna.', owner: 'diego' },
    { id: 'feedback', kind: 'formularios', name: 'Comentario de servicio', slug: 'comentario-servicio', category: 'Soporte', status: 'Publicado', updated: '4 dic, 15:18', description: 'Comparte una valoración o sugerencia sobre el servicio.', owner: 'diego' },
    { id: 'operaciones', kind: 'dashboards', name: 'Centro de operaciones', slug: 'centro-operaciones', category: 'Operaciones', status: 'Publicado', updated: 'Hoy, 10:28', description: 'Consulta el volumen y el estado de las incidencias del equipo.', owner: 'clara' },
    { id: 'seguimiento', kind: 'dashboards', name: 'Seguimiento de soporte', slug: 'seguimiento-soporte', category: 'Soporte', status: 'Publicado', updated: '4 dic, 13:06', description: 'Sigue las incidencias abiertas y su evolución.', owner: 'diego' },
    { id: 'calidad', kind: 'dashboards', name: 'Calidad de servicio', slug: 'calidad-servicio', category: 'Operaciones', status: 'Borrador', updated: '3 dic, 11:24', description: 'Indicadores de calidad del servicio interno.', owner: 'clara' },
];

const credentials = [
    { id: 'gateway', name: 'Gateway de soporte', protocol: 'Cabecera', scope: 'Compartida', domains: 'soporte.example.test', owner: 'clara', active: true, pages: 2 },
    { id: 'monitor', name: 'Monitor de operaciones', protocol: 'JWT / Bearer', scope: 'Compartida', domains: 'operaciones.example.test', owner: 'clara', active: true, pages: 1 },
    { id: 'archive', name: 'Archivo de incidencias', protocol: 'Básica', scope: 'Compartida', domains: 'archivo.example.test', owner: 'clara', active: false, pages: 0 },
    { id: 'personal', name: 'Buzón de seguimiento', protocol: 'Cabecera', scope: 'Personal', domains: 'seguimiento.example.test', owner: 'diego', active: true, pages: 1 },
];

const groups = [
    { id: 'soporte', name: 'Soporte', description: 'Atención y seguimiento de incidencias.', people: ['Diego Ríos', 'Lucía Torres'] },
    { id: 'operaciones', name: 'Operaciones', description: 'Seguimiento de procesos y servicios internos.', people: ['Clara Vidal', 'Nicolás Martín'] },
];

const categories = [
    { id: 'soporte', name: 'Soporte', description: 'Herramientas de asistencia al equipo.' },
    { id: 'operaciones', name: 'Operaciones', description: 'Aplicaciones de gestión operativa.' },
    { id: 'archivo', name: 'Archivo', description: 'Aplicaciones que ya no están en uso.' },
];

const delegations = [
    { credential: 'gateway', editor: 'Diego Ríos', method: 'POST', destination: 'https://soporte.example.test/incidencias' },
];

const activity = [
    { icon: 'form', name: 'Formulario actualizado', detail: 'Clara Vidal · Registro de incidencias', time: '10:42', tone: 'iris' },
    { icon: 'chart', name: 'Dashboard publicado', detail: 'Clara Vidal · Centro de operaciones', time: '10:28', tone: 'teal' },
    { icon: 'key', name: 'Delegación concedida', detail: 'Clara Vidal · Gateway de soporte', time: '09:54', tone: 'amber' },
    { icon: 'users', name: 'Acceso de grupo actualizado', detail: 'Clara Vidal · Soporte', time: '09:12', tone: 'blue' },
];

const tickets = [
    { id: 'INC-1042', title: 'Acceso al portal de operaciones', category: 'Acceso', priority: 'Alta', status: 'En curso', time: '10:42' },
    { id: 'INC-1041', title: 'Revisión de la conexión de soporte', category: 'Integración', priority: 'Normal', status: 'Resuelta', time: '09:58' },
    { id: 'INC-1040', title: 'Consulta sobre permisos de edición', category: 'Acceso', priority: 'Normal', status: 'Abierta', time: '09:14' },
];

const catalog = {
    formularios: { title: 'Formularios', singular: 'formulario', icon: 'form', tone: 'iris', records: pages.filter(page => page.kind === 'formularios'), audience: 'staff', description: 'Gestiona los formularios y su conexión con el servicio de destino.' },
    dashboards: { title: 'Dashboards', singular: 'dashboard', icon: 'chart', tone: 'teal', records: pages.filter(page => page.kind === 'dashboards'), audience: 'staff', description: 'Organiza los paneles de datos, sus widgets y su publicación.' },
    credenciales: { title: 'Credenciales', singular: 'credencial', icon: 'key', tone: 'amber', records: credentials, audience: 'staff', description: 'Controla las conexiones, sus destinos permitidos y sus delegaciones.' },
    usuarios: { title: 'Usuarios', singular: 'usuario', icon: 'users', tone: 'blue', records: people, audience: 'admin', description: 'Gestiona las cuentas de Laracloak, sus roles y sus accesos.' },
    grupos: { title: 'Grupos', singular: 'grupo', icon: 'group', tone: 'iris', records: groups, audience: 'admin', description: 'Concede acceso a páginas y categorías a través de los grupos de trabajo.' },
    categorias: { title: 'Categorías', singular: 'categoría', icon: 'folder', tone: 'teal', records: categories, audience: 'admin', description: 'Agrupa páginas y define el acceso que heredan.' },
};

const errors = {
    400: ['Algo se perdió entre los pliegues.', 'No hemos entendido la solicitud. Comprueba la dirección y vuelve a intentarlo.'],
    401: ['¿Quién va bajo la capa?', 'Inicia sesión para continuar.'],
    402: ['Se requiere un pago.', 'Esta solicitud requiere un pago para continuar.'],
    403: ['La capa sigue cerrada.', 'No tienes permiso para ver esta página.'],
    404: ['La página se hizo invisible.', 'No encontramos la página que buscas.'],
    405: ['Ese truco aquí no funciona.', 'Esta página no admite esa acción.'],
    419: ['Tu sesión se esfumó.', 'La sesión ha caducado. Vuelve a iniciarla para continuar.'],
    429: ['Dale un respiro a la capa.', 'Has hecho demasiadas solicitudes. Espera un poco antes de volver a intentarlo.'],
    500: ['Se nos enredó la capa.', 'Algo salió mal al cargar esta página. Inténtalo de nuevo en unos instantes.'],
    503: ['La capa se ha tomado un descanso.', 'El servicio no está disponible temporalmente. Vuelve a intentarlo más tarde.'],
    '4xx': ['No pudimos abrir esta página.', 'Puedes volver al inicio para continuar.'],
    '5xx': ['La capa se nos ha escapado.', 'El servicio no pudo completar la solicitud. Vuelve a intentarlo más tarde.'],
};

const map = [
    { title: 'Acceso y uso', entries: [
        ['Portada', '/', 'inicio'], ['Inicio de sesión', '/login', 'acceso'], ['Portal de aplicaciones', '/', 'portal'],
        ['Formulario publicado', '/front/{slug}', 'uso/incidencias'], ['Dashboard publicado', '/front/{slug}', 'uso/operaciones'],
        ['Perfil', '/profile', 'perfil'],
    ] },
    { title: 'Panel y gestión', entries: [
        ['Resumen y auditoría', '/panel', 'panel'],
        ...Object.entries(catalog).flatMap(([key, item]) => {
            const uri = { formularios: 'forms', dashboards: 'dashboards', credenciales: 'credentials', usuarios: 'users', grupos: 'groups', categorias: 'categories' }[key];
            const path = `/panel/${uri}`;
            return [[item.title, path, key], [`Crear ${item.singular}`, `${path}/create`, `${key}/nuevo`], [`Editar ${item.singular}`, `${path}/{id}/edit`, `${key}/editar/${item.records[0].id}`]];
        }),
        ['Permisos de usuario', '/panel/users/{user}/permissions', 'usuarios/permisos/lucia'],
        ['Credenciales personales y delegaciones', '/panel/credentials/{credential}/edit', 'credenciales/editar/gateway'],
    ] },
];

const demo = {
    role: 'admin', theme: 'light', route: 'panel', currentTab: 'diseno', selected: 0,
    builders: new Map(), permissions: new Map(), profile: {},
};
