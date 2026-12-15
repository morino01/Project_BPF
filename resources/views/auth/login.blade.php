@extends('layouts.app')

@section('title', 'Login | '.config('shop.name'))

@section('content')
    <x-hero :normal="true" />

    @include('partials.breadcrumb', ['title' => 'Login', 'current' => 'Login'])

    <section class="checkout">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-5 col-md-8">
                    <div class="checkout__form">
                        <h4>Login Staf</h4>

                        <form method="POST" action="{{ route('login.store') }}" novalidate>
                            @csrf

                            <div class="checkout__input">
                                <p>Email<span>*</span></p>
                                <input type="email" name="email" value="{{ old('email') }}" style="color:#1c1c1c"
                                       required autofocus autocomplete="username" placeholder="nama@email.com">
                                @error('email')
                                    <small class="text-danger d-block mt-2">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="checkout__input">
                                <p>Password<span>*</span></p>
                                <input type="password" name="password" style="color:#1c1c1c"
                                       required autocomplete="current-password" placeholder="Password">
                                @error('password')
                                    <small class="text-danger d-block mt-2">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="checkout__input__checkbox">
                                <label for="remember">
                                    Ingat saya
                                    <input type="checkbox" id="remember" name="remember" value="1" @checked(old('remember'))>
                                    <span class="checkmark"></span>
                                </label>
                            </div>

                            <button type="submit" class="site-btn mt-3" style="width:100%">LOGIN</button>
                        </form>

                        <p class="mt-4 text-center"><a href="{{ route('home') }}">&larr; Kembali ke toko</a></p>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
