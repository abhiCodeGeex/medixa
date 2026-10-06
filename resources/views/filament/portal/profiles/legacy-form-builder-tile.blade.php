{{--
    The Form Builder as one of the exhibit editor's draggable sections (legacy tile 12).

    Rendered by PortalProfileForm only while tiles_order puts the Form Builder somewhere
    other than last; the rest of the time legacy-preview-sidebar.blade.php shows the very
    same panel beside the phone instead. The drag handle comes from legacy-tile-reorder,
    which treats this like any other `.sl-sortable-tile`. The page's legacyPreviewData()
    arrives as plain variables ($record, $formBuilderEmbedUrl, ...) via viewData().
--}}
<div {{ $getExtraAttributeBag() }}>
    @include('filament.portal.profiles.legacy-form-builder-panel', [
        'formBuilderHelpVideo' => 'https://www.youtube.com/embed/CfLEhcgvgrA?rel=0',
        'formBuilderPanelClass' => 'sl-form-builder-panel--tile',
    ])
</div>
