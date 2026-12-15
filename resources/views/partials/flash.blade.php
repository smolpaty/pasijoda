@if (session('status'))
    <div class="flash" role="status">{{ session('status') }}</div>
@endif
@php
    $inline = array_filter(array_map('trim', explode(',', $__env->yieldContent('inline_errors'))));
    $rest = collect($errors->getMessages())->except($inline)->flatten();
@endphp
@if ($rest->isNotEmpty())
    <div class="errors" role="alert">
        <ul>
            @foreach ($rest as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
