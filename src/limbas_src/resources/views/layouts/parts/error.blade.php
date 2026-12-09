@php
/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */

    use Limbas\lib\general\Log\Log;
    
    global $alert;
    global $session;
@endphp
@if(is_array($alert) && !empty($alert))
<script>
    
    @php    
        if($session['debug']){
            $alert[] = str_replace("\n","\\n",Log::getMessagesAsString(true));
        }
    
        $alert = array_unique($alert);
    @endphp
    showAlert('{{ implode("\\n", $alert) }}');
</script>
@endif
