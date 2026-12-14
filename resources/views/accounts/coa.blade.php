<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-slate-800">{{ __('Chart of Accounts') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 space-y-4">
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
                <form method="POST" action="{{ route('accounts.coa.store') }}" class="row g-2">
                    @csrf
                    <div class="col-md-2">
                        <input name="code" value="{{ old('code') }}" class="form-control" placeholder="{{ __('Code') }}" required>
                    </div>
                    <div class="col-md-3">
                        <input name="name" value="{{ old('name') }}" class="form-control" placeholder="{{ __('Account name') }}" required>
                    </div>
                    <div class="col-md-2">
                        <select name="type" class="form-select">
                            @foreach(['asset','liability','equity','revenue','expense'] as $t)
                                <option value="{{ $t }}" @selected(old('type') === $t)>{{ ucfirst($t) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <input name="sub_type" value="{{ old('sub_type') }}" class="form-control" placeholder="{{ __('Sub type') }}">
                    </div>
                    <div class="col-md-2">
                        <select name="normal_balance" class="form-select">
                            <option value="debit" @selected(old('normal_balance') === 'debit')>{{ __('Debit') }}</option>
                            <option value="credit" @selected(old('normal_balance') === 'credit')>{{ __('Credit') }}</option>
                        </select>
                    </div>
                    <div class="col-md-1">
                        <button class="btn btn-primary w-100">{{ __('Add') }}</button>
                    </div>
                </form>
            </div>

            <div class="bg-white border rounded-xl p-4 table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>{{ __('Code') }}</th>
                            <th>{{ __('Name') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th>{{ __('Sub Type') }}</th>
                            <th>{{ __('Normal') }}</th>
                            <th>{{ __('System') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($accounts as $a)
                            <tr>
                                <td>{{ $a->code }}</td>
                                <td>{{ $a->name }}</td>
                                <td>{{ ucfirst($a->type) }}</td>
                                <td>{{ $a->sub_type }}</td>
                                <td>{{ $a->normal_balance }}</td>
                                <td>{{ $a->is_system ? __('Yes') : __('No') }}</td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal" data-bs-target="#editCoaModal"
                                            data-coa-action="{{ route('accounts.coa.update', $a) }}"
                                            data-coa-code="{{ $a->code }}"
                                            data-coa-name="{{ $a->name }}"
                                            data-coa-type="{{ $a->type }}"
                                            data-coa-sub-type="{{ $a->sub_type }}"
                                            data-coa-normal="{{ $a->normal_balance }}"
                                            data-coa-system="{{ $a->is_system ? 1 : 0 }}"
                                            data-coa-active="{{ $a->is_active ? 1 : 0 }}">
                                        {{ __('Edit') }}
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editCoaModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content rounded-4 border-0 shadow-lg">
                <form method="POST" id="editCoaForm" action="">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('Edit COA Account') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">{{ __('Code') }}</label>
                                <input name="code" id="edit_coa_code" class="form-control" required>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold">{{ __('Name') }}</label>
                                <input name="name" id="edit_coa_name" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">{{ __('Type') }}</label>
                                <select name="type" id="edit_coa_type" class="form-select" required>
                                    @foreach(['asset','liability','equity','revenue','expense'] as $t)
                                        <option value="{{ $t }}">{{ ucfirst($t) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">{{ __('Sub Type') }}</label>
                                <input name="sub_type" id="edit_coa_sub_type" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">{{ __('Normal Balance') }}</label>
                                <select name="normal_balance" id="edit_coa_normal" class="form-select" required>
                                    <option value="debit">{{ __('Debit') }}</option>
                                    <option value="credit">{{ __('Credit') }}</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="d-inline-flex align-items-center gap-2">
                                    <input type="checkbox" name="is_active" value="1" id="edit_coa_active" class="form-check-input mt-0">
                                    <span class="small">{{ __('Active') }}</span>
                                </label>
                            </div>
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
                var modal = document.getElementById('editCoaModal');
                if (! modal) return;

                modal.addEventListener('show.bs.modal', function (event) {
                    var button = event.relatedTarget;
                    if (!button) return;

                    document.getElementById('editCoaForm').action = button.getAttribute('data-coa-action');
                    document.getElementById('edit_coa_code').value = button.getAttribute('data-coa-code') || '';
                    document.getElementById('edit_coa_code').readOnly = button.getAttribute('data-coa-system') === '1';
                    document.getElementById('edit_coa_name').value = button.getAttribute('data-coa-name') || '';
                    document.getElementById('edit_coa_type').value = button.getAttribute('data-coa-type') || 'asset';
                    document.getElementById('edit_coa_sub_type').value = button.getAttribute('data-coa-sub-type') || '';
                    document.getElementById('edit_coa_normal').value = button.getAttribute('data-coa-normal') || 'debit';
                    document.getElementById('edit_coa_active').checked = button.getAttribute('data-coa-active') === '1';
                });
            });
        </script>
    @endpush
</x-app-layout>
