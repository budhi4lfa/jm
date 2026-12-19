<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 *
 * Extend this class in any new controllers:
 * ```
 *     class Home extends BaseController
 * ```
 *
 * For security, be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */

    // protected $session;

    /**
     * @param CLIRequest|IncomingRequest $request
     *
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Load here all helpers you want to be available in your controllers that extend BaseController.
        // Caution: Do not put the this below the parent::initController() call below.
        // $this->helpers = ['form', 'url'];

        // Caution: Do not edit this line.
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.
        // $this->session = service('session');
    }

    /** The framework's limiter reads and saves its count in two steps, so requests at the same moment must take turns. */
    protected function throttle(string $key, int $capacity, int $seconds, int $cost = 1): bool
    {
        $lock = @fopen(WRITEPATH . 'cache/throttle.lock', 'c');
        if ($lock === false || ! flock($lock, LOCK_EX)) {
            log_message('error', 'Attempt limit could not be locked.');
        }
        try {
            return service('throttler')->check($key, $capacity, $seconds, $cost);
        } finally {
            if ($lock !== false) {
                fclose($lock);
            }
        }
    }

    /** Hash of the visitor's address, kept only temporarily. One IPv6 customer owns a whole /64, so that counts as one. */
    protected function network(): string
    {
        $address = $this->request->getIPAddress();
        $packed = @inet_pton($address);
        if ($packed !== false && strlen($packed) === 16 && ! str_starts_with($packed, str_repeat("\0", 10) . "\xFF\xFF")) {
            $address = bin2hex(substr($packed, 0, 8));
        }

        return hash('sha256', $address);
    }
}
