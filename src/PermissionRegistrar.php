<?php

namespace DirectoryTree\Authorization;

use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Auth\Access\Gate;
use PDOException;

class PermissionRegistrar
{
    /**
     * The auth gate.
     *
     * @var Gate
     */
    protected $gate;

    /**
     * The cache manager.
     *
     * @var CacheManager
     */
    protected $cache;

    /**
     * PermissionRegistrar constructor.
     *
     * @param Gate         $gate
     * @param CacheManager $manager
     */
    public function __construct(Gate $gate, CacheManager $manager)
    {
        $this->gate = $gate;
        $this->cache = $manager;
    }

    /**
     * Registers permissions into the gate.
     *
     * @return void
     */
    public function register()
    {
        foreach ($this->getPermissions() as $permission) {
            $name = $permission->name;

            $this->gate->define($name, static function ($user) use ($name) {
                return app(self::class)->check($user, $name);
            });
        }
    }

    /**
     * Check the user's access to a database permission.
     *
     * @param mixed  $user
     * @param string $ability
     *
     * @return bool|null
     */
    public function check($user, $ability)
    {
        foreach ($this->getPermissions() as $permission) {
            if ($permission->name === $ability) {
                return $user->hasPermission($permission);
            }
        }
    }

    /**
     * Fetch the collection of permissions.
     *
     * @return \Illuminate\Database\Eloquent\Collection|array
     */
    public function getPermissions()
    {
        try {
            if (Authorization::$cachesPermissions) {
                return $this->cache->remember(Authorization::cacheKey(), Authorization::cacheExpiresIn(), function () {
                    return Authorization::permission()->get();
                });
            }

            return Authorization::permission()->get();
        } catch (PDOException $e) {
            // Migrations haven't been ran yet.
        }

        return [];
    }

    /**
     * Flushes the permission cache.
     *
     * @return void
     */
    public function flushCache()
    {
        $this->cache->forget(Authorization::cacheKey());
    }
}
