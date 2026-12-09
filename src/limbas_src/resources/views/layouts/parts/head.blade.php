<head>
    <title>Limbas Enterprise Unifying Framework V {{ $umgvar['version'] }}</title>
    
    <meta name="title" content="Limbas Enterprise Unifying Framework V {{ $umgvar['version'] }}">
    <meta name="author" content="LIMBAS GmbH">
    <meta name="publisher" content="LIMBAS GmbH">
    <meta name="copyright" content="LIMBAS GmbH">
    <meta name="description" content="Limbas Enterprise Unifying Framework">
    <meta name="version" content="{{ $umgvar['version'] }}">
    
    <meta charset="{{ $umgvar['charset'] }}"/>
    
    <link rel="icon" type="image/x-icon" href="@baseUrl('favicon.ico')">
    <meta name="viewport" content="width=device-width, initial-scale=1"/>

    <link rel="stylesheet" type="text/css" href="@versionedAsset($session['css'])">
    
    @if (!isset($noScript))

        <script type="text/javascript" src="@versionedAsset('assets/vendor/bootstrap/bootstrap.bundle.min.js')"></script>
        <script type="text/javascript" src="@versionedAsset('assets/js/lib/global.js')"></script>
        <script type="text/javascript" src="@versionedAsset('assets/vendor/jquery/jquery.min.js')"></script>
    
    @endif

    @stack('head_styles')
    @stack('head_scripts')

</head>

    
