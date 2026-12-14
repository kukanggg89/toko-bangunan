@props(['name', 'title' => null, 'titleExpr' => null, 'description' => null, 'descriptionExpr' => null, 'meta' => null, 'metaExpr' => null, 'wide' => false])

<x-dialog
    :show="'dialog === '.\Illuminate\Support\Js::from($name)"
    close="closeDialog()"
    :label-id="'dialog-'.$name.'-title'"
    :title="$title"
    :title-expr="$titleExpr"
    :description="$description"
    :description-expr="$descriptionExpr"
    :meta="$meta"
    :meta-expr="$metaExpr"
    :wide="$wide"
>
    {{ $slot }}
    @isset($footer)
        <x-slot:footer>{{ $footer }}</x-slot:footer>
    @endisset
</x-dialog>
