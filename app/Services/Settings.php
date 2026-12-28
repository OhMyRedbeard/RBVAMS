<?php

namespace App\Services;

use App\Models\Setting;

class Settings
{
    /** @var array<string, string|null> */
    private array $values = [];

    private bool $loaded = false;

    /**
     * Get every setting, returning an empty set if the database is not ready yet.
     *
     * @return array<string, string|null>
     */
    public function all(): array
    {
        if ($this->loaded) {
            return $this->values;
        }

        try {
            $this->values = Setting::query()->pluck('value', 'key')->all();
            $this->loaded = true;
        } catch (\Throwable) {
            // Before installation (or during a database outage) settings fall back.
            return [];
        }

        return $this->values;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $values = $this->all();

        if (array_key_exists($key, $values) && $values[$key] !== null && $values[$key] !== '') {
            return $values[$key];
        }

        return $default;
    }

    public function set(string $key, ?string $value): void
    {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);

        $this->values[$key] = $value;

        if ($this->loaded) {
            $this->values = array_merge($this->values, [$key => $value]);
        }
    }

    /**
     * @param  array<string, string|null>  $values
     */
    public function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            $this->set($key, $value === null ? null : (string) $value);
        }
    }

    public function flush(): void
    {
        $this->values = [];
        $this->loaded = false;
    }
}
