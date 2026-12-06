<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'         => ['required', 'string', 'max:255'],
            'email'        => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'phone'        => ['nullable', 'string', 'regex:/^0\d{9,10}$/'],
            'password'     => ['required', 'confirmed', Password::min(8)],
            // Only buyer or seller may be chosen. Never allow self-registration as admin.
            'account_type' => ['required', Rule::in([User::ROLE_BUYER, User::ROLE_SELLER])],
        ], [
            'phone.regex' => 'Phone number must start with 0 and have 10-11 digits.',
        ]);

        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'phone'    => $data['phone'] ?? null,
            'password' => $data['password'], // hashed automatically via the 'hashed' cast on the Model
        ]);

        // role is not in $fillable, so set it separately
        $user->forceFill(['role' => $data['account_type']])->save();

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        if ($user->isSeller()) {
            return redirect()->route('seller.shop.create')
                ->with('success', 'Registration successful! Now create your shop.');
        }

        return redirect()->route('home')->with('success', 'Registration successful! Welcome aboard.');
    }
}
