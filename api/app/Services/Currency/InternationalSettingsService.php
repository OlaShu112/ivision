<?php

namespace App\Services\Currency;

use App\Models\PlatformSetting;
use App\Models\PlatformSettingHistory;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class InternationalSettingsService
{
    public const GROUP = 'international';

    /*
    |--------------------------------------------------------------------------
    | Editable International Settings
    |--------------------------------------------------------------------------
    */

    private const SETTINGS = [
        'allow_manual_selection' =>
            'currencies.resolution.allow_manual_selection',

        'use_business_country' =>
            'currencies.resolution.use_business_country',

        'use_browser_locale' =>
            'currencies.resolution.use_browser_locale',

        'allow_manual_exchange_rates' =>
            'international.management.allow_manual_exchange_rates',

        'allow_regional_overrides' =>
            'currencies.pricing.allow_regional_overrides',
    ];

    private const DEFAULTS = [
        'allow_manual_selection' => true,

        'use_business_country' => true,

        'use_browser_locale' => true,

        'allow_manual_exchange_rates' => true,

        'allow_regional_overrides' => true,
    ];

    public function __construct(
        private readonly InternationalPermissionService $permissions,
        private readonly AuditService $audit
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Setting Storage Key
    |--------------------------------------------------------------------------
    */

    private function storageKey(
        string $key
    ): string {
        return 'international.' . $key;
    }

    /*
    |--------------------------------------------------------------------------
    | Default Configuration
    |--------------------------------------------------------------------------
    */

    public function defaults(): array
    {
        $defaults = [];

        foreach (self::SETTINGS as $key => $path) {
            $defaults[$key] = (bool) config(
                $path,
                self::DEFAULTS[$key]
            );
        }

        return $defaults;
    }

    /*
    |--------------------------------------------------------------------------
    | Editable Settings
    |--------------------------------------------------------------------------
    */

    public function editableSettings(): array
    {
        return array_keys(self::SETTINGS);
    }

    /*
    |--------------------------------------------------------------------------
    | Runtime Configuration Paths
    |--------------------------------------------------------------------------
    */

    public function configurationPaths(): array
    {
        return array_values(self::SETTINGS);
    }

    /*
    |--------------------------------------------------------------------------
    | Retrieve Persistent Settings
    |--------------------------------------------------------------------------
    */

    public function all(): array
    {
        $settings = $this->defaults();

        $keys = array_map(
            fn (string $key) =>
                $this->storageKey($key),

            array_keys(self::SETTINGS)
        );

        $records = PlatformSetting::query()
            ->where('group', self::GROUP)
            ->whereIn('key', $keys)
            ->get()
            ->keyBy('key');

        foreach (self::SETTINGS as $key => $path) {
            $record = $records->get(
                $this->storageKey($key)
            );

            if (!$record) {
                continue;
            }

            $value = $record->value['value'] ?? null;

            if (!is_bool($value)) {
                throw new RuntimeException(
                    'Invalid stored international setting: '
                    . $key
                );
            }

            $settings[$key] = $value;
        }

        return $settings;
    }

    /*
    |--------------------------------------------------------------------------
    | Apply Runtime Configuration
    |--------------------------------------------------------------------------
    */

    public function apply(): array
    {
        $settings = $this->all();

        foreach (self::SETTINGS as $key => $path) {
            config([
                $path => $settings[$key],
            ]);
        }

        return $settings;
    }

    /*
    |--------------------------------------------------------------------------
    | Update International Settings
    |--------------------------------------------------------------------------
    */

    public function update(
        User $administrator,
        array $data
    ): array {
        $this->permissions->authorize(
            $administrator,
            'international.settings.manage'
        );

        /*
         * Reject unknown and protected settings.
         */

        $allowed = [
            ...array_keys(self::SETTINGS),
            'reason',
        ];

        $unknown = array_diff(
            array_keys($data),
            $allowed
        );

        if (!empty($unknown)) {
            throw ValidationException::withMessages([
                'settings' => [
                    'Unknown or protected settings: '
                    . implode(', ', $unknown),
                ],
            ]);
        }

        /*
         * Validate submitted settings.
         */

        $rules = [
            'reason' => [
                'required',
                'string',
                'min:5',
                'max:1000',
            ],
        ];

        foreach (self::SETTINGS as $key => $path) {
            $rules[$key] = [
                'sometimes',
                'required',
                'boolean',
            ];
        }

        if (is_string($data['reason'] ?? null)) {
            $data['reason'] = trim(
                $data['reason']
            );
        }

        $validated = Validator::make(
            $data,
            $rules
        )->validate();

        $reason = $validated['reason'];

        unset($validated['reason']);

        if (empty($validated)) {
            throw ValidationException::withMessages([
                'settings' => [
                    'At least one editable setting is required.',
                ],
            ]);
        }

        $values = [];

        foreach ($validated as $key => $value) {
            $values[$key] = (bool) $value;
        }

        /*
         * Maintain consistent database lock ordering.
         */

        ksort($values);

        $defaults = $this->defaults();

        DB::transaction(function () use (
            $administrator,
            $values,
            $reason,
            $defaults
        ) {
            $before = [];

            $after = [];

            $changes = [];

            foreach ($values as $key => $value) {
                $storageKey = $this->storageKey(
                    $key
                );

                $setting = PlatformSetting::firstOrCreate(
                    [
                        'key' => $storageKey,
                    ],
                    [
                        'group' => self::GROUP,

                        'value' => [
                            'value' => $defaults[$key],
                        ],
                    ]
                );

                $setting = PlatformSetting::query()
                    ->whereKey($setting->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($setting->group !== self::GROUP) {
                    throw new RuntimeException(
                        'International setting key conflict.'
                    );
                }

                $previous = $setting->value['value']
                    ?? null;

                if (!is_bool($previous)) {
                    throw new RuntimeException(
                        'Invalid existing setting value.'
                    );
                }

                /*
                 * Ignore unchanged settings.
                 */

                if ($previous === $value) {
                    continue;
                }

                /*
                 * Persist the new setting.
                 */

                $setting->update([
                    'value' => [
                        'value' => $value,
                    ],

                    'updated_by' =>
                        $administrator->id,
                ]);

                /*
                 * Preserve setting history.
                 */

                PlatformSettingHistory::create([
                    'user_id' =>
                        $administrator->id,

                    'section' =>
                        self::GROUP,

                    'setting_key' =>
                        $storageKey,

                    'previous_value' => [
                        'value' => $previous,
                    ],

                    'new_value' => [
                        'value' => $value,
                    ],

                    'action' =>
                        'setting.updated',
                ]);

                $before[$key] = $previous;

                $after[$key] = $value;

                $changes[$key] = [
                    'previous' => $previous,

                    'current' => $value,
                ];
            }

            /*
             * Do not create duplicate audit records.
             */

            if (empty($changes)) {
                return;
            }

            /*
             * Record the administrative operation.
             */

            $this->audit->record(
                action:
                    'international.settings.updated',

                userId:
                    $administrator->id,

                entityType:
                    'platform_settings',

                metadata: [
                    'module' =>
                        'international',

                    'outcome' =>
                        'success',

                    'reason' =>
                        $reason,

                    'before' =>
                        $before,

                    'after' =>
                        $after,

                    'changes' =>
                        $changes,

                    'recorded_at' =>
                        now()->toIso8601String(),
                ]
            );
        }, 3);

        return $this->all();
    }
}