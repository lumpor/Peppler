@extends('layouts.app')

@section('title', 'Log in')

@section('content')
    <div class="card">
        <h1>Log in</h1>
        <form method="POST" action="{{ route('login') }}">
            @csrf

            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus>

            <label for="password">Password</label>
            <input id="password" name="password" type="password" required>

            <label style="font-weight:400;margin-top:14px">
                <input type="checkbox" name="remember" style="width:auto"> Remember me
            </label>

            <div style="margin-top:20px">
                <button type="submit">Log in</button>
                <a class="btn btn-secondary" href="{{ route('register') }}" style="text-decoration:none">Register</a>
            </div>
        </form>
    </div>
@endsection
