@extends('layouts.public')

@section('title', $file->label)

@section('content')
    <article class="bg-white rounded-sm shadow-sm p-6 md:p-10">
        <p class="text-sm text-brand-600 mb-2">
            <a href="{{ route('issues.show', $issue) }}" class="hover:underline">&larr; {{ $issue->title }}</a>
        </p>
        <h1 class="text-2xl md:text-3xl text-brand-purple mb-8">{{ $file->label }}</h1>

        <dl class="grid grid-cols-1 sm:grid-cols-[14rem_1fr] gap-x-6 gap-y-2 mb-8">
            <dt class="font-bold text-brand-900">{{ __('Publication type') }}</dt>
            <dd class="text-brand-900/90">{{ __('Journal article') }}</dd>

            <dt class="font-bold text-brand-900">{{ __('Journal name') }}</dt>
            <dd class="text-brand-900/90">{{ $journalName }}</dd>

            <dt class="font-bold text-brand-900">{{ __('Publication year, issue') }}</dt>
            <dd class="text-brand-900/90">{{ $issue->year }}, N {{ $issue->number }}</dd>

            @if($file->author)
                <dt class="font-bold text-brand-900">{{ __('Author(s)') }}</dt>
                <dd class="text-brand-900/90">{{ $file->author }}</dd>
            @endif

            @if($file->pages)
                <dt class="font-bold text-brand-900">{{ __('Pages') }}</dt>
                <dd class="text-brand-900/90">{{ $file->pages }}</dd>
            @endif

            @if($file->doi_url)
                <dt class="font-bold text-brand-900">DOI</dt>
                <dd class="break-all"><a href="{{ $file->doi_url }}" class="text-brand-600 hover:underline">{{ $file->doi_url }}</a></dd>
            @endif
        </dl>

        @if($file->keywords)
            <p class="mb-8">
                <span class="font-bold text-brand-900 mr-2">{{ __('Keywords') }}</span>
                <span class="text-brand-900/90">{{ $file->keywords }}</span>
            </p>
        @endif

        <div class="mb-8">
            <h2 class="font-bold text-brand-900 mb-2">{{ __('Attachment') }}</h2>
            <a href="{{ asset('storage/'.$file->file_path) }}" target="_blank" rel="noopener"
               class="inline-block bg-brand-500 hover:bg-brand-600 text-white text-sm px-4 py-2 rounded-sm">
                {{ __('Download PDF') }}
            </a>
        </div>

        @if($file->abstract)
            <div>
                <h2 class="font-bold uppercase text-brand-900 mb-2">{{ __('Abstract') }}</h2>
                <div class="text-brand-900/90 leading-relaxed text-justify whitespace-pre-line">{{ $file->abstract }}</div>
            </div>
        @endif
    </article>
@endsection
