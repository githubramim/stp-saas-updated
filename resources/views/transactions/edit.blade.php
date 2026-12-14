<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Edit Transaction') }}</h2>
            <a href="{{ route('transactions.index') }}" class="btn btn-outline-gray">
                <i class="bi bi-arrow-left"></i> {{ __('Back') }}
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="POST" action="{{ route('transactions.update', $transaction) }}">
                        @csrf
                        @method('PUT')

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Transaction Type') }} *</label>
                            <select name="type" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                                <option value="income" @selected(old('type', $transaction->type) === 'income')>{{ __('Income (Fee Collection)') }}</option>
                                <option value="expense" @selected(old('type', $transaction->type) === 'expense')>{{ __('Expense') }}</option>
                            </select>
                            @error('type') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Category') }} *</label>
                            <input type="text" name="category" value="{{ old('category', $transaction->category) }}"
                                   class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                            @error('category') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Amount (৳)') }} *</label>
                                <input type="number" step="0.01" min="0" name="amount" value="{{ old('amount', (float) $transaction->amount) }}"
                                       class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                                @error('amount') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Date') }} *</label>
                                <input type="date" name="transaction_date" value="{{ old('transaction_date', optional($transaction->transaction_date)->format('Y-m-d')) }}"
                                       class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                                @error('transaction_date') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Batch') }}</label>
                            <select name="batch_id" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">{{ __('No specific batch') }}</option>
                                @foreach($batches as $b)
                                    <option value="{{ $b->id }}" @selected(old('batch_id', $transaction->batch_id) == $b->id)>
                                        {{ $b->name }} @if($b->course) ({{ $b->course->name }}) @endif
                                    </option>
                                @endforeach
                            </select>
                            @error('batch_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Student') }}</label>
                            <select name="student_id" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">{{ __('No specific student') }}</option>
                                @foreach($students as $s)
                                    <option value="{{ $s->id }}" @selected(old('student_id', $transaction->student_id) == $s->id)>
                                        {{ $s->name_en }} | {{ __('Ref') }}: {{ $s->reference_no ?? 'N/A' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('student_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Payment Method') }}</label>
                            <select name="payment_method" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">{{ __('Select') }}</option>
                                @foreach(['Cash', 'bKash', 'Nagad', 'Bank'] as $method)
                                    <option value="{{ $method }}" @selected(old('payment_method', $transaction->payment_method) === $method)>{{ $method }}</option>
                                @endforeach
                            </select>
                            @error('payment_method') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Description') }}</label>
                            <textarea name="description" rows="2" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('description', $transaction->description) }}</textarea>
                            @error('description') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="flex justify-end gap-3">
                            <a href="{{ route('transactions.index') }}" class="btn btn-outline-gray">{{ __('Cancel') }}</a>
                            <button type="submit" class="btn btn-solid-indigo">{{ __('Save Changes') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
