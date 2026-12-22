{{-- What people wrote, every line quoted: the end of a message must not pass for a text of the site --}}
@foreach (preg_split('/\R/u', mb_scrub($text)) as $line)
> {!! $line !!}
@endforeach
