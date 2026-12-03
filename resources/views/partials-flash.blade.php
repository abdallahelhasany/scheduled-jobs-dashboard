@if (session('status'))
    <div class="flash flash-ok">{{ session('status') }}</div>
@endif
@if ($errors->has('run') || $errors->has('note'))
    <div class="flash flash-danger">{{ $errors->first('run') ?: $errors->first('note') }}</div>
@endif
