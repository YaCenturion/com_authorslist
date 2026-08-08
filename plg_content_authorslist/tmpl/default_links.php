<?php

/**
 * @package     Joomla.Plugin
 * @subpackage  Content.authorslist
 *
 * @copyright   (C) 2026 Boris Drozdovsky. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\Component\Content\Site\Helper\RouteHelper as ArticleRouteHelper;

/**
 * "More articles by this author" block.
 *
 * @var \Drozdovsky\Plugin\Content\Authorslist\Extension\Authorslist $this
 * @var object $author    The (single) mapped author; kept for future multi-author role display.
 * @var array  $articles  List of other article rows: id, title, alias, catid, language
 */
?>
<div class="plg_al_more mt-4">
    <h3><?php echo Text::_('PLG_CONTENT_AUTHORSLIST_TITLE_MORE_ARTICLES'); ?></h3>
    <ul class="list-unstyled">
        <?php foreach ($articles as $article) :
            // The id:alias slug form is what com_content's router expects for SEF URLs
            // (the same convention core plugins like pagenavigation/mod_articles_category use).
            $slug = $article->alias !== '' ? $article->id . ':' . $article->alias : (string) $article->id;
            $link = Route::_(ArticleRouteHelper::getArticleRoute($slug, (int) $article->catid, $article->language));
        ?>
            <li>
                <a href="<?php echo $link; ?>">
                    <?php echo htmlspecialchars($article->title, ENT_QUOTES, 'UTF-8'); ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</div>
