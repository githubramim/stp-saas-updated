<x-mail::message>
# {{ $announcement->title }}

{{ __('Hi :name team,', ['name' => $institute->name]) }}

{{ $announcement->body }}

<x-mail::button :url="route('support.index')">
    {{ __('Open support & announcements') }}
</x-mail::button>

{{ __('You are receiving this because your workspace uses :app.', ['app' => config('app.name')]) }}

{{ __('Thanks,') }}<br>
{{ config('app.name') }}
</x-mail::message>
