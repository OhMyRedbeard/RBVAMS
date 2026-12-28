<?php

namespace App\Modules;

/**
 * A module manifest read from modules/<Name>/module.json.
 */
class Module
{
    /**
     * @param  array<int, array{label: string, route: string, active?: string}>  $publicNav
     * @param  array<int, array{label: string, route: string, active?: string}>  $adminNav
     */
    public function __construct(
        public readonly string $slug,
        public readonly string $name,
        public readonly string $description,
        public readonly string $version,
        public readonly string $author,
        public readonly string $icon,
        public readonly ?string $provider,
        public readonly bool $builtIn,
        public readonly bool $enabledByDefault,
        public readonly int $order,
        public readonly string $path,
        public readonly array $publicNav = [],
        public readonly array $adminNav = [],
        public readonly bool $valid = true,
        public readonly ?string $error = null,
    ) {}

    public function withError(?string $error): self
    {
        return new self(
            slug: $this->slug,
            name: $this->name,
            description: $this->description,
            version: $this->version,
            author: $this->author,
            icon: $this->icon,
            provider: $this->provider,
            builtIn: $this->builtIn,
            enabledByDefault: $this->enabledByDefault,
            order: $this->order,
            path: $this->path,
            publicNav: $this->publicNav,
            adminNav: $this->adminNav,
            valid: false,
            error: $error,
        );
    }

    public function typeLabel(): string
    {
        return $this->builtIn ? 'Built-in module' : 'Custom module';
    }
}
