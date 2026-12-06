# Patrones de desarrollo GPS Tracker

Esta es la **única fuente de patrones globales del proyecto**. Léela completa al
iniciar una tarea de código y después de perder el contexto. Antes de entregar,
revisa el diff con la lista de cierre. Las rutas citadas parten de la raíz del
repositorio; los enlaces Markdown son relativos a este archivo.

Las instrucciones del usuario prevalecen. Trabaja en la rama activa al empezar;
no cambies ni crees ramas salvo indicación expresa del usuario. Conserva cambios
ajenos y limita las modificaciones a la tarea autorizada.

Una excepción antigua del código no autoriza a copiar su estilo: para código
nuevo aplica esta guía. Si el contrato ejecutable discrepa de una referencia o
documentación, comprueba el flujo real.

## 1. Nomenclatura y formato

| Elemento | Convención | Ejemplo |
|---|---|---|
| Variables locales y parámetros PHP, también en tests y closures | `snake_case` | `$vehicle_id`, `$device_ids`, `$other_user` |
| Propiedades de clase PHP | `lowerCamelCase` | `$this->alarmNotification`, `$userEmpty` |
| Clases y dominios | singular `PascalCase` | `ExpenseCategory`, `ActionFactory` |
| Métodos y relaciones PHP | `camelCase` | `byVehicleId()`, `positionLast()` |
| Tablas, columnas y claves de datos | singular `snake_case` | `expense_category`, `vehicle_id` |
| Rutas y archivos de traducción/vista de dominio | `kebab-case` | `expense-category`, `vehicle-update` |
| Constantes | `UPPER_SNAKE_CASE` | `TABLE`, `FOREIGN`, `STATUS_ACTIVE` |

No introduzcas `$vehicleId`, `$deviceIds` o `$otherUser` en variables locales ni
parámetros. Las propiedades de clase van en `lowerCamelCase`. No renombres por
estilo propiedades heredadas, relaciones como `$this->positionLast` ni claves
públicas existentes. Comprueba argumentos nombrados antes de renombrar parámetros
de una firma utilizada.

- PHP empieza con `<?php declare(strict_types=1);` en una sola línea. Cuatro
  espacios, arrays cortos, comillas simples cuando no se necesita interpolación.
- Mantén compatibilidad con **PHP 8.2+** según `composer.json` (y las reglas
  `@PHP8x2Migration` / `@PHP82Migration` de `.php-cs-fixer.php` y `pint.json`).
  No uses `new Service($data)->handle()` sin paréntesis (sintaxis PHP 8.4+): usa
  `Service::new($data)->handle()` cuando exista esa factoría estática o
  `(new Service($data))->handle()`.
- Usa tipos explícitos en propiedades propias, parámetros y retornos; conserva
  firmas y propiedades compatibles con las bases heredadas de Laravel.
- Importa clases con `use` en la cabecera. Modelo del dominio como `Model` y de
  otro dominio como `VehicleModel`; builders externos como `TripBuilder`. No uses
  namespaces completos inline ni prefijos de funcionalidad en aliases (usa
  `VehicleModel`, no `ReportVehicleModel`).
- No uses `!`: emplea `empty($value)` o `$condition === false`, según el
  significado. Usa `intval()`, `floatval()`, `strval()` y `boolval()` para
  conversiones explícitas.
- No añadas comentarios en el código ni PHPDoc que repita los tipos. Expresa el
  comportamiento con nombres y métodos; conserva solo anotaciones técnicas
  estrictamente requeridas (por ejemplo supresiones justificadas de analizadores).
- Aplica `.php-cs-fixer.php` y `pint.json` solo sobre los archivos tocados; no
  uses un preset genérico ni reformatees archivos fuera del alcance. El
  formateador no sustituye la revisión de nombres o factorización.

### Espacios, bloques y orden de lectura

- Una línea vacía entre `declare`, `namespace`, imports y declaración de clase.
  Los imports forman un bloque; conserva su agrupación sin reordenarlos
  masivamente.
- Una línea vacía entre propiedades, constantes y métodos. Ninguna línea vacía
  después de abrir o antes de cerrar un método. Sin varias líneas vacías seguidas.
- Clases y métodos abren llave en la línea siguiente; `if`, bucles y closures,
  en la misma línea. Usa llaves también para una única instrucción.
- Escribe la condición de cada `if` en una sola línea. Si necesita varias,
  extráela a un método booleano con un nombre que exprese qué comprueba y usa
  su resultado en el `if`.
- Separa con una línea vacía los pasos de distinta responsabilidad: preparación,
  comprobación, persistencia y retorno. Las asignaciones de un mismo bloque
  permanecen juntas. Un `return` final se separa del trabajo previo; un guard
  contiene su `return` o excepción sin líneas vacías dentro.
- Las cadenas cortas pueden ir en una línea. En una consulta con varios pasos,
  un método encadenado por línea, con indentación de cuatro espacios. No separes
  sus llamadas con líneas vacías ni comprimas una consulta larga para ahorrar
  líneas.
- En cadenas compuestas largas, coloca cada segmento lógico concatenado en su
  propia línea, con el operador `.` al principio de la continuación.
- Arrays multilínea: una entrada por línea y coma final. Agrupa los campos de
  la entidad y separa sus FKs o relaciones cuando ayude a leerlos. No alinees
  manualmente las flechas añadiendo espacios.
- Expresiones booleanas claras, guards tempranos y `match` cuando corresponda.
  No anides ramas para un caso que puede terminar antes ni escondas efectos en
  ternarios. Usa `if` y retornos explícitos para ramas con varias operaciones;
  reserva el ternario para seleccionar valores simples.

Ejemplo de formato dentro de un builder; todos los valores vienen del contexto
autorizado de quien llama:

```php
public function byUserAndVehicle(int $user_id, int $vehicle_id): self
{
    return $this
        ->byUserId($user_id)
        ->byVehicleId($vehicle_id);
}
```

## 2. Dónde va cada responsabilidad

`composer.json` exige **PHP 8.2+** y **Laravel 13** (el entorno Docker corre
PHP 8.5, pero el código debe permanecer compatible con `composer.json`). Es una
aplicación modular orientada a dominios con bases propias (`Core` y `CoreApp`),
no el esqueleto estándar de Laravel.

| Pieza | Responsabilidad |
|---|---|
| `Controller/` y `ControllerApi/` | Entrada HTTP, autorización y respuesta; delegan operaciones a la factory. |
| `Controller/Service/` | Datos de presentación, opciones, filtros y precarga de formularios. |
| `ControllerApi/Service/` | Consulta y preparación de datos de endpoints API que necesitan esa separación. |
| `Action/ActionFactory.php` | Expone cada operación, valida y decide la transacción. |
| `Validate/` | Reglas de entrada y normalización mediante el circuito existente. |
| `Action/` | Orquesta transformaciones, comprobaciones, persistencia, efectos y trabajos. |
| `Model/Builder/` | Filtros, subconsultas, alcance de consulta, selección y eager loading. |
| `Model/` y `Model/Collection/` | Persistencia, relaciones y comportamiento propio de la colección. |
| `Fractal/FractalFactory.php` | Serializa los datos; no consulta ni ejecuta negocio. |
| `Service/` | Lógica reutilizable del dominio; `app/Services/` para utilidades transversales. |
| `Job/`, `Command/`, `Schedule/` | Contexto y ejecución diferida o programada; delegan en acciones. |
| `Middleware/` | Condiciones de entrada compartidas por rutas: sesión, rol o disponibilidad. |

Parte siempre de `CoreApp` y de la base existente del dominio. `ActionFactory`,
`ValidateFactory` y `FractalFactory` extienden las bases de `Core` que ya emplea
el proyecto; no inventes una abstracción equivalente. Crea solo los archivos
necesarios.

Antes de editar, sigue un flujo vecino completo: `router.php` → controller →
factory → validator → acción → builder/model → fractal o vista. Referencias
pequeñas: `app/Domains/Expense/` (web) y `app/Domains/Vehicle/` (web + API +
fractal). Verifica siempre el código antes de copiarlo: el código anterior puede
contener excepciones antiguas de formato o PHPDoc redundante.

### Conexión entre capas y dominios

- Controllers, jobs y comandos entran al negocio por la factory. Una acción puede
  usar modelos y builders de otro dominio para consultar; para ejecutar una
  operación de otro dominio usa `$this->factory('Dominio')->action($data)->operacion()`.
  No instancies directamente su clase `Action` ni copies su persistencia para
  evitar el circuito.
- Un servicio no depende de controllers, vistas ni de una request global oculta.
  Recibe el contexto que necesita por el constructor o los argumentos, siguiendo
  el servicio existente. No crees un servicio para duplicar el papel de una acción.
- Agrupa los servicios de dominio en subcarpetas por funcionalidad bajo
  `Service/<Funcionalidad>/` (por ejemplo `Alarm/Service/Type/Manager.php` o
  `Monitor/Service/Database/Database.php`) siguiendo la estructura del dominio.
- El builder devuelve consultas o datos; no invoca acciones, envía correos,
  despacha jobs ni construye respuestas HTTP. El fractal solo representa datos.
- Las bases de dominio declaran el tipo de `$row` y el contexto compartido. No
  modifiques `Core` o `CoreApp` para alojar una regla exclusiva de un dominio o
  funcionalidad puntual.
- Reutiliza `exceptionValidator()` y `exceptionNotFound()` de las bases
  disponibles. El tipo elegido forma parte del contrato HTTP/API; no conviertas
  todos los fallos en una excepción genérica capturada.

## 3. Métodos pequeños y composición directa

- `handle()` es el índice de la operación: llama a pasos y devuelve el resultado.
  No construye arrays, contiene consultas ni desarrolla el cuerpo de un bucle.
- Cada método realiza una única operación. Separa transformar (`data*()`),
  comprobar (`check*()`), obtener datos (`*Query()`, `*Ids()`, `*Exists()`) y
  persistir (`save*()`).
- Extrae un auxiliar cuando nombre una responsabilidad distinta, aunque su cuerpo
  sea una expresión corta. No fragmentes operaciones solo para acortar métodos.
- Los auxiliares son `protected`; reserva `public` para la API de la clase,
  endpoints y capacidades de factory. No publiques helpers solo para probarlos.
- Cada consulta se construye en un método propio, con retorno adecuado: builder,
  colección, `array`, `bool` o escalar. No mezcles la consulta con el `check*()`
  que decide y lanza. Si necesitas la fila, cárgala con `firstOr(...)`; evita
  `exists()` seguido de otro fetch.
- Cada `check*()` comprueba una sola regla y lanza un error específico traducido
  con `exceptionValidator(...)`. No valides múltiples reglas en el mismo método.
- Reutiliza los helpers de `CoreApp\Action\ActionAbstract` (`dataUserId()`,
  `userId()`) para resolver ownership (`row->user_id` → `managerMode` →
  `$this->auth->id`); no reconstruyas esa lógica manualmente a partir de un ID
  libre de la request.
- Extrae los arrays de datos pasados a `create`, `update`, `action`, dispatch u
  otros servicios a métodos como `saveData()`, `filesData()` o `expenseData()`.
  Las reglas de `rules()` y las vistas de un fractal son los métodos que
  construyen sus propios arrays. Los arrays pequeños que configuran una consulta
  (`select`, `whereIn`) pueden permanecer en el método de esa consulta.
- Un `foreach` itera y delega: `foreach ($this->rows() as $row) { $this->saveRow($row); }`.
  El cuerpo de negocio y sus arrays van en el método delegado.
- Una clase abstracta contiene solo lógica compartida. Un método exclusivo de una
  subclase concreta pertenece a esa subclase; muévelo abajo en cuanto deje de
  reutilizarse y no crees bases o traits vacíos para necesidades hipotéticas.

Ejemplo de separación en una acción; los campos están declarados en su validador:

```php
public function handle(): Model
{
    $this->data();
    $this->check();
    $this->save();

    return $this->row;
}

protected function save(): void
{
    $this->row->fill($this->saveData());
    $this->row->save();
}

protected function saveData(): array
{
    return [
        'name' => $this->data['name'],
        'amount' => $this->data['amount'],
        'date_at' => $this->data['date_at'],
        'vehicle_id' => $this->data['vehicle_id'],
    ];
}
```

Es un esquema de factorización; conserva los pasos de la acción real. Cuando
existe un `CreateUpdateAbstract`, su `handle()` suele ejecutar `data()` →
`check()` → `save()` y los efectos relacionados (`files()`, `job()`, `expense()`).
No saltes ese ciclo al implementar una nueva variante.

### Persistencia y atomicidad

- Usa `actionHandleTransaction()` en `ActionFactory` cuando la acción realice
  múltiples escrituras o efectos en BD que deban confirmarse o revertirse juntos.
- Un `update()` o `delete()` masivo por builder no recorre las acciones por fila.
  Úsalo solo si el flujo admite omitir los pasos por fila y conserva siempre el
  alcance autorizado (`byUserId()` / `byUserOrManager()`). Reducir consultas no
  justifica perder reglas de negocio.
- Usa `fresh()` o `refresh()` cuando el siguiente paso necesite valores generados
  por defaults o actualizados fuera de memoria. No recargues tras cada escritura
  sin necesitarlo ni supongas que el modelo en memoria ya refleja cambios en BD.

En factories y builders, ordena los métodos alfabéticamente. En acciones y
controllers, mantén el orden de flujo de arriba abajo (`handle()` y sus pasos;
en controllers `__invoke()`, `data()` y los handlers de `actionPost()`).

## 4. Factories y datos validados

```php
public function create(): Model
{
    return $this->actionHandleTransaction(Create::class, $this->validate()->create());
}
```

- Publica cada operación en `ActionFactory`; usa `actionHandleTransaction()`
  cuando haya varias escrituras atómicas y `actionHandle()` cuando baste una
  operación simple (las operaciones sin payload omiten `$this->validate()`).
- `ValidateFactory` es una clase vacía que extiende
  `Core\Validate\ValidateFactoryAbstract` y resuelve cada validador dinámicamente
  por `__call` (`create()` → `Validate\Create`). No añadas métodos proxy en
  `ValidateFactory` ni sustituyas este circuito por `FormRequest` o validación
  inline en controllers.
- Reglas en arrays con orden `bail`, tipo, presencia:
  `['bail', 'integer', 'required']`, o claves anidadas como
  `'files.*' => ['bail', 'file']`. Declara **cada** dato consumido por la acción,
  también los enviados desde jobs, comandos o acciones de otro dominio: el
  validador descarta silenciosamente cualquier clave no declarada en `rules()`.
- `ValidatorAbstract` valida antes de `App\Services\Validator\Data`, que define
  todas las claves declaradas en las reglas, elimina las que empiezan por `_`
  (`_action`, `_token`) y castea `boolean`, `integer`, `numeric`, `string` y
  `array` (respetando `null` en reglas `nullable`). Lee `$this->data['name']`
  directamente; no añadas `?? null`, `?? []` o `?? ''` para ocultar una regla
  ausente. Reserva `??` para defaults reales en tiempo de ejecución o arrays
  ad-hoc que no pasaron por validador.
- Un array explícito **no vacío** en `$this->factory()->action($data)` sustituye
  al input de la request; no se mezcla con ella. Con `[]`, `Factory::data()`
  hace fallback a `array_merge($request->route()->parameters(), $request->all())`,
  donde el input de la request prevalece sobre los parámetros de ruta: deriva
  siempre los IDs de seguridad y ownership desde la fila o el contexto autorizado.
- La factory conserva `request` y `auth`; la fila (`$row`) depende del dominio y
  del segundo argumento en `Factory::factory(?string $domain = null, ?ModelAbstract $row = null)`.
  Sé explícito para no operar sobre una fila equivocada:

  | Llamada desde un dominio | Fila que recibe la factory |
  |---|---|
  | `$this->factory()` | La fila actual (`$this->row`), si existe. |
  | `$this->factory('MismoDominio')` | `null` (indicar `$domain` no hereda `$this->row`). |
  | `$this->factory('OtroDominio')` | `null`; no arrastra la fila del dominio origen. |
  | `$this->factory('Dominio', $other_row)` | La fila `$other_row` indicada. |
  | `$this->factory(row: $other_row)` | La fila `$other_row` dentro del dominio actual. |

- Los campos derivados internamente (`user_id` de ownership, totales calculados,
  fechas o coordenadas normalizadas) se asignan en `data*()`. No permitas que un
  cliente sin privilegios controle campos de ownership mediante el input.
- Al actualizar conjuntos de relaciones (pivots / `belongsToMany`), filtra antes
  los IDs candidatos mediante su builder con el alcance autorizado (por ejemplo
  `byUserId($this->row->user_id)->byIds(...)`) y distingue claramente entre
  reemplazo completo (`sync`) y adición/eliminación parcial.

Bases que fijan estos contratos: `app/Domains/Core/Traits/Factory.php`,
`app/Domains/Core/Service/Factory/Factory.php`,
`app/Services/Validator/{ValidatorAbstract,Data}.php` y
`app/Domains/Core/Validate/ValidateAbstract.php`.

## 5. Builders, consultas y rendimiento

- **Para consultar o escribir modelos usa siempre su builder personalizado**:
  `Model::query()` o `OtherModel::query()`. Este se enlaza mediante
  `newEloquentBuilder()`; comprueba ese enlace en cada modelo nuevo, incluidos
  los pivots. Las relaciones Eloquent deben conservar el builder del modelo
  relacionado.
- No sustituyas consultas de modelos por `DB::table()`, `toBase()` o SQL directo
  para ahorrar una llamada: perderías el API del dominio, su selección, casts e
  hidratación. El acceso directo a esquema o SQL especializado (como GIS en
  `CoreApp\Model\Builder\Traits\Gis`) requiere su propio contrato y motivo.
- Extiende `CoreApp\Model\Builder\BuilderAbstract`. Los filtros reutilizables
  viven en el builder, no en `where` dispersos por controllers, acciones o vistas.
- Prefijos: `by*` para valores, `where*` para condiciones/estados, `when*` para
  aplicación condicional, `with*` para relaciones, `select*` para columnas,
  `orderBy*` para orden y `list*` para atajos de selección + orden. Los filtros
  encadenables devuelven `self`.
- Califica columnas con `$this->addTable('vehicle_id')` para evitar ambigüedades
  en joins (y `$this->addTableRaw(...)` o `$this->wrap(...)` en SQL raw).
- Separa cada subconsulta en un método propio con retorno builder explícito
  (`self` o `OtherBuilder`), creando una consulta nueva con `Model::query()` —
  nunca reutilices `$this` como consulta interior — y pasa la llamada directamente
  sin variables temporales innecesarias.

### Reutilizar el contrato del builder

| Necesidad | Patrón existente |
|---|---|
| ID local o lista de IDs | `byId()`, `byIds()`, `byIdNot()`, `byIdsNot()`, `byIdNext()`, `byIdPrevious()`, `whenId()`, `whenIds()`. |
| Alcance por usuario o manager | `byUserId()`, `byUserOrManager($auth)`, `whenUserId()`. |
| Filtros comunes de vehículo/dispositivo | `byVehicleId()`, `byVehicleIds()`, `whenVehicleId()`, `byDeviceId()`, `byDeviceIds()`, `whenDeviceId()`. |
| Columnas calificadas | `addTable()`, `addTableRaw()`, `wrap()`. |
| Estado activo y orden base | `enabled()`, `list()`, `orderByFirst()`, `orderByLast()`, `orderByCreatedAt*()`, `orderByUpdatedAt*()`, `orderByColumn()`, `orderMode()`. |
| Búsqueda `LIKE` segura | `searchLike()` (helper `protected` de `Core\Model\Builder\BuilderAbstract`). |
| Precarga de relación reducida | `withSimple($relation)` (aplica `selectRelated()` en el destino) y `withUser()`. |

- Usar el builder personalizado **no autoriza automáticamente** una consulta:
  aplica explícitamente `byUserOrManager($this->auth)` o `byUserId(...)` según el
  alcance del flujo.
- No pases nombres de columnas u ordenación recibidos del usuario directamente a
  SQL raw; usa whitelists explícitas y `orderMode()`.
- Al definir `selectSimple()` o `selectRelated()`, incluye siempre la PK y las
  FKs necesarias para hidratar las relaciones que vayan a precargarse con
  `withSimple()` u otros `with*()`.

Ejemplo dentro de un builder con subconsulta separada (importando
`App\Domains\Trip\Model\Trip as TripModel` y
`App\Domains\Trip\Model\Builder\Trip as TripBuilder` en cabecera):

```php
public function whereTripFinished(bool $finished = true): self
{
    return $this->whereIn(
        $this->addTable('id'),
        $this->whereTripFinishedQuery($finished)
    );
}

protected function whereTripFinishedQuery(bool $finished): TripBuilder
{
    return TripModel::query()
        ->select('vehicle_id')
        ->whereFinished($finished);
}
```

- Usa `exists()` para existencia, `value()` para un escalar y `pluck()` para una
  columna; no hidrates modelos o relaciones completas para leer un solo dato.
- Aplica eager loading explícito para los datos serializados o renderizados y
  evita consultas N+1 por fila.
- En filtros condicionales `when*()`, si `false`, `0` o `''` tienen significado,
  usa `is_bool()`, `is_null()` o comprobaciones explícitas en lugar de depender
  solo de truthiness.
- Usa bindings en SQL raw; nunca concatenes entradas del usuario. No añadas
  cachés, índices o límites especulativos sin medir primero el coste real y
  comprobar el antes y el después.

## 6. Modelos, datos y migraciones

- Modelo en `Model/`, builder propio en `Model/Builder/` y colección propia en
  `Model/Collection/`. Declara `$table`, `public const TABLE`, `public const FOREIGN`,
  `newEloquentBuilder()` y `newCollection()` (y `newFactory()` si tiene factory
  de tests). `FOREIGN` identifica cómo otras tablas apuntan al modelo.
- Modelo ordinario desde `CoreApp\Model\ModelAbstract`; pivot desde
  `CoreApp\Model\PivotAbstract`. Builder desde
  `CoreApp\Model\Builder\BuilderAbstract` y colección desde
  `CoreApp\Model\Collection\CollectionAbstract`.
- Conserva los defaults heredados de la base: `$timestamps = false`,
  `$guarded = []`, `$snakeAttributes = false`, `DateDisabled` y `MutatorDisabled`.
  No habilites automatismos de Eloquent ni `SoftDeletes` sin un contrato expreso.
- Tablas y pivots en singular `snake_case`; FKs según la tabla destino
  (`vehicle_id`, `expense_category_id`). Agrupa columnas relacionadas con un
  prefijo común y termina fechas/timestamps en `_at`.
- Los UUID de negocio usan `helper()->uuid()` (UUID v4). Para columnas JSON usa
  `$casts = ['...' => 'array']` o el trait `Core\Model\Traits\JsonColumn`; una
  actualización parcial no debe borrar claves ajenas dentro del JSON.

### Enlace mínimo de un modelo

Conserva los tipos que exigen las firmas heredadas de Eloquent (`$table` y `$query`):

```php
<?php declare(strict_types=1);

namespace App\Domains\Example\Model;

use App\Domains\CoreApp\Model\ModelAbstract;
use App\Domains\Example\Model\Builder\Example as Builder;
use App\Domains\Example\Model\Collection\Example as Collection;

class Example extends ModelAbstract
{
    protected $table = 'example';

    public const TABLE = 'example';

    public const FOREIGN = 'example_id';

    public function newCollection(array $models = []): Collection
    {
        return new Collection($models);
    }

    public function newEloquentBuilder($query): Builder
    {
        return new Builder($query);
    }
}
```

- Relaciones con tipo de retorno explícito (`BelongsTo`, `HasMany`, `HasOne`,
  `BelongsToMany`). En `belongsTo()` usa `DestinoModel::FOREIGN`; en `hasMany()`
  y `hasOne()` usa `static::FOREIGN`. En `belongsToMany()` declara explícitamente
  `PivotModel::TABLE` y sus claves reales; no deduzcas plurales de Laravel.
- Declara `$casts` para booleanos, números y arrays, y `$hidden` para campos
  sensibles (`password`, `api_key`, tokens).
- Un método del modelo puede expresar una derivación trivial sobre sus atributos
  ya cargados. Filtros pertenecen al builder y reglas de negocio a acciones; no
  conviertas accesores o métodos del modelo en consultas ocultas por fila.

### Evolución del esquema

- Migraciones incrementales `YYYY_MM_DD_HHMMSS_descripcion.php`, clase anónima
  que extiende `CoreApp\Migration\MigrationAbstract`.
- Haz `up()` idempotente con un guard `upMigrated()` que compruebe todas las
  piezas de la operación (tabla, columnas, índices, FKs), no solo la existencia
  de una tabla. Separa `tables()`, `keys()`, etc. en métodos propios y revierte
  limpiamente en `down()`.
- Reutiliza los helpers de `MigrationAbstract`: `timestamps()`,
  `timestampsWithDelete()`, `foreign()`, `foreignOnDeleteCascade()`,
  `foreignOnDeleteSetNull()`, `tableAddIndex()`, `tableAddUnique()`,
  `tableDropIndex()`, `tableDropForeign()` y `dropColumnIfExists()`.
- **Nunca uses `->after()` ni `->before()`** al añadir columnas (fuerza
  reconstrucción de tabla y bloqueos en MySQL). No invoques acciones de negocio
  cambiantes dentro de una migración.
- Valida esquema y reversión en una base MySQL desechable (como la de tests),
  nunca en producción.

## 7. Permisos, controllers y respuestas

- Autoriza la fila principal y cada ID relacionado (`vehicle_id`, `device_id`,
  `expense_category_id`, etc.) antes de operar. Respeta `user_id` y
  `managerMode()`: un ID existente no equivale a un ID autorizado.
- Sigue el loader del dominio en `ControllerAbstract::row(int $id)` y
  `ControllerApiAbstract::row(int $id)`:
  `Model::query()->byId($id)->byUserOrManager($this->auth)->firstOr(fn () => $this->exceptionNotFound(__('dominio.error.not-found')))`.
  Los fallos de acceso devuelven **404** (no 403) para no filtrar existencia de
  recursos; conserva códigos HTTP y mensajes del contrato real.
- Las rutas se definen por dominio en `Controller/router.php` (web) y
  `ControllerApi/router.php` (API, prefijado `/api`, nombre `api.*` y middleware
  `user-auth-api`) y las carga automáticamente `app/Providers/Route.php`, que
  también registra los patrones globales `{id}` y `{uuid}`. No crees
  `routes/web.php` ni loaders paralelos.
- Convención de nombres de ruta: `{domain}.{action}` (web) y
  `api.{domain}.{action}` (API). Los formularios web usan `Route::any()` (GET
  renderiza, POST despacha vía `actionPost()` y redirige según PRG).
- Reutiliza los grupos (`user-auth`, `user-auth-api`, `user-auth-admin`,
  `user-auth-admin-mode`, `user-auth-manager-mode`) y alias (`$middlewareAliases`)
  de `app/Http/Kernel.php`, manteniendo los alias en orden alfabético.
  `Core\Middleware\MiddlewareAbstract` guarda `$this->request`, pero **no**
  carga `$this->auth`: obtén el usuario desde `$request->user()` en `handle()`.
  Un middleware de ruta no sustituye validar ownership en acciones que también
  se ejecutan desde jobs o CLI.
- Web: controller invokable, `row()` → `actionPost('update') ?: actionPost('delete')`
  → `meta()` → `page()`. La lista de nombres aceptados por `actionPost()` debe
  ser explícita; nunca despaches `_action` arbitrariamente a cualquier método.
  Prepara datos de vista, selectores y filtros en `Controller/Service/*`
  extendiendo `CoreApp\Controller\Service\ControllerAbstract` (`requestMergeWithRow()`,
  `dataCore()`, `users()`, `vehicles()`, `devices()`, `filters*Id()`). Usa
  `sessionMessage()` para mensajes flash.
- API: controller invokable extendiendo `CoreApp\Controller\ControllerApiAbstract`,
  devolviendo `JsonResponse` mediante `$this->json($this->factory()->fractal(...))`.
  Prepara consultas en `ControllerApi/Service/*` cuando corresponda y conserva el
  contrato real de cada endpoint (lista plana, paginador o recurso único).
- Los helpers `requestBool()`, `requestInteger()`, `requestFloat()`,
  `requestString()` y `requestArray()` de `Core\Controller\Service\ControllerAbstract`
  tienen semántica propia (`?: $default` trata `0`, `''` y `[]` como falsy;
  `requestBool()` solo reconoce `'true'`, `'1'`, `'false'` y `'0'`). Léelos antes
  de usarlos en filtros donde importen cero o falso, y no los confundas con
  validación de acciones.

### Fractals e includes

- `FractalFactory` extiende `Core\Fractal\FractalAbstract`. `transform()` maneja
  automáticamente `null`, `Collection`, `LengthAwarePaginator`, arrays
  secuenciales y modelos individuales. Cada método de vista (`json`, `related`,
  `simple`, `map`, etc.) recibe **un** modelo y devuelve un array explícito; no
  devuelvas `toArray()` ni escribas bucles manuales sobre colecciones.
- La paginación usa la envoltura `{ data, pages, page, offset, total }`.
  Consérvala tal cual; serializar solo `items()` rompe el contrato.
- No pongas ternarios ni sub-arrays derivados inline dentro de la vista fractal:
  extrae un método tipado (por ejemplo `mapPosition(?PositionModel $position): ?array`).
- Usa `from()`, `fromIfLoaded()` y `fromIfLoadedOrId()` según el contrato:
  `fromIfLoaded()` devuelve `null` si la relación no está cargada;
  `fromIfLoadedOrId()` devuelve `['id' => ...]` si existe la FK. No leas
  `$row->relation` sin comprobar carga cuando pueda provocar lazy loading;
  precarga siempre en el builder y no ejecutes consultas, permisos ni acciones
  durante la serialización.
- No expongas campos sensibles (`password`, `api_key`, tokens). `$hidden` no
  protege un array construido explícitamente en el fractal.

## 8. Vistas, textos y assets

- Reutiliza layouts y componentes de `resources/views/{layouts,components,molecules}`
  y `app/View/Components/` (`x-select`, `x-message`, `x-map*`, `x-chart-speed`).
  Revisa el formulario y sus hooks `data-*` antes de añadir UI. No hagas
  consultas a BD en Blade ni traslades reglas de negocio a JavaScript.
- Las pantallas de un dominio viven en `resources/views/domains/<dominio-kebab>/`;
  create y update comparten `molecules/create-update.blade.php` cuando aplica.
- Mantén CSRF, escaping de Blade (`{{ }}`), errores de validación, labels, foco
  y accesibilidad por teclado. Usa HTML sin escapar (`{!! !!}`) únicamente para
  contenido explícitamente confiable o saneado.
- **Traducciones siempre con claves literales**: `__('expense-create.vehicle')`.
  Nunca construyas claves con variables, concatenaciones ni interpolación: el
  escáner automático (`core:translation:*`) solo detecta literales estáticos. Un
  partial reutilizable recibe textos ya traducidos del padre, nunca prefijos de
  claves.
- Añade cualquier clave nueva en **los 6 locales** configurados en
  `config/app.php` (`en_US`, `es_ES`, `fr_FR`, `pt_BR`, `he_IL`, `ar_AE`), en
  orden alfabético dentro de su grupo.
- Los assets viven en `resources/views/assets/` (Gulp + SCSS + Tailwind +
  PurgeCSS + Webpack + manifests en `resources/views/assets/manifest/`). No
  presupongas Vite ni `npm run build` en la raíz del proyecto.
- No edites a mano archivos compilados de `public/build/`. Asegura que las clases
  CSS dinámicas sobrevivan a PurgeCSS.

## 9. Jobs, comandos, integraciones y archivos

- Los controllers no importan ni despachan jobs directamente: invocan acciones
  mediante la factory. Jobs y comandos no contienen lógica de negocio: cargan la
  fila y el contexto necesario (`app('user')`, `app('language')`, `actingAs()`) y
  delegan en una acción mediante `$this->factory(...)->action()->...`.
- Los jobs extienden `Core\Job\JobAbstract` (o el `JobAbstract` del dominio).
  Reutiliza `rowOrDeleteAndException(Model::class)` y
  `$this->middlewareWithoutOverlapping()`. Implementa `ShouldBeUnique`
  (`$uniqueFor` y `uniqueId()`) cuando el trabajo no deba encolarse dos veces
  para la misma entidad. Un job de otro dominio vive en ese dominio destino.
- Despacha jobs desde una acción después de confirmar la persistencia cuando
  dependan de filas guardadas. Conserva idempotencia, reintentos y el reporte de
  errores en `failed()`.
- Los comandos extienden `CoreApp\Command\CommandAbstract` (o el `CommandAbstract`
  del dominio) y se autodescubren en `app/Domains/*/Command`. Siguen la firma
  `{domain}:{action} {--id=}`, registran `[START]` y `[END]`, validan opciones
  con `checkOptions()`, las mapean con `requestWithOptions()` y delegan en
  `$this->factory()->action()->...`.
- Las tareas programadas viven en `Schedule/Manager.php` (extendiendo
  `Core\Schedule\ScheduleAbstract`) y **deben registrarse manualmente** en
  `App\Console\Kernel::schedule()`.
- Reutiliza los servicios transversales de `app/Services/` (`Curl`, `Gpx`,
  `Locate`, `Protocol`, `Server`, `Telegram`, `Helper`, etc.) y `helper()` /
  `service()` antes de duplicar utilidades. No añadas dependencias de Composer
  sin aprobación explícita.
- Para HTTP usa `App\Services\Curl\Curl`. En tests, `Http::fake()` no intercepta
  `Curl`; usa `Curl::fake(...)` o `$this->curlFake(...)`.
- La respuesta de un servicio externo o trama de protocolo no es dato validado de
  la acción: valida y normaliza su estructura antes de persistir.
- Para escritura de archivos usa `helper()->mkdir()` y `helper()->filePutContents()`
  (con `LOCK_EX`). Persiste el estado de éxito solo tras confirmar la escritura y
  no absorbas fallos de E/S como si el archivo fuera válido.

## 10. Verificación y revisión antes de entregar

Elige las comprobaciones según el cambio. Una edición documental no exige
ejecutar la suite completa; un cambio en permisos, consultas o negocio exige una
prueba de regresión sobre el comportamiento real, no un test que copie la
implementación.

1. Revisa `git status`, versión de PHP y configuración antes de ejecutar.
   Conserva cambios ajenos y no formatees archivos fuera del alcance.
2. Las pruebas PHP viven en `app/Domains/*/Test/{Controller,ControllerApi,Unit}`
   según `phpunit.xml` y extienden `CoreApp\Test\{Controller,ControllerApi,Feature,Unit}`
   (sobre `tests/TestsAbstract.php`, que usa `RefreshDatabase`). En permisos,
   prueba con otro usuario válido, además de `admin` y `managerMode`. Usa
   `Curl::fake()` / `Mail::fake()` para integraciones externas.
3. Antes de ejecutar PHPUnit con BD, comprueba `phpunit.xml` (`DB_CONNECTION=test`)
   y `.env` (`DB_TEST_*`) para confirmar que `DB_TEST_DATABASE` está separada de
   la base principal (`DB_DATABASE`). Ejecuta pruebas concretas con
   `php vendor/bin/phpunit ruta/al/Test.php` o `--filter`, o
   `php vendor/bin/paratest` cuando haga falta la suite completa.
4. Aplica los verificadores instalados sobre los archivos concretos modificados:

   ```bash
   php -l ruta.php
   php vendor/bin/php-cs-fixer fix --config=.php-cs-fixer.php --dry-run --diff ruta.php
   php vendor/bin/pint --test ruta.php
   php vendor/bin/phpstan analyse --no-progress ruta.php
   git diff --check
   ```

   `composer quality` oculta fallos con `|| true`; no lo presentes como verde.
   Distingue errores preexistentes de los introducidos, sin taparlos con casts
   ficticios, supresiones injustificadas ni cambios fuera de alcance.
5. Para cambios de assets, revisa `resources/views/assets/gulpfile.js` y
   `resources/views/assets/manifest/*.json`. Desde `resources/views/assets/`,
   `./node_modules/.bin/gulp build` limpia y regenera `public/build/`. Un build
   limpio no sustituye comprobar la UI afectada.
6. Comandos con efectos colaterales (`composer translation`, `artisan migrate`,
   `composer deploy*`, `docker/*.sh`, `test-install.sh`) modifican archivos,
   bases de datos o servicios: no los ejecutes como comprobaciones de lectura.

### Lista de revisión antes de entregar

Comprueba el diff completo contra estos puntos:

- Variables locales y parámetros en `snake_case`; propiedades de clase en `lowerCamelCase`.
- Compatible con PHP 8.2+ (sin `new X()->y()` sin paréntesis) y sin operador `!`.
- Sin comentarios ni PHPDoc redundante; líneas vacías entre métodos y bloques de pasos.
- Cada `if` tiene su condición en una sola línea; las condiciones multilínea se evalúan en métodos propios.
- `handle()` orquesta; arrays `*Data()`, consultas, `check*()` y cuerpos de `foreach` están separados.
- Modelo y pivot enlazan su builder y colección; acceso a entidades mediante ese builder.
- Subconsultas en métodos propios con retorno builder y `Model::query()` nuevo; columnas calificadas con `addTable()`.
- Factory con dominio, fila y payload correctos; `actionHandleTransaction()` cuando hay escrituras múltiples.
- Ningún dato consumido falta en `Validate\*`; sin `??` defensivos sobre claves declaradas en reglas.
- Alcance y permisos (`byUserOrManager`, `byUserId`, `dataUserId`) conservados; PK/FKs presentes en `select*` y sin N+1.
- Envoltura de paginación y contratos API intactos; fractals sin consultas, sin ternarios inline ni campos sensibles.
- Claves de traducción literales en los 6 locales; sin consultas ni lógica de negocio en Blade o JS.
- Verificación adecuada ejecutada. Informa claramente qué se ejecutó, qué pasó, qué falló y qué quedó pendiente.

## Fuentes para comprobar los patrones

Estos enlaces muestran las bases y flujos contrastados del repositorio; abre el
original cuando cambies un contrato y actualiza esta guía si cambia el patrón
global. Los ejemplos antiguos pueden incumplir parte del formato actual: copia el
contrato confirmado y aplica el estilo de esta guía.

| Contrato | Código de referencia |
|---|---|
| Contexto de dominio y fila | [Factory trait](app/Domains/Core/Traits/Factory.php) y [resolución de factories](app/Domains/Core/Service/Factory/Factory.php) |
| Validación y transacción | [ActionFactoryAbstract](app/Domains/Core/Action/ActionFactoryAbstract.php), [ValidateAbstract Core](app/Domains/Core/Validate/ValidateAbstract.php) y [normalización de datos](app/Services/Validator/Data.php) |
| Ownership y acciones | [ActionAbstract CoreApp](app/Domains/CoreApp/Action/ActionAbstract.php), [CreateUpdateAbstract Expense](app/Domains/Expense/Action/CreateUpdateAbstract.php) y [Update Expense](app/Domains/Expense/Action/Update.php) |
| Builders compartidos | [Builder Core](app/Domains/Core/Model/Builder/BuilderAbstract.php) y [Builder CoreApp](app/Domains/CoreApp/Model/Builder/BuilderAbstract.php) |
| Enlace modelo, pivot y builder | [Vehicle](app/Domains/Vehicle/Model/Vehicle.php), [pivot MaintenanceMaintenanceItem](app/Domains/Maintenance/Model/MaintenanceMaintenanceItem.php) y [builder Vehicle](app/Domains/Vehicle/Model/Builder/Vehicle.php) |
| Entrada web y precarga | [ControllerWebAbstract](app/Domains/Core/Controller/ControllerWebAbstract.php), [Service Core](app/Domains/Core/Controller/Service/ControllerAbstract.php), [Service CoreApp](app/Domains/CoreApp/Controller/Service/ControllerAbstract.php) y [Service Update Expense](app/Domains/Expense/Controller/Service/Update.php) |
| API y permisos de consulta | [Loader API Vehicle](app/Domains/Vehicle/ControllerApi/ControllerApiAbstract.php) y [servicio Index Vehicle](app/Domains/Vehicle/ControllerApi/Service/Index.php) |
| Serialización | [FractalAbstract](app/Domains/Core/Fractal/FractalAbstract.php) y [FractalFactory Vehicle](app/Domains/Vehicle/Fractal/FractalFactory.php) |
| Jobs y comandos | [Job Core](app/Domains/Core/Job/JobAbstract.php), [Job Refuel](app/Domains/Refuel/Job/JobAbstract.php) y [Command Core](app/Domains/Core/Command/CommandAbstract.php) |
| Migraciones y vistas | [MigrationAbstract](app/Domains/Core/Migration/MigrationAbstract.php), [Select component](app/View/Components/Select.php) y [partial Expense](resources/views/domains/expense/molecules/create-update.blade.php) |

## Mantener esta guía

Actualiza aquí los patrones globales confirmados; no los dupliques en otros
archivos de instrucciones ni acumules reglas puntuales de un issue. Los ejemplos
nuevos deben cumplir todas las reglas anteriores, incluidos nombres de variables
y helpers. Los puntos de entrada de otros asistentes (como
`.cursor/rules/project.mdc`) solo remiten a este archivo.
