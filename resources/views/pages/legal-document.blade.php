@extends('layouts.webpage')

@section('title', ' - ' . $document->title)

@section('etiquetasmeta')
    <x-seo
        :title="$document->title . ' - CPA Academy'"
        :description="\Illuminate\Support\Str::limit(trim(strip_tags($document->content)), 155)"
    />
@endsection

@section('content')

@include('cms::legal_document.styles')

<div class="legal-page">
    <div class="container">
        @include('cms::legal_document.sections', ['showHero' => true])
    </div>
</div>

@endsection
