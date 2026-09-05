<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  System.TrialsRedirect
 *
 * @copyright   Copyright (C) NPEU 2026.
 * @license     MIT License; see LICENSE.md
 */

namespace NPEU\Plugin\System\TrialsRedirect\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Uri\Uri;
use Joomla\Event\Event;
use Joomla\Event\SubscriberInterface;

/**
 * Redirect archived trials to the correct URL.
 */
class TrialsRedirect extends CMSPlugin implements SubscriberInterface
{
    protected $autoloadLanguage = true;

    /**
     * An internal flag whether plugin should listen any event.
     *
     * @var bool
     *
     * @since   4.3.0
     */
    protected static $enabled = false;

    /**
     * Constructor
     *
     */
    public function __construct($subject, array $config = [], bool $enabled = true)
    {
        // The above enabled parameter was taken from the Guided Tour plugin but it always seems
        // to be false so I'm not sure where this param is passed from. Overriding it for now.
        $enabled = true;


        #$this->loadLanguage();
        $this->autoloadLanguage = $enabled;
        self::$enabled          = $enabled;

        parent::__construct($subject, $config);
    }

    /**
     * function for getSubscribedEvents : new Joomla 4 feature
     *
     * @return array
     *
     * @since   4.3.0
     */
    public static function getSubscribedEvents(): array
    {
        return self::$enabled ? [
            'onAfterInitialise' => 'onAfterInitialise'
        ] : [];
    }

    /**
     * @param   Event  $event
     *
     * @return  void
     */
    public function onAfterInitialise(Event $event): void
    {
        $app = Factory::getApplication();
        $router = $app->getRouter();

        // Attach the callback to the router
        $router->attachParseRule([$this, 'parseRules'], $router::PROCESS_BEFORE);
        $router->attachBuildRule([$this, 'buildRules'], $router::PROCESS_BEFORE);
    }

        /**
     * @param   RouterSite  $router  The Joomla site Router
     * @param   URI         $uri     The URI to parse
     *
     * @return  array  The array of processed URI variables
     */
    public function buildRules($router, $uri)
    {
        // No need for anything here, but keep in case things change.
    }

    /**
     * Add parse rule to router.
     *
     * @param   JRouter  &$router  JRouter object.
     * @param   JUri     &$uri     JUri object.
     *
     * @return   void
     */
    public function parseRules($router, $uri)
    {
        $user = Factory::getUser();
        $path = $uri->getPath();

        if (empty(trim($path))) {
            return;
        }

        #echo '<pre>'; var_dump($path); echo '</pre>'; exit;
        #echo '<pre>'; var_dump($uri->path); echo '</pre>'; exit;
        // We need to select of list of trials that have expired and either need redireecting to its
        // archive page, or to list fragment.
        $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $query = $db->getQuery(true);
        $query->select($db->quoteName(['alias', 'web_landing_include']))
           ->from($db->quoteName('#__trials'))
           ->where($db->quoteName('alias') . ' != ""')
           ->where($db->quoteName('status') . ' = "archive"');

        $db->setQuery($query);
        $results = $db->loadAssocList('alias');
        #echo '<pre>'; var_dump($results); echo '</pre>'; exit;
        if (array_key_exists($path, $results)) {
            #echo '<pre>'; var_dump($results[$path]); echo '</pre>'; exit;
            // So the path the user requested matches an Archived Trial. We now need to forward to
            // an Archive Page if it has one, or the a directory fragment.
            // First we need to get the path of the trials archive. The ID might not be consistent
            // across DEV / TEST / LIVE and the path might change if there's a restructure, but
            // the 'link' should be consistent and should be unique (there should only be one
            // Trials Archive):
            $query = $db->getQuery(true);
            $query->select($db->quoteName('path'))
                  ->from($db->quoteName('#__menu'))
                  ->where($db->quoteName('link') . ' = "index.php?option=com_trials&view=trials"');
            $db->setQuery($query);
            $new_path = $db->loadResult();

            $app = Factory::getApplication();
            if ($results[$path]['web_landing_include'] == 'Y') {
                $app->redirect($new_path . '/' . $path);
            } else {
                #echo '<pre>'; var_dump($new_path . '#' . $path); echo '</pre>'; exit;
                $app->redirect($new_path . '#' . $path);
            }
            return;
        }
    }
}