<x-error-page code="419" title="This page expired" text="For your security, forms expire after a while. Go back, refresh the page and try again — nothing was submitted.">
    <a class="btn o" href="{{ url()->previous() }}">Go back</a>
</x-error-page>
