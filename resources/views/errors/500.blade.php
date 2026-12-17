{{-- Laravel ships its own errors::500 and errors::503, which win over 5xx.blade.php, so each needs a file here. --}}
@include('errors.5xx')
