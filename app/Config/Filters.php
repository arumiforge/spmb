<?php

namespace Config;

use App\Filters\Inertia;
use App\Filters\MinifyHtml;
use App\Filters\StaffArea;
use App\Filters\WebsiteLanguage;
use CodeIgniter\Config\Filters as BaseFilters;
use CodeIgniter\Filters\Cors;
use CodeIgniter\Filters\CSRF;
use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\Filters\ForceHTTPS;
use CodeIgniter\Filters\Honeypot;
use CodeIgniter\Filters\InvalidChars;
use CodeIgniter\Filters\PageCache;
use CodeIgniter\Filters\PerformanceMetrics;
use CodeIgniter\Filters\SecureHeaders;
use Modules\Analitik\Filters\CountVisit;

class Filters extends BaseFilters
{
    /**
     * Configures aliases for Filter classes to
     * make reading things nicer and simpler.
     *
     * @var array<string, class-string|list<class-string>>
     *
     * [filter_name => classname]
     * or [filter_name => [classname1, classname2, ...]]
     */
    public array $aliases = [
        'csrf'          => CSRF::class,
        'toolbar'       => DebugToolbar::class,
        'honeypot'      => Honeypot::class,
        'invalidchars'  => InvalidChars::class,
        'secureheaders' => SecureHeaders::class,
        'cors'          => Cors::class,
        'forcehttps'    => ForceHTTPS::class,
        'pagecache'     => PageCache::class,
        'performance'   => PerformanceMetrics::class,
        'staff'         => StaffArea::class,
        'minifyhtml'    => MinifyHtml::class,
        'bahasa'        => WebsiteLanguage::class,
        'analitik'      => CountVisit::class,
        'inertia'       => Inertia::class,
    ];

    /**
     * List of special required filters.
     *
     * The filters listed here are special. They are applied before and after
     * other kinds of filters, and always applied even if a route does not exist.
     *
     * Filters set by default provide framework functionality. If removed,
     * those functions will no longer work.
     *
     * @see https://codeigniter.com/user_guide/incoming/filters.html#provided-filters
     *
     * @var array{before: list<string>, after: list<string>}
     */
    public array $required = [
        'before' => [
            'forcehttps', // Force Global Secure Requests
            'pagecache',  // Web Page Caching
            'bahasa',     // Website language prefix: staff/file paths and switched-off languages (D-109)
        ],
        'after' => [
            'bahasa',      // Remember the visitor's website language (D-109)
            'pagecache',   // Web Page Caching
            'performance', // Performance Metrics
            'toolbar',     // Debug Toolbar
        ],
    ];

    /**
     * List of filter aliases that are always
     * applied before and after every request.
     *
     * @var array{
     *     before: array<string, array{except: list<string>|string}>|list<string>,
     *     after: array<string, array{except: list<string>|string}>|list<string>
     * }
     */
    public array $globals = [
        'before' => [
            // 'honeypot',
            // The WhatsApp provider's status webhook is called by the provider, not a browser (D-157); it is
            // verified by a secret in its address instead.
            'csrf' => ['except' => ['pesan/webhook/*']],
            'inertia', // asset version check for React pages (409), D-132
            // 'invalidchars',
        ],
        'after' => [
            // 'honeypot',
            'secureheaders',
            'inertia',    // 303 after PUT/PATCH/DELETE, previous URL for Inertia visits (D-132)
            'minifyhtml', // smaller pages, view files untouched (D-094)
            'analitik',   // visitor statistics, public pages only (module Analitik)
        ],
    ];

    /**
     * List of filter aliases that works on a
     * particular HTTP method (GET, POST, etc.).
     *
     * Example:
     * 'POST' => ['foo', 'bar']
     *
     * If you use this, you should disable auto-routing because auto-routing
     * permits any HTTP method to access a controller. Accessing the controller
     * with a method you don't expect could bypass the filter.
     *
     * @var array<string, list<string>>
     */
    public array $methods = [];

    /**
     * List of filter aliases that should run on any
     * before or after URI patterns.
     *
     * Example:
     * 'isLoggedIn' => ['before' => ['account/*', 'profiles/*']]
     *
     * @var array<string, array<string, list<string>>>
     */
    public array $filters = [
        // Staff area: signed in, then forced password change / 2FA required by role.
        'session' => ['before' => ['admin', 'admin/*']],
        'staff'   => ['before' => ['admin', 'admin/*']],
        // Throttle sign-in and verification attempts per IP address.
        'auth-rates' => ['before' => ['masuk', 'verifikasi', 'verifikasi/*']],
    ];

    public function __construct()
    {
        parent::__construct();

        // Feature tests post forms without a CSRF token; the filter itself is framework-tested.
        if (ENVIRONMENT === 'testing') {
            unset($this->globals['before']['csrf'], $this->filters['auth-rates']);
        }
    }
}
