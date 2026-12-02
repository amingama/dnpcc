<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Role;
use App\Models\Municipio;
use App\Models\Posto;
use App\Services\AuditService;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $currentUser = auth()->user();
        $query = User::with(['role', 'municipio', 'posto']);

        // Scope by territory if admin is restricted
        if ($currentUser->isAdmin() && $currentUser->municipio_id) {
            $query->where('municipio_id', $currentUser->municipio_id);
            if ($currentUser->posto_id) {
                $query->where('posto_id', $currentUser->posto_id);
            }
        }

        if ($request->filled('role_id')) {
            $query->where('role_id', $request->role_id);
        }

        if ($request->filled('municipio_id')) {
            $query->where('municipio_id', $request->municipio_id);
        }

        if ($request->filled('posto_id')) {
            $query->where('posto_id', $request->posto_id);
        }

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('username', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            });
        }

        $users = $query->latest('id')->paginate(15)->withQueryString();
        $roles = Role::all();
        
        if ($currentUser->isAdmin() && $currentUser->municipio_id) {
            $municipios = Municipio::where('id', $currentUser->municipio_id)->get();
        } else {
            $municipios = Municipio::orderBy('name')->get();
        }

        $filterPostos = collect();
        if ($request->filled('municipio_id')) {
            $filterPostos = Posto::where('municipio_id', $request->municipio_id)->orderBy('name')->get();
        } elseif ($currentUser->isAdmin() && $currentUser->municipio_id) {
            $filterPostos = Posto::where('municipio_id', $currentUser->municipio_id)->orderBy('name')->get();
        }

        return view('users.index', compact('users', 'roles', 'municipios', 'filterPostos'));
    }

    public function create()
    {
        $currentUser = auth()->user();
        $roles = Role::all();

        if ($currentUser->isAdmin() && $currentUser->municipio_id) {
            $municipios = Municipio::where('id', $currentUser->municipio_id)->get();
            $postos = Posto::where('municipio_id', $currentUser->municipio_id)->orderBy('name')->get();
        } else {
            $municipios = Municipio::orderBy('name')->get();
            $postos = collect();
        }

        return view('users.create', compact('roles', 'municipios', 'postos'));
    }

    public function store(Request $request)
    {
        $currentUser = auth()->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:50|unique:users,username',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:6',
            'role_id' => 'required|exists:roles,id',
            'municipio_id' => 'nullable|exists:municipios,id',
            'posto_id' => 'nullable|exists:postos,id',
            'phone' => 'nullable|string|max:50',
            'is_active' => 'boolean',
        ], [
            'name.required' => 'Naran kompletu tenke prenxe.',
            'username.required' => 'Username tenke prenxe.',
            'username.unique' => 'Username ne\'e uza ona.',
            'email.required' => 'Email tenke prenxe.',
            'email.unique' => 'Email ne\'e uza ona.',
            'password.required' => 'Password tenke prenxe.',
            'password.min' => 'Password pelumenus karaktér 6.',
            'role_id.required' => 'Papél (Role) tenke hili.',
        ]);

        $municipioId = $request->municipio_id;
        $postoId = $request->posto_id;

        // Territory scoping if creator is admin
        if ($currentUser->isAdmin() && $currentUser->municipio_id) {
            $municipioId = $currentUser->municipio_id;
            if ($currentUser->posto_id) {
                $postoId = $currentUser->posto_id;
            }
        }

        // Validate that Posto belongs to Municipio
        if ($postoId && $municipioId) {
            $belongs = Posto::where('id', $postoId)->where('municipio_id', $municipioId)->exists();
            if (!$belongs) {
                return back()->withInput()->withErrors(['posto_id' => 'Postu ne\'e la pertense ba Munisípiu ne\'ebé hili.']);
            }
        } elseif (!$municipioId) {
            $postoId = null; // National users don't have a single Posto
        }

        $user = User::create([
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role_id' => $request->role_id,
            'municipio_id' => $municipioId,
            'posto_id' => $postoId,
            'phone' => $request->phone,
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditService::log('Kria Utilizador', 'User', $user->id, null, $user->toArray(), "Kria utilizador foun: {$user->username}");

        return redirect()->route('users.index')->with('success', "Utilizador {$user->name} kria ho susesu!");
    }

    public function edit($id)
    {
        $currentUser = auth()->user();
        $user = User::with(['municipio', 'posto'])->findOrFail($id);

        if ($currentUser->isAdmin() && $currentUser->municipio_id) {
            if ($user->municipio_id != $currentUser->municipio_id) {
                abort(403, 'Ita-boot la iha autorizasaun atu hadia utilizador husi munisípiu seluk.');
            }
            $municipios = Municipio::where('id', $currentUser->municipio_id)->get();
            $postos = Posto::where('municipio_id', $currentUser->municipio_id)->orderBy('name')->get();
        } else {
            $municipios = Municipio::orderBy('name')->get();
            $selectedMunId = old('municipio_id', $user->municipio_id);
            $postos = $selectedMunId ? Posto::where('municipio_id', $selectedMunId)->orderBy('name')->get() : collect();
        }

        $roles = Role::all();
        return view('users.edit', compact('user', 'roles', 'municipios', 'postos'));
    }

    public function update(Request $request, $id)
    {
        $currentUser = auth()->user();
        $user = User::findOrFail($id);

        if ($currentUser->isAdmin() && $currentUser->municipio_id) {
            if ($user->municipio_id != $currentUser->municipio_id) {
                abort(403, 'Ita-boot la iha autorizasaun atu hadia utilizador husi munisípiu seluk.');
            }
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:50|unique:users,username,' . $user->id,
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:6',
            'role_id' => 'required|exists:roles,id',
            'municipio_id' => 'nullable|exists:municipios,id',
            'posto_id' => 'nullable|exists:postos,id',
            'phone' => 'nullable|string|max:50',
            'is_active' => 'boolean',
        ], [
            'name.required' => 'Naran kompletu tenke prenxe.',
            'username.required' => 'Username tenke prenxe.',
            'email.required' => 'Email tenke prenxe.',
            'role_id.required' => 'Papél (Role) tenke hili.',
        ]);

        $municipioId = $request->municipio_id;
        $postoId = $request->posto_id;

        if ($currentUser->isAdmin() && $currentUser->municipio_id) {
            $municipioId = $currentUser->municipio_id;
            if ($currentUser->posto_id) {
                $postoId = $currentUser->posto_id;
            }
        }

        // Validate that Posto belongs to Municipio
        if ($postoId && $municipioId) {
            $belongs = Posto::where('id', $postoId)->where('municipio_id', $municipioId)->exists();
            if (!$belongs) {
                return back()->withInput()->withErrors(['posto_id' => 'Postu ne\'e la pertense ba Munisípiu ne\'ebé hili.']);
            }
        } elseif (!$municipioId) {
            $postoId = null;
        }

        $old = $user->toArray();

        $updateData = [
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'role_id' => $request->role_id,
            'municipio_id' => $municipioId,
            'posto_id' => $postoId,
            'phone' => $request->phone,
            'is_active' => $request->boolean('is_active'),
        ];

        if ($request->filled('password')) {
            $updateData['password'] = Hash::make($request->password);
        }

        $user->update($updateData);

        AuditService::log('Hadia Utilizador', 'User', $user->id, $old, $user->toArray(), "Hadia dadus utilizador: {$user->username}");

        return redirect()->route('users.index')->with('success', "Dadus utilizador {$user->name} atualizadu ho susesu!");
    }

    public function toggleStatus($id)
    {
        $user = User::findOrFail($id);
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Ita-boot la bele dezativa Ita-boot nia konta rasik.');
        }

        $user->is_active = !$user->is_active;
        $user->save();

        $statusStr = $user->is_active ? 'ativadu' : 'dezativadu';
        AuditService::log('Troka Status Utilizador', 'User', $user->id, null, ['is_active' => $user->is_active], "Konta utilizador {$user->username} {$statusStr}");

        return back()->with('success', "Konta utilizador {$user->name} {$statusStr} ona!");
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Ita-boot la bele hamos Ita-boot nia konta rasik.');
        }

        $name = $user->name;
        $user->delete();

        AuditService::log('Hamos Utilizador', 'User', $user->id, null, null, "Hamos utilizador {$name}");

        return redirect()->route('users.index')->with('success', "Utilizador {$name} hamos ona ho susesu!");
    }
}
