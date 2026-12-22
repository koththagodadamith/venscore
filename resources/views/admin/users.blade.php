@extends('layouts.app')

@section('content')
<div class="page-heading">
    <div>
        <div class="eyebrow">Administrator workspace</div>
        <h1>Manage users and roles</h1>
        <p class="lede">Keep workspace access current without changing historical quotation or evaluation records.</p>
    </div>
</div>

<section class="panel">
    <div class="panel-heading">
        <div><div class="eyebrow">Access directory</div><h2>Accounts</h2></div>
        <span class="count-pill">{{ $users->total() }} total accounts</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>User</th><th>Email</th><th>Role and status</th><th>Save</th></tr></thead>
            <tbody>
            @foreach($users as $user)
                <tr>
                    <td><strong>{{ $user->name }}</strong><span class="subline">Account #{{ $user->id }}</span></td>
                    <td>{{ $user->email }}</td>
                    <td colspan="2">
                        <form class="inline-form" method="POST" action="{{ route('admin.users.update', $user) }}">
                            @csrf @method('PUT')
                            <select name="role" aria-label="Role for {{ $user->name }}">
                                <option @selected($user->role === 'buyer') value="buyer">Buyer</option>
                                <option @selected($user->role === 'reviewer') value="reviewer">Reviewer</option>
                                <option @selected($user->role === 'admin') value="admin">Admin</option>
                            </select>
                            <label class="checkbox"><input type="checkbox" name="is_active" value="1" @checked($user->is_active)> Active</label>
                            <button class="button secondary small-button" type="submit">Save changes</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $users->links() }}</div>
</section>
@endsection
