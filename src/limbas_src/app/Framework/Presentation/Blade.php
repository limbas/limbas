<?php
/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */
namespace Limbas\app\Framework\Presentation;

use eftec\bladeone\BladeOne;

class Blade extends BladeOne
{

    /**
     * Prints the versioned url to a given asset
     *
     * @param string $expression
     *
     * @return string
     */
    protected function compileVersionedAsset(string $expression): string
    {
        return $this->phpTagEcho . "(isset(\$this->assetDict[$expression]))?\$this->assetDict[$expression]:\$this->baseUrl.'/'.$expression.'?v=' . \$umgvar['version']; ?>";
    }


    /**
     * Prints the url to a given path
     *
     * @param string $expression
     *
     * @return string
     */
    protected function compileRoute(string $expression): string
    {
        global $umgvar;
        return $this->phpTagEcho . "route($expression); ?>";
    }


    /**
     * Prints the url to a given path starting from base url
     *
     * @param string $expression
     *
     * @return string
     */
    protected function compileBaseUrl(string $expression): string
    {
        return $this->phpTagEcho . "\$this->baseUrl.'/'.$expression; ?>";
    }
    
}
