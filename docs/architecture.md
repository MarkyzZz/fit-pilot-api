# Architecture & conventions

The default patterns for all API code. New endpoints follow them; existing code is moved to them when it is touched.

## Request flow

```
Route → FormRequest → Controller → Action (writes) / Repository (reads) → Resource
```

Controllers stay thin: validate with a FormRequest, call an Action or a Repository, return an API Resource.

## Controllers

- A CRUD resource (e.g. workouts) gets one resource controller, `app/Http/Controllers/<Model>Controller.php`,
  with the standard `index` / `store` / `show` / `update` / `destroy` methods, registered with
  `Route::apiResource(...)->only([...])`
- Authorize per method with `->middlewareFor('show', 'can:view,workout')` on the resource registration
- Inject the Repository in the constructor and each Action into the method that uses it
- Endpoints that are not part of a CRUD resource (auth, search, recommendations) stay single-action
  controllers with `__invoke`

## Actions: code that stores data

Anything that creates, updates, deletes or syncs data lives in an Action, never in a controller or a model.

- Location: `app/Actions/<Domain>/<Verb><Model>Action.php`, e.g. `app/Actions/Workout/CreateWorkoutAction.php`
- One public method: `handle()`
- Input: a readonly DTO (see below), plus models it acts on (e.g. `User $user`)
- Code that runs more than one write query is wrapped in `DB::transaction()`

```php
class CreateWorkoutAction
{
    public function handle(User $user, CreateWorkoutData $data): Workout
    {
        return DB::transaction(static function () use ($user, $data): Workout {
            // create the workout, then its exercises
        });
    }
}
```

## DTOs: input of an Action

- Location: `app/Data/<Domain>/`, e.g. `app/Data/Workout/CreateWorkoutData.php`
- `readonly` classes with typed, promoted constructor properties
- Built by the FormRequest from the validated input with `toData()`, so Actions never see the HTTP request
  and can be reused from jobs, commands and seeders

```php
public function store(StoreWorkoutRequest $request, CreateWorkoutAction $createWorkout): JsonResponse
{
    $workout = $createWorkout->handle($request->user(), $request->toData());
    // ...
}
```

## Repositories: queries that read data

- Location: `app/Repositories/<Domain>/`, with the interface next to its implementation:
  - `app/Repositories/Exercise/ExerciseRepositoryInterface.php`
  - `app/Repositories/Exercise/ExerciseRepository.php`
- Every interface is bound to its implementation in `AppServiceProvider::$bindings`
- Controllers and Actions inject the **interface**, never the concrete class

```php
public array $bindings = [
    ExerciseRepositoryInterface::class => ExerciseRepository::class,
];
```

## Domains

Actions, DTOs and Repositories are grouped by the same domain folders: `Workout`, `Exercise`, `MuscleGroup`, …

## Models

Models keep only relationships, casts, fillable attributes and framework hooks
(e.g. `User::sendEmailVerificationNotification()`). No business logic.

## Enums

Fixed sets of values are enums in `app/Enums`, validated with `Rule::enum()`,
e.g. `PerPage` (12, 25, 50, 100) for every paginated endpoint.

## Code style

- Prefer Laravel to raw PHP, Eloquent to raw SQL and Facades to helpers (`Str::` over `str()`)
- Prefer Laravel collections (`map`, `filter`, `mapWithKeys`, `flatMap`, `keys`…) to native array functions
  and loops that build arrays
- Always `$request->validated()`, never `$request->all()`
- API responses go through API Resources with camelCase keys
- No `declare(strict_types=1);`
- No prose comments; keep only `@param` / `@return` / `@var` type tags that PHP types can't express
- Format with Pint: `docker exec fp-api ./vendor/bin/pint --dirty`

## Migrations

- One DDL operation per migration; split migrations that do more
- `SkipsOnSqlite` is only for data-only migrations with dialect-specific SQL, never for schema migrations

## Tests

- Each endpoint has a test for the JSON structure (`assertJsonStructure`, every key) and a test for the values
  (`assertJsonPath` / `assertJsonFragment`, at least the keys that matter most)
- Use `#[DataProvider]` when tests differ only in input and expected result, e.g. one row per invalid payload
  and the field expected to fail
- Pure logic (e.g. `MuscleGroupSlug::fromDatasetMuscle()`) gets a unit test instead of many endpoint calls
- Factories don't define foreign keys. Tests set relationships with `->for(...)` / `->has(...)`, or with a
  dedicated factory method (e.g. `forWorkout($workout)`) when Laravel can't resolve the relationship itself
- Run the suite in Docker: `docker exec fp-api php artisan test`
