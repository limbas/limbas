<!doctype html>
@php
    /**
     * @copyright Limbas GmbH <https://limbas.com>
     * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
     *
     * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
     * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
     */
@endphp
<html data-bs-theme="{{ $farbschema['theme'] }}" lang="{{ substr($session['setlocale'] ?? 'de', 0, 2) }}">

@include('layouts.parts.head')

<body><!-- class="{{ $bodyclass }}" {{ $ONLOAD }} {{ $ONUNLOAD }} {{ $ONKEYDOWN }} {{ $ONCLICK }} {{ $ONBLUR }} {{ $ONMOUSEDOWN }} {{ $ONMOUSEUP }} -->


@yield('content')

@stack('scripts')

@include('layouts.parts.error')

</body>
</html>

