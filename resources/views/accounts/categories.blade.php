<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-slate-800">{{ __('Income & Expense Categories') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto px-4 space-y-4">
            @include('accounts.partials.nav')

            @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
            @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white border rounded-xl p-4">
                <form method="POST" action="{{ route('accounts.categories.store') }}" class="row g-2">
                    @csrf
                    <div class="col-md-3">
                        <select name="kind" class="form-select">
                            <option value="income" @selected(old('kind') === 'income')>{{ __('Income') }}</option>
                            <option value="expense" @selected(old('kind') === 'expense')>{{ __('Expense') }}</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <input name="name" value="{{ old('name') }}" class="form-control" placeholder="{{ __('Category name') }}" required>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-primary w-100">{{ __('Add') }}</button>
                    </div>
                </form>
            </div>

            <div class="bg-white border rounded-xl p-4 table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>{{ __('Kind') }}</th>
                            <th>{{ __('Name') }}</th>
                            <th>{{ __('System') }}</th>
                            <th>{{ __('Active') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($categories as $c)
                            <tr>
                                <td>{{ ucfirst($c->kind) }}</td>
                                <td>{{ $c->name }}</td>
                                <td>{{ $c->is_system ? __('Yes') : __('No') }}</td>
                                <td>{{ $c->is_active ? __('Yes') : __('No') }}</td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-2">
                                        <button type="button" class="btn btn-sm btn-outline-primary"
                                                data-bs-toggle="modal" data-bs-target="#editCategoryModal"
                                                data-category-action="{{ route('accounts.categories.update', $c) }}"
                                                data-category-kind="{{ $c->kind }}"
                                                data-category-name="{{ $c->name }}"
                                                data-category-active="{{ $c->is_active ? 1 : 0 }}">
                                            {{ __('Edit') }}
                                        </button>
                                        @if(!$c->is_system)
                                            <form method="POST" action="{{ route('accounts.categories.destroy', $c) }}" onsubmit="confirmDelete(event)" class="m-0">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger">{{ __('Delete') }}</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editCategoryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow-lg">
                <form method="POST" id="editCategoryForm" action="">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('Edit Category') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <div class="modal-body space-y-3">
                        <div>
                            <label class="form-label small fw-semibold">{{ __('Kind') }}</label>
                            <select name="kind" id="edit_category_kind" class="form-select" required>
                                <option value="income">{{ __('Income') }}</option>
                                <option value="expense">{{ __('Expense') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label small fw-semibold">{{ __('Name') }}</label>
                            <input name="name" id="edit_category_name" class="form-control" required>
                        </div>
                        <div>
                            <label class="d-inline-flex align-items-center gap-2">
                                <input type="checkbox" name="is_active" value="1" id="edit_category_active" class="form-check-input mt-0">
                                <span class="small">{{ __('Active') }}</span>
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('Save Changes') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var modal = document.getElementById('editCategoryModal');
                if (! modal) return;

                modal.addEventListener('show.bs.modal', function (event) {
                    var button = event.relatedTarget;
                    if (!button) return;

                    document.getElementById('editCategoryForm').action = button.getAttribute('data-category-action');
                    document.getElementById('edit_category_kind').value = button.getAttribute('data-category-kind') || 'income';
                    document.getElementById('edit_category_name').value = button.getAttribute('data-category-name') || '';
                    document.getElementById('edit_category_active').checked = button.getAttribute('data-category-active') === '1';
                });
            });
        </script>
    @endpush
</x-app-layout>
