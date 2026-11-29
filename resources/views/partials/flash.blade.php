@if (session('status'))
    <div class="alert alert-ok" role="status">{{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-error" role="alert">{{ session('error') }}</div>
@endif
@if (session('import_errors'))
    <div class="alert alert-error" role="alert">
        <strong>Problems found in the file</strong>
        <ul>
            @foreach (session('import_errors') as $problem)
                <li>{{ $problem }}</li>
            @endforeach
        </ul>
    </div>
@endif
@if ($errors->any() && ! old('_modal'))
    <div class="alert alert-error" role="alert">
        <strong>Please fix the following:</strong>
        <ul>
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@elseif ($errors->any())
    <div class="alert alert-error" role="alert">Some details need attention. The form has been reopened with your entries kept.</div>
@endif
