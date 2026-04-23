# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Contexte du projet

**SyncGeo** — Application Symfony 7 / PHP 8.3 qui synchronise en continu les données sismiques de l'API publique USGS. Zéro perte de données garantie via l'Outbox Pattern. Architecture Hexagonale + DDD strict.

**Stack :** PHP 8.3, Symfony 7, API Platform 3, PostgreSQL 16, Redis 7, RabbitMQ 3, Symfony Messenger, Docker Compose.

---

## Commandes courantes

Toutes les commandes passent par `make`. Lancer `make help` pour la liste complète.

```bash
make init              # Premier démarrage : build → up → migrate → cache:clear
make up                # Démarrer tous les services (background)
make up-logs           # Démarrer la stack et afficher les logs (foreground)
make down              # Arrêter les containers (données conservées)
make down-v            # Arrêt + suppression des volumes (reset total)
make build             # Reconstruire les images sans cache
make ps                # État des containers
make bash              # Shell dans le container PHP
make bash-postgres     # psql dans le container PostgreSQL
make bash-redis        # redis-cli dans le container Redis
make console CMD="..." # Exécuter n'importe quelle commande bin/console
```

**Base de données & migrations :**
```bash
make migrate           # doctrine:migrations:diff + migrate
make migrate-run       # Exécuter les migrations existantes seulement
make schema-validate   # Valider le schéma Doctrine
make fixtures          # Charger les fixtures (reset BDD)
```

**Tests & qualité :**
```bash
make test              # Suite PHPUnit complète
make test-coverage     # Rapport HTML de couverture → var/coverage/
make lint              # php-cs-fixer (--dry-run --diff)
make analyse           # PHPStan niveau 8

# Lancer un seul test ou répertoire :
make console CMD="php bin/phpunit tests/EarthquakeContext/Domain/MagnitudeTest.php"
make console CMD="php bin/phpunit tests/EarthquakeContext/ --testdox"
```

**Messenger :**
```bash
make consume           # Démarrer le consumer manuellement (foreground, transport async)
make messenger-stats   # Statistiques des queues
```

**Logs :**
```bash
make logs              # Tous les services
make logs-php          # PHP-FPM uniquement
make logs-consumer     # Consumer Messenger uniquement
make logs-nginx        # Nginx
make logs-rabbitmq     # RabbitMQ
```

### Services Docker

| Service | Rôle | Port dev |
|---------|------|----------|
| `php` | PHP 8.3-FPM (runtime) | 9000 (interne) |
| `nginx` | Reverse proxy → PHP-FPM | `NGINX_HTTP_PORT` (défaut 8080) |
| `postgres` | PostgreSQL 16 | `POSTGRES_PORT` (défaut 5432) |
| `redis` | Cache & sessions | `REDIS_PORT` (défaut 6379) |
| `rabbitmq` | Message broker | 5672 / UI : `RABBITMQ_UI_PORT` (défaut 15672) |
| `consumer` | Worker Messenger dédié | — |

`docker-compose.yml` = config production. `docker-compose.override.yml` = surcharges dev (bind-mount, ports exposés, `APP_DEBUG=1`).

Variables d'environnement : copier `.env.docker` vers `.env` (`make init` le fait automatiquement). Ne jamais committer `.env` avec de vrais secrets.

---

## État d'implémentation

Le dépôt est bootstrappé (Symfony 7 + API Platform 3 installés, Docker fonctionnel, Messenger configuré). L'architecture DDD/Hexagonale n'est **pas encore commencée** : `src/` contient encore la structure Symfony par défaut. L'implémentation doit suivre l'ordre défini en fin de fichier.

**Namespace racine :** `App\` (PSR-4, `src/`). Les bounded contexts seront `App\EarthquakeContext\`, `App\AlertContext\`, `App\StatContext\`, `App\Shared\`.

---

## Règles absolues (ne jamais déroger)

- Zéro dépendance à Symfony/Doctrine dans le Domain layer
- Zéro logique métier dans Infrastructure ou Application
- Chaque écriture en base (earthquake + outbox_event) = une seule transaction Doctrine — jamais séparées
- Chaque Command/Query transite par le CommandBus ou QueryBus — jamais d'appel direct à un Service depuis un Controller
- Toute communication inter-contexte passe par des Domain Events — jamais d'import croisé entre Bounded Contexts
- Les entités Doctrine sont dans Infrastructure, les entités Domain sont de purs objets PHP sans annotation

---

## Architecture

### Structure des dossiers

```
src/
├── EarthquakeContext/                  # Bounded Context principal
│   ├── Domain/
│   │   ├── Model/
│   │   │   ├── Earthquake.php          # Aggregate Root
│   │   │   ├── EarthquakeId.php        # Value Object
│   │   │   ├── Magnitude.php           # Value Object
│   │   │   ├── Location.php            # Value Object (lat, lon, depth)
│   │   │   └── EarthquakeStatus.php    # Enum : new|updated|archived
│   │   ├── Event/
│   │   │   ├── EarthquakeCreated.php   # Domain Event
│   │   │   └── EarthquakeUpdated.php   # Domain Event
│   │   ├── Repository/
│   │   │   └── EarthquakeRepositoryInterface.php
│   │   ├── Service/
│   │   │   └── EarthquakeDomainService.php  # upsert logic, diff detection
│   │   └── Exception/
│   │       ├── InvalidMagnitudeException.php
│   │       └── DuplicateEarthquakeException.php
│   │
│   ├── Application/
│   │   ├── Command/
│   │   │   ├── SyncEarthquakes/
│   │   │   │   ├── SyncEarthquakesCommand.php
│   │   │   │   └── SyncEarthquakesHandler.php
│   │   │   └── ProcessOutbox/
│   │   │       ├── ProcessOutboxCommand.php
│   │   │       └── ProcessOutboxHandler.php
│   │   ├── Query/
│   │   │   ├── GetEarthquakeById/
│   │   │   │   ├── GetEarthquakeByIdQuery.php
│   │   │   │   └── GetEarthquakeByIdHandler.php
│   │   │   └── ListRecentEarthquakes/
│   │   │       ├── ListRecentEarthquakesQuery.php
│   │   │       └── ListRecentEarthquakesHandler.php
│   │   ├── DTO/
│   │   │   ├── EarthquakeDTO.php
│   │   │   └── UsgsFeatureDTO.php      # DTO de désérialisation API USGS
│   │   └── Port/
│   │       ├── UsgsApiPort.php         # Interface vers l'API USGS
│   │       └── OutboxPublisherPort.php # Interface vers le relay
│   │
│   └── Infrastructure/
│       ├── Persistence/
│       │   ├── Doctrine/
│       │   │   ├── Entity/
│       │   │   │   ├── EarthquakeEntity.php
│       │   │   │   └── OutboxEventEntity.php
│       │   │   ├── Repository/
│       │   │   │   ├── DoctrineEarthquakeRepository.php
│       │   │   │   └── DoctrineOutboxRepository.php
│       │   │   └── Mapper/
│       │   │       └── EarthquakeMapper.php     # Domain ↔ Entity
│       │   └── Migration/
│       ├── Http/
│       │   └── UsgsApiAdapter.php      # Implémente UsgsApiPort
│       ├── Messaging/
│       │   ├── RabbitMQ/
│       │   │   └── RabbitMQOutboxPublisher.php  # Implémente OutboxPublisherPort
│       │   └── Message/
│       │       ├── EarthquakeCreatedMessage.php
│       │       └── EarthquakeUpdatedMessage.php
│       ├── Cache/
│       │   └── RedisEarthquakeIdCache.php       # Déduplication via Redis
│       └── Scheduler/
│           └── SyncEarthquakesScheduler.php     # Symfony Scheduler (toutes 60s)
│
├── AlertContext/                        # Bounded Context secondaire
│   ├── Domain/Service/
│   │   └── AlertThresholdService.php    # magnitude >= 6.0
│   ├── Application/EventHandler/
│   │   └── OnEarthquakeCreatedSendAlert.php
│   └── Infrastructure/Messaging/
│       └── AlertConsumer.php
│
├── StatContext/                          # Bounded Context stats
│   ├── Application/EventHandler/
│   │   └── OnEarthquakeCreatedUpdateStats.php
│   └── Infrastructure/Cache/
│       └── RedisStatsAggregator.php
│
└── Shared/
    ├── Domain/
    │   ├── Bus/
    │   │   ├── CommandBusInterface.php
    │   │   ├── QueryBusInterface.php
    │   │   └── EventBusInterface.php
    │   ├── ValueObject/
    │   │   ├── AggregateId.php          # Base UUID Value Object
    │   │   └── Timestamp.php
    │   └── Event/
    │       └── DomainEventInterface.php
    └── Infrastructure/Bus/
        ├── SymfonyCommandBus.php
        ├── SymfonyQueryBus.php
        └── SymfonyEventBus.php
```

### Bounded Contexts

- **EarthquakeContext** — ingestion, stockage, publication des événements sismiques. Toute la logique d'upsert et de détection de changement (révision de magnitude par l'USGS).
- **AlertContext** — consomme les Domain Events. Déclenche une alerte si `magnitude >= 6.0`. Aucune connaissance de la persistence des earthquakes.
- **StatContext** — consomme les Domain Events. Agrège des stats par région/heure dans Redis. Aucune connaissance de la persistence des earthquakes.
- **Shared Kernel** — Bus interfaces, Value Objects communs, DomainEventInterface. Jamais de logique métier ici.

---

## Outbox Pattern — implémentation exacte

### Règle fondamentale

```php
// Dans SyncEarthquakesHandler — toujours dans une transaction unique
$this->entityManager->transactional(function() use ($earthquake, $event) {
    $this->earthquakeRepository->save($earthquake);
    $this->outboxRepository->append(OutboxEvent::from($event));
    // Si cette transaction échoue → rien n'est publié
    // Si elle réussit → l'événement SERA publié (garanti)
});
```

### Table outbox_events

```sql
id             UUID PK
aggregate_id   VARCHAR(50)   -- USGS earthquake id (ex: "us7000abc1")
aggregate_type VARCHAR(50)   -- toujours 'earthquake'
event_type     VARCHAR(80)   -- 'earthquake.created' | 'earthquake.updated'
payload        JSONB
status         VARCHAR(20)   -- pending | published | failed
attempts       SMALLINT DEFAULT 0
created_at     TIMESTAMPTZ DEFAULT now()
published_at   TIMESTAMPTZ NULL

INDEX : (status, created_at) WHERE status = 'pending'
```

### Buses Messenger (déjà configurés dans `config/packages/messenger.yaml`)

| Bus | Nom Symfony | Middleware |
|-----|-------------|------------|
| CommandBus | `command.bus` | `doctrine_transaction` (wrapping automatique) |
| QueryBus | `query.bus` | aucun |
| EventBus | `event.bus` | `allow_no_handlers: true` |

Transport `failed` : `doctrine://default?queue_name=failed` (Doctrine, pas RabbitMQ).

### Relay (ProcessOutboxHandler)

- Lit les lignes `status = pending` par batch de 50
- Publie dans RabbitMQ via `OutboxPublisherPort`
- Marque `published` après ACK RabbitMQ
- En cas d'échec : incrémente `attempts`, passe à `failed` après 3 essais
- Retry exponentiel : 1s, 5s, 30s
- Déclenché toutes les 10s par Symfony Scheduler
- Expose métrique `outbox_pending_count` pour Prometheus

---

## Patterns de code

### Value Objects

```php
final class Magnitude
{
    private function __construct(private readonly float $value) {}

    public static function of(float $value): self
    {
        if ($value < -2.0 || $value > 10.0) {
            throw new InvalidMagnitudeException($value);
        }
        return new self(round($value, 1));
    }

    public function isSignificant(): bool { return $this->value >= 6.0; }
    public function value(): float { return $this->value; }
    public function equals(self $other): bool { return $this->value === $other->value; }
}
```

Tous les Value Objects : `final`, constructeur privé, factory `of()`, `equals()`, immutables, auto-validants.

### Aggregate Root

```php
final class Earthquake
{
    private array $domainEvents = [];

    private function __construct(
        private readonly EarthquakeId $id,
        private Magnitude $magnitude,
        private Location $location,
        private EarthquakeStatus $status,
        private readonly \DateTimeImmutable $occurredAt,
        private \DateTimeImmutable $updatedAt,
    ) {}

    public static function create(EarthquakeId $id, Magnitude $magnitude,
        Location $location, \DateTimeImmutable $occurredAt): self
    {
        $earthquake = new self($id, $magnitude, $location,
            EarthquakeStatus::New, $occurredAt, $occurredAt);
        $earthquake->record(new EarthquakeCreated($id, $magnitude, $location));
        return $earthquake;
    }

    public function revise(Magnitude $newMagnitude): void
    {
        if ($this->magnitude->equals($newMagnitude)) return;
        $this->magnitude = $newMagnitude;
        $this->updatedAt = new \DateTimeImmutable();
        $this->record(new EarthquakeUpdated($this->id, $newMagnitude));
    }

    public function pullDomainEvents(): array
    {
        $events = $this->domainEvents;
        $this->domainEvents = [];
        return $events;
    }

    private function record(DomainEventInterface $event): void
    {
        $this->domainEvents[] = $event;
    }
}
```

### Ports (interfaces Application layer)

```php
interface UsgsApiPort
{
    /** @return UsgsFeatureDTO[] */
    public function fetchLastHour(): array;
    public function fetchSince(\DateTimeImmutable $since): array;
}

interface OutboxPublisherPort
{
    public function publish(OutboxEvent $event): void;
    public function publishBatch(array $events): void;
}

interface EarthquakeRepositoryInterface
{
    public function findById(EarthquakeId $id): ?Earthquake;
    public function save(Earthquake $earthquake): void;
    /** @return EarthquakeId[] */
    public function findKnownIds(array $usgsIds): array;
}
```

---

## Règles sur les tests

- `Domain/` : tests unitaires purs, zéro mock de framework
- `Application/` : tests avec mocks des Ports uniquement
- `Infrastructure/` : tests d'intégration avec vraie DB de test
- Nommage : `[Classe]Test.php`, méthodes `test_[scenario]_[expected]`
- Coverage minimum : 90% sur Domain, 80% sur Application

```php
final class MagnitudeTest extends TestCase
{
    public function test_valid_magnitude_creates_value_object(): void
    {
        $m = Magnitude::of(7.2);
        $this->assertSame(7.2, $m->value());
        $this->assertTrue($m->isSignificant());
    }

    public function test_magnitude_below_minus_two_throws(): void
    {
        $this->expectException(InvalidMagnitudeException::class);
        Magnitude::of(-3.0);
    }
}
```

---

## Conventions de nommage

| Concept | Convention | Exemple |
|---------|------------|---------|
| Aggregate | Nom métier, singulier | `Earthquake` |
| Value Object | Concept métier précis | `Magnitude`, `Location` |
| Domain Event | Passé composé | `EarthquakeCreated` |
| Command | Impératif | `SyncEarthquakesCommand` |
| Query | Interrogatif | `GetEarthquakeByIdQuery` |
| Handler | Suffixe `Handler` | `SyncEarthquakesHandler` |
| Port (interface) | Suffixe `Port` ou `Interface` | `UsgsApiPort` |
| Adapter | Technologie + Port | `UsgsApiAdapter` |
| Repository impl | Technologie + Repository | `DoctrineEarthquakeRepository` |

---

## Ce que Claude Code NE doit PAS faire

- Créer des Services Symfony dans le Domain layer
- Injecter `EntityManagerInterface` dans Application ou Domain
- Appeler un Repository directement depuis un Controller
- Créer des événements Symfony (`EventDispatcher`) dans le Domain — utiliser `DomainEventInterface` du Shared Kernel
- Utiliser `#[ORM\Entity]` sur les classes Domain
- Mélanger la logique de publication RabbitMQ dans le SyncHandler — c'est le rôle exclusif du ProcessOutboxHandler
- Créer des getters/setters publics sur l'Aggregate Root — exposer uniquement les méthodes métier

---

## Ordre d'implémentation

1. `Shared/` — Bus interfaces + Value Object base + DomainEventInterface
2. `EarthquakeContext/Domain/` — Model complet + Events + Repository interface
3. `EarthquakeContext/Application/` — Commands + Handlers + Ports
4. `EarthquakeContext/Infrastructure/Persistence/` — Entités Doctrine + Mappers + Repository implementations
5. `EarthquakeContext/Infrastructure/Http/` — UsgsApiAdapter
6. Outbox : `OutboxEventEntity` + `ProcessOutboxHandler` + `RabbitMQOutboxPublisher`
7. `AlertContext/` et `StatContext/` — consumers Messenger
8. Tests unitaires Domain, puis tests intégration Infrastructure
