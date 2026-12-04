<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Commodity;
use App\Models\CommodityFundingSource;
use App\Models\CommodityLocation;
use App\Models\Material;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    /**
     * Daftar model yang dapat dicatat sebagai subject audit log.
     *
     * @var array<int, class-string<Model>>
     */
    protected array $subjectModels = [
        Commodity::class,
        CommodityLocation::class,
        CommodityFundingSource::class,
        Material::class,
        Brand::class,
        User::class,
        Role::class,
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        /** @var class-string<Model> $modelClass */
        $modelClass = fake()->randomElement($this->subjectModels);
        $subject = $this->resolveSubjectInstance($modelClass);

        $action = fake()->randomElement(['created', 'updated', 'deleted']);
        $morphClass = $subject->getMorphClass();
        $modelBasename = class_basename($subject);
        $subjectLabel = $this->resolveSubjectLabel($subject);

        $causer = User::query()->inRandomOrder()->first();

        return [
            'log_name' => method_exists($subject, 'getLogName') ? $subject->getLogName() : 'data',
            'event' => "{$morphClass}.{$action}",
            'description' => Str::headline("{$modelBasename} {$action}"),
            'subject_type' => $morphClass,
            'subject_id' => $subject->getKey() ?? fake()->numberBetween(1, 100),
            'subject_label' => $subjectLabel,
            'causer_type' => $causer ? $causer->getMorphClass() : User::class,
            'causer_id' => $causer?->getKey(),
            'causer_name' => $causer?->name ?? fake()->name(),
            'diff' => $this->buildSampleDiff($action, $subjectLabel),
            'properties' => [
                'source' => 'factory',
            ],
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'request_url' => fake()->url(),
            'created_at' => fake()->dateTimeBetween('-30 days', 'now'),
        ];
    }

    /**
     * Arahkan audit log ke instance model atau class model tertentu.
     *
     * @param  Model|class-string<Model>  $subject
     */
    public function forSubject(Model|string $subject, ?string $action = null): static
    {
        return $this->state(function (array $attributes) use ($subject, $action): array {
            $instance = $subject instanceof Model
                ? $subject
                : $this->resolveSubjectInstance($subject);

            $resolvedAction = $action ?? str((string) ($attributes['event'] ?? 'updated'))->afterLast('.')->toString();
            $morphClass = $instance->getMorphClass();
            $subjectLabel = $this->resolveSubjectLabel($instance);

            return [
                'log_name' => method_exists($instance, 'getLogName') ? $instance->getLogName() : ($attributes['log_name'] ?? 'data'),
                'event' => "{$morphClass}.{$resolvedAction}",
                'description' => Str::headline(class_basename($instance)." {$resolvedAction}"),
                'subject_type' => $morphClass,
                'subject_id' => $instance->getKey() ?? fake()->numberBetween(1, 100),
                'subject_label' => $subjectLabel,
                'diff' => $this->buildSampleDiff($resolvedAction, $subjectLabel),
            ];
        });
    }

    /**
     * Indicate that the audit log was triggered without an authenticated causer.
     */
    public function withoutCauser(): static
    {
        return $this->state(fn (array $attributes): array => [
            'causer_type' => null,
            'causer_id' => null,
            'causer_name' => 'System',
        ]);
    }

    /**
     * Set a specific event and optional description.
     */
    public function event(string $event, ?string $description = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'event' => $event,
            'description' => $description ?? str($event)->replace('.', ' ')->headline()->toString(),
        ]);
    }

    /**
     * Ambil record acak dari database atau buat instance model sementara.
     *
     * @param  class-string<Model>  $modelClass
     */
    protected function resolveSubjectInstance(string $modelClass): Model
    {
        $existing = $modelClass::query()->inRandomOrder()->first();

        if ($existing instanceof Model) {
            return $existing;
        }

        $instance = new $modelClass;
        $instance->setAttribute($instance->getKeyName(), fake()->numberBetween(1, 100));
        $instance->setAttribute('name', fake()->words(2, true));

        return $instance;
    }

    /**
     * Ambil label yang representatif dari subject model.
     */
    protected function resolveSubjectLabel(Model $subject): string
    {
        $label = $subject->getAttribute('name')
            ?? $subject->getAttribute('title')
            ?? $subject->getAttribute('email');

        if (filled($label)) {
            return Str::limit((string) $label, 150, '');
        }

        return Str::limit(class_basename($subject).' #'.($subject->getKey() ?? fake()->numberBetween(1, 100)), 150, '');
    }

    /**
     * Bentuk payload diff yang selaras dengan struktur HasLogActivity.
     *
     * @return array<string, array{old: mixed, new: mixed}>|null
     */
    protected function buildSampleDiff(string $action, string $subjectLabel): ?array
    {
        return match ($action) {
            'created' => [
                'name' => ['old' => null, 'new' => $subjectLabel],
            ],
            'updated' => [
                'name' => ['old' => "{$subjectLabel} (Lama)", 'new' => $subjectLabel],
            ],
            'deleted' => [
                'name' => ['old' => $subjectLabel, 'new' => null],
            ],
            default => null,
        };
    }
}
