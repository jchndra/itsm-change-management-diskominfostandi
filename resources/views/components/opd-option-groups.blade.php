@props(['opds'])

@foreach (\App\Support\OpdOptionGrouper::group($opds) as $group)
    <optgroup label="{{ $group['label'] }}">
        @foreach ($group['opds'] as $opd)
            <option value="{{ $opd->id }}">{{ $opd->name }}</option>
        @endforeach
    </optgroup>
@endforeach
