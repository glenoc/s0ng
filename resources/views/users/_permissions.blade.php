@can('isSuperAdmin')
    <fieldset class="mb-3">
        <legend class="fs-6">{{ __('ui.permissions') }}</legend>
        <p class="form-text">{{ __('ui.permissions_help') }}</p>
        <div class="form-check">
            <input type="hidden" name="can_manage_users" value="0">
            <input id="can_manage_users" class="form-check-input" type="checkbox" name="can_manage_users" value="1"
                @checked(old('can_manage_users', $user->can_manage_users ?? false))>
            <label class="form-check-label" for="can_manage_users">{{ __('ui.permission_manage_users') }}</label>
        </div>
        <div class="form-check">
            <input type="hidden" name="can_manage_songs" value="0">
            <input id="can_manage_songs" class="form-check-input" type="checkbox" name="can_manage_songs" value="1"
                @checked(old('can_manage_songs', $user->can_manage_songs ?? false))>
            <label class="form-check-label" for="can_manage_songs">{{ __('ui.permission_manage_songs') }}</label>
        </div>
        <div class="form-check">
            <input type="hidden" name="can_transpose_songs" value="0">
            <input id="can_transpose_songs" class="form-check-input" type="checkbox" name="can_transpose_songs" value="1"
                @checked(old('can_transpose_songs', $user->can_transpose_songs ?? false))>
            <label class="form-check-label" for="can_transpose_songs">{{ __('ui.permission_transpose_songs') }}</label>
        </div>
    </fieldset>
@endcan
