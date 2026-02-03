<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Http\Requests\StoreUserRequest;
use App\Http\Resources\UserResource;
use Illuminate\Validation\Rule;


class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required','string','max:255'],
            'lastname' => ['required','string','max:255'],
            'username' => ['required','string','max:255', Rule::unique('users','username')],
            'email' => ['required','email','max:255', Rule::unique('users','email')],

            'hiring_date' => ['nullable','date'],
            'dui' => ['nullable','string','regex:/^\d{8}-\d{1}$/', Rule::unique('users','dui')],
            'phone_number' => ['nullable','string','max:25','regex:/^[0-9+\-\s()]+$/'],
            'birth_date' => ['nullable','date','before:today'],
        ]);

        // lógica: si no mandan hiring_date, poner fecha de hoy
        if (!array_key_exists('hiring_date', $validated) || !$validated['hiring_date']) {
            $validated['hiring_date'] = now()->toDateString();
        }

        // ✅ password automático de 8 caracteres
        $validated['password'] = Str::random(8);

        $user = User::create($validated);

        return response()->json($user, 201);
    }

    public function index(Request $request)
    {
        $query = User::query();

        // filtro de eliminados
        if ($request->boolean('trashed')) {
            $query->onlyTrashed(); // SOLO eliminados
        }

        // filtros opcionales que ya tenías
        if ($request->filled('username')) {
            $query->where('username', 'like', '%'.$request->username.'%');
        }
        if ($request->filled('email')) {
            $query->where('email', 'like', '%'.$request->email.'%');
        }

        return response()->json($query->orderBy('id')->get(), 200);
    }
    public function show($id)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'message' => 'Usuario no encontrado'
            ], 404);
        }

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'lastname' => $user->lastname,
            'username' => $user->username,
            'email' => $user->email,
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at,
        ], 200);
    }
    public function update(Request $request, $id)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json(['message' => 'Usuario no encontrado'], 404);
        }

        $validated = $request->validate([
            // campos base (requeridos)
            'name' => ['required', 'string', 'max:255'],
            'lastname' => ['required', 'string', 'max:255'],
            'username' => [
                'required', 'string', 'max:255',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],

            // campos extendidos (PUT: si tu doc los quiere “en gestión”,
            // normalmente también se envían aquí)
            'hiring_date' => ['required', 'date'],
            'dui' => [
                'required', 'string',
                'regex:/^\d{8}-\d{1}$/',
                Rule::unique('users', 'dui')->ignore($user->id),
            ],
            'phone_number' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+\-\s()]+$/'],
            'birth_date' => ['required', 'date', 'before:today'],
        ]);

        $user->fill($validated);
        $user->save();

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'lastname' => $user->lastname,
            'username' => $user->username,
            'email' => $user->email,
            'hiring_date' => $user->hiring_date,
            'dui' => $user->dui,
            'phone_number' => $user->phone_number,
            'birth_date' => $user->birth_date,
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at,
        ], 200);
    }

    public function patch(Request $request, $id)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json(['message' => 'Usuario no encontrado'], 404);
        }

        $validated = $request->validate([
            // base (solo validar si vienen)
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'lastname' => ['sometimes', 'required', 'string', 'max:255'],
            'username' => [
                'sometimes', 'required', 'string', 'max:255',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'email' => [
                'sometimes', 'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],

            // extendidos (solo validar si vienen)
            'hiring_date' => ['sometimes', 'required', 'date'],
            'dui' => [
                'sometimes', 'required', 'string',
                'regex:/^\d{8}-\d{1}$/',
                Rule::unique('users', 'dui')->ignore($user->id),
            ],
            'phone_number' => ['sometimes', 'nullable', 'string', 'max:25', 'regex:/^[0-9+\-\s()]+$/'],
            'birth_date' => ['sometimes', 'required', 'date', 'before:today'],
        ]);

        if (empty($validated)) {
            return response()->json([
                'message' => 'Debe enviar al menos un campo para actualizar'
            ], 400);
        }

        $user->fill($validated);
        $user->save();

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'lastname' => $user->lastname,
            'username' => $user->username,
            'email' => $user->email,
            'hiring_date' => $user->hiring_date,
            'dui' => $user->dui,
            'phone_number' => $user->phone_number,
            'birth_date' => $user->birth_date,
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at,
        ], 200);
    }

    public function destroy($id)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'message' => 'Usuario no encontrado'
            ], 404);
        }

        $user->delete();

        return response()->json([
            'message' => 'El usuario ha sido eliminado correctamente.'
        ], 200);
    }
    public function restore($id)
    {
        // buscar solo en eliminados lógicamente
        $user = User::onlyTrashed()->find($id);

        if (!$user) {
            return response()->json([
                'message' => 'Usuario no encontrado entre los eliminados'
            ], 404);
        }

        $user->restore();

        return response()->json([
            'message' => 'Usuario restaurado correctamente.'
        ], 200);
    }
}
