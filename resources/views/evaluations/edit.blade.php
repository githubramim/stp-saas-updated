<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Edit Evaluation') }}
            </h2>
            <a href="{{ route('evaluations.index') }}" class="btn btn-outline-gray">
                <i class="bi bi-arrow-left"></i> {{ __('Back') }}
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="POST" action="{{ route('evaluations.update', $evaluation) }}">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Batch') }}</label>
                                <select name="batch_id" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                                    <option value="">— {{ __('Select Batch') }} —</option>
                                    @foreach($batches as $b)
                                        <option value="{{ $b->id }}" @selected(old('batch_id', $evaluation->batch_id) == $b->id)>
                                            {{ $b->name }} @if($b->course) ({{ $b->course->name }}) @endif
                                        </option>
                                    @endforeach
                                </select>
                                @error('batch_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Trainer') }}</label>
                                <select name="trainer_id" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                                    <option value="">— {{ __('Select Trainer') }} —</option>
                                    @foreach($trainers as $t)
                                        <option value="{{ $t->id }}" @selected(old('trainer_id', $evaluation->trainer_id) == $t->id)>{{ $t->name }}</option>
                                    @endforeach
                                </select>
                                @error('trainer_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Rating') }}</label>
                            <div class="flex flex-wrap gap-2">
                                @for($i = 1; $i <= 5; $i++)
                                    <label class="flex items-center gap-1 p-2 border rounded cursor-pointer hover:bg-gray-50">
                                        <input type="radio" name="rating_score" value="{{ $i }}" @checked(old('rating_score', $evaluation->rating_score) == $i)>
                                        {{ $i }} ★
                                    </label>
                                @endfor
                            </div>
                            @error('rating_score') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Comments (Optional)') }}</label>
                            <textarea name="review_comments" rows="3"
                                      class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('review_comments', $evaluation->review_comments) }}</textarea>
                            @error('review_comments') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="mb-6">
                            <label class="inline-flex items-center">
                                <input type="checkbox" name="is_anonymous" value="1" @checked(old('is_anonymous', $evaluation->is_anonymous))
                                       class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                <span class="ml-2 text-sm text-gray-700">{{ __('Anonymous') }}</span>
                            </label>
                        </div>

                        <div class="flex justify-end gap-3">
                            <a href="{{ route('evaluations.index') }}" class="btn btn-outline-gray">{{ __('Cancel') }}</a>
                            <button type="submit" class="btn btn-solid-indigo">{{ __('Save Changes') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
