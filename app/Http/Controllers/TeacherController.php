<?php

namespace App\Http\Controllers;

use App\Http\Requests\TeacherRequest;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class TeacherController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $teachers = Teacher::query()
            ->with('user')
            ->withCount('assignments')
            ->when($q !== '', fn ($query) => $query->whereHas('user', fn ($w) => $w
                ->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%")))
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Teacher $t) => [
                'id' => $t->id,
                'name' => $t->user?->name,
                'email' => $t->user?->email,
                'phone' => $t->phone,
                'assignments_count' => $t->assignments_count,
            ]);

        return Inertia::render('Teachers/Index', [
            'teachers' => $teachers,
            'filters' => ['q' => $q],
        ]);
    }

    public function create()
    {
        return Inertia::render('Teachers/Form', ['teacher' => null]);
    }

    public function store(TeacherRequest $request)
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => User::ROLE_TEACHER,
                'password' => Hash::make($data['password']),
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            Teacher::create(['user_id' => $user->id, 'phone' => $data['phone'] ?? null]);
        });

        return redirect()->route('teachers.index')->with('success', 'Enseignant créé.');
    }

    public function edit(Teacher $teacher)
    {
        $teacher->load('user');

        return Inertia::render('Teachers/Form', [
            'teacher' => [
                'id' => $teacher->id,
                'name' => $teacher->user?->name,
                'email' => $teacher->user?->email,
                'phone' => $teacher->phone,
            ],
        ]);
    }

    public function update(TeacherRequest $request, Teacher $teacher)
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $teacher) {
            $userData = ['name' => $data['name'], 'email' => $data['email']];
            if (! empty($data['password'])) {
                $userData['password'] = Hash::make($data['password']);
            }
            $teacher->user->update($userData);
            $teacher->update(['phone' => $data['phone'] ?? null]);
        });

        return redirect()->route('teachers.index')->with('success', 'Enseignant mis à jour.');
    }

    public function destroy(Teacher $teacher)
    {
        if ($teacher->assignments()->exists()) {
            return back()->with('error', 'Impossible de supprimer un enseignant qui a des affectations.');
        }
        $user = $teacher->user;
        $teacher->delete();
        $user?->delete();

        return redirect()->route('teachers.index')->with('success', 'Enseignant supprimé.');
    }
}
